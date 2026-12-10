<?php

namespace App\Controllers\Accounting;

use App\Controllers\BaseController;
use App\Controllers\FrontOffice\NightAuditController;
use App\Models\COAModel;
use App\Models\FolioModel;
use App\Models\JournalEntryModel;
use App\Models\NightAuditLogModel;
use App\Models\PropertySettingModel;
use App\Models\RoomModel;
use App\Models\RoomStatusModel;
use App\Models\TransactionTypeModel;

class AuditController extends BaseController
{
    private function getPropertySetting(): ?array
    {
        return (new PropertySettingModel())->orderBy('id', 'ASC')->first();
    }

    public function index()
    {
        $setting      = $this->getPropertySetting();
        $auditDate    = ! empty($setting['business_date']) ? (string) $setting['business_date'] : date('Y-m-d');
        $naHelper     = new NightAuditController();
        $postingItems = $naHelper->buildDailyRoomPostingItems($auditDate);
        $existingLog  = (new NightAuditLogModel())->where('business_date', $auditDate)->orderBy('id', 'DESC')->first();

        $unpostedCount = 0;
        $estRevenue    = 0.0;
        foreach ($postingItems as $it) {
            if (! $it['is_posted']) {
                $unpostedCount++;
                $estRevenue += $it['line_total'];
            }
        }

        return view('accounting/audit/index', array_merge($this->viewData, [
            'title'          => ld('App.na_run_title'),
            'auditDate'      => $auditDate,
            'nextDate'       => date('Y-m-d', strtotime($auditDate . ' +1 day')),
            'postingItems'   => $postingItems,
            'unpostedCount'  => $unpostedCount,
            'estRevenue'     => round($estRevenue, 2),
            'existingLog'    => $existingLog,
        ]));
    }

    public function run()
    {
        return $this->runAudit();
    }

    public function runAudit()
    {
        $db           = \Config\Database::connect();
        $settingModel = new PropertySettingModel();
        $setting      = $this->getPropertySetting();
        $auditDate    = ! empty($setting['business_date']) ? (string) $setting['business_date'] : date('Y-m-d');
        $nextDate     = date('Y-m-d', strtotime($auditDate . ' +1 day'));
        $now          = date('Y-m-d H:i:s');
        $userId       = (int) (session('pms_user_id') ?? 0) ?: null;

        $naHelper     = new NightAuditController();
        $postingItems = $naHelper->buildDailyRoomPostingItems($auditDate);

        $folioModel   = new FolioModel();
        $txTypeModel  = new TransactionTypeModel();
        $coaModel     = new COAModel();
        $journalModel = new JournalEntryModel();
        $logModel     = new NightAuditLogModel();

        $rcSingle       = $txTypeModel->where('code', 'ROOM_CHARGE')->first() ?: $txTypeModel->where('type', 'DEBIT')->first();
        $rcGroup        = $txTypeModel->where('code', 'ROOM_GROUP')->first() ?: $rcSingle;
        $guestLedgerCoa = $coaModel->where('code', '11020')->first() ?: $coaModel->first();
        $roomRevCoa     = $coaModel->where('code', '41010')->first() ?: $guestLedgerCoa;
        $taxCoa         = $coaModel->where('code', '21010')->first() ?: $guestLedgerCoa;

        $db->transStart();

        $roomsCharged    = 0;
        $roomRevenue     = 0.0;
        $taxPosted       = 0.0;
        $journalsCreated = 0;
        $touchedRes      = [];

        // 1. Post unposted Room Charges & Journalize
        foreach ($postingItems as $it) {
            if ($it['is_posted'] || ! $rcSingle) {
                continue;
            }

            $txType = ((int) $it['is_group'] === 1 && $rcGroup) ? $rcGroup : $rcSingle;
            $folioId = (int) $folioModel->insert([
                'reservation_id'      => (int) $it['reservation_id'],
                'room_id'             => $it['room_id'] ? (int) $it['room_id'] : null,
                'transaction_type_id' => (int) $txType['id'],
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

            $roomsCharged++;
            $roomRevenue += (float) $it['nightly_base'];
            $taxPosted   += (float) $it['tax_amount'];
            $touchedRes[(int) $it['reservation_id']] = true;

            if ($guestLedgerCoa && $it['line_total'] > 0) {
                $revCoaId = ! empty($txType['coa_id']) ? (int) $txType['coa_id'] : (int) $roomRevCoa['id'];

                // DEBIT: AR Guest Ledger
                $journalModel->insert([
                    'audit_date'     => $auditDate,
                    'coa_id'         => (int) $guestLedgerCoa['id'],
                    'reference_id'   => $folioId,
                    'reference_type' => 'FOLIO',
                    'description'    => 'AR Guest Ledger: ' . $it['booking_code'] . ($it['room_number'] ? ' RM ' . $it['room_number'] : ''),
                    'debit'          => $it['line_total'],
                    'credit'         => 0,
                    'created_at'     => $now,
                ]);
                $journalsCreated++;

                // CREDIT: Room Revenue
                $journalModel->insert([
                    'audit_date'     => $auditDate,
                    'coa_id'         => $revCoaId,
                    'reference_id'   => $folioId,
                    'reference_type' => 'FOLIO',
                    'description'    => 'Room Revenue: ' . $it['booking_code'],
                    'debit'          => 0,
                    'credit'         => $it['nightly_base'],
                    'created_at'     => $now,
                ]);
                $journalsCreated++;

                // CREDIT: Tax & Service Payable (if > 0)
                if ((float) $it['tax_amount'] > 0 && $taxCoa) {
                    $journalModel->insert([
                        'audit_date'     => $auditDate,
                        'coa_id'         => (int) $taxCoa['id'],
                        'reference_id'   => $folioId,
                        'reference_type' => 'FOLIO',
                        'description'    => 'Tax & Service: ' . $it['booking_code'],
                        'debit'          => 0,
                        'credit'         => $it['tax_amount'],
                        'created_at'     => $now,
                    ]);
                    $journalsCreated++;
                }
            }
        }

        foreach (array_keys($touchedRes) as $resId) {
            $folioModel->recalculateReservationFinancials((int) $resId);
        }

        // 2. Journalize today's un-journalized payments
        $alreadyJournaledPayIds = array_map('intval', array_column(
            $db->table('pms_journal_entries')->select('reference_id')->where('reference_type', 'PAYMENT')->get()->getResultArray(),
            'reference_id'
        ));

        $payQb = $db->table('pms_payments p')
            ->select('p.*, pt.coa_id AS payment_coa_id, pt.name AS payment_name')
            ->join('pms_payment_types pt', 'pt.id = p.payment_type_id', 'left')
            ->where('p.deleted_at', null)
            ->where('DATE(p.payment_date)', $auditDate);
        if (! empty($alreadyJournaledPayIds)) {
            $payQb->whereNotIn('p.id', $alreadyJournaledPayIds);
        }
        $payments = $payQb->get()->getResultArray();

        $paymentsJournalized = 0.0;
        foreach ($payments as $p) {
            $amt = (float) ($p['amount'] ?? 0);
            if ($amt <= 0 || ! $guestLedgerCoa) {
                continue;
            }
            $payCoaId = ! empty($p['payment_coa_id']) ? (int) $p['payment_coa_id'] : (int) $guestLedgerCoa['id'];

            $journalModel->insert([
                'audit_date'     => $auditDate,
                'coa_id'         => $payCoaId,
                'reference_id'   => (int) $p['id'],
                'reference_type' => 'PAYMENT',
                'description'    => 'Payment Received: ' . ($p['payment_name'] ?? 'Cashier'),
                'debit'          => $amt,
                'credit'         => 0,
                'created_at'     => $now,
            ]);
            $journalModel->insert([
                'audit_date'     => $auditDate,
                'coa_id'         => (int) $guestLedgerCoa['id'],
                'reference_id'   => (int) $p['id'],
                'reference_type' => 'PAYMENT',
                'description'    => 'AR Offset Payment: ' . ($p['payment_name'] ?? 'Cashier'),
                'debit'          => 0,
                'credit'         => $amt,
                'created_at'     => $now,
            ]);
            $journalsCreated += 2;
            $paymentsJournalized += $amt;
        }

        // 3. Overnight Housekeeping Transition: OC / OR -> OD (Occupied Dirty)
        $roomStatusModel = new RoomStatusModel();
        $odStatus        = $roomStatusModel->where('code', 'OD')->first();
        $ocOrStatuses    = $roomStatusModel->whereIn('code', ['OC', 'OR'])->findAll();
        if ($odStatus && ! empty($ocOrStatuses)) {
            $ocOrIds = array_map('intval', array_column($ocOrStatuses, 'id'));
            $db->table('pms_rooms')
                ->where('deleted_at', null)
                ->whereIn('status_id', $ocOrIds)
                ->update(['status_id' => (int) $odStatus['id']]);
        }

        // 4. Calculate Occupancy Snapshot & Write Night Audit Log
        $totalActiveRooms = $db->table('pms_rooms rm')
            ->join('pms_room_statuses rs', 'rs.id = rm.status_id', 'left')
            ->where('rm.is_active', 1)
            ->where('rm.deleted_at', null)
            ->whereNotIn('rs.code', ['OOO', 'OOI'])
            ->countAllResults();

        $occupiedCount = count($postingItems);
        $occRate       = $totalActiveRooms > 0 ? round(($occupiedCount / $totalActiveRooms) * 100, 2) : 0.0;

        $logModel->insert([
            'branch_id'            => ! empty($setting['branch_id']) ? (int) $setting['branch_id'] : 1,
            'business_date'        => $auditDate,
            'next_business_date'   => $nextDate,
            'occupied_rooms'       => $occupiedCount,
            'total_rooms'          => $totalActiveRooms,
            'occupancy_rate'       => $occRate,
            'rooms_charged'        => $roomsCharged,
            'room_revenue'         => round($roomRevenue, 2),
            'tax_posted'           => round($taxPosted, 2),
            'payments_journalized' => round($paymentsJournalized, 2),
            'journals_created'     => $journalsCreated,
            'notes'                => trim((string) $this->request->getPost('notes')) ?: null,
            'run_by'               => $userId,
            'created_at'           => $now,
        ]);

        // 5. Roll Business Date forward (+1 day)
        if ($setting) {
            $db->table('pms_property_settings')
                ->where('id', (int) $setting['id'])
                ->update([
                    'business_date' => $nextDate,
                    'updated_by'    => $userId,
                    'updated_at'    => $now,
                ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => ld('App.save_error')]);
            }
            return redirect()->to('accounting/audit')->with('error', ld('App.save_error'));
        }

        $msg = str_replace(['{date}', '{next}'], [$auditDate, $nextDate], ld('App.na_completed_ok'));
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['status' => 'success', 'message' => $msg]);
        }

        return redirect()->to('front-office/night-audit-report?audit_date=' . $auditDate)->with('success', $msg);
    }
}
