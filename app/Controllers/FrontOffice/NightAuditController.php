<?php

namespace App\Controllers\FrontOffice;

use App\Controllers\BaseController;
use App\Models\FolioModel;
use App\Models\JournalEntryModel;
use App\Models\NightAuditLogModel;
use App\Models\PropertySettingModel;
use App\Models\RoomRateModel;
use App\Models\TaxServiceModel;
use App\Models\TransactionTypeModel;

class NightAuditController extends BaseController
{
    private function getActiveBusinessDate(): string
    {
        $setting = (new PropertySettingModel())->orderBy('id', 'ASC')->first();
        return ! empty($setting['business_date']) ? (string) $setting['business_date'] : date('Y-m-d');
    }

    /**
     * Pre-Audit Checklist: checks pending arrivals, due-outs, unassigned in-house rooms, and unposted room charges.
     */
    public function checklist()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getActiveBusinessDate();

        // 1. Pending Arrivals on or before business_date still Reserved
        $pendingArrivals = $db->table('pms_reservations r')
            ->select('r.id, r.booking_code, r.check_in_date, r.check_out_date, r.is_group, r.group_name, g.first_name, g.last_name')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->where('r.deleted_at', null)
            ->where('r.status', 'Reserved')
            ->where('r.check_in_date <=', $businessDate)
            ->orderBy('r.check_in_date', 'ASC')
            ->get()
            ->getResultArray();

        // 2. Overdue / Due-Out guests still Checked-In on or before business_date
        $dueOuts = $db->table('pms_reservations r')
            ->select('r.id, r.booking_code, r.check_in_date, r.check_out_date, r.balance_amount, g.first_name, g.last_name')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->where('r.deleted_at', null)
            ->where('r.status', 'Checked-In')
            ->where('r.check_out_date <=', $businessDate)
            ->orderBy('r.check_out_date', 'ASC')
            ->get()
            ->getResultArray();

        // 3. In-House rooms without physical room number
        $unassignedInHouse = $db->table('pms_reservation_rooms rr')
            ->select('rr.id, r.id AS reservation_id, r.booking_code, g.first_name, g.last_name, rt.name AS room_type_name')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->join('pms_room_types rt', 'rt.id = rr.room_type_id', 'left')
            ->where('r.deleted_at', null)
            ->where('rr.deleted_at', null)
            ->where('r.status', 'Checked-In')
            ->where('rr.room_id IS NULL', null, false)
            ->get()
            ->getResultArray();

        // 4. Unposted room charges for business_date
        $postingItems  = $this->buildDailyRoomPostingItems($businessDate);
        $unpostedCount = 0;
        foreach ($postingItems as $pi) {
            if (! $pi['is_posted']) {
                $unpostedCount++;
            }
        }

        $alreadyAudited = (new NightAuditLogModel())->where('business_date', $businessDate)->first();

        return view('front_office/night_audit/checklist', array_merge($this->viewData, [
            'title'               => ld('App.na_checklist_title'),
            'business_date'       => $businessDate,
            'pending_arrivals'    => $pendingArrivals,
            'due_outs'            => $dueOuts,
            'unassigned_in_house' => $unassignedInHouse,
            'inhouse_room_count'  => count($postingItems),
            'unposted_count'      => $unpostedCount,
            'already_audited'     => $alreadyAudited,
        ]));
    }

    /**
     * Daily Room Charge Posting screen for all In-House rooms on active business_date.
     */
    public function roomChargePosting()
    {
        $businessDate = $this->getActiveBusinessDate();
        $items        = $this->buildDailyRoomPostingItems($businessDate);

        $summary = [
            'total_rooms'    => count($items),
            'posted_count'   => 0,
            'unposted_count' => 0,
            'pending_total'  => 0.0,
        ];

        foreach ($items as $it) {
            if ($it['is_posted']) {
                $summary['posted_count']++;
            } else {
                $summary['unposted_count']++;
                $summary['pending_total'] += $it['line_total'];
            }
        }

        return view('front_office/night_audit/room_posting', array_merge($this->viewData, [
            'title'         => ld('App.na_posting_title'),
            'business_date' => $businessDate,
            'items'         => $items,
            'summary'       => $summary,
        ]));
    }

    /**
     * Batch post selected daily room charges for the active business_date.
     */
    public function postRoomCharges()
    {
        $businessDate = $this->getActiveBusinessDate();
        $selectedIds  = array_map('intval', (array) ($this->request->getPost('rr_ids') ?? []));
        if (empty($selectedIds)) {
            return redirect()->to('front-office/room-charge-posting')->with('error', ld('App.na_err_select_rooms'));
        }

        $items      = $this->buildDailyRoomPostingItems($businessDate);
        $txModel    = new TransactionTypeModel();
        $folioModel = new FolioModel();
        $rcSingle   = $txModel->where('code', 'ROOM_CHARGE')->first() ?: $txModel->where('type', 'DEBIT')->first();
        $rcGroup    = $txModel->where('code', 'ROOM_GROUP')->first() ?: $rcSingle;
        $userId     = (int) (session('pms_user_id') ?? 0) ?: null;

        if (! $rcSingle) {
            return redirect()->to('front-office/room-charge-posting')->with('error', ld('App.err_tx_type_missing'));
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $postedCount = 0;
        $touchedRes  = [];

        foreach ($items as $it) {
            if ($it['is_posted'] || ! in_array((int) $it['rr_id'], $selectedIds, true)) {
                continue;
            }

            $txType    = ((int) $it['is_group'] === 1 && $rcGroup) ? $rcGroup : $rcSingle;
            $lineCoaId = ! empty($it['room_rate_coa_id']) ? (int) $it['room_rate_coa_id'] : (! empty($txType['coa_id']) ? (int) $txType['coa_id'] : null);
            $newFolioId = (int) $folioModel->insert([
                'reservation_id'      => (int) $it['reservation_id'],
                'room_id'             => $it['room_id'] ? (int) $it['room_id'] : null,
                'transaction_type_id' => (int) $txType['id'],
                'coa_id'              => $lineCoaId,
                'description'         => $it['post_description'],
                'qty'                 => 1,
                'amount'              => $it['line_total'],
                'subtotal'            => $it['nightly_gross'] ?? $it['nightly_base'],
                'discount_amount'     => $it['discount_amount'] ?? 0,
                'tax_rate'            => $it['tax_rate_pct'],
                'tax_amount'          => $it['tax_amount'],
                'total_amount'        => $it['line_total'],
                'is_paid'             => 0,
                'created_by'          => $userId,
            ], true);

            JournalEntryModel::postForFolio($newFolioId, $lineCoaId, $businessDate);

            $touchedRes[(int) $it['reservation_id']] = true;
            $postedCount++;
        }

        foreach (array_keys($touchedRes) as $resId) {
            $folioModel->recalculateReservationFinancials((int) $resId);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('front-office/room-charge-posting')->with('error', ld('App.save_error'));
        }

        $msg = str_replace('{count}', (string) $postedCount, ld('App.na_posted_ok'));
        return redirect()->to('front-office/room-charge-posting')->with('success', $msg);
    }

    /**
     * Night Audit Historical Report + Daily Accounting Journal Summary.
     */
    public function report()
    {
        $db           = \Config\Database::connect();
        $logModel     = new NightAuditLogModel();
        $logs         = $logModel->orderBy('business_date', 'DESC')->orderBy('id', 'DESC')->limit(60)->findAll();
        $businessDate = $this->getActiveBusinessDate();

        $selectedDate = trim((string) ($this->request->getGet('audit_date') ?: ($logs[0]['business_date'] ?? $businessDate)));

        $journals = $db->table('pms_journal_entries j')
            ->select('j.*, c.code AS coa_code, c.name AS coa_name, c.name_id AS coa_name_id, c.name_en AS coa_name_en, c.category AS coa_category')
            ->join('pms_coa c', 'c.id = j.coa_id', 'left')
            ->where('j.audit_date', $selectedDate)
            ->where('j.status !=', JournalEntryModel::STATUS_VOIDED)
            ->orderBy('j.status', 'DESC')
            ->orderBy('j.id', 'ASC')
            ->get()
            ->getResultArray();

        $totalDebit   = 0.0;
        $totalCredit  = 0.0;
        $draftCount   = 0;
        $postedCount  = 0;
        foreach ($journals as $jn) {
            $totalDebit  += (float) ($jn['debit'] ?? 0);
            $totalCredit += (float) ($jn['credit'] ?? 0);
            if (($jn['status'] ?? 'DRAFT') === JournalEntryModel::STATUS_POSTED) {
                $postedCount++;
            } else {
                $draftCount++;
            }
        }

        $selectedLog = $logModel->where('business_date', $selectedDate)->orderBy('id', 'DESC')->first();

        return view('front_office/night_audit/report', array_merge($this->viewData, [
            'title'         => ld('App.na_report_title'),
            'business_date' => $businessDate,
            'selected_date' => $selectedDate,
            'selected_log'  => $selectedLog,
            'logs'          => $logs,
            'journals'      => $journals,
            'total_debit'   => round($totalDebit, 2),
            'total_credit'  => round($totalCredit, 2),
            'draft_count'   => $draftCount,
            'posted_count'  => $postedCount,
        ]));
    }

    /**
     * Build the exact nightly room charge rows for all Checked-In rooms on $businessDate.
     */
    public function buildDailyRoomPostingItems(string $businessDate): array
    {
        $db = \Config\Database::connect();

        $rows = $db->table('pms_reservation_rooms rr')
            ->select('rr.*, r.booking_code, r.is_group, r.group_name, r.check_in_date, r.check_out_date, r.discount_amount,
                (SELECT COUNT(*) FROM pms_reservation_rooms rr0 WHERE rr0.reservation_id = r.id AND rr0.deleted_at IS NULL) AS room_count,
                g.first_name, g.last_name,
                rm.room_number,
                rt.code AS room_type_code, rt.name AS room_type_name,
                rate.code AS room_rate_code, rate.coa_id AS room_rate_coa_id, rate.weekday_rate, rate.weekend_rate, rate.is_tax_inclusive')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
            ->join('pms_room_types rt', 'rt.id = rr.room_type_id', 'left')
            ->join('pms_room_rates rate', 'rate.id = rr.room_rate_id', 'left')
            ->where('r.deleted_at', null)
            ->where('rr.deleted_at', null)
            ->where('r.status', 'Checked-In')
            ->orderBy('rm.room_number', 'ASC')
            ->orderBy('rr.id', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return [];
        }

        // Detect already-posted room charges for this business_date (or full-stay pre-posted room charges)
        $resIds = array_unique(array_map('intval', array_column($rows, 'reservation_id')));
        $existingFolios = $db->table('pms_folios f')
            ->select('f.reservation_id, f.room_id, f.description, f.qty, tt.code AS tx_code')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->whereIn('f.reservation_id', $resIds)
            ->where('f.deleted_at', null)
            ->whereIn('tt.code', ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP'])
            ->get()
            ->getResultArray();

        $postedKeyMap = [];
        foreach ($existingFolios as $ef) {
            $rId  = (int) $ef['reservation_id'];
            $rmId = (int) ($ef['room_id'] ?? 0);
            $desc = (string) ($ef['description'] ?? '');
            // Match either explicit [Night Audit YYYY-MM-DD] / businessDate tag OR full-stay room charge already posted via Cashier/Walk-In
            if (str_contains($desc, $businessDate) || str_contains($desc, 'N •')) {
                $postedKeyMap[$rId . ':' . $rmId] = true;
                if ($rmId === 0) {
                    $postedKeyMap[$rId . ':ALL'] = true;
                }
            }
        }

        $dow      = (int) date('N', strtotime($businessDate)); // 5=Fri, 6=Sat
        $isWknd   = ($dow === 5 || $dow === 6);
        $taxModel = new TaxServiceModel();
        $out      = [];

        foreach ($rows as $row) {
            $rId   = (int) $row['reservation_id'];
            $rmId  = (int) ($row['room_id'] ?? 0);
            $isNett = $taxModel->isEffectiveTaxInclusive((int) ($row['is_tax_inclusive'] ?? 0) === 1);

            // Determine exact nightly base for $businessDate
            if (! empty($row['room_rate_id']) && ((float) ($row['weekday_rate'] ?? 0) > 0 || (float) ($row['weekend_rate'] ?? 0) > 0)) {
                $wd = (float) ($row['weekday_rate'] ?? 0);
                $we = (float) ($row['weekend_rate'] ?? $wd);
                $nightlyBase = $isWknd ? ($we > 0 ? $we : $wd) : $wd;
            } else {
                $nightlyBase = (float) ($row['price_per_night'] ?? 0);
            }

            $taxRes     = $taxModel->calculateChargeTax($nightlyBase, 'ROOM', true, $isNett);
            $taxAmt     = round((float) $taxRes['total_added'], 2);
            $grossTotal = round((float) $taxRes['grand_total'], 2);
            $taxRatePct = (float) $taxRes['tax_rate_pct'];

            // Allocate reservation discount equally across total room-nights so Night Audit posts post-discount net rate
            $nights           = max(1, (int) round((strtotime($row['check_out_date']) - strtotime($row['check_in_date'])) / 86400));
            $roomCount        = max(1, (int) ($row['room_count'] ?? 1));
            $discPerRoomNight = round(((float) ($row['discount_amount'] ?? 0)) / ($nights * $roomCount), 2);
            $appliedDisc      = min($grossTotal, max(0.0, $discPerRoomNight));
            $lineTotal        = max(0.0, round($grossTotal - $appliedDisc, 2));
            $cappedTax        = min($taxAmt, $lineTotal);
            $netBase          = max(0.0, round($lineTotal - $cappedTax, 2));

            $isPosted = ! empty($postedKeyMap[$rId . ':' . $rmId]) || ! empty($postedKeyMap[$rId . ':ALL']);
            $rmTag    = ! empty($row['room_number']) ? 'RM ' . $row['room_number'] : ($row['room_type_code'] ?? 'Room');
            $postDesc = 'Night Audit Room Charge [' . $businessDate . '] • ' . $rmTag
                . (! empty($row['room_rate_code']) ? ' (' . $row['room_rate_code'] . ')' : '');

            $out[] = [
                'rr_id'            => (int) $row['id'],
                'reservation_id'   => $rId,
                'booking_code'     => $row['booking_code'],
                'is_group'         => (int) ($row['is_group'] ?? 0),
                'group_name'       => $row['group_name'],
                'guest_name'       => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
                'room_id'          => $rmId > 0 ? $rmId : null,
                'room_number'      => $row['room_number'],
                'room_type_code'   => $row['room_type_code'],
                'room_type_name'   => $row['room_type_name'],
                'room_rate_code'   => $row['room_rate_code'] ?: 'CUSTOM',
                'room_rate_coa_id' => ! empty($row['room_rate_coa_id']) ? (int) $row['room_rate_coa_id'] : null,
                'is_tax_inclusive' => $isNett,
                'nightly_gross'    => round($nightlyBase, 2),
                'nightly_base'     => $netBase,
                'discount_amount'  => round($appliedDisc, 2),
                'tax_rate_pct'     => $taxRatePct,
                'tax_amount'       => $cappedTax,
                'line_total'       => $lineTotal,
                'is_posted'        => $isPosted,
                'post_description' => $postDesc,
            ];
        }

        return $out;
    }
}
