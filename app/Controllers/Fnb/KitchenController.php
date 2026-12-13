<?php

namespace App\Controllers\Fnb;

use App\Controllers\BaseController;
use App\Models\FnbIngredientModel;
use App\Models\FnbOrderItemModel;
use App\Models\FnbOrderModel;
use App\Models\FnbOutletModel;
use App\Models\FnbPrepListModel;
use App\Models\FnbRequisitionItemModel;
use App\Models\FnbRequisitionModel;
use App\Models\FnbStockMovementModel;

class KitchenController extends BaseController
{
    protected FnbOrderModel $orderModel;
    protected FnbOrderItemModel $orderItemModel;
    protected FnbOutletModel $outletModel;
    protected FnbIngredientModel $ingModel;
    protected FnbPrepListModel $prepModel;
    protected FnbRequisitionModel $reqModel;
    protected FnbRequisitionItemModel $reqItemModel;
    protected FnbStockMovementModel $moveModel;

    public function __construct()
    {
        $this->orderModel     = new FnbOrderModel();
        $this->orderItemModel = new FnbOrderItemModel();
        $this->outletModel    = new FnbOutletModel();
        $this->ingModel       = new FnbIngredientModel();
        $this->prepModel      = new FnbPrepListModel();
        $this->reqModel       = new FnbRequisitionModel();
        $this->reqItemModel   = new FnbRequisitionItemModel();
        $this->moveModel      = new FnbStockMovementModel();
    }

    /**
     * Collect distinct kitchen stations dynamically from menus, active order items & prep lists.
     */
    private function getDynamicStations(): array
    {
        $db       = \Config\Database::connect();
        $stations = [];

        foreach (['pms_fnb_menus' => 'kitchen_station', 'pms_fnb_order_items' => 'kitchen_station', 'pms_fnb_prep_lists' => 'station'] as $tbl => $col) {
            if (! $db->tableExists($tbl)) {
                continue;
            }
            $rows = $db->table($tbl)->distinct()->select($col)->where("{$col} IS NOT NULL", null, false)->get()->getResultArray();
            foreach ($rows as $r) {
                $val = trim((string) ($r[$col] ?? ''));
                if ($val !== '') {
                    $stations[$val] = true;
                }
            }
        }
        if (empty($stations)) {
            $stations = ['Hot Kitchen' => true, 'Cold Kitchen' => true, 'Pastry' => true, 'Bar' => true];
        }
        ksort($stations);
        return array_keys($stations);
    }

    /**
     * Fetch active users with their role name for staff assignment dropdowns.
     */
    private function getActiveStaff(): array
    {
        $db = \Config\Database::connect();
        return $db->table('pms_users u')
            ->select('u.id, u.full_name, u.username, MIN(r.name) AS role_name')
            ->join('pms_user_roles ur', 'ur.user_id = u.id', 'left')
            ->join('pms_roles r', 'r.id = ur.role_id', 'left')
            ->where('u.deleted_at', null)
            ->where('u.is_active', 1)
            ->groupBy('u.id, u.full_name, u.username')
            ->orderBy('u.full_name', 'ASC')
            ->get()->getResultArray();
    }

    // =========================================================================
    // 1. KITCHEN DISPLAY SYSTEM / KDS (fnb/kitchen-display)
    // =========================================================================
    public function kitchenDisplay()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();
        $outletId     = (int) ($this->request->getGet('outlet_id') ?: 0);
        $station      = trim((string) ($this->request->getGet('station') ?: ''));
        $showServed   = (int) ($this->request->getGet('show_served') ?: 0) === 1;

        $statuses = $showServed ? ['Pending', 'Preparing', 'Ready', 'Served'] : ['Pending', 'Preparing', 'Ready'];

        $qb = $db->table('pms_fnb_orders o')
            ->select('o.*, outl.name AS outlet_name, tbl.table_no, rm.room_number, res.booking_code')
            ->join('pms_fnb_outlets outl', 'outl.id = o.outlet_id', 'left')
            ->join('pms_fnb_tables tbl', 'tbl.id = o.table_id', 'left')
            ->join('pms_rooms rm', 'rm.id = o.room_id', 'left')
            ->join('pms_reservations res', 'res.id = o.reservation_id', 'left')
            ->where('o.deleted_at', null)
            ->where('o.payment_status !=', 'Void')
            ->whereIn('o.kitchen_status', $statuses);

        if ($showServed) {
            $qb->where('o.order_date', $businessDate);
        }
        if ($outletId > 0) {
            $qb->where('o.outlet_id', $outletId);
        }

        $orders = $qb->orderBy("FIELD(o.kitchen_status, 'Pending', 'Preparing', 'Ready', 'Served')", '', false)
            ->orderBy('o.created_at', 'ASC')
            ->get()->getResultArray();

        $orderIds     = array_map(fn($r) => (int) $r['id'], $orders);
        $itemsByOrder = [];
        if (! empty($orderIds)) {
            $iqb = $db->table('pms_fnb_order_items')->whereIn('order_id', $orderIds);
            if ($station !== '') {
                $iqb->where('kitchen_station', $station);
            }
            $allItems = $iqb->orderBy('id', 'ASC')->get()->getResultArray();
            foreach ($allItems as $it) {
                $itemsByOrder[(int) $it['order_id']][] = $it;
            }
        }

        // If filtered by station, keep only orders having at least one item in that station
        if ($station !== '') {
            $orders = array_values(array_filter($orders, fn($o) => ! empty($itemsByOrder[(int) $o['id']])));
        }

        // KPI counts across all active orders + served today
        $kpiRows = $db->table('pms_fnb_orders')
            ->select('kitchen_status, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->where('payment_status !=', 'Void')
            ->groupStart()
                ->whereIn('kitchen_status', ['Pending', 'Preparing', 'Ready'])
                ->orGroupStart()
                    ->where('kitchen_status', 'Served')
                    ->where('order_date', $businessDate)
                ->groupEnd()
            ->groupEnd()
            ->groupBy('kitchen_status')
            ->get()->getResultArray();

        $kpi = ['Pending' => 0, 'Preparing' => 0, 'Ready' => 0, 'Served' => 0];
        foreach ($kpiRows as $kr) {
            $st = (string) $kr['kitchen_status'];
            if (isset($kpi[$st])) {
                $kpi[$st] = (int) $kr['cnt'];
            }
        }

        $this->viewData['title']          = ld('App.fnb_kds_title');
        $this->viewData['orders']         = $orders;
        $this->viewData['items_by_order'] = $itemsByOrder;
        $this->viewData['outlets']        = $this->outletModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $this->viewData['stations']       = $this->getDynamicStations();
        $this->viewData['kpi']            = $kpi;
        $this->viewData['outlet_filter']  = $outletId;
        $this->viewData['station_filter'] = $station;
        $this->viewData['show_served']    = $showServed;
        $this->viewData['business_date']  = $businessDate;

        return view('fnb/kitchen_display', $this->viewData);
    }

    public function updateOrderStatus(int $id)
    {
        $order = $this->orderModel->find($id);
        if (! $order) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }

        $newStatus = trim((string) $this->request->getPost('kitchen_status'));
        $allowed   = ['Pending', 'Preparing', 'Ready', 'Served', 'Cancelled'];
        if (! in_array($newStatus, $allowed, true)) {
            return redirect()->back()->with('error', ld('App.invalid_status'));
        }

        $db  = \Config\Database::connect();
        $now = $this->getBusinessTimestamp();

        $db->transStart();
        $this->orderModel->update($id, ['kitchen_status' => $newStatus]);
        $db->table('pms_fnb_order_items')
            ->where('order_id', $id)
            ->where('kitchen_status !=', 'Cancelled')
            ->update([
                'kitchen_status' => $newStatus,
                'updated_at'     => $now,
            ]);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', ld('App.fnb_err_save_failed'));
        }

        return redirect()->back()->with('success', ld('App.fnb_msg_kds_updated') . ' (' . $order['order_no'] . ' → ' . $newStatus . ')');
    }

    public function updateItemStatus(int $id)
    {
        $item = $this->orderItemModel->find($id);
        if (! $item) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }

        $newStatus = trim((string) $this->request->getPost('kitchen_status'));
        $allowed   = ['Pending', 'Preparing', 'Ready', 'Served', 'Cancelled'];
        if (! in_array($newStatus, $allowed, true)) {
            return redirect()->back()->with('error', ld('App.invalid_status'));
        }

        $db      = \Config\Database::connect();
        $orderId = (int) $item['order_id'];

        $db->transStart();
        $this->orderItemModel->update($id, ['kitchen_status' => $newStatus]);

        // Recompute parent order kitchen_status from sibling active items
        $siblings = $this->orderItemModel->where('order_id', $orderId)->findAll();
        $active   = array_values(array_filter($siblings, fn($s) => $s['kitchen_status'] !== 'Cancelled'));

        if (empty($active)) {
            $parentStatus = 'Cancelled';
        } else {
            $statuses = array_unique(array_map(fn($s) => $s['kitchen_status'], $active));
            if (count($statuses) === 1 && $statuses[0] === 'Served') {
                $parentStatus = 'Served';
            } elseif (empty(array_diff($statuses, ['Ready', 'Served']))) {
                $parentStatus = 'Ready';
            } elseif (in_array('Preparing', $statuses, true) || in_array('Ready', $statuses, true) || in_array('Served', $statuses, true)) {
                $parentStatus = 'Preparing';
            } else {
                $parentStatus = 'Pending';
            }
        }

        $this->orderModel->update($orderId, ['kitchen_status' => $parentStatus]);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', ld('App.fnb_err_save_failed'));
        }

        return redirect()->back()->with('success', ld('App.fnb_msg_kds_updated') . ' (' . $item['item_name'] . ' → ' . $newStatus . ')');
    }

    // =========================================================================
    // 2. KITCHEN QUEUE / ANTRIAN MASAK (fnb/kitchen-queue)
    // =========================================================================
    public function kitchenQueue()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();
        $outletId     = (int) ($this->request->getGet('outlet_id') ?: 0);
        $station      = trim((string) ($this->request->getGet('station') ?: ''));
        $statusFilter = trim((string) ($this->request->getGet('status') ?: 'active'));

        $qb = $db->table('pms_fnb_order_items oi')
            ->select('oi.*, o.order_no, o.order_date, o.order_type, o.customer_name, o.created_at AS order_time, outl.name AS outlet_name, tbl.table_no, rm.room_number')
            ->join('pms_fnb_orders o', 'o.id = oi.order_id', 'inner')
            ->join('pms_fnb_outlets outl', 'outl.id = o.outlet_id', 'left')
            ->join('pms_fnb_tables tbl', 'tbl.id = o.table_id', 'left')
            ->join('pms_rooms rm', 'rm.id = o.room_id', 'left')
            ->where('o.deleted_at', null)
            ->where('o.payment_status !=', 'Void');

        if ($outletId > 0) {
            $qb->where('o.outlet_id', $outletId);
        }
        if ($station !== '') {
            $qb->where('oi.kitchen_station', $station);
        }
        if ($statusFilter === 'active') {
            $qb->whereIn('oi.kitchen_status', ['Pending', 'Preparing', 'Ready']);
        } elseif ($statusFilter !== 'all') {
            $qb->where('oi.kitchen_status', $statusFilter);
            if ($statusFilter === 'Served') {
                $qb->where('o.order_date', $businessDate);
            }
        }

        $queue = $qb->orderBy("FIELD(oi.kitchen_status, 'Pending', 'Preparing', 'Ready', 'Served', 'Cancelled')", '', false)
            ->orderBy('oi.created_at', 'ASC')
            ->limit(200)
            ->get()->getResultArray();

        // Station summary counts (active tickets per station)
        $stationSummary = $db->table('pms_fnb_order_items oi')
            ->select('oi.kitchen_station, oi.kitchen_status, SUM(oi.qty) AS total_qty, COUNT(*) AS tickets')
            ->join('pms_fnb_orders o', 'o.id = oi.order_id', 'inner')
            ->where('o.deleted_at', null)
            ->where('o.payment_status !=', 'Void')
            ->whereIn('oi.kitchen_status', ['Pending', 'Preparing', 'Ready'])
            ->groupBy('oi.kitchen_station, oi.kitchen_status')
            ->get()->getResultArray();

        $byStation = [];
        foreach ($stationSummary as $ss) {
            $st = $ss['kitchen_station'] ?: 'Hot Kitchen';
            if (! isset($byStation[$st])) {
                $byStation[$st] = ['Pending' => 0, 'Preparing' => 0, 'Ready' => 0, 'qty' => 0];
            }
            $byStation[$st][$ss['kitchen_status']] = (int) $ss['tickets'];
            $byStation[$st]['qty'] += (int) $ss['total_qty'];
        }

        $this->viewData['title']          = ld('App.fnb_queue_title');
        $this->viewData['queue']          = $queue;
        $this->viewData['by_station']     = $byStation;
        $this->viewData['outlets']        = $this->outletModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $this->viewData['stations']       = $this->getDynamicStations();
        $this->viewData['outlet_filter']  = $outletId;
        $this->viewData['station_filter'] = $station;
        $this->viewData['status_filter']  = $statusFilter;

        return view('fnb/kitchen_queue', $this->viewData);
    }

    // =========================================================================
    // 3. DAILY PREP LIST / MISE EN PLACE (fnb/prep-list)
    // =========================================================================
    public function prepList()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();
        $prepDate     = trim((string) ($this->request->getGet('date') ?: $businessDate));
        $outletId     = (int) ($this->request->getGet('outlet_id') ?: 0);
        $station      = trim((string) ($this->request->getGet('station') ?: ''));

        $qb = $db->table('pms_fnb_prep_lists pl')
            ->select('pl.*, outl.name AS outlet_name, ing.name AS ingredient_name, ing.code AS ingredient_code, ing.current_stock AS ingredient_stock, ing.unit AS ingredient_unit, u.full_name AS assigned_name')
            ->join('pms_fnb_outlets outl', 'outl.id = pl.outlet_id', 'left')
            ->join('pms_fnb_ingredients ing', 'ing.id = pl.ingredient_id', 'left')
            ->join('pms_users u', 'u.id = pl.assigned_to', 'left')
            ->where('pl.deleted_at', null)
            ->where('pl.prep_date', $prepDate);

        if ($outletId > 0) {
            $qb->where('pl.outlet_id', $outletId);
        }
        if ($station !== '') {
            $qb->where('pl.station', $station);
        }

        $preps = $qb->orderBy("FIELD(pl.status, 'Pending', 'In Progress', 'Done')", '', false)
            ->orderBy('pl.station', 'ASC')
            ->orderBy('pl.id', 'DESC')
            ->get()->getResultArray();

        $kpi = ['total' => count($preps), 'pending' => 0, 'in_progress' => 0, 'done' => 0];
        foreach ($preps as $p) {
            if ($p['status'] === 'Pending') $kpi['pending']++;
            elseif ($p['status'] === 'In Progress') $kpi['in_progress']++;
            elseif ($p['status'] === 'Done') $kpi['done']++;
        }

        $this->viewData['title']          = ld('App.fnb_prep_title');
        $this->viewData['preps']          = $preps;
        $this->viewData['kpi']            = $kpi;
        $this->viewData['prep_date']      = $prepDate;
        $this->viewData['business_date']  = $businessDate;
        $this->viewData['outlets']        = $this->outletModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $this->viewData['ingredients']    = $this->ingModel->orderBy('name', 'ASC')->findAll();
        $this->viewData['staff']          = $this->getActiveStaff();
        $this->viewData['stations']       = $this->getDynamicStations();
        $this->viewData['outlet_filter']  = $outletId;
        $this->viewData['station_filter'] = $station;

        return view('fnb/prep_list', $this->viewData);
    }

    public function storePrep()
    {
        $itemName = trim((string) $this->request->getPost('item_name'));
        if ($itemName === '') {
            return redirect()->back()->with('error', ld('App.fnb_err_required_fields'));
        }

        $prepDate     = trim((string) ($this->request->getPost('prep_date') ?: $this->getBusinessDate()));
        $outletId     = (int) ($this->request->getPost('outlet_id') ?: 0);
        $station      = trim((string) ($this->request->getPost('station') ?: 'Hot Kitchen'));
        $ingredientId = (int) ($this->request->getPost('ingredient_id') ?: 0);
        $targetQty    = max(0.01, (float) ($this->request->getPost('target_qty') ?: 1));
        $unit         = trim((string) ($this->request->getPost('unit') ?: 'portion'));
        $assignedTo   = (int) ($this->request->getPost('assigned_to') ?: 0);
        $notes        = trim((string) ($this->request->getPost('notes') ?: ''));

        $this->prepModel->insert([
            'prep_date'     => $prepDate,
            'outlet_id'     => $outletId > 0 ? $outletId : null,
            'station'       => $station,
            'item_name'     => $itemName,
            'ingredient_id' => $ingredientId > 0 ? $ingredientId : null,
            'target_qty'    => $targetQty,
            'completed_qty' => 0,
            'unit'          => $unit,
            'assigned_to'   => $assignedTo > 0 ? $assignedTo : null,
            'status'        => 'Pending',
            'notes'         => $notes !== '' ? $notes : null,
        ]);

        return redirect()->to('fnb/prep-list?date=' . urlencode($prepDate))->with('success', ld('App.fnb_msg_prep_saved'));
    }

    public function updatePrepStatus(int $id)
    {
        $prep = $this->prepModel->find($id);
        if (! $prep) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }

        $status       = trim((string) $this->request->getPost('status'));
        $completedQty = $this->request->getPost('completed_qty');

        if (! in_array($status, ['Pending', 'In Progress', 'Done'], true)) {
            $status = $prep['status'];
        }

        $qtyVal = $completedQty !== null && $completedQty !== ''
            ? max(0.0, (float) $completedQty)
            : ($status === 'Done' ? (float) $prep['target_qty'] : (float) $prep['completed_qty']);

        $this->prepModel->update($id, [
            'status'        => $status,
            'completed_qty' => $qtyVal,
        ]);

        return redirect()->back()->with('success', ld('App.fnb_msg_prep_updated'));
    }

    public function deletePrep(int $id)
    {
        $prep = $this->prepModel->find($id);
        if (! $prep) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->prepModel->delete($id);
        return redirect()->back()->with('success', ld('App.msg_deleted'));
    }

    // =========================================================================
    // 4. KITCHEN REQUISITION / PERMINTAAN BAHAN (fnb/kitchen-requisition)
    // =========================================================================
    public function kitchenRequisition()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();
        $statusFilter = trim((string) ($this->request->getGet('status') ?: ''));
        $outletId     = (int) ($this->request->getGet('outlet_id') ?: 0);

        $qb = $db->table('pms_fnb_requisitions rq')
            ->select('rq.*, outl.name AS outlet_name, u1.full_name AS requester_name, u2.full_name AS approver_name')
            ->join('pms_fnb_outlets outl', 'outl.id = rq.outlet_id', 'left')
            ->join('pms_users u1', 'u1.id = rq.requested_by', 'left')
            ->join('pms_users u2', 'u2.id = rq.approved_by', 'left')
            ->where('rq.deleted_at', null);

        if ($statusFilter !== '') {
            $qb->where('rq.status', $statusFilter);
        }
        if ($outletId > 0) {
            $qb->where('rq.outlet_id', $outletId);
        }

        $reqs = $qb->orderBy('rq.id', 'DESC')->limit(100)->get()->getResultArray();

        $reqIds     = array_map(fn($r) => (int) $r['id'], $reqs);
        $itemsByReq = [];
        if (! empty($reqIds)) {
            $rItems = $db->table('pms_fnb_requisition_items ri')
                ->select('ri.*, ing.code AS ingredient_code, ing.name AS ingredient_name, ing.current_stock')
                ->join('pms_fnb_ingredients ing', 'ing.id = ri.ingredient_id', 'left')
                ->whereIn('ri.requisition_id', $reqIds)
                ->orderBy('ri.id', 'ASC')
                ->get()->getResultArray();
            foreach ($rItems as $ri) {
                $itemsByReq[(int) $ri['requisition_id']][] = $ri;
            }
        }

        $kpi = ['total' => count($reqs), 'requested' => 0, 'approved' => 0, 'issued' => 0, 'total_cost' => 0.0];
        foreach ($reqs as $r) {
            if ($r['status'] === 'Requested') $kpi['requested']++;
            elseif ($r['status'] === 'Approved') $kpi['approved']++;
            elseif ($r['status'] === 'Issued') {
                $kpi['issued']++;
                $kpi['total_cost'] += (float) $r['total_cost'];
            }
        }

        $this->viewData['title']         = ld('App.fnb_req_title');
        $this->viewData['requisitions']  = $reqs;
        $this->viewData['items_by_req']  = $itemsByReq;
        $this->viewData['kpi']           = $kpi;
        $this->viewData['outlets']       = $this->outletModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $this->viewData['ingredients']   = $this->ingModel->orderBy('name', 'ASC')->findAll();
        $this->viewData['status_filter'] = $statusFilter;
        $this->viewData['outlet_filter'] = $outletId;
        $this->viewData['business_date'] = $businessDate;

        return view('fnb/kitchen_requisition', $this->viewData);
    }

    public function storeRequisition()
    {
        $outletId = (int) ($this->request->getPost('outlet_id') ?: 0);
        $reqDate  = trim((string) ($this->request->getPost('req_date') ?: $this->getBusinessDate()));
        $notes    = trim((string) ($this->request->getPost('notes') ?: ''));
        $ingIds   = (array) ($this->request->getPost('ingredient_id') ?? []);
        $qtys     = (array) ($this->request->getPost('qty_requested') ?? []);
        $itemNote = (array) ($this->request->getPost('item_notes') ?? []);

        $lines = [];
        foreach ($ingIds as $idx => $iid) {
            $iid = (int) $iid;
            $q   = (float) ($qtys[$idx] ?? 0);
            if ($iid > 0 && $q > 0) {
                $ing = $this->ingModel->find($iid);
                if ($ing) {
                    $uCost   = (float) $ing['unit_cost'];
                    $lines[] = [
                        'ingredient_id' => $iid,
                        'qty_requested' => $q,
                        'unit'          => (string) $ing['unit'],
                        'unit_cost'     => $uCost,
                        'line_cost'     => round($q * $uCost, 2),
                        'notes'         => trim((string) ($itemNote[$idx] ?? '')) ?: null,
                    ];
                }
            }
        }

        if (empty($lines)) {
            return redirect()->back()->with('error', ld('App.fnb_err_req_empty'));
        }

        $db     = \Config\Database::connect();
        $userId = (int) (session('user_id') ?: 1);
        $prefix = 'KREQ-' . str_replace('-', '', $reqDate) . '-';
        $count  = $db->table('pms_fnb_requisitions')->like('req_no', $prefix, 'after')->countAllResults();
        $reqNo  = $prefix . str_pad((string) ($count + 1), 3, '0', STR_PAD_LEFT);

        $totalCost = array_sum(array_column($lines, 'line_cost'));

        $db->transStart();
        $reqId = $this->reqModel->insert([
            'req_no'       => $reqNo,
            'outlet_id'    => $outletId > 0 ? $outletId : null,
            'req_date'     => $reqDate,
            'requested_by' => $userId,
            'status'       => 'Requested',
            'total_cost'   => $totalCost,
            'notes'        => $notes !== '' ? $notes : null,
        ]);

        foreach ($lines as $ln) {
            $ln['requisition_id'] = $reqId;
            $ln['qty_issued']     = 0;
            $this->reqItemModel->insert($ln);
        }
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', ld('App.fnb_err_save_failed'));
        }

        return redirect()->to('fnb/kitchen-requisition')->with('success', ld('App.fnb_msg_req_saved') . ' (' . $reqNo . ')');
    }

    public function updateRequisitionStatus(int $id)
    {
        $req = $this->reqModel->find($id);
        if (! $req) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }

        $newStatus = trim((string) $this->request->getPost('status'));
        if (! in_array($newStatus, ['Approved', 'Issued', 'Rejected'], true)) {
            return redirect()->back()->with('error', ld('App.invalid_status'));
        }

        if ($req['status'] === 'Issued' || $req['status'] === 'Rejected') {
            return redirect()->back()->with('error', ld('App.fnb_err_req_finalized'));
        }

        $db     = \Config\Database::connect();
        $userId = (int) (session('user_id') ?: 1);
        $now    = $this->getBusinessTimestamp();

        $db->transStart();

        $updateData = ['status' => $newStatus];
        if (in_array($newStatus, ['Approved', 'Issued'], true)) {
            $updateData['approved_by'] = $userId;
        }
        $this->reqModel->update($id, $updateData);

        // When Issued -> deduct stock from pms_fnb_ingredients & record REQUISITION movement
        if ($newStatus === 'Issued') {
            $items = $this->reqItemModel->where('requisition_id', $id)->findAll();
            foreach ($items as $it) {
                $ing = $this->ingModel->find((int) $it['ingredient_id']);
                if (! $ing) {
                    continue;
                }
                $qtyOut      = (float) $it['qty_requested'];
                $stockBefore = (float) $ing['current_stock'];
                $stockAfter  = max(0.0, round($stockBefore - $qtyOut, 3));

                $this->ingModel->update((int) $ing['id'], ['current_stock' => $stockAfter]);
                $this->reqItemModel->update((int) $it['id'], ['qty_issued' => $qtyOut]);

                $this->moveModel->insert([
                    'ingredient_id'  => (int) $ing['id'],
                    'movement_type'  => 'REQUISITION',
                    'qty'            => -$qtyOut,
                    'stock_before'   => $stockBefore,
                    'stock_after'    => $stockAfter,
                    'unit_cost'      => (float) $it['unit_cost'],
                    'reference_type' => 'FNB_REQ',
                    'reference_id'   => $id,
                    'reference_no'   => $req['req_no'],
                    'notes'          => 'Kitchen Requisition Issued (' . $req['req_no'] . ')',
                    'moved_by'       => $userId,
                    'moved_at'       => $now,
                ]);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', ld('App.fnb_err_save_failed'));
        }

        return redirect()->back()->with('success', ld('App.fnb_msg_req_updated') . ' (' . $req['req_no'] . ' → ' . $newStatus . ')');
    }

    public function deleteRequisition(int $id)
    {
        $req = $this->reqModel->find($id);
        if (! $req) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        if ($req['status'] === 'Issued') {
            return redirect()->back()->with('error', ld('App.fnb_err_req_finalized'));
        }
        $this->reqModel->delete($id);
        return redirect()->back()->with('success', ld('App.msg_deleted'));
    }
}
