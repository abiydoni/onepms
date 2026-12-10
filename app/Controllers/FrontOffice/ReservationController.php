<?php

namespace App\Controllers\FrontOffice;

use App\Controllers\BaseController;
use App\Models\BranchModel;
use App\Models\GuestModel;
use App\Models\GuestTypeModel;
use App\Models\RatePlanModel;
use App\Models\ReservationModel;
use App\Models\ReservationRoomModel;
use App\Models\RoomModel;
use App\Models\RoomRateModel;
use App\Models\RoomStatusModel;
use App\Models\RoomTypeModel;
use App\Models\TaxServiceModel;

class ReservationController extends BaseController
{
    protected ReservationModel $reservationModel;
    protected ReservationRoomModel $resRoomModel;
    protected GuestModel $guestModel;
    protected RoomTypeModel $roomTypeModel;
    protected RatePlanModel $ratePlanModel;
    protected RoomRateModel $roomRateModel;
    protected TaxServiceModel $taxServiceModel;

    public function __construct()
    {
        $this->reservationModel = new ReservationModel();
        $this->resRoomModel     = new ReservationRoomModel();
        $this->guestModel       = new GuestModel();
        $this->roomTypeModel    = new RoomTypeModel();
        $this->ratePlanModel    = new RatePlanModel();
        $this->roomRateModel    = new RoomRateModel();
        $this->taxServiceModel  = new TaxServiceModel();
    }

    public function index()
    {
        $tab = (string) ($this->request->getGet('tab') ?: 'list');

        if ($tab === 'new') {
            return $this->create();
        }

        if (! in_array($tab, ['list', 'cancelled', 'group'], true)) {
            $tab = 'list';
        }

        $filters = [
            'tab'          => $tab,
            'q'            => $this->request->getGet('q'),
            'status'       => $this->request->getGet('status'),
            'source'       => $this->request->getGet('source'),
            'booking_type' => $this->request->getGet('booking_type'),
            'date_from'    => $this->request->getGet('date_from'),
            'date_to'      => $this->request->getGet('date_to'),
        ];

        $reservations = $this->reservationModel->getDetailedReservations($filters);

        $titleMap = [
            'list'      => ld('App.res_list_title'),
            'cancelled' => ld('App.res_cancelled_title'),
            'group'     => ld('App.res_group_title'),
        ];

        return view('front_office/reservation/index', array_merge($this->viewData, [
            'title'           => $titleMap[$tab] ?? ld('App.reservations'),
            'active_tab'      => $tab,
            'reservations'    => $reservations,
            'filters'         => $filters,
            'booking_sources' => ReservationModel::BOOKING_SOURCES,
        ]));
    }

    public function create()
    {
        $isGroup = (bool) $this->request->getGet('group');

        $roomTypes = $this->roomTypeModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll();
        $ratePlans = $this->ratePlanModel->where('is_active', 1)->orderBy('code', 'ASC')->findAll();
        $roomRates = $this->roomRateModel->getFilteredRates([]);
        $activeRates = array_values(array_filter($roomRates, static fn ($r) => ! empty($r['is_active'])));

        $taxItems = $this->taxServiceModel->where('is_active', 1)
            ->whereIn('applies_to', ['ALL', 'ROOM'])
            ->orderBy('is_compound', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        $branches    = (new BranchModel())->where('is_active', 1)->orderBy('is_main', 'DESC')->orderBy('name', 'ASC')->findAll();
        $guestTypes  = (new GuestTypeModel())->getActiveList();
        $defaultCi   = date('Y-m-d');
        $defaultCo   = date('Y-m-d', strtotime('+1 day'));
        $availMap    = $this->computeRoomTypeAvailability($defaultCi, $defaultCo);

        return view('front_office/reservation/create', array_merge($this->viewData, [
            'title'            => $isGroup ? ld('App.new_group_booking') : ld('App.new_reservation'),
            'is_group'         => $isGroup,
            'guest_types'      => $guestTypes,
            'room_types'       => $roomTypes,
            'rate_plans'       => $ratePlans,
            'room_rates'       => $activeRates,
            'tax_items'        => $taxItems,
            'branches'         => $branches,
            'availability_map' => $availMap,
            'booking_sources'  => ReservationModel::BOOKING_SOURCES,
        ]));
    }

    public function store()
    {
        $post      = $this->request->getPost();
        $guestId   = (int) ($post['guest_id'] ?? 0);
        $checkIn   = trim((string) ($post['check_in_date'] ?? ''));
        $checkOut  = trim((string) ($post['check_out_date'] ?? ''));
        $source    = trim((string) ($post['source'] ?? ''));
        $roomsPost = (array) ($post['rooms'] ?? []);

        if ($guestId <= 0 || $checkIn === '' || $checkOut === '' || empty($roomsPost)) {
            return redirect()->back()->withInput()->with('error', ld('App.err_res_required'));
        }
        if ($source === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_res_source_required'));
        }

        if (strtotime($checkOut) <= strtotime($checkIn)) {
            return redirect()->back()->withInput()->with('error', ld('App.err_res_dates'));
        }

        $isGroup     = ! empty($post['is_group']) ? 1 : 0;
        $groupName   = $isGroup ? (trim((string) ($post['group_name'] ?? '')) ?: null) : null;
        $companyName = trim((string) ($post['company_name'] ?? '')) ?: null;
        $branchId    = (int) ($post['branch_id'] ?? 0);
        $discount    = max(0.0, (float) preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) ($post['discount_amount'] ?? '0'))));

        // Calculate totals per room from Master Tarif (pms_room_rates)
        $totalAdults     = 0;
        $totalChildren   = 0;
        $taxableSubtotal = 0.0;
        $nettSubtotal    = 0.0;
        $preparedRooms   = [];

        foreach ($roomsPost as $rm) {
            $rtId = (int) ($rm['room_type_id'] ?? 0);
            if ($rtId <= 0) {
                continue;
            }
            $rpId     = (int) ($rm['rate_plan_id'] ?? 0);
            $rrId     = (int) ($rm['room_rate_id'] ?? 0);
            $adults   = max(1, (int) ($rm['adults'] ?? 1));
            $children = max(0, (int) ($rm['children'] ?? 0));
            $qty      = max(1, min(50, (int) ($rm['qty'] ?? 1)));

            $rateRow = null;
            if ($rrId > 0) {
                $rateRow = $this->roomRateModel->find($rrId);
            }
            if (! $rateRow) {
                $qb = $this->roomRateModel->where('room_type_id', $rtId)->where('is_active', 1);
                if ($rpId > 0) {
                    $qb->where('rate_plan_id', $rpId);
                }
                $rateRow = $qb->orderBy('id', 'ASC')->first();
            }

            $nights = max(1, (int) round((strtotime($checkOut) - strtotime($checkIn)) / 86400));
            $manualRate = trim((string) ($rm['custom_price'] ?? ''));

            if ($manualRate !== '' && is_numeric($manualRate) && (float) $manualRate >= 0) {
                $avgPerNight = (float) $manualRate;
                $roomSub     = $avgPerNight * $nights;
                $isNett      = ! empty($rateRow['is_tax_inclusive']);
            } elseif ($rateRow) {
                $calc        = $this->reservationModel->calculateStayPrice($rateRow, $checkIn, $checkOut);
                $avgPerNight = $calc['avg_per_night'];
                $roomSub     = $calc['subtotal'];
                $isNett      = $calc['is_tax_inclusive'];
                if ($rpId <= 0 && ! empty($rateRow['rate_plan_id'])) {
                    $rpId = (int) $rateRow['rate_plan_id'];
                }
                $rrId = (int) $rateRow['id'];
            } else {
                $rtRow       = $this->roomTypeModel->find($rtId);
                $avgPerNight = (float) ($rtRow['base_price'] ?? 0);
                $roomSub     = $avgPerNight * $nights;
                $isNett      = false;
            }

            $preRoomId = ($qty === 1 && ! empty($rm['room_id'])) ? (int) $rm['room_id'] : null;
            if ($preRoomId !== null) {
                $dbCheck = \Config\Database::connect();
                $rmChk   = $dbCheck->table('pms_rooms rm')
                    ->select('rm.id, rm.room_type_id, rs.code AS status_code')
                    ->join('pms_room_statuses rs', 'rs.id = rm.status_id', 'left')
                    ->where('rm.id', $preRoomId)
                    ->where('rm.is_active', 1)
                    ->where('rm.deleted_at', null)
                    ->get()
                    ->getRowArray();

                $validRoom = $rmChk
                    && (int) $rmChk['room_type_id'] === $rtId
                    && ! in_array((string) ($rmChk['status_code'] ?? ''), ['OOO', 'OOI'], true);

                // For same-day check-in, enforce VR-only pre-assignment
                if ($validRoom && $checkIn <= date('Y-m-d') && ($rmChk['status_code'] ?? '') !== 'VR') {
                    $validRoom = false;
                }

                // Ensure room is not already booked on overlapping dates
                if ($validRoom) {
                    $conflict = $dbCheck->table('pms_reservation_rooms rr')
                        ->join('pms_reservations r', 'r.id = rr.reservation_id')
                        ->where('rr.room_id', $preRoomId)
                        ->where('rr.deleted_at', null)
                        ->where('r.deleted_at', null)
                        ->whereIn('r.status', ['Reserved', 'Checked-In'])
                        ->where('r.check_in_date <', $checkOut)
                        ->where('r.check_out_date >', $checkIn)
                        ->countAllResults();
                    if ($conflict > 0) {
                        $validRoom = false;
                    }
                }

                if (! $validRoom) {
                    $preRoomId = null;
                }
            }

            for ($q = 0; $q < $qty; $q++) {
                $totalAdults   += $adults;
                $totalChildren += $children;

                if ($isNett) {
                    $nettSubtotal += $roomSub;
                } else {
                    $taxableSubtotal += $roomSub;
                }

                $preparedRooms[] = [
                    'room_id'         => ($q === 0) ? $preRoomId : null,
                    'room_type_id'    => $rtId,
                    'rate_plan_id'    => $rpId > 0 ? $rpId : null,
                    'room_rate_id'    => $rrId > 0 ? $rrId : null,
                    'adults'          => $adults,
                    'children'        => $children,
                    'price_per_night' => $avgPerNight,
                    'guest_names'     => trim((string) ($rm['guest_names'] ?? '')) ?: null,
                    'status'          => 'Reserved',
                ];
            }
        }

        if (empty($preparedRooms)) {
            return redirect()->back()->withInput()->with('error', ld('App.err_res_required'));
        }

        // Apply Tax & Service only on non-inclusive (++) portion
        $taxSim      = $taxableSubtotal > 0 ? $this->taxServiceModel->simulateAmount($taxableSubtotal, 'ROOM') : ['total_added' => 0.0, 'grand_total' => 0.0];
        $taxAmount   = (float) $taxSim['total_added'];
        $grossTotal  = $taxableSubtotal + $nettSubtotal + $taxAmount;
        $grandTotal  = max(0.0, $grossTotal - $discount);
        $effectiveTaxRate = $taxableSubtotal > 0 ? round(($taxAmount / $taxableSubtotal) * 100, 2) : 0.00;

        $prefix      = $isGroup ? 'GRP-' : 'RES-';
        $bookingCode = $prefix . date('Ymd') . '-' . strtoupper(substr(uniqid('', true), -4));

        $db = \Config\Database::connect();
        $db->transStart();

        $reservationId = (int) $this->reservationModel->insert([
            'branch_id'        => $branchId > 0 ? $branchId : null,
            'booking_code'     => $bookingCode,
            'guest_id'         => $guestId,
            'is_group'         => $isGroup,
            'group_name'       => $groupName,
            'company_name'     => $companyName,
            'source'           => $source,
            'status'           => 'Reserved',
            'check_in_date'    => $checkIn,
            'check_out_date'   => $checkOut,
            'adults'           => $totalAdults,
            'children'         => $totalChildren,
            'special_requests' => trim((string) ($post['special_requests'] ?? '')) ?: null,
            'checkin_remark'   => trim((string) ($post['checkin_remark'] ?? '')) ?: null,
            'cashier_remark'   => trim((string) ($post['cashier_remark'] ?? '')) ?: null,
            'tax_rate'         => $effectiveTaxRate,
            'tax_amount'       => $taxAmount,
            'discount_amount'  => $discount,
            'extra_beds'       => max(0, (int) ($post['extra_beds'] ?? 0)),
            'total_amount'     => $grandTotal,
            'paid_amount'      => 0.00,
            'balance_amount'   => $grandTotal,
            'created_by'       => session('pms_user_id') ? (int) session('pms_user_id') : null,
        ], true);

        foreach ($preparedRooms as $pr) {
            $pr['reservation_id'] = $reservationId;
            $this->resRoomModel->insert($pr);
        }

        $db->transComplete();

        if ($db->transStatus() === false || $reservationId <= 0) {
            return redirect()->back()->withInput()->with('error', ld('App.save_error'));
        }

        return redirect()->to('front-office/reservation/' . $reservationId)
            ->with('success', ld('App.res_created') . ' (' . $bookingCode . ')');
    }

    public function show($id)
    {
        $id          = (int) $id;
        $reservation = $this->reservationModel->find($id);
        if (! $reservation) {
            return redirect()->to('front-office/reservation')->with('error', ld('App.no_data'));
        }

        $guest = $this->guestModel->find($reservation['guest_id']);
        $rooms = $this->resRoomModel->getRoomsForReservation($id);

        // Preload available rooms per room_type_id for instant room assignment
        $availByType = [];
        $typeIds     = array_unique(array_column($rooms, 'room_type_id'));
        foreach ($typeIds as $tid) {
            $availByType[(int) $tid] = $this->queryAvailableRooms((int) $tid, $id);
        }

        $nights     = max(1, (int) round((strtotime($reservation['check_out_date']) - strtotime($reservation['check_in_date'])) / 86400));
        $roomTypes  = $this->roomTypeModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll();
        $roomRates  = array_values(array_filter($this->roomRateModel->getFilteredRates([]), static fn ($r) => ! empty($r['is_active'])));
        $availMap   = $this->computeRoomTypeAvailability($reservation['check_in_date'], $reservation['check_out_date'], $id);

        return view('front_office/reservation/show', array_merge($this->viewData, [
            'title'            => ld('App.res_detail_title') . ' — ' . $reservation['booking_code'],
            'reservation'      => $reservation,
            'guest'            => $guest,
            'rooms'            => $rooms,
            'avail_by_type'    => $availByType,
            'nights'           => $nights,
            'room_types'       => $roomTypes,
            'room_rates'       => $roomRates,
            'availability_map' => $availMap,
            'booking_sources'  => ReservationModel::BOOKING_SOURCES,
        ]));
    }

    public function getAvailableRooms($roomTypeId)
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'rooms'  => $this->queryAvailableRooms((int) $roomTypeId),
        ]);
    }

    /**
     * AJAX endpoint: returns live room availability per room_type_id for a date range.
     */
    public function availabilityCheck()
    {
        $checkIn   = trim((string) ($this->request->getGet('check_in') ?: date('Y-m-d')));
        $checkOut  = trim((string) ($this->request->getGet('check_out') ?: date('Y-m-d', strtotime('+1 day'))));
        $excludeId = (int) ($this->request->getGet('exclude_id') ?: 0);

        if (strtotime($checkOut) <= strtotime($checkIn)) {
            $checkOut = date('Y-m-d', strtotime($checkIn . ' +1 day'));
        }

        return $this->response->setJSON([
            'status'       => 'success',
            'check_in'     => $checkIn,
            'check_out'    => $checkOut,
            'is_today'     => ($checkIn <= date('Y-m-d')),
            'availability' => $this->computeRoomTypeAvailability($checkIn, $checkOut, $excludeId),
        ]);
    }

    /**
     * Compute inventory availability per active room type for [checkIn, checkOut):
     * - total_rooms: active physical rooms not OOO/OOI
     * - ooo_rooms: physical rooms currently OOO/OOI
     * - booked_rooms: overlapping active Reserved/Checked-In room lines
     * - available: max(0, total_rooms - booked_rooms)
     * - vr_ready: currently VR & unassigned physical rooms (important for same-day check-in)
     */
    private function computeRoomTypeAvailability(string $checkIn, string $checkOut, int $excludeReservationId = 0): array
    {
        $db        = \Config\Database::connect();
        $roomTypes = $this->roomTypeModel->where('is_active', 1)->findAll();

        $map = [];
        foreach ($roomTypes as $rt) {
            $tid       = (int) $rt['id'];
            $map[$tid] = [
                'room_type_id'   => $tid,
                'room_type_code' => $rt['code'],
                'room_type_name' => $rt['name'],
                'total_rooms'    => 0,
                'ooo_rooms'      => 0,
                'booked_rooms'   => 0,
                'available'      => 0,
                'vr_ready'       => 0,
                'vc_vd_rooms'    => 0,
                'physical_rooms' => [],
            ];
        }

        // 1. Physical rooms grouped by type & status
        $rooms = $db->table('pms_rooms rm')
            ->select('rm.id, rm.room_number, rm.floor, rm.view_type, rm.room_type_id, rs.code AS status_code, rs.name AS status_name, rs.color AS status_color')
            ->join('pms_room_statuses rs', 'rs.id = rm.status_id', 'left')
            ->where('rm.is_active', 1)
            ->where('rm.deleted_at', null)
            ->orderBy('rm.room_number', 'ASC')
            ->get()
            ->getResultArray();

        // Physical rooms already assigned on overlapping dates (with booking code)
        $overlapRoomQb = $db->table('pms_reservation_rooms rr')
            ->select('rr.room_id, r.booking_code, r.status AS res_status')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('rr.room_id IS NOT NULL', null, false)
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In'])
            ->where('r.check_in_date <', $checkOut)
            ->where('r.check_out_date >', $checkIn);
        if ($excludeReservationId > 0) {
            $overlapRoomQb->where('r.id !=', $excludeReservationId);
        }
        $overlapByRoomId = [];
        foreach ($overlapRoomQb->get()->getResultArray() as $ov) {
            $overlapByRoomId[(int) $ov['room_id']] = [
                'booking_code' => $ov['booking_code'],
                'res_status'   => $ov['res_status'],
            ];
        }

        // Busy physical room IDs (currently assigned to any active Reserved/Checked-In for VR-now check)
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
        $busyRoomIds = array_map('intval', array_column($busySub->get()->getResultArray(), 'room_id'));
        $isSameDay   = ($checkIn <= date('Y-m-d'));

        foreach ($rooms as $rm) {
            $tid = (int) $rm['room_type_id'];
            if (! isset($map[$tid])) {
                continue;
            }
            $rid        = (int) $rm['id'];
            $st         = (string) ($rm['status_code'] ?? '');
            $isOoo      = in_array($st, ['OOO', 'OOI'], true);
            $overlap    = $overlapByRoomId[$rid] ?? null;
            $isBooked   = ($overlap !== null);

            if ($isOoo) {
                $map[$tid]['ooo_rooms']++;
            } else {
                $map[$tid]['total_rooms']++;
                if ($st === 'VR' && ! in_array($rid, $busyRoomIds, true)) {
                    $map[$tid]['vr_ready']++;
                } elseif (in_array($st, ['VC', 'VD'], true)) {
                    $map[$tid]['vc_vd_rooms']++;
                }
            }

            // Selectable rule: not OOO/OOI, not overlapping another booking; if same-day check-in, must be VR
            $canSelect = ! $isOoo && ! $isBooked && (! $isSameDay || $st === 'VR');

            $map[$tid]['physical_rooms'][] = [
                'id'           => $rid,
                'room_number'  => (string) $rm['room_number'],
                'floor'        => (string) ($rm['floor'] ?? ''),
                'view_type'    => (string) ($rm['view_type'] ?? ''),
                'status_code'  => $st,
                'status_name'  => (string) ($rm['status_name'] ?? $st),
                'is_ooo'       => $isOoo,
                'is_booked'    => $isBooked,
                'booked_code'  => $overlap['booking_code'] ?? null,
                'can_select'   => $canSelect,
            ];
        }

        // 2. Overlapping booked room lines for [checkIn, checkOut)
        $bookedQb = $db->table('pms_reservation_rooms rr')
            ->select('rr.room_type_id, COUNT(rr.id) AS cnt')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In'])
            ->where('r.check_in_date <', $checkOut)
            ->where('r.check_out_date >', $checkIn);

        if ($excludeReservationId > 0) {
            $bookedQb->where('r.id !=', $excludeReservationId);
        }

        $bookedRows = $bookedQb->groupBy('rr.room_type_id')->get()->getResultArray();
        foreach ($bookedRows as $br) {
            $tid = (int) $br['room_type_id'];
            if (isset($map[$tid])) {
                $map[$tid]['booked_rooms'] = (int) $br['cnt'];
            }
        }

        foreach ($map as $tid => &$entry) {
            $entry['available'] = max(0, $entry['total_rooms'] - $entry['booked_rooms']);
        }
        unset($entry);

        return $map;
    }

    private function queryAvailableRooms(int $roomTypeId, int $excludeReservationId = 0): array
    {
        $db = \Config\Database::connect();

        // Find rooms currently occupied or already pre-assigned to active reservations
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
        $busyIds = array_column($busySub->get()->getResultArray(), 'room_id');

        $qb = $db->table('pms_rooms rm')
            ->select('rm.id, rm.room_number, rm.floor, rs.code AS status_code, rs.name AS status_name')
            ->join('pms_room_statuses rs', 'rs.id = rm.status_id')
            ->where('rm.room_type_id', $roomTypeId)
            ->where('rm.is_active', 1)
            ->where('rm.deleted_at', null)
            ->where('rs.code', 'VR');

        if (! empty($busyIds)) {
            $qb->whereNotIn('rm.id', $busyIds);
        }

        return $qb->orderBy('rm.room_number', 'ASC')->get()->getResultArray();
    }

    public function assignRoom()
    {
        $reservationRoomId = (int) $this->request->getPost('reservation_room_id');
        $roomId            = (int) $this->request->getPost('room_id');

        if ($reservationRoomId <= 0 || $roomId <= 0) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => ld('App.no_data')]);
            }
            return redirect()->back()->with('error', ld('App.no_data'));
        }

        $resRoom = $this->resRoomModel->find($reservationRoomId);
        if (! $resRoom) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => ld('App.no_data')]);
            }
            return redirect()->back()->with('error', ld('App.no_data'));
        }

        // Enforce VR-only (Vacant Ready) room status for room assignment
        $db       = \Config\Database::connect();
        $roomInfo = $db->table('pms_rooms rm')
            ->select('rm.id, rm.room_type_id, rs.code AS status_code')
            ->join('pms_room_statuses rs', 'rs.id = rm.status_id', 'left')
            ->where('rm.id', $roomId)
            ->where('rm.deleted_at', null)
            ->get()
            ->getRowArray();

        if (! $roomInfo || ($roomInfo['status_code'] ?? '') !== 'VR') {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => ld('App.err_room_not_vr')]);
            }
            return redirect()->back()->with('error', ld('App.err_room_not_vr'));
        }

        $this->resRoomModel->update($reservationRoomId, ['room_id' => $roomId]);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => ld('App.room_assigned_ok'),
            ]);
        }

        return redirect()->to('front-office/reservation/' . $resRoom['reservation_id'])
            ->with('success', ld('App.room_assigned_ok'));
    }

    /**
     * Update a booked room line's Room Type / Room Rate / Pax on a Reserved booking
     * and automatically recalculate the reservation's total, tax, and balance.
     */
    public function updateRoom($reservationRoomId)
    {
        $reservationRoomId = (int) $reservationRoomId;
        $resRoom           = $this->resRoomModel->find($reservationRoomId);
        if (! $resRoom) {
            return redirect()->to('front-office/reservation')->with('error', ld('App.no_data'));
        }

        $resId       = (int) $resRoom['reservation_id'];
        $reservation = $this->reservationModel->find($resId);
        if (! $reservation || $reservation['status'] !== 'Reserved') {
            return redirect()->to('front-office/reservation/' . $resId)->with('error', ld('App.err_res_cannot_edit_room'));
        }

        $newRoomTypeId = (int) $this->request->getPost('room_type_id');
        $newRoomRateId = (int) $this->request->getPost('room_rate_id') ?: null;
        $customRaw     = trim((string) $this->request->getPost('custom_price'));
        $adults        = max(1, (int) ($this->request->getPost('adults') ?: 1));
        $children      = max(0, (int) ($this->request->getPost('children') ?: 0));
        $guestNames    = trim((string) $this->request->getPost('guest_names'));

        if ($newRoomTypeId <= 0) {
            return redirect()->to('front-office/reservation/' . $resId)->with('error', ld('App.err_res_required'));
        }

        $ratePlanId    = null;
        $pricePerNight = (float) ($resRoom['price_per_night'] ?? 0);

        if ($newRoomRateId) {
            $rate = $this->roomRateModel->find($newRoomRateId);
            if ($rate && (int) $rate['room_type_id'] === $newRoomTypeId) {
                $ratePlanId = ! empty($rate['rate_plan_id']) ? (int) $rate['rate_plan_id'] : null;
                $calc       = $this->reservationModel->calculateStayPrice($rate, $reservation['check_in_date'], $reservation['check_out_date']);
                $pricePerNight = (float) $calc['avg_per_night'];
            } else {
                $newRoomRateId = null;
            }
        }

        if ($customRaw !== '' && is_numeric(str_replace(',', '', $customRaw))) {
            $pricePerNight = max(0.0, (float) str_replace(',', '', $customRaw));
        } elseif (! $newRoomRateId) {
            $rt = $this->roomTypeModel->find($newRoomTypeId);
            if ($rt) {
                $pricePerNight = (float) ($rt['base_price'] ?? 0);
            }
        }

        $updatePayload = [
            'room_type_id'    => $newRoomTypeId,
            'room_rate_id'    => $newRoomRateId,
            'rate_plan_id'    => $ratePlanId,
            'price_per_night' => round($pricePerNight, 2),
            'adults'          => $adults,
            'children'        => $children,
            'guest_names'     => $guestNames !== '' ? $guestNames : null,
        ];

        // If room type changed, clear previously assigned room number so FO assigns a VR room of the new type
        if ((int) $resRoom['room_type_id'] !== $newRoomTypeId) {
            $updatePayload['room_id'] = null;
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->resRoomModel->update($reservationRoomId, $updatePayload);

        // Recalculate entire reservation totals across all active room lines
        $allRooms      = $this->resRoomModel->where('reservation_id', $resId)->findAll();
        $nights        = max(1, (int) round((strtotime($reservation['check_out_date']) - strtotime($reservation['check_in_date'])) / 86400));
        $taxableSub    = 0.0;
        $nettSub       = 0.0;
        $totalAdults   = 0;
        $totalChildren = 0;

        foreach ($allRooms as $line) {
            $totalAdults   += (int) ($line['adults'] ?? 1);
            $totalChildren += (int) ($line['children'] ?? 0);
            $lineSub        = round((float) ($line['price_per_night'] ?? 0) * $nights, 2);
            $isNett         = false;

            if (! empty($line['room_rate_id'])) {
                $rObj = $this->roomRateModel->find((int) $line['room_rate_id']);
                if ($rObj) {
                    $isNett = (int) ($rObj['is_tax_inclusive'] ?? 0) === 1;
                }
            }

            if ($isNett) {
                $nettSub += $lineSub;
            } else {
                $taxableSub += $lineSub;
            }
        }

        $taxAmount = 0.0;
        $taxRate   = 0.0;
        if ($taxableSub > 0) {
            $sim       = $this->taxServiceModel->simulateAmount($taxableSub, 'ROOM');
            $taxAmount = (float) $sim['total_added'];
            $taxRate   = round(($taxAmount / $taxableSub) * 100, 2);
        }

        $discountPost = $this->request->getPost('discount_amount');
        $discount     = ($discountPost !== null && $discountPost !== '')
            ? max(0.0, (float) preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) $discountPost)))
            : (float) ($reservation['discount_amount'] ?? 0);

        $grandTot  = max(0.0, round($taxableSub + $nettSub + $taxAmount - $discount, 2));
        $paid      = (float) ($reservation['paid_amount'] ?? 0);
        $balance   = round($grandTot - $paid, 2);

        $this->reservationModel->update($resId, [
            'adults'          => max(1, $totalAdults),
            'children'        => max(0, $totalChildren),
            'tax_rate'        => $taxRate,
            'tax_amount'      => round($taxAmount, 2),
            'discount_amount' => round($discount, 2),
            'total_amount'    => $grandTot,
            'balance_amount'  => $balance,
        ]);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('front-office/reservation/' . $resId)->with('error', ld('App.save_error'));
        }

        return redirect()->to('front-office/reservation/' . $resId)->with('success', ld('App.res_room_updated_ok'));
    }

    public function updateRemarks($id)
    {
        $id          = (int) $id;
        $reservation = $this->reservationModel->find($id);
        if (! $reservation) {
            return redirect()->to('front-office/reservation')->with('error', ld('App.no_data'));
        }

        $specialReq = trim((string) $this->request->getPost('special_requests'));
        $checkinRem = trim((string) $this->request->getPost('checkin_remark'));
        $cashierRem = trim((string) $this->request->getPost('cashier_remark'));

        $payload = [
            'special_requests' => $specialReq !== '' ? $specialReq : null,
            'checkin_remark'   => $checkinRem !== '' ? $checkinRem : null,
            'cashier_remark'   => $cashierRem !== '' ? $cashierRem : null,
        ];

        $sourcePost = $this->request->getPost('source');
        if ($sourcePost !== null && trim((string) $sourcePost) !== '') {
            $payload['source'] = trim((string) $sourcePost);
        }

        if ($this->request->getPost('company_name') !== null) {
            $companyName             = trim((string) $this->request->getPost('company_name'));
            $payload['company_name'] = $companyName !== '' ? $companyName : null;
        }

        $isGroupPost = $this->request->getPost('is_group');
        if ($isGroupPost !== null) {
            $isGroup               = (int) $isGroupPost === 1 ? 1 : 0;
            $groupName             = trim((string) $this->request->getPost('group_name'));
            $payload['is_group']   = $isGroup;
            $payload['group_name'] = ($isGroup === 1 && $groupName !== '') ? $groupName : null;
        }

        $this->reservationModel->update($id, $payload);

        return redirect()->to('front-office/reservation/' . $id)->with('success', ld('App.res_remarks_saved_ok'));
    }

    public function checkIn($id)
    {
        $id          = (int) $id;
        $reservation = $this->reservationModel->find($id);
        if (! $reservation) {
            return $this->respondResult(false, ld('App.no_data'), 'front-office/reservation');
        }

        if ($reservation['status'] !== 'Reserved') {
            return $this->respondResult(false, ld('App.err_res_cannot_checkin'), 'front-office/reservation/' . $id);
        }

        $rooms = $this->resRoomModel->where('reservation_id', $id)->findAll();
        if (empty($rooms)) {
            return $this->respondResult(false, ld('App.err_res_assign_first'), 'front-office/reservation/' . $id);
        }

        foreach ($rooms as $room) {
            if (empty($room['room_id'])) {
                return $this->respondResult(false, ld('App.err_res_assign_first'), 'front-office/reservation/' . $id);
            }
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->reservationModel->update($id, [
            'status'          => 'Checked-In',
            'actual_check_in' => date('Y-m-d H:i:s'),
        ]);

        $roomModel       = new RoomModel();
        $roomStatusModel = new RoomStatusModel();
        $ocStatus        = $roomStatusModel->where('code', 'OC')->first();
        $ocStatusId      = $ocStatus ? (int) $ocStatus['id'] : null;

        foreach ($rooms as $room) {
            $this->resRoomModel->update($room['id'], ['status' => 'Checked-In']);
            if ($ocStatusId) {
                $roomModel->update($room['room_id'], ['status_id' => $ocStatusId]);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->respondResult(false, ld('App.save_error'), 'front-office/reservation/' . $id);
        }

        return $this->respondResult(true, ld('App.res_checked_in_ok'), 'front-office/reservation/' . $id);
    }

    public function checkOut($id)
    {
        $id          = (int) $id;
        $reservation = $this->reservationModel->find($id);
        if (! $reservation) {
            return $this->respondResult(false, ld('App.no_data'), 'front-office/reservation');
        }

        if ($reservation['status'] !== 'Checked-In') {
            return $this->respondResult(false, ld('App.err_res_cannot_checkout'), 'front-office/reservation/' . $id);
        }

        // Zero Balance Check on Folio
        $db = \Config\Database::connect();
        $transactions = $db->table('pms_folios')
            ->select('pms_transaction_types.type AS debit_credit, pms_folios.total_amount')
            ->join('pms_transaction_types', 'pms_transaction_types.id = pms_folios.transaction_type_id')
            ->where('pms_folios.reservation_id', $id)
            ->where('pms_folios.deleted_at IS NULL')
            ->get()
            ->getResultArray();

        $balance = 0.0;
        foreach ($transactions as $t) {
            if ($t['debit_credit'] === 'DEBIT') {
                $balance += (float) $t['total_amount'];
            } else {
                $balance -= (float) $t['total_amount'];
            }
        }

        if (abs($balance) > 0.01) {
            return $this->respondResult(
                false,
                ld('App.err_res_unpaid_balance') . ' Rp ' . number_format($balance, 0, ',', '.'),
                'front-office/reservation/' . $id
            );
        }

        $rooms = $this->resRoomModel->where('reservation_id', $id)->findAll();

        $db->transStart();

        $this->reservationModel->update($id, [
            'status'           => 'Checked-Out',
            'actual_check_out' => date('Y-m-d H:i:s'),
        ]);

        $roomModel       = new RoomModel();
        $roomStatusModel = new RoomStatusModel();
        $vdStatus        = $roomStatusModel->where('code', 'VD')->first();
        $vdStatusId      = $vdStatus ? (int) $vdStatus['id'] : null;

        foreach ($rooms as $room) {
            $this->resRoomModel->update($room['id'], ['status' => 'Checked-Out']);
            if ($vdStatusId && ! empty($room['room_id'])) {
                $roomModel->update($room['room_id'], ['status_id' => $vdStatusId]);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->respondResult(false, ld('App.save_error'), 'front-office/reservation/' . $id);
        }

        return $this->respondResult(true, ld('App.res_checked_out_ok'), 'front-office/reservation/' . $id);
    }

    public function cancel($id)
    {
        $id          = (int) $id;
        $reservation = $this->reservationModel->find($id);
        if (! $reservation || $reservation['status'] !== 'Reserved') {
            return redirect()->back()->with('error', ld('App.err_res_cannot_cancel'));
        }

        $reason = trim((string) ($this->request->getPost('cancel_reason') ?? ''));

        $db = \Config\Database::connect();
        $db->transStart();

        $this->reservationModel->update($id, [
            'status'        => 'Cancelled',
            'cancel_reason' => $reason ?: null,
            'cancelled_at'  => date('Y-m-d H:i:s'),
        ]);

        $db->table('pms_reservation_rooms')
            ->where('reservation_id', $id)
            ->update(['status' => 'Cancelled', 'room_id' => null]);

        $db->transComplete();

        return redirect()->to('front-office/reservation?tab=cancelled')
            ->with('success', ld('App.res_cancelled_ok'));
    }

    public function markNoShow($id)
    {
        $id          = (int) $id;
        $reservation = $this->reservationModel->find($id);
        if (! $reservation || $reservation['status'] !== 'Reserved') {
            return redirect()->back()->with('error', ld('App.err_res_cannot_cancel'));
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->reservationModel->update($id, [
            'status'        => 'No-Show',
            'cancel_reason' => 'No-Show',
            'cancelled_at'  => date('Y-m-d H:i:s'),
        ]);

        $db->table('pms_reservation_rooms')
            ->where('reservation_id', $id)
            ->update(['status' => 'Cancelled', 'room_id' => null]);

        $db->transComplete();

        return redirect()->to('front-office/reservation?tab=cancelled')
            ->with('success', ld('App.res_noshow_ok'));
    }

    public function restore($id)
    {
        $id          = (int) $id;
        $reservation = $this->reservationModel->find($id);
        if (! $reservation || ! in_array($reservation['status'], ['Cancelled', 'No-Show'], true)) {
            return redirect()->back()->with('error', ld('App.no_data'));
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->reservationModel->update($id, [
            'status'        => 'Reserved',
            'cancel_reason' => null,
            'cancelled_at'  => null,
        ]);

        $db->table('pms_reservation_rooms')
            ->where('reservation_id', $id)
            ->update(['status' => 'Reserved']);

        $db->transComplete();

        return redirect()->to('front-office/reservation/' . $id)
            ->with('success', ld('App.res_restored_ok'));
    }

    private function respondResult(bool $ok, string $message, string $redirectUrl)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status'  => $ok ? 'success' : 'error',
                'message' => $message,
            ]);
        }

        return redirect()->to($redirectUrl)->with($ok ? 'success' : 'error', $message);
    }
}
