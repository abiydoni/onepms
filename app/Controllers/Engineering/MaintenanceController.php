<?php

namespace App\Controllers\Engineering;

use App\Controllers\BaseController;
use App\Models\EngAssetModel;
use App\Models\EngEquipmentChecklistModel;
use App\Models\EngPmScheduleModel;
use App\Models\EngWorkOrderModel;
use App\Models\HkTaskModel;
use App\Models\PmsUserModel;
use App\Models\RoomBlockModel;
use App\Models\RoomModel;
use App\Models\RoomStatusLogModel;
use App\Models\RoomStatusModel;
use App\Models\VenueModel;

class MaintenanceController extends BaseController
{
    /** GET /engineering/pm-schedule */
    public function pmSchedule()
    {
        $db        = \Config\Database::connect();
        $schedules = $db->table('pms_eng_pm_schedules pm')
            ->select('pm.*, a.asset_code, a.name AS asset_name, r.room_number, v.name AS venue_name, u.full_name AS assigned_name, wo.wo_no AS last_wo_no')
            ->join('pms_eng_assets a', 'a.id = pm.asset_id', 'left')
            ->join('pms_rooms r', 'r.id = pm.room_id', 'left')
            ->join('pms_venues v', 'v.id = pm.venue_id', 'left')
            ->join('pms_users u', 'u.id = pm.assigned_to', 'left')
            ->join('pms_eng_work_orders wo', 'wo.id = pm.last_wo_id', 'left')
            ->where('pm.deleted_at', null)
            ->orderBy('pm.next_due_date', 'ASC')
            ->get()->getResultArray();

        $assets = (new EngAssetModel())->orderBy('name', 'ASC')->findAll();
        $rooms  = (new RoomModel())->where('is_active', 1)->orderBy('room_number', 'ASC')->findAll();
        $venues = (new VenueModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $users  = (new PmsUserModel())->where('is_active', 1)->orderBy('full_name', 'ASC')->findAll();

        return view('engineering/maintenance/pm_schedule', array_merge($this->viewData, [
            'title'        => pms_t('Jadwal Preventive Maintenance (PM)', 'Preventive Maintenance (PM) Schedule'),
            'schedules'    => $schedules,
            'assets'       => $assets,
            'rooms'        => $rooms,
            'venues'       => $venues,
            'users'        => $users,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /engineering/pm-schedule/store */
    public function storePm()
    {
        $title = trim((string) $this->request->getPost('title'));
        if ($title === '') {
            return redirect()->back()->with('error', pms_t('Judul jadwal PM wajib diisi.', 'PM schedule title is required.'));
        }

        $pmModel    = new EngPmScheduleModel();
        $assetId    = trim((string) $this->request->getPost('asset_id'));
        $roomId     = trim((string) $this->request->getPost('room_id'));
        $venueId    = trim((string) $this->request->getPost('venue_id'));
        $assignedTo = trim((string) $this->request->getPost('assigned_to'));

        $pmModel->insert([
            'pm_code'         => $pmModel->generateCode(),
            'title'           => $title,
            'asset_id'        => $assetId !== '' ? (int) $assetId : null,
            'room_id'         => $roomId !== '' ? (int) $roomId : null,
            'venue_id'        => $venueId !== '' ? (int) $venueId : null,
            'location_detail' => trim((string) $this->request->getPost('location_detail')) ?: null,
            'frequency'       => (string) ($this->request->getPost('frequency') ?: 'MONTHLY'),
            'next_due_date'   => (string) ($this->request->getPost('next_due_date') ?: $this->getBusinessDate()),
            'assigned_to'     => $assignedTo !== '' ? (int) $assignedTo : null,
            'checklist_items' => trim((string) $this->request->getPost('checklist_items')) ?: null,
            'status'          => 'ACTIVE',
        ]);

        return redirect()->to('engineering/pm-schedule')->with('success', pms_t('Jadwal Preventive Maintenance berhasil ditambahkan.', 'Preventive Maintenance schedule has been added.'));
    }

    /** POST /engineering/pm-schedule/generate/(:num) — Buat Work Order dari jadwal PM & majukan jadwal berikutnya */
    public function generateWoFromPm(int $id)
    {
        $pmModel = new EngPmScheduleModel();
        $pm      = $pmModel->find($id);
        if (! $pm) {
            return redirect()->to('engineering/pm-schedule')->with('error', pms_t('Jadwal PM tidak ditemukan.', 'PM schedule not found.'));
        }

        $woModel = new EngWorkOrderModel();
        $woNo    = $woModel->generateCode();
        $today   = $this->getBusinessDate();

        $woId = $woModel->insert([
            'wo_no'            => $woNo,
            'title'            => '[PM] ' . $pm['title'],
            'category'         => 'OTHER',
            'priority'         => 'MEDIUM',
            'source_module'    => 'PM_SCHEDULE',
            'location_type'    => $pm['room_id'] ? 'ROOM' : ($pm['venue_id'] ? 'VENUE' : 'PUBLIC_AREA'),
            'room_id'          => $pm['room_id'],
            'venue_id'         => $pm['venue_id'],
            'asset_id'         => $pm['asset_id'],
            'location_detail'  => $pm['location_detail'],
            'assigned_to'      => $pm['assigned_to'],
            'reported_by_name' => 'PM Scheduler (' . $pm['pm_code'] . ')',
            'status'           => 'OPEN',
            'description'      => $pm['checklist_items'] ?: pms_t('Preventive maintenance rutin sesuai jadwal ' . $pm['pm_code'], 'Routine preventive maintenance per schedule ' . $pm['pm_code']),
            'due_date'         => $pm['next_due_date'] ?: $today,
        ], true);

        $intervalMap = [
            'DAILY'       => '+1 day',
            'WEEKLY'      => '+7 days',
            'MONTHLY'     => '+1 month',
            'QUARTERLY'   => '+3 months',
            'SEMI_ANNUAL' => '+6 months',
            'ANNUAL'      => '+1 year',
        ];
        $step    = $intervalMap[$pm['frequency']] ?? '+1 month';
        $nextDue = date('Y-m-d', strtotime(($pm['next_due_date'] ?: $today) . ' ' . $step));

        $pmModel->update($id, [
            'last_done_date' => $today,
            'next_due_date'  => $nextDue,
            'last_wo_id'     => $woId,
        ]);

        return redirect()->to('engineering/pm-schedule')->with('success', pms_t(
            "Work Order {$woNo} berhasil dibuat dari {$pm['pm_code']}. Jadwal berikutnya: {$nextDue}.",
            "Work Order {$woNo} created from {$pm['pm_code']}. Next due date: {$nextDue}."
        ));
    }

    /** POST /engineering/pm-schedule/delete/(:num) */
    public function deletePm(int $id)
    {
        (new EngPmScheduleModel())->delete($id);
        return redirect()->to('engineering/pm-schedule')->with('success', pms_t('Jadwal PM dihapus.', 'PM schedule deleted.'));
    }

    /** GET /engineering/room-maintenance — Terintegrasi langsung dengan pms_rooms, pms_room_blocks, & Housekeeping */
    public function roomMaintenance()
    {
        $db = \Config\Database::connect();

        $blockedRooms = $db->table('pms_room_blocks b')
            ->select('b.*, r.room_number, rt.name AS room_type_name, rs.code AS current_status, wo.id AS wo_id, wo.wo_no, wo.status AS wo_status')
            ->join('pms_rooms r', 'r.id = b.room_id', 'left')
            ->join('pms_room_types rt', 'rt.id = r.room_type_id', 'left')
            ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
            ->join('pms_eng_work_orders wo', 'wo.room_block_id = b.id AND wo.deleted_at IS NULL', 'left')
            ->where('b.deleted_at', null)
            ->where('b.status', 'Active')
            ->orderBy('b.id', 'DESC')
            ->get()->getResultArray();

        $roomWos = $db->table('pms_eng_work_orders wo')
            ->select('wo.*, r.room_number, rs.code AS room_status, u.full_name AS technician_name')
            ->join('pms_rooms r', 'r.id = wo.room_id')
            ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
            ->join('pms_users u', 'u.id = wo.assigned_to', 'left')
            ->where('wo.deleted_at', null)
            ->whereIn('wo.status', ['OPEN', 'IN_PROGRESS', 'WAITING_PART'])
            ->orderBy('wo.id', 'DESC')
            ->get()->getResultArray();

        $rooms = $db->table('pms_rooms r')
            ->select('r.id, r.room_number, rs.code AS status_code, rt.name AS room_type_name')
            ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
            ->join('pms_room_types rt', 'rt.id = r.room_type_id', 'left')
            ->where('r.deleted_at', null)
            ->where('r.is_active', 1)
            ->orderBy('r.room_number', 'ASC')
            ->get()->getResultArray();

        return view('engineering/maintenance/room_maintenance', array_merge($this->viewData, [
            'title'        => pms_t('Perawatan Kamar (OOO / OOI)', 'Room Maintenance (OOO / OOI)'),
            'blockedRooms' => $blockedRooms,
            'roomWos'      => $roomWos,
            'rooms'        => $rooms,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /engineering/room-maintenance/store */
    public function blockRoom()
    {
        $roomId    = (int) $this->request->getPost('room_id');
        $blockType = (string) ($this->request->getPost('block_type') ?: 'OOO');
        $reason    = trim((string) $this->request->getPost('reason')) ?: pms_t('Perawatan Engineering', 'Engineering Maintenance');
        $startDate = (string) ($this->request->getPost('start_date') ?: $this->getBusinessDate());
        $endDate   = (string) ($this->request->getPost('end_date') ?: date('Y-m-d', strtotime($startDate . ' +2 days')));

        $roomModel   = new RoomModel();
        $statusModel = new RoomStatusModel();
        $blockModel  = new RoomBlockModel();
        $logModel    = new RoomStatusLogModel();

        $room      = $roomModel->find($roomId);
        $statusRow = $statusModel->where('code', $blockType === 'OOI' ? 'OOI' : 'OOO')->first();
        if (! $room || ! $statusRow) {
            return redirect()->to('engineering/room-maintenance')->with('error', pms_t('Kamar atau status OOO/OOI tidak ditemukan.', 'Room or OOO/OOI status not found.'));
        }

        $prevId  = (int) $room['status_id'];
        $blockId = (int) $blockModel->insert([
            'room_id'            => $roomId,
            'block_type'         => $blockType === 'OOI' ? 'OOI' : 'OOO',
            'start_date'         => $startDate,
            'end_date'           => $endDate,
            'reason'             => $reason,
            'previous_status_id' => $prevId,
            'status'             => 'Active',
        ], true);

        $roomModel->update($roomId, ['status_id' => (int) $statusRow['id']]);
        $logModel->insert([
            'room_id'       => $roomId,
            'old_status_id' => $prevId,
            'new_status_id' => (int) $statusRow['id'],
            'changed_by'    => session('pms_user_id') ?: null,
            'remarks'       => "Engineering {$blockType}: {$reason}",
        ]);

        if ($this->request->getPost('create_wo') === '1') {
            $woModel = new EngWorkOrderModel();
            $woModel->insert([
                'wo_no'            => $woModel->generateCode(),
                'title'            => pms_t("Maintenance Kamar {$room['room_number']}: {$reason}", "Room {$room['room_number']} Maintenance: {$reason}"),
                'category'         => 'OTHER',
                'priority'         => 'HIGH',
                'source_module'    => 'ENGINEERING',
                'location_type'    => 'ROOM',
                'room_id'          => $roomId,
                'room_block_id'    => $blockId,
                'reported_by_name' => session('pms_user_name') ?: 'Engineering',
                'status'           => 'OPEN',
                'description'      => $reason,
                'due_date'         => $endDate,
            ]);
        }

        return redirect()->to('engineering/room-maintenance')->with('success', pms_t(
            "Kamar {$room['room_number']} berhasil di-set {$blockType} (tersinkron ke Front Office & Housekeeping).",
            "Room {$room['room_number']} has been set to {$blockType} (synced to Front Office & Housekeeping)."
        ));
    }

    /** POST /engineering/room-maintenance/release/(:num) */
    public function releaseRoom(int $blockId)
    {
        $blockModel  = new RoomBlockModel();
        $roomModel   = new RoomModel();
        $statusModel = new RoomStatusModel();
        $logModel    = new RoomStatusLogModel();
        $hkTaskModel = new HkTaskModel();

        $blk = $blockModel->find($blockId);
        if (! $blk) {
            return redirect()->to('engineering/room-maintenance')->with('error', pms_t('Data block kamar tidak ditemukan.', 'Room block record not found.'));
        }

        $room = $roomModel->find((int) $blk['room_id']);
        $vd   = $statusModel->where('code', 'VD')->first();

        $blockModel->update($blockId, [
            'status'      => 'Released',
            'released_at' => date('Y-m-d H:i:s'),
            'released_by' => session('pms_user_id') ?: null,
        ]);

        if ($room && $vd) {
            $oldId = (int) $room['status_id'];
            $roomModel->update((int) $room['id'], ['status_id' => (int) $vd['id']]);
            $logModel->insert([
                'room_id'       => (int) $room['id'],
                'old_status_id' => $oldId,
                'new_status_id' => (int) $vd['id'],
                'changed_by'    => session('pms_user_id') ?: null,
                'remarks'       => pms_t('Engineering selesai perbaikan — kamar dirilis ke Vacant Dirty (VD)', 'Engineering repair completed — room released to Vacant Dirty (VD)'),
            ]);
            $hkTaskModel->insert([
                'room_id'   => (int) $room['id'],
                'task_type' => 'General Cleaning',
                'priority'  => 'High',
                'status'    => 'Pending',
                'notes'     => pms_t('Kamar selesai perawatan Engineering dan dirilis dari OOO/OOI.', 'Room completed Engineering maintenance and released from OOO/OOI.'),
            ]);
        }

        return redirect()->to('engineering/room-maintenance')->with('success', pms_t(
            'Kamar dirilis ke Vacant Dirty (VD) dan tugas pembersihan telah dikirim ke Housekeeping.',
            'Room released to Vacant Dirty (VD) and a cleaning task has been sent to Housekeeping.'
        ));
    }

    /** GET /engineering/equipment-checklist */
    public function equipmentChecklist()
    {
        $db   = \Config\Database::connect();
        $date = trim((string) ($this->request->getGet('date') ?: $this->getBusinessDate()));

        $items = $db->table('pms_eng_equipment_checklists c')
            ->select('c.*, a.asset_code, a.name AS asset_name, u.full_name AS checker_name, wo.wo_no')
            ->join('pms_eng_assets a', 'a.id = c.asset_id', 'left')
            ->join('pms_users u', 'u.id = c.checked_by', 'left')
            ->join('pms_eng_work_orders wo', 'wo.id = c.wo_id', 'left')
            ->where('c.deleted_at', null)
            ->where('c.check_date', $date)
            ->orderBy('c.id', 'DESC')
            ->get()->getResultArray();

        $assets = (new EngAssetModel())->orderBy('name', 'ASC')->findAll();

        return view('engineering/maintenance/equipment_checklist', array_merge($this->viewData, [
            'title'  => pms_t('Checklist Peralatan Harian', 'Daily Equipment Checklist'),
            'items'  => $items,
            'assets' => $assets,
            'date'   => $date,
        ]));
    }

    /** POST /engineering/equipment-checklist/store */
    public function storeChecklist()
    {
        $equipName = trim((string) $this->request->getPost('equipment_name'));
        $assetId   = trim((string) $this->request->getPost('asset_id'));
        if ($equipName === '' && $assetId !== '') {
            $ast       = (new EngAssetModel())->find((int) $assetId);
            $equipName = $ast['name'] ?? 'Equipment';
        }
        if ($equipName === '') {
            return redirect()->back()->with('error', pms_t('Nama peralatan wajib diisi.', 'Equipment name is required.'));
        }

        $status    = (string) ($this->request->getPost('status') ?: 'NORMAL');
        $checkDate = (string) ($this->request->getPost('check_date') ?: $this->getBusinessDate());
        $notes     = trim((string) $this->request->getPost('notes')) ?: null;
        $woId      = null;

        if ($status === 'FAULT' && $this->request->getPost('auto_wo') === '1') {
            $woModel = new EngWorkOrderModel();
            $woId    = (int) $woModel->insert([
                'wo_no'            => $woModel->generateCode(),
                'title'            => pms_t('Temuan Checklist FAULT: ', 'Checklist FAULT Finding: ') . $equipName,
                'category'         => 'APPLIANCE',
                'priority'         => 'HIGH',
                'source_module'    => 'ENGINEERING',
                'location_type'    => 'BACK_OF_HOUSE',
                'location_detail'  => trim((string) $this->request->getPost('area')) ?: null,
                'asset_id'         => $assetId !== '' ? (int) $assetId : null,
                'reported_by_name' => session('pms_user_name') ?: 'Engineer',
                'status'           => 'OPEN',
                'description'      => $notes ?: pms_t('Ditemukan kondisi FAULT saat checklist peralatan.', 'FAULT condition found during equipment checklist.'),
                'due_date'         => $checkDate,
            ], true);
        }

        (new EngEquipmentChecklistModel())->insert([
            'check_date'     => $checkDate,
            'shift'          => (string) ($this->request->getPost('shift') ?: 'morning'),
            'asset_id'       => $assetId !== '' ? (int) $assetId : null,
            'equipment_name' => $equipName,
            'area'           => trim((string) $this->request->getPost('area')) ?: null,
            'status'         => $status,
            'reading_value'  => trim((string) $this->request->getPost('reading_value')) ?: null,
            'notes'          => $notes,
            'checked_by'     => session('pms_user_id') ?: null,
            'wo_id'          => $woId,
        ]);

        return redirect()->to('engineering/equipment-checklist?date=' . urlencode($checkDate))
            ->with('success', $woId
                ? pms_t('Checklist peralatan berhasil dicatat & Work Order otomatis dibuat.', 'Equipment checklist recorded & Work Order automatically created.')
                : pms_t('Checklist peralatan berhasil dicatat.', 'Equipment checklist recorded.'));
    }
}
