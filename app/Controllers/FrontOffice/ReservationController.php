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

        $roomTypes   = $this->roomTypeModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll();
        $ratePlans   = $this->ratePlanModel->where('is_active', 1)->orderBy('code', 'ASC')->findAll();
        $activeRates = $this->roomRateModel->getActiveRatesForBooking();

        $taxItems = $this->taxServiceModel->getActiveRulesForScope('ROOM');

        $branches    = (new BranchModel())->where('is_active', 1)->orderBy('is_main', 'DESC')->orderBy('name', 'ASC')->findAll();
        $guestTypes  = (new GuestTypeModel())->getActiveList();
        $defaultCi   = $this->getBusinessDate();
        $defaultCo   = date('Y-m-d', strtotime($defaultCi . ' +1 day'));
        $availMap    = $this->reservationModel->computeRoomTypeAvailability($defaultCi, $defaultCo);

        return view('front_office/reservation/create', array_merge($this->viewData, [
            'title'            => $isGroup ? ld('App.new_group_booking') : ld('App.new_reservation'),
            'is_group'         => $isGroup,
            'guest_types'      => $guestTypes,
            'room_types'       => $roomTypes,
            'rate_plans'       => $ratePlans,
            'room_rates'       => $activeRates,
            'tax_items'            => $taxItems,
            'global_tax_inclusive' => $this->taxServiceModel->isGlobalTaxInclusive(),
            'branches'             => $branches,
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

        $isGroup      = ! empty($post['is_group']) ? 1 : 0;
        $groupName    = $isGroup ? (trim((string) ($post['group_name'] ?? '')) ?: null) : null;
        $resolvedComp = (new \App\Models\FoCompanyModel())->resolveFromPost(
            (int) ($post['fo_company_id'] ?? 0),
            (string) ($post['company_name'] ?? '')
        );
        $foCompanyId  = $resolvedComp['fo_company_id'];
        $companyName  = $resolvedComp['company_name'];
        $branchId     = (int) ($post['branch_id'] ?? 0);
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
                $rateRow = $this->roomRateModel->findRateForRoomType($rrId, $rtId);
            }
            if (! $rateRow) {
                $rateRow = $this->roomRateModel->findDefaultRateForRoomType($rtId, $rpId > 0 ? $rpId : null);
            }

            $nights = max(1, (int) round((strtotime($checkOut) - strtotime($checkIn)) / 86400));
            $manualRate = trim((string) ($rm['custom_price'] ?? ''));

            if ($manualRate !== '' && is_numeric($manualRate) && (float) $manualRate >= 0) {
                $avgPerNight = (float) $manualRate;
                $roomSub     = $avgPerNight * $nights;
                $isTax       = $rateRow && array_key_exists('is_taxable', $rateRow) ? ((int) $rateRow['is_taxable'] === 1) : true;
                $isSvc       = $rateRow && array_key_exists('is_serviceable', $rateRow) ? ((int) $rateRow['is_serviceable'] === 1) : $isTax;
                $isNett      = $this->taxServiceModel->isEffectiveTaxInclusive(! empty($rateRow['is_tax_inclusive']));
            } elseif ($rateRow) {
                $calc        = $this->reservationModel->calculateStayPrice($rateRow, $checkIn, $checkOut);
                $avgPerNight = $calc['avg_per_night'];
                $roomSub     = $calc['subtotal'];
                $isTax       = (bool) ($calc['is_taxable'] ?? true);
                $isSvc       = (bool) ($calc['is_serviceable'] ?? $isTax);
                $isNett      = $calc['is_tax_inclusive'];
                if ($rpId <= 0 && ! empty($rateRow['rate_plan_id'])) {
                    $rpId = (int) $rateRow['rate_plan_id'];
                }
                $rrId = (int) $rateRow['id'];
            } else {
                $rtRow       = $this->roomTypeModel->find($rtId);
                $avgPerNight = (float) ($rtRow['base_price'] ?? 0);
                $roomSub     = $avgPerNight * $nights;
                $isTax       = true;
                $isSvc       = true;
                $isNett      = $this->taxServiceModel->isGlobalTaxInclusive();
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
                if ($validRoom && $checkIn <= $this->getBusinessDate() && ($rmChk['status_code'] ?? '') !== 'VR') {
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

                if ($isNett || (! $isTax && ! $isSvc)) {
                    $nettSubtotal += $roomSub;
                } else {
                    $taxableSubtotal += $roomSub;
                    $lineTaxCalc      = $this->taxServiceModel->calculateChargeTax($roomSub, 'ROOM', $isTax, false, null, $isSvc);
                    $perRoomTaxSum    = ($perRoomTaxSum ?? 0.0) + (float) ($lineTaxCalc['total_added'] ?? 0.0);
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

        // Apply Tax & Service only on non-inclusive (++) rooms using each Room Rate's exact Tax & Service flags
        $taxAmount        = round((float) ($perRoomTaxSum ?? 0.0), 2);
        $grossTotal       = $taxableSubtotal + $nettSubtotal + $taxAmount;
        $grandTotal       = max(0.0, $grossTotal - $discount);
        $effectiveTaxRate = $taxableSubtotal > 0 ? round(($taxAmount / $taxableSubtotal) * 100, 2) : 0.0;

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
            'fo_company_id'    => $foCompanyId,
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

        $nights       = max(1, (int) round((strtotime($reservation['check_out_date']) - strtotime($reservation['check_in_date'])) / 86400));
        $roomTypes    = $this->roomTypeModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll();
        $roomRates    = $this->roomRateModel->getActiveRatesForBooking();
        $masterRates  = array_values(array_filter($this->roomRateModel->getFilteredRates([]), static fn ($r) => ! empty($r['is_active'])));
        $availMap     = $this->reservationModel->computeRoomTypeAvailability($reservation['check_in_date'], $reservation['check_out_date'], $id);
        $coCheck      = (new \App\Models\FolioModel())->checkOutEligibility($id, $reservation);
        $foCompanies  = (new \App\Models\FoCompanyModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        // Build per-night Daily Rate Schedule for every booked room + Package Breakdown previews
        $dailyRateModel = new \App\Models\ReservationDailyRateModel();
        $stayDates      = \App\Models\ReservationDailyRateModel::getStayDates($reservation['check_in_date'], $reservation['check_out_date']);
        $rrIds          = array_map('intval', array_column($rooms, 'id'));
        $ovGrouped      = $dailyRateModel->getGroupedByRoomIds($rrIds);
        $dailySchedules = [];
        foreach ($rooms as $rm) {
            $rid = (int) $rm['id'];
            $dailySchedules[$rid] = $dailyRateModel->resolveNightlyScheduleForRoom(
                $rm,
                $reservation['check_in_date'],
                $reservation['check_out_date'],
                $ovGrouped[$rid] ?? []
            );
        }

        $rateIds            = array_values(array_unique(array_map('intval', array_column($masterRates, 'id'))));
        $roomRateBreakdowns = ! empty($rateIds)
            ? (new \App\Models\RoomRateBreakdownModel())->getGroupedByRoomRateIds($rateIds)
            : [];

        return view('front_office/reservation/show', array_merge($this->viewData, [
            'title'                => ld('App.res_detail_title') . ' — ' . $reservation['booking_code'],
            'global_tax_inclusive' => $this->taxServiceModel->isGlobalTaxInclusive(),
            'reservation'          => $reservation,
            'guest'                => $guest,
            'rooms'                => $rooms,
            'avail_by_type'        => $availByType,
            'nights'               => $nights,
            'stay_dates'           => $stayDates,
            'daily_schedules'      => $dailySchedules,
            'room_types'           => $roomTypes,
            'room_rates'           => $roomRates,
            'master_rates'         => $masterRates,
            'room_rate_breakdowns' => $roomRateBreakdowns,
            'availability_map'     => $availMap,
            'booking_sources'      => ReservationModel::BOOKING_SOURCES,
            'fo_companies'         => $foCompanies,
            'can_checkout'         => $coCheck['allowed'],
            'co_block_reason'      => $coCheck['reason'],
        ]));
    }

    /**
     * Save per-night Daily Rate Schedule (different Room Rate / Price / Package Breakdown per night)
     * for either a single room or all rooms of a reservation/group.
     */
    public function saveDailyRates($reservationId)
    {
        $isId          = service('request')->getLocale() === 'id';
        $reservationId = (int) $reservationId;
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation) {
            return redirect()->to('front-office/reservation')->with('error', ld('App.no_data'));
        }

        if (! in_array($reservation['status'], ['Reserved', 'Checked-In'], true)) {
            return redirect()->to('front-office/reservation/' . $reservationId)->with('error', $isId
                ? 'Jadwal tarif harian hanya dapat diubah saat status Reserved atau Checked-In.'
                : 'Daily rate schedule can only be edited while Reserved or Checked-In.');
        }

        $mode        = (string) ($this->request->getPost('apply_mode') ?: 'single');
        $targetRrId  = (int) ($this->request->getPost('reservation_room_id') ?: 0);
        $dailyInputs = (array) ($this->request->getPost('daily') ?? []);

        if ($mode === 'all_rooms') {
            $allRooms  = $this->resRoomModel->where('reservation_id', $reservationId)->findAll();
            $targetIds = array_map('intval', array_column($allRooms, 'id'));
            $autoPrice = true;
        } else {
            $targetIds = $targetRrId > 0 ? [$targetRrId] : [];
            $autoPrice = false;
        }

        if (empty($targetIds) || empty($dailyInputs)) {
            return redirect()->to('front-office/reservation/' . $reservationId)->with('error', ld('App.no_data'));
        }

        $dailyModel = new \App\Models\ReservationDailyRateModel();
        $ok         = $dailyModel->saveScheduleForRooms(
            $reservationId,
            $targetIds,
            $dailyInputs,
            (string) $reservation['check_in_date'],
            (string) $reservation['check_out_date'],
            $autoPrice
        );

        if (! $ok) {
            return redirect()->to('front-office/reservation/' . $reservationId)->with('error', ld('App.save_error'));
        }

        return redirect()->to('front-office/reservation/' . $reservationId)->with('success', $isId
            ? 'Jadwal tarif & breakdown per malam berhasil disimpan. Total reservasi otomatis diperbarui.'
            : 'Daily rate & breakdown schedule saved. Reservation totals updated automatically.');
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
        $bizToday  = $this->getBusinessDate();
        $checkIn   = trim((string) ($this->request->getGet('check_in') ?: $bizToday));
        $checkOut  = trim((string) ($this->request->getGet('check_out') ?: date('Y-m-d', strtotime($bizToday . ' +1 day'))));
        $excludeId = (int) ($this->request->getGet('exclude_id') ?: 0);

        if (strtotime($checkOut) <= strtotime($checkIn)) {
            $checkOut = date('Y-m-d', strtotime($checkIn . ' +1 day'));
        }

        return $this->response->setJSON([
            'status'       => 'success',
            'check_in'     => $checkIn,
            'check_out'    => $checkOut,
            'is_today'     => ($checkIn <= $this->getBusinessDate()),
            'availability' => $this->reservationModel->computeRoomTypeAvailability($checkIn, $checkOut, $excludeId),
        ]);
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

        $oldRoomId   = ! empty($resRoom['room_id']) ? (int) $resRoom['room_id'] : 0;
        $reservation = $this->reservationModel->find((int) $resRoom['reservation_id']);

        $db->transStart();
        $this->resRoomModel->update($reservationRoomId, ['room_id' => $roomId]);

        // Jika reservasi sudah In-House (Room Move), sinkronkan status kamar lama & kamar baru
        if ($reservation && ($reservation['status'] ?? '') === 'Checked-In' && $oldRoomId !== $roomId) {
            $bookingCode = $reservation['booking_code'] ?? ('#' . $reservation['id']);
            $branchId    = ! empty($reservation['branch_id']) ? (int) $reservation['branch_id'] : null;
            if ($oldRoomId > 0) {
                \App\Models\RoomStatusLogModel::transitionRoomOnCheckOut(
                    $oldRoomId,
                    $branchId,
                    'FO_ROOM_MOVE',
                    'Room Move (release) ' . $bookingCode
                );
            }
            \App\Models\RoomStatusLogModel::transitionRoomOnCheckIn(
                $roomId,
                'FO_ROOM_MOVE',
                'Room Move (assign) ' . $bookingCode
            );
        }

        $db->transComplete();

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => ld('App.room_assigned_ok'),
            ]);
        }

        return redirect()->to($this->resolveReturnUrl('front-office/reservation/' . $resRoom['reservation_id']))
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
            $rate = $this->roomRateModel->findRateForRoomType($newRoomRateId, $newRoomTypeId);
            if ($rate) {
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

        $taxAmount = 0.0;
        foreach ($allRooms as $line) {
            $totalAdults   += (int) ($line['adults'] ?? 1);
            $totalChildren += (int) ($line['children'] ?? 0);
            $lineSub        = round((float) ($line['price_per_night'] ?? 0) * $nights, 2);
            $isTax          = true;
            $isSvc          = true;
            $isNett         = false;

            if (! empty($line['room_rate_id'])) {
                $rObj = $this->roomRateModel->find((int) $line['room_rate_id']);
                if ($rObj) {
                    $isTax  = array_key_exists('is_taxable', $rObj) ? ((int) $rObj['is_taxable'] === 1) : true;
                    $isSvc  = array_key_exists('is_serviceable', $rObj) ? ((int) $rObj['is_serviceable'] === 1) : $isTax;
                    $isNett = $this->taxServiceModel->isEffectiveTaxInclusive((int) ($rObj['is_tax_inclusive'] ?? 0) === 1);
                } else {
                    $isNett = $this->taxServiceModel->isGlobalTaxInclusive();
                }
            } else {
                $isNett = $this->taxServiceModel->isGlobalTaxInclusive();
            }

            if ($isNett || (! $isTax && ! $isSvc)) {
                $nettSub += $lineSub;
            } else {
                $taxableSub += $lineSub;
                $sim         = $this->taxServiceModel->calculateChargeTax($lineSub, 'ROOM', $isTax, false, null, $isSvc);
                $taxAmount  += (float) ($sim['total_added'] ?? 0.0);
            }
        }

        $taxAmount = round($taxAmount, 2);
        $taxRate   = $taxableSub > 0 ? round(($taxAmount / $taxableSub) * 100, 2) : 0.0;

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

        if ($this->request->getPost('fo_company_id') !== null || $this->request->getPost('company_name') !== null) {
            $resolvedComp             = (new \App\Models\FoCompanyModel())->resolveFromPost(
                (int) $this->request->getPost('fo_company_id'),
                (string) ($this->request->getPost('company_name') ?? '')
            );
            $payload['fo_company_id'] = $resolvedComp['fo_company_id'];
            $payload['company_name']  = $resolvedComp['company_name'];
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
        $returnUrl   = $this->resolveReturnUrl('front-office/reservation/' . $id);
        $reservation = $this->reservationModel->find($id);
        if (! $reservation) {
            return $this->respondResult(false, ld('App.no_data'), $this->resolveReturnUrl('front-office/reservation'));
        }

        if ($reservation['status'] !== 'Reserved') {
            return $this->respondResult(false, ld('App.err_res_cannot_checkin'), $returnUrl);
        }

        $rooms = $this->resRoomModel->where('reservation_id', $id)->findAll();
        if (empty($rooms)) {
            return $this->respondResult(false, ld('App.err_res_assign_first'), $returnUrl);
        }

        foreach ($rooms as $room) {
            if (empty($room['room_id'])) {
                return $this->respondResult(false, ld('App.err_res_assign_first'), $returnUrl);
            }
        }

        // Blokir Check-In jika ada kamar berstatus OOO / OOI
        $blocked = \App\Models\RoomStatusLogModel::findBlockedRooms(array_column($rooms, 'room_id'));
        if (! empty($blocked)) {
            $list = implode(', ', array_map(static fn ($b) => $b['room_number'] . ' (' . $b['status_code'] . ')', $blocked));
            $errMsg = service('request')->getLocale() === 'id'
                ? 'Check-In ditolak: kamar sedang diblokir — ' . $list
                : 'Check-In blocked: room is currently out of service — ' . $list;
            return $this->respondResult(false, $errMsg, $returnUrl);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->reservationModel->update($id, [
            'status'          => 'Checked-In',
            'actual_check_in' => $this->getBusinessTimestamp(),
        ]);

        $transitions = [];
        foreach ($rooms as $room) {
            $this->resRoomModel->update($room['id'], ['status' => 'Checked-In']);
            if (! empty($room['room_id'])) {
                $tr = \App\Models\RoomStatusLogModel::transitionRoomOnCheckIn(
                    (int) $room['room_id'],
                    'FO_CHECKIN',
                    'Check-In ' . ($reservation['booking_code'] ?? '')
                );
                if ($tr) {
                    $transitions[] = $tr['room_number'] . ' (' . $tr['old_code'] . ' → ' . $tr['new_code'] . ')';
                }
            }
        }

        // Reclassify any pre-Check-In Advance Deposits (21040) -> AR Guest Ledger (11020)
        \App\Models\JournalEntryModel::reclassAdvanceDepositsOnCheckIn($id);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->respondResult(false, ld('App.save_error'), $returnUrl);
        }

        $msg = ld('App.res_checked_in_ok');
        if (! empty($transitions)) {
            $msg = (service('request')->getLocale() === 'id'
                ? 'Tamu berhasil Check-In. Status kamar diperbarui: '
                : 'Guest checked in successfully. Room status updated: ') . implode(', ', $transitions) . '.';
        }

        return $this->respondResult(true, $msg, $returnUrl);
    }

    public function checkOut($id)
    {
        $id          = (int) $id;
        $returnUrl   = $this->resolveReturnUrl('front-office/reservation/' . $id);
        $reservation = $this->reservationModel->find($id);
        if (! $reservation) {
            return $this->respondResult(false, ld('App.no_data'), $this->resolveReturnUrl('front-office/reservation'));
        }

        if ($reservation['status'] !== 'Checked-In') {
            return $this->respondResult(false, ld('App.err_res_cannot_checkout'), $returnUrl);
        }

        // Zero & Settled Balance Check on Folio (0 balance required, and charges posted if non-complimentary)
        $coCheck = (new \App\Models\FolioModel())->checkOutEligibility($id, $reservation);
        if (! $coCheck['allowed']) {
            return $this->respondResult(
                false,
                $coCheck['reason'],
                $returnUrl
            );
        }

        $db    = \Config\Database::connect();
        $rooms = $this->resRoomModel->where('reservation_id', $id)->findAll();

        $db->transStart();

        $this->reservationModel->update($id, [
            'status'           => 'Checked-Out',
            'actual_check_out' => $this->getBusinessTimestamp(),
        ]);

        $branchId    = ! empty($reservation['branch_id']) ? (int) $reservation['branch_id'] : null;
        $transitions = [];

        foreach ($rooms as $room) {
            $this->resRoomModel->update($room['id'], ['status' => 'Checked-Out']);
            if (! empty($room['room_id'])) {
                $tr = \App\Models\RoomStatusLogModel::transitionRoomOnCheckOut(
                    (int) $room['room_id'],
                    $branchId,
                    'FO_CHECKOUT',
                    'Check-Out ' . ($reservation['booking_code'] ?? '')
                );
                if ($tr) {
                    $transitions[] = $tr['room_number'] . ' (' . $tr['old_code'] . ' → ' . $tr['new_code'] . ')';
                }
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->respondResult(false, ld('App.save_error'), $returnUrl);
        }

        $msg = ld('App.res_checked_out_ok');
        if (! empty($transitions)) {
            $msg = (service('request')->getLocale() === 'id'
                ? 'Tamu berhasil Check-Out. Status kamar diperbarui: '
                : 'Guest checked out successfully. Room status updated: ') . implode(', ', $transitions) . '.';
        }

        return $this->respondResult(true, $msg, $returnUrl);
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

    private function resolveReturnUrl(string $fallback): string
    {
        $baseHost  = parse_url(base_url(), PHP_URL_HOST);
        $candidate = trim((string) ($this->request->getPost('return_url') ?? ''));
        if ($candidate === '') {
            $candidate = trim($this->request->getHeaderLine('Referer'));
        }

        if ($candidate !== '') {
            if (str_starts_with($candidate, '/') && ! str_starts_with($candidate, '//')) {
                return $candidate;
            }
            $candHost = parse_url($candidate, PHP_URL_HOST);
            if ($candHost !== null && $baseHost !== null && strcasecmp($candHost, $baseHost) === 0) {
                return $candidate;
            }
        }

        return $fallback;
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

    /**
     * GET /front-office/room-inventory
     * Matriks ketersediaan kamar per tipe kamar & tape chart kamar per tanggal.
     */
    public function roomInventory()
    {
        $todayDate = $this->getBusinessDate();
        $rawStart  = trim((string) ($this->request->getGet('start_date') ?? ''));
        $startDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawStart) ? $rawStart : $todayDate;

        $days = (int) ($this->request->getGet('days') ?? 14);
        if (! in_array($days, [7, 14, 30], true)) {
            $days = 14;
        }
        $endDate      = date('Y-m-d', strtotime($startDate . ' +' . ($days - 1) . ' days'));
        $filterTypeId = (int) ($this->request->getGet('room_type_id') ?? 0);

        $dates = [];
        for ($i = 0; $i < $days; $i++) {
            $dates[] = date('Y-m-d', strtotime($startDate . ' +' . $i . ' days'));
        }

        $db = \Config\Database::connect();

        $allRoomTypes = $db->table('pms_room_types')
            ->select('id, code, name, base_price')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $roomTypes = $filterTypeId > 0
            ? array_values(array_filter($allRoomTypes, static fn($rt) => (int) $rt['id'] === $filterTypeId))
            : $allRoomTypes;

        $rooms = $db->table('pms_rooms r')
            ->select('r.id, r.room_number, r.room_type_id, r.floor, rs.code AS hk_code, rs.name AS hk_name, rs.color AS hk_color')
            ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
            ->where('r.deleted_at', null)
            ->where('r.is_active', 1)
            ->orderBy('r.room_number', 'ASC')
            ->get()
            ->getResultArray();

        $roomTypeMap = [];
        $roomsByType = [];
        foreach ($allRoomTypes as $rt) {
            $roomsByType[(int) $rt['id']] = [];
        }
        foreach ($rooms as $rm) {
            $rmId = (int) $rm['id'];
            $rtId = (int) $rm['room_type_id'];
            $roomTypeMap[$rmId] = $rtId;
            $roomsByType[$rtId][] = $rm;
        }

        $blocks = $db->table('pms_room_blocks b')
            ->select('b.room_id, b.block_type, b.start_date, b.end_date, b.reason, rm.room_number, rm.room_type_id')
            ->join('pms_rooms rm', 'rm.id = b.room_id', 'left')
            ->where('b.deleted_at', null)
            ->where('b.status !=', 'Cancelled')
            ->where('b.start_date <=', $endDate)
            ->where('b.end_date >=', $startDate)
            ->get()
            ->getResultArray();

        $resRooms = $db->table('pms_reservation_rooms rr')
            ->select('rr.id AS rr_id, rr.reservation_id, rr.room_id, rr.room_type_id, rr.guest_names, rr.status AS rr_status, r.booking_code, r.check_in_date, r.check_out_date, r.status AS res_status, r.is_group, r.group_name, g.first_name, g.last_name, rm.room_number')
            ->join('pms_reservations r', 'r.id = rr.reservation_id', 'inner')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
            ->where('r.deleted_at', null)
            ->where('rr.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In'])
            ->whereIn('rr.status', ['Reserved', 'Checked-In', 'Occupied'])
            ->where('r.check_in_date <=', $endDate)
            ->where('r.check_out_date >', $startDate)
            ->get()
            ->getResultArray();

        $matrix      = [];
        $dailyTotals = [];
        $cellDetails = [];

        foreach ($dates as $d) {
            $dailyTotals[$d] = [
                'total'     => 0,
                'ooo'       => 0,
                'ooi'       => 0,
                'salable'   => 0,
                'sold'      => 0,
                'available' => 0,
                'occ_pct'   => 0.0,
            ];
        }

        foreach ($roomTypes as $rt) {
            $rtId     = (int) $rt['id'];
            $rtRooms  = $roomsByType[$rtId] ?? [];
            $totCount = count($rtRooms);
            $matrix[$rtId] = [];

            foreach ($dates as $d) {
                $oooCount = 0;
                $ooiCount = 0;
                $blockedList = [];

                foreach ($blocks as $b) {
                    $bRtId = (int) ($b['room_type_id'] ?: ($roomTypeMap[(int) $b['room_id']] ?? 0));
                    if ($bRtId === $rtId && (string) $b['start_date'] <= $d && (string) $b['end_date'] >= $d) {
                        if ($b['block_type'] === 'OOO') {
                            $oooCount++;
                        } else {
                            $ooiCount++;
                        }
                        $blockedList[] = [
                            'room_number' => (string) ($b['room_number'] ?? '-'),
                            'block_type'  => (string) $b['block_type'],
                            'reason'      => (string) ($b['reason'] ?? ''),
                        ];
                    }
                }

                $soldCount = 0;
                $occupiedList = [];
                $assignedRoomIds = [];

                foreach ($resRooms as $rr) {
                    $rrRtId = (int) ($rr['room_type_id'] ?: ($roomTypeMap[(int) ($rr['room_id'] ?? 0)] ?? 0));
                    if ($rrRtId === $rtId && (string) $rr['check_in_date'] <= $d && (string) $rr['check_out_date'] > $d) {
                        $soldCount++;
                        $guestLabel = trim((string) ($rr['guest_names'] ?: trim(($rr['first_name'] ?? '') . ' ' . ($rr['last_name'] ?? ''))));
                        if (! empty($rr['room_id'])) {
                            $assignedRoomIds[(int) $rr['room_id']] = true;
                        }
                        $occupiedList[] = [
                            'booking_code' => (string) $rr['booking_code'],
                            'room_number'  => (string) ($rr['room_number'] ?: 'Unassigned'),
                            'guest_name'   => $guestLabel !== '' ? $guestLabel : '-',
                            'status'       => (string) $rr['res_status'],
                            'check_in'     => (string) $rr['check_in_date'],
                            'check_out'    => (string) $rr['check_out_date'],
                            'is_group'     => ! empty($rr['is_group']),
                        ];
                    }
                }

                $salable   = max(0, $totCount - $oooCount - $ooiCount);
                $available = $salable - $soldCount;
                $occPct    = $salable > 0 ? round(($soldCount / $salable) * 100, 1) : 0.0;

                $matrix[$rtId][$d] = [
                    'total'     => $totCount,
                    'ooo'       => $oooCount,
                    'ooi'       => $ooiCount,
                    'salable'   => $salable,
                    'sold'      => $soldCount,
                    'available' => $available,
                    'occ_pct'   => $occPct,
                ];

                $cellDetails[$rtId . '|' . $d] = [
                    'room_type' => (string) $rt['name'],
                    'date'      => $d,
                    'total'     => $totCount,
                    'salable'   => $salable,
                    'sold'      => $soldCount,
                    'available' => $available,
                    'occupied'  => $occupiedList,
                    'blocked'   => $blockedList,
                ];

                $dailyTotals[$d]['total']     += $totCount;
                $dailyTotals[$d]['ooo']       += $oooCount;
                $dailyTotals[$d]['ooi']       += $ooiCount;
                $dailyTotals[$d]['salable']   += $salable;
                $dailyTotals[$d]['sold']      += $soldCount;
                $dailyTotals[$d]['available'] += $available;
            }
        }

        foreach ($dates as $d) {
            $sal = $dailyTotals[$d]['salable'];
            $dailyTotals[$d]['occ_pct'] = $sal > 0 ? round(($dailyTotals[$d]['sold'] / $sal) * 100, 1) : 0.0;
        }

        // Room-by-Room Tape Chart data
        $roomOccupancyMap = [];
        foreach ($resRooms as $rr) {
            $rmId = (int) ($rr['room_id'] ?? 0);
            if ($rmId <= 0) {
                continue;
            }
            $guestLabel = trim((string) ($rr['guest_names'] ?: trim(($rr['first_name'] ?? '') . ' ' . ($rr['last_name'] ?? ''))));
            foreach ($dates as $d) {
                if ((string) $rr['check_in_date'] <= $d && (string) $rr['check_out_date'] > $d) {
                    $roomOccupancyMap[$rmId][$d] = [
                        'type'         => ($rr['res_status'] === 'Checked-In' || in_array($rr['rr_status'], ['Checked-In', 'Occupied'], true)) ? 'INHOUSE' : 'RESERVED',
                        'booking_code' => (string) $rr['booking_code'],
                        'guest_name'   => $guestLabel !== '' ? $guestLabel : '-',
                        'check_in'     => (string) $rr['check_in_date'],
                        'check_out'    => (string) $rr['check_out_date'],
                    ];
                }
            }
        }

        foreach ($blocks as $b) {
            $rmId = (int) ($b['room_id'] ?? 0);
            if ($rmId <= 0) {
                continue;
            }
            foreach ($dates as $d) {
                if ((string) $b['start_date'] <= $d && (string) $b['end_date'] >= $d && ! isset($roomOccupancyMap[$rmId][$d])) {
                    $roomOccupancyMap[$rmId][$d] = [
                        'type'   => (string) $b['block_type'],
                        'reason' => (string) ($b['reason'] ?? ''),
                    ];
                }
            }
        }

        return view('front_office/room_inventory', array_merge($this->viewData, [
            'title'            => 'Room Inventory',
            'today_date'       => $todayDate,
            'start_date'       => $startDate,
            'end_date'         => $endDate,
            'days'             => $days,
            'prev_start'       => date('Y-m-d', strtotime($startDate . ' -' . $days . ' days')),
            'next_start'       => date('Y-m-d', strtotime($startDate . ' +' . $days . ' days')),
            'dates'            => $dates,
            'all_room_types'   => $allRoomTypes,
            'room_types'       => $roomTypes,
            'rooms_by_type'    => $roomsByType,
            'filter_type_id'   => $filterTypeId,
            'matrix'           => $matrix,
            'daily_totals'     => $dailyTotals,
            'cell_details'     => $cellDetails,
            'room_occ_map'     => $roomOccupancyMap,
            'today_summary'    => $dailyTotals[$startDate] ?? ['total' => 0, 'ooo' => 0, 'ooi' => 0, 'salable' => 0, 'sold' => 0, 'available' => 0, 'occ_pct' => 0],
        ]));
    }
}
