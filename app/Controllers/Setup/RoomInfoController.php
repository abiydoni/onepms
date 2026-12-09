<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\BranchModel;
use App\Models\FloorWingModel;
use App\Models\RoomModel;
use App\Models\RoomStatusModel;
use App\Models\RoomTypeModel;

class RoomInfoController extends BaseController
{
    protected RoomModel $roomModel;
    protected FloorWingModel $floorWingModel;
    protected RoomStatusModel $statusModel;
    protected RoomTypeModel $roomTypeModel;
    protected BranchModel $branchModel;

    public function __construct()
    {
        $this->roomModel      = new RoomModel();
        $this->floorWingModel = new FloorWingModel();
        $this->statusModel    = new RoomStatusModel();
        $this->roomTypeModel  = new RoomTypeModel();
        $this->branchModel    = new BranchModel();
    }

    // =========================================================================
    // 1. ROOM MASTER LIST (setup/room-master)
    // =========================================================================

    public function rooms()
    {
        $filters = [
            'q'             => $this->request->getGet('q'),
            'room_type_id'  => $this->request->getGet('room_type_id'),
            'floor_wing_id' => $this->request->getGet('floor_wing_id'),
            'status_id'     => $this->request->getGet('status_id'),
            'branch_id'     => $this->request->getGet('branch_id'),
        ];

        return view('setup/room_info/rooms', array_merge($this->viewData, [
            'title'       => ld('App.room_master_list'),
            'rooms'       => $this->roomModel->getDetailedRooms($filters),
            'filters'     => $filters,
            'room_types'  => $this->roomTypeModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll(),
            'floors'      => $this->floorWingModel->getActiveList(),
            'statuses'    => $this->statusModel->getActiveList(),
            'branches'    => $this->branchModel->where('is_active', 1)->orderBy('is_main', 'DESC')->orderBy('name', 'ASC')->findAll(),
        ]));
    }

    public function storeRoom()
    {
        $roomNumber = strtoupper(trim((string) $this->request->getPost('room_number')));
        $roomTypeId = (int) $this->request->getPost('room_type_id');
        $statusId   = (int) $this->request->getPost('status_id');

        if ($roomNumber === '' || $roomTypeId <= 0 || $statusId <= 0) {
            return redirect()->back()->withInput()->with('error', ld('App.err_room_required_fields'));
        }

        $exists = $this->roomModel->withDeleted()->where('room_number', $roomNumber)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_room_number_exists'));
        }

        $payload = $this->buildRoomPayload($roomNumber, $roomTypeId, $statusId);

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->roomModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->roomModel->insert($payload);
        }

        return redirect()->to('setup/room-master')->with('success', ld('App.room_created'));
    }

    public function bulkGenerateRooms()
    {
        $prefix     = strtoupper(trim((string) ($this->request->getPost('prefix') ?? '')));
        $startNum   = (int) $this->request->getPost('start_num');
        $endNum     = (int) $this->request->getPost('end_num');
        $padLen     = max(0, min(4, (int) ($this->request->getPost('pad_length') ?? 2)));
        $roomTypeId = (int) $this->request->getPost('room_type_id');
        $statusId   = (int) $this->request->getPost('status_id');

        if ($roomTypeId <= 0 || $statusId <= 0 || $endNum < $startNum || ($endNum - $startNum) > 100) {
            return redirect()->to('setup/room-master')->with('error', ld('App.err_bulk_room_range'));
        }

        $created = 0;
        $skipped = 0;
        for ($i = $startNum; $i <= $endNum; $i++) {
            $numStr     = $padLen > 0 ? str_pad((string) $i, $padLen, '0', STR_PAD_LEFT) : (string) $i;
            $roomNumber = $prefix . $numStr;

            $exists = $this->roomModel->withDeleted()->where('room_number', $roomNumber)->first();
            if ($exists && empty($exists['deleted_at'])) {
                $skipped++;
                continue;
            }

            $payload = $this->buildRoomPayload($roomNumber, $roomTypeId, $statusId);
            if ($exists && ! empty($exists['deleted_at'])) {
                $payload['deleted_at'] = null;
                $this->roomModel->withDeleted()->update((int) $exists['id'], $payload);
            } else {
                $this->roomModel->insert($payload);
            }
            $created++;
        }

        return redirect()->to('setup/room-master')->with(
            'success',
            sprintf(ld('App.bulk_rooms_result'), $created, $skipped)
        );
    }

    public function updateRoom($id)
    {
        $id       = (int) $id;
        $existing = $this->roomModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/room-master')->with('error', ld('App.no_data'));
        }

        $roomNumber = strtoupper(trim((string) $this->request->getPost('room_number')));
        $roomTypeId = (int) $this->request->getPost('room_type_id');
        $statusId   = (int) $this->request->getPost('status_id');

        if ($roomNumber === '' || $roomTypeId <= 0 || $statusId <= 0) {
            return redirect()->back()->withInput()->with('error', ld('App.err_room_required_fields'));
        }

        $dup = $this->roomModel->where('room_number', $roomNumber)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_room_number_exists'));
        }

        $payload = $this->buildRoomPayload($roomNumber, $roomTypeId, $statusId, $existing);
        $this->roomModel->update($id, $payload);

        return redirect()->to('setup/room-master')->with('success', ld('App.room_updated'));
    }

    public function toggleRoom($id)
    {
        $id   = (int) $id;
        $item = $this->roomModel->find($id);
        if (! $item) {
            return redirect()->to('setup/room-master')->with('error', ld('App.no_data'));
        }

        $this->roomModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/room-master')->with('success', ld('App.status_updated'));
    }

    public function deleteRoom($id)
    {
        $id   = (int) $id;
        $item = $this->roomModel->find($id);
        if (! $item) {
            return redirect()->to('setup/room-master')->with('error', ld('App.no_data'));
        }

        $used = \Config\Database::connect()->table('pms_reservation_rooms')
            ->where('room_id', $id)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($used > 0) {
            return redirect()->to('setup/room-master')->with('error', ld('App.err_room_in_use'));
        }

        $this->roomModel->delete($id);

        return redirect()->to('setup/room-master')->with('success', ld('App.room_deleted'));
    }

    private function buildRoomPayload(string $roomNumber, int $roomTypeId, int $statusId, ?array $existing = null): array
    {
        $floorWingId = (int) ($this->request->getPost('floor_wing_id') ?: 0);
        $floorText   = trim((string) ($this->request->getPost('floor') ?? ''));

        if ($floorWingId > 0) {
            $fw = $this->floorWingModel->find($floorWingId);
            if ($fw) {
                $floorText = $fw['floor_number'];
            } else {
                $floorWingId = 0;
            }
        }

        $branchId = (int) ($this->request->getPost('branch_id') ?: 0);

        return [
            'branch_id'       => $branchId > 0 ? $branchId : null,
            'room_number'     => $roomNumber,
            'room_type_id'    => $roomTypeId,
            'floor_wing_id'   => $floorWingId > 0 ? $floorWingId : null,
            'floor'           => $floorText !== '' ? $floorText : null,
            'status_id'       => $statusId,
            'connecting_room' => trim((string) ($this->request->getPost('connecting_room') ?? '')) ?: null,
            'view_type'       => trim((string) ($this->request->getPost('view_type') ?? '')) ?: null,
            'notes'           => trim((string) ($this->request->getPost('notes') ?? '')) ?: null,
            'is_smoking'      => $this->request->getPost('is_smoking') ? 1 : 0,
            'is_active'       => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) ($existing['is_active'] ?? 1),
        ];
    }

    // =========================================================================
    // 2. FLOORS & WINGS (setup/floors-wings)
    // =========================================================================

    public function floorsWings()
    {
        return view('setup/room_info/floors_wings', array_merge($this->viewData, [
            'title'    => ld('App.floor_wing_setup'),
            'floors'   => $this->floorWingModel->getAllWithUsage(),
            'branches' => $this->branchModel->where('is_active', 1)->orderBy('is_main', 'DESC')->orderBy('name', 'ASC')->findAll(),
        ]));
    }

    public function storeFloorWing()
    {
        $code        = strtoupper(trim((string) $this->request->getPost('code')));
        $floorNumber = trim((string) $this->request->getPost('floor_number'));
        $name        = trim((string) $this->request->getPost('name'));

        if ($code === '' || $floorNumber === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->floorWingModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $branchId = (int) ($this->request->getPost('branch_id') ?: 0);
        $payload  = [
            'branch_id'    => $branchId > 0 ? $branchId : null,
            'code'         => $code,
            'floor_number' => $floorNumber,
            'wing_name'    => trim((string) ($this->request->getPost('wing_name') ?? '')) ?: null,
            'name'         => $name,
            'description'  => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'   => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'    => $this->request->getPost('is_active') !== null ? (int) ((bool) $this->request->getPost('is_active')) : 1,
        ];

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->floorWingModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->floorWingModel->insert($payload);
        }

        return redirect()->to('setup/floors-wings')->with('success', ld('App.floor_wing_created'));
    }

    public function updateFloorWing($id)
    {
        $id       = (int) $id;
        $existing = $this->floorWingModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/floors-wings')->with('error', ld('App.no_data'));
        }

        $code        = strtoupper(trim((string) $this->request->getPost('code')));
        $floorNumber = trim((string) $this->request->getPost('floor_number'));
        $name        = trim((string) $this->request->getPost('name'));

        if ($code === '' || $floorNumber === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->floorWingModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $branchId = (int) ($this->request->getPost('branch_id') ?: 0);
        $this->floorWingModel->update($id, [
            'branch_id'    => $branchId > 0 ? $branchId : null,
            'code'         => $code,
            'floor_number' => $floorNumber,
            'wing_name'    => trim((string) ($this->request->getPost('wing_name') ?? '')) ?: null,
            'name'         => $name,
            'description'  => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'   => (int) ($this->request->getPost('sort_order') ?? $existing['sort_order']),
            'is_active'    => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) $existing['is_active'],
        ]);

        // Keep denormalized floor number synced in pms_rooms
        \Config\Database::connect()->table('pms_rooms')
            ->where('floor_wing_id', $id)
            ->update(['floor' => $floorNumber]);

        return redirect()->to('setup/floors-wings')->with('success', ld('App.floor_wing_updated'));
    }

    public function toggleFloorWing($id)
    {
        $id   = (int) $id;
        $item = $this->floorWingModel->find($id);
        if (! $item) {
            return redirect()->to('setup/floors-wings')->with('error', ld('App.no_data'));
        }

        $this->floorWingModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/floors-wings')->with('success', ld('App.status_updated'));
    }

    public function deleteFloorWing($id)
    {
        $id   = (int) $id;
        $item = $this->floorWingModel->find($id);
        if (! $item) {
            return redirect()->to('setup/floors-wings')->with('error', ld('App.no_data'));
        }

        $used = \Config\Database::connect()->table('pms_rooms')
            ->where('floor_wing_id', $id)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($used > 0) {
            return redirect()->to('setup/floors-wings')->with('error', ld('App.err_floor_in_use'));
        }

        $this->floorWingModel->delete($id);

        return redirect()->to('setup/floors-wings')->with('success', ld('App.floor_wing_deleted'));
    }

    // =========================================================================
    // 3. ROOM STATUS MASTER (setup/room-statuses)
    // =========================================================================

    public function roomStatuses()
    {
        return view('setup/room_info/room_statuses', array_merge($this->viewData, [
            'title'    => ld('App.room_status_master'),
            'statuses' => $this->statusModel->getAllWithUsage(),
        ]));
    }

    public function storeRoomStatus()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->statusModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = [
            'code'        => substr($code, 0, 10),
            'name'        => $name,
            'color'       => trim((string) ($this->request->getPost('color') ?: 'blue')),
            'description' => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'is_sellable' => $this->request->getPost('is_sellable') ? 1 : 0,
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'   => $this->request->getPost('is_active') !== null ? (int) ((bool) $this->request->getPost('is_active')) : 1,
        ];

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->statusModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->statusModel->insert($payload);
        }

        return redirect()->to('setup/room-statuses')->with('success', ld('App.room_status_created'));
    }

    public function updateRoomStatus($id)
    {
        $id       = (int) $id;
        $existing = $this->statusModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/room-statuses')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->statusModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $this->statusModel->update($id, [
            'code'        => substr($code, 0, 10),
            'name'        => $name,
            'color'       => trim((string) ($this->request->getPost('color') ?: 'blue')),
            'description' => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'is_sellable' => $this->request->getPost('is_sellable') ? 1 : 0,
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?? $existing['sort_order']),
            'is_active'   => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) $existing['is_active'],
        ]);

        return redirect()->to('setup/room-statuses')->with('success', ld('App.room_status_updated'));
    }

    public function toggleRoomStatus($id)
    {
        $id   = (int) $id;
        $item = $this->statusModel->find($id);
        if (! $item) {
            return redirect()->to('setup/room-statuses')->with('error', ld('App.no_data'));
        }

        $this->statusModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/room-statuses')->with('success', ld('App.status_updated'));
    }

    public function deleteRoomStatus($id)
    {
        $id   = (int) $id;
        $item = $this->statusModel->find($id);
        if (! $item) {
            return redirect()->to('setup/room-statuses')->with('error', ld('App.no_data'));
        }

        $used = \Config\Database::connect()->table('pms_rooms')
            ->where('status_id', $id)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($used > 0) {
            return redirect()->to('setup/room-statuses')->with('error', ld('App.err_room_status_in_use'));
        }

        $this->statusModel->delete($id);

        return redirect()->to('setup/room-statuses')->with('success', ld('App.room_status_deleted'));
    }
}
