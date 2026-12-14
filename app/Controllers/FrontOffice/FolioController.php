<?php

namespace App\Controllers\FrontOffice;

use App\Controllers\BaseController;
use App\Models\BankAccountModel;
use App\Models\CompanyModel;
use App\Models\ExtraChargeModel;
use App\Models\FolioModel;
use App\Models\FolioRebateRequestModel;
use App\Models\GuestModel;
use App\Models\InvoiceTemplateModel;
use App\Models\JournalEntryModel;
use App\Models\PaymentModel;
use App\Models\PaymentTypeModel;
use App\Models\RebateReasonModel;
use App\Models\ReservationModel;
use App\Models\ReservationRoomModel;
use App\Models\RoomRateModel;
use App\Models\TaxServiceModel;
use App\Models\TransactionTypeModel;

class FolioController extends BaseController
{
    protected ReservationModel $reservationModel;
    protected ReservationRoomModel $resRoomModel;
    protected FolioModel $folioModel;
    protected PaymentModel $paymentModel;
    protected TransactionTypeModel $transactionTypeModel;

    public function __construct()
    {
        $this->reservationModel     = new ReservationModel();
        $this->resRoomModel         = new ReservationRoomModel();
        $this->folioModel           = new FolioModel();
        $this->paymentModel         = new PaymentModel();
        $this->transactionTypeModel = new TransactionTypeModel();
    }

    /**
     * Cashier / Folio Hub:
     * - ?tab=inhouse (default): Checked-In folios
     * - ?tab=out: Checked-Out folios
     * - ?tab=group: Group folios (is_group = 1)
     * - ?tab=find: Search all folios across all statuses
     * - ?tab=billing: Transaction & Payment ledger (Billing Details)
     */
    public function index()
    {
        $tab         = (string) ($this->request->getGet('tab') ?: 'inhouse');
        $allowedTabs = ['inhouse', 'out', 'group', 'find', 'billing'];
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'inhouse';
        }

        $search        = trim((string) $this->request->getGet('q'));
        $bookingType   = (string) ($this->request->getGet('booking_type') ?: '');
        $statusFilter  = (string) $this->request->getGet('status');
        $txTypeFilter  = (string) $this->request->getGet('tx_type'); // DEBIT, CREDIT
        $paymentTypeId = (int) $this->request->getGet('payment_type_id');
        $dateFrom      = (string) $this->request->getGet('date_from');
        $dateTo        = (string) $this->request->getGet('date_to');

        $db = \Config\Database::connect();

        // Tab summary counts
        $counts = [
            'inhouse' => $db->table('pms_reservation_rooms rr')
                ->join('pms_reservations r', 'r.id = rr.reservation_id')
                ->where('r.deleted_at', null)
                ->where('rr.deleted_at', null)
                ->where('r.status', 'Checked-In')
                ->countAllResults(),
            'out'     => $db->table('pms_reservations')->where('deleted_at', null)->where('status', 'Checked-Out')->countAllResults(),
            'group'   => $db->table('pms_reservations')->where('deleted_at', null)->where('is_group', 1)->countAllResults(),
            'all'     => $db->table('pms_reservations')->where('deleted_at', null)->countAllResults(),
            'billing' => $db->table('pms_folios')->where('deleted_at', null)->countAllResults(),
        ];

        $folios         = [];
        $billingRows    = [];
        $billingSummary = ['total_debit' => 0.0, 'total_credit' => 0.0, 'net' => 0.0, 'count' => 0];
        $paymentTypes   = (new PaymentTypeModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        if ($tab === 'inhouse') {
            // In-House Cashier List: 1 row per occupied room (so Checked-In Group rooms show individually with occupant, room #, HK status, rate & per-room balance)
            $qb = $db->table('pms_reservation_rooms rr')
                ->select('r.*,
                    rr.id AS rr_id,
                    rr.room_id AS line_room_id,
                    rr.adults AS line_adults,
                    rr.children AS line_children,
                    rr.price_per_night AS line_price_per_night,
                    rr.guest_names AS line_guest_names,
                    g.title AS guest_title, g.first_name, g.last_name, g.phone AS guest_phone, g.guest_type, g.notes AS guest_notes,
                    rm.room_number AS room_numbers,
                    rt.code AS room_type_codes,
                    rate.code AS rate_codes,
                    rs.code AS room_status_code,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr0 WHERE rr0.reservation_id = r.id AND rr0.deleted_at IS NULL) AS room_count')
                ->join('pms_reservations r', 'r.id = rr.reservation_id')
                ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
                ->join('pms_room_statuses rs', 'rs.id = rm.status_id', 'left')
                ->join('pms_room_types rt', 'rt.id = rr.room_type_id', 'left')
                ->join('pms_room_rates rate', 'rate.id = rr.room_rate_id', 'left')
                ->where('r.deleted_at', null)
                ->where('rr.deleted_at', null)
                ->where('r.status', 'Checked-In');

            if ($bookingType === 'personal') {
                $qb->where('r.is_group', 0);
            } elseif ($bookingType === 'group') {
                $qb->where('r.is_group', 1);
            }

            if ($search !== '') {
                $qb->groupStart()
                    ->like('r.booking_code', $search)
                    ->orLike('rr.guest_names', $search)
                    ->orLike('rm.room_number', $search)
                    ->orLike('g.first_name', $search)
                    ->orLike('g.last_name', $search)
                    ->orLike('g.phone', $search)
                    ->orLike('r.group_name', $search)
                    ->orLike('r.company_name', $search)
                ->groupEnd();
            }

            $folios = $qb->orderBy('rm.room_number', 'ASC')->orderBy('r.id', 'DESC')->orderBy('rr.id', 'ASC')->get()->getResultArray();
            $resIds = array_values(array_unique(array_map('intval', array_column($folios, 'id'))));

            $ledgerMap = $this->folioModel->getLedgerTotalsByReservations($resIds);

            $roomLedgerMap = [];
            if (! empty($resIds)) {
                $fRows = $db->table('pms_folios f')
                    ->select('f.reservation_id, f.room_id, tt.type AS debit_credit, SUM(f.total_amount) AS sum_amt')
                    ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
                    ->whereIn('f.reservation_id', $resIds)
                    ->where('f.deleted_at', null)
                    ->where('f.room_id IS NOT NULL', null, false)
                    ->groupBy('f.reservation_id, f.room_id, tt.type')
                    ->get()
                    ->getResultArray();
                foreach ($fRows as $fr) {
                    $k = (int) $fr['reservation_id'] . ':' . (int) $fr['room_id'];
                    if (! isset($roomLedgerMap[$k])) {
                        $roomLedgerMap[$k] = ['debits' => 0.0, 'credits' => 0.0];
                    }
                    if (($fr['debit_credit'] ?? 'DEBIT') === 'CREDIT') {
                        $roomLedgerMap[$k]['credits'] += (float) $fr['sum_amt'];
                    } else {
                        $roomLedgerMap[$k]['debits'] += (float) $fr['sum_amt'];
                    }
                }
            }

            foreach ($folios as &$f) {
                $rid        = (int) $f['id'];
                $lineRoomId = (int) ($f['line_room_id'] ?? 0);
                $f['adults']   = (int) ($f['line_adults'] ?? $f['adults'] ?? 1);
                $f['children'] = (int) ($f['line_children'] ?? $f['children'] ?? 0);

                $occName = trim((string) ($f['line_guest_names'] ?? ''));
                $f['display_guest_name'] = $occName !== ''
                    ? $occName
                    : trim(($f['first_name'] ?? '') . ' ' . ($f['last_name'] ?? '') . (! empty($f['guest_title']) ? ', ' . $f['guest_title'] : ''));

                $f['folio_debits']  = $ledgerMap[$rid]['debits'] ?? 0.0;
                $f['folio_credits'] = $ledgerMap[$rid]['credits'] ?? 0.0;
                $f['tx_count']      = $ledgerMap[$rid]['tx_count'] ?? 0;

                $rk = $rid . ':' . $lineRoomId;
                if ($lineRoomId > 0 && isset($roomLedgerMap[$rk])) {
                    $f['folio_balance'] = round($roomLedgerMap[$rk]['debits'] - $roomLedgerMap[$rk]['credits'], 2);
                } else {
                    $f['folio_balance'] = round($f['folio_debits'] - $f['folio_credits'], 2);
                }
                $f['live_balance'] = $f['folio_balance'];

                $ci = strtotime($f['check_in_date']);
                $co = strtotime($f['check_out_date']);
                $f['nights'] = max(1, (int) round(($co - $ci) / 86400));

                $linePrice       = (float) ($f['line_price_per_night'] ?? 0);
                $totalRoomNights = max(1, $f['nights'] * max(1, (int) ($f['room_count'] ?? 1)));
                $discPerNight    = ((float) ($f['discount_amount'] ?? 0)) / $totalRoomNights;
                $f['rate_after_disc'] = $linePrice > 0 ? max(0.0, round($linePrice - $discPerNight, 2)) : 0.0;
            }
            unset($f);
        } elseif (in_array($tab, ['out', 'group', 'find'], true)) {
            $qb = $db->table('pms_reservations r')
                ->select('r.*, g.title AS guest_title, g.first_name, g.last_name, g.phone AS guest_phone, g.guest_type, g.notes AS guest_notes,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr0 WHERE rr0.reservation_id = r.id AND rr0.deleted_at IS NULL) AS room_count,
                    (SELECT AVG(rr9.price_per_night) FROM pms_reservation_rooms rr9 WHERE rr9.reservation_id = r.id AND rr9.deleted_at IS NULL) AS avg_price_per_night,
                    (SELECT GROUP_CONCAT(DISTINCT rm.room_number ORDER BY rm.room_number SEPARATOR ", ")
                        FROM pms_reservation_rooms rr1
                        JOIN pms_rooms rm ON rm.id = rr1.room_id
                        WHERE rr1.reservation_id = r.id AND rr1.deleted_at IS NULL) AS room_numbers,
                    (SELECT GROUP_CONCAT(DISTINCT rt.code ORDER BY rt.code SEPARATOR ", ")
                        FROM pms_reservation_rooms rr2
                        JOIN pms_room_types rt ON rt.id = rr2.room_type_id
                        WHERE rr2.reservation_id = r.id AND rr2.deleted_at IS NULL) AS room_type_codes,
                    (SELECT GROUP_CONCAT(DISTINCT rate.code ORDER BY rate.code SEPARATOR ", ")
                        FROM pms_reservation_rooms rr3
                        JOIN pms_room_rates rate ON rate.id = rr3.room_rate_id
                        WHERE rr3.reservation_id = r.id AND rr3.deleted_at IS NULL) AS rate_codes,
                    (SELECT rs.code FROM pms_reservation_rooms rr4
                        JOIN pms_rooms rm4 ON rm4.id = rr4.room_id
                        JOIN pms_room_statuses rs ON rs.id = rm4.status_id
                        WHERE rr4.reservation_id = r.id AND rr4.deleted_at IS NULL AND rr4.room_id IS NOT NULL
                        LIMIT 1) AS room_status_code')
                ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                ->where('r.deleted_at', null);

            if ($tab === 'inhouse') {
                $qb->where('r.status', 'Checked-In');
            } elseif ($tab === 'out') {
                $qb->where('r.status', 'Checked-Out');
            } elseif ($tab === 'group') {
                $qb->where('r.is_group', 1);
            } elseif ($tab === 'find' && $statusFilter !== '') {
                $qb->where('r.status', $statusFilter);
            }

            if ($tab !== 'group') {
                if ($bookingType === 'personal') {
                    $qb->where('r.is_group', 0);
                } elseif ($bookingType === 'group') {
                    $qb->where('r.is_group', 1);
                }
            }

            if ($search !== '') {
                $qb->groupStart()
                    ->like('r.booking_code', $search)
                    ->orLike('g.first_name', $search)
                    ->orLike('g.last_name', $search)
                    ->orLike('g.phone', $search)
                    ->orLike('r.group_name', $search)
                    ->orLike('r.company_name', $search)
                    ->orWhere("EXISTS (SELECT 1 FROM pms_reservation_rooms rrs JOIN pms_rooms rms ON rms.id = rrs.room_id WHERE rrs.reservation_id = r.id AND rrs.deleted_at IS NULL AND rms.room_number LIKE " . $db->escape('%' . $search . '%') . ")", null, false)
                ->groupEnd();
            }

            $folios = $qb->orderBy('r.id', 'DESC')->get()->getResultArray();

            // Attach live ledger debit/credit totals
            $resIds    = array_map('intval', array_column($folios, 'id'));
            $ledgerMap = $this->folioModel->getLedgerTotalsByReservations($resIds);
            foreach ($folios as &$f) {
                $rid                = (int) $f['id'];
                $f['folio_debits']  = $ledgerMap[$rid]['debits'] ?? 0.0;
                $f['folio_credits'] = $ledgerMap[$rid]['credits'] ?? 0.0;
                $f['tx_count']      = $ledgerMap[$rid]['tx_count'] ?? 0;
                $f['folio_balance'] = round($f['folio_debits'] - $f['folio_credits'], 2);
                $f['live_balance']  = $f['folio_balance'];

                $ci = strtotime($f['check_in_date']);
                $co = strtotime($f['check_out_date']);
                $f['nights'] = max(1, (int) round(($co - $ci) / 86400));

                $avgPrice        = (float) ($f['avg_price_per_night'] ?? 0);
                $totalRoomNights = max(1, $f['nights'] * max(1, (int) ($f['room_count'] ?? 1)));
                $discPerNight    = ((float) ($f['discount_amount'] ?? 0)) / $totalRoomNights;
                $f['rate_after_disc'] = $avgPrice > 0 ? max(0.0, round($avgPrice - $discPerNight, 2)) : 0.0;
            }
            unset($f);
        } elseif ($tab === 'billing') {
            $qb = $db->table('pms_folios f')
                ->select('f.*, r.booking_code, r.status AS res_status, r.group_name,
                    g.first_name, g.last_name,
                    rm.room_number,
                    tt.code AS type_code, tt.name AS type_name, tt.type AS debit_credit,
                    pt.name AS payment_method_name, p.ref_number,
                    u.username AS posted_by')
                ->join('pms_reservations r', 'r.id = f.reservation_id', 'left')
                ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                ->join('pms_rooms rm', 'rm.id = f.room_id', 'left')
                ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
                ->join('pms_payments p', 'p.folio_id = f.id AND p.deleted_at IS NULL', 'left')
                ->join('pms_payment_types pt', 'pt.id = p.payment_type_id', 'left')
                ->join('pms_users u', 'u.id = f.created_by', 'left')
                ->where('f.deleted_at', null);

            if ($txTypeFilter === 'DEBIT' || $txTypeFilter === 'CREDIT') {
                $qb->where('tt.type', $txTypeFilter);
            }
            if ($paymentTypeId > 0) {
                $qb->where('p.payment_type_id', $paymentTypeId);
            }
            if ($dateFrom !== '') {
                $qb->where('DATE(f.created_at) >=', $dateFrom);
            }
            if ($dateTo !== '') {
                $qb->where('DATE(f.created_at) <=', $dateTo);
            }
            if ($search !== '') {
                $qb->groupStart()
                    ->like('r.booking_code', $search)
                    ->orLike('g.first_name', $search)
                    ->orLike('g.last_name', $search)
                    ->orLike('f.description', $search)
                    ->orLike('rm.room_number', $search)
                    ->orLike('p.ref_number', $search)
                ->groupEnd();
            }

            $billingRows = $qb->orderBy('f.created_at', 'DESC')->orderBy('f.id', 'DESC')->limit(300)->get()->getResultArray();
            foreach ($billingRows as $row) {
                $amt = (float) ($row['total_amount'] ?? 0);
                if (($row['debit_credit'] ?? 'DEBIT') === 'CREDIT') {
                    $billingSummary['total_credit'] += $amt;
                } else {
                    $billingSummary['total_debit'] += $amt;
                }
            }
            $billingSummary['net']   = round($billingSummary['total_debit'] - $billingSummary['total_credit'], 2);
            $billingSummary['count'] = count($billingRows);
        }

        $tabTitles = [
            'inhouse' => ld('App.cashier_tab_inhouse'),
            'out'     => ld('App.cashier_tab_out'),
            'group'   => ld('App.cashier_tab_group'),
            'find'    => ld('App.cashier_tab_find'),
            'billing' => ld('App.cashier_tab_billing'),
        ];

        return view('front_office/folio/index', array_merge($this->viewData, [
            'title'           => ld('App.cashier_page_title') . ' — ' . ($tabTitles[$tab] ?? ''),
            'tab'             => $tab,
            'counts'          => $counts,
            'folios'          => $folios,
            'billing_rows'    => $billingRows,
            'billing_summary' => $billingSummary,
            'payment_types'   => $paymentTypes,
            'filters'         => [
                'q'               => $search,
                'booking_type'    => $bookingType,
                'status'          => $statusFilter,
                'tx_type'         => $txTypeFilter,
                'payment_type_id' => $paymentTypeId,
                'date_from'       => $dateFrom,
                'date_to'         => $dateTo,
            ],
        ]));
    }

    public function show($reservationId)
    {
        $reservationId = (int) $reservationId;
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation) {
            return redirect()->to('front-office/folio')->with('error', ld('App.no_data'));
        }

        $guestModel   = new GuestModel();
        $masterGuest  = $guestModel->find($reservation['guest_id']);
        $rooms        = $this->resRoomModel->getRoomsForReservation($reservationId);
        $transactions = $this->folioModel->getDetailedByReservation($reservationId);
        $payments     = $this->paymentModel->getDetailedByReservation($reservationId);

        // Personal single-room bookings use 1 unified folio; Group or Multi-Room bookings use Master + per-Room folios
        $isMultiFolio = ((int) ($reservation['is_group'] ?? 0) === 1) || (count($rooms) > 1);
        $singleRoomId = (! $isMultiFolio && ! empty($rooms[0]['room_id'])) ? (int) $rooms[0]['room_id'] : null;
        $singleRoomNo = (! $isMultiFolio && ! empty($rooms[0]['room_number'])) ? (string) $rooms[0]['room_number'] : '';

        if ($isMultiFolio) {
            $folios = [
                'master' => [
                    'name'         => ld('App.folio_master_label'),
                    'room_id'      => null,
                    'transactions' => [],
                    'debits'       => 0.0,
                    'credits'      => 0.0,
                    'balance'      => 0.0,
                ],
            ];

            foreach ($rooms as $r) {
                if (! empty($r['room_id'])) {
                    $folios['room_' . $r['room_id']] = [
                        'name'         => ld('App.room_short') . ' ' . $r['room_number'],
                        'room_id'      => (int) $r['room_id'],
                        'room_number'  => $r['room_number'],
                        'transactions' => [],
                        'debits'       => 0.0,
                        'credits'      => 0.0,
                        'balance'      => 0.0,
                    ];
                }
            }
        } else {
            $singleLabel = $singleRoomNo !== ''
                ? ld('App.folio_title') . ' — ' . ld('App.room_short') . ' ' . $singleRoomNo
                : ld('App.folio_title');

            $folios = [
                'single' => [
                    'name'         => $singleLabel,
                    'room_id'      => $singleRoomId,
                    'room_number'  => $singleRoomNo,
                    'transactions' => [],
                    'debits'       => 0.0,
                    'credits'      => 0.0,
                    'balance'      => 0.0,
                ],
            ];
        }

        $totalDebits         = 0.0;
        $totalCredits        = 0.0;
        $totalRefunds        = 0.0;
        $totalRebates        = 0.0;
        $hasRoomChargePosted = false;

        foreach ($transactions as $t) {
            $amt      = (float) ($t['total_amount'] ?? 0);
            $txCode   = strtoupper((string) ($t['type_code'] ?? ''));
            $isCredit = ($t['debit_credit'] ?? 'DEBIT') === 'CREDIT';
            $isRefund = in_array($txCode, ['REFUND', 'PAID_OUT'], true);
            $isRebate = $isCredit && $txCode !== 'PAYMENT';
            $signed   = $isCredit ? -$amt : $amt;

            if (in_array($txCode, ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP'], true)) {
                $hasRoomChargePosted = true;
            }

            if ($isCredit) {
                $totalCredits += $amt;
                if ($isRebate) {
                    $totalRebates += $amt;
                }
            } else {
                $totalDebits += $amt;
                if ($isRefund) {
                    $totalRefunds += $amt;
                }
            }

            if (! $isMultiFolio) {
                $targetKey = 'single';
            } else {
                $targetKey = 'master';
                if (! empty($t['room_id']) && isset($folios['room_' . $t['room_id']])) {
                    $targetKey = 'room_' . $t['room_id'];
                }
            }

            $folios[$targetKey]['transactions'][] = $t;
            if ($isCredit) {
                $folios[$targetKey]['credits'] += $amt;
            } else {
                $folios[$targetKey]['debits'] += $amt;
            }
            $folios[$targetKey]['balance'] += $signed;
        }

        $paymentTypeModel = new PaymentTypeModel();
        $extraChargeModel = new ExtraChargeModel();
        $nights           = max(1, (int) round((strtotime($reservation['check_out_date']) - strtotime($reservation['check_in_date'])) / 86400));
        $activeExtraCharges = array_values(array_filter(
            $extraChargeModel->getAllWithTxType(),
            static fn ($ec) => (int) ($ec['is_active'] ?? 0) === 1
        ));

        $taxServiceModel = new TaxServiceModel();
        $activeTaxRules  = $taxServiceModel->where('is_active', 1)
            ->orderBy('is_compound', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        // Load DB-driven Rebate Reason Categories & existing Rebate Requests for this reservation
        $db            = \Config\Database::connect();
        $rebateReasons = (new RebateReasonModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
        $rebateRequests = $db->table('pms_folio_rebate_requests rr')
            ->select('rr.*, u1.full_name AS requester_name, u2.full_name AS l1_name, u3.full_name AS final_name')
            ->join('pms_users u1', 'u1.id = rr.requested_by', 'left')
            ->join('pms_users u2', 'u2.id = rr.verified_l1_by', 'left')
            ->join('pms_users u3', 'u3.id = rr.approved_final_by', 'left')
            ->where('rr.reservation_id', $reservationId)
            ->where('rr.deleted_at', null)
            ->orderBy('rr.id', 'DESC')
            ->get()->getResultArray();

        $rebateSumByFolio = [];
        foreach ($rebateRequests as $rr) {
            if ($rr['status'] !== FolioRebateRequestModel::STATUS_REJECTED) {
                $ofid = (int) $rr['original_folio_id'];
                $rebateSumByFolio[$ofid] = ($rebateSumByFolio[$ofid] ?? 0.0) + (float) $rr['rebate_amount'];
            }
        }

        return view('front_office/folio/show', array_merge($this->viewData, [
            'title'                  => ld('App.folio_title') . ' — ' . $reservation['booking_code'],
            'reservation'            => $reservation,
            'masterGuest'            => $masterGuest,
            'rooms'                  => $rooms,
            'folios'                 => $folios,
            'is_multi_folio'         => $isMultiFolio,
            'single_room_id'         => $singleRoomId,
            'payments'               => $payments,
            'nights'                 => $nights,
            'total_debits'           => round($totalDebits, 2),
            'total_credits'          => round($totalCredits, 2),
            'total_refunds'          => round($totalRefunds, 2),
            'total_rebates'          => round($totalRebates, 2),
            'net_charges'            => round(max(0, $totalDebits - $totalRefunds - $totalRebates), 2),
            'net_payments'           => round(max(0, ($totalCredits - $totalRebates) - $totalRefunds), 2),
            'folio_balance'          => round($totalDebits - $totalCredits, 2),
            'can_checkout'           => FolioModel::isFolioReadyForCheckOut($totalDebits, $totalCredits, count($transactions), (float) ($reservation['total_amount'] ?? 0)),
            'has_room_charge_posted' => $hasRoomChargePosted,
            'transactionTypes'       => $this->transactionTypeModel->where('type', 'DEBIT')->whereNotIn('code', ['REFUND', 'PAID_OUT'])->orderBy('name', 'ASC')->findAll(),
            'paymentTypes'           => $paymentTypeModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
            'extraCharges'           => $activeExtraCharges,
            'global_tax_inclusive'   => $taxServiceModel->isGlobalTaxInclusive(),
            'active_tax_rules'       => $activeTaxRules,
            'rebate_reasons'         => $rebateReasons,
            'rebate_requests'        => $rebateRequests,
            'rebate_sum_by_folio'    => $rebateSumByFolio,
        ]));
    }

    /**
     * Post the reservation's stay room charges (per room line, respecting Master Tarif + tax rules) to the Folio.
     */
    public function postRoomCharge($reservationId)
    {
        $reservationId = (int) $reservationId;
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation) {
            return $this->respondFolio(false, ld('App.no_data'), 'front-office/folio');
        }

        $rooms = $this->resRoomModel->getRoomsForReservation($reservationId);
        if (empty($rooms)) {
            return $this->respondFolio(false, ld('App.no_data'), 'front-office/folio/' . $reservationId);
        }

        $rcCode = (int) ($reservation['is_group'] ?? 0) === 1 ? 'ROOM_GROUP' : 'ROOM_CHARGE';
        $rcType = $this->transactionTypeModel->where('code', $rcCode)->first()
            ?: $this->transactionTypeModel->where('code', 'ROOM_CHARGE')->first()
            ?: $this->transactionTypeModel->where('type', 'DEBIT')->first();

        if (! $rcType) {
            return $this->respondFolio(false, ld('App.err_tx_type_missing'), 'front-office/folio/' . $reservationId);
        }

        $roomRateModel  = new RoomRateModel();
        $dailyRateModel = new \App\Models\ReservationDailyRateModel();
        $taxModel       = new TaxServiceModel();
        $nights         = max(1, (int) round((strtotime($reservation['check_out_date']) - strtotime($reservation['check_in_date'])) / 86400));
        $userId         = (int) (session('pms_user_id') ?? 0) ?: null;
        $ovByRoom       = $dailyRateModel->getGroupedByRoomIds(array_map('intval', array_column($rooms, 'id')));

        $db = \Config\Database::connect();
        $db->transStart();

        $preparedLines = [];
        $totalGross    = 0.0;
        foreach ($rooms as $rm) {
            $rmOv = $ovByRoom[(int) $rm['id']] ?? [];
            if (! empty($rmOv)) {
                // Daily Rate Schedule configured for this room: post 1 line per night with its exact room_rate_id & breakdown
                $sched = $dailyRateModel->resolveNightlyScheduleForRoom($rm, $reservation['check_in_date'], $reservation['check_out_date'], $rmOv);
                foreach ($sched as $ns) {
                    $subtotal   = round((float) $ns['price_per_night'], 2);
                    $isTax      = (bool) ($ns['is_taxable'] ?? true);
                    $isSvc      = (bool) ($ns['is_serviceable'] ?? $isTax);
                    $isNett     = (bool) $ns['is_tax_inclusive'];
                    $rateCoaId  = ! empty($ns['coa_id']) ? (int) $ns['coa_id'] : (! empty($rcType['coa_id']) ? (int) $rcType['coa_id'] : null);
                    $taxRes     = $taxModel->calculateChargeTax($subtotal, 'ROOM', $isTax, $isNett, null, $isSvc);
                    $taxAmount  = (float) $taxRes['total_added'];
                    $grossTotal = (float) $taxRes['grand_total'];
                    $taxRatePct = (float) $taxRes['tax_rate_pct'];

                    $descParts = [
                        'Room Charge [' . $ns['stay_date'] . ']',
                        $rm['room_type_name'] ?? '',
                        ! empty($ns['room_rate_code']) ? '(' . $ns['room_rate_code'] . ')' : '',
                        ! empty($rm['room_number']) ? 'RM ' . $rm['room_number'] : '',
                    ];

                    $preparedLines[] = [
                        'room_id'      => ! empty($rm['room_id']) ? (int) $rm['room_id'] : null,
                        'rate_plan_id' => $ns['rate_plan_id'],
                        'room_rate_id' => $ns['room_rate_id'],
                        'coa_id'       => $rateCoaId,
                        'qty'          => 1,
                        'description'  => implode(' • ', array_filter($descParts)),
                        'subtotal'     => $subtotal,
                        'tax_rate_pct' => $taxRatePct,
                        'tax_amount'   => round($taxAmount, 2),
                        'gross_total'  => round($grossTotal, 2),
                    ];
                    $totalGross += $grossTotal;
                }
                continue;
            }

            $subtotal       = round((float) $rm['price_per_night'] * $nights, 2);
            $isTaxable      = true;
            $isServiceable  = true;
            $isTaxInclusive = $taxModel->isGlobalTaxInclusive();
            $rateCoaId      = ! empty($rcType['coa_id']) ? (int) $rcType['coa_id'] : null;
            $ratePlanId     = ! empty($rm['rate_plan_id']) ? (int) $rm['rate_plan_id'] : null;

            if (! empty($rm['room_rate_id'])) {
                $rate = $roomRateModel->findRateForRoomType((int) $rm['room_rate_id'], (int) ($rm['room_type_id'] ?? 0));
                if ($rate) {
                    $calc           = $this->reservationModel->calculateStayPrice($rate, $reservation['check_in_date'], $reservation['check_out_date']);
                    $subtotal       = (float) $calc['subtotal'];
                    $isTaxable      = (bool) ($calc['is_taxable'] ?? true);
                    $isServiceable  = (bool) ($calc['is_serviceable'] ?? $isTaxable);
                    $isTaxInclusive = (bool) $calc['is_tax_inclusive'];
                    if (! empty($rate['coa_id'])) {
                        $rateCoaId = (int) $rate['coa_id'];
                    }
                    if (! $ratePlanId && ! empty($rate['rate_plan_id'])) {
                        $ratePlanId = (int) $rate['rate_plan_id'];
                    }
                }
            }

            $taxRes     = $taxModel->calculateChargeTax($subtotal, 'ROOM', $isTaxable, $isTaxInclusive, null, $isServiceable);
            $taxAmount  = (float) $taxRes['total_added'];
            $grossTotal = (float) $taxRes['grand_total'];
            $taxRatePct = (float) $taxRes['tax_rate_pct'];

            $descParts = [
                'Room Charge',
                $rm['room_type_name'] ?? '',
                ! empty($rm['room_rate_code']) ? '(' . $rm['room_rate_code'] . ')' : '',
                $nights . 'N',
                ! empty($rm['room_number']) ? 'RM ' . $rm['room_number'] : '',
            ];

            $preparedLines[] = [
                'room_id'      => ! empty($rm['room_id']) ? (int) $rm['room_id'] : null,
                'rate_plan_id' => $ratePlanId,
                'room_rate_id' => ! empty($rm['room_rate_id']) ? (int) $rm['room_rate_id'] : null,
                'coa_id'       => $rateCoaId,
                'qty'          => $nights,
                'description'  => implode(' • ', array_filter($descParts)),
                'subtotal'     => round($subtotal, 2),
                'tax_rate_pct' => $taxRatePct,
                'tax_amount'   => round($taxAmount, 2),
                'gross_total'  => round($grossTotal, 2),
            ];
            $totalGross += $grossTotal;
        }

        // Allocate reservation discount_amount across room lines so posted Folio charges equal net price after discount
        $resDiscount    = max(0.0, (float) ($reservation['discount_amount'] ?? 0));
        $remainingDisc  = min($resDiscount, $totalGross);
        $lineCount      = count($preparedLines);

        foreach ($preparedLines as $idx => $line) {
            $discShare = 0.0;
            if ($remainingDisc > 0 && $line['gross_total'] > 0) {
                if ($idx === $lineCount - 1) {
                    $discShare = min($line['gross_total'], round($remainingDisc, 2));
                } else {
                    $share     = $totalGross > 0 ? round($resDiscount * ($line['gross_total'] / $totalGross), 2) : 0.0;
                    $discShare = min($line['gross_total'], $remainingDisc, $share);
                }
                $remainingDisc = max(0.0, round($remainingDisc - $discShare, 2));
            }

            $lineQty       = max(1, (int) ($line['qty'] ?? $nights));
            $netTotal      = max(0.0, round($line['gross_total'] - $discShare, 2));
            $netUnitAmount = round($netTotal / $lineQty, 2);

            $newFolioId = (int) $this->folioModel->insert([
                'reservation_id'      => $reservationId,
                'room_id'             => $line['room_id'],
                'transaction_type_id' => (int) $rcType['id'],
                'rate_plan_id'        => $line['rate_plan_id'] ?? null,
                'room_rate_id'        => $line['room_rate_id'] ?? null,
                'coa_id'              => $line['coa_id'],
                'description'         => $line['description'],
                'qty'                 => $lineQty,
                'amount'              => $netUnitAmount,
                'subtotal'            => $line['subtotal'],
                'discount_amount'     => round($discShare, 2),
                'tax_rate'            => $line['tax_rate_pct'],
                'tax_amount'          => $line['tax_amount'],
                'total_amount'        => $netTotal,
                'is_paid'             => 0,
                'created_by'          => $userId,
            ], true);

            JournalEntryModel::postForFolio($newFolioId, $line['coa_id'], null, JournalEntryModel::STATUS_DRAFT, $line['rate_plan_id'] ?? null, $line['room_rate_id'] ?? null);
        }

        $this->folioModel->recalculateReservationFinancials($reservationId);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->respondFolio(false, ld('App.save_error'), 'front-office/folio/' . $reservationId);
        }

        return $this->respondFolio(true, ld('App.folio_room_charge_posted'), 'front-office/folio/' . $reservationId);
    }

    public function postCharge()
    {
        $reservationId = (int) $this->request->getPost('reservation_id');
        $extraChargeId = (int) $this->request->getPost('extra_charge_id');
        $txTypeId      = (int) $this->request->getPost('transaction_type_id');
        $roomId        = (int) $this->request->getPost('room_id') ?: null;
        $description   = trim((string) $this->request->getPost('description'));
        $qty           = max(1, (int) ($this->request->getPost('qty') ?: 1));
        $unitAmount    = (float) $this->request->getPost('amount');

        // Post Charge MUST come from Master Extra Charge Item (no manual ad-hoc entry)
        if ($extraChargeId <= 0) {
            $msg = service('request')->getLocale() === 'id'
                ? 'Post Charge wajib memilih item dari Master Charge Item.'
                : 'Post Charge requires selecting an item from Master Charge Items.';
            return $this->respondFolio(false, $msg, 'front-office/folio/' . $reservationId);
        }

        $ec = (new ExtraChargeModel())->find($extraChargeId);
        if (! $ec) {
            $msg = service('request')->getLocale() === 'id'
                ? 'Master Charge Item tidak ditemukan atau sudah dihapus.'
                : 'Selected Master Charge Item was not found.';
            return $this->respondFolio(false, $msg, 'front-office/folio/' . $reservationId);
        }

        $resolvedCoaId    = ! empty($ec['coa_id']) ? (int) $ec['coa_id'] : null;
        if (! empty($ec['transaction_type_id'])) {
            $txTypeId = (int) $ec['transaction_type_id'];
        }
        // Strictly enforce Unit Price from Master Extra Charge table (never allow client price override)
        $unitAmount       = round((float) ($ec['price'] ?? 0), 2);
        $scope            = TaxServiceModel::mapCategoryToScope((string) ($ec['category'] ?? 'OTHER'));
        // Strictly enforce Master Extra Charge Tax & Service flags (separate Tax vs Service, Nett vs ++)
        $applyTax         = (int) ($ec['is_taxable'] ?? 0) === 1;
        $applyService     = array_key_exists('is_serviceable', $ec) && $ec['is_serviceable'] !== null
            ? ((int) $ec['is_serviceable'] === 1)
            : $applyTax;
        $itemTaxInclusive = (int) ($ec['is_tax_inclusive'] ?? 0) === 1;

        if ($txTypeId > 0) {
            $tt = $this->transactionTypeModel->find($txTypeId);
            if (! $resolvedCoaId && $tt) {
                $ttPrimary = (($tt['type'] ?? 'DEBIT') === 'CREDIT')
                    ? ($tt['debit_coa_id'] ?? $tt['coa_id'] ?? null)
                    : ($tt['credit_coa_id'] ?? $tt['coa_id'] ?? null);
                if (! empty($ttPrimary)) {
                    $resolvedCoaId = (int) $ttPrimary;
                }
            }
        }

        if ($reservationId <= 0 || $txTypeId <= 0 || $unitAmount <= 0 || $description === '') {
            return $this->respondFolio(false, ld('App.err_folio_missing_fields'), 'front-office/folio/' . $reservationId);
        }

        $subtotal   = round($unitAmount * $qty, 2);
        $taxModel   = new TaxServiceModel();
        $taxRes     = $taxModel->calculateChargeTax($subtotal, $scope, $applyTax, $itemTaxInclusive, null, $applyService);
        $taxAmount  = (float) $taxRes['total_added'];
        $total      = (float) $taxRes['grand_total'];
        $taxRatePct = (float) $taxRes['tax_rate_pct'];

        $db = \Config\Database::connect();
        $db->transStart();

        $newFolioId = (int) $this->folioModel->insert([
            'reservation_id'      => $reservationId,
            'room_id'             => $roomId,
            'transaction_type_id' => $txTypeId,
            'extra_charge_id'     => $extraChargeId > 0 ? $extraChargeId : null,
            'coa_id'              => $resolvedCoaId,
            'description'         => $description,
            'qty'                 => $qty,
            'amount'              => round($unitAmount, 2),
            'subtotal'            => $subtotal,
            'discount_amount'     => 0,
            'tax_rate'            => $taxRatePct,
            'tax_amount'          => round($taxAmount, 2),
            'total_amount'        => round($total, 2),
            'is_paid'             => 0,
            'created_by'          => (int) (session('pms_user_id') ?? 0) ?: null,
        ], true);

        JournalEntryModel::postForFolio($newFolioId, $resolvedCoaId);

        $this->folioModel->recalculateReservationFinancials($reservationId);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->respondFolio(false, ld('App.save_error'), 'front-office/folio/' . $reservationId);
        }

        return $this->respondFolio(true, ld('App.folio_charge_posted'), 'front-office/folio/' . $reservationId);
    }

    public function transferItem()
    {
        $folioId      = (int) $this->request->getPost('folio_id');
        $targetRoomId = (int) $this->request->getPost('target_room_id') ?: null;

        $folio = $this->folioModel->find($folioId);
        if (! $folio) {
            return $this->respondFolio(false, ld('App.no_data'), 'front-office/folio');
        }

        $this->folioModel->update($folioId, ['room_id' => $targetRoomId]);

        return $this->respondFolio(true, ld('App.folio_item_transferred'), 'front-office/folio/' . $folio['reservation_id']);
    }

    /**
     * Strict Hotel Audit Trail (USALI): Guest Folio entries are append-only and CANNOT be deleted.
     * Corrections must be posted via Rebate / Allowance (for charges) or Refund Deposit (for payments).
     */
    public function voidItem($folioId)
    {
        $folioId = (int) $folioId;
        $folio   = $this->folioModel->find($folioId);
        $target  = $folio ? ('front-office/folio/' . (int) $folio['reservation_id']) : 'front-office/folio';

        return $this->respondFolio(false, ld('App.folio_err_delete_forbidden'), $target);
    }

    /**
     * Stage 1 of 3-Stage Hotel Rebate SOP:
     * Cashier submits a Rebate / Allowance Request (Pending L1).
     * Does NOT post to Guest Folio or GL Journal until:
     *   Stage 2: Dept Head Verification (FOM / OM)
     *   Stage 3: Final Approval (Income Audit / CA / GM) -> Posts Credit REBATE to Folio & USALI Journal.
     */
    public function rebateItem()
    {
        $folioId       = (int) $this->request->getPost('folio_id');
        $reasonId      = (int) $this->request->getPost('reason_id');
        $amount        = round((float) $this->request->getPost('amount'), 2);
        $reasonDetail  = trim((string) $this->request->getPost('reason'));
        $supportingRef = trim((string) $this->request->getPost('supporting_ref'));

        $orig = $this->folioModel->find($folioId);
        if (! $orig) {
            return $this->respondFolio(false, ld('App.no_data'), 'front-office/folio');
        }

        $reservationId = (int) $orig['reservation_id'];
        if ($amount <= 0 || $reasonId <= 0 || $reasonDetail === '') {
            return $this->respondFolio(false, ld('App.folio_err_rebate_required'), 'front-office/folio/' . $reservationId);
        }

        $reasonRow = (new RebateReasonModel())->find($reasonId);
        if (! $reasonRow) {
            return $this->respondFolio(false, ld('App.folio_err_rebate_required'), 'front-office/folio/' . $reservationId);
        }

        $origTx   = ! empty($orig['transaction_type_id']) ? $this->transactionTypeModel->find((int) $orig['transaction_type_id']) : null;
        $origCode = strtoupper((string) ($origTx['code'] ?? ''));
        $origType = strtoupper((string) ($origTx['type'] ?? 'DEBIT'));

        if ($origType !== 'DEBIT' || in_array($origCode, ['REFUND', 'PAID_OUT'], true)) {
            return $this->respondFolio(false, ld('App.folio_err_rebate_charge_only'), 'front-office/folio/' . $reservationId);
        }

        $db = \Config\Database::connect();
        // Check remaining refundable/rebatable balance on this specific charge (sum of Pending + Approved requests)
        $alreadyRow = $db->table('pms_folio_rebate_requests')
            ->selectSum('rebate_amount')
            ->where('original_folio_id', $folioId)
            ->where('deleted_at', null)
            ->where('status !=', FolioRebateRequestModel::STATUS_REJECTED)
            ->get()->getRowArray();
        $alreadyAmt = round((float) ($alreadyRow['rebate_amount'] ?? 0), 2);
        $origTotal  = round((float) ($orig['total_amount'] ?? 0), 2);
        $remaining  = max(0.0, round($origTotal - $alreadyAmt, 2));

        if ($amount > $remaining + 0.01) {
            return $this->respondFolio(
                false,
                str_replace('{max}', 'Rp ' . number_format($remaining, 0, ',', '.'), ld('App.folio_err_rebate_exceeds')),
                'front-office/folio/' . $reservationId
            );
        }

        // Resolve matching USALI contra-revenue COA (42099 for F&B, 41019 for Room/Other)
        $isFnb       = in_array($origCode, ['FNB', 'FNB_RESTAURANT', 'FNB_RS', 'ROOM_SERVICE', 'RESTAURANT', 'BAR', 'MINIBAR'], true);
        $contraCoaId = $isFnb
            ? JournalEntryModel::resolveCoaId(['42099', '41019', '41010'])
            : JournalEntryModel::resolveCoaId(['41019', '41010']);

        $bizDate   = $this->getBusinessDate();
        $bizNow    = $this->getBusinessTimestamp();
        $prefix    = 'RBT-' . str_replace('-', '', $bizDate) . '-';
        $seq       = (int) $db->table('pms_folio_rebate_requests')->like('voucher_no', $prefix, 'after')->countAllResults() + 1;
        $voucherNo = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
        $userId    = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $locale    = service('request')->getLocale() ?: 'id';
        $catLabel  = (string) ($locale === 'id' ? $reasonRow['name_id'] : $reasonRow['name_en']);

        $reqModel = new FolioRebateRequestModel();
        $reqModel->insert([
            'voucher_no'           => $voucherNo,
            'business_date'        => $bizDate,
            'reservation_id'       => $reservationId,
            'original_folio_id'    => $folioId,
            'room_id'              => ! empty($orig['room_id']) ? (int) $orig['room_id'] : null,
            'reason_id'            => $reasonId,
            'reason_category'      => $catLabel,
            'reason_detail'        => $reasonDetail,
            'supporting_ref'       => $supportingRef !== '' ? $supportingRef : null,
            'original_description' => (string) ($orig['description'] ?? 'Charge'),
            'original_amount'      => $origTotal,
            'rebate_amount'        => $amount,
            'contra_coa_id'        => $contraCoaId,
            'status'               => FolioRebateRequestModel::STATUS_PENDING_L1,
            'requested_by'         => $userId,
            'requested_at'         => $bizNow,
        ]);

        return $this->respondFolio(
            true,
            str_replace('{no}', $voucherNo, ld('App.rebate_msg_submitted')),
            'front-office/folio/' . $reservationId
        );
    }

    public function addPayment()
    {
        $reservationId = (int) $this->request->getPost('reservation_id');
        $paymentTypeId = (int) $this->request->getPost('payment_type_id');
        $roomId        = (int) $this->request->getPost('room_id') ?: null;
        $amount        = (float) $this->request->getPost('amount');
        $refNumber     = trim((string) $this->request->getPost('ref_number'));
        $remarks       = trim((string) $this->request->getPost('remarks'));

        if ($reservationId <= 0 || $paymentTypeId <= 0 || $amount <= 0) {
            return $this->respondFolio(false, ld('App.err_folio_missing_fields'), 'front-office/folio/' . $reservationId);
        }

        $paymentTxType = $this->transactionTypeModel->where('code', 'PAYMENT')->first()
            ?: $this->transactionTypeModel->where('type', 'CREDIT')->first();

        if (! $paymentTxType) {
            return $this->respondFolio(false, ld('App.err_tx_type_missing'), 'front-office/folio/' . $reservationId);
        }

        $paymentType     = (new PaymentTypeModel())->find($paymentTypeId);
        $paymentMethodNm = $paymentType['name'] ?? 'Payment';
        $userId          = (int) (session('pms_user_id') ?? 0) ?: null;

        $db = \Config\Database::connect();
        $db->transStart();

        $desc = $paymentMethodNm
            . ($remarks !== '' ? ' — ' . $remarks : '')
            . ($refNumber !== '' ? ' [Ref: ' . $refNumber . ']' : '');

        $newFolioId = (int) $this->folioModel->insert([
            'reservation_id'      => $reservationId,
            'room_id'             => $roomId,
            'transaction_type_id' => (int) $paymentTxType['id'],
            'description'         => $desc,
            'qty'                 => 1,
            'amount'              => round($amount, 2),
            'subtotal'            => round($amount, 2),
            'discount_amount'     => 0,
            'tax_rate'            => 0,
            'tax_amount'          => 0,
            'total_amount'        => round($amount, 2),
            'is_paid'             => 1,
            'created_by'          => $userId,
        ], true);

        $newPaymentId = (int) $this->paymentModel->insert([
            'reservation_id'  => $reservationId,
            'folio_id'        => $newFolioId,
            'payment_type_id' => $paymentTypeId,
            'amount'          => round($amount, 2),
            'payment_date'    => $this->getBusinessTimestamp(),
            'ref_number'      => $refNumber !== '' ? $refNumber : null,
            'remarks'         => $remarks !== '' ? $remarks : null,
            'created_by'      => $userId,
        ], true);

        JournalEntryModel::postForPayment($newPaymentId);

        $this->folioModel->recalculateReservationFinancials($reservationId);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->respondFolio(false, ld('App.save_error'), 'front-office/folio/' . $reservationId);
        }

        return $this->respondFolio(true, ld('App.folio_payment_posted'), 'front-office/folio/' . $reservationId);
    }

    /**
     * Refund Excess Deposit / Paid-Out to Guest:
     * - Posts a DEBIT REFUND row into pms_folios (brings negative folio balance back to Rp 0 so Check-Out unlocks)
     * - Posts a NEGATIVE payment row into pms_payments (feeds DRR 'Paid Out / Refund Deposit')
     * - Posts balanced USALI DRAFT Journal via JournalEntryModel::postForPayment():
     *     DR 11020 AR Guest Ledger (or 21040 Unearned Revenue if Reserved)
     *     CR Payment COA (11010 Cash FO / 11040 Bank BCA / etc.)
     */
    public function refundDeposit()
    {
        $reservationId = (int) $this->request->getPost('reservation_id');
        $paymentTypeId = (int) $this->request->getPost('payment_type_id');
        $roomId        = (int) $this->request->getPost('room_id') ?: null;
        $amount        = round((float) $this->request->getPost('amount'), 2);
        $refNumber     = trim((string) $this->request->getPost('ref_number'));
        $remarks       = trim((string) $this->request->getPost('remarks'));

        if ($reservationId <= 0 || $paymentTypeId <= 0 || $amount <= 0) {
            return $this->respondFolio(false, ld('App.err_folio_missing_fields'), 'front-office/folio/' . $reservationId);
        }

        $reservation = $this->reservationModel->find($reservationId);
        if (! $reservation) {
            return $this->respondFolio(false, ld('App.no_data'), 'front-office/folio');
        }

        // Guard: cannot refund more than total net payments received on this reservation
        $db         = \Config\Database::connect();
        $paidRow    = $db->table('pms_payments')
            ->selectSum('amount')
            ->where('reservation_id', $reservationId)
            ->where('deleted_at', null)
            ->get()->getRowArray();
        $netPaidDb  = round((float) ($paidRow['amount'] ?? 0), 2);
        $ledger     = $this->folioModel->getLedgerTotalsByReservations([$reservationId])[$reservationId]
            ?? ['debits' => 0.0, 'credits' => 0.0];
        $maxAllowed = max($netPaidDb, round((float) $ledger['credits'], 2));

        if ($amount > $maxAllowed + 0.01) {
            return $this->respondFolio(
                false,
                str_replace('{max}', 'Rp ' . number_format($maxAllowed, 0, ',', '.'), ld('App.folio_err_refund_exceeds_paid')),
                'front-office/folio/' . $reservationId
            );
        }

        // Ensure REFUND transaction type exists (DEBIT, DR 11020)
        $refundTxType = $this->transactionTypeModel->where('code', 'REFUND')->first();
        if (! $refundTxType) {
            $arCoaId = JournalEntryModel::resolveCoaId(['11020', '11010']);
            $newTxId = (int) $this->transactionTypeModel->insert([
                'code'          => 'REFUND',
                'name'          => 'Refund Deposit / Paid Out',
                'type'          => 'DEBIT',
                'coa_id'        => $arCoaId,
                'debit_coa_id'  => $arCoaId,
                'credit_coa_id' => null,
            ], true);
            $refundTxType = $this->transactionTypeModel->find($newTxId);
        }

        if (! $refundTxType) {
            return $this->respondFolio(false, ld('App.err_tx_type_missing'), 'front-office/folio/' . $reservationId);
        }

        $paymentType     = (new PaymentTypeModel())->find($paymentTypeId);
        $paymentMethodNm = $paymentType['name'] ?? 'Cash';
        $userId          = (int) (session('pms_user_id') ?? 0) ?: null;

        $db->transStart();

        $desc = 'Refund Deposit (' . $paymentMethodNm . ')'
            . ($remarks !== '' ? ' — ' . $remarks : '')
            . ($refNumber !== '' ? ' [Ref: ' . $refNumber . ']' : '');

        $newFolioId = (int) $this->folioModel->insert([
            'reservation_id'      => $reservationId,
            'room_id'             => $roomId,
            'transaction_type_id' => (int) $refundTxType['id'],
            'description'         => $desc,
            'qty'                 => 1,
            'amount'              => $amount,
            'subtotal'            => $amount,
            'discount_amount'     => 0,
            'tax_rate'            => 0,
            'tax_amount'          => 0,
            'total_amount'        => $amount,
            'is_paid'             => 1,
            'created_by'          => $userId,
        ], true);

        // Negative amount in pms_payments triggers DRR PAID_OUT & USALI Refund Journal in postForPayment()
        $newPaymentId = (int) $this->paymentModel->insert([
            'reservation_id'  => $reservationId,
            'folio_id'        => $newFolioId,
            'payment_type_id' => $paymentTypeId,
            'amount'          => -$amount,
            'payment_date'    => $this->getBusinessTimestamp(),
            'ref_number'      => $refNumber !== '' ? $refNumber : null,
            'remarks'         => $remarks !== '' ? ('Refund: ' . $remarks) : 'Refund Excess Deposit',
            'created_by'      => $userId,
        ], true);

        JournalEntryModel::postForPayment($newPaymentId);

        $this->folioModel->recalculateReservationFinancials($reservationId);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->respondFolio(false, ld('App.save_error'), 'front-office/folio/' . $reservationId);
        }

        return $this->respondFolio(true, ld('App.folio_refund_posted'), 'front-office/folio/' . $reservationId);
    }

    /**
     * Save or update reservation special_requests and guest profile notes directly from Folio.
     */
    public function saveNotes($reservationId)
    {
        $reservationId = (int) $reservationId;
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation) {
            return redirect()->to('front-office/folio')->with('error', ld('App.no_data'));
        }

        $specialReq = trim((string) $this->request->getPost('special_requests'));
        $cashierRem = trim((string) $this->request->getPost('cashier_remark'));
        $guestNotes = trim((string) $this->request->getPost('guest_notes'));

        // Check In Remark is set at Check-In/Reservation stage and intentionally locked from Folio edits.
        $this->reservationModel->update($reservationId, [
            'special_requests' => $specialReq !== '' ? $specialReq : null,
            'cashier_remark'   => $cashierRem !== '' ? $cashierRem : null,
        ]);

        if (! empty($reservation['guest_id'])) {
            (new GuestModel())->update((int) $reservation['guest_id'], [
                'notes' => $guestNotes !== '' ? $guestNotes : null,
            ]);
        }

        return redirect()->to('front-office/folio/' . $reservationId)->with('success', ld('App.folio_notes_saved_ok'));
    }

    /**
     * Printable Guest Folio Invoice using Hotel Profile + Invoice Template + Active Bank Accounts.
     */
    public function invoice($reservationId)
    {
        $reservationId = (int) $reservationId;
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation) {
            return redirect()->to('front-office/folio')->with('error', ld('App.no_data'));
        }

        $guest        = (new GuestModel())->find($reservation['guest_id']);
        $rooms        = $this->resRoomModel->getRoomsForReservation($reservationId);
        $transactions = $this->folioModel->getDetailedByReservation($reservationId);
        $payments     = $this->paymentModel->getDetailedByReservation($reservationId);

        // Optional per-room filter (?room_id=XX) for Individual Room Invoice on Group / Multi-Room bookings
        $filterRoomId = (int) ($this->request->getGet('room_id') ?? 0);
        $invoiceRoom  = null;
        if ($filterRoomId > 0) {
            foreach ($rooms as $rmRow) {
                if ((int) ($rmRow['room_id'] ?? 0) === $filterRoomId) {
                    $invoiceRoom = $rmRow;
                    break;
                }
            }
            if ($invoiceRoom) {
                $rooms        = [$invoiceRoom];
                $transactions = array_values(array_filter(
                    $transactions,
                    static fn ($t) => (int) ($t['room_id'] ?? 0) === $filterRoomId
                ));
                $folioIdsInRoom = array_map('intval', array_column($transactions, 'id'));
                $payments       = array_values(array_filter(
                    $payments,
                    static fn ($p) => in_array((int) ($p['folio_id'] ?? 0), $folioIdsInRoom, true)
                ));
            }
        }

        $company = (new CompanyModel())->where('is_default', 1)->first()
            ?: (new CompanyModel())->first();

        $template = (new InvoiceTemplateModel())
            ->where('document_type', 'FOLIO')
            ->where('is_active', 1)
            ->orderBy('is_default', 'DESC')
            ->first()
            ?: (new InvoiceTemplateModel())->where('is_active', 1)->first();

        $bankAccounts = (new BankAccountModel())
            ->where('is_active', 1)
            ->where('show_on_invoice', 1)
            ->orderBy('is_default', 'DESC')
            ->findAll();

        $paymentTypes = (new PaymentTypeModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        $totalDebits  = 0.0;
        $totalCredits = 0.0;
        foreach ($transactions as $t) {
            $amt = (float) ($t['total_amount'] ?? 0);
            if (($t['debit_credit'] ?? 'DEBIT') === 'CREDIT') {
                $totalCredits += $amt;
            } else {
                $totalDebits += $amt;
            }
        }

        $nights        = max(1, (int) round((strtotime($reservation['check_out_date']) - strtotime($reservation['check_in_date'])) / 86400));
        $invoicePrefix = $template['prefix'] ?? 'INV/';
        $invoiceNumber = $invoicePrefix . date('Ymd', strtotime($reservation['created_at'] ?? 'now')) . '-' . str_pad((string) $reservation['id'], 5, '0', STR_PAD_LEFT);
        if ($invoiceRoom && ! empty($invoiceRoom['room_number'])) {
            $invoiceNumber .= '-RM' . $invoiceRoom['room_number'];
        }

        return view('front_office/folio/invoice', [
            'title'          => ld('App.folio_invoice_title') . ' — ' . $invoiceNumber,
            'invoice_number' => $invoiceNumber,
            'company'        => $company,
            'template'       => $template,
            'bank_accounts'  => $bankAccounts,
            'payment_types'  => $paymentTypes,
            'reservation'    => $reservation,
            'guest'          => $guest,
            'rooms'          => $rooms,
            'invoice_room'   => $invoiceRoom,
            'transactions'   => $transactions,
            'payments'       => $payments,
            'nights'         => $nights,
            'total_debits'   => round($totalDebits, 2),
            'total_credits'  => round($totalCredits, 2),
            'balance'        => round($totalDebits - $totalCredits, 2),
        ]);
    }

    private function respondFolio(bool $ok, string $message, string $redirectPath)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status'  => $ok ? 'success' : 'error',
                'message' => $message,
            ]);
        }

        return redirect()->to($redirectPath)->with($ok ? 'success' : 'error', $message);
    }
}
