<?php

namespace App\Controllers\Fnb;

use App\Controllers\BaseController;
use App\Models\FnbIngredientModel;
use App\Models\FnbOutletModel;
use App\Models\FnbStockMovementModel;
use App\Models\FnbWasteLogModel;
use App\Models\JournalEntryModel;

class StockController extends BaseController
{
    protected FnbIngredientModel $ingModel;
    protected FnbStockMovementModel $moveModel;
    protected FnbWasteLogModel $wasteModel;
    protected FnbOutletModel $outletModel;

    public function __construct()
    {
        $this->ingModel    = new FnbIngredientModel();
        $this->moveModel   = new FnbStockMovementModel();
        $this->wasteModel  = new FnbWasteLogModel();
        $this->outletModel = new FnbOutletModel();
    }

    // =========================================================================
    // 1. F&B STOCK LIST (fnb/stock-list)
    // =========================================================================
    public function stockList()
    {
        $db      = \Config\Database::connect();
        $search  = trim((string) ($this->request->getGet('q') ?: ''));
        $cat     = trim((string) ($this->request->getGet('category') ?: ''));
        $lowOnly = (int) ($this->request->getGet('low_only') ?: 0) === 1;

        $qb = $db->table('pms_fnb_ingredients')->where('deleted_at', null);
        if ($search !== '') {
            $qb->groupStart()->like('code', $search)->orLike('name', $search)->orLike('storage_location', $search)->groupEnd();
        }
        if ($cat !== '') {
            $qb->where('category', $cat);
        }
        if ($lowOnly) {
            $qb->where('current_stock <= min_stock', null, false);
        }

        $items = $qb->orderBy('name', 'ASC')->get()->getResultArray();

        $all = $this->ingModel->findAll();
        $kpi = ['sku' => count($all), 'low_stock' => 0, 'valuation' => 0.0, 'categories' => []];
        $cats = [];
        foreach ($all as $a) {
            $c = trim((string) ($a['category'] ?? ''));
            if ($c !== '') $cats[$c] = true;
            if ((float) $a['current_stock'] <= (float) $a['min_stock']) $kpi['low_stock']++;
            $kpi['valuation'] += (float) $a['current_stock'] * (float) $a['unit_cost'];
        }
        ksort($cats);

        $this->viewData['title']      = ld('App.fnb_stock_title');
        $this->viewData['items']      = $items;
        $this->viewData['kpi']        = $kpi;
        $this->viewData['categories'] = array_keys($cats);
        $this->viewData['search']     = $search;
        $this->viewData['cat_filter'] = $cat;
        $this->viewData['low_only']   = $lowOnly;

        return view('fnb/stock_list', $this->viewData);
    }

    public function storeIngredient()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        if ($code === '' || $name === '') {
            return redirect()->back()->with('error', ld('App.hk_err_code_name_required'));
        }
        if ($this->ingModel->where('code', $code)->first()) {
            return redirect()->back()->with('error', ld('App.hk_err_duplicate_code'));
        }

        $stock = max(0, (float) $this->request->getPost('current_stock'));
        $cost  = max(0, (float) $this->request->getPost('unit_cost'));

        $id = $this->ingModel->insert([
            'code'             => $code,
            'name'             => $name,
            'category'         => trim((string) $this->request->getPost('category')) ?: 'Dry Goods',
            'unit'             => trim((string) $this->request->getPost('unit')) ?: 'kg',
            'current_stock'    => $stock,
            'min_stock'        => max(0, (float) $this->request->getPost('min_stock')),
            'par_stock'        => max(0, (float) $this->request->getPost('par_stock')),
            'unit_cost'        => $cost,
            'storage_location' => trim((string) $this->request->getPost('storage_location')) ?: null,
            'is_active'        => 1,
        ]);

        if ($stock > 0 && $id) {
            $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
            $this->moveModel->insert([
                'ingredient_id'  => (int) $id,
                'movement_type'  => 'IN',
                'qty'            => $stock,
                'stock_before'   => 0,
                'stock_after'    => $stock,
                'unit_cost'      => $cost,
                'reference_type' => 'OPENING',
                'reference_no'   => 'OPENING',
                'notes'          => 'Initial opening stock',
                'moved_by'       => $uid,
                'moved_at'       => $this->getBusinessTimestamp(),
            ]);
        }

        return redirect()->to(base_url('fnb/stock-list'))->with('success', ld('App.fnb_ing_saved'));
    }

    public function updateIngredient(int $id)
    {
        $row = $this->ingModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', ld('App.hk_err_code_name_required'));
        }

        $this->ingModel->update($id, [
            'name'             => $name,
            'category'         => trim((string) $this->request->getPost('category')) ?: $row['category'],
            'unit'             => trim((string) $this->request->getPost('unit')) ?: $row['unit'],
            'min_stock'        => max(0, (float) $this->request->getPost('min_stock')),
            'par_stock'        => max(0, (float) $this->request->getPost('par_stock')),
            'unit_cost'        => max(0, (float) $this->request->getPost('unit_cost')),
            'storage_location' => trim((string) $this->request->getPost('storage_location')) ?: null,
        ]);

        return redirect()->to(base_url('fnb/stock-list'))->with('success', ld('App.fnb_ing_updated'));
    }

    public function deleteIngredient(int $id)
    {
        if (! $this->ingModel->find($id)) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->ingModel->delete($id);
        return redirect()->to(base_url('fnb/stock-list'))->with('success', ld('App.fnb_ing_deleted'));
    }

    // =========================================================================
    // 2. STOCK MOVEMENTS (fnb/stock-movement)
    // =========================================================================
    public function stockMovement()
    {
        $db   = \Config\Database::connect();
        $type = trim((string) ($this->request->getGet('type') ?: ''));
        $ingId = trim((string) ($this->request->getGet('ingredient_id') ?: ''));
        $date = trim((string) ($this->request->getGet('date') ?: ''));

        $qb = $db->table('pms_fnb_stock_movements m')
            ->select('m.*, i.code AS ing_code, i.name AS ing_name, i.unit, u.full_name AS moved_by_name')
            ->join('pms_fnb_ingredients i', 'i.id = m.ingredient_id')
            ->join('pms_users u', 'u.id = m.moved_by', 'left')
            ->where('m.deleted_at', null);

        if ($type !== '') {
            $qb->where('m.movement_type', $type);
        }
        if ($ingId !== '') {
            $qb->where('m.ingredient_id', (int) $ingId);
        }
        if ($date !== '') {
            $qb->where('DATE(m.moved_at)', $date);
        }

        $movements = $qb->orderBy('m.id', 'DESC')->limit(250)->get()->getResultArray();

        $this->viewData['title']       = ld('App.fnb_movement_title');
        $this->viewData['movements']   = $movements;
        $this->viewData['ingredients'] = $this->ingModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $this->viewData['type_filter'] = $type;
        $this->viewData['ing_filter']  = $ingId;
        $this->viewData['date_filter'] = $date;

        return view('fnb/stock_movement', $this->viewData);
    }

    public function storeMovement()
    {
        $ingId = (int) $this->request->getPost('ingredient_id');
        $type  = strtoupper(trim((string) $this->request->getPost('movement_type')));
        $qty   = (float) $this->request->getPost('qty');
        $refNo = trim((string) $this->request->getPost('reference_no')) ?: null;
        $notes = trim((string) $this->request->getPost('notes')) ?: null;

        $ing = $this->ingModel->find($ingId);
        if (! $ing) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        if (! in_array($type, ['IN', 'OUT', 'ADJUST'], true)) {
            return redirect()->back()->with('error', ld('App.invalid_request'));
        }
        if ($type !== 'ADJUST' && $qty <= 0) {
            return redirect()->back()->with('error', ld('App.hk_err_qty_positive'));
        }

        $before = (float) $ing['current_stock'];
        if ($type === 'IN') {
            $after = round($before + $qty, 3);
        } elseif ($type === 'OUT') {
            if ($qty > $before) {
                return redirect()->back()->with('error', ld('App.hk_err_insufficient_stock'));
            }
            $after = round($before - $qty, 3);
        } else {
            $after = max(0, round($qty, 3));
            $qty   = round($after - $before, 3);
        }

        $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $db  = \Config\Database::connect();
        $db->transStart();
        $this->ingModel->update($ingId, ['current_stock' => $after]);
        $this->moveModel->insert([
            'ingredient_id'  => $ingId,
            'movement_type'  => $type,
            'qty'            => $qty,
            'stock_before'   => $before,
            'stock_after'    => $after,
            'unit_cost'      => (float) $ing['unit_cost'],
            'reference_type' => 'MANUAL',
            'reference_no'   => $refNo,
            'notes'          => $notes,
            'moved_by'       => $uid,
            'moved_at'       => $this->getBusinessTimestamp(),
        ]);
        $db->transComplete();

        return redirect()->back()->with('success', ld('App.hk_stock_moved_ok'));
    }

    // =========================================================================
    // 3. WASTE & SPOILAGE LOG (fnb/waste-log)
    // =========================================================================
    public function wasteLog()
    {
        $db     = \Config\Database::connect();
        $reason = trim((string) ($this->request->getGet('reason') ?: ''));
        $date   = trim((string) ($this->request->getGet('date') ?: ''));

        $qb = $db->table('pms_fnb_waste_logs w')
            ->select('w.*, i.code AS ing_code, i.name AS ing_name, o.name AS outlet_name, u.full_name AS logged_by_name')
            ->join('pms_fnb_ingredients i', 'i.id = w.ingredient_id')
            ->join('pms_fnb_outlets o', 'o.id = w.outlet_id', 'left')
            ->join('pms_users u', 'u.id = w.logged_by', 'left')
            ->where('w.deleted_at', null);

        if ($reason !== '') {
            $qb->where('w.reason', $reason);
        }
        if ($date !== '') {
            $qb->where('w.waste_date', $date);
        }

        $logs = $qb->orderBy('w.id', 'DESC')->limit(200)->get()->getResultArray();

        $today = $this->getBusinessDate();
        $month = substr($today, 0, 7);
        $kpi = [
            'today_cost' => (float) ($db->table('pms_fnb_waste_logs')->selectSum('total_cost')->where('deleted_at', null)->where('waste_date', $today)->get()->getRowArray()['total_cost'] ?? 0),
            'mtd_cost'   => (float) ($db->table('pms_fnb_waste_logs')->selectSum('total_cost')->where('deleted_at', null)->like('waste_date', $month, 'after')->get()->getRowArray()['total_cost'] ?? 0),
            'total_logs' => (int) $db->table('pms_fnb_waste_logs')->where('deleted_at', null)->countAllResults(),
        ];

        $this->viewData['title']         = ld('App.fnb_waste_title');
        $this->viewData['logs']          = $logs;
        $this->viewData['kpi']           = $kpi;
        $this->viewData['ingredients']   = $this->ingModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $this->viewData['outlets']       = $this->outletModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $this->viewData['business_date'] = $today;
        $this->viewData['reason_filter'] = $reason;
        $this->viewData['date_filter']   = $date;

        return view('fnb/waste_log', $this->viewData);
    }

    public function storeWaste()
    {
        $ingId    = (int) $this->request->getPost('ingredient_id');
        $outletId = (int) $this->request->getPost('outlet_id') ?: null;
        $qty      = (float) $this->request->getPost('qty');
        $reason   = trim((string) $this->request->getPost('reason')) ?: 'Spoiled';
        $wDate    = trim((string) $this->request->getPost('waste_date')) ?: $this->getBusinessDate();
        $notes    = trim((string) $this->request->getPost('notes')) ?: null;

        $ing = $this->ingModel->find($ingId);
        if (! $ing || $qty <= 0) {
            return redirect()->back()->with('error', ld('App.hk_err_qty_positive'));
        }
        if (! in_array($reason, ['Expired', 'Spoiled', 'Kitchen Error', 'Damaged', 'Spillage', 'Other'], true)) {
            $reason = 'Spoiled';
        }

        $db      = \Config\Database::connect();
        $uid     = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $before  = (float) $ing['current_stock'];
        $after   = max(0, round($before - $qty, 3));
        $cost    = (float) $ing['unit_cost'];
        $totCost = round($qty * $cost, 2);

        $prefix  = 'WST-' . date('Ymd') . '-';
        $seq     = (int) $db->table('pms_fnb_waste_logs')->like('waste_no', $prefix, 'after')->countAllResults() + 1;
        $wasteNo = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

        $db->transStart();

        $wasteId = (int) $this->wasteModel->insert([
            'waste_no'      => $wasteNo,
            'waste_date'    => $wDate,
            'outlet_id'     => $outletId,
            'ingredient_id' => $ingId,
            'qty'           => $qty,
            'unit'          => $ing['unit'] ?: 'kg',
            'unit_cost'     => $cost,
            'total_cost'    => $totCost,
            'reason'        => $reason,
            'notes'         => $notes,
            'logged_by'     => $uid,
        ]);

        $this->ingModel->update($ingId, ['current_stock' => $after]);

        $this->moveModel->insert([
            'ingredient_id'  => $ingId,
            'movement_type'  => 'WASTE',
            'qty'            => $qty,
            'stock_before'   => $before,
            'stock_after'    => $after,
            'unit_cost'      => $cost,
            'reference_type' => 'WASTE',
            'reference_id'   => $wasteId,
            'reference_no'   => $wasteNo,
            'notes'          => $reason . ($notes ? ' — ' . $notes : ''),
            'moved_by'       => $uid,
            'moved_at'       => $this->getBusinessTimestamp(),
        ]);

        // Auto-Journal F&B Waste Cost (USALI Food/Bev Cost DR vs F&B Inventory CR — DRAFT)
        if ($totCost > 0) {
            $isBev  = stripos((string) $ing['category'], 'bev') !== false;
            $costCoa = JournalEntryModel::resolveCoaId($isBev ? ['51012', '51011', '51010'] : ['51011', '51010']);
            $invCoa  = JournalEntryModel::resolveCoaId($isBev ? ['11520', '11510'] : ['11510', '11520']);
            if ($costCoa && $invCoa) {
                $now   = $this->getBusinessTimestamp();
                $jDesc = 'F&B Waste [' . $wasteNo . '] ' . $ing['name'] . ' (' . $reason . ')';
                $db->table('pms_journal_entries')->insertBatch([
                    [
                        'audit_date'     => $wDate,
                        'coa_id'         => $costCoa,
                        'reference_id'   => $wasteId,
                        'reference_type' => 'FNB_WASTE',
                        'description'    => $jDesc,
                        'debit'          => $totCost,
                        'credit'         => 0.00,
                        'status'         => JournalEntryModel::STATUS_DRAFT,
                        'created_by'     => $uid,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ],
                    [
                        'audit_date'     => $wDate,
                        'coa_id'         => $invCoa,
                        'reference_id'   => $wasteId,
                        'reference_type' => 'FNB_WASTE',
                        'description'    => $jDesc,
                        'debit'          => 0.00,
                        'credit'         => $totCost,
                        'status'         => JournalEntryModel::STATUS_DRAFT,
                        'created_by'     => $uid,
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ],
                ]);
            }
        }

        $db->transComplete();

        return redirect()->to(base_url('fnb/waste-log'))->with('success', ld('App.fnb_waste_saved'));
    }
}
