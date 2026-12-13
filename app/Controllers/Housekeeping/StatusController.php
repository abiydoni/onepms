<?php

namespace App\Controllers\Housekeeping;

use App\Controllers\BaseController;
use App\Models\FloorWingModel;
use App\Models\RoomBlockModel;
use App\Models\RoomModel;
use App\Models\RoomStatusLogModel;
use App\Models\RoomStatusModel;
use App\Models\RoomTypeModel;

class StatusController extends BaseController
{
    protected RoomModel $roomModel;
    protected RoomStatusModel $roomStatusModel;
    protected RoomStatusLogModel $logModel;
    protected RoomBlockModel $blockModel;

    public function __construct()
    {
        $this->roomModel       = new RoomModel();
        $this->roomStatusModel = new RoomStatusModel();
        $this->logModel        = new RoomStatusLogModel();
        $this->blockModel      = new RoomBlockModel();
    }

    public function index()
    {
        $tab = (string) ($this->request->getGet('tab') ?: 'map');
        if (! in_array($tab, ['map', 'dirty', 'clean', 'log'], true)) {
            $tab = 'map';
        }

        $filters = [
            'room_type_id'  => (string) ($this->request->getGet('room_type_id') ?: ''),
            'floor_wing_id' => (string) ($this->request->getGet('floor_wing_id') ?: ''),
            'status_code'   => strtoupper(trim((string) ($this->request->getGet('status_code') ?: ''))),
            'q'             => trim((string) ($this->request->getGet('q') ?: '')),
            'date'          => trim((string) ($this->request->getGet('date') ?: '')),
        ];

        $today    = $this->getBusinessDate();
        $db       = \Config\Database::connect();
        $allRooms = $this->roomModel->getDetailedRooms([]);
        $statuses = $this->roomStatusModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();

        // Load live In-House reservations per room_id
        $inHouseRows = $db->table('pms_reservation_rooms rr')
            ->select('rr.room_id, rr.adults, rr.children, rr.guest_names, rate.code AS room_rate_code,
                r.id AS reservation_id, r.booking_code, r.check_in_date, r.check_out_date, r.is_group, r.group_name,
                r.checkin_remark, r.special_requests, r.extra_beds, r.source,
                g.title AS guest_title, g.first_name, g.last_name,
                rp.code AS rate_plan_code, rp.name AS rate_plan_name')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->join('pms_rate_plans rp', 'rp.id = rr.rate_plan_id', 'left')
            ->join('pms_room_rates rate', 'rate.id = rr.room_rate_id', 'left')
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->where('r.status', 'Checked-In')
            ->where('rr.room_id IS NOT NULL', null, false)
            ->get()
            ->getResultArray();

        $inHouseByRoom = [];
        $resCounted    = [];
        foreach ($inHouseRows as $ih) {
            $rmId = (int) $ih['room_id'];
            $inHouseByRoom[$rmId] = $ih;
        }

        // Load Today's Expected Arrivals with pre-assigned rooms
        $eaRows = $db->table('pms_reservation_rooms rr')
            ->select('rr.room_id, r.booking_code, g.title AS guest_title, g.first_name, g.last_name, r.adults, r.children')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->where('r.status', 'Reserved')
            ->where('r.check_in_date <=', $today)
            ->where('rr.room_id IS NOT NULL', null, false)
            ->get()
            ->getResultArray();

        $eaByRoom = [];
        foreach ($eaRows as $ea) {
            $eaByRoom[(int) $ea['room_id']] = $ea;
        }

        // Active OOO / OOI Blocks
        $activeBlocks = $db->table('pms_room_blocks')
            ->where('deleted_at', null)
            ->where('status', 'Active')
            ->get()
            ->getResultArray();
        $blockByRoom = [];
        foreach ($activeBlocks as $blk) {
            $blockByRoom[(int) $blk['room_id']] = $blk;
        }

        // Open HK Tasks per room
        $openTaskRows = $db->table('pms_hk_tasks')
            ->select('room_id, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->whereIn('status', ['Pending', 'In Progress'])
            ->groupBy('room_id')
            ->get()
            ->getResultArray();
        $openTaskByRoom = [];
        foreach ($openTaskRows as $ot) {
            $openTaskByRoom[(int) $ot['room_id']] = (int) $ot['cnt'];
        }

        // Property-wide FO operational counts for summary footer
        $expectedArrivalTotal = (int) $db->table('pms_reservations')
            ->where('deleted_at', null)
            ->where('status', 'Reserved')
            ->where('check_in_date', $today)
            ->countAllResults();

        $expectedDepartureTotal = (int) $db->table('pms_reservations')
            ->where('deleted_at', null)
            ->where('status', 'Checked-In')
            ->where('check_out_date <=', $today)
            ->countAllResults();

        $checkInTodayRes = $db->table('pms_reservations')
            ->select('COALESCE(SUM(adults),0) AS pax, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->where('status', 'Checked-In')
            ->where('check_in_date', $today)
            ->get()
            ->getRowArray();

        $checkOutTodayRes = $db->table('pms_reservations')
            ->select('COALESCE(SUM(adults),0) AS pax, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->where('status', 'Checked-Out')
            ->where('check_out_date', $today)
            ->get()
            ->getRowArray();

        $stats = [
            'total_rooms'        => count($allRooms),
            'total_dirty'        => 0,
            'total_clean'        => 0,
            'total_clean_ready'  => 0,
            'total_occupied'     => 0,
            'total_vacant'       => 0,
            'vd'                 => 0,
            'vc'                 => 0,
            'vr'                 => 0,
            'od'                 => 0,
            'oc'                 => 0,
            'or'                 => 0,
            'ooo'                => 0,
            'ooi'                => 0,
            'in_house_pax'       => 0,
            'in_house_child'     => 0,
            'expected_arrival'   => $expectedArrivalTotal,
            'expected_departure' => $expectedDepartureTotal,
            'extra_bed'          => 0,
            'check_in_pax'       => (int) ($checkInTodayRes['pax'] ?? 0),
            'check_out_pax'      => (int) ($checkOutTodayRes['pax'] ?? 0),
            'group_in_house'     => 0,
            'house_use'          => 0,
            'compliment'         => 0,
            'occupancy_pct'      => 0.0,
        ];

        $enrichedRooms = [];
        foreach ($allRooms as $room) {
            if (empty($room['is_active'])) {
                continue;
            }
            $rmId = (int) $room['id'];
            $code = strtolower((string) ($room['status_code'] ?? 'vd'));
            if (isset($stats[$code])) {
                $stats[$code]++;
            }

            if (in_array($code, ['vd', 'od'], true)) {
                $stats['total_dirty']++;
            }
            if (in_array($code, ['vc', 'oc'], true)) {
                $stats['total_clean']++;
            }
            if (in_array($code, ['vr', 'or'], true)) {
                $stats['total_clean_ready']++;
            }
            if (in_array($code, ['od', 'oc', 'or'], true)) {
                $stats['total_occupied']++;
            }
            if (in_array($code, ['vd', 'vc', 'vr'], true)) {
                $stats['total_vacant']++;
            }

            $ih  = $inHouseByRoom[$rmId] ?? null;
            $ea  = $eaByRoom[$rmId] ?? null;
            $blk = $blockByRoom[$rmId] ?? null;

            $guestName = '';
            $pax       = '';
            $child     = '';
            $xbed      = '';
            $nights    = '';
            $remark    = '';
            $roomInfo  = ! empty($room['notes']) ? $room['notes'] : '';
            $legend    = '';
            $edFlag    = '';
            $eaFlag    = $ea ? ('E/A ' . $ea['booking_code']) : '';

            if ($ih) {
                $gName = trim(($ih['guest_title'] ?? '') . ' ' . ($ih['first_name'] ?? '') . ' ' . ($ih['last_name'] ?? ''));
                $guestName = $ih['guest_names'] ?: $gName;
                $pax       = (int) ($ih['adults'] ?? 1);
                $child     = (int) ($ih['children'] ?? 0);
                $n         = max(1, (int) round((strtotime($ih['check_out_date']) - strtotime($ih['check_in_date'])) / 86400));
                $nights    = $n;
                $remark    = (string) ($ih['checkin_remark'] ?: ($ih['special_requests'] ?: ''));
                $edFlag    = ($ih['check_out_date'] <= $today) ? 'TODAY' : date('d/m', strtotime($ih['check_out_date']));

                $stats['in_house_pax']   += $pax;
                $stats['in_house_child'] += $child;
                $resId = (int) $ih['reservation_id'];
                if (! isset($resCounted[$resId])) {
                    $resCounted[$resId] = true;
                    $xb = (int) ($ih['extra_beds'] ?? 0);
                    $stats['extra_bed'] += $xb;
                    if ($xb > 0) {
                        $xbed = $xb;
                    }
                    if (! empty($ih['is_group'])) {
                        $stats['group_in_house']++;
                    }
                }
                if (! empty($ih['is_group'])) {
                    $legend .= ($legend ? ' · ' : '') . 'GRP';
                }
                $rpCode = strtoupper((string) ($ih['rate_plan_code'] ?? ''));
                if (str_contains($rpCode, 'COMP')) {
                    $stats['compliment']++;
                    $legend .= ($legend ? ' · ' : '') . 'COMP';
                }
                if (str_contains($rpCode, 'HU') || str_contains($rpCode, 'HOUSE')) {
                    $stats['house_use']++;
                    $legend .= ($legend ? ' · ' : '') . 'HU';
                }
            } elseif ($ea) {
                $guestName = '[Arrival] ' . trim(($ea['guest_title'] ?? '') . ' ' . ($ea['first_name'] ?? '') . ' ' . ($ea['last_name'] ?? ''));
            }

            if ($blk) {
                $roomInfo = '[' . $blk['block_type'] . '] ' . $blk['reason'] . ' (' . date('d/m', strtotime($blk['start_date'])) . ' - ' . date('d/m', strtotime($blk['end_date'])) . ')';
                $legend   = trim($legend . ' ' . $blk['block_type']);
            } elseif ($code === 'ooi') {
                $stats['house_use']++;
            }

            $room['hk']             = $ih ? 'O' : (in_array($code, ['od', 'oc', 'or'], true) ? 'O' : 'V');
            $room['is_occupied']    = (bool) $ih;
            $room['reservation_id'] = $ih ? (int) $ih['reservation_id'] : null;
            $room['booking_code']   = $ih['booking_code'] ?? ($ea['booking_code'] ?? null);
            $room['guest_name']     = $guestName;
            $room['pax']            = $pax;
            $room['child']          = $child;
            $room['remark']         = $remark;
            $room['room_info']      = $roomInfo;
            $room['ea']             = $eaFlag;
            $room['ed']             = $edFlag;
            $room['xbed']           = $xbed;
            $room['legend']         = $legend;
            $room['nights']         = $nights;
            $room['open_tasks']     = $openTaskByRoom[$rmId] ?? 0;

            $enrichedRooms[] = $room;
        }

        $stats['total_rooms'] = count($enrichedRooms);
        $sellablePool = max(1, $stats['total_rooms'] - $stats['ooo'] - $stats['ooi']);
        $stats['occupancy_pct'] = round(($stats['total_occupied'] / $sellablePool) * 100, 1);

        // Apply view filters & tab scope
        $filteredRooms = array_values(array_filter($enrichedRooms, static function ($r) use ($tab, $filters) {
            $sc = strtoupper((string) ($r['status_code'] ?? ''));
            if ($tab === 'dirty' && ! in_array($sc, ['VD', 'OD'], true)) {
                return false;
            }
            if ($tab === 'clean' && ! in_array($sc, ['VC', 'OC', 'VR', 'OR'], true)) {
                return false;
            }
            if ($filters['room_type_id'] !== '' && (int) $r['room_type_id'] !== (int) $filters['room_type_id']) {
                return false;
            }
            if ($filters['floor_wing_id'] !== '' && (int) ($r['floor_wing_id'] ?? 0) !== (int) $filters['floor_wing_id']) {
                return false;
            }
            if ($filters['status_code'] !== '' && $sc !== $filters['status_code']) {
                return false;
            }
            if ($filters['q'] !== '') {
                $needle = mb_strtolower($filters['q']);
                $hay    = mb_strtolower(
                    ($r['room_number'] ?? '') . ' ' .
                    ($r['type_name'] ?? '') . ' ' .
                    ($r['guest_name'] ?? '') . ' ' .
                    ($r['booking_code'] ?? '') . ' ' .
                    ($r['room_info'] ?? '')
                );
                if (! str_contains($hay, $needle)) {
                    return false;
                }
            }

            return true;
        }));

        $logs = ($tab === 'log') ? $this->logModel->getRecentLogs($filters, 200) : [];

        $roomTypes  = (new RoomTypeModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll();
        $floorWings = (new FloorWingModel())->where('is_active', 1)->orderBy('floor_number', 'ASC')->orderBy('name', 'ASC')->findAll();

        $tabTitles = [
            'map'   => ld('App.hk_tab_map'),
            'dirty' => ld('App.hk_tab_dirty'),
            'clean' => ld('App.hk_tab_clean'),
            'log'   => ld('App.hk_tab_log'),
        ];

        return view('housekeeping/status', array_merge($this->viewData, [
            'title'       => ld('App.hk_status_title') . ' — ' . ($tabTitles[$tab] ?? ''),
            'active_tab'  => $tab,
            'filters'     => $filters,
            'rooms'       => $filteredRooms,
            'statuses'    => $statuses,
            'stats'       => $stats,
            'logs'        => $logs,
            'room_types'  => $roomTypes,
            'floor_wings' => $floorWings,
        ]));
    }

    public function updateAjax()
    {
        $roomId   = (int) $this->request->getPost('room_id');
        $statusId = (int) $this->request->getPost('status_id');
        $notes    = trim((string) ($this->request->getPost('notes') ?? ''));

        if ($roomId <= 0 || $statusId <= 0) {
            return $this->response->setJSON(['status' => 'error', 'message' => ld('App.no_data')]);
        }

        $room      = $this->roomModel->find($roomId);
        $newStatus = $this->roomStatusModel->find($statusId);
        if (! $room || ! $newStatus) {
            return $this->response->setJSON(['status' => 'error', 'message' => ld('App.no_data')]);
        }

        $db          = \Config\Database::connect();
        $newCode     = strtoupper((string) $newStatus['code']);
        $oldStatusId = ! empty($room['status_id']) ? (int) $room['status_id'] : null;

        // Guard consistency between HK and FO active In-House stays
        $hasInHouse = $db->table('pms_reservation_rooms rr')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('rr.room_id', $roomId)
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->where('r.status', 'Checked-In')
            ->countAllResults() > 0;

        if ($hasInHouse && ! in_array($newCode, ['OD', 'OC', 'OR'], true)) {
            return $this->response->setJSON(['status' => 'error', 'message' => ld('App.err_hk_occupied_must_od_oc_or')]);
        }
        if (! $hasInHouse && in_array($newCode, ['OD', 'OC', 'OR'], true)) {
            return $this->response->setJSON(['status' => 'error', 'message' => ld('App.err_hk_vacant_cannot_occupied')]);
        }

        $userId = (int) (session('pms_user_id') ?? 0) ?: null;

        $db->transStart();
        $this->roomModel->update($roomId, [
            'status_id'  => $statusId,
            'updated_by' => $userId,
        ]);

        if ($oldStatusId !== $statusId) {
            RoomStatusLogModel::recordChange($roomId, $oldStatusId, $statusId, 'HOUSEKEEPING', $notes ?: null, $userId);
        }
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON(['status' => 'error', 'message' => ld('App.save_error')]);
        }

        return $this->response->setJSON(['status' => 'success', 'message' => ld('App.hk_status_updated')]);
    }

    public function bulkUpdate()
    {
        $roomIds    = array_values(array_filter(array_map('intval', (array) $this->request->getPost('room_ids'))));
        $targetCode = strtoupper(trim((string) $this->request->getPost('target_action')));
        $notes      = trim((string) ($this->request->getPost('notes') ?? ''));
        $returnTab  = (string) ($this->request->getPost('return_tab') ?: 'map');

        if (empty($roomIds) || $targetCode === '') {
            return redirect()->to('housekeeping/status?tab=' . $returnTab)->with('error', ld('App.err_hk_select_rooms'));
        }

        $stMap = [];
        foreach ($this->roomStatusModel->findAll() as $st) {
            $stMap[strtoupper((string) $st['code'])] = (int) $st['id'];
        }

        $db      = \Config\Database::connect();
        $userId  = (int) (session('pms_user_id') ?? 0) ?: null;
        $updated = 0;

        $db->transStart();
        foreach ($roomIds as $rid) {
            $room = $this->roomModel->find($rid);
            if (! $room) {
                continue;
            }
            $oldId     = (int) ($room['status_id'] ?? 0);
            $curSt     = $this->roomStatusModel->find($oldId);
            $curCode   = strtoupper((string) ($curSt['code'] ?? 'VD'));
            $newCode   = $targetCode;

            // Smart transition helpers: CLEAN moves VD->VC and OD->OC; INSPECT_READY moves VC->VR and OC->OR
            if ($targetCode === 'SMART_CLEAN') {
                $newCode = in_array($curCode, ['OD', 'OC', 'OR'], true) ? 'OC' : 'VC';
            } elseif ($targetCode === 'SMART_READY') {
                $newCode = in_array($curCode, ['OD', 'OC', 'OR'], true) ? 'OR' : 'VR';
            } elseif ($targetCode === 'SMART_DIRTY') {
                $newCode = in_array($curCode, ['OD', 'OC', 'OR'], true) ? 'OD' : 'VD';
            }

            if (empty($stMap[$newCode]) || $oldId === $stMap[$newCode]) {
                continue;
            }

            // Skip mismatched occupied/vacant conversions
            $isOccupied = in_array($curCode, ['OD', 'OC', 'OR'], true);
            $newOcc     = in_array($newCode, ['OD', 'OC', 'OR'], true);
            if ($isOccupied !== $newOcc && in_array($curCode, ['VD', 'VC', 'VR', 'OD', 'OC', 'OR'], true)) {
                continue;
            }

            $newId = $stMap[$newCode];
            $this->roomModel->update($rid, ['status_id' => $newId, 'updated_by' => $userId]);
            RoomStatusLogModel::recordChange($rid, $oldId ?: null, $newId, 'HOUSEKEEPING_BULK', $notes ?: null, $userId);
            $updated++;
        }
        $db->transComplete();

        return redirect()->to('housekeeping/status?tab=' . $returnTab)
            ->with('success', str_replace('{count}', (string) $updated, ld('App.hk_bulk_updated_ok')));
    }

    // =========================================================================
    // OOO / OOI BLOCKS (housekeeping/ooo-ooi)
    // =========================================================================

    public function oooOoi()
    {
        $statusFilter = (string) ($this->request->getGet('status') ?: '');
        $blocks       = $this->blockModel->getDetailedBlocks($statusFilter ?: null);

        $allRooms = $this->roomModel->getDetailedRooms([]);
        $eligibleRooms = array_values(array_filter($allRooms, static function ($r) {
            $sc = strtoupper((string) ($r['status_code'] ?? ''));
            return ! empty($r['is_active']) && in_array($sc, ['VD', 'VC', 'VR'], true);
        }));

        $restoreStatuses = $this->roomStatusModel
            ->where('is_active', 1)
            ->whereIn('code', ['VD', 'VC', 'VR'])
            ->orderBy('sort_order', 'ASC')
            ->findAll();

        return view('housekeeping/ooo_ooi', array_merge($this->viewData, [
            'title'            => ld('App.hk_ooo_ooi_title'),
            'blocks'           => $blocks,
            'active_status'    => $statusFilter,
            'eligible_rooms'   => $eligibleRooms,
            'restore_statuses' => $restoreStatuses,
        ]));
    }

    public function storeBlock()
    {
        $roomId    = (int) $this->request->getPost('room_id');
        $blockType = strtoupper(trim((string) ($this->request->getPost('block_type') ?: 'OOO')));
        $startDate = trim((string) $this->request->getPost('start_date'));
        $endDate   = trim((string) $this->request->getPost('end_date'));
        $reason    = trim((string) $this->request->getPost('reason'));
        $notes     = trim((string) ($this->request->getPost('notes') ?? ''));

        if (! in_array($blockType, ['OOO', 'OOI'], true)) {
            $blockType = 'OOO';
        }

        if ($roomId <= 0 || $startDate === '' || $endDate === '' || $reason === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_hk_block_required'));
        }
        if (strtotime($endDate) < strtotime($startDate)) {
            return redirect()->back()->withInput()->with('error', ld('App.err_res_dates'));
        }

        $room = $this->roomModel->find($roomId);
        $targetStatus = $this->roomStatusModel->where('code', $blockType)->first();
        if (! $room || ! $targetStatus) {
            return redirect()->back()->withInput()->with('error', ld('App.no_data'));
        }

        $db = \Config\Database::connect();
        $hasInHouse = $db->table('pms_reservation_rooms rr')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('rr.room_id', $roomId)
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->where('r.status', 'Checked-In')
            ->countAllResults() > 0;
        if ($hasInHouse) {
            return redirect()->back()->withInput()->with('error', ld('App.err_hk_occupied_must_od_oc_or'));
        }

        $userId      = (int) (session('pms_user_id') ?? 0) ?: null;
        $oldStatusId = ! empty($room['status_id']) ? (int) $room['status_id'] : null;
        $newStatusId = (int) $targetStatus['id'];

        $db->transStart();
        $this->blockModel->insert([
            'room_id'            => $roomId,
            'block_type'         => $blockType,
            'start_date'         => $startDate,
            'end_date'           => $endDate,
            'reason'             => $reason,
            'notes'              => $notes ?: null,
            'previous_status_id' => $oldStatusId,
            'status'             => 'Active',
            'created_by'         => $userId,
        ]);

        $this->roomModel->update($roomId, ['status_id' => $newStatusId, 'updated_by' => $userId]);
        RoomStatusLogModel::recordChange($roomId, $oldStatusId, $newStatusId, 'OOO_BLOCK', '[' . $blockType . '] ' . $reason, $userId);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', ld('App.save_error'));
        }

        return redirect()->to('housekeeping/ooo-ooi')->with('success', ld('App.hk_block_created'));
    }

    public function releaseBlock($id)
    {
        $id    = (int) $id;
        $block = $this->blockModel->find($id);
        if (! $block || ($block['status'] ?? '') !== 'Active') {
            return redirect()->to('housekeeping/ooo-ooi')->with('error', ld('App.no_data'));
        }

        $restoreCode = strtoupper(trim((string) ($this->request->getPost('restore_code') ?: 'VD')));
        if (! in_array($restoreCode, ['VD', 'VC', 'VR'], true)) {
            $restoreCode = 'VD';
        }

        $targetStatus = $this->roomStatusModel->where('code', $restoreCode)->first();
        $room         = $this->roomModel->find((int) $block['room_id']);
        if (! $room || ! $targetStatus) {
            return redirect()->to('housekeeping/ooo-ooi')->with('error', ld('App.no_data'));
        }

        $userId      = (int) (session('pms_user_id') ?? 0) ?: null;
        $oldStatusId = ! empty($room['status_id']) ? (int) $room['status_id'] : null;
        $newStatusId = (int) $targetStatus['id'];

        $db = \Config\Database::connect();
        $db->transStart();
        $this->blockModel->update($id, [
            'status'      => 'Released',
            'released_at' => date('Y-m-d H:i:s'),
            'released_by' => $userId,
            'updated_by'  => $userId,
        ]);

        $this->roomModel->update((int) $room['id'], ['status_id' => $newStatusId, 'updated_by' => $userId]);
        RoomStatusLogModel::recordChange((int) $room['id'], $oldStatusId, $newStatusId, 'OOO_RELEASE', 'Released ' . $block['block_type'] . ': ' . $block['reason'], $userId);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('housekeeping/ooo-ooi')->with('error', ld('App.save_error'));
        }

        return redirect()->to('housekeeping/ooo-ooi')->with('success', ld('App.hk_block_released'));
    }
}
