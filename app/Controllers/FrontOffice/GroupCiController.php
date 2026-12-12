<?php

namespace App\Controllers\FrontOffice;

use App\Controllers\BaseController;
use App\Models\BranchModel;
use App\Models\FoCompanyModel;
use App\Models\FolioModel;
use App\Models\GuestModel;
use App\Models\JournalEntryModel;
use App\Models\PaymentModel;
use App\Models\PaymentTypeModel;
use App\Models\ReservationModel;
use App\Models\ReservationRoomModel;
use App\Models\RoomModel;
use App\Models\RoomRateModel;
use App\Models\RoomStatusLogModel;
use App\Models\RoomStatusModel;
use App\Models\RoomTypeModel;
use App\Models\TaxServiceModel;
use App\Models\TransactionTypeModel;

class GroupCiController extends BaseController
{
    protected ReservationModel $reservationModel;
    protected ReservationRoomModel $resRoomModel;

    public function __construct()
    {
        $this->reservationModel = new ReservationModel();
        $this->resRoomModel     = new ReservationRoomModel();
    }

    public function arrival()
    {
        return $this->renderHub('arrival');
    }

    public function roomingList()
    {
        return $this->renderHub('rooming');
    }

    public function groupCheckIn()
    {
        return $this->renderHub('checkin');
    }

    public function groupCheckOut()
    {
        return $this->renderHub('checkout');
    }

    private function renderHub(string $tab)
    {
        $db     = \Config\Database::connect();
        $search = trim((string) $this->request->getGet('q'));
        $scope  = (string) ($this->request->getGet('scope') ?: 'all');
        $today  = $this->getBusinessDate();

        $counts = [
            'arrival'  => $db->table('pms_reservations')->where('deleted_at', null)->where('is_group', 1)->where('status', 'Reserved')->countAllResults(),
            'inhouse'  => $db->table('pms_reservations')->where('deleted_at', null)->where('is_group', 1)->where('status', 'Checked-In')->countAllResults(),
            'out'      => $db->table('pms_reservations')->where('deleted_at', null)->where('is_group', 1)->where('status', 'Checked-Out')->countAllResults(),
            'all_grp'  => $db->table('pms_reservations')->where('deleted_at', null)->whereIn('status', ['Reserved', 'Checked-In'])->where('is_group', 1)->countAllResults(),
        ];

        $groups         = [];
        $selectedGroup  = null;
        $roomingRows    = [];
        $availVrByType  = [];
        $groupList      = [];

        if ($tab === 'rooming') {
            // Dropdown of all active Group Bookings (Reserved or Checked-In)
            $groupList = $db->table('pms_reservations r')
                ->select('r.id, r.booking_code, r.group_name, r.company_name, r.status, r.check_in_date, r.check_out_date, g.first_name, g.last_name,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr0 WHERE rr0.reservation_id = r.id AND rr0.deleted_at IS NULL) AS room_count,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr1 WHERE rr1.reservation_id = r.id AND rr1.deleted_at IS NULL AND rr1.room_id IS NOT NULL) AS assigned_count')
                ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                ->where('r.deleted_at', null)
                ->where('r.is_group', 1)
                ->whereIn('r.status', ['Reserved', 'Checked-In'])
                ->orderBy('r.check_in_date', 'ASC')
                ->orderBy('r.id', 'DESC')
                ->get()
                ->getResultArray();

            $selectedId = (int) ($this->request->getGet('reservation_id') ?: ($groupList[0]['id'] ?? 0));
            if ($selectedId > 0) {
                $selectedGroup = $this->reservationModel->find($selectedId);
                if ($selectedGroup && (int) ($selectedGroup['is_group'] ?? 0) === 1) {
                    $roomingRows   = $this->resRoomModel->getRoomsForReservation($selectedId);
                    $availVrByType = $this->getAssignableRoomsGroupedByType($selectedGroup);
                } else {
                    $selectedGroup = null;
                }
            }
        } else {
            $qb = $db->table('pms_reservations r')
                ->select('r.*, g.title AS guest_title, g.first_name, g.last_name, g.phone AS guest_phone, g.is_blacklisted,
                    (CASE WHEN LOWER(COALESCE(g.guest_type, "")) LIKE "%vip%" THEN 1 ELSE 0 END) AS is_vip,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr0 WHERE rr0.reservation_id = r.id AND rr0.deleted_at IS NULL) AS room_count,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr1 WHERE rr1.reservation_id = r.id AND rr1.deleted_at IS NULL AND rr1.room_id IS NOT NULL) AS assigned_count,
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
                    (SELECT rs.code
                        FROM pms_reservation_rooms rr5
                        JOIN pms_rooms rm5 ON rm5.id = rr5.room_id
                        JOIN pms_room_statuses rs ON rs.id = rm5.status_id
                        WHERE rr5.reservation_id = r.id AND rr5.deleted_at IS NULL AND rr5.room_id IS NOT NULL
                        ORDER BY rr5.id ASC LIMIT 1) AS room_status_code,
                    (SELECT COALESCE(SUM(rr6.price_per_night), 0)
                        FROM pms_reservation_rooms rr6
                        WHERE rr6.reservation_id = r.id AND rr6.deleted_at IS NULL) AS nightly_rate_sum')
                ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                ->where('r.deleted_at', null)
                ->where('r.is_group', 1);

            if ($tab === 'arrival' || $tab === 'checkin') {
                $qb->where('r.status', 'Reserved');
                if ($scope === 'today') {
                    $qb->where('r.check_in_date', $today);
                } elseif ($scope === 'upcoming') {
                    $qb->where('r.check_in_date >', $today);
                }
            } elseif ($tab === 'checkout') {
                if ($scope === 'out') {
                    $qb->where('r.status', 'Checked-Out');
                } else {
                    $qb->where('r.status', 'Checked-In');
                }
            }

            if ($search !== '') {
                $qb->groupStart()
                    ->like('r.booking_code', $search)
                    ->orLike('r.group_name', $search)
                    ->orLike('r.company_name', $search)
                    ->orLike('g.first_name', $search)
                    ->orLike('g.last_name', $search)
                ->groupEnd();
            }

            $groups = $qb->orderBy('r.check_in_date', 'ASC')->orderBy('r.id', 'DESC')->get()->getResultArray();

            $resIds    = array_map('intval', array_column($groups, 'id'));
            $ledgerMap = (new FolioModel())->getLedgerTotalsByReservations($resIds);
            $roomsByRes = [];
            if (! empty($resIds)) {
                $rrList = $db->table('pms_reservation_rooms rr')
                    ->select('rr.reservation_id, rr.room_id, rr.guest_names, rm.room_number, rt.code AS room_type_code')
                    ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
                    ->join('pms_room_types rt', 'rt.id = rr.room_type_id', 'left')
                    ->whereIn('rr.reservation_id', $resIds)
                    ->where('rr.deleted_at', null)
                    ->orderBy('rm.room_number', 'ASC')
                    ->get()
                    ->getResultArray();
                foreach ($rrList as $rrItem) {
                    $roomsByRes[(int) $rrItem['reservation_id']][] = $rrItem;
                }
            }

            $footerStats = [
                'total_pax'     => 0,
                'total_rooms'   => 0,
                'status_counts' => [],
            ];

            foreach ($groups as &$grp) {
                $rid                  = (int) $grp['id'];
                $nights               = max(1, (int) round((strtotime($grp['check_out_date']) - strtotime($grp['check_in_date'])) / 86400));
                $grp['nights']        = $nights;
                $debits               = (float) ($ledgerMap[$rid]['debits'] ?? 0.0);
                $credits              = (float) ($ledgerMap[$rid]['credits'] ?? 0.0);
                $txCount              = (int) ($ledgerMap[$rid]['tx_count'] ?? 0);
                $grp['live_balance']  = round($debits - $credits, 2);
                $grp['folio_balance'] = $grp['live_balance'];
                $grp['can_checkout']  = FolioModel::isFolioReadyForCheckOut($debits, $credits, $txCount, (float) ($grp['total_amount'] ?? 0));
                $grp['room_items']    = $roomsByRes[$rid] ?? [];

                $discPerNight          = $nights > 0 ? ((float) ($grp['discount_amount'] ?? 0) / $nights) : 0.0;
                $grp['rate_after_disc'] = max(0.0, round((float) ($grp['nightly_rate_sum'] ?? 0) - $discPerNight, 2));

                $footerStats['total_pax']   += (int) ($grp['adults'] ?? 0) + (int) ($grp['children'] ?? 0);
                $footerStats['total_rooms'] += (int) ($grp['room_count'] ?? 0);
                $rs = trim((string) ($grp['room_status_code'] ?? ''));
                if ($rs !== '') {
                    $footerStats['status_counts'][$rs] = ($footerStats['status_counts'][$rs] ?? 0) + 1;
                }
            }
            unset($grp);
        }

        $paymentTypes = (new PaymentTypeModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        $titles = [
            'arrival'  => ld('App.gci_tab_arrival'),
            'rooming'  => ld('App.gci_tab_rooming'),
            'checkin'  => ld('App.gci_tab_checkin'),
            'checkout' => ld('App.gci_tab_checkout'),
        ];

        return view('front_office/group_ci/index', array_merge($this->viewData, [
            'title'          => ld('App.gci_page_title') . ' — ' . ($titles[$tab] ?? ''),
            'tab'            => $tab,
            'counts'         => $counts,
            'groups'         => $groups,
            'group_list'     => $groupList,
            'selected_group' => $selectedGroup,
            'rooming_rows'   => $roomingRows,
            'avail_vr'       => $availVrByType,
            'payment_types'  => $paymentTypes,
            'footer_stats'   => $footerStats ?? ['total_pax' => 0, 'total_rooms' => 0, 'status_counts' => []],
            'filters'        => ['q' => $search, 'scope' => $scope],
            'today'          => $today,
        ]));
    }

    /**
     * Save batch updates to a Group's Rooming List (occupant names, pax, VR room assignment).
     */
    public function saveRoomingList()
    {
        $reservationId = (int) $this->request->getPost('reservation_id');
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation || (int) ($reservation['is_group'] ?? 0) !== 1) {
            return redirect()->to('front-office/group-rooming-list')->with('error', ld('App.no_data'));
        }

        $items      = (array) ($this->request->getPost('items') ?? []);
        $isReserved = ($reservation['status'] === 'Reserved');
        $isId       = service('request')->getLocale() === 'id';

        // Build allowed assignable room IDs for this reservation's stay dates (VR prioritized, also VC/VD vacant rooms)
        $assignableGrouped  = $this->getAssignableRoomsGroupedByType($reservation);
        $validRoomIdsByType = [];
        $roomNumberById     = [];
        $roomTypeByRoomId   = [];
        foreach ($assignableGrouped as $tid => $list) {
            $validRoomIdsByType[(int) $tid] = array_map('intval', array_column($list, 'id'));
            foreach ($list as $item) {
                $rid = (int) $item['id'];
                $roomNumberById[$rid]   = (string) ($item['room_number'] ?? $rid);
                $roomTypeByRoomId[$rid] = (int) $tid;
            }
        }

        $roomRateModel     = new RoomRateModel();
        $defaultRateByType = [];
        foreach ($roomRateModel->getActiveRatesForBooking() as $rtRow) {
            $rtKey = (int) $rtRow['room_type_id'];
            if (! isset($defaultRateByType[$rtKey])) {
                $defaultRateByType[$rtKey] = $rtRow;
            }
        }

        $usedRoomsInBatch = [];
        $duplicateNums    = [];
        $invalidNums      = [];
        $totalAdults      = 0;
        $totalChildren    = 0;
        $needsRecalc      = false;

        $db = \Config\Database::connect();
        $db->transStart();

        foreach ($items as $rrId => $row) {
            $rrId   = (int) $rrId;
            $rrOrig = $this->resRoomModel->find($rrId);
            if (! $rrOrig || (int) $rrOrig['reservation_id'] !== $reservationId) {
                continue;
            }

            $adults     = max(1, (int) ($row['adults'] ?? 1));
            $children   = max(0, (int) ($row['children'] ?? 0));
            $guestNames = trim((string) ($row['guest_names'] ?? ''));

            $totalAdults   += $adults;
            $totalChildren += $children;

            $upd = [
                'adults'      => $adults,
                'children'    => $children,
                'guest_names' => $guestNames !== '' ? $guestNames : null,
            ];

            if ($isReserved && array_key_exists('room_id', $row)) {
                $pickedRoom = (int) ($row['room_id'] ?: 0);
                if ($pickedRoom <= 0) {
                    $upd['room_id'] = null;
                } else {
                    $tid       = (int) ($rrOrig['room_type_id'] ?? 0);
                    $allowed   = $tid > 0 ? ($validRoomIdsByType[$tid] ?? []) : array_keys($roomTypeByRoomId);
                    $isOwn     = ((int) ($rrOrig['room_id'] ?? 0) === $pickedRoom);
                    $rmLabel   = $roomNumberById[$pickedRoom] ?? (string) $pickedRoom;

                    if (in_array($pickedRoom, $usedRoomsInBatch, true)) {
                        $duplicateNums[] = '#' . $rmLabel;
                    } elseif ($isOwn || in_array($pickedRoom, $allowed, true)) {
                        $upd['room_id']     = $pickedRoom;
                        $usedRoomsInBatch[] = $pickedRoom;

                        // If this member row was saved without a room_type_id yet, infer room_type_id & default rate from the chosen room
                        if ($tid <= 0 && ! empty($roomTypeByRoomId[$pickedRoom])) {
                            $inferredTid         = (int) $roomTypeByRoomId[$pickedRoom];
                            $upd['room_type_id'] = $inferredTid;
                            $defRate             = $defaultRateByType[$inferredTid] ?? null;
                            if ($defRate) {
                                $calc = $this->reservationModel->calculateStayPrice($defRate, $reservation['check_in_date'], $reservation['check_out_date']);
                                $upd['room_rate_id']    = (int) $defRate['id'];
                                $upd['rate_plan_id']    = ! empty($defRate['rate_plan_id']) ? (int) $defRate['rate_plan_id'] : null;
                                $upd['price_per_night'] = round((float) $calc['avg_per_night'], 2);
                            } else {
                                $rtInfo = $db->table('pms_room_types')->select('base_price')->where('id', $inferredTid)->get()->getRowArray();
                                $upd['price_per_night'] = round((float) ($rtInfo['base_price'] ?? 0), 2);
                            }
                            $needsRecalc = true;
                        }
                    } else {
                        $invalidNums[] = '#' . $rmLabel;
                    }
                }
            }

            $this->resRoomModel->update($rrId, $upd);
        }

        if ($totalAdults > 0) {
            $this->reservationModel->update($reservationId, [
                'adults'   => $totalAdults,
                'children' => $totalChildren,
            ]);
        }

        if ($needsRecalc) {
            $this->recalculateGroupReservationTotals($reservationId);
        }

        $db->transComplete();

        if (! empty($duplicateNums)) {
            $dupList = implode(', ', array_unique($duplicateNums));
            return redirect()->to('front-office/group-rooming-list?reservation_id=' . $reservationId)
                ->with('error', $isId
                    ? "Kamar {$dupList} sudah dipakai di baris lain. Setiap baris harus memilih nomor kamar yang berbeda."
                    : "Room {$dupList} is already assigned to another row. Please select a different room for each row.");
        }
        if (! empty($invalidNums)) {
            $invList = implode(', ', array_unique($invalidNums));
            return redirect()->to('front-office/group-rooming-list?reservation_id=' . $reservationId)
                ->with('error', $isId
                    ? "Kamar {$invList} tidak tersedia atau sedang dipakai reservasi lain."
                    : "Room {$invList} is not available or is assigned to another reservation.");
        }

        return redirect()->to('front-office/group-rooming-list?reservation_id=' . $reservationId)
            ->with('success', ld('App.gci_rooming_saved_ok'));
    }

    /**
     * Automatically assign available VR rooms to unassigned room lines of a Group Booking.
     */
    public function autoAssignVr($reservationId)
    {
        $reservationId = (int) $reservationId;
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation || $reservation['status'] !== 'Reserved') {
            return redirect()->to('front-office/group-rooming-list')->with('error', ld('App.no_data'));
        }

        $rooms     = $this->resRoomModel->where('reservation_id', $reservationId)->orderBy('id', 'ASC')->findAll();
        $vrByType  = $this->getAssignableRoomsGroupedByType($reservation);
        $alreadyUsed = [];
        foreach ($rooms as $rm) {
            if (! empty($rm['room_id'])) {
                $alreadyUsed[(int) $rm['room_id']] = true;
            }
        }

        $assignedNow = 0;
        foreach ($rooms as $rm) {
            if (! empty($rm['room_id'])) {
                continue;
            }
            $tid  = (int) $rm['room_type_id'];
            $pool = $vrByType[$tid] ?? [];
            foreach ($pool as $cand) {
                $cid = (int) $cand['id'];
                if (! isset($alreadyUsed[$cid])) {
                    $this->resRoomModel->update((int) $rm['id'], ['room_id' => $cid]);
                    $alreadyUsed[$cid] = true;
                    $assignedNow++;
                    break;
                }
            }
        }

        $msg = str_replace('{count}', (string) $assignedNow, ld('App.gci_auto_assigned_ok'));
        return redirect()->to('front-office/group-rooming-list?reservation_id=' . $reservationId)
            ->with($assignedNow > 0 ? 'success' : 'error', $msg);
    }

    /**
     * Express Group Reservation form:
     * - Room Available table (select Qty & Rate per Room Type, NO room number yet)
     * - Group Member Names table (NO room number yet)
     * - Room numbers are chosen when Checking In via the Check-In Modal!
     */
    public function quickCreate()
    {
        $roomTypeModel   = new RoomTypeModel();
        $roomRateModel   = new RoomRateModel();
        $taxServiceModel = new TaxServiceModel();
        $branchModel     = new BranchModel();
        $companyModel    = new FoCompanyModel();

        $roomTypes   = $roomTypeModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll();
        $activeRates = $roomRateModel->getActiveRatesForBooking();
        $taxItems    = $taxServiceModel->getActiveRulesForScope('ROOM');
        $branches    = $branchModel->where('is_active', 1)->orderBy('is_main', 'DESC')->orderBy('name', 'ASC')->findAll();
        $foCompanies = $companyModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        $defaultCi  = $this->getBusinessDate();
        $defaultCo  = date('Y-m-d', strtotime($defaultCi . ' +1 day'));
        $availTable = $this->buildRoomAvailabilityTable($defaultCi, $defaultCo);

        // Load Room Rate Multi-Package Breakdowns (priority 1) + Rate Plan Breakdowns (fallback) for preview in Room Picker Modal
        $roomRateIds        = array_map('intval', array_column($activeRates, 'id'));
        $roomRateBreakdowns = ! empty($roomRateIds)
            ? (new \App\Models\RoomRateBreakdownModel())->getGroupedByRoomRateIds($roomRateIds)
            : [];

        $db               = \Config\Database::connect();
        $breakdownRows    = $db->table('pms_rate_plan_breakdowns b')
            ->select('b.rate_plan_id, b.amount, b.is_percentage, tt.code AS tx_code, tt.name AS tx_name')
            ->join('pms_transaction_types tt', 'tt.id = b.transaction_type_id', 'left')
            ->orderBy('b.id', 'ASC')
            ->get()
            ->getResultArray();
        $breakdownsByPlan = [];
        foreach ($breakdownRows as $br) {
            $rpId = (int) ($br['rate_plan_id'] ?? 0);
            if ($rpId > 0) {
                $breakdownsByPlan[$rpId][] = [
                    'tx_code'       => (string) ($br['tx_code'] ?? ''),
                    'tx_name'       => (string) ($br['tx_name'] ?? ''),
                    'amount'        => (float) ($br['amount'] ?? 0),
                    'is_percentage' => ! empty($br['is_percentage']),
                ];
            }
        }

        return view('front_office/group_ci/create', array_merge($this->viewData, [
            'title'                => service('request')->getLocale() === 'id'
                ? 'Reservasi Grup Cepat'
                : 'Express Group Reservation',
            'room_types'           => $roomTypes,
            'room_rates'           => $activeRates,
            'room_rate_breakdowns' => $roomRateBreakdowns,
            'rate_plan_breakdowns' => $breakdownsByPlan,
            'tax_items'            => $taxItems,
            'global_tax_inclusive' => $taxServiceModel->isGlobalTaxInclusive(),
            'branches'             => $branches,
            'fo_companies'         => $foCompanies,
            'booking_sources'      => ReservationModel::BOOKING_SOURCES,
            'default_ci'           => $defaultCi,
            'default_co'           => $defaultCo,
            'availability_table'   => $availTable,
        ]));
    }

    /**
     * AJAX: Refresh Room Available Table when Check-In / Check-Out dates change on Express Group form.
     */
    public function availableRoomsAjax()
    {
        $bizToday = $this->getBusinessDate();
        $ci = trim((string) ($this->request->getGet('check_in') ?: $bizToday));
        $co = trim((string) ($this->request->getGet('check_out') ?: date('Y-m-d', strtotime($bizToday . ' +1 day'))));
        if (strtotime($co) <= strtotime($ci)) {
            $co = date('Y-m-d', strtotime($ci . ' +1 day'));
        }

        return $this->response->setJSON([
            'status'             => 'success',
            'check_in'           => $ci,
            'check_out'          => $co,
            'availability_table' => $this->buildRoomAvailabilityTable($ci, $co),
        ]);
    }

    /**
     * Store Express Group Booking (by Room Type Qty + Group Member Names table, WITHOUT room numbers yet).
     * Room numbers are selected later right before Check-In.
     */
    public function quickStore()
    {
        $post        = $this->request->getPost();
        $isId        = service('request')->getLocale() === 'id';
        $groupName   = trim((string) ($post['group_name'] ?? ''));
        $checkIn     = trim((string) ($post['check_in_date'] ?? ''));
        $checkOut    = trim((string) ($post['check_out_date'] ?? ''));
        $source      = trim((string) ($post['source'] ?? 'Direct'));
        $branchId    = (int) ($post['branch_id'] ?? 0) ?: null;
        $actionMode  = ($post['action_mode'] ?? 'reserve') === 'save_and_ci' ? 'save_and_ci' : 'reserve';
        $qtyByType   = (array) ($post['qty_by_type'] ?? []);
        $rateByType  = (array) ($post['rate_by_type'] ?? []);
        $membersPost = (array) ($post['members'] ?? []);
        $discountAmt = max(0.0, (float) preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) ($post['discount_amount'] ?? '0'))));

        if ($groupName === '' || $checkIn === '' || $checkOut === '') {
            return redirect()->back()->withInput()->with('error', $isId
                ? 'Nama grup, tanggal Check-In, dan Check-Out wajib diisi.'
                : 'Group name, Check-In date, and Check-Out date are required.');
        }
        if (strtotime($checkOut) <= strtotime($checkIn)) {
            return redirect()->back()->withInput()->with('error', ld('App.err_res_invalid_dates'));
        }

        // Parse Group Member Names table rows (supports rows with OR without room_type_id for 'reserve' mode)
        $memberRows         = [];
        $allMemberLines     = [];
        $requestedTypes     = [];
        $totalRoomsReq      = 0;
        $unassignedNamedCnt = 0;

        foreach ($membersPost as $mRow) {
            if (! is_array($mRow)) {
                continue;
            }
            $nm      = trim((string) ($mRow['name'] ?? ''));
            $rowTid  = (int) ($mRow['room_type_id'] ?? 0);
            $rowRate = (int) ($mRow['room_rate_id'] ?? 0);
            $adults  = max(1, (int) ($mRow['adults'] ?? 1));
            $child   = max(0, (int) ($mRow['children'] ?? 0));
            $notes   = trim((string) ($mRow['notes'] ?? ''));

            if ($nm === '' && $rowTid <= 0) {
                continue;
            }

            $entry = [
                'name'         => $nm,
                'room_type_id' => $rowTid,
                'room_rate_id' => $rowRate,
                'adults'       => $adults,
                'children'     => $child,
                'notes'        => $notes,
            ];
            $allMemberLines[] = $entry;
            if ($nm !== '') {
                $memberRows[] = $entry;
            }
            if ($rowTid > 0) {
                $requestedTypes[$rowTid] = ($requestedTypes[$rowTid] ?? 0) + 1;
                $totalRoomsReq++;
            } elseif ($nm !== '') {
                $unassignedNamedCnt++;
            }
        }

        // Backward-compatible fallback if qty_by_type[] was posted instead of per-row room_type_id
        $usePerRowRooms = ! empty($allMemberLines);
        if ($totalRoomsReq <= 0 && ! empty($qtyByType)) {
            foreach ($qtyByType as $tid => $qty) {
                $tid = (int) $tid;
                $qty = max(0, (int) $qty);
                if ($tid > 0 && $qty > 0) {
                    $requestedTypes[$tid] = $qty;
                    $totalRoomsReq       += $qty;
                }
            }
            if ($totalRoomsReq > 0) {
                $usePerRowRooms = false;
            }
        }

        if (empty($allMemberLines) && $totalRoomsReq <= 0) {
            return redirect()->back()->withInput()->with('error', $isId
                ? 'Isi minimal 1 nama anggota grup atau pilih kamar terlebih dahulu.'
                : 'Please enter at least 1 group member name or select a room first.');
        }

        // Direct Check-In REQUIRES all member rows to have a room type selected
        if ($actionMode === 'save_and_ci' && ($totalRoomsReq <= 0 || $unassignedNamedCnt > 0)) {
            return redirect()->back()->withInput()->with('error', $isId
                ? 'Untuk langsung Check-In, semua anggota grup harus dipilih kamarnya terlebih dahulu. Jika belum menentukan kamar, gunakan "Simpan Reservasi Grup".'
                : 'For direct Check-In, all group members must have a room selected first. Use "Save Group Reservation" if rooms are not chosen yet.');
        }

        // Validate availability per Room Type for selected dates
        $availTable = $this->buildRoomAvailabilityTable($checkIn, $checkOut);
        $availById  = [];
        foreach ($availTable as $row) {
            $availById[(int) $row['room_type_id']] = $row;
        }

        foreach ($requestedTypes as $tid => $qty) {
            $info = $availById[$tid] ?? null;
            if (! $info) {
                return redirect()->back()->withInput()->with('error', $isId
                    ? 'Tipe kamar yang dipilih tidak valid.'
                    : 'Selected room type is invalid.');
            }
            if ($qty > (int) $info['available_count']) {
                return redirect()->back()->withInput()->with('error', ($isId
                    ? "Kamar tersedia untuk {$info['name']} hanya {$info['available_count']} (diminta {$qty})."
                    : "Only {$info['available_count']} room(s) available for {$info['name']} (requested {$qty})."));
            }
        }

        $db     = \Config\Database::connect();
        $userId = (int) (session('pms_user_id') ?? 0) ?: null;

        // Resolve or auto-create PIC Guest
        $guestId  = (int) ($post['guest_id'] ?? 0);
        $picName  = trim((string) ($post['pic_name'] ?? ''));
        $picPhone = trim((string) ($post['pic_phone'] ?? ''));
        $picEmail = trim((string) ($post['pic_email'] ?? ''));

        $guestModel = new GuestModel();
        if ($guestId > 0) {
            $existingGuest = $guestModel->find($guestId);
            if (! $existingGuest) {
                $guestId = 0;
            }
        }

        if ($guestId <= 0) {
            $effectivePic = $picName !== '' ? $picName : ($memberRows[0]['name'] ?? ('PIC ' . $groupName));
            $parts        = preg_split('/\s+/', $effectivePic, 2);
            $firstName    = trim((string) ($parts[0] ?? $effectivePic));
            $lastName     = trim((string) ($parts[1] ?? ''));

            $guestId = (int) $guestModel->insert([
                'first_name' => $firstName,
                'last_name'  => $lastName,
                'phone'      => $picPhone !== '' ? $picPhone : null,
                'email'      => $picEmail !== '' ? $picEmail : null,
                'guest_type' => 'Group',
                'created_by' => $userId,
            ], true);
        }

        $roomRateModel   = new RoomRateModel();
        $taxServiceModel = new TaxServiceModel();
        $nights          = max(1, (int) round((strtotime($checkOut) - strtotime($checkIn)) / 86400));

        $activeRates       = $roomRateModel->getActiveRatesForBooking();
        $rateByComposite   = [];
        $defaultRateByType = [];
        foreach ($activeRates as $rtRow) {
            $tid = (int) $rtRow['room_type_id'];
            $rid = (int) $rtRow['id'];
            $rateByComposite[$rid . '_' . $tid] = $rtRow;
            if (! isset($defaultRateByType[$tid])) {
                $defaultRateByType[$tid] = $rtRow;
            }
        }

        $preparedLines = [];
        $taxableSub    = 0.0;
        $nettSub       = 0.0;
        $totalAdults   = 0;
        $totalChildren = 0;

        if ($usePerRowRooms) {
            // Preserve EVERY member row (including rows without a room type chosen yet in 'reserve' mode)
            foreach ($allMemberLines as $mLine) {
                $tid          = (int) $mLine['room_type_id'];
                $lineAdults   = max(1, (int) $mLine['adults']);
                $lineChildren = max(0, (int) $mLine['children']);
                $totalAdults   += $lineAdults;
                $totalChildren += $lineChildren;

                $guestLabel = $mLine['name'];
                if ($mLine['notes'] !== '') {
                    $guestLabel = $guestLabel !== '' ? ($guestLabel . ' (' . $mLine['notes'] . ')') : $mLine['notes'];
                }

                if ($tid <= 0) {
                    // Saved without room type yet — room & rate can be picked later in Rooming List or Check-In modal
                    $preparedLines[] = [
                        'room_id'         => null,
                        'room_type_id'    => null,
                        'rate_plan_id'    => null,
                        'room_rate_id'    => null,
                        'adults'          => $lineAdults,
                        'children'        => $lineChildren,
                        'price_per_night' => 0.00,
                        'guest_names'     => $guestLabel !== '' ? $guestLabel : null,
                    ];
                    continue;
                }

                $typeInfo   = $availById[$tid];
                $pickedRate = (int) ($mLine['room_rate_id'] ?: ($rateByType[$tid] ?? 0));
                $rateRow    = ($pickedRate > 0 && isset($rateByComposite[$pickedRate . '_' . $tid]))
                    ? $rateByComposite[$pickedRate . '_' . $tid]
                    : ($defaultRateByType[$tid] ?? null);

                if ($rateRow) {
                    $calc           = $this->reservationModel->calculateStayPrice($rateRow, $checkIn, $checkOut);
                    $pricePerNight  = (float) $calc['avg_per_night'];
                    $lineSubtotal   = (float) $calc['subtotal'];
                    $isTax          = (bool) ($calc['is_taxable'] ?? true);
                    $isSvc          = (bool) ($calc['is_serviceable'] ?? $isTax);
                    $isTaxInclusive = (bool) $calc['is_tax_inclusive'];
                    $ratePlanId     = ! empty($rateRow['rate_plan_id']) ? (int) $rateRow['rate_plan_id'] : null;
                    $roomRateId     = (int) $rateRow['id'];
                } else {
                    $pricePerNight  = (float) ($typeInfo['base_price'] ?? 0);
                    $lineSubtotal   = round($pricePerNight * $nights, 2);
                    $isTax          = true;
                    $isSvc          = true;
                    $isTaxInclusive = $taxServiceModel->isGlobalTaxInclusive();
                    $ratePlanId     = null;
                    $roomRateId     = null;
                }

                if ($isTaxInclusive || (! $isTax && ! $isSvc)) {
                    $nettSub += $lineSubtotal;
                } else {
                    $taxableSub  += $lineSubtotal;
                    $lineTaxCalc  = $taxServiceModel->calculateChargeTax($lineSubtotal, 'ROOM', $isTax, false, null, $isSvc);
                    $perLineTax   = ($perLineTax ?? 0.0) + (float) ($lineTaxCalc['total_added'] ?? 0.0);
                }

                $preparedLines[] = [
                    'room_id'         => null, // Nomor kamar fisik baru dipilih saat Check-In
                    'room_type_id'    => $tid,
                    'rate_plan_id'    => $ratePlanId,
                    'room_rate_id'    => $roomRateId,
                    'adults'          => $lineAdults,
                    'children'        => $lineChildren,
                    'price_per_night' => round($pricePerNight, 2),
                    'guest_names'     => $guestLabel !== '' ? $guestLabel : null,
                ];
            }
        } else {
            // Distribute member rows evenly across booked room slots (fallback mode)
            $slots = array_fill(0, $totalRoomsReq, ['names' => [], 'adults' => 0, 'children' => 0]);
            foreach ($memberRows as $idx => $m) {
                $slot = $idx % $totalRoomsReq;
                $slots[$slot]['names'][]   = $m['name'];
                $slots[$slot]['adults']   += $m['adults'];
                $slots[$slot]['children'] += $m['children'];
            }

            $slotCursor = 0;
            foreach ($requestedTypes as $tid => $qty) {
                $typeInfo   = $availById[$tid];
                $pickedRate = (int) ($rateByType[$tid] ?? 0);
                $rateRow    = ($pickedRate > 0 && isset($rateByComposite[$pickedRate . '_' . $tid]))
                    ? $rateByComposite[$pickedRate . '_' . $tid]
                    : ($defaultRateByType[$tid] ?? null);

                if ($rateRow) {
                    $calc           = $this->reservationModel->calculateStayPrice($rateRow, $checkIn, $checkOut);
                    $pricePerNight  = (float) $calc['avg_per_night'];
                    $lineSubtotal   = (float) $calc['subtotal'];
                    $isTax          = (bool) ($calc['is_taxable'] ?? true);
                    $isSvc          = (bool) ($calc['is_serviceable'] ?? $isTax);
                    $isTaxInclusive = (bool) $calc['is_tax_inclusive'];
                    $ratePlanId     = ! empty($rateRow['rate_plan_id']) ? (int) $rateRow['rate_plan_id'] : null;
                    $roomRateId     = (int) $rateRow['id'];
                } else {
                    $pricePerNight  = (float) ($typeInfo['base_price'] ?? 0);
                    $lineSubtotal   = round($pricePerNight * $nights, 2);
                    $isTax          = true;
                    $isSvc          = true;
                    $isTaxInclusive = $taxServiceModel->isGlobalTaxInclusive();
                    $ratePlanId     = null;
                    $roomRateId     = null;
                }

                for ($i = 0; $i < $qty; $i++) {
                    if ($isTaxInclusive || (! $isTax && ! $isSvc)) {
                        $nettSub += $lineSubtotal;
                    } else {
                        $taxableSub += $lineSubtotal;
                        $lineTaxCalc = $taxServiceModel->calculateChargeTax($lineSubtotal, 'ROOM', $isTax, false, null, $isSvc);
                        $perLineTax  = ($perLineTax ?? 0.0) + (float) ($lineTaxCalc['total_added'] ?? 0.0);
                    }

                    $slotData       = $slots[$slotCursor++] ?? ['names' => [], 'adults' => 0, 'children' => 0];
                    $lineAdults     = $slotData['adults'] > 0 ? (int) $slotData['adults'] : 1;
                    $lineChildren   = (int) $slotData['children'];
                    $totalAdults   += $lineAdults;
                    $totalChildren += $lineChildren;

                    $preparedLines[] = [
                        'room_id'         => null,
                        'room_type_id'    => $tid,
                        'rate_plan_id'    => $ratePlanId,
                        'room_rate_id'    => $roomRateId,
                        'adults'          => $lineAdults,
                        'children'        => $lineChildren,
                        'price_per_night' => round($pricePerNight, 2),
                        'guest_names'     => ! empty($slotData['names']) ? implode(', ', $slotData['names']) : null,
                    ];
                }
            }
        }

        $taxAmount = round((float) ($perLineTax ?? 0.0), 2);
        $taxRate   = $taxableSub > 0 ? round(($taxAmount / $taxableSub) * 100, 2) : 0.0;

        $grandTotal   = max(0.0, round($taxableSub + $nettSub + $taxAmount - $discountAmt, 2));
        $resolvedComp = (new FoCompanyModel())->resolveFromPost(
            (int) ($post['fo_company_id'] ?? 0),
            (string) ($post['company_name'] ?? '')
        );

        $folioPref    = ($post['preferred_folio_mode'] ?? 'group') === 'individual' ? 'individual' : 'group';
        $cashierRem   = trim((string) ($post['cashier_remark'] ?? ''));
        $folioTag     = $folioPref === 'individual' ? '[Folio: Sendiri-Sendiri]' : '[Folio: Group Folio]';
        $finalCashRem = $cashierRem !== '' ? ($folioTag . ' ' . $cashierRem) : $folioTag;

        $bookingCode = 'GRP-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $db->transStart();

        $resId = (int) $this->reservationModel->insert([
            'branch_id'        => $branchId,
            'booking_code'     => $bookingCode,
            'guest_id'         => $guestId,
            'is_group'         => 1,
            'group_name'       => $groupName,
            'company_name'     => $resolvedComp['company_name'],
            'fo_company_id'    => $resolvedComp['fo_company_id'],
            'source'           => $source !== '' ? $source : 'Direct',
            'status'           => 'Reserved',
            'check_in_date'    => $checkIn,
            'check_out_date'   => $checkOut,
            'actual_check_in'  => null,
            'adults'           => max(1, $totalAdults),
            'children'         => max(0, $totalChildren),
            'special_requests' => trim((string) ($post['special_requests'] ?? '')) ?: null,
            'checkin_remark'   => trim((string) ($post['checkin_remark'] ?? '')) ?: null,
            'cashier_remark'   => $finalCashRem,
            'tax_rate'         => $taxRate,
            'tax_amount'       => round($taxAmount, 2),
            'discount_amount'  => round($discountAmt, 2),
            'extra_beds'       => 0,
            'total_amount'     => $grandTotal,
            'paid_amount'      => 0,
            'balance_amount'   => $grandTotal,
            'created_by'       => $userId,
        ], true);

        foreach ($preparedLines as $line) {
            $this->resRoomModel->insert([
                'reservation_id'  => $resId,
                'room_id'         => null,
                'room_type_id'    => $line['room_type_id'],
                'rate_plan_id'    => $line['rate_plan_id'],
                'room_rate_id'    => $line['room_rate_id'],
                'adults'          => $line['adults'],
                'children'        => $line['children'],
                'price_per_night' => $line['price_per_night'],
                'guest_names'     => $line['guest_names'],
                'status'          => 'Reserved',
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', ld('App.save_error'));
        }

        $savedLinesCount = count($preparedLines);
        $msg = ($isId
            ? 'Reservasi Grup berhasil dibuat: '
            : 'Group Reservation created: ')
            . $groupName . ' (' . $bookingCode . ', ' . $savedLinesCount . ' ' . ($isId ? 'baris tamu' : 'guest row(s)') . '). '
            . ($isId ? 'Silakan pilih nomor kamar di Rooming List atau saat proses Check-In.' : 'Please pick rooms in Rooming List or during Check-In.');

        if ($actionMode === 'save_and_ci') {
            return redirect()->to('front-office/group-check-in?ci_modal=' . $resId)->with('success', $msg);
        }

        return redirect()->to('front-office/group-check-in')->with('success', $msg);
    }

    /**
     * AJAX: Preview Group Check-In modal data (Room Available table + room assignment lines + selectable rooms per type).
     */
    public function checkInPreview($reservationId)
    {
        $reservationId = (int) $reservationId;
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation || $reservation['status'] !== 'Reserved') {
            return $this->response->setJSON(['status' => 'error', 'message' => ld('App.err_res_cannot_checkin')]);
        }

        $rooms        = $this->resRoomModel->getRoomsForReservation($reservationId);
        $picGuest     = (new GuestModel())->find($reservation['guest_id']);
        $nights       = max(1, (int) round((strtotime($reservation['check_out_date']) - strtotime($reservation['check_in_date'])) / 86400));
        $availTable   = $this->buildRoomAvailabilityTable($reservation['check_in_date'], $reservation['check_out_date'], $reservationId);
        $selectableBy = $this->buildSelectableRoomsByType($reservation['check_in_date'], $reservation['check_out_date'], $reservationId);

        // Keep only selectable rooms (VR prioritized first) per room type for dropdown + flattened list for rows with no room_type_id yet
        $typeMetaById = [];
        foreach ($availTable as $at) {
            $typeMetaById[(int) $at['room_type_id']] = [
                'code' => (string) ($at['code'] ?? ''),
                'name' => (string) ($at['name'] ?? ''),
            ];
        }
        $dropdownByType    = [];
        $allSelectableFlat = [];
        foreach ($selectableBy as $tid => $list) {
            $pickable = array_values(array_filter($list, static fn ($r) => ! empty($r['selectable'])));
            usort($pickable, static function ($a, $b) {
                $cmp = ((int) ! empty($b['is_vr'])) <=> ((int) ! empty($a['is_vr']));
                return $cmp !== 0 ? $cmp : strcmp((string) $a['room_number'], (string) $b['room_number']);
            });
            $dropdownByType[$tid] = $pickable;
            foreach ($pickable as $pItem) {
                $pItem['room_type_id']   = (int) $tid;
                $pItem['room_type_code'] = $typeMetaById[(int) $tid]['code'] ?? '';
                $pItem['room_type_name'] = $typeMetaById[(int) $tid]['name'] ?? '';
                $allSelectableFlat[]     = $pItem;
            }
        }

        $roomLines = [];
        foreach ($rooms as $rm) {
            $roomLines[] = [
                'id'             => (int) $rm['id'],
                'room_type_id'   => (int) ($rm['room_type_id'] ?? 0),
                'room_type_code' => (string) ($rm['room_type_code'] ?? ''),
                'room_type_name' => (string) ($rm['room_type_name'] ?? ''),
                'room_id'        => ! empty($rm['room_id']) ? (int) $rm['room_id'] : null,
                'room_number'    => (string) ($rm['room_number'] ?? ''),
                'guest_names'    => (string) ($rm['guest_names'] ?? ''),
                'adults'         => (int) ($rm['adults'] ?? 1),
                'children'       => (int) ($rm['children'] ?? 0),
            ];
        }

        return $this->response->setJSON([
            'status'                   => 'success',
            'reservation_id'           => $reservationId,
            'booking_code'             => $reservation['booking_code'],
            'group_name'               => $reservation['group_name'] ?: '-',
            'company_name'             => $reservation['company_name'] ?: '',
            'pic_name'                 => trim(($picGuest['first_name'] ?? '') . ' ' . ($picGuest['last_name'] ?? '')),
            'check_in_date'            => $reservation['check_in_date'],
            'check_out_date'           => $reservation['check_out_date'],
            'nights'                   => $nights,
            'availability_table'       => $availTable,
            'rooms'                    => $roomLines,
            'selectable_rooms_by_type' => $dropdownByType,
            'all_selectable_rooms'     => $allSelectableFlat,
        ]);
    }

    /**
     * Batch 1-Click Check-In all rooms of a Group Booking.
     * Requires room numbers to be chosen first (either submitted in `room_assignments` from CI modal or already assigned).
     */
    public function processCheckIn($reservationId)
    {
        $reservationId = (int) $reservationId;
        $isId          = service('request')->getLocale() === 'id';
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation || $reservation['status'] !== 'Reserved') {
            return redirect()->to('front-office/group-check-in')->with('error', ld('App.err_res_cannot_checkin'));
        }

        $rooms = $this->resRoomModel->where('reservation_id', $reservationId)->orderBy('id', 'ASC')->findAll();
        if (empty($rooms)) {
            return redirect()->to('front-office/group-check-in')->with('error', ld('App.err_res_assign_first'));
        }

        $postedRooms = (array) ($this->request->getPost('room_assignments') ?? []);
        $postedNames = (array) ($this->request->getPost('guest_names') ?? []);

        // Apply submitted room choices from CI Modal and enforce every room line has a unique chosen room_id
        $selectableBy     = $this->buildSelectableRoomsByType($reservation['check_in_date'], $reservation['check_out_date'], $reservationId);
        $validByType      = [];
        $roomTypeByRoomId = [];
        foreach ($selectableBy as $tid => $list) {
            foreach ($list as $cand) {
                if (! empty($cand['selectable'])) {
                    $cid = (int) $cand['id'];
                    $validByType[(int) $tid][$cid] = true;
                    $roomTypeByRoomId[$cid]        = (int) $tid;
                }
            }
        }

        $roomRateModel     = new RoomRateModel();
        $defaultRateByType = [];
        foreach ($roomRateModel->getActiveRatesForBooking() as $rtRow) {
            $rtKey = (int) $rtRow['room_type_id'];
            if (! isset($defaultRateByType[$rtKey])) {
                $defaultRateByType[$rtKey] = $rtRow;
            }
        }

        $usedRoomIds = [];
        $finalPlans  = [];
        $needsRecalc = false;
        foreach ($rooms as $rm) {
            $rrId   = (int) $rm['id'];
            $tid    = (int) ($rm['room_type_id'] ?? 0);
            $chosen = array_key_exists($rrId, $postedRooms)
                ? (int) $postedRooms[$rrId]
                : (int) ($rm['room_id'] ?? 0);

            if ($chosen <= 0) {
                return redirect()->to('front-office/group-check-in?ci_modal=' . $reservationId)
                    ->with('error', $isId
                        ? 'Semua baris kamar harus dipilih nomor kamarnya terlebih dahulu sebelum Check-In.'
                        : 'All room rows must have a room number selected before Check-In.');
            }

            if (isset($usedRoomIds[$chosen])) {
                return redirect()->to('front-office/group-check-in?ci_modal=' . $reservationId)
                    ->with('error', $isId
                        ? 'Nomor kamar tidak boleh dipilih ganda dalam satu grup.'
                        : 'Duplicate room number selected within the same group.');
            }

            $isOwnRoom = ((int) ($rm['room_id'] ?? 0) === $chosen);
            $isValid   = $isOwnRoom || ($tid > 0 ? ! empty($validByType[$tid][$chosen]) : ! empty($roomTypeByRoomId[$chosen]));
            if (! $isValid) {
                return redirect()->to('front-office/group-check-in?ci_modal=' . $reservationId)
                    ->with('error', $isId
                        ? 'Kamar yang dipilih tidak tersedia atau tidak sesuai tipe kamar.'
                        : 'Selected room is unavailable or does not match the room type.');
            }

            $usedRoomIds[$chosen] = true;
            $gName = array_key_exists($rrId, $postedNames)
                ? trim((string) $postedNames[$rrId])
                : (string) ($rm['guest_names'] ?? '');

            $inferredTid = ($tid <= 0 && ! empty($roomTypeByRoomId[$chosen])) ? (int) $roomTypeByRoomId[$chosen] : 0;
            if ($inferredTid > 0) {
                $needsRecalc = true;
            }

            $finalPlans[] = [
                'rr_id'        => $rrId,
                'room_id'      => $chosen,
                'inferred_tid' => $inferredTid,
                'guest_names'  => $gName !== '' ? $gName : null,
            ];
        }

        $blocked = RoomStatusLogModel::findBlockedRooms(array_column($finalPlans, 'room_id'));
        if (! empty($blocked)) {
            $list   = implode(', ', array_map(static fn ($b) => $b['room_number'] . ' (' . $b['status_code'] . ')', $blocked));
            $errMsg = $isId
                ? 'Group Check-In ditolak: kamar sedang diblokir — ' . $list
                : 'Group Check-In blocked: room is currently out of service — ' . $list;
            return redirect()->to('front-office/group-check-in')->with('error', $errMsg);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->reservationModel->update($reservationId, [
            'status'          => 'Checked-In',
            'actual_check_in' => $this->getBusinessTimestamp(),
        ]);

        $transitions = [];
        foreach ($finalPlans as $plan) {
            $updLine = [
                'room_id'     => $plan['room_id'],
                'guest_names' => $plan['guest_names'],
                'status'      => 'Checked-In',
            ];
            if (! empty($plan['inferred_tid'])) {
                $iTid                    = (int) $plan['inferred_tid'];
                $updLine['room_type_id'] = $iTid;
                $defRate                 = $defaultRateByType[$iTid] ?? null;
                if ($defRate) {
                    $calc                       = $this->reservationModel->calculateStayPrice($defRate, $reservation['check_in_date'], $reservation['check_out_date']);
                    $updLine['room_rate_id']    = (int) $defRate['id'];
                    $updLine['rate_plan_id']    = ! empty($defRate['rate_plan_id']) ? (int) $defRate['rate_plan_id'] : null;
                    $updLine['price_per_night'] = round((float) $calc['avg_per_night'], 2);
                } else {
                    $rtInfo                     = $db->table('pms_room_types')->select('base_price')->where('id', $iTid)->get()->getRowArray();
                    $updLine['price_per_night'] = round((float) ($rtInfo['base_price'] ?? 0), 2);
                }
            }
            $this->resRoomModel->update($plan['rr_id'], $updLine);
            $tr = RoomStatusLogModel::transitionRoomOnCheckIn(
                $plan['room_id'],
                'FO_GROUP_CI',
                'Group Check-In ' . ($reservation['booking_code'] ?? '')
            );
            if ($tr) {
                $transitions[] = $tr['room_number'] . ' (' . $tr['old_code'] . ' → ' . $tr['new_code'] . ')';
            }
        }

        if ($needsRecalc) {
            $this->recalculateGroupReservationTotals($reservationId);
        }

        // Reclassify any pre-Check-In Group Advance Deposits (21040) -> AR Guest Ledger (11020)
        JournalEntryModel::reclassAdvanceDepositsOnCheckIn($reservationId);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('front-office/group-check-in')->with('error', ld('App.save_error'));
        }

        $msg = ld('App.gci_checked_in_ok') . ' (' . $reservation['booking_code'] . ')';
        if (! empty($transitions)) {
            $msg .= ' — ' . implode(', ', $transitions);
        }

        return redirect()->to('front-office/group-check-in')
            ->with('success', $msg);
    }

    /**
     * Recalculate a group reservation's tax_amount, total_amount, and balance_amount from its reservation_rooms rows.
     */
    private function recalculateGroupReservationTotals(int $reservationId): void
    {
        $res = $this->reservationModel->find($reservationId);
        if (! $res) {
            return;
        }
        $rooms           = $this->resRoomModel->where('reservation_id', $reservationId)->findAll();
        $nights          = max(1, (int) round((strtotime($res['check_out_date']) - strtotime($res['check_in_date'])) / 86400));
        $roomRateModel   = new RoomRateModel();
        $taxServiceModel = new TaxServiceModel();

        $subtotal   = 0.0;
        $taxableSub = 0.0;
        $taxAmt     = 0.0;
        foreach ($rooms as $line) {
            $lineSub = round((float) ($line['price_per_night'] ?? 0) * $nights, 2);
            $subtotal += $lineSub;
            if ($lineSub <= 0) {
                continue;
            }
            $isTax  = true;
            $isSvc  = true;
            $isNett = $taxServiceModel->isGlobalTaxInclusive();
            if (! empty($line['room_rate_id'])) {
                $rObj = $roomRateModel->find((int) $line['room_rate_id']);
                if ($rObj) {
                    $isTax  = array_key_exists('is_taxable', $rObj) ? ((int) $rObj['is_taxable'] === 1) : true;
                    $isSvc  = array_key_exists('is_serviceable', $rObj) ? ((int) $rObj['is_serviceable'] === 1) : $isTax;
                    $isNett = $taxServiceModel->isEffectiveTaxInclusive((int) ($rObj['is_tax_inclusive'] ?? 0) === 1);
                }
            }
            if (! $isNett && ($isTax || $isSvc)) {
                $taxableSub += $lineSub;
                $sim         = $taxServiceModel->calculateChargeTax($lineSub, 'ROOM', $isTax, false, null, $isSvc);
                $taxAmt     += (float) ($sim['total_added'] ?? 0.0);
            }
        }

        $taxAmt   = round($taxAmt, 2);
        $taxRate  = $taxableSub > 0 ? round(($taxAmt / $taxableSub) * 100, 2) : 0.0;
        $discount = max(0.0, (float) ($res['discount_amount'] ?? 0));
        $paid     = max(0.0, (float) ($res['paid_amount'] ?? 0));
        $total    = max(0.0, round($subtotal + $taxAmt - $discount, 2));

        $this->reservationModel->update($reservationId, [
            'tax_rate'       => $taxRate,
            'tax_amount'     => $taxAmt,
            'total_amount'   => $total,
            'balance_amount' => max(0.0, round($total - $paid, 2)),
        ]);
    }

    /**
     * AJAX: Preview Group Check-Out financials (Master Group Folio vs Individual Per-Room Folio) for 1-Click CO Modal.
     */
    public function checkOutPreview($reservationId)
    {
        $reservationId = (int) $reservationId;
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation || $reservation['status'] !== 'Checked-In') {
            return $this->response->setJSON(['status' => 'error', 'message' => ld('App.err_res_cannot_checkout')]);
        }

        $folioModel   = new FolioModel();
        $rooms        = $this->resRoomModel->getRoomsForReservation($reservationId);
        $transactions = $folioModel->getDetailedByReservation($reservationId);
        $picGuest     = (new GuestModel())->find($reservation['guest_id']);
        $nights       = max(1, (int) round((strtotime($reservation['check_out_date']) - strtotime($reservation['check_in_date'])) / 86400));

        $hasRoomChargePosted = false;
        $masterDebits        = 0.0;
        $masterCredits       = 0.0;
        $roomLedger          = [];

        foreach ($transactions as $t) {
            $amt      = (float) ($t['total_amount'] ?? 0);
            $isCredit = ($t['debit_credit'] ?? 'DEBIT') === 'CREDIT';
            if (in_array((string) ($t['type_code'] ?? ''), ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP'], true)) {
                $hasRoomChargePosted = true;
            }
            $rid = ! empty($t['room_id']) ? (int) $t['room_id'] : 0;
            if ($rid > 0) {
                if (! isset($roomLedger[$rid])) {
                    $roomLedger[$rid] = ['debits' => 0.0, 'credits' => 0.0];
                }
                if ($isCredit) {
                    $roomLedger[$rid]['credits'] += $amt;
                } else {
                    $roomLedger[$rid]['debits'] += $amt;
                }
            } else {
                if ($isCredit) {
                    $masterCredits += $amt;
                } else {
                    $masterDebits += $amt;
                }
            }
        }

        // Compute unposted room charges per room if not posted yet
        $preparedRoomCharges = ! $hasRoomChargePosted
            ? $this->buildRoomChargeLinesForReservation($reservation, $rooms)
            : [];
        $unpostedByRoom = [];
        foreach ($preparedRoomCharges as $pc) {
            $unpostedByRoom[(int) ($pc['room_id'] ?? 0)] = ($unpostedByRoom[(int) ($pc['room_id'] ?? 0)] ?? 0.0) + (float) $pc['net_total'];
        }

        $roomDetails         = [];
        $totalPostedDebits   = $masterDebits;
        $totalPostedCredits  = $masterCredits;
        $totalUnpostedCharge = 0.0;

        foreach ($rooms as $rm) {
            $rid            = (int) ($rm['room_id'] ?? 0);
            $pDeb           = (float) ($roomLedger[$rid]['debits'] ?? 0.0);
            $pCred          = (float) ($roomLedger[$rid]['credits'] ?? 0.0);
            $unposted       = (float) ($unpostedByRoom[$rid] ?? 0.0);
            $totalPostedDebits   += $pDeb;
            $totalPostedCredits  += $pCred;
            $totalUnpostedCharge += $unposted;

            $roomDetails[] = [
                'reservation_room_id'  => (int) $rm['id'],
                'room_id'              => $rid,
                'room_number'          => (string) ($rm['room_number'] ?? '-'),
                'room_type_code'       => (string) ($rm['room_type_code'] ?? ''),
                'room_type_name'       => (string) ($rm['room_type_name'] ?? ''),
                'guest_names'          => (string) ($rm['guest_names'] ?? ''),
                'posted_debits'        => round($pDeb, 2),
                'posted_credits'       => round($pCred, 2),
                'posted_balance'       => round($pDeb - $pCred, 2),
                'unposted_room_charge' => round($unposted, 2),
                'projected_balance'    => round(($pDeb + $unposted) - $pCred, 2),
            ];
        }

        $preferredMode = str_contains((string) ($reservation['cashier_remark'] ?? ''), 'Sendiri-Sendiri')
            ? 'individual'
            : 'group';

        $grandProjectedBalance = round(($totalPostedDebits + $totalUnpostedCharge) - $totalPostedCredits, 2);

        return $this->response->setJSON([
            'status'                 => 'success',
            'reservation_id'         => $reservationId,
            'booking_code'           => $reservation['booking_code'],
            'group_name'             => $reservation['group_name'] ?: '-',
            'company_name'           => $reservation['company_name'] ?: '',
            'pic_name'               => trim(($picGuest['first_name'] ?? '') . ' ' . ($picGuest['last_name'] ?? '')),
            'check_in_date'          => $reservation['check_in_date'],
            'check_out_date'         => $reservation['check_out_date'],
            'nights'                 => $nights,
            'preferred_folio_mode'   => $preferredMode,
            'has_room_charge_posted' => $hasRoomChargePosted,
            'master'                 => [
                'debits'  => round($masterDebits, 2),
                'credits' => round($masterCredits, 2),
                'balance' => round($masterDebits - $masterCredits, 2),
            ],
            'rooms'                  => $roomDetails,
            'totals'                 => [
                'posted_debits'          => round($totalPostedDebits, 2),
                'posted_credits'         => round($totalPostedCredits, 2),
                'unposted_room_charge'   => round($totalUnpostedCharge, 2),
                'grand_projected_balance'=> $grandProjectedBalance,
                'can_checkout_now'       => FolioModel::isFolioReadyForCheckOut($totalPostedDebits, $totalPostedCredits, count($transactions), (float) ($reservation['total_amount'] ?? 0)),
            ],
        ]);
    }

    /**
     * Batch 1-Click Check-Out for an In-House Group Booking with Folio Mode Choice:
     * - folio_mode = 'group'      : Consolidates all charges into Master Group Folio (room_id = NULL) & settles once.
     * - folio_mode = 'individual' : Keeps each room's charges separate (room_id = room.id) & settles per room.
     */
    public function processCheckOut($reservationId)
    {
        $reservationId = (int) $reservationId;
        $isId          = service('request')->getLocale() === 'id';
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation || $reservation['status'] !== 'Checked-In') {
            return redirect()->to('front-office/group-check-out')->with('error', ld('App.err_res_cannot_checkout'));
        }

        $folioMode       = ($this->request->getPost('folio_mode') === 'individual') ? 'individual' : 'group';
        $autoSettle      = (int) ($this->request->getPost('auto_settle') ?? 0) === 1;
        $defaultPayType  = (int) ($this->request->getPost('payment_type_id') ?? 0);
        $roomPayTypes    = (array) ($this->request->getPost('room_payment_type_id') ?? []);
        $refNumber       = trim((string) ($this->request->getPost('ref_number') ?? ''));
        $remarks         = trim((string) ($this->request->getPost('remarks') ?? ''));

        $folioModel   = new FolioModel();
        $paymentModel = new PaymentModel();
        $txTypeModel  = new TransactionTypeModel();
        $payTypeModel = new PaymentTypeModel();
        $rooms        = $this->resRoomModel->getRoomsForReservation($reservationId);
        $userId       = (int) (session('pms_user_id') ?? 0) ?: null;

        $db = \Config\Database::connect();
        $db->transStart();

        // 1. Check existing folio transactions
        $existingTxs         = $folioModel->getDetailedByReservation($reservationId);
        $hasRoomChargePosted = false;
        foreach ($existingTxs as $t) {
            if (in_array((string) ($t['type_code'] ?? ''), ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP'], true)) {
                $hasRoomChargePosted = true;
                break;
            }
        }

        // 2. Auto-post unposted room charges if requested (1-Click CO from unposted state)
        if ($autoSettle && ! $hasRoomChargePosted && ! empty($rooms)) {
            $rcType = $txTypeModel->where('code', 'ROOM_GROUP')->first()
                ?: $txTypeModel->where('code', 'ROOM_CHARGE')->first()
                ?: $txTypeModel->where('type', 'DEBIT')->first();

            if ($rcType) {
                $nights = max(1, (int) round((strtotime($reservation['check_out_date']) - strtotime($reservation['check_in_date'])) / 86400));
                $lines  = $this->buildRoomChargeLinesForReservation($reservation, $rooms, $rcType);

                foreach ($lines as $line) {
                    $targetRoomId = ($folioMode === 'group') ? null : $line['room_id'];
                    $newFolioId   = (int) $folioModel->insert([
                        'reservation_id'      => $reservationId,
                        'room_id'             => $targetRoomId,
                        'transaction_type_id' => (int) $rcType['id'],
                        'rate_plan_id'        => $line['rate_plan_id'] ?? null,
                        'room_rate_id'        => $line['room_rate_id'] ?? null,
                        'coa_id'              => $line['coa_id'],
                        'description'         => $line['description'],
                        'qty'                 => max(1, (int) ($line['qty'] ?? $nights)),
                        'amount'              => $line['net_unit_amount'],
                        'subtotal'            => $line['subtotal'],
                        'discount_amount'     => $line['disc_share'],
                        'tax_rate'            => $line['tax_rate_pct'],
                        'tax_amount'          => $line['tax_amount'],
                        'total_amount'        => $line['net_total'],
                        'is_paid'             => 0,
                        'created_by'          => $userId,
                    ], true);

                    JournalEntryModel::postForFolio($newFolioId, $line['coa_id'], null, JournalEntryModel::STATUS_DRAFT, $line['rate_plan_id'] ?? null, $line['room_rate_id'] ?? null);
                }
            }
        }

        // 3. If Group Folio mode selected, consolidate all room folio entries into Master Folio (room_id = NULL)
        if ($folioMode === 'group') {
            $db->table('pms_folios')
                ->where('reservation_id', $reservationId)
                ->where('deleted_at', null)
                ->where('room_id IS NOT NULL', null, false)
                ->update([
                    'room_id'    => null,
                    'updated_at' => date('Y-m-d H:i:s'),
                    'updated_by' => $userId,
                ]);
        }

        // 4. Auto-settle remaining balance(s) if requested
        if ($autoSettle) {
            $paymentTxType = $txTypeModel->where('code', 'PAYMENT')->first()
                ?: $txTypeModel->where('type', 'CREDIT')->first();

            $activePayTypes = [];
            foreach ($payTypeModel->where('is_active', 1)->findAll() as $pt) {
                $activePayTypes[(int) $pt['id']] = $pt;
            }

            $allTxs = $folioModel->getDetailedByReservation($reservationId);

            if ($folioMode === 'group') {
                $deb  = 0.0;
                $cred = 0.0;
                foreach ($allTxs as $t) {
                    $amt = (float) ($t['total_amount'] ?? 0);
                    if (($t['debit_credit'] ?? 'DEBIT') === 'CREDIT') {
                        $cred += $amt;
                    } else {
                        $deb += $amt;
                    }
                }
                $due = round($deb - $cred, 2);
                if ($due > 0.01) {
                    if (! $paymentTxType || $defaultPayType <= 0 || ! isset($activePayTypes[$defaultPayType])) {
                        $db->transRollback();
                        return redirect()->to('front-office/group-check-out')->with('error', $isId
                            ? 'Pilih metode pembayaran untuk melunasi Group Folio sebelum Check-Out.'
                            : 'Please select a payment method to settle the Group Folio before Check-Out.');
                    }
                    $this->recordGroupSettlementPayment(
                        $folioModel,
                        $paymentModel,
                        $reservationId,
                        null,
                        (int) $paymentTxType['id'],
                        $activePayTypes[$defaultPayType],
                        $due,
                        $refNumber,
                        $remarks !== '' ? $remarks : ('Group Folio Settlement ' . ($reservation['group_name'] ?: $reservation['booking_code'])),
                        $userId
                    );
                }
            } else {
                // Individual Folio mode: settle each room's balance on its own room_id (plus any master balance)
                $balByKey = [];
                foreach ($allTxs as $t) {
                    $key = ! empty($t['room_id']) ? (int) $t['room_id'] : 0;
                    $amt = (float) ($t['total_amount'] ?? 0);
                    $balByKey[$key] = ($balByKey[$key] ?? 0.0) + (($t['debit_credit'] ?? 'DEBIT') === 'CREDIT' ? -$amt : $amt);
                }

                $roomNumById = [];
                foreach ($rooms as $rm) {
                    if (! empty($rm['room_id'])) {
                        $roomNumById[(int) $rm['room_id']] = (string) ($rm['room_number'] ?? $rm['room_id']);
                    }
                }

                foreach ($balByKey as $rk => $dueAmt) {
                    $dueAmt = round((float) $dueAmt, 2);
                    if ($dueAmt <= 0.01) {
                        continue;
                    }
                    $chosenPtId = ($rk > 0 && ! empty($roomPayTypes[$rk]))
                        ? (int) $roomPayTypes[$rk]
                        : $defaultPayType;

                    if (! $paymentTxType || $chosenPtId <= 0 || ! isset($activePayTypes[$chosenPtId])) {
                        $db->transRollback();
                        return redirect()->to('front-office/group-check-out')->with('error', $isId
                            ? 'Pilih metode pembayaran untuk setiap kamar sebelum Check-Out.'
                            : 'Please select a payment method for each room before Check-Out.');
                    }

                    $rmLabel = $rk > 0 ? ('RM ' . ($roomNumById[$rk] ?? $rk)) : 'Master';
                    $this->recordGroupSettlementPayment(
                        $folioModel,
                        $paymentModel,
                        $reservationId,
                        $rk > 0 ? $rk : null,
                        (int) $paymentTxType['id'],
                        $activePayTypes[$chosenPtId],
                        $dueAmt,
                        $refNumber,
                        $remarks !== '' ? ($remarks . ' (' . $rmLabel . ')') : ('Individual Folio CO — ' . $rmLabel),
                        $userId
                    );
                }
            }
        }

        $folioModel->recalculateReservationFinancials($reservationId);

        // 5. Verify Folio eligibility (must be 0 balance & posted)
        $freshRes = $this->reservationModel->find($reservationId);
        $coCheck  = $folioModel->checkOutEligibility($reservationId, $freshRes ?: $reservation);
        if (! $coCheck['allowed']) {
            $db->transRollback();
            return redirect()->to('front-office/group-check-out')->with('error', $coCheck['reason']);
        }

        // 6. Complete Check-Out & transition every room status
        $this->reservationModel->update($reservationId, [
            'status'           => 'Checked-Out',
            'actual_check_out' => $this->getBusinessTimestamp(),
        ]);

        $branchId    = ! empty($reservation['branch_id']) ? (int) $reservation['branch_id'] : null;
        $transitions = [];
        $invoiceRooms = [];

        foreach ($rooms as $rm) {
            $this->resRoomModel->update((int) $rm['id'], ['status' => 'Checked-Out']);
            if (! empty($rm['room_id'])) {
                $tr = RoomStatusLogModel::transitionRoomOnCheckOut(
                    (int) $rm['room_id'],
                    $branchId,
                    'FO_GROUP_CO',
                    'Group Check-Out (' . strtoupper($folioMode) . ') ' . ($reservation['booking_code'] ?? ''),
                    $userId
                );
                if ($tr) {
                    $transitions[] = $tr['room_number'] . ' (' . $tr['old_code'] . ' → ' . $tr['new_code'] . ')';
                }
                $invoiceRooms[] = [
                    'room_id'     => (int) $rm['room_id'],
                    'room_number' => (string) ($rm['room_number'] ?? ''),
                    'guest_names' => (string) ($rm['guest_names'] ?? ''),
                ];
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('front-office/group-check-out')->with('error', ld('App.save_error'));
        }

        $modeLabel = $folioMode === 'individual'
            ? ($isId ? 'Folio Sendiri-Sendiri' : 'Individual Folios')
            : ($isId ? 'Group Folio' : 'Master Group Folio');

        $msg = ld('App.gci_checked_out_ok') . ' (' . $reservation['booking_code'] . ' • ' . $modeLabel . ')';
        if (! empty($transitions)) {
            $msg .= ' — ' . implode(', ', $transitions);
        }

        return redirect()->to('front-office/group-check-out')
            ->with('success', $msg)
            ->with('co_invoice_summary', [
                'reservation_id' => $reservationId,
                'booking_code'   => $reservation['booking_code'],
                'group_name'     => $reservation['group_name'] ?: '-',
                'folio_mode'     => $folioMode,
                'rooms'          => $invoiceRooms,
            ]);
    }

    /**
     * Helper: Build readable Room Available Table summary per Room Type for selected dates.
     */
    private function buildRoomAvailabilityTable(string $checkIn, string $checkOut, int $excludeReservationId = 0): array
    {
        $db        = \Config\Database::connect();
        $roomTypes = (new RoomTypeModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll();
        $grouped   = $this->buildSelectableRoomsByType($checkIn, $checkOut, $excludeReservationId);

        // Also count booked room lines without room_id assigned yet (unassigned bookings for overlapping dates)
        $unassignedQb = $db->table('pms_reservation_rooms rr')
            ->select('rr.room_type_id, COUNT(*) AS cnt')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('rr.room_id IS NULL', null, false)
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In'])
            ->where('r.check_in_date <', $checkOut)
            ->where('r.check_out_date >', $checkIn)
            ->groupBy('rr.room_type_id');
        if ($excludeReservationId > 0) {
            $unassignedQb->where('r.id !=', $excludeReservationId);
        }
        $unassignedMap = [];
        foreach ($unassignedQb->get()->getResultArray() as $u) {
            $unassignedMap[(int) $u['room_type_id']] = (int) $u['cnt'];
        }

        $table = [];
        foreach ($roomTypes as $rt) {
            $tid        = (int) $rt['id'];
            $list       = $grouped[$tid] ?? [];
            $totalRooms = count($list);
            $vrCount    = 0;
            $vcVdCount  = 0;
            $busyCount  = 0;
            $oooCount   = 0;
            $pickable   = 0;
            $vrNumbers  = [];

            foreach ($list as $rm) {
                if (! empty($rm['is_ooo'])) {
                    $oooCount++;
                } elseif (! empty($rm['is_busy'])) {
                    $busyCount++;
                } else {
                    $pickable++;
                    if (! empty($rm['is_vr'])) {
                        $vrCount++;
                        $vrNumbers[] = $rm['room_number'];
                    } else {
                        $vcVdCount++;
                    }
                }
            }

            $unassignedCnt = (int) ($unassignedMap[$tid] ?? 0);
            $netAvailable  = max(0, $pickable - $unassignedCnt);

            $table[] = [
                'room_type_id'     => $tid,
                'code'             => (string) $rt['code'],
                'name'             => (string) $rt['name'],
                'base_price'       => (float) ($rt['base_price'] ?? 0),
                'total_rooms'      => $totalRooms,
                'vr_count'         => $vrCount,
                'vc_vd_count'      => $vcVdCount,
                'busy_count'       => $busyCount + $unassignedCnt,
                'ooo_count'        => $oooCount,
                'available_count'  => $netAvailable,
                'vr_numbers'       => $vrNumbers,
            ];
        }

        return $table;
    }

    /**
     * Helper: Build selectable rooms grouped by room_type_id with live overlap & status indicators.
     */
    private function buildSelectableRoomsByType(string $checkIn, string $checkOut, int $excludeReservationId = 0): array
    {
        $db = \Config\Database::connect();

        $overlapQb = $db->table('pms_reservation_rooms rr')
            ->select('rr.room_id, r.booking_code, r.status AS res_status')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('rr.room_id IS NOT NULL', null, false)
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In'])
            ->where('r.check_in_date <', $checkOut)
            ->where('r.check_out_date >', $checkIn);
        if ($excludeReservationId > 0) {
            $overlapQb->where('r.id !=', $excludeReservationId);
        }
        $overlapRows = $overlapQb->get()->getResultArray();

        $busyMap = [];
        foreach ($overlapRows as $ov) {
            $busyMap[(int) $ov['room_id']] = $ov['booking_code'];
        }

        $rooms = $db->table('pms_rooms rm')
            ->select('rm.id, rm.room_number, rm.floor, rm.room_type_id, rt.code AS room_type_code, rs.code AS status_code, rs.name AS status_name')
            ->join('pms_room_types rt', 'rt.id = rm.room_type_id', 'left')
            ->join('pms_room_statuses rs', 'rs.id = rm.status_id', 'left')
            ->where('rm.is_active', 1)
            ->where('rm.deleted_at', null)
            ->orderBy('rm.room_number', 'ASC')
            ->get()
            ->getResultArray();

        $grouped = [];
        foreach ($rooms as $r) {
            $rid     = (int) $r['id'];
            $sc      = strtoupper((string) ($r['status_code'] ?? ''));
            $isOoo   = in_array($sc, ['OOO', 'OOI'], true);
            $isBusy  = isset($busyMap[$rid]);
            $isOcc   = in_array($sc, ['OC', 'OD', 'OR'], true);
            $canPick = ! $isOoo && ! $isBusy && ! $isOcc;

            $grouped[(int) $r['room_type_id']][] = [
                'id'             => $rid,
                'room_number'    => (string) $r['room_number'],
                'floor'          => (string) ($r['floor'] ?? ''),
                'room_type_code' => (string) ($r['room_type_code'] ?? ''),
                'status_code'    => $sc,
                'is_vr'        => ($sc === 'VR'),
                'is_ooo'       => $isOoo,
                'is_busy'      => $isBusy || $isOcc,
                'booked_code'  => $busyMap[$rid] ?? null,
                'selectable'   => $canPick,
            ];
        }

        return $grouped;
    }

    /**
     * Helper: Calculate room charge lines per room with tax & proportional discount allocation (matching FolioController::postRoomCharge).
     */
    private function buildRoomChargeLinesForReservation(array $reservation, array $rooms, ?array $rcType = null): array
    {
        $roomRateModel  = new RoomRateModel();
        $dailyRateModel = new \App\Models\ReservationDailyRateModel();
        $taxModel       = new TaxServiceModel();
        $nights         = max(1, (int) round((strtotime($reservation['check_out_date']) - strtotime($reservation['check_in_date'])) / 86400));
        $ovByRoom       = $dailyRateModel->getGroupedByRoomIds(array_map('intval', array_column($rooms, 'id')));

        $prepared   = [];
        $totalGross = 0.0;

        foreach ($rooms as $rm) {
            $rmOv = $ovByRoom[(int) $rm['id']] ?? [];
            if (! empty($rmOv)) {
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

                    $prepared[] = [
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

            $subtotal       = round((float) ($rm['price_per_night'] ?? 0) * $nights, 2);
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

            $prepared[] = [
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

        $resDiscount   = max(0.0, (float) ($reservation['discount_amount'] ?? 0));
        $remainingDisc = min($resDiscount, $totalGross);
        $lineCount     = count($prepared);

        foreach ($prepared as $idx => &$line) {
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
            $lineQty                 = max(1, (int) ($line['qty'] ?? $nights));
            $netTotal                = max(0.0, round($line['gross_total'] - $discShare, 2));
            $line['disc_share']      = round($discShare, 2);
            $line['net_total']       = $netTotal;
            $line['net_unit_amount'] = round($netTotal / $lineQty, 2);
        }
        unset($line);

        return $prepared;
    }

    /**
     * Helper: Record a payment in pms_folios + pms_payments + USALI journal entry.
     */
    private function recordGroupSettlementPayment(
        FolioModel $folioModel,
        PaymentModel $paymentModel,
        int $reservationId,
        ?int $roomId,
        int $paymentTxTypeId,
        array $paymentType,
        float $amount,
        string $refNumber,
        string $remarks,
        ?int $userId
    ): void {
        $payMethodName = (string) ($paymentType['name'] ?? 'Payment');
        $desc = $payMethodName
            . ($remarks !== '' ? ' — ' . $remarks : '')
            . ($refNumber !== '' ? ' [Ref: ' . $refNumber . ']' : '');

        $newFolioId = (int) $folioModel->insert([
            'reservation_id'      => $reservationId,
            'room_id'             => $roomId,
            'transaction_type_id' => $paymentTxTypeId,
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

        $newPaymentId = (int) $paymentModel->insert([
            'reservation_id'  => $reservationId,
            'folio_id'        => $newFolioId,
            'payment_type_id' => (int) $paymentType['id'],
            'amount'          => round($amount, 2),
            'payment_date'    => $this->getBusinessTimestamp(),
            'ref_number'      => $refNumber !== '' ? $refNumber : null,
            'remarks'         => $remarks !== '' ? $remarks : null,
            'created_by'      => $userId,
        ], true);

        JournalEntryModel::postForPayment($newPaymentId);
    }

    /**
     * Helper: Assignable vacant rooms (VR prioritized first, then VC/VD) for a reservation's stay dates.
     */
    private function getAssignableRoomsGroupedByType(array $reservation): array
    {
        $bizToday = $this->getBusinessDate();
        $selectableBy = $this->buildSelectableRoomsByType(
            (string) ($reservation['check_in_date'] ?? $bizToday),
            (string) ($reservation['check_out_date'] ?? date('Y-m-d', strtotime($bizToday . ' +1 day'))),
            (int) ($reservation['id'] ?? 0)
        );

        $statusRank = ['VR' => 0, 'VC' => 1, 'VD' => 2];
        $grouped    = [];
        foreach ($selectableBy as $tid => $list) {
            $pickable = array_values(array_filter($list, static fn ($r) => ! empty($r['selectable'])));
            usort($pickable, static function ($a, $b) use ($statusRank) {
                $ra = $statusRank[$a['status_code'] ?? ''] ?? 9;
                $rb = $statusRank[$b['status_code'] ?? ''] ?? 9;
                return $ra !== $rb ? ($ra <=> $rb) : strcmp((string) $a['room_number'], (string) $b['room_number']);
            });
            $grouped[(int) $tid] = $pickable;
        }

        return $grouped;
    }

    private function getVrRoomsGroupedByType(int $excludeReservationId = 0): array
    {
        $db = \Config\Database::connect();

        $busySub = $db->table('pms_reservation_rooms rr')
            ->select('rr.room_id')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('rr.room_id IS NOT NULL', null, false)
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In']);
        if ($excludeReservationId > 0) {
            $busySub->where('r.id !=', $excludeReservationId);
        }
        $busyIds = array_map('intval', array_column($busySub->get()->getResultArray(), 'room_id'));

        $qb = $db->table('pms_rooms rm')
            ->select('rm.id, rm.room_number, rm.floor, rm.room_type_id, rs.code AS status_code')
            ->join('pms_room_statuses rs', 'rs.id = rm.status_id')
            ->where('rm.is_active', 1)
            ->where('rm.deleted_at', null)
            ->where('rs.code', 'VR');

        if (! empty($busyIds)) {
            $qb->whereNotIn('rm.id', $busyIds);
        }

        $rows    = $qb->orderBy('rm.room_number', 'ASC')->get()->getResultArray();
        $grouped = [];
        foreach ($rows as $r) {
            $grouped[(int) $r['room_type_id']][] = $r;
        }
        return $grouped;
    }
}
