<?php

namespace App\Controllers\FrontOffice;

use App\Controllers\BaseController;
use App\Controllers\Setup\BackupController;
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
     * Reusable Pre-Audit Verification Summary (single source of truth for Checklist & Run Night Audit).
     * Checks: Pending Arrivals, Overdue/Due-Outs, Unassigned In-House Rooms, Future Checked-In Rooms,
     * Unposted Room Charges, Unjournalized Folios/Payments, Trial Balance of DRAFT Journals, and Daily Tx Summary.
     */
    public function getPreAuditSummary(string $businessDate): array
    {
        $db = \Config\Database::connect();

        // 1. Pending Arrivals on or before business_date still Reserved
        $pendingArrivals = $db->table('pms_reservations r')
            ->select('r.id, r.booking_code, r.check_in_date, r.check_out_date, r.is_group, r.group_name, g.first_name, g.last_name,
                (SELECT GROUP_CONCAT(DISTINCT rm.room_number ORDER BY rm.room_number SEPARATOR ", ")
                    FROM pms_reservation_rooms rr1
                    JOIN pms_rooms rm ON rm.id = rr1.room_id
                    WHERE rr1.reservation_id = r.id AND rr1.deleted_at IS NULL) AS room_numbers')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->where('r.deleted_at', null)
            ->where('r.status', 'Reserved')
            ->where('r.check_in_date <=', $businessDate)
            ->orderBy('r.check_in_date', 'ASC')
            ->get()
            ->getResultArray();

        // 2. Overdue / Due-Out guests still Checked-In on or before business_date
        $dueOuts = $db->table('pms_reservations r')
            ->select('r.id, r.booking_code, r.check_in_date, r.check_out_date, r.is_group, r.group_name, r.balance_amount, g.first_name, g.last_name,
                (SELECT GROUP_CONCAT(DISTINCT rm.room_number ORDER BY rm.room_number SEPARATOR ", ")
                    FROM pms_reservation_rooms rr2
                    JOIN pms_rooms rm ON rm.id = rr2.room_id
                    WHERE rr2.reservation_id = r.id AND rr2.deleted_at IS NULL) AS room_numbers')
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

        // 4. Checked-In reservations whose stay starts AFTER business_date (skipped for tonight's charge)
        $futureCheckedIn = $db->table('pms_reservations r')
            ->select('r.id, r.booking_code, r.check_in_date, r.check_out_date, r.is_group, r.group_name, g.first_name, g.last_name')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->where('r.deleted_at', null)
            ->where('r.status', 'Checked-In')
            ->where('r.check_in_date >', $businessDate)
            ->orderBy('r.check_in_date', 'ASC')
            ->get()
            ->getResultArray();

        // 5. Missing journals across ALL active folios & payments (will be auto-swept during Night Audit)
        $missingJournals = JournalEntryModel::countMissingJournals();

        // 6. Trial balance check on all DRAFT journals <= business_date
        $draftBalance = JournalEntryModel::checkDraftBalance($businessDate);

        // 7. Transaction breakdown across all active folios/payments queued for this Night Audit (DRAFT journals + missing folios/payments)
        $txSummary = [
            'room'    => ['count' => 0, 'amount' => 0.0],
            'fnb'     => ['count' => 0, 'amount' => 0.0],
            'other'   => ['count' => 0, 'amount' => 0.0],
            'payment' => ['count' => 0, 'amount' => 0.0],
        ];

        // Classify active folios linked to DRAFT journals <= business_date OR missing journals
        $folioRows = $db->table('pms_folios f')
            ->select('f.id, f.total_amount, tt.code AS tx_code, tt.type AS tx_type, c.code AS coa_code')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->join('pms_coa c', 'c.id = COALESCE(f.coa_id, tt.coa_id)', 'left')
            ->where('f.deleted_at', null)
            ->where('f.total_amount >', 0)
            ->where("(tt.code IS NULL OR UPPER(tt.code) != 'PAYMENT')", null, false)
            ->where("(EXISTS (SELECT 1 FROM pms_journal_entries j WHERE j.reference_type = 'FOLIO' AND j.reference_id = f.id AND j.status = 'DRAFT' AND j.audit_date <= " . $db->escape($businessDate) . ")
                OR NOT EXISTS (SELECT 1 FROM pms_journal_entries j2 WHERE j2.reference_type = 'FOLIO' AND j2.reference_id = f.id AND j2.status != 'VOIDED'))", null, false)
            ->get()
            ->getResultArray();

        foreach ($folioRows as $fr) {
            $code = strtoupper((string) ($fr['tx_code'] ?? ''));
            $coa  = (string) ($fr['coa_code'] ?? '');
            $amt  = (float) ($fr['total_amount'] ?? 0);

            if (str_starts_with($code, 'ROOM') || str_starts_with($coa, '41')) {
                $cat = 'room';
            } elseif (str_starts_with($code, 'FNB') || str_contains($code, 'BREAKFAST') || str_contains($code, 'FOOD') || str_contains($code, 'BEV') || str_starts_with($coa, '42')) {
                $cat = 'fnb';
            } else {
                $cat = 'other';
            }
            $txSummary[$cat]['count']++;
            $txSummary[$cat]['amount'] += $amt;
        }

        // Active payments linked to DRAFT journals <= business_date OR missing journals
        $payRows = $db->table('pms_payments p')
            ->select('p.id, p.amount')
            ->where('p.deleted_at', null)
            ->where('p.amount >', 0)
            ->where("(EXISTS (SELECT 1 FROM pms_journal_entries j WHERE j.reference_type = 'PAYMENT' AND j.reference_id = p.id AND j.status = 'DRAFT' AND j.audit_date <= " . $db->escape($businessDate) . ")
                OR NOT EXISTS (SELECT 1 FROM pms_journal_entries j2 WHERE j2.reference_type = 'PAYMENT' AND j2.reference_id = p.id AND j2.status != 'VOIDED'))", null, false)
            ->get()
            ->getResultArray();

        foreach ($payRows as $pr) {
            $txSummary['payment']['count']++;
            $txSummary['payment']['amount'] += (float) ($pr['amount'] ?? 0);
        }

        foreach ($txSummary as &$s) {
            $s['amount'] = round($s['amount'], 2);
        }
        unset($s);

        return [
            'pending_arrivals'    => $pendingArrivals,
            'due_outs'            => $dueOuts,
            'unassigned_in_house' => $unassignedInHouse,
            'future_checked_in'   => $futureCheckedIn,
            'missing_journals'    => $missingJournals,
            'draft_balance'       => $draftBalance,
            'tx_summary'          => $txSummary,
        ];
    }

    /**
     * Pre-Audit Checklist: checks pending arrivals, due-outs, unassigned in-house rooms, and unposted room charges.
     */
    public function checklist()
    {
        $businessDate = $this->getActiveBusinessDate();
        $preAudit     = $this->getPreAuditSummary($businessDate);

        // Unposted room charges for business_date
        $postingItems  = $this->buildDailyRoomPostingItems($businessDate);
        $unpostedCount = 0;
        foreach ($postingItems as $pi) {
            if (! $pi['is_posted']) {
                $unpostedCount++;
            }
        }

        $alreadyAudited = (new NightAuditLogModel())->where('business_date', $businessDate)->first();
        $preAuditBackup = BackupController::findPreAuditBackup($businessDate);

        return view('front_office/night_audit/checklist', array_merge($this->viewData, [
            'title'               => ld('App.na_checklist_title'),
            'business_date'       => $businessDate,
            'pending_arrivals'    => $preAudit['pending_arrivals'],
            'due_outs'            => $preAudit['due_outs'],
            'unassigned_in_house' => $preAudit['unassigned_in_house'],
            'future_checked_in'   => $preAudit['future_checked_in'],
            'missing_journals'    => $preAudit['missing_journals'],
            'draft_balance'       => $preAudit['draft_balance'],
            'tx_summary'          => $preAudit['tx_summary'],
            'inhouse_room_count'  => count($postingItems),
            'unposted_count'      => $unpostedCount,
            'already_audited'     => $alreadyAudited,
            'pre_audit_backup'    => $preAuditBackup,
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

            $txType         = ((int) $it['is_group'] === 1 && $rcGroup) ? $rcGroup : $rcSingle;
            $lineCoaId      = ! empty($it['room_rate_coa_id']) ? (int) $it['room_rate_coa_id'] : (! empty($txType['coa_id']) ? (int) $txType['coa_id'] : null);
            $lineRatePlanId = ! empty($it['rate_plan_id']) ? (int) $it['rate_plan_id'] : null;
            $lineRoomRateId = ! empty($it['room_rate_id']) ? (int) $it['room_rate_id'] : null;
            $newFolioId     = (int) $folioModel->insert([
                'reservation_id'      => (int) $it['reservation_id'],
                'room_id'             => $it['room_id'] ? (int) $it['room_id'] : null,
                'transaction_type_id' => (int) $txType['id'],
                'rate_plan_id'        => $lineRatePlanId,
                'room_rate_id'        => $lineRoomRateId,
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

            JournalEntryModel::postForFolio($newFolioId, $lineCoaId, $businessDate, JournalEntryModel::STATUS_DRAFT, $lineRatePlanId, $lineRoomRateId);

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
            ->orderBy('j.id', 'ASC')
            ->get()
            ->getResultArray();
        $journals = JournalEntryModel::orderLinesAsPairedVouchers($journals, false);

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
                rate.code AS room_rate_code, rate.coa_id AS room_rate_coa_id, rate.rate_plan_id AS room_rate_plan_id,
                COALESCE(rrt.weekday_rate, rate.weekday_rate) AS weekday_rate,
                COALESCE(rrt.weekend_rate, rate.weekend_rate) AS weekend_rate,
                rate.is_taxable, rate.is_serviceable, rate.is_tax_inclusive')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
            ->join('pms_room_types rt', 'rt.id = rr.room_type_id', 'left')
            ->join('pms_room_rates rate', 'rate.id = rr.room_rate_id', 'left')
            ->join('pms_room_rate_room_types rrt', 'rrt.room_rate_id = rr.room_rate_id AND rrt.room_type_id = rr.room_type_id', 'left')
            ->where('r.deleted_at', null)
            ->where('rr.deleted_at', null)
            ->where('r.status', 'Checked-In')
            ->where('r.check_in_date <=', $businessDate)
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

        $dow          = (int) date('N', strtotime($businessDate)); // 5=Fri, 6=Sat
        $isWknd       = ($dow === 5 || $dow === 6);
        $taxModel     = new TaxServiceModel();
        $dailyModel   = new \App\Models\ReservationDailyRateModel();
        $allRrIds     = array_map('intval', array_column($rows, 'id'));
        $dailyForDate = $dailyModel->getForDateByRoomIds($businessDate, $allRrIds);
        $out          = [];

        foreach ($rows as $row) {
            $rrId  = (int) $row['id'];
            $rId   = (int) $row['reservation_id'];
            $rmId  = (int) ($row['room_id'] ?? 0);
            $ov    = $dailyForDate[$rrId] ?? null;

            if ($ov) {
                $effRoomRateId = ! empty($ov['room_rate_id']) ? (int) $ov['room_rate_id'] : (! empty($row['room_rate_id']) ? (int) $row['room_rate_id'] : null);
                $effRatePlanId = ! empty($ov['rate_plan_id']) ? (int) $ov['rate_plan_id'] : (! empty($ov['rate_default_rp_id']) ? (int) $ov['rate_default_rp_id'] : (! empty($row['rate_plan_id']) ? (int) $row['rate_plan_id'] : null));
                $effRateCode   = ! empty($ov['room_rate_code']) ? (string) $ov['room_rate_code'] : ($row['room_rate_code'] ?: 'CUSTOM');
                $effRateCoaId  = ! empty($ov['room_rate_coa_id']) ? (int) $ov['room_rate_coa_id'] : (! empty($row['room_rate_coa_id']) ? (int) $row['room_rate_coa_id'] : null);
                $isTax         = array_key_exists('rate_is_taxable', $ov) && $ov['rate_is_taxable'] !== null ? ((int) $ov['rate_is_taxable'] === 1) : true;
                $isSvc         = array_key_exists('rate_is_serviceable', $ov) && $ov['rate_is_serviceable'] !== null ? ((int) $ov['rate_is_serviceable'] === 1) : $isTax;
                $isNett        = $taxModel->isEffectiveTaxInclusive(! empty($ov['is_tax_inclusive']) || ! empty($ov['rate_is_tax_inclusive']));
                $nightlyBase   = (float) ($ov['price_per_night'] ?? 0);
            } else {
                $effRoomRateId = ! empty($row['room_rate_id']) ? (int) $row['room_rate_id'] : null;
                $effRatePlanId = ! empty($row['rate_plan_id']) ? (int) $row['rate_plan_id'] : (! empty($row['room_rate_plan_id']) ? (int) $row['room_rate_plan_id'] : null);
                $effRateCode   = $row['room_rate_code'] ?: 'CUSTOM';
                $effRateCoaId  = ! empty($row['room_rate_coa_id']) ? (int) $row['room_rate_coa_id'] : null;
                $isTax         = array_key_exists('is_taxable', $row) && $row['is_taxable'] !== null ? ((int) $row['is_taxable'] === 1) : true;
                $isSvc         = array_key_exists('is_serviceable', $row) && $row['is_serviceable'] !== null ? ((int) $row['is_serviceable'] === 1) : $isTax;
                $isNett        = $taxModel->isEffectiveTaxInclusive((int) ($row['is_tax_inclusive'] ?? 0) === 1);

                // Determine exact nightly base for $businessDate
                if (! empty($row['room_rate_id']) && ((float) ($row['weekday_rate'] ?? 0) > 0 || (float) ($row['weekend_rate'] ?? 0) > 0)) {
                    $wd = (float) ($row['weekday_rate'] ?? 0);
                    $we = (float) ($row['weekend_rate'] ?? $wd);
                    $nightlyBase = $isWknd ? ($we > 0 ? $we : $wd) : $wd;
                } else {
                    $nightlyBase = (float) ($row['price_per_night'] ?? 0);
                }
            }

            $taxRes     = $taxModel->calculateChargeTax($nightlyBase, 'ROOM', $isTax, $isNett, null, $isSvc);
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
                . ($effRateCode !== '' ? ' (' . $effRateCode . ')' : '');

            $occName = trim((string) ($row['guest_names'] ?? ''));
            $picName = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));

            $out[] = [
                'rr_id'            => $rrId,
                'reservation_id'   => $rId,
                'booking_code'     => $row['booking_code'],
                'is_group'         => (int) ($row['is_group'] ?? 0),
                'group_name'       => $row['group_name'],
                'guest_name'       => $occName !== '' ? $occName : $picName,
                'check_in_date'    => $row['check_in_date'],
                'check_out_date'   => $row['check_out_date'],
                'is_due_out'       => ((string) $row['check_out_date'] <= $businessDate),
                'room_id'          => $rmId > 0 ? $rmId : null,
                'room_number'      => $row['room_number'],
                'room_type_code'   => $row['room_type_code'],
                'room_type_name'   => $row['room_type_name'],
                'room_rate_code'   => $effRateCode,
                'room_rate_id'     => $effRoomRateId,
                'rate_plan_id'     => $effRatePlanId,
                'room_rate_coa_id' => $effRateCoaId,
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
