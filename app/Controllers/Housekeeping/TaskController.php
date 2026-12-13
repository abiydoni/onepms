<?php

namespace App\Controllers\Housekeeping;

use App\Controllers\BaseController;
use App\Models\FloorWingModel;
use App\Models\HkInspectionModel;
use App\Models\HkLostFoundModel;
use App\Models\HkTaskModel;
use App\Models\RoomModel;
use App\Models\RoomStatusLogModel;
use App\Models\RoomStatusModel;

class TaskController extends BaseController
{
    protected HkTaskModel $taskModel;
    protected HkInspectionModel $inspectionModel;
    protected HkLostFoundModel $lostFoundModel;
    protected RoomModel $roomModel;
    protected RoomStatusModel $roomStatusModel;

    public const TASK_TYPES = [
        'Checkout Cleaning',
        'Stayover Cleaning',
        'Deep Cleaning',
        'Turndown Service',
        'VIP Setup',
        'Extra Request',
        'Inspection Rework',
    ];

    public const PRIORITIES = ['Low', 'Normal', 'High', 'Urgent'];

    public const LF_CATEGORIES = [
        'Electronics',
        'Clothing & Apparel',
        'Jewelry & Valuables',
        'Documents & Cards',
        'Bags & Luggage',
        'Personal Items',
        'General',
    ];

    public function __construct()
    {
        $this->taskModel       = new HkTaskModel();
        $this->inspectionModel = new HkInspectionModel();
        $this->lostFoundModel  = new HkLostFoundModel();
        $this->roomModel       = new RoomModel();
        $this->roomStatusModel = new RoomStatusModel();
    }

    private function getStaffUsers(): array
    {
        $db = \Config\Database::connect();
        return $db->table('pms_users')
            ->select('id, full_name, username, shift')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->orderBy('full_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    // =========================================================================
    // 1. TASK LIST (housekeeping/task-list)
    // =========================================================================
    public function taskList()
    {
        $db = \Config\Database::connect();
        $filters = [
            'status'      => trim((string) ($this->request->getGet('status') ?: '')),
            'priority'    => trim((string) ($this->request->getGet('priority') ?: '')),
            'assigned_to' => trim((string) ($this->request->getGet('assigned_to') ?: '')),
            'task_type'   => trim((string) ($this->request->getGet('task_type') ?: '')),
            'q'           => trim((string) ($this->request->getGet('q') ?: '')),
        ];

        $qb = $db->table('pms_hk_tasks t')
            ->select('t.*, rm.room_number, rt.code AS room_type_code, rt.name AS room_type_name,
                rs.code AS room_status_code, rs.color AS room_status_color,
                u.full_name AS attendant_name, cb.full_name AS created_by_name')
            ->join('pms_rooms rm', 'rm.id = t.room_id', 'left')
            ->join('pms_room_types rt', 'rt.id = rm.room_type_id', 'left')
            ->join('pms_room_statuses rs', 'rs.id = rm.status_id', 'left')
            ->join('pms_users u', 'u.id = t.assigned_to', 'left')
            ->join('pms_users cb', 'cb.id = t.created_by', 'left')
            ->where('t.deleted_at', null);

        if ($filters['status'] !== '') {
            $qb->where('t.status', $filters['status']);
        }
        if ($filters['priority'] !== '') {
            $qb->where('t.priority', $filters['priority']);
        }
        if ($filters['assigned_to'] !== '') {
            if ($filters['assigned_to'] === 'unassigned') {
                $qb->where('t.assigned_to IS NULL', null, false);
            } else {
                $qb->where('t.assigned_to', (int) $filters['assigned_to']);
            }
        }
        if ($filters['task_type'] !== '') {
            $qb->where('t.task_type', $filters['task_type']);
        }
        if ($filters['q'] !== '') {
            $qb->groupStart()
                ->like('rm.room_number', $filters['q'])
                ->orLike('t.task_type', $filters['q'])
                ->orLike('t.notes', $filters['q'])
                ->orLike('u.full_name', $filters['q'])
            ->groupEnd();
        }

        $tasks = $qb->orderBy("FIELD(t.status, 'In Progress', 'Pending', 'Completed')", '', false)
            ->orderBy("FIELD(t.priority, 'Urgent', 'High', 'Normal', 'Low')", '', false)
            ->orderBy('t.id', 'DESC')
            ->limit(250)
            ->get()
            ->getResultArray();

        $today = date('Y-m-d');
        $kpi = [
            'pending'         => (int) $db->table('pms_hk_tasks')->where('deleted_at', null)->where('status', 'Pending')->countAllResults(),
            'in_progress'     => (int) $db->table('pms_hk_tasks')->where('deleted_at', null)->where('status', 'In Progress')->countAllResults(),
            'completed_today' => (int) $db->table('pms_hk_tasks')->where('deleted_at', null)->where('status', 'Completed')->where('DATE(completed_at)', $today)->countAllResults(),
            'urgent_open'     => (int) $db->table('pms_hk_tasks')->where('deleted_at', null)->whereIn('status', ['Pending', 'In Progress'])->whereIn('priority', ['Urgent', 'High'])->countAllResults(),
        ];

        $this->viewData['title']       = ld('App.hk_task_list_title');
        $this->viewData['tasks']       = $tasks;
        $this->viewData['kpi']         = $kpi;
        $this->viewData['filters']     = $filters;
        $this->viewData['rooms']       = $this->roomModel->getDetailedRooms([]);
        $this->viewData['staff']       = $this->getStaffUsers();
        $this->viewData['task_types']  = self::TASK_TYPES;
        $this->viewData['priorities']  = self::PRIORITIES;

        return view('housekeeping/task_list', $this->viewData);
    }

    public function storeTask()
    {
        $roomId   = (int) $this->request->getPost('room_id');
        $taskType = trim((string) $this->request->getPost('task_type'));
        $priority = trim((string) $this->request->getPost('priority')) ?: 'Normal';
        $assigned = (int) $this->request->getPost('assigned_to') ?: null;
        $notes    = trim((string) $this->request->getPost('notes'));

        if ($roomId <= 0 || $taskType === '') {
            return redirect()->back()->with('error', ld('App.hk_err_room_task_required'));
        }
        if (! in_array($priority, self::PRIORITIES, true)) {
            $priority = 'Normal';
        }

        $this->taskModel->insert([
            'room_id'     => $roomId,
            'task_type'   => $taskType,
            'priority'    => $priority,
            'assigned_to' => $assigned,
            'status'      => 'Pending',
            'notes'       => $notes !== '' ? $notes : null,
        ]);

        return redirect()->to(base_url('housekeeping/task-list'))->with('success', ld('App.hk_task_created'));
    }

    public function updateTask(int $id)
    {
        $task = $this->taskModel->find($id);
        if (! $task) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }

        $taskType = trim((string) $this->request->getPost('task_type')) ?: $task['task_type'];
        $priority = trim((string) $this->request->getPost('priority')) ?: $task['priority'];
        $assigned = (int) $this->request->getPost('assigned_to') ?: null;
        $status   = trim((string) $this->request->getPost('status')) ?: $task['status'];
        $notes    = trim((string) $this->request->getPost('notes'));

        $data = [
            'task_type'   => $taskType,
            'priority'    => in_array($priority, self::PRIORITIES, true) ? $priority : 'Normal',
            'assigned_to' => $assigned,
            'status'      => in_array($status, ['Pending', 'In Progress', 'Completed'], true) ? $status : $task['status'],
            'notes'       => $notes !== '' ? $notes : null,
        ];

        if ($data['status'] === 'In Progress' && empty($task['started_at'])) {
            $data['started_at'] = date('Y-m-d H:i:s');
        }
        if ($data['status'] === 'Completed' && empty($task['completed_at'])) {
            $data['completed_at'] = date('Y-m-d H:i:s');
        }

        $this->taskModel->update($id, $data);

        return redirect()->to(base_url('housekeeping/task-list'))->with('success', ld('App.hk_task_updated'));
    }

    public function startTask(int $id)
    {
        $task = $this->taskModel->find($id);
        if (! $task) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }

        $this->taskModel->update($id, [
            'status'     => 'In Progress',
            'started_at' => $task['started_at'] ?: date('Y-m-d H:i:s'),
        ]);

        return redirect()->back()->with('success', ld('App.hk_task_started'));
    }

    public function completeTask(int $id)
    {
        $task = $this->taskModel->find($id);
        if (! $task) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }

        $now = date('Y-m-d H:i:s');
        $this->taskModel->update($id, [
            'status'       => 'Completed',
            'started_at'   => $task['started_at'] ?: $now,
            'completed_at' => $now,
        ]);

        // Optionally promote Dirty room to Clean (VD -> VC, OD -> OC) ready for inspection
        $autoClean = (int) ($this->request->getPost('auto_clean') ?? 1) === 1;
        if ($autoClean && ! empty($task['room_id'])) {
            $db   = \Config\Database::connect();
            $room = $db->table('pms_rooms r')
                ->select('r.id, rs.code AS status_code')
                ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
                ->where('r.id', (int) $task['room_id'])
                ->get()
                ->getRowArray();

            if ($room) {
                $curCode = strtoupper((string) ($room['status_code'] ?? ''));
                $targetCode = null;
                if ($curCode === 'VD') {
                    $targetCode = 'VC';
                } elseif ($curCode === 'OD') {
                    $targetCode = 'OC';
                }
                if ($targetCode !== null) {
                    $targetSt = $this->roomStatusModel->where('code', $targetCode)->first();
                    if ($targetSt) {
                        RoomStatusLogModel::transitionRoom(
                            (int) $room['id'],
                            (int) $targetSt['id'],
                            'HOUSEKEEPING',
                            'Task completed: ' . $task['task_type']
                        );
                    }
                }
            }
        }

        return redirect()->back()->with('success', ld('App.hk_task_completed'));
    }

    public function deleteTask(int $id)
    {
        if (! $this->taskModel->find($id)) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->taskModel->delete($id);
        return redirect()->back()->with('success', ld('App.hk_task_deleted'));
    }

    // =========================================================================
    // 2. ASSIGN TASK / WORKSHEET (housekeeping/assign-task)
    // =========================================================================
    public function assignTask()
    {
        $db = \Config\Database::connect();
        $floorId = trim((string) ($this->request->getGet('floor_wing_id') ?: ''));
        $statusFilter = trim((string) ($this->request->getGet('status_group') ?: 'dirty'));

        $allRooms = $this->roomModel->getDetailedRooms([]);
        $rooms = [];
        foreach ($allRooms as $rm) {
            if ($floorId !== '' && (string) ($rm['floor_wing_id'] ?? '') !== $floorId) {
                continue;
            }
            $code = strtoupper((string) ($rm['status_code'] ?? ''));
            if ($statusFilter === 'dirty' && ! in_array($code, ['VD', 'OD'], true)) {
                continue;
            }
            if ($statusFilter === 'occupied' && ! in_array($code, ['OD', 'OC', 'OR'], true)) {
                continue;
            }
            if ($statusFilter === 'vacant' && ! in_array($code, ['VD', 'VC', 'VR'], true)) {
                continue;
            }
            $rooms[] = $rm;
        }

        // Open tasks per room
        $openRows = $db->table('pms_hk_tasks t')
            ->select('t.room_id, t.task_type, t.status, t.priority, u.full_name AS attendant_name')
            ->join('pms_users u', 'u.id = t.assigned_to', 'left')
            ->where('t.deleted_at', null)
            ->whereIn('t.status', ['Pending', 'In Progress'])
            ->get()
            ->getResultArray();
        $openByRoom = [];
        foreach ($openRows as $or) {
            $openByRoom[(int) $or['room_id']][] = $or;
        }

        // Attendant workload today
        $today = date('Y-m-d');
        $staff = $this->getStaffUsers();
        $wlRows = $db->table('pms_hk_tasks')
            ->select("assigned_to,
                SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending_cnt,
                SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) AS progress_cnt,
                SUM(CASE WHEN status = 'Completed' AND DATE(completed_at) = " . $db->escape($today) . " THEN 1 ELSE 0 END) AS done_cnt")
            ->where('deleted_at', null)
            ->where('assigned_to IS NOT NULL', null, false)
            ->groupBy('assigned_to')
            ->get()
            ->getResultArray();
        $wlMap = [];
        foreach ($wlRows as $w) {
            $wlMap[(int) $w['assigned_to']] = $w;
        }
        foreach ($staff as &$st) {
            $sid = (int) $st['id'];
            $st['pending_cnt']  = (int) ($wlMap[$sid]['pending_cnt'] ?? 0);
            $st['progress_cnt'] = (int) ($wlMap[$sid]['progress_cnt'] ?? 0);
            $st['done_cnt']     = (int) ($wlMap[$sid]['done_cnt'] ?? 0);
        }
        unset($st);

        $this->viewData['title']         = ld('App.hk_assign_task_title');
        $this->viewData['rooms']         = $rooms;
        $this->viewData['open_by_room']  = $openByRoom;
        $this->viewData['staff']         = $staff;
        $this->viewData['floors']        = (new FloorWingModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $this->viewData['floor_wing_id'] = $floorId;
        $this->viewData['status_group']  = $statusFilter;
        $this->viewData['task_types']    = self::TASK_TYPES;
        $this->viewData['priorities']    = self::PRIORITIES;

        return view('housekeeping/assign_task', $this->viewData);
    }

    public function bulkAssign()
    {
        $roomIds  = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('room_ids')))));
        $staffId  = (int) $this->request->getPost('assigned_to') ?: null;
        $taskType = trim((string) $this->request->getPost('task_type')) ?: 'Checkout Cleaning';
        $priority = trim((string) $this->request->getPost('priority')) ?: 'Normal';
        $notes    = trim((string) $this->request->getPost('notes'));

        if (empty($roomIds)) {
            return redirect()->back()->with('error', ld('App.hk_err_select_rooms'));
        }
        if (! in_array($priority, self::PRIORITIES, true)) {
            $priority = 'Normal';
        }

        $created = 0;
        foreach ($roomIds as $rmId) {
            $this->taskModel->insert([
                'room_id'     => $rmId,
                'task_type'   => $taskType,
                'priority'    => $priority,
                'assigned_to' => $staffId,
                'status'      => 'Pending',
                'notes'       => $notes !== '' ? $notes : null,
            ]);
            $created++;
        }

        return redirect()->to(base_url('housekeeping/assign-task'))
            ->with('success', str_replace('{n}', (string) $created, ld('App.hk_bulk_assigned_ok')));
    }

    // =========================================================================
    // 3. ROOM INSPECTION (housekeeping/room-inspection)
    // =========================================================================
    public function roomInspection()
    {
        $db = \Config\Database::connect();
        $resultFilter = trim((string) ($this->request->getGet('result') ?: ''));
        $dateFilter   = trim((string) ($this->request->getGet('date') ?: ''));

        // Rooms currently Clean (VC / OC) waiting for Supervisor Inspection
        $allRooms = $this->roomModel->getDetailedRooms([]);
        $awaitingRooms = [];
        foreach ($allRooms as $rm) {
            $code = strtoupper((string) ($rm['status_code'] ?? ''));
            if (in_array($code, ['VC', 'OC'], true)) {
                $awaitingRooms[] = $rm;
            }
        }

        // Last completed task per room (to pre-fill attendant)
        $lastTasks = $db->table('pms_hk_tasks t')
            ->select('t.id, t.room_id, t.assigned_to, t.task_type, t.completed_at, u.full_name AS attendant_name')
            ->join('pms_users u', 'u.id = t.assigned_to', 'left')
            ->where('t.deleted_at', null)
            ->where('t.status', 'Completed')
            ->orderBy('t.id', 'DESC')
            ->limit(150)
            ->get()
            ->getResultArray();
        $lastTaskByRoom = [];
        foreach ($lastTasks as $lt) {
            $rid = (int) $lt['room_id'];
            if (! isset($lastTaskByRoom[$rid])) {
                $lastTaskByRoom[$rid] = $lt;
            }
        }

        // Inspection history
        $qb = $db->table('pms_hk_inspections i')
            ->select('i.*, rm.room_number, rt.code AS room_type_code, rt.name AS room_type_name,
                ins.full_name AS inspector_name, att.full_name AS attendant_name')
            ->join('pms_rooms rm', 'rm.id = i.room_id', 'left')
            ->join('pms_room_types rt', 'rt.id = rm.room_type_id', 'left')
            ->join('pms_users ins', 'ins.id = i.inspector_id', 'left')
            ->join('pms_users att', 'att.id = i.attendant_id', 'left')
            ->where('i.deleted_at', null);

        if ($resultFilter !== '' && in_array($resultFilter, ['Pass', 'Fail'], true)) {
            $qb->where('i.result', $resultFilter);
        }
        if ($dateFilter !== '') {
            $qb->where('i.inspection_date', $dateFilter);
        }

        $inspections = $qb->orderBy('i.id', 'DESC')->limit(200)->get()->getResultArray();

        $today = date('Y-m-d');
        $kpi = [
            'awaiting'   => count($awaitingRooms),
            'pass_today' => (int) $db->table('pms_hk_inspections')->where('deleted_at', null)->where('result', 'Pass')->where('inspection_date', $today)->countAllResults(),
            'fail_today' => (int) $db->table('pms_hk_inspections')->where('deleted_at', null)->where('result', 'Fail')->where('inspection_date', $today)->countAllResults(),
            'avg_score'  => (float) ($db->table('pms_hk_inspections')->selectAvg('score')->where('deleted_at', null)->get()->getRowArray()['score'] ?? 0),
        ];

        $this->viewData['title']             = ld('App.hk_inspection_title');
        $this->viewData['awaiting_rooms']    = $awaitingRooms;
        $this->viewData['last_task_by_room'] = $lastTaskByRoom;
        $this->viewData['inspections']       = $inspections;
        $this->viewData['kpi']               = $kpi;
        $this->viewData['all_rooms']         = $allRooms;
        $this->viewData['staff']             = $this->getStaffUsers();
        $this->viewData['result_filter']     = $resultFilter;
        $this->viewData['date_filter']       = $dateFilter;

        return view('housekeeping/room_inspection', $this->viewData);
    }

    public function storeInspection()
    {
        $roomId      = (int) $this->request->getPost('room_id');
        $taskId      = (int) $this->request->getPost('task_id') ?: null;
        $attendantId = (int) $this->request->getPost('attendant_id') ?: null;
        $notes       = trim((string) $this->request->getPost('notes'));

        if ($roomId <= 0) {
            return redirect()->back()->with('error', ld('App.hk_err_select_rooms'));
        }

        $weights = [
            'bed_linen'       => 25,
            'bathroom'        => 25,
            'floor_dusting'   => 20,
            'minibar_supplies'=> 15,
            'equipment_safety'=> 15,
        ];

        $checklist = [];
        $score = 0;
        foreach ($weights as $key => $w) {
            $ok = (int) ($this->request->getPost('chk_' . $key) ?? 0) === 1;
            $checklist[$key] = $ok;
            if ($ok) {
                $score += $w;
            }
        }

        $postedResult = trim((string) $this->request->getPost('result'));
        $result = in_array($postedResult, ['Pass', 'Fail'], true)
            ? $postedResult
            : ($score >= 80 ? 'Pass' : 'Fail');

        $db   = \Config\Database::connect();
        $room = $db->table('pms_rooms r')
            ->select('r.id, r.room_number, rs.code AS status_code')
            ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
            ->where('r.id', $roomId)
            ->get()
            ->getRowArray();

        if (! $room) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }

        $beforeCode = strtoupper((string) ($room['status_code'] ?? ''));
        $afterCode  = $beforeCode;

        if ($result === 'Pass') {
            if ($beforeCode === 'VC' || $beforeCode === 'VD') {
                $afterCode = 'VR';
            } elseif ($beforeCode === 'OC' || $beforeCode === 'OD') {
                $afterCode = 'OR';
            }
        } else {
            // Fail -> revert back to Dirty + auto-create High priority rework task
            if (in_array($beforeCode, ['OC', 'OR'], true)) {
                $afterCode = 'OD';
            } else {
                $afterCode = 'VD';
            }
        }

        $targetStatus = $this->roomStatusModel->where('code', $afterCode)->first();
        if ($targetStatus) {
            RoomStatusLogModel::transitionRoom(
                $roomId,
                (int) $targetStatus['id'],
                'INSPECTION',
                "Inspection {$result} ({$score}/100)" . ($notes !== '' ? ": {$notes}" : '')
            );
        }

        $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;

        $this->inspectionModel->insert([
            'room_id'            => $roomId,
            'task_id'            => $taskId,
            'inspector_id'       => $uid,
            'attendant_id'       => $attendantId,
            'inspection_date'    => $this->getBusinessDate(),
            'checklist_json'     => json_encode($checklist),
            'score'              => $score,
            'result'             => $result,
            'room_status_before' => $beforeCode,
            'room_status_after'  => $afterCode,
            'notes'              => $notes !== '' ? $notes : null,
        ]);

        if ($result === 'Fail') {
            $this->taskModel->insert([
                'room_id'     => $roomId,
                'task_type'   => 'Inspection Rework',
                'priority'    => 'High',
                'assigned_to' => $attendantId,
                'status'      => 'Pending',
                'notes'       => 'Failed inspection (' . $score . '/100)' . ($notes !== '' ? ' — ' . $notes : ''),
            ]);
        }

        $msg = $result === 'Pass' ? ld('App.hk_inspection_passed_msg') : ld('App.hk_inspection_failed_msg');
        return redirect()->to(base_url('housekeeping/room-inspection'))->with('success', $msg);
    }

    // =========================================================================
    // 4. LOST & FOUND (housekeeping/lost-and-found)
    // =========================================================================
    public function lostAndFound()
    {
        $db = \Config\Database::connect();
        $filters = [
            'report_type' => trim((string) ($this->request->getGet('report_type') ?: '')),
            'status'      => trim((string) ($this->request->getGet('status') ?: '')),
            'q'           => trim((string) ($this->request->getGet('q') ?: '')),
        ];

        $qb = $db->table('pms_hk_lost_found lf')
            ->select('lf.*, rm.room_number, cb.full_name AS created_by_name')
            ->join('pms_rooms rm', 'rm.id = lf.room_id', 'left')
            ->join('pms_users cb', 'cb.id = lf.created_by', 'left')
            ->where('lf.deleted_at', null);

        if ($filters['report_type'] !== '') {
            $qb->where('lf.report_type', $filters['report_type']);
        }
        if ($filters['status'] !== '') {
            $qb->where('lf.status', $filters['status']);
        }
        if ($filters['q'] !== '') {
            $qb->groupStart()
                ->like('lf.report_no', $filters['q'])
                ->orLike('lf.item_name', $filters['q'])
                ->orLike('lf.guest_name', $filters['q'])
                ->orLike('lf.location_found', $filters['q'])
                ->orLike('rm.room_number', $filters['q'])
            ->groupEnd();
        }

        $items = $qb->orderBy('lf.id', 'DESC')->limit(250)->get()->getResultArray();

        $kpi = [
            'stored'   => (int) $db->table('pms_hk_lost_found')->where('deleted_at', null)->where('status', 'Stored')->countAllResults(),
            'claimed'  => (int) $db->table('pms_hk_lost_found')->where('deleted_at', null)->whereIn('status', ['Claimed', 'Returned'])->countAllResults(),
            'lost_open'=> (int) $db->table('pms_hk_lost_found')->where('deleted_at', null)->where('report_type', 'Lost')->where('status', 'Stored')->countAllResults(),
            'disposed' => (int) $db->table('pms_hk_lost_found')->where('deleted_at', null)->where('status', 'Disposed')->countAllResults(),
        ];

        $this->viewData['title']      = ld('App.hk_lost_found_title');
        $this->viewData['items']      = $items;
        $this->viewData['kpi']        = $kpi;
        $this->viewData['filters']    = $filters;
        $this->viewData['rooms']      = $this->roomModel->getDetailedRooms([]);
        $this->viewData['categories'] = self::LF_CATEGORIES;

        return view('housekeeping/lost_and_found', $this->viewData);
    }

    public function storeLostFound()
    {
        $itemName   = trim((string) $this->request->getPost('item_name'));
        $reportType = trim((string) $this->request->getPost('report_type')) ?: 'Found';
        $foundDate  = trim((string) $this->request->getPost('found_date')) ?: $this->getBusinessDate();

        if ($itemName === '') {
            return redirect()->back()->with('error', ld('App.hk_err_item_name_required'));
        }
        if (! in_array($reportType, ['Found', 'Lost'], true)) {
            $reportType = 'Found';
        }

        $prefix = 'LF-' . date('Ymd') . '-';
        $count  = (int) \Config\Database::connect()->table('pms_hk_lost_found')->like('report_no', $prefix, 'after')->countAllResults() + 1;
        $reportNo = $prefix . str_pad((string) $count, 3, '0', STR_PAD_LEFT);

        $this->lostFoundModel->insert([
            'report_no'        => $reportNo,
            'report_type'      => $reportType,
            'item_name'        => $itemName,
            'category'         => trim((string) $this->request->getPost('category')) ?: 'General',
            'description'      => trim((string) $this->request->getPost('description')) ?: null,
            'location_found'   => trim((string) $this->request->getPost('location_found')) ?: null,
            'room_id'          => (int) $this->request->getPost('room_id') ?: null,
            'guest_name'       => trim((string) $this->request->getPost('guest_name')) ?: null,
            'found_date'       => $foundDate,
            'found_by'         => trim((string) $this->request->getPost('found_by')) ?: (string) (session('full_name') ?: ''),
            'storage_location' => trim((string) $this->request->getPost('storage_location')) ?: 'HK Lost & Found Locker',
            'status'           => 'Stored',
        ]);

        return redirect()->to(base_url('housekeeping/lost-and-found'))->with('success', ld('App.hk_lf_created'));
    }

    public function claimLostFound(int $id)
    {
        $row = $this->lostFoundModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }

        $claimedBy = trim((string) $this->request->getPost('claimed_by'));
        if ($claimedBy === '') {
            return redirect()->back()->with('error', ld('App.hk_err_claimant_required'));
        }

        $this->lostFoundModel->update($id, [
            'status'         => $row['report_type'] === 'Lost' ? 'Returned' : 'Claimed',
            'claimed_by'     => $claimedBy,
            'claimed_id_no'  => trim((string) $this->request->getPost('claimed_id_no')) ?: null,
            'claimed_at'     => date('Y-m-d H:i:s'),
            'handover_notes' => trim((string) $this->request->getPost('handover_notes')) ?: null,
        ]);

        return redirect()->to(base_url('housekeeping/lost-and-found'))->with('success', ld('App.hk_lf_claimed'));
    }

    public function disposeLostFound(int $id)
    {
        $row = $this->lostFoundModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->lostFoundModel->update($id, [
            'status'         => 'Disposed',
            'handover_notes' => trim((string) $this->request->getPost('handover_notes')) ?: 'Disposed per hotel retention policy',
        ]);
        return redirect()->to(base_url('housekeeping/lost-and-found'))->with('success', ld('App.hk_lf_disposed'));
    }

    public function deleteLostFound(int $id)
    {
        if (! $this->lostFoundModel->find($id)) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->lostFoundModel->delete($id);
        return redirect()->to(base_url('housekeeping/lost-and-found'))->with('success', ld('App.hk_lf_deleted'));
    }
}
