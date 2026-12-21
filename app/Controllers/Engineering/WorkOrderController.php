<?php

namespace App\Controllers\Engineering;

use App\Controllers\BaseController;
use App\Models\DepartmentModel;
use App\Models\EngAssetModel;
use App\Models\EngWorkOrderModel;
use App\Models\HkTaskModel;
use App\Models\PmsUserModel;
use App\Models\RoomBlockModel;
use App\Models\RoomModel;
use App\Models\RoomStatusLogModel;
use App\Models\RoomStatusModel;
use App\Models\VenueModel;

class WorkOrderController extends BaseController
{
    protected EngWorkOrderModel $woModel;

    public function __construct()
    {
        $this->woModel = new EngWorkOrderModel();
    }

    /** GET /engineering/wo-list */
    public function index()
    {
        $db       = \Config\Database::connect();
        $status   = trim((string) $this->request->getGet('status'));
        $priority = trim((string) $this->request->getGet('priority'));
        $source   = trim((string) $this->request->getGet('source'));
        $q        = trim((string) $this->request->getGet('q'));

        $builder = $db->table('pms_eng_work_orders wo')
            ->select('wo.*, r.room_number, v.name AS venue_name, a.asset_code, a.name AS asset_name, u.full_name AS technician_name, beo.beo_no')
            ->join('pms_rooms r', 'r.id = wo.room_id', 'left')
            ->join('pms_venues v', 'v.id = wo.venue_id', 'left')
            ->join('pms_eng_assets a', 'a.id = wo.asset_id', 'left')
            ->join('pms_users u', 'u.id = wo.assigned_to', 'left')
            ->join('pms_sales_beos beo', 'beo.id = wo.beo_id', 'left')
            ->where('wo.deleted_at', null);

        if ($status !== '') {
            $builder->where('wo.status', $status);
        } else {
            $builder->whereIn('wo.status', ['OPEN', 'IN_PROGRESS', 'WAITING_PART']);
        }
        if ($priority !== '') {
            $builder->where('wo.priority', $priority);
        }
        if ($source !== '') {
            $builder->where('wo.source_module', $source);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('wo.wo_no', $q)
                ->orLike('wo.title', $q)
                ->orLike('r.room_number', $q)
                ->orLike('wo.location_detail', $q)
                ->groupEnd();
        }

        $workOrders = $builder->orderBy("FIELD(wo.priority, 'URGENT', 'HIGH', 'MEDIUM', 'LOW')", '', false)
            ->orderBy('wo.id', 'DESC')
            ->get()->getResultArray();

        $kpi = [
            'open'         => (int) $db->table('pms_eng_work_orders')->where('deleted_at', null)->where('status', 'OPEN')->countAllResults(),
            'in_progress'  => (int) $db->table('pms_eng_work_orders')->where('deleted_at', null)->where('status', 'IN_PROGRESS')->countAllResults(),
            'waiting_part' => (int) $db->table('pms_eng_work_orders')->where('deleted_at', null)->where('status', 'WAITING_PART')->countAllResults(),
            'urgent'       => (int) $db->table('pms_eng_work_orders')->where('deleted_at', null)->whereIn('status', ['OPEN', 'IN_PROGRESS'])->where('priority', 'URGENT')->countAllResults(),
        ];

        $users = (new PmsUserModel())->where('is_active', 1)->orderBy('full_name', 'ASC')->findAll();

        return view('engineering/work_order/index', array_merge($this->viewData, [
            'title'      => pms_t('Daftar Work Order', 'Work Order List'),
            'workOrders' => $workOrders,
            'kpi'        => $kpi,
            'users'      => $users,
            'filters'    => ['status' => $status, 'priority' => $priority, 'source' => $source, 'q' => $q],
        ]));
    }

    /** GET /engineering/wo-create */
    public function create()
    {
        $rooms       = (new RoomModel())->where('is_active', 1)->orderBy('room_number', 'ASC')->findAll();
        $venues      = (new VenueModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $assets      = (new EngAssetModel())->orderBy('name', 'ASC')->findAll();
        $departments = (new DepartmentModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $users       = (new PmsUserModel())->where('is_active', 1)->orderBy('full_name', 'ASC')->findAll();

        return view('engineering/work_order/create', array_merge($this->viewData, [
            'title'        => pms_t('Buat Work Order Baru', 'Create New Work Order'),
            'rooms'        => $rooms,
            'venues'       => $venues,
            'assets'       => $assets,
            'departments'  => $departments,
            'users'        => $users,
            'businessDate' => $this->getBusinessDate(),
            'preRoomId'    => (int) ($this->request->getGet('room_id') ?: 0),
            'preAssetId'   => (int) ($this->request->getGet('asset_id') ?: 0),
            'preVenueId'   => (int) ($this->request->getGet('venue_id') ?: 0),
            'preSource'    => strtoupper(trim((string) ($this->request->getGet('source') ?: 'ENGINEERING'))),
        ]));
    }

    /** POST /engineering/wo-create/store */
    public function store()
    {
        $title = trim((string) $this->request->getPost('title'));
        if ($title === '') {
            return redirect()->back()->withInput()->with('error', pms_t('Judul kerusakan / pekerjaan wajib diisi.', 'Issue / work title is required.'));
        }

        $roomId       = trim((string) $this->request->getPost('room_id'));
        $venueId      = trim((string) $this->request->getPost('venue_id'));
        $assetId      = trim((string) $this->request->getPost('asset_id'));
        $deptId       = trim((string) $this->request->getPost('department_id'));
        $assignedTo   = trim((string) $this->request->getPost('assigned_to'));
        $setRoomOoo   = $this->request->getPost('set_room_ooo') === '1';
        $businessDate = $this->getBusinessDate();
        $woNo         = $this->woModel->generateCode();

        $roomBlockId = null;
        if ($setRoomOoo && $roomId !== '') {
            $roomBlockId = $this->blockRoomForMaintenance((int) $roomId, "WO {$woNo}: {$title}", $businessDate);
        }

        $this->woModel->insert([
            'wo_no'            => $woNo,
            'title'            => $title,
            'category'         => (string) ($this->request->getPost('category') ?: 'ELECTRICAL'),
            'priority'         => (string) ($this->request->getPost('priority') ?: 'MEDIUM'),
            'source_module'    => (string) ($this->request->getPost('source_module') ?: 'ENGINEERING'),
            'location_type'    => (string) ($this->request->getPost('location_type') ?: ($roomId !== '' ? 'ROOM' : 'PUBLIC_AREA')),
            'room_id'          => $roomId !== '' ? (int) $roomId : null,
            'venue_id'         => $venueId !== '' ? (int) $venueId : null,
            'location_detail'  => trim((string) $this->request->getPost('location_detail')) ?: null,
            'asset_id'         => $assetId !== '' ? (int) $assetId : null,
            'department_id'    => $deptId !== '' ? (int) $deptId : null,
            'room_block_id'    => $roomBlockId,
            'reported_by_name' => trim((string) $this->request->getPost('reported_by_name')) ?: (session('pms_user_name') ?: 'Staff'),
            'assigned_to'      => $assignedTo !== '' ? (int) $assignedTo : null,
            'status'           => 'OPEN',
            'description'      => trim((string) $this->request->getPost('description')) ?: null,
            'estimated_cost'   => max(0, (float) $this->request->getPost('estimated_cost')),
            'due_date'         => trim((string) $this->request->getPost('due_date')) ?: $businessDate,
        ]);

        if ($assetId !== '') {
            (new EngAssetModel())->update((int) $assetId, ['condition_status' => 'UNDER_MAINTENANCE']);
        }

        $msg = pms_t("Work Order {$woNo} berhasil dibuat.", "Work Order {$woNo} has been created.");
        if ($roomBlockId) {
            $msg .= pms_t(
                ' Kamar otomatis di-set OOO (Out of Order) di Front Office & Housekeeping.',
                ' Room was automatically set to OOO (Out of Order) in Front Office & Housekeeping.'
            );
        }

        return redirect()->to('engineering/wo-list')->with('success', $msg);
    }

    /** POST /engineering/wo-list/update/(:num) */
    public function updateStatus(int $id)
    {
        $wo = $this->woModel->find($id);
        if (! $wo) {
            return redirect()->to('engineering/wo-list')->with('error', pms_t('Work Order tidak ditemukan.', 'Work Order not found.'));
        }

        $status     = strtoupper(trim((string) ($this->request->getPost('status') ?: $wo['status'])));
        $assignedTo = $this->request->getPost('assigned_to');
        $resNotes   = trim((string) $this->request->getPost('resolution_notes'));
        $actualCost = $this->request->getPost('actual_cost');

        $data = ['status' => $status];
        if ($assignedTo !== null && $assignedTo !== '') {
            $data['assigned_to'] = (int) $assignedTo;
        }
        if ($resNotes !== '') {
            $data['resolution_notes'] = $resNotes;
        }
        if ($actualCost !== null && $actualCost !== '') {
            $data['actual_cost'] = max(0, (float) $actualCost);
        }
        if ($status === 'IN_PROGRESS' && empty($wo['started_at'])) {
            $data['started_at'] = date('Y-m-d H:i:s');
        }
        if ($status === 'COMPLETED') {
            $data['completed_at'] = date('Y-m-d H:i:s');
        }

        $this->woModel->update($id, $data);

        $extraMsg = '';
        if ($status === 'COMPLETED') {
            // 1. Release linked OOO Room Block -> set Vacant Dirty (VD) + create HK Task
            if (! empty($wo['room_block_id']) && ! empty($wo['room_id'])) {
                $this->releaseRoomMaintenance((int) $wo['room_id'], (int) $wo['room_block_id'], $wo['wo_no']);
                $extraMsg .= pms_t(
                    ' Kamar dilepas dari OOO ke Vacant Dirty (VD) & tugas pembersihan dikirim ke Housekeeping.',
                    ' Room was released from OOO to Vacant Dirty (VD) & a cleaning task was sent to Housekeeping.'
                );
            }
            // 2. Mark linked Asset back to GOOD
            if (! empty($wo['asset_id'])) {
                (new EngAssetModel())->update((int) $wo['asset_id'], [
                    'condition_status'      => 'GOOD',
                    'last_maintenance_date' => $this->getBusinessDate(),
                ]);
            }
        }

        return redirect()->to('engineering/wo-list')->with('success', pms_t(
            "Status {$wo['wo_no']} diperbarui ke {$status}.",
            "Status of {$wo['wo_no']} updated to {$status}."
        ) . $extraMsg);
    }

    /** GET /engineering/wo-history */
    public function history()
    {
        $db       = \Config\Database::connect();
        $category = trim((string) $this->request->getGet('category'));
        $month    = trim((string) $this->request->getGet('month'));

        $builder = $db->table('pms_eng_work_orders wo')
            ->select('wo.*, r.room_number, v.name AS venue_name, a.asset_code, a.name AS asset_name, u.full_name AS technician_name')
            ->join('pms_rooms r', 'r.id = wo.room_id', 'left')
            ->join('pms_venues v', 'v.id = wo.venue_id', 'left')
            ->join('pms_eng_assets a', 'a.id = wo.asset_id', 'left')
            ->join('pms_users u', 'u.id = wo.assigned_to', 'left')
            ->where('wo.deleted_at', null)
            ->whereIn('wo.status', ['COMPLETED', 'CANCELLED']);

        if ($category !== '') {
            $builder->where('wo.category', $category);
        }
        if ($month !== '' && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $builder->where("DATE_FORMAT(COALESCE(wo.completed_at, wo.updated_at), '%Y-%m') =", $month);
        }

        $history   = $builder->orderBy('wo.completed_at', 'DESC')->orderBy('wo.id', 'DESC')->limit(150)->get()->getResultArray();
        $totalCost = array_sum(array_map(fn($w) => (float) $w['actual_cost'], $history));

        return view('engineering/work_order/history', array_merge($this->viewData, [
            'title'     => pms_t('Riwayat Perbaikan', 'Repair History'),
            'history'   => $history,
            'totalCost' => $totalCost,
            'filters'   => ['category' => $category, 'month' => $month],
        ]));
    }

    private function blockRoomForMaintenance(int $roomId, string $reason, string $startDate): ?int
    {
        $roomModel   = new RoomModel();
        $statusModel = new RoomStatusModel();
        $blockModel  = new RoomBlockModel();
        $logModel    = new RoomStatusLogModel();

        $room = $roomModel->find($roomId);
        $ooo  = $statusModel->where('code', 'OOO')->first();
        if (! $room || ! $ooo) {
            return null;
        }

        $prevStatusId = (int) $room['status_id'];
        $blockId      = (int) $blockModel->insert([
            'room_id'            => $roomId,
            'block_type'         => 'OOO',
            'start_date'         => $startDate,
            'end_date'           => date('Y-m-d', strtotime($startDate . ' +2 days')),
            'reason'             => $reason,
            'previous_status_id' => $prevStatusId,
            'status'             => 'Active',
        ], true);

        $roomModel->update($roomId, ['status_id' => (int) $ooo['id']]);
        $logModel->insert([
            'room_id'        => $roomId,
            'old_status_id'  => $prevStatusId,
            'new_status_id'  => (int) $ooo['id'],
            'changed_by'     => session('pms_user_id') ?: null,
            'remarks'        => 'Engineering OOO: ' . $reason,
        ]);

        return $blockId;
    }

    private function releaseRoomMaintenance(int $roomId, int $blockId, string $woNo): void
    {
        $roomModel   = new RoomModel();
        $statusModel = new RoomStatusModel();
        $blockModel  = new RoomBlockModel();
        $logModel    = new RoomStatusLogModel();
        $hkTaskModel = new HkTaskModel();

        $room = $roomModel->find($roomId);
        $vd   = $statusModel->where('code', 'VD')->first();

        $blockModel->update($blockId, [
            'status'      => 'Released',
            'released_at' => date('Y-m-d H:i:s'),
            'released_by' => session('pms_user_id') ?: null,
        ]);

        if ($room && $vd) {
            $oldStatusId = (int) $room['status_id'];
            $roomModel->update($roomId, ['status_id' => (int) $vd['id']]);
            $logModel->insert([
                'room_id'       => $roomId,
                'old_status_id' => $oldStatusId,
                'new_status_id' => (int) $vd['id'],
                'changed_by'    => session('pms_user_id') ?: null,
                'remarks'       => pms_t("Engineering {$woNo} selesai — dirilis ke Vacant Dirty (VD)", "Engineering {$woNo} completed — released to Vacant Dirty (VD)"),
            ]);
        }

        // Auto-notify Housekeeping with a cleaning task
        $hkTaskModel->insert([
            'room_id'   => $roomId,
            'task_type' => 'General Cleaning',
            'priority'  => 'High',
            'status'    => 'Pending',
            'notes'     => pms_t("Pasca perbaikan Engineering ({$woNo}). Kamar telah dirilis dari OOO.", "Post-Engineering repair ({$woNo}). Room has been released from OOO."),
        ]);
    }
}
