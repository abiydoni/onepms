<?php

namespace App\Controllers\Housekeeping;

use App\Controllers\BaseController;
use App\Models\CoaModel;
use App\Models\FolioModel;
use App\Models\HkInventoryItemModel;
use App\Models\HkInventoryMovementModel;
use App\Models\JournalEntryModel;
use App\Models\RoomModel;
use App\Models\TaxServiceModel;

class InventoryController extends BaseController
{
    protected HkInventoryItemModel $itemModel;
    protected HkInventoryMovementModel $moveModel;

    public function __construct()
    {
        $this->itemModel = new HkInventoryItemModel();
        $this->moveModel = new HkInventoryMovementModel();
    }

    public function amenities()
    {
        return $this->renderCategory('amenities', 'housekeeping/amenities-stock', ld('App.hk_amenities_title'), 'cil-storage');
    }

    public function minibar()
    {
        return $this->renderCategory('minibar', 'housekeeping/minibar-stock', ld('App.hk_minibar_title'), 'cil-drink');
    }

    public function cleaning()
    {
        return $this->renderCategory('cleaning', 'housekeeping/cleaning-supplies', ld('App.hk_cleaning_title'), 'cil-drop');
    }

    private function categoryRoute(string $category): string
    {
        return match ($category) {
            'minibar'  => 'housekeeping/minibar-stock',
            'cleaning' => 'housekeeping/cleaning-supplies',
            default    => 'housekeeping/amenities-stock',
        };
    }

    private function renderCategory(string $category, string $route, string $title, string $icon)
    {
        $db     = \Config\Database::connect();
        $search = trim((string) ($this->request->getGet('q') ?: ''));
        $lowOnly = (int) ($this->request->getGet('low_only') ?: 0) === 1;

        $qb = $db->table('pms_hk_inventory_items i')
            ->select('i.*, c.code AS coa_code, c.name AS coa_name, ec.code AS ec_code, ec.name AS ec_name')
            ->join('pms_coa c', 'c.id = i.coa_id', 'left')
            ->join('pms_extra_charges ec', 'ec.id = i.extra_charge_id', 'left')
            ->where('i.deleted_at', null)
            ->where('i.category', $category);

        if ($search !== '') {
            $qb->groupStart()
                ->like('i.code', $search)
                ->orLike('i.name', $search)
                ->orLike('i.location', $search)
            ->groupEnd();
        }
        if ($lowOnly) {
            $qb->where('i.current_stock <= i.min_stock', null, false);
        }

        $items = $qb->orderBy('i.name', 'ASC')->get()->getResultArray();

        // KPI across full category
        $allCat = $db->table('pms_hk_inventory_items')
            ->where('deleted_at', null)
            ->where('category', $category)
            ->get()
            ->getResultArray();
        $kpi = ['sku' => count($allCat), 'total_qty' => 0, 'low_stock' => 0, 'valuation' => 0.0];
        foreach ($allCat as $row) {
            $qty = (int) ($row['current_stock'] ?? 0);
            $kpi['total_qty'] += $qty;
            if ($qty <= (int) ($row['min_stock'] ?? 0)) {
                $kpi['low_stock']++;
            }
            $kpi['valuation'] += $qty * (float) ($row['unit_cost'] ?? 0);
        }

        // Recent movements for this category
        $movements = $db->table('pms_hk_inventory_movements m')
            ->select('m.*, i.code AS item_code, i.name AS item_name, i.unit, rm.room_number, u.full_name AS moved_by_name')
            ->join('pms_hk_inventory_items i', 'i.id = m.item_id')
            ->join('pms_rooms rm', 'rm.id = m.room_id', 'left')
            ->join('pms_users u', 'u.id = m.moved_by', 'left')
            ->where('m.deleted_at', null)
            ->where('i.category', $category)
            ->orderBy('m.id', 'DESC')
            ->limit(60)
            ->get()
            ->getResultArray();

        // In-House rooms (for Minibar Consumption posting to Folio)
        $inHouseRooms = [];
        if ($category === 'minibar') {
            $inHouseRooms = $db->table('pms_reservation_rooms rr')
                ->select('rr.reservation_id, rr.room_id, rm.room_number, r.booking_code, rr.guest_names, g.first_name, g.last_name')
                ->join('pms_reservations r', 'r.id = rr.reservation_id')
                ->join('pms_rooms rm', 'rm.id = rr.room_id')
                ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                ->where('r.deleted_at', null)
                ->where('rr.deleted_at', null)
                ->where('r.status', 'Checked-In')
                ->where('rr.room_id IS NOT NULL', null, false)
                ->orderBy('rm.room_number', 'ASC')
                ->get()
                ->getResultArray();
        }

        $revenueCoas = (new CoaModel())
            ->where('category', 'REVENUE')
            ->where('is_header', 0)
            ->where('is_active', 1)
            ->orderBy('code', 'ASC')
            ->findAll();

        $extraCharges = [];
        if ($category === 'minibar') {
            $extraCharges = $db->table('pms_extra_charges')
                ->select('id, code, name, price, coa_id, is_taxable, is_serviceable, is_tax_inclusive')
                ->where('deleted_at', null)
                ->where('is_active', 1)
                ->whereIn('category', ['fnb', 'other'])
                ->orderBy('name', 'ASC')
                ->get()
                ->getResultArray();
        }

        $globalTaxInclusive = (new TaxServiceModel())->isGlobalTaxInclusive();

        $this->viewData['title']                = $title;
        $this->viewData['icon']                 = $icon;
        $this->viewData['category']             = $category;
        $this->viewData['current_route']        = $route;
        $this->viewData['items']                = $items;
        $this->viewData['kpi']                  = $kpi;
        $this->viewData['movements']            = $movements;
        $this->viewData['rooms']                = (new RoomModel())->getDetailedRooms([]);
        $this->viewData['in_house_rooms']       = $inHouseRooms;
        $this->viewData['revenue_coas']         = $revenueCoas;
        $this->viewData['extra_charges']        = $extraCharges;
        $this->viewData['global_tax_inclusive'] = $globalTaxInclusive;
        $this->viewData['search']               = $search;
        $this->viewData['low_only']             = $lowOnly;

        return view('housekeeping/inventory', $this->viewData);
    }

    public function store()
    {
        $category = trim((string) $this->request->getPost('category')) ?: 'amenities';
        if (! in_array($category, ['amenities', 'minibar', 'cleaning'], true)) {
            $category = 'amenities';
        }
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->with('error', ld('App.hk_err_code_name_required'));
        }

        $exists = $this->itemModel->where('code', $code)->first();
        if ($exists) {
            return redirect()->back()->with('error', ld('App.hk_err_duplicate_code'));
        }

        $initialStock = max(0, (int) $this->request->getPost('current_stock'));

        $itemId = $this->itemModel->insert([
            'code'             => $code,
            'name'             => $name,
            'category'         => $category,
            'unit'             => trim((string) $this->request->getPost('unit')) ?: 'pcs',
            'current_stock'    => $initialStock,
            'min_stock'        => max(0, (int) $this->request->getPost('min_stock')),
            'par_stock'        => max(0, (int) $this->request->getPost('par_stock')),
            'unit_cost'        => max(0, (float) $this->request->getPost('unit_cost')),
            'selling_price'    => max(0, (float) $this->request->getPost('selling_price')),
            'coa_id'           => (int) $this->request->getPost('coa_id') ?: null,
            'extra_charge_id'  => (int) $this->request->getPost('extra_charge_id') ?: null,
            'is_taxable'       => (int) ($this->request->getPost('is_taxable') ? 1 : 0),
            'is_serviceable'   => (int) ($this->request->getPost('is_serviceable') ? 1 : 0),
            'is_tax_inclusive' => (int) ($this->request->getPost('is_tax_inclusive') ? 1 : 0),
            'location'         => trim((string) $this->request->getPost('location')) ?: null,
            'notes'            => trim((string) $this->request->getPost('notes')) ?: null,
            'is_active'        => 1,
        ]);

        if ($initialStock > 0 && $itemId) {
            $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
            $this->moveModel->insert([
                'item_id'       => (int) $itemId,
                'movement_type' => 'IN',
                'qty'           => $initialStock,
                'stock_before'  => 0,
                'stock_after'   => $initialStock,
                'reference_no'  => 'OPENING',
                'notes'         => 'Initial opening stock',
                'moved_by'      => $uid,
                'moved_at'      => $this->getBusinessTimestamp(),
            ]);
        }

        return redirect()->to(base_url($this->categoryRoute($category)))->with('success', ld('App.hk_inv_created'));
    }

    public function update(int $id)
    {
        $item = $this->itemModel->find($id);
        if (! $item) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', ld('App.hk_err_code_name_required'));
        }

        $this->itemModel->update($id, [
            'name'             => $name,
            'unit'             => trim((string) $this->request->getPost('unit')) ?: $item['unit'],
            'min_stock'        => max(0, (int) $this->request->getPost('min_stock')),
            'par_stock'        => max(0, (int) $this->request->getPost('par_stock')),
            'unit_cost'        => max(0, (float) $this->request->getPost('unit_cost')),
            'selling_price'    => max(0, (float) $this->request->getPost('selling_price')),
            'coa_id'           => (int) $this->request->getPost('coa_id') ?: null,
            'extra_charge_id'  => (int) $this->request->getPost('extra_charge_id') ?: null,
            'is_taxable'       => (int) ($this->request->getPost('is_taxable') ? 1 : 0),
            'is_serviceable'   => (int) ($this->request->getPost('is_serviceable') ? 1 : 0),
            'is_tax_inclusive' => (int) ($this->request->getPost('is_tax_inclusive') ? 1 : 0),
            'location'         => trim((string) $this->request->getPost('location')) ?: null,
            'notes'            => trim((string) $this->request->getPost('notes')) ?: null,
        ]);

        return redirect()->to(base_url($this->categoryRoute($item['category'])))->with('success', ld('App.hk_inv_updated'));
    }

    public function delete(int $id)
    {
        $item = $this->itemModel->find($id);
        if (! $item) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $cat = $item['category'];
        $this->itemModel->delete($id);
        return redirect()->to(base_url($this->categoryRoute($cat)))->with('success', ld('App.hk_inv_deleted'));
    }

    public function moveStock()
    {
        $itemId = (int) $this->request->getPost('item_id');
        $type   = strtoupper(trim((string) $this->request->getPost('movement_type')));
        $qty    = (int) $this->request->getPost('qty');
        $roomId = (int) $this->request->getPost('room_id') ?: null;
        $refNo  = trim((string) $this->request->getPost('reference_no')) ?: null;
        $notes  = trim((string) $this->request->getPost('notes')) ?: null;

        $item = $this->itemModel->find($itemId);
        if (! $item) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        if (! in_array($type, ['IN', 'OUT', 'ADJUST'], true)) {
            return redirect()->back()->with('error', ld('App.invalid_request'));
        }
        if ($type !== 'ADJUST' && $qty <= 0) {
            return redirect()->back()->with('error', ld('App.hk_err_qty_positive'));
        }

        $before = (int) $item['current_stock'];
        if ($type === 'IN') {
            $after = $before + $qty;
        } elseif ($type === 'OUT') {
            if ($qty > $before) {
                return redirect()->back()->with('error', ld('App.hk_err_insufficient_stock'));
            }
            $after = $before - $qty;
        } else {
            // ADJUST: qty is the new absolute physical count
            $after = max(0, $qty);
            $qty   = $after - $before;
        }

        $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $db  = \Config\Database::connect();
        $db->transStart();

        $this->itemModel->update($itemId, ['current_stock' => $after]);
        $this->moveModel->insert([
            'item_id'       => $itemId,
            'movement_type' => $type,
            'qty'           => $qty,
            'stock_before'  => $before,
            'stock_after'   => $after,
            'room_id'       => $roomId,
            'reference_no'  => $refNo,
            'notes'         => $notes,
            'moved_by'      => $uid,
            'moved_at'      => $this->getBusinessTimestamp(),
        ]);

        $db->transComplete();

        return redirect()->to(base_url($this->categoryRoute($item['category'])))->with('success', ld('App.hk_stock_moved_ok'));
    }

    /**
     * Post Minibar Consumption directly to In-House Guest Folio + Auto-Journal (DRAFT until Night Audit).
     */
    public function postMinibarConsumption()
    {
        $itemId        = (int) $this->request->getPost('item_id');
        $qty           = max(1, (int) $this->request->getPost('qty'));
        $roomPair      = trim((string) $this->request->getPost('in_house_room')); // format: "reservation_id:room_id"
        $notes         = trim((string) $this->request->getPost('notes'));
        $chargeToFolio = (int) ($this->request->getPost('charge_to_folio') ?? 1) === 1;

        $item = $this->itemModel->find($itemId);
        if (! $item || $item['category'] !== 'minibar') {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        if ($qty > (int) $item['current_stock']) {
            return redirect()->back()->with('error', ld('App.hk_err_insufficient_stock'));
        }

        $parts         = explode(':', $roomPair);
        $reservationId = (int) ($parts[0] ?? 0);
        $roomId        = (int) ($parts[1] ?? 0);
        if ($reservationId <= 0 || $roomId <= 0) {
            return redirect()->back()->with('error', ld('App.hk_err_select_inhouse_room'));
        }

        $db  = \Config\Database::connect();
        $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;

        $before = (int) $item['current_stock'];
        $after  = $before - $qty;
        $folioId = null;

        $db->transStart();

        $this->itemModel->update($itemId, ['current_stock' => $after]);

        if ($chargeToFolio && (float) $item['selling_price'] > 0) {
            $txRow = $db->table('pms_transaction_types')
                ->whereIn('code', ['MINIBAR', 'FNB_RESTAURANT', 'FNB'])
                ->where('deleted_at', null)
                ->orderBy("FIELD(code, 'MINIBAR', 'FNB_RESTAURANT', 'FNB')", '', false)
                ->get(1)
                ->getRowArray();

            $unitPrice = round((float) $item['selling_price'], 2);
            $subtotal  = round($unitPrice * $qty, 2);
            $taxModel  = new TaxServiceModel();
            $isTax     = (bool) ($item['is_taxable'] ?? 1);
            $isSvc     = (bool) ($item['is_serviceable'] ?? 1);
            $isNett    = (bool) ($item['is_tax_inclusive'] ?? 0);
            $taxRes    = $taxModel->calculateChargeTax($subtotal, 'FNB', $isTax, $isNett, null, $isSvc);

            $coaId = ! empty($item['coa_id'])
                ? (int) $item['coa_id']
                : JournalEntryModel::resolveCoaId(['42014', '42024', '42011', '41020']);

            $room = $db->table('pms_rooms')->select('room_number')->where('id', $roomId)->get()->getRowArray();
            $desc = 'Minibar: ' . $item['name'] . ' (x' . $qty . ')' . (! empty($room['room_number']) ? ' • RM ' . $room['room_number'] : '');
            if ($notes !== '') {
                $desc .= ' — ' . $notes;
            }

            $folioModel = new FolioModel();
            $folioId = (int) $folioModel->insert([
                'reservation_id'      => $reservationId,
                'room_id'             => $roomId,
                'transaction_type_id' => $txRow ? (int) $txRow['id'] : null,
                'extra_charge_id'     => ! empty($item['extra_charge_id']) ? (int) $item['extra_charge_id'] : null,
                'coa_id'              => $coaId,
                'description'         => $desc,
                'qty'                 => $qty,
                'amount'              => $unitPrice,
                'tax_rate'            => (float) $taxRes['tax_rate_pct'],
                'tax_amount'          => round((float) $taxRes['total_added'], 2),
                'total_amount'        => round((float) $taxRes['grand_total'], 2),
                'created_by'          => $uid,
                'updated_by'          => $uid,
            ]);

            if ($folioId > 0) {
                JournalEntryModel::postForFolio($folioId, $coaId, $this->getBusinessDate());
            }
        }

        $this->moveModel->insert([
            'item_id'        => $itemId,
            'movement_type'  => 'CONSUMPTION',
            'qty'            => $qty,
            'stock_before'   => $before,
            'stock_after'    => $after,
            'room_id'        => $roomId,
            'reservation_id' => $reservationId,
            'folio_id'       => $folioId,
            'reference_no'   => $folioId ? ('FOLIO-' . $folioId) : 'MINIBAR',
            'notes'          => $notes ?: 'Minibar room consumption',
            'moved_by'       => $uid,
            'moved_at'       => $this->getBusinessTimestamp(),
        ]);

        $db->transComplete();

        return redirect()->to(base_url('housekeeping/minibar-stock'))
            ->with('success', $folioId ? ld('App.hk_minibar_posted_folio_ok') : ld('App.hk_stock_moved_ok'));
    }
}
