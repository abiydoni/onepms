<?php

namespace App\Controllers\Fnb;

use App\Controllers\BaseController;
use App\Models\BranchModel;
use App\Models\CoaModel;
use App\Models\FnbCategoryModel;
use App\Models\FnbIngredientModel;
use App\Models\FnbMenuModel;
use App\Models\FnbOutletModel;
use App\Models\FnbRecipeModel;
use App\Models\TaxServiceModel;

class MenuController extends BaseController
{
    protected FnbOutletModel $outletModel;
    protected FnbCategoryModel $categoryModel;
    protected FnbMenuModel $menuModel;
    protected FnbRecipeModel $recipeModel;
    protected FnbIngredientModel $ingredientModel;

    public function __construct()
    {
        $this->outletModel     = new FnbOutletModel();
        $this->categoryModel   = new FnbCategoryModel();
        $this->menuModel       = new FnbMenuModel();
        $this->recipeModel     = new FnbRecipeModel();
        $this->ingredientModel = new FnbIngredientModel();
    }

    private function getRevenueCoas(): array
    {
        return (new CoaModel())
            ->where('category', 'REVENUE')
            ->where('is_header', 0)
            ->where('is_active', 1)
            ->orderBy('code', 'ASC')
            ->findAll();
    }

    private function getCashBankCoas(): array
    {
        return (new CoaModel())
            ->where('category', 'ASSET')
            ->where('is_header', 0)
            ->where('is_active', 1)
            ->orderBy('code', 'ASC')
            ->findAll();
    }

    // =========================================================================
    // 1. OUTLET LIST (fnb/outlet-list)
    // =========================================================================
    public function outletList()
    {
        $db = \Config\Database::connect();
        $outlets = $db->table('pms_fnb_outlets o')
            ->select('o.*, b.name AS branch_name, fc.code AS food_coa_code, fc.name AS food_coa_name,
                bc.code AS bev_coa_code, bc.name AS bev_coa_name, cc.code AS cash_coa_code, cc.name AS cash_coa_name,
                (SELECT COUNT(*) FROM pms_fnb_tables t WHERE t.outlet_id = o.id AND t.deleted_at IS NULL) AS table_count,
                (SELECT COUNT(*) FROM pms_fnb_menus m WHERE m.outlet_id = o.id AND m.deleted_at IS NULL) AS menu_count')
            ->join('pms_branches b', 'b.id = o.branch_id', 'left')
            ->join('pms_coa fc', 'fc.id = o.food_coa_id', 'left')
            ->join('pms_coa bc', 'bc.id = o.bev_coa_id', 'left')
            ->join('pms_coa cc', 'cc.id = o.cash_coa_id', 'left')
            ->where('o.deleted_at', null)
            ->orderBy('o.id', 'ASC')
            ->get()
            ->getResultArray();

        $this->viewData['title']        = ld('App.fnb_outlet_title');
        $this->viewData['outlets']      = $outlets;
        $this->viewData['branches']     = (new BranchModel())->where('is_active', 1)->orderBy('is_main', 'DESC')->findAll();
        $this->viewData['revenue_coas'] = $this->getRevenueCoas();
        $this->viewData['cash_coas']    = $this->getCashBankCoas();

        return view('fnb/outlet_list', $this->viewData);
    }

    public function storeOutlet()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        if ($code === '' || $name === '') {
            return redirect()->back()->with('error', ld('App.hk_err_code_name_required'));
        }
        if ($this->outletModel->where('code', $code)->first()) {
            return redirect()->back()->with('error', ld('App.hk_err_duplicate_code'));
        }

        $type = trim((string) $this->request->getPost('outlet_type')) ?: 'restaurant';
        if (! in_array($type, ['restaurant', 'lounge', 'bar', 'room_service', 'banquet', 'pool_bar'], true)) {
            $type = 'restaurant';
        }

        $this->outletModel->insert([
            'code'        => $code,
            'name'        => $name,
            'outlet_type' => $type,
            'branch_id'   => (int) $this->request->getPost('branch_id') ?: null,
            'food_coa_id' => (int) $this->request->getPost('food_coa_id') ?: null,
            'bev_coa_id'  => (int) $this->request->getPost('bev_coa_id') ?: null,
            'cash_coa_id' => (int) $this->request->getPost('cash_coa_id') ?: null,
            'open_time'   => trim((string) $this->request->getPost('open_time')) ?: null,
            'close_time'  => trim((string) $this->request->getPost('close_time')) ?: null,
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'is_active'   => 1,
        ]);

        return redirect()->to(base_url('fnb/outlet-list'))->with('success', ld('App.fnb_outlet_saved'));
    }

    public function updateOutlet(int $id)
    {
        $row = $this->outletModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', ld('App.hk_err_code_name_required'));
        }

        $this->outletModel->update($id, [
            'name'        => $name,
            'outlet_type' => trim((string) $this->request->getPost('outlet_type')) ?: $row['outlet_type'],
            'branch_id'   => (int) $this->request->getPost('branch_id') ?: null,
            'food_coa_id' => (int) $this->request->getPost('food_coa_id') ?: null,
            'bev_coa_id'  => (int) $this->request->getPost('bev_coa_id') ?: null,
            'cash_coa_id' => (int) $this->request->getPost('cash_coa_id') ?: null,
            'open_time'   => trim((string) $this->request->getPost('open_time')) ?: null,
            'close_time'  => trim((string) $this->request->getPost('close_time')) ?: null,
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'is_active'   => (int) ($this->request->getPost('is_active') ? 1 : 0),
        ]);

        return redirect()->to(base_url('fnb/outlet-list'))->with('success', ld('App.fnb_outlet_updated'));
    }

    public function deleteOutlet(int $id)
    {
        if (! $this->outletModel->find($id)) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->outletModel->delete($id);
        return redirect()->to(base_url('fnb/outlet-list'))->with('success', ld('App.fnb_outlet_deleted'));
    }

    // =========================================================================
    // 2. MENU CATEGORY (fnb/menu-category)
    // =========================================================================
    public function menuCategory()
    {
        $db = \Config\Database::connect();
        $categories = $db->table('pms_fnb_categories c')
            ->select('c.*, coa.code AS coa_code, coa.name AS coa_name,
                (SELECT COUNT(*) FROM pms_fnb_menus m WHERE m.category_id = c.id AND m.deleted_at IS NULL) AS menu_count')
            ->join('pms_coa coa', 'coa.id = c.coa_id', 'left')
            ->where('c.deleted_at', null)
            ->orderBy('c.sort_order', 'ASC')
            ->orderBy('c.id', 'ASC')
            ->get()
            ->getResultArray();

        $this->viewData['title']        = ld('App.fnb_category_title');
        $this->viewData['categories']   = $categories;
        $this->viewData['revenue_coas'] = $this->getRevenueCoas();

        return view('fnb/menu_category', $this->viewData);
    }

    public function storeCategory()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        if ($code === '' || $name === '') {
            return redirect()->back()->with('error', ld('App.hk_err_code_name_required'));
        }
        if ($this->categoryModel->where('code', $code)->first()) {
            return redirect()->back()->with('error', ld('App.hk_err_duplicate_code'));
        }

        $itemType = trim((string) $this->request->getPost('item_type')) ?: 'food';
        if (! in_array($itemType, ['food', 'beverage', 'other'], true)) {
            $itemType = 'food';
        }

        $this->categoryModel->insert([
            'code'       => $code,
            'name'       => $name,
            'item_type'  => $itemType,
            'coa_id'     => (int) $this->request->getPost('coa_id') ?: null,
            'sort_order' => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_active'  => 1,
        ]);

        return redirect()->to(base_url('fnb/menu-category'))->with('success', ld('App.fnb_category_saved'));
    }

    public function updateCategory(int $id)
    {
        $row = $this->categoryModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', ld('App.hk_err_code_name_required'));
        }

        $this->categoryModel->update($id, [
            'name'       => $name,
            'item_type'  => trim((string) $this->request->getPost('item_type')) ?: $row['item_type'],
            'coa_id'     => (int) $this->request->getPost('coa_id') ?: null,
            'sort_order' => (int) ($this->request->getPost('sort_order') ?: 0),
            'is_active'  => (int) ($this->request->getPost('is_active') ? 1 : 0),
        ]);

        return redirect()->to(base_url('fnb/menu-category'))->with('success', ld('App.fnb_category_updated'));
    }

    public function deleteCategory(int $id)
    {
        if (! $this->categoryModel->find($id)) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->categoryModel->delete($id);
        return redirect()->to(base_url('fnb/menu-category'))->with('success', ld('App.fnb_category_deleted'));
    }

    // =========================================================================
    // 3. MENU LIST (fnb/menu-list)
    // =========================================================================
    public function menuList()
    {
        $db = \Config\Database::connect();
        $filters = [
            'outlet_id'   => trim((string) ($this->request->getGet('outlet_id') ?: '')),
            'category_id' => trim((string) ($this->request->getGet('category_id') ?: '')),
            'item_type'   => trim((string) ($this->request->getGet('item_type') ?: '')),
            'q'           => trim((string) ($this->request->getGet('q') ?: '')),
        ];

        $qb = $db->table('pms_fnb_menus m')
            ->select('m.*, o.name AS outlet_name, c.name AS category_name, coa.code AS coa_code, coa.name AS coa_name,
                (SELECT COUNT(*) FROM pms_fnb_recipes rc WHERE rc.menu_id = m.id) AS recipe_count')
            ->join('pms_fnb_outlets o', 'o.id = m.outlet_id', 'left')
            ->join('pms_fnb_categories c', 'c.id = m.category_id', 'left')
            ->join('pms_coa coa', 'coa.id = m.coa_id', 'left')
            ->where('m.deleted_at', null);

        if ($filters['outlet_id'] !== '') {
            $qb->where('m.outlet_id', (int) $filters['outlet_id']);
        }
        if ($filters['category_id'] !== '') {
            $qb->where('m.category_id', (int) $filters['category_id']);
        }
        if ($filters['item_type'] !== '') {
            $qb->where('m.item_type', $filters['item_type']);
        }
        if ($filters['q'] !== '') {
            $qb->groupStart()
                ->like('m.code', $filters['q'])
                ->orLike('m.name', $filters['q'])
                ->orLike('m.kitchen_station', $filters['q'])
            ->groupEnd();
        }

        $menus = $qb->orderBy('c.sort_order', 'ASC')->orderBy('m.name', 'ASC')->get()->getResultArray();

        $allMenus = $this->menuModel->findAll();
        $kpi = ['total' => count($allMenus), 'food' => 0, 'beverage' => 0, 'unavailable' => 0];
        foreach ($allMenus as $am) {
            if ($am['item_type'] === 'food') $kpi['food']++;
            elseif ($am['item_type'] === 'beverage') $kpi['beverage']++;
            if ((int) ($am['is_available'] ?? 1) === 0) $kpi['unavailable']++;
        }

        // Dynamic distinct kitchen stations from DB
        $stationRows = $db->table('pms_fnb_menus')->select('DISTINCT kitchen_station', false)->where('deleted_at', null)->get()->getResultArray();
        $stations = array_values(array_unique(array_filter(array_merge(
            array_column($stationRows, 'kitchen_station'),
            ['Hot Kitchen', 'Cold Kitchen', 'Pastry', 'Bar']
        ))));

        $this->viewData['title']                = ld('App.fnb_menu_title');
        $this->viewData['menus']                = $menus;
        $this->viewData['kpi']                  = $kpi;
        $this->viewData['filters']              = $filters;
        $this->viewData['outlets']              = $this->outletModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $this->viewData['categories']           = $this->categoryModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $this->viewData['revenue_coas']         = $this->getRevenueCoas();
        $this->viewData['stations']             = $stations;
        $this->viewData['global_tax_inclusive'] = (new TaxServiceModel())->isGlobalTaxInclusive();

        return view('fnb/menu_list', $this->viewData);
    }

    public function storeMenu()
    {
        $code     = strtoupper(trim((string) $this->request->getPost('code')));
        $name     = trim((string) $this->request->getPost('name'));
        $outletId = (int) $this->request->getPost('outlet_id');
        if ($code === '' || $name === '' || $outletId <= 0) {
            return redirect()->back()->with('error', ld('App.fnb_err_required_fields'));
        }
        if ($this->menuModel->where('code', $code)->first()) {
            return redirect()->back()->with('error', ld('App.hk_err_duplicate_code'));
        }

        $catId    = (int) $this->request->getPost('category_id') ?: null;
        $catRow   = $catId ? $this->categoryModel->find($catId) : null;
        $itemType = trim((string) $this->request->getPost('item_type')) ?: ($catRow['item_type'] ?? 'food');
        $coaId    = (int) $this->request->getPost('coa_id') ?: (! empty($catRow['coa_id']) ? (int) $catRow['coa_id'] : null);

        $this->menuModel->insert([
            'code'             => $code,
            'name'             => $name,
            'outlet_id'        => $outletId,
            'category_id'      => $catId,
            'item_type'        => in_array($itemType, ['food', 'beverage', 'other'], true) ? $itemType : 'food',
            'kitchen_station'  => trim((string) $this->request->getPost('kitchen_station')) ?: ($itemType === 'beverage' ? 'Bar' : 'Hot Kitchen'),
            'selling_price'    => max(0, (float) $this->request->getPost('selling_price')),
            'cost_price'       => max(0, (float) $this->request->getPost('cost_price')),
            'coa_id'           => $coaId,
            'is_taxable'       => (int) ($this->request->getPost('is_taxable') ? 1 : 0),
            'is_serviceable'   => (int) ($this->request->getPost('is_serviceable') ? 1 : 0),
            'is_tax_inclusive' => (int) ($this->request->getPost('is_tax_inclusive') ? 1 : 0),
            'is_available'     => (int) ($this->request->getPost('is_available') ? 1 : 0),
            'description'      => trim((string) $this->request->getPost('description')) ?: null,
            'is_active'        => 1,
        ]);

        return redirect()->to(base_url('fnb/menu-list'))->with('success', ld('App.fnb_menu_saved'));
    }

    public function updateMenu(int $id)
    {
        $row = $this->menuModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $name     = trim((string) $this->request->getPost('name'));
        $outletId = (int) $this->request->getPost('outlet_id');
        if ($name === '' || $outletId <= 0) {
            return redirect()->back()->with('error', ld('App.fnb_err_required_fields'));
        }

        $this->menuModel->update($id, [
            'name'             => $name,
            'outlet_id'        => $outletId,
            'category_id'      => (int) $this->request->getPost('category_id') ?: null,
            'item_type'        => trim((string) $this->request->getPost('item_type')) ?: $row['item_type'],
            'kitchen_station'  => trim((string) $this->request->getPost('kitchen_station')) ?: $row['kitchen_station'],
            'selling_price'    => max(0, (float) $this->request->getPost('selling_price')),
            'cost_price'       => max(0, (float) $this->request->getPost('cost_price')),
            'coa_id'           => (int) $this->request->getPost('coa_id') ?: null,
            'is_taxable'       => (int) ($this->request->getPost('is_taxable') ? 1 : 0),
            'is_serviceable'   => (int) ($this->request->getPost('is_serviceable') ? 1 : 0),
            'is_tax_inclusive' => (int) ($this->request->getPost('is_tax_inclusive') ? 1 : 0),
            'is_available'     => (int) ($this->request->getPost('is_available') ? 1 : 0),
            'description'      => trim((string) $this->request->getPost('description')) ?: null,
        ]);

        return redirect()->to(base_url('fnb/menu-list'))->with('success', ld('App.fnb_menu_updated'));
    }

    public function toggleMenuAvailability(int $id)
    {
        $row = $this->menuModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->menuModel->update($id, ['is_available' => (int) $row['is_available'] === 1 ? 0 : 1]);
        return redirect()->back()->with('success', ld('App.fnb_menu_updated'));
    }

    public function deleteMenu(int $id)
    {
        if (! $this->menuModel->find($id)) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->menuModel->delete($id);
        return redirect()->to(base_url('fnb/menu-list'))->with('success', ld('App.fnb_menu_deleted'));
    }

    // =========================================================================
    // 4. RECIPE & COSTING (fnb/recipe-costing) — Auto-calculates HPP & Margin
    // =========================================================================
    public function recipeCosting()
    {
        $db = \Config\Database::connect();
        $menus = $db->table('pms_fnb_menus m')
            ->select('m.*, c.name AS category_name')
            ->join('pms_fnb_categories c', 'c.id = m.category_id', 'left')
            ->where('m.deleted_at', null)
            ->orderBy('m.name', 'ASC')
            ->get()
            ->getResultArray();

        $selectedMenuId = (int) ($this->request->getGet('menu_id') ?: (! empty($menus) ? $menus[0]['id'] : 0));
        $selectedMenu   = null;
        foreach ($menus as $m) {
            if ((int) $m['id'] === $selectedMenuId) {
                $selectedMenu = $m;
                break;
            }
        }

        $recipeLines = [];
        $calcCost    = 0.0;
        if ($selectedMenu) {
            $recipeLines = $db->table('pms_fnb_recipes r')
                ->select('r.*, i.code AS ing_code, i.name AS ing_name, i.unit AS ing_unit, i.unit_cost, i.current_stock')
                ->join('pms_fnb_ingredients i', 'i.id = r.ingredient_id')
                ->where('r.menu_id', $selectedMenuId)
                ->orderBy('r.id', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($recipeLines as &$rl) {
                $rl['line_cost'] = round((float) $rl['qty'] * (float) $rl['unit_cost'], 2);
                $calcCost       += $rl['line_cost'];
            }
            unset($rl);
        }

        // Summary of all menus with live recipe HPP
        $recipeCostRows = $db->table('pms_fnb_recipes r')
            ->select('r.menu_id, COUNT(*) AS ing_cnt, SUM(r.qty * i.unit_cost) AS recipe_hpp')
            ->join('pms_fnb_ingredients i', 'i.id = r.ingredient_id')
            ->groupBy('r.menu_id')
            ->get()
            ->getResultArray();
        $hppMap = [];
        foreach ($recipeCostRows as $rc) {
            $hppMap[(int) $rc['menu_id']] = $rc;
        }

        $this->viewData['title']            = ld('App.fnb_recipe_title');
        $this->viewData['menus']            = $menus;
        $this->viewData['selected_menu']    = $selectedMenu;
        $this->viewData['selected_menu_id'] = $selectedMenuId;
        $this->viewData['recipe_lines']     = $recipeLines;
        $this->viewData['calc_cost']        = $calcCost;
        $this->viewData['hpp_map']          = $hppMap;
        $this->viewData['ingredients']      = $this->ingredientModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        return view('fnb/recipe_costing', $this->viewData);
    }

    public function storeRecipeLine()
    {
        $menuId = (int) $this->request->getPost('menu_id');
        $ingId  = (int) $this->request->getPost('ingredient_id');
        $qty    = (float) $this->request->getPost('qty');
        $notes  = trim((string) $this->request->getPost('notes')) ?: null;

        $ing = $this->ingredientModel->find($ingId);
        if ($menuId <= 0 || ! $ing || $qty <= 0) {
            return redirect()->back()->with('error', ld('App.hk_err_qty_positive'));
        }

        $this->recipeModel->insert([
            'menu_id'       => $menuId,
            'ingredient_id' => $ingId,
            'qty'           => $qty,
            'unit'          => $ing['unit'] ?: 'kg',
            'notes'         => $notes,
        ]);

        $this->syncMenuCostFromRecipe($menuId);

        return redirect()->to(base_url('fnb/recipe-costing?menu_id=' . $menuId))->with('success', ld('App.fnb_recipe_saved'));
    }

    public function deleteRecipeLine(int $id)
    {
        $line = $this->recipeModel->find($id);
        if (! $line) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $menuId = (int) $line['menu_id'];
        $this->recipeModel->delete($id);
        $this->syncMenuCostFromRecipe($menuId);

        return redirect()->to(base_url('fnb/recipe-costing?menu_id=' . $menuId))->with('success', ld('App.fnb_recipe_deleted'));
    }

    public function syncMenuCostFromRecipe(int $menuId): void
    {
        $db  = \Config\Database::connect();
        $row = $db->table('pms_fnb_recipes r')
            ->select('SUM(r.qty * i.unit_cost) AS total_hpp')
            ->join('pms_fnb_ingredients i', 'i.id = r.ingredient_id')
            ->where('r.menu_id', $menuId)
            ->get()
            ->getRowArray();

        $hpp = round((float) ($row['total_hpp'] ?? 0), 2);
        $this->menuModel->update($menuId, ['cost_price' => $hpp]);
    }
}
