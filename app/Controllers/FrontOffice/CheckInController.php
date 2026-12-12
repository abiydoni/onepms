<?php

namespace App\Controllers\FrontOffice;

use App\Controllers\BaseController;
use App\Models\FolioModel;
use App\Models\GuestModel;
use App\Models\GuestTypeModel;
use App\Models\PaymentModel;
use App\Models\PaymentTypeModel;
use App\Models\ReservationModel;
use App\Models\ReservationRoomModel;
use App\Models\RoomModel;
use App\Models\RoomRateModel;
use App\Models\RoomStatusModel;
use App\Models\TaxServiceModel;
use App\Models\TransactionTypeModel;

class CheckInController extends BaseController
{
    protected ReservationModel $reservationModel;
    protected ReservationRoomModel $resRoomModel;

    public function __construct()
    {
        $this->reservationModel = new ReservationModel();
        $this->resRoomModel     = new ReservationRoomModel();
    }

    public function index()
    {
        $tab          = (string) ($this->request->getGet('tab') ?: 'arrival');
        $allowedTabs  = ['arrival', 'inhouse', 'out', 'walkin', 'assignment'];
        if (! in_array($tab, $allowedTabs, true)) {
            $tab = 'arrival';
        }

        $search       = trim((string) $this->request->getGet('q'));
        $bookingType  = (string) ($this->request->getGet('booking_type') ?: '');
        $arrivalScope = (string) ($this->request->getGet('scope') ?: 'all'); // all, today, upcoming, overdue
        $assignFilter = (string) ($this->request->getGet('assign_filter') ?: 'all'); // all, unassigned, assigned
        $today        = $this->getBusinessDate();

        $db = \Config\Database::connect();

        // Tab summary counts (always accurate from DB)
        $counts = [
            'arrival'    => $db->table('pms_reservations')->where('deleted_at', null)->where('status', 'Reserved')->countAllResults(),
            'arrival_today' => $db->table('pms_reservations')->where('deleted_at', null)->where('status', 'Reserved')->where('check_in_date', $today)->countAllResults(),
            'inhouse'    => $db->table('pms_reservation_rooms rr')
                ->join('pms_reservations r', 'r.id = rr.reservation_id')
                ->where('r.deleted_at', null)
                ->where('rr.deleted_at', null)
                ->where('r.status', 'Checked-In')
                ->countAllResults(),
            'out'        => $db->table('pms_reservations')->where('deleted_at', null)->where('status', 'Checked-Out')->countAllResults(),
            'unassigned' => $db->table('pms_reservation_rooms rr')
                ->join('pms_reservations r', 'r.id = rr.reservation_id')
                ->where('r.deleted_at', null)
                ->where('rr.deleted_at', null)
                ->where('r.status', 'Reserved')
                ->where('rr.room_id IS NULL', null, false)
                ->countAllResults(),
        ];

        $rows          = [];
        $assignmentRows = [];
        $availByType   = [];
        $walkInData    = [];
        $footerStats   = ['total_pax' => 0, 'status_counts' => []];

        if ($tab === 'inhouse') {
            // In-House Guest List: 1 row per occupied room (so Group bookings appear room-by-room with individual occupant, room #, status, and rate)
            $qb = $db->table('pms_reservation_rooms rr')
                ->select('r.*,
                    rr.id AS rr_id,
                    rr.room_id AS line_room_id,
                    rr.room_type_id AS line_room_type_id,
                    rr.adults AS line_adults,
                    rr.children AS line_children,
                    rr.price_per_night AS line_price_per_night,
                    rr.guest_names AS line_guest_names,
                    g.title AS guest_title, g.first_name, g.last_name, g.phone AS guest_phone, g.guest_type, g.is_blacklisted, g.notes AS guest_notes, g.nationality, g.member_code,
                    rm.room_number AS room_numbers,
                    rt.code AS room_type_codes,
                    rate.code AS rate_codes,
                    rs.code AS room_status_code,
                    rs.color AS room_status_color,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr0 WHERE rr0.reservation_id = r.id AND rr0.deleted_at IS NULL) AS room_count,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr1 WHERE rr1.reservation_id = r.id AND rr1.deleted_at IS NULL AND rr1.room_id IS NOT NULL) AS assigned_count')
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
                    ->orLike('r.source', $search)
                ->groupEnd();
            }

            $rows   = $qb->orderBy('rm.room_number', 'ASC')->orderBy('r.id', 'DESC')->orderBy('rr.id', 'ASC')->get()->getResultArray();
            $resIds = array_values(array_unique(array_map('intval', array_column($rows, 'id'))));

            $ledgerMap = (new FolioModel())->getLedgerTotalsByReservations($resIds);

            // Also compute per-room folio balance map for multi-room / group reservations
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

            foreach ($rows as &$r) {
                $rid              = (int) $r['id'];
                $lineRoomId       = (int) ($r['line_room_id'] ?? 0);
                $r['is_vip']      = stripos((string) ($r['guest_type'] ?? ''), 'vip') !== false ? 1 : 0;
                $r['nights']      = max(1, (int) round((strtotime($r['check_out_date']) - strtotime($r['check_in_date'])) / 86400));
                $r['adults']      = (int) ($r['line_adults'] ?? $r['adults'] ?? 1);
                $r['children']    = (int) ($r['line_children'] ?? $r['children'] ?? 0);

                // Display individual room occupant name first (for group members), fallback to PIC name
                $occName = trim((string) ($r['line_guest_names'] ?? ''));
                $r['display_guest_name'] = $occName !== ''
                    ? $occName
                    : trim((! empty($r['guest_title']) ? $r['guest_title'] . '. ' : '') . ($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));

                $r['folio_debits']  = (float) ($ledgerMap[$rid]['debits'] ?? 0.0);
                $r['folio_credits'] = (float) ($ledgerMap[$rid]['credits'] ?? 0.0);
                $r['folio_tx_cnt']  = (int) ($ledgerMap[$rid]['tx_count'] ?? 0);

                // Use per-room balance if this room has individual folio entries, else reservation balance
                $rk = $rid . ':' . $lineRoomId;
                if ($lineRoomId > 0 && isset($roomLedgerMap[$rk])) {
                    $r['folio_balance'] = round($roomLedgerMap[$rk]['debits'] - $roomLedgerMap[$rk]['credits'], 2);
                } else {
                    $r['folio_balance'] = round($r['folio_debits'] - $r['folio_credits'], 2);
                }
                $r['can_checkout'] = FolioModel::isFolioReadyForCheckOut($r['folio_debits'], $r['folio_credits'], $r['folio_tx_cnt'], (float) ($r['total_amount'] ?? 0));

                $linePrice            = (float) ($r['line_price_per_night'] ?? 0);
                $totalRoomNights      = max(1, $r['nights'] * max(1, (int) ($r['room_count'] ?? 1)));
                $discPerNight         = ((float) ($r['discount_amount'] ?? 0)) / $totalRoomNights;
                $r['rate_after_disc'] = $linePrice > 0 ? max(0.0, round($linePrice - $discPerNight, 2)) : 0.0;

                $footerStats['total_pax'] += ($r['adults'] + $r['children']);
                if (! empty($r['room_status_code'])) {
                    $sc = $r['room_status_code'];
                    $footerStats['status_counts'][$sc] = ($footerStats['status_counts'][$sc] ?? 0) + 1;
                }
            }
            unset($r);
        } elseif (in_array($tab, ['arrival', 'out'], true)) {
            $statusMap = [
                'arrival' => 'Reserved',
                'out'     => 'Checked-Out',
            ];
            $targetStatus = $statusMap[$tab];

            $qb = $db->table('pms_reservations r')
                ->select('r.*, g.title AS guest_title, g.first_name, g.last_name, g.phone AS guest_phone, g.guest_type, g.is_blacklisted, g.notes AS guest_notes, g.nationality, g.member_code,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr0 WHERE rr0.reservation_id = r.id AND rr0.deleted_at IS NULL) AS room_count,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr1 WHERE rr1.reservation_id = r.id AND rr1.deleted_at IS NULL AND rr1.room_id IS NOT NULL) AS assigned_count,
                    (SELECT AVG(rr9.price_per_night) FROM pms_reservation_rooms rr9 WHERE rr9.reservation_id = r.id AND rr9.deleted_at IS NULL) AS avg_price_per_night,
                    (SELECT GROUP_CONCAT(DISTINCT rm.room_number ORDER BY rm.room_number SEPARATOR ", ")
                        FROM pms_reservation_rooms rr2
                        JOIN pms_rooms rm ON rm.id = rr2.room_id
                        WHERE rr2.reservation_id = r.id AND rr2.deleted_at IS NULL) AS room_numbers,
                    (SELECT GROUP_CONCAT(DISTINCT rt.code ORDER BY rt.code SEPARATOR ", ")
                        FROM pms_reservation_rooms rr3
                        JOIN pms_room_types rt ON rt.id = rr3.room_type_id
                        WHERE rr3.reservation_id = r.id AND rr3.deleted_at IS NULL) AS room_type_codes,
                    (SELECT GROUP_CONCAT(DISTINCT rate.code ORDER BY rate.code SEPARATOR ", ")
                        FROM pms_reservation_rooms rr4
                        JOIN pms_room_rates rate ON rate.id = rr4.room_rate_id
                        WHERE rr4.reservation_id = r.id AND rr4.deleted_at IS NULL) AS rate_codes,
                    (SELECT rs.code FROM pms_reservation_rooms rr5
                        JOIN pms_rooms rm5 ON rm5.id = rr5.room_id
                        JOIN pms_room_statuses rs ON rs.id = rm5.status_id
                        WHERE rr5.reservation_id = r.id AND rr5.deleted_at IS NULL AND rr5.room_id IS NOT NULL
                        LIMIT 1) AS room_status_code,
                    (SELECT rs.color FROM pms_reservation_rooms rr6
                        JOIN pms_rooms rm6 ON rm6.id = rr6.room_id
                        JOIN pms_room_statuses rs ON rs.id = rm6.status_id
                        WHERE rr6.reservation_id = r.id AND rr6.deleted_at IS NULL AND rr6.room_id IS NOT NULL
                        LIMIT 1) AS room_status_color,
                    (SELECT rr7.id FROM pms_reservation_rooms rr7
                        WHERE rr7.reservation_id = r.id AND rr7.deleted_at IS NULL AND rr7.room_id IS NULL
                        ORDER BY rr7.id ASC LIMIT 1) AS first_unassigned_rr_id,
                    (SELECT rr8.room_type_id FROM pms_reservation_rooms rr8
                        WHERE rr8.reservation_id = r.id AND rr8.deleted_at IS NULL AND rr8.room_id IS NULL
                        ORDER BY rr8.id ASC LIMIT 1) AS first_unassigned_type_id')
                ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                ->where('r.deleted_at', null)
                ->where('r.status', $targetStatus);

            if ($tab === 'arrival') {
                if ($arrivalScope === 'today') {
                    $qb->where('r.check_in_date', $today);
                } elseif ($arrivalScope === 'upcoming') {
                    $qb->where('r.check_in_date >', $today);
                } elseif ($arrivalScope === 'overdue') {
                    $qb->where('r.check_in_date <', $today);
                }
            }

            if ($bookingType === 'personal') {
                $qb->where('r.is_group', 0);
            } elseif ($bookingType === 'group') {
                $qb->where('r.is_group', 1);
            }

            if ($search !== '') {
                $qb->groupStart()
                    ->like('r.booking_code', $search)
                    ->orLike('g.first_name', $search)
                    ->orLike('g.last_name', $search)
                    ->orLike('g.phone', $search)
                    ->orLike('r.group_name', $search)
                    ->orLike('r.company_name', $search)
                    ->orLike('r.source', $search)
                ->groupEnd();
            }

            if ($tab === 'out') {
                $qb->orderBy('r.actual_check_out', 'DESC')->orderBy('r.id', 'DESC');
            } else {
                $qb->orderBy('r.check_in_date', 'ASC')->orderBy('r.id', 'DESC');
            }

            $rows      = $qb->get()->getResultArray();
            $resIds    = array_map('intval', array_column($rows, 'id'));
            $ledgerMap = (new FolioModel())->getLedgerTotalsByReservations($resIds);

            foreach ($rows as &$r) {
                $rid               = (int) $r['id'];
                $r['is_vip']       = stripos((string) ($r['guest_type'] ?? ''), 'vip') !== false ? 1 : 0;
                $r['nights']       = max(1, (int) round((strtotime($r['check_out_date']) - strtotime($r['check_in_date'])) / 86400));
                $r['folio_debits'] = (float) ($ledgerMap[$rid]['debits'] ?? 0.0);
                $r['folio_credits']= (float) ($ledgerMap[$rid]['credits'] ?? 0.0);
                $r['folio_tx_cnt'] = (int) ($ledgerMap[$rid]['tx_count'] ?? 0);
                $r['folio_balance']= round($r['folio_debits'] - $r['folio_credits'], 2);
                $r['can_checkout'] = FolioModel::isFolioReadyForCheckOut($r['folio_debits'], $r['folio_credits'], $r['folio_tx_cnt'], (float) ($r['total_amount'] ?? 0));

                $avgPrice         = (float) ($r['avg_price_per_night'] ?? 0);
                $totalRoomNights  = max(1, $r['nights'] * max(1, (int) ($r['room_count'] ?? 1)));
                $discPerNight     = ((float) ($r['discount_amount'] ?? 0)) / $totalRoomNights;
                $r['rate_after_disc'] = $avgPrice > 0 ? max(0.0, round($avgPrice - $discPerNight, 2)) : 0.0;

                $footerStats['total_pax'] += ((int) ($r['adults'] ?? 0) + (int) ($r['children'] ?? 0));
                if (! empty($r['room_status_code'])) {
                    $sc = $r['room_status_code'];
                    $footerStats['status_counts'][$sc] = ($footerStats['status_counts'][$sc] ?? 0) + 1;
                }
            }
            unset($r);

            if ($tab === 'arrival') {
                $availByType = $this->getAvailableRoomsGroupedByType();
            }
        } elseif ($tab === 'assignment') {
            $qb = $db->table('pms_reservation_rooms rr')
                ->select('rr.*, r.booking_code, r.check_in_date, r.check_out_date, r.is_group, r.group_name, r.source,
                    g.first_name, g.last_name, g.phone AS guest_phone, g.guest_type,
                    rt.code AS room_type_code, rt.name AS room_type_name,
                    rm.room_number, rm.floor,
                    rs.code AS room_status_code, rs.color AS room_status_color,
                    rate.code AS room_rate_code')
                ->join('pms_reservations r', 'r.id = rr.reservation_id')
                ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                ->join('pms_room_types rt', 'rt.id = rr.room_type_id', 'left')
                ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
                ->join('pms_room_statuses rs', 'rs.id = rm.status_id', 'left')
                ->join('pms_room_rates rate', 'rate.id = rr.room_rate_id', 'left')
                ->where('r.deleted_at', null)
                ->where('rr.deleted_at', null)
                ->where('r.status', 'Reserved');

            if ($assignFilter === 'unassigned') {
                $qb->where('rr.room_id IS NULL', null, false);
            } elseif ($assignFilter === 'assigned') {
                $qb->where('rr.room_id IS NOT NULL', null, false);
            }

            if ($bookingType === 'personal') {
                $qb->where('r.is_group', 0);
            } elseif ($bookingType === 'group') {
                $qb->where('r.is_group', 1);
            }

            if ($search !== '') {
                $qb->groupStart()
                    ->like('r.booking_code', $search)
                    ->orLike('g.first_name', $search)
                    ->orLike('g.last_name', $search)
                    ->orLike('rt.name', $search)
                    ->orLike('rm.room_number', $search)
                ->groupEnd();
            }

            // Unassigned rooms first, then by nearest check-in date
            $assignmentRows = $qb
                ->orderBy('CASE WHEN rr.room_id IS NULL THEN 0 ELSE 1 END', 'ASC', false)
                ->orderBy('r.check_in_date', 'ASC')
                ->orderBy('rr.id', 'ASC')
                ->get()
                ->getResultArray();

            $availByType = $this->getAvailableRoomsGroupedByType();
        } elseif ($tab === 'walkin') {
            $guestTypeModel   = new GuestTypeModel();
            $roomRateModel    = new RoomRateModel();
            $paymentTypeModel = new PaymentTypeModel();
            $taxModel         = new TaxServiceModel();

            $activeRates = $roomRateModel->getActiveRatesForBooking();
            $roomTaxes   = $taxModel->getActiveRulesForScope('ROOM');

            $availByType = $this->getAvailableRoomsGroupedByType();
            $availMap    = $this->reservationModel->computeRoomTypeAvailability($today, date('Y-m-d', strtotime($today . ' +1 day')));

            $walkInData = [
                'guest_types'          => $guestTypeModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
                'room_rates'           => $activeRates,
                'payment_types'        => $paymentTypeModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
                'room_taxes'           => $roomTaxes,
                'global_tax_inclusive' => $taxModel->isGlobalTaxInclusive(),
                'availability_map'     => $availMap,
            ];
        }

        $tabTitles = [
            'arrival'    => ld('App.ci_tab_arrival'),
            'inhouse'    => ld('App.ci_tab_inhouse'),
            'out'        => ld('App.ci_tab_out'),
            'walkin'     => ld('App.ci_tab_walkin'),
            'assignment' => ld('App.ci_tab_assignment'),
        ];

        return view('front_office/check_in', array_merge($this->viewData, [
            'title'           => ld('App.ci_page_title') . ' — ' . ($tabTitles[$tab] ?? ''),
            'tab'             => $tab,
            'counts'          => $counts,
            'rows'            => $rows,
            'assignment_rows' => $assignmentRows,
            'avail_by_type'   => $availByType,
            'walk_in'         => $walkInData,
            'footer_stats'    => $footerStats,
            'filters'         => [
                'q'             => $search,
                'booking_type'  => $bookingType,
                'scope'         => $arrivalScope,
                'assign_filter' => $assignFilter,
            ],
            'booking_sources' => ReservationModel::BOOKING_SOURCES,
            'today'           => $today,
        ]));
    }

    /**
     * Direct Walk-In: creates reservation + assigns physical clean room + immediately checks guest in.
     */
    public function walkInStore()
    {
        $guestId      = (int) $this->request->getPost('guest_id');
        $checkInDate  = (string) $this->request->getPost('check_in_date');
        $checkOutDate = (string) $this->request->getPost('check_out_date');
        $roomRateId   = (int) $this->request->getPost('room_rate_id');
        $roomId       = (int) $this->request->getPost('room_id');
        $adults        = max(1, (int) $this->request->getPost('adults'));
        $children      = max(0, (int) $this->request->getPost('children'));
        $source        = trim((string) $this->request->getPost('source'));
        if ($source === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_res_source_required'));
        }
        $resolvedComp  = (new \App\Models\FoCompanyModel())->resolveFromPost(
            (int) $this->request->getPost('fo_company_id'),
            (string) $this->request->getPost('company_name')
        );
        $foCompanyId   = $resolvedComp['fo_company_id'];
        $companyName   = $resolvedComp['company_name'];
        $isGroup       = (int) $this->request->getPost('is_group') === 1 ? 1 : 0;
        $groupName     = $isGroup === 1 ? (trim((string) $this->request->getPost('group_name')) ?: null) : null;
        $specialReq    = trim((string) $this->request->getPost('special_requests'));
        $checkinRem    = trim((string) $this->request->getPost('checkin_remark'));
        $cashierRem    = trim((string) $this->request->getPost('cashier_remark'));
        $postRoomChg  = (int) $this->request->getPost('post_room_charge') === 1;
        $depositAmt   = max(0.0, (float) $this->request->getPost('deposit_amount'));
        $paymentTypeId = (int) $this->request->getPost('payment_type_id');
        $paymentRef   = trim((string) $this->request->getPost('payment_ref'));

        if ($guestId <= 0 || $roomRateId <= 0 || $roomId <= 0 || $checkInDate === '' || $checkOutDate === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_walkin_required'));
        }

        if (strtotime($checkOutDate) <= strtotime($checkInDate)) {
            return redirect()->back()->withInput()->with('error', ld('App.err_res_invalid_dates'));
        }

        $guestModel = new GuestModel();
        $guest      = $guestModel->find($guestId);
        if (! $guest) {
            return redirect()->back()->withInput()->with('error', ld('App.no_data'));
        }
        if ((int) ($guest['is_blacklisted'] ?? 0) === 1) {
            return redirect()->back()->withInput()->with('error', ld('App.err_res_guest_blacklisted'));
        }

        $roomModel = new RoomModel();
        $room      = $roomModel->find($roomId);
        if (! $room) {
            return redirect()->back()->withInput()->with('error', ld('App.err_walkin_room_invalid'));
        }

        $roomRateModel = new RoomRateModel();
        $rate          = $roomRateModel->findRateForRoomType($roomRateId, (int) $room['room_type_id']);
        if (! $rate) {
            return redirect()->back()->withInput()->with('error', ld('App.err_walkin_room_invalid'));
        }

        $roomStatusModelCheck = new RoomStatusModel();
        $curRoomStatus        = $roomStatusModelCheck->find((int) ($room['status_id'] ?? 0));
        if (! $curRoomStatus || ($curRoomStatus['code'] ?? '') !== 'VR') {
            return redirect()->back()->withInput()->with('error', ld('App.err_room_not_vr'));
        }

        // Verify room is not already busy
        $busyRooms = $this->getBusyRoomIds();
        if (in_array($roomId, $busyRooms, true)) {
            return redirect()->back()->withInput()->with('error', ld('App.err_walkin_room_busy'));
        }

        $calc        = $this->reservationModel->calculateStayPrice($rate, $checkInDate, $checkOutDate);
        $taxModel    = new TaxServiceModel();
        $taxResult   = $taxModel->calculateChargeTax(
            (float) $calc['subtotal'],
            'ROOM',
            (bool) ($calc['is_taxable'] ?? true),
            (bool) $calc['is_tax_inclusive'],
            null,
            (bool) ($calc['is_serviceable'] ?? ($calc['is_taxable'] ?? true))
        );
        $taxAmount   = (float) $taxResult['total_added'];
        $taxRatePct  = (float) $taxResult['tax_rate_pct'];
        $grandTotal  = (float) $taxResult['grand_total'];

        $bookingCode = 'WLK-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $branchId    = (int) (session('pms_branch_id') ?? 0) ?: null;
        $userId      = (int) (session('pms_user_id') ?? 0) ?: null;

        $db = \Config\Database::connect();
        $db->transStart();

        $resId = (int) $this->reservationModel->insert([
            'branch_id'        => $branchId,
            'booking_code'     => $bookingCode,
            'guest_id'         => $guestId,
            'is_group'         => $isGroup,
            'group_name'       => $groupName,
            'company_name'     => $companyName,
            'fo_company_id'    => $foCompanyId,
            'source'           => $source,
            'status'           => 'Checked-In',
            'check_in_date'    => $checkInDate,
            'check_out_date'   => $checkOutDate,
            'actual_check_in'  => $this->getBusinessTimestamp(),
            'adults'           => $adults,
            'children'         => $children,
            'special_requests' => $specialReq !== '' ? $specialReq : null,
            'checkin_remark'   => $checkinRem !== '' ? $checkinRem : null,
            'cashier_remark'   => $cashierRem !== '' ? $cashierRem : null,
            'tax_rate'         => $taxRatePct,
            'tax_amount'       => round($taxAmount, 2),
            'discount_amount'  => 0,
            'extra_beds'       => 0,
            'total_amount'     => round($grandTotal, 2),
            'paid_amount'      => 0,
            'balance_amount'   => round($grandTotal, 2),
            'created_by'       => $userId,
        ], true);

        $this->resRoomModel->insert([
            'reservation_id'  => $resId,
            'room_id'         => $roomId,
            'room_type_id'    => (int) $rate['room_type_id'],
            'rate_plan_id'    => ! empty($rate['rate_plan_id']) ? (int) $rate['rate_plan_id'] : null,
            'room_rate_id'    => $roomRateId,
            'adults'          => $adults,
            'children'        => $children,
            'price_per_night' => (float) $calc['avg_per_night'],
            'guest_names'     => trim(($guest['first_name'] ?? '') . ' ' . ($guest['last_name'] ?? '')),
            'status'          => 'Checked-In',
        ]);

        // Set physical room to Occupied (OC / OD) & log status transition
        $ciTransition = \App\Models\RoomStatusLogModel::transitionRoomOnCheckIn(
            $roomId,
            'FO_WALKIN',
            'Walk-In Check-In ' . $bookingCode,
            $userId
        );

        $folioModel = new FolioModel();
        $ttModel    = new TransactionTypeModel();

        // Optional: post full stay room charge to Folio right away
        if ($postRoomChg) {
            $rcCode = $isGroup === 1 ? 'ROOM_GROUP' : 'ROOM_CHARGE';
            $rcType = $ttModel->where('code', $rcCode)->first()
                ?: $ttModel->where('code', 'ROOM_CHARGE')->first()
                ?: $ttModel->where('type', 'DEBIT')->first();
            if ($rcType) {
                $rateCoaId = ! empty($rate['coa_id']) ? (int) $rate['coa_id'] : (! empty($rcType['coa_id']) ? (int) $rcType['coa_id'] : null);
                $ratePlanId = ! empty($rate['rate_plan_id']) ? (int) $rate['rate_plan_id'] : null;
                $roomRateId = ! empty($rate['id']) ? (int) $rate['id'] : null;
                $rcFolioId = (int) $folioModel->insert([
                    'reservation_id'      => $resId,
                    'room_id'             => $roomId,
                    'transaction_type_id' => (int) $rcType['id'],
                    'rate_plan_id'        => $ratePlanId,
                    'room_rate_id'        => $roomRateId,
                    'coa_id'              => $rateCoaId,
                    'description'         => 'Room Charge (' . $rate['code'] . ' • ' . $calc['nights'] . 'N • RM ' . $room['room_number'] . ')',
                    'qty'                 => $calc['nights'],
                    'amount'              => round($calc['avg_per_night'], 2),
                    'subtotal'            => round($calc['subtotal'], 2),
                    'discount_amount'     => 0,
                    'tax_rate'            => $taxRatePct,
                    'tax_amount'          => round($taxAmount, 2),
                    'total_amount'        => round($grandTotal, 2),
                    'is_paid'             => 0,
                    'created_by'          => $userId,
                ], true);

                \App\Models\JournalEntryModel::postForFolio($rcFolioId, $rateCoaId, null, \App\Models\JournalEntryModel::STATUS_DRAFT, $ratePlanId, $roomRateId);
            }
        }

        // Optional: record upfront deposit payment
        if ($depositAmt > 0 && $paymentTypeId > 0) {
            $payType = $ttModel->where('code', 'PAYMENT')->first()
                ?: $ttModel->where('type', 'CREDIT')->first();
            if ($payType) {
                $folioId = (int) $folioModel->insert([
                    'reservation_id'      => $resId,
                    'room_id'             => $roomId,
                    'transaction_type_id' => (int) $payType['id'],
                    'description'         => 'Walk-In Deposit' . ($paymentRef !== '' ? ' (' . $paymentRef . ')' : ''),
                    'qty'                 => 1,
                    'amount'              => round($depositAmt, 2),
                    'subtotal'            => round($depositAmt, 2),
                    'discount_amount'     => 0,
                    'tax_rate'            => 0,
                    'tax_amount'          => 0,
                    'total_amount'        => round($depositAmt, 2),
                    'is_paid'             => 1,
                    'created_by'          => $userId,
                ], true);

                $paymentModel = new PaymentModel();
                $newPayId     = (int) $paymentModel->insert([
                    'reservation_id'  => $resId,
                    'folio_id'        => $folioId,
                    'payment_type_id' => $paymentTypeId,
                    'amount'          => round($depositAmt, 2),
                    'payment_date'    => $this->getBusinessTimestamp(),
                    'ref_number'      => $paymentRef !== '' ? $paymentRef : null,
                    'remarks'         => 'Walk-In Deposit',
                    'created_by'      => $userId,
                ], true);

                \App\Models\JournalEntryModel::postForPayment($newPayId);
            }
        }

        $folioModel->recalculateReservationFinancials($resId);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', ld('App.save_error'));
        }

        $statusSuffix = $ciTransition
            ? ' [' . $ciTransition['old_code'] . ' → ' . $ciTransition['new_code'] . ']'
            : '';

        return redirect()->to('front-office/check-in?tab=inhouse')
            ->with('success', ld('App.walkin_created_ok') . ' (' . $bookingCode . ' — RM ' . $room['room_number'] . $statusSuffix . ')');
    }

    private function getBusyRoomIds(): array
    {
        $db   = \Config\Database::connect();
        $rows = $db->table('pms_reservation_rooms rr')
            ->select('rr.room_id')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('rr.room_id IS NOT NULL', null, false)
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In'])
            ->get()
            ->getResultArray();

        return array_map('intval', array_column($rows, 'room_id'));
    }

    private function getAvailableRoomsGroupedByType(): array
    {
        $db      = \Config\Database::connect();
        $busyIds = $this->getBusyRoomIds();

        $qb = $db->table('pms_rooms rm')
            ->select('rm.id, rm.room_number, rm.floor, rm.room_type_id, rs.code AS status_code, rs.name AS status_name')
            ->join('pms_room_statuses rs', 'rs.id = rm.status_id')
            ->where('rm.is_active', 1)
            ->where('rm.deleted_at', null)
            ->where('rs.code', 'VR');

        if (! empty($busyIds)) {
            $qb->whereNotIn('rm.id', $busyIds);
        }

        $rooms   = $qb->orderBy('rm.room_number', 'ASC')->get()->getResultArray();
        $grouped = [];
        foreach ($rooms as $rm) {
            $tid = (int) $rm['room_type_id'];
            $grouped[$tid][] = $rm;
        }
        return $grouped;
    }
}
