<?php

namespace App\Controllers\Fnb;

use App\Controllers\BaseController;
use App\Models\FnbCategoryModel;
use App\Models\FnbIngredientModel;
use App\Models\FnbMenuModel;
use App\Models\FnbOrderItemModel;
use App\Models\FnbOrderModel;
use App\Models\FnbOutletModel;
use App\Models\FnbShiftClosingModel;
use App\Models\FnbStockMovementModel;
use App\Models\FnbTableModel;
use App\Models\FolioModel;
use App\Models\JournalEntryModel;
use App\Models\PaymentTypeModel;
use App\Models\TaxServiceModel;
use App\Models\WorkShiftModel;

class PosController extends BaseController
{
    protected FnbOutletModel $outletModel;
    protected FnbTableModel $tableModel;
    protected FnbCategoryModel $catModel;
    protected FnbMenuModel $menuModel;
    protected FnbOrderModel $orderModel;
    protected FnbOrderItemModel $orderItemModel;
    protected FnbShiftClosingModel $closingModel;

    public function __construct()
    {
        $this->outletModel    = new FnbOutletModel();
        $this->tableModel     = new FnbTableModel();
        $this->catModel       = new FnbCategoryModel();
        $this->menuModel      = new FnbMenuModel();
        $this->orderModel     = new FnbOrderModel();
        $this->orderItemModel = new FnbOrderItemModel();
        $this->closingModel   = new FnbShiftClosingModel();
    }

    /**
     * Accurately split a POS item line into [net_rev, svc_amt, tax_amt, gross_amt]
     * using TaxServiceModel::calculateChargeTax() breakdown (both ++ exclusive and Nett inclusive).
     * Guarantees: round(net_rev + svc_amt + tax_amt, 2) === round(gross_amt, 2).
     */
    private function computeLineTaxBreakdown(TaxServiceModel $taxModel, float $lineSub, bool $isTax, bool $isSvc, bool $isNett): array
    {
        $lineSub = round(max(0.0, $lineSub), 2);
        $taxRes  = $taxModel->calculateChargeTax($lineSub, 'FNB', $isTax, $isNett, null, $isSvc);
        $svcAmt  = 0.0;
        $taxAmt  = 0.0;

        if (! empty($taxRes['is_inclusive'])) {
            $ext     = $taxModel->extractInclusiveTax($lineSub, 'FNB', $isTax, $isSvc);
            $netRev  = round((float) ($ext['dpp_base'] ?? $lineSub), 2);
            $totTax  = round((float) ($ext['total_tax'] ?? 0.0), 2);
            if ($totTax > 0) {
                $sim = $taxModel->simulateAmount($netRev, 'FNB', true, $isTax, $isSvc);
                foreach ($sim['breakdown'] ?? [] as $b) {
                    $bAmt = round((float) ($b['amount'] ?? 0), 2);
                    if (strtoupper((string) ($b['category'] ?? 'TAX')) === 'SERVICE') {
                        $svcAmt += $bAmt;
                    } else {
                        $taxAmt += $bAmt;
                    }
                }
                // Reconcile any 0.01 rounding drift so net_rev + svc_amt + tax_amt === lineSub exactly
                $drift = round($lineSub - ($netRev + $svcAmt + $taxAmt), 2);
                if (abs($drift) > 0) {
                    if ($taxAmt > 0) {
                        $taxAmt = round($taxAmt + $drift, 2);
                    } elseif ($svcAmt > 0) {
                        $svcAmt = round($svcAmt + $drift, 2);
                    } else {
                        $netRev = round($netRev + $drift, 2);
                    }
                }
            }
            return [
                'net_rev'   => $netRev,
                'svc_amt'   => round($svcAmt, 2),
                'tax_amt'   => round($taxAmt, 2),
                'gross_amt' => $lineSub,
            ];
        }

        foreach ($taxRes['breakdown'] ?? [] as $b) {
            $bAmt = round((float) ($b['amount'] ?? 0), 2);
            if (strtoupper((string) ($b['category'] ?? 'TAX')) === 'SERVICE') {
                $svcAmt += $bAmt;
            } else {
                $taxAmt += $bAmt;
            }
        }
        $gross = round($lineSub + $svcAmt + $taxAmt, 2);

        return [
            'net_rev'   => $lineSub,
            'svc_amt'   => round($svcAmt, 2),
            'tax_amt'   => round($taxAmt, 2),
            'gross_amt' => $gross,
        ];
    }

    private function getInHouseRooms(): array
    {
        $db = \Config\Database::connect();
        return $db->table('pms_reservation_rooms rr')
            ->select('rr.reservation_id, rr.room_id, r.guest_id, rm.room_number, r.booking_code, rr.guest_names, g.first_name, g.last_name')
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

    // =========================================================================
    // 1. POS ORDER (fnb/pos-order)
    // =========================================================================
    public function posOrder()
    {
        $db        = \Config\Database::connect();
        $outlets   = $this->outletModel->where('is_active', 1)->orderBy('id', 'ASC')->findAll();
        $editId    = (int) ($this->request->getGet('order_id') ?: 0);

        $editingOrder = null;
        $editingItems = [];
        if ($editId > 0) {
            $editingOrder = $db->table('pms_fnb_orders o')
                ->select('o.*, ot.name AS outlet_name, tb.table_no, rm.room_number, r.booking_code')
                ->join('pms_fnb_outlets ot', 'ot.id = o.outlet_id', 'left')
                ->join('pms_fnb_tables tb', 'tb.id = o.table_id', 'left')
                ->join('pms_rooms rm', 'rm.id = o.room_id', 'left')
                ->join('pms_reservations r', 'r.id = o.reservation_id', 'left')
                ->where('o.id', $editId)
                ->where('o.deleted_at', null)
                ->where('o.payment_status', 'Unpaid')
                ->get()->getRowArray();

            if ($editingOrder) {
                $editingItems = $db->table('pms_fnb_order_items')
                    ->where('order_id', $editId)
                    ->orderBy('id', 'ASC')
                    ->get()->getResultArray();
            }
        }

        $outletId  = $editingOrder
            ? (int) $editingOrder['outlet_id']
            : (int) ($this->request->getGet('outlet_id') ?: (! empty($outlets) ? $outlets[0]['id'] : 0));
        $tableId   = $editingOrder
            ? (int) ($editingOrder['table_id'] ?? 0)
            : (int) ($this->request->getGet('table_id') ?: 0);
        $orderType = $editingOrder
            ? (string) $editingOrder['order_type']
            : trim((string) ($this->request->getGet('order_type') ?: 'Dine-In'));

        $openBills = $db->table('pms_fnb_orders o')
            ->select('o.id, o.order_no, o.outlet_id, o.order_type, o.customer_name, o.total_amount, ot.name AS outlet_name, tb.table_no, rm.room_number')
            ->join('pms_fnb_outlets ot', 'ot.id = o.outlet_id', 'left')
            ->join('pms_fnb_tables tb', 'tb.id = o.table_id', 'left')
            ->join('pms_rooms rm', 'rm.id = o.room_id', 'left')
            ->where('o.deleted_at', null)
            ->where('o.payment_status', 'Unpaid')
            ->orderBy('o.id', 'DESC')
            ->limit(50)
            ->get()->getResultArray();

        $tables = $this->tableModel->where('is_active', 1)
            ->where('outlet_id', $outletId)
            ->orderBy('table_no', 'ASC')
            ->findAll();

        $menus = $db->table('pms_fnb_menus m')
            ->select('m.*, c.name AS category_name, c.code AS category_code, o.name AS outlet_name, o.code AS outlet_code, o.outlet_type AS outlet_type')
            ->join('pms_fnb_categories c', 'c.id = m.category_id', 'left')
            ->join('pms_fnb_outlets o', 'o.id = m.outlet_id', 'left')
            ->where('m.deleted_at', null)
            ->where('m.is_active', 1)
            ->where('m.is_available', 1)
            ->where('m.outlet_id', $outletId)
            ->orderBy('c.sort_order', 'ASC')
            ->orderBy('m.name', 'ASC')
            ->get()
            ->getResultArray();

        $selectedOutlet = null;
        foreach ($outlets as $o) {
            if ((int) $o['id'] === $outletId) {
                $selectedOutlet = $o;
                break;
            }
        }

        // Distinct color themes per outlet_type so Restaurant, Lounge, Bar, Room Service & Others stand out clearly
        $outletThemes = [
            'restaurant' => [
                'card'   => 'bg-emerald-50/75 border-emerald-200 border-l-4 border-l-emerald-500 hover:border-emerald-500 hover:bg-emerald-50',
                'badge'  => 'bg-emerald-600 text-white',
                'dot'    => 'bg-emerald-500',
                'pill'   => 'bg-emerald-50 border-emerald-300 text-emerald-800',
                'pill_a' => 'bg-emerald-600 border-emerald-600 text-white',
                'price'  => 'text-emerald-700',
                'plus'   => 'bg-emerald-100 text-emerald-700',
                'banner' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
            ],
            'lounge' => [
                'card'   => 'bg-purple-50/75 border-purple-200 border-l-4 border-l-purple-500 hover:border-purple-500 hover:bg-purple-50',
                'badge'  => 'bg-purple-600 text-white',
                'dot'    => 'bg-purple-500',
                'pill'   => 'bg-purple-50 border-purple-300 text-purple-800',
                'pill_a' => 'bg-purple-600 border-purple-600 text-white',
                'price'  => 'text-purple-700',
                'plus'   => 'bg-purple-100 text-purple-700',
                'banner' => 'bg-purple-50 border-purple-200 text-purple-900',
            ],
            'bar' => [
                'card'   => 'bg-rose-50/75 border-rose-200 border-l-4 border-l-rose-500 hover:border-rose-500 hover:bg-rose-50',
                'badge'  => 'bg-rose-600 text-white',
                'dot'    => 'bg-rose-500',
                'pill'   => 'bg-rose-50 border-rose-300 text-rose-800',
                'pill_a' => 'bg-rose-600 border-rose-600 text-white',
                'price'  => 'text-rose-700',
                'plus'   => 'bg-rose-100 text-rose-700',
                'banner' => 'bg-rose-50 border-rose-200 text-rose-900',
            ],
            'room_service' => [
                'card'   => 'bg-sky-50/75 border-sky-200 border-l-4 border-l-sky-500 hover:border-sky-500 hover:bg-sky-50',
                'badge'  => 'bg-sky-600 text-white',
                'dot'    => 'bg-sky-500',
                'pill'   => 'bg-sky-50 border-sky-300 text-sky-800',
                'pill_a' => 'bg-sky-600 border-sky-600 text-white',
                'price'  => 'text-sky-700',
                'plus'   => 'bg-sky-100 text-sky-700',
                'banner' => 'bg-sky-50 border-sky-200 text-sky-900',
            ],
            'banquet' => [
                'card'   => 'bg-indigo-50/75 border-indigo-200 border-l-4 border-l-indigo-500 hover:border-indigo-500 hover:bg-indigo-50',
                'badge'  => 'bg-indigo-600 text-white',
                'dot'    => 'bg-indigo-500',
                'pill'   => 'bg-indigo-50 border-indigo-300 text-indigo-800',
                'pill_a' => 'bg-indigo-600 border-indigo-600 text-white',
                'price'  => 'text-indigo-700',
                'plus'   => 'bg-indigo-100 text-indigo-700',
                'banner' => 'bg-indigo-50 border-indigo-200 text-indigo-900',
            ],
            'other' => [
                'card'   => 'bg-amber-50/75 border-amber-200 border-l-4 border-l-amber-500 hover:border-amber-500 hover:bg-amber-50',
                'badge'  => 'bg-amber-600 text-white',
                'dot'    => 'bg-amber-500',
                'pill'   => 'bg-amber-50 border-amber-300 text-amber-800',
                'pill_a' => 'bg-amber-600 border-amber-600 text-white',
                'price'  => 'text-amber-700',
                'plus'   => 'bg-amber-100 text-amber-700',
                'banner' => 'bg-amber-50 border-amber-200 text-amber-900',
            ],
            'all' => [
                'card'   => 'bg-slate-50/90 border-slate-200 border-l-4 border-l-slate-400 hover:border-slate-500 hover:bg-slate-100/70',
                'badge'  => 'bg-slate-600 text-white',
                'dot'    => 'bg-slate-400',
                'pill'   => 'bg-slate-50 border-slate-300 text-slate-700',
                'pill_a' => 'bg-slate-700 border-slate-700 text-white',
                'price'  => 'text-slate-700',
                'plus'   => 'bg-slate-200 text-slate-700',
                'banner' => 'bg-slate-50 border-slate-200 text-slate-800',
            ],
        ];
        $outletThemes['cafe'] = $outletThemes['other'];
        $outletThemes['pool'] = $outletThemes['other'];

        // Count available menus per outlet for the Outlet Switcher tabs
        $outletMenuCounts = [];
        $cntRows = $db->table('pms_fnb_menus')
            ->select('outlet_id, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->where('is_available', 1)
            ->where('outlet_id IS NOT NULL', null, false)
            ->groupBy('outlet_id')
            ->get()->getResultArray();
        foreach ($cntRows as $cr) {
            $outletMenuCounts[(int) $cr['outlet_id']] = (int) $cr['cnt'];
        }

        // Only show categories that have available menus in the selected outlet
        $catIdsInOutlet = array_values(array_unique(array_filter(array_map(fn($m) => (int) ($m['category_id'] ?? 0), $menus))));
        $categories = ! empty($catIdsInOutlet)
            ? $this->catModel->where('is_active', 1)->whereIn('id', $catIdsInOutlet)->orderBy('sort_order', 'ASC')->findAll()
            : [];

        $taxModel = new TaxServiceModel();
        $taxRules = $taxModel->getActiveRulesForScope('FNB');

        $this->viewData['title']                = ld('App.fnb_pos_order_title');
        $this->viewData['outlets']              = $outlets;
        $this->viewData['selected_outlet_id']   = $outletId;
        $this->viewData['selected_outlet']      = $selectedOutlet;
        $this->viewData['outlet_themes']        = $outletThemes;
        $this->viewData['outlet_menu_counts']   = $outletMenuCounts;
        $this->viewData['editing_order']        = $editingOrder;
        $this->viewData['editing_items']        = $editingItems;
        $this->viewData['open_bills']           = $openBills;
        $this->viewData['selected_table_id']    = $tableId;
        $this->viewData['default_order_type']   = $orderType;
        $this->viewData['tables']               = $tables;
        $this->viewData['categories']           = $categories;
        $this->viewData['menus']                = $menus;
        $this->viewData['payment_types']        = (new PaymentTypeModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $this->viewData['in_house_rooms']       = $this->getInHouseRooms();
        $this->viewData['tax_rules']            = $taxRules;
        $this->viewData['global_tax_inclusive'] = $taxModel->isGlobalTaxInclusive();
        $this->viewData['business_date']        = $this->getBusinessDate();

        return view('fnb/pos_order', $this->viewData);
    }

    public function storeOrder()
    {
        $db        = \Config\Database::connect();
        $outletId  = (int) $this->request->getPost('outlet_id');
        $tableId   = (int) $this->request->getPost('table_id') ?: null;
        $orderType = trim((string) $this->request->getPost('order_type')) ?: 'Dine-In';
        $pax       = max(1, (int) ($this->request->getPost('pax') ?: 1));
        $discount  = max(0, (float) $this->request->getPost('discount_amount'));
        $notes     = trim((string) $this->request->getPost('notes')) ?: null;
        $payAction = trim((string) $this->request->getPost('pay_action')) ?: 'open'; // open | pay_now | room_charge
        $payTypeId = (int) $this->request->getPost('payment_type_id') ?: null;
        $returnTo  = trim((string) $this->request->getPost('return_to')) ?: 'fnb/pos-order';

        if (! in_array($orderType, ['Dine-In', 'Room Service', 'Takeaway'], true)) {
            $orderType = 'Dine-In';
        }

        $outlet = $this->outletModel->find($outletId);
        if (! $outlet) {
            $outlet   = $this->outletModel->orderBy('id', 'ASC')->first();
            $outletId = $outlet ? (int) $outlet['id'] : 0;
        }

        $roomPair      = trim((string) $this->request->getPost('in_house_room')); // "res_id|room_id|guest_id|guest_name"
        $reservationId = null;
        $roomId        = null;
        $guestId       = null;
        $customerName  = trim((string) $this->request->getPost('customer_name'));

        if ($roomPair !== '') {
            $parts         = explode('|', $roomPair);
            $reservationId = ((int) ($parts[0] ?? 0)) ?: null;
            $roomId        = ((int) ($parts[1] ?? 0)) ?: null;
            $guestId       = ((int) ($parts[2] ?? 0)) ?: null;
            if ($customerName === '' && ! empty($parts[3])) {
                $customerName = trim($parts[3]);
            }
        }
        if ($customerName === '') {
            $customerName = 'Walk-In Guest';
        }

        if ($payAction === 'room_charge' && ! $reservationId) {
            return redirect()->back()->with('error', ld('App.hk_err_select_inhouse_room'));
        }

        $menuIds   = (array) $this->request->getPost('item_menu_id');
        $qtys      = (array) $this->request->getPost('item_qty');
        $itemNotes = (array) $this->request->getPost('item_notes');

        $taxModel  = new TaxServiceModel();
        $isRs      = ($orderType === 'Room Service' || ($outlet['outlet_type'] ?? '') === 'room_service');
        $lines     = [];
        $subtotal  = 0.0;
        $svcTotal  = 0.0;
        $taxTotal  = 0.0;
        $grandSum  = 0.0;

        foreach ($menuIds as $idx => $midVal) {
            $mid = (int) $midVal;
            $q   = max(0, (int) ($qtys[$idx] ?? 0));
            if ($mid <= 0 || $q <= 0) {
                continue;
            }
            $menu = $this->menuModel->find($mid);
            if (! $menu) {
                continue;
            }
            if ((int) ($menu['outlet_id'] ?? 0) > 0 && (int) $menu['outlet_id'] !== $outletId) {
                return redirect()->back()->with(
                    'error',
                    str_replace('{outlet}', (string) ($outlet['name'] ?? ''), ld('App.fnb_err_single_outlet_bill'))
                );
            }

            $uPrice   = round((float) $menu['selling_price'], 2);
            $lineSub  = round($uPrice * $q, 2);
            $isTax    = (bool) ($menu['is_taxable'] ?? 1);
            $isSvc    = (bool) ($menu['is_serviceable'] ?? 1);
            $isNett   = (bool) ($menu['is_tax_inclusive'] ?? 0);
            $taxSplit = $this->computeLineTaxBreakdown($taxModel, $lineSub, $isTax, $isSvc, $isNett);

            // Resolve USALI Revenue COA (Room Service uses 42012/42022, Resto uses menu COA -> outlet COA -> 42011/42021)
            $coaId = null;
            if ($isRs) {
                $coaId = $menu['item_type'] === 'beverage'
                    ? JournalEntryModel::resolveCoaId(['42022', '42021', '41020'])
                    : JournalEntryModel::resolveCoaId(['42012', '42011', '41020']);
            } else {
                $coaId = ! empty($menu['coa_id']) ? (int) $menu['coa_id'] : null;
                if (! $coaId && $outlet) {
                    $coaId = $menu['item_type'] === 'beverage'
                        ? (! empty($outlet['bev_coa_id']) ? (int) $outlet['bev_coa_id'] : null)
                        : (! empty($outlet['food_coa_id']) ? (int) $outlet['food_coa_id'] : null);
                }
                if (! $coaId) {
                    $coaId = $menu['item_type'] === 'beverage'
                        ? JournalEntryModel::resolveCoaId(['42021', '41020'])
                        : JournalEntryModel::resolveCoaId(['42011', '41020']);
                }
            }

            $lines[] = [
                'menu_id'          => $mid,
                'item_name'        => $menu['name'],
                'item_type'        => $menu['item_type'] ?: 'food',
                'kitchen_station'  => $menu['kitchen_station'] ?: 'Hot Kitchen',
                'coa_id'           => $coaId,
                'qty'              => $q,
                'unit_price'       => $uPrice,
                'line_total'       => $lineSub,
                'net_rev'          => $taxSplit['net_rev'],
                'svc_amt'          => $taxSplit['svc_amt'],
                'tax_amt'          => $taxSplit['tax_amt'],
                'gross_amt'        => $taxSplit['gross_amt'],
                'is_taxable'       => $isTax ? 1 : 0,
                'is_serviceable'   => $isSvc ? 1 : 0,
                'is_tax_inclusive' => $isNett ? 1 : 0,
                'notes'            => trim((string) ($itemNotes[$idx] ?? '')) ?: null,
            ];

            $subtotal += $lineSub;
            $svcTotal += $taxSplit['svc_amt'];
            $taxTotal += $taxSplit['tax_amt'];
            $grandSum += $taxSplit['gross_amt'];
        }

        if (empty($lines)) {
            return redirect()->back()->with('error', ld('App.fnb_err_cart_empty'));
        }

        $discount   = min($discount, $grandSum);
        $finalTotal = max(0, round($grandSum - $discount, 2));
        $bizDate    = $this->getBusinessDate();
        $bizNow     = $this->getBusinessTimestamp();

        $prefix  = ($isRs ? 'RSD-' : 'POS-') . date('Ymd', strtotime($bizDate)) . '-';
        $seq     = (int) $db->table('pms_fnb_orders')->like('order_no', $prefix, 'after')->countAllResults() + 1;
        $orderNo = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);

        $payStatus = $payAction === 'pay_now' ? 'Paid' : ($payAction === 'room_charge' ? 'Room Charge' : 'Unpaid');

        $db->transStart();

        $orderId = (int) $this->orderModel->insert([
            'order_no'        => $orderNo,
            'outlet_id'       => $outletId,
            'table_id'        => $tableId,
            'order_type'      => $orderType,
            'reservation_id'  => $reservationId,
            'room_id'         => $roomId,
            'guest_id'        => $guestId,
            'customer_name'   => $customerName,
            'pax'             => $pax,
            'order_date'      => $bizDate,
            'subtotal'        => round($subtotal, 2),
            'discount_amount' => round($discount, 2),
            'service_amount'  => round($svcTotal, 2),
            'tax_amount'      => round($taxTotal, 2),
            'total_amount'    => $finalTotal,
            'payment_status'  => $payStatus,
            'payment_type_id' => $payAction === 'pay_now' ? $payTypeId : null,
            'folio_id'        => null,
            'paid_at'         => $payAction !== 'open' ? $bizNow : null,
            'kitchen_status'  => 'Pending',
            'notes'           => $notes,
        ]);

        foreach ($lines as $ln) {
            $this->orderItemModel->insert([
                'order_id'         => $orderId,
                'menu_id'          => $ln['menu_id'],
                'item_name'        => $ln['item_name'],
                'item_type'        => $ln['item_type'],
                'kitchen_station'  => $ln['kitchen_station'],
                'coa_id'           => $ln['coa_id'],
                'qty'              => $ln['qty'],
                'unit_price'       => $ln['unit_price'],
                'line_total'       => $ln['line_total'],
                'is_taxable'       => $ln['is_taxable'],
                'is_serviceable'   => $ln['is_serviceable'],
                'is_tax_inclusive' => $ln['is_tax_inclusive'],
                'kitchen_status'   => 'Pending',
                'notes'            => $ln['notes'],
            ]);
        }

        // Update Table Status
        if ($tableId && $orderType === 'Dine-In') {
            $this->tableModel->update($tableId, ['status' => $payAction === 'open' ? 'Occupied' : 'Cleaning']);
        }

        // Deduct Recipe Ingredients automatically from F&B Stock
        $this->deductRecipeStockForOrder($orderId, $orderNo, $lines);

        // Settle immediately if Pay Now or Room Charge
        if ($payAction === 'room_charge' && $reservationId) {
            $this->postOrderToRoomFolio($orderId, $outlet, $lines);
        } elseif ($payAction === 'pay_now') {
            $this->postDirectPosJournal($orderId, $outlet, $lines, $payTypeId);
        }

        $db->transComplete();

        return redirect()->to(base_url($returnTo))
            ->with('success', str_replace('{no}', $orderNo, ld('App.fnb_order_created_ok')));
    }

    /**
     * Add additional items to an existing Unpaid (Open Bill) order,
     * send new items to KDS (Pending), deduct recipe stock for newly added items,
     * recalculate combined order totals, and optionally settle immediately.
     */
    public function addItemsToOrder(int $id)
    {
        $order = $this->orderModel->find($id);
        if (! $order || $order['payment_status'] !== 'Unpaid') {
            return redirect()->to(base_url('fnb/pos-order'))->with('error', ld('App.fnb_err_open_bill_only'));
        }

        $db        = \Config\Database::connect();
        $outlet    = $this->outletModel->find((int) $order['outlet_id']);
        $payAction = trim((string) $this->request->getPost('pay_action')) ?: 'open'; // open | pay_now | room_charge
        $payTypeId = (int) $this->request->getPost('payment_type_id') ?: null;
        $discount  = max(0, (float) $this->request->getPost('discount_amount'));
        $extraNote = trim((string) $this->request->getPost('notes'));
        $pax       = max(1, (int) ($this->request->getPost('pax') ?: ($order['pax'] ?? 1)));

        // Optional in-house room attachment if cashier selected one during add-items
        $roomPair      = trim((string) $this->request->getPost('in_house_room'));
        $reservationId = ! empty($order['reservation_id']) ? (int) $order['reservation_id'] : null;
        $roomId        = ! empty($order['room_id']) ? (int) $order['room_id'] : null;
        $guestId       = ! empty($order['guest_id']) ? (int) $order['guest_id'] : null;
        $customerName  = trim((string) $this->request->getPost('customer_name')) ?: (string) $order['customer_name'];

        if ($roomPair !== '') {
            $parts         = explode('|', $roomPair);
            $reservationId = ((int) ($parts[0] ?? 0)) ?: $reservationId;
            $roomId        = ((int) ($parts[1] ?? 0)) ?: $roomId;
            $guestId       = ((int) ($parts[2] ?? 0)) ?: $guestId;
            if ($customerName === '' && ! empty($parts[3])) {
                $customerName = trim($parts[3]);
            }
        }

        if ($payAction === 'room_charge' && ! $reservationId) {
            return redirect()->back()->with('error', ld('App.hk_err_select_inhouse_room'));
        }

        $menuIds   = (array) $this->request->getPost('item_menu_id');
        $qtys      = (array) $this->request->getPost('item_qty');
        $itemNotes = (array) $this->request->getPost('item_notes');

        $taxModel = new TaxServiceModel();
        $isRs     = ($order['order_type'] === 'Room Service' || ($outlet['outlet_type'] ?? '') === 'room_service');
        $newLines = [];

        foreach ($menuIds as $idx => $midVal) {
            $mid = (int) $midVal;
            $q   = max(0, (int) ($qtys[$idx] ?? 0));
            if ($mid <= 0 || $q <= 0) {
                continue;
            }
            $menu = $this->menuModel->find($mid);
            if (! $menu) {
                continue;
            }
            if ((int) ($menu['outlet_id'] ?? 0) > 0 && (int) $menu['outlet_id'] !== (int) $order['outlet_id']) {
                return redirect()->back()->with(
                    'error',
                    str_replace('{outlet}', (string) ($outlet['name'] ?? ''), ld('App.fnb_err_single_outlet_bill'))
                );
            }

            $uPrice  = round((float) $menu['selling_price'], 2);
            $lineSub = round($uPrice * $q, 2);
            $isTax   = (bool) ($menu['is_taxable'] ?? 1);
            $isSvc   = (bool) ($menu['is_serviceable'] ?? 1);
            $isNett  = (bool) ($menu['is_tax_inclusive'] ?? 0);

            if ($isRs) {
                $coaId = $menu['item_type'] === 'beverage'
                    ? JournalEntryModel::resolveCoaId(['42022', '42021', '41020'])
                    : JournalEntryModel::resolveCoaId(['42012', '42011', '41020']);
            } else {
                $coaId = ! empty($menu['coa_id']) ? (int) $menu['coa_id'] : null;
                if (! $coaId && $outlet) {
                    $coaId = $menu['item_type'] === 'beverage'
                        ? (! empty($outlet['bev_coa_id']) ? (int) $outlet['bev_coa_id'] : null)
                        : (! empty($outlet['food_coa_id']) ? (int) $outlet['food_coa_id'] : null);
                }
                if (! $coaId) {
                    $coaId = $menu['item_type'] === 'beverage'
                        ? JournalEntryModel::resolveCoaId(['42021', '41020'])
                        : JournalEntryModel::resolveCoaId(['42011', '41020']);
                }
            }

            $newLines[] = [
                'menu_id'          => $mid,
                'item_name'        => $menu['name'],
                'item_type'        => $menu['item_type'] ?: 'food',
                'kitchen_station'  => $menu['kitchen_station'] ?: 'Hot Kitchen',
                'coa_id'           => $coaId,
                'qty'              => $q,
                'unit_price'       => $uPrice,
                'line_total'       => $lineSub,
                'is_taxable'       => $isTax ? 1 : 0,
                'is_serviceable'   => $isSvc ? 1 : 0,
                'is_tax_inclusive' => $isNett ? 1 : 0,
                'notes'            => trim((string) ($itemNotes[$idx] ?? '')) ?: null,
            ];
        }

        if (empty($newLines)) {
            return redirect()->back()->with('error', ld('App.fnb_err_cart_empty'));
        }

        $bizNow = $this->getBusinessTimestamp();
        $db->transStart();

        // 1. Insert new items (sent fresh as Pending to KDS!)
        foreach ($newLines as $ln) {
            $this->orderItemModel->insert([
                'order_id'         => $id,
                'menu_id'          => $ln['menu_id'],
                'item_name'        => $ln['item_name'],
                'item_type'        => $ln['item_type'],
                'kitchen_station'  => $ln['kitchen_station'],
                'coa_id'           => $ln['coa_id'],
                'qty'              => $ln['qty'],
                'unit_price'       => $ln['unit_price'],
                'line_total'       => $ln['line_total'],
                'is_taxable'       => $ln['is_taxable'],
                'is_serviceable'   => $ln['is_serviceable'],
                'is_tax_inclusive' => $ln['is_tax_inclusive'],
                'kitchen_status'   => 'Pending',
                'notes'            => $ln['notes'],
            ]);
        }

        // 2. Deduct recipe stock ONLY for newly added items
        $this->deductRecipeStockForOrder($id, (string) $order['order_no'], $newLines);

        // 3. Recalculate combined totals across ALL non-cancelled items of this order
        $allItems = $this->orderItemModel->where('order_id', $id)->where('kitchen_status !=', 'Cancelled')->findAll();
        $subtotal = 0.0;
        $svcTotal = 0.0;
        $taxTotal = 0.0;
        $grandSum = 0.0;
        $allLines = [];

        foreach ($allItems as $ai) {
            $lineSub  = round((float) $ai['line_total'], 2);
            $taxSplit = $this->computeLineTaxBreakdown(
                $taxModel,
                $lineSub,
                (bool) $ai['is_taxable'],
                (bool) $ai['is_serviceable'],
                (bool) $ai['is_tax_inclusive']
            );
            $subtotal += $lineSub;
            $svcTotal += $taxSplit['svc_amt'];
            $taxTotal += $taxSplit['tax_amt'];
            $grandSum += $taxSplit['gross_amt'];

            $allLines[] = array_merge($ai, $taxSplit);
        }

        $discount   = min($discount, $grandSum);
        $finalTotal = max(0, round($grandSum - $discount, 2));
        $payStatus  = $payAction === 'pay_now' ? 'Paid' : ($payAction === 'room_charge' ? 'Room Charge' : 'Unpaid');
        $newKitchen = ($order['kitchen_status'] === 'Pending') ? 'Pending' : 'Preparing';

        $mergedNotes = trim((string) ($order['notes'] ?? ''));
        if ($extraNote !== '') {
            $mergedNotes = $mergedNotes !== '' ? ($mergedNotes . ' | + ' . $extraNote) : $extraNote;
        }

        $this->orderModel->update($id, [
            'reservation_id'  => $reservationId,
            'room_id'         => $roomId,
            'guest_id'        => $guestId,
            'customer_name'   => $customerName,
            'pax'             => $pax,
            'subtotal'        => round($subtotal, 2),
            'discount_amount' => round($discount, 2),
            'service_amount'  => round($svcTotal, 2),
            'tax_amount'      => round($taxTotal, 2),
            'total_amount'    => $finalTotal,
            'payment_status'  => $payStatus,
            'payment_type_id' => $payAction === 'pay_now' ? $payTypeId : null,
            'paid_at'         => $payAction !== 'open' ? $bizNow : null,
            'kitchen_status'  => $newKitchen,
            'notes'           => $mergedNotes !== '' ? $mergedNotes : null,
        ]);

        // 4. Optional immediate settlement
        if ($payAction === 'room_charge' && $reservationId) {
            $this->postOrderToRoomFolio($id, $outlet, $allLines);
            if (! empty($order['table_id'])) {
                $this->tableModel->update((int) $order['table_id'], ['status' => 'Cleaning']);
            }
        } elseif ($payAction === 'pay_now') {
            $this->postDirectPosJournal($id, $outlet, $allLines, $payTypeId);
            if (! empty($order['table_id'])) {
                $this->tableModel->update((int) $order['table_id'], ['status' => 'Cleaning']);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', ld('App.fnb_err_save_failed'));
        }

        if ($payAction !== 'open') {
            return redirect()->to(base_url('fnb/pos-history'))
                ->with('success', str_replace('{no}', (string) $order['order_no'], ld('App.fnb_order_settled_ok')));
        }

        return redirect()->to(base_url('fnb/pos-order?order_id=' . $id))
            ->with('success', str_replace('{no}', (string) $order['order_no'], ld('App.fnb_order_items_added_ok')));
    }

    /**
     * Deduct recipe ingredients from pms_fnb_ingredients & log RECIPE_SALE movements.
     */
    private function deductRecipeStockForOrder(int $orderId, string $orderNo, array $lines): void
    {
        $db        = \Config\Database::connect();
        $ingModel  = new FnbIngredientModel();
        $moveModel = new FnbStockMovementModel();
        $uid       = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $now       = $this->getBusinessTimestamp();

        foreach ($lines as $ln) {
            $mid = (int) ($ln['menu_id'] ?? 0);
            $qty = (int) ($ln['qty'] ?? 0);
            if ($mid <= 0 || $qty <= 0) {
                continue;
            }
            $recipes = $db->table('pms_fnb_recipes')->where('menu_id', $mid)->get()->getResultArray();
            foreach ($recipes as $rc) {
                $ingId  = (int) $rc['ingredient_id'];
                $deduct = round((float) $rc['qty'] * $qty, 3);
                if ($deduct <= 0) {
                    continue;
                }
                $ing = $ingModel->find($ingId);
                if (! $ing) {
                    continue;
                }
                $before = (float) $ing['current_stock'];
                $after  = max(0, round($before - $deduct, 3));
                $ingModel->update($ingId, ['current_stock' => $after]);
                $moveModel->insert([
                    'ingredient_id'  => $ingId,
                    'movement_type'  => 'RECIPE_SALE',
                    'qty'            => $deduct,
                    'stock_before'   => $before,
                    'stock_after'    => $after,
                    'unit_cost'      => (float) $ing['unit_cost'],
                    'reference_type' => 'FNB_ORDER',
                    'reference_id'   => $orderId,
                    'reference_no'   => $orderNo,
                    'notes'          => $ln['item_name'] . ' x' . $qty,
                    'moved_by'       => $uid,
                    'moved_at'       => $now,
                ]);
            }
        }
    }

    /**
     * Post F&B Order to Guest Folio (pms_folios) + Auto-Journal via JournalEntryModel::postForFolio().
     */
    private function postOrderToRoomFolio(int $orderId, ?array $outlet, array $lines): ?int
    {
        $order = $this->orderModel->find($orderId);
        if (! $order || empty($order['reservation_id'])) {
            return null;
        }
        $db  = \Config\Database::connect();
        $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;

        $isRs = ($order['order_type'] === 'Room Service');
        $txRow = $db->table('pms_transaction_types')
            ->whereIn('code', $isRs ? ['ROOM_SERVICE', 'FNB_RESTAURANT', 'FNB'] : ['FNB_RESTAURANT', 'FNB'])
            ->where('deleted_at', null)
            ->orderBy("FIELD(code, 'ROOM_SERVICE', 'FNB_RESTAURANT', 'FNB')", '', false)
            ->get(1)
            ->getRowArray();

        $folioModel   = new FolioModel();
        $firstFolioId = null;

        // Group lines by Revenue COA so Food (42011/42012) & Beverage (42021/42022) post cleanly to their exact USALI COAs!
        $byCoa = [];
        foreach ($lines as $ln) {
            $cid = (int) ($ln['coa_id'] ?? 0);
            if (! isset($byCoa[$cid])) {
                $byCoa[$cid] = ['names' => [], 'sub' => 0.0, 'tax_svc' => 0.0, 'gross' => 0.0];
            }
            $byCoa[$cid]['names'][]  = $ln['item_name'] . ' x' . (int) $ln['qty'];
            $byCoa[$cid]['sub']     += (float) ($ln['line_total'] ?? 0);
            $byCoa[$cid]['tax_svc'] += (float) ($ln['svc_amt'] ?? 0) + (float) ($ln['tax_amt'] ?? 0);
            $byCoa[$cid]['gross']   += (float) ($ln['gross_amt'] ?? $ln['line_total']);
        }

        $remDisc = (float) ($order['discount_amount'] ?? 0);
        foreach ($byCoa as $coaId => $grp) {
            $gross = round($grp['gross'], 2);
            $discApply = min($remDisc, $gross);
            $remDisc  -= $discApply;
            $netGross  = max(0, round($gross - $discApply, 2));
            if ($netGross <= 0) {
                continue;
            }
            $desc = ($outlet['name'] ?? 'F&B') . ' [' . $order['order_no'] . ']: ' . implode(', ', array_slice($grp['names'], 0, 4));
            if (count($grp['names']) > 4) {
                $desc .= ' (+' . (count($grp['names']) - 4) . ')';
            }

            $fid = (int) $folioModel->insert([
                'reservation_id'      => (int) $order['reservation_id'],
                'room_id'             => ! empty($order['room_id']) ? (int) $order['room_id'] : null,
                'transaction_type_id' => $txRow ? (int) $txRow['id'] : null,
                'coa_id'              => $coaId > 0 ? $coaId : null,
                'description'         => $desc,
                'qty'                 => 1,
                'amount'              => round($grp['sub'], 2),
                'tax_rate'            => $grp['sub'] > 0 ? round(($grp['tax_svc'] / $grp['sub']) * 100, 2) : 0,
                'tax_amount'          => round($grp['tax_svc'], 2),
                'total_amount'        => $netGross,
                'created_by'          => $uid,
                'updated_by'          => $uid,
            ]);

            if ($fid > 0) {
                if (! $firstFolioId) {
                    $firstFolioId = $fid;
                }
                JournalEntryModel::postForFolio($fid, $coaId > 0 ? $coaId : null, $this->getBusinessDate());
            }
        }

        if ($firstFolioId) {
            $this->orderModel->update($orderId, ['folio_id' => $firstFolioId]);
        }

        return $firstFolioId;
    }

    /**
     * Direct POS Settlement Auto-Journal (DRAFT until Night Audit Running Sistem):
     *   DR Payment COA (Cash Outlet 11011 / Bank / EDC)  = Total Amount
     *   DR 42099 F&B Allowances & Discounts (if discount > 0)
     *   CR Food / Beverage Revenue COA (42011 / 42021 / 42012 / 42022) = Net Revenue per COA
     *   CR 21021 Service Charge Payable - F&B = Service Amount
     *   CR 21011 FB Tax Payable (PB1)         = Tax Amount
     */
    private function postDirectPosJournal(int $orderId, ?array $outlet, array $lines, ?int $paymentTypeId): void
    {
        $order = $this->orderModel->find($orderId);
        if (! $order || (float) $order['total_amount'] <= 0) {
            return;
        }

        $db = \Config\Database::connect();
        // Idempotency guard
        $exists = $db->table('pms_journal_entries')
            ->where('reference_type', 'FNB_POS')
            ->where('reference_id', $orderId)
            ->where('status !=', JournalEntryModel::STATUS_VOIDED)
            ->countAllResults();
        if ($exists > 0) {
            return;
        }

        $payCoaId = null;
        if ($paymentTypeId) {
            $pt = $db->table('pms_payment_types')->where('id', $paymentTypeId)->get()->getRowArray();
            if ($pt && ! empty($pt['coa_id'])) {
                $payCoaId = (int) $pt['coa_id'];
            }
        }
        if (! $payCoaId && ! empty($outlet['cash_coa_id'])) {
            $payCoaId = (int) $outlet['cash_coa_id'];
        }
        if (! $payCoaId) {
            $payCoaId = JournalEntryModel::resolveCoaId(['11011', '11010']);
        }
        if (! $payCoaId) {
            return;
        }

        $fbSvcCoa  = JournalEntryModel::resolveCoaId(['21021', '21020']);
        $fbTaxCoa  = JournalEntryModel::resolveCoaId(['21011', '21010']);
        $fbDiscCoa = JournalEntryModel::resolveCoaId(['42099', '41019']);

        $uid  = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $now  = $this->getBusinessTimestamp();
        $date = $this->getBusinessDate();
        $desc = 'POS ' . ($outlet['name'] ?? 'F&B') . ' [' . $order['order_no'] . ']';

        $entries = [];
        $entries[] = [
            'audit_date'     => $date,
            'coa_id'         => $payCoaId,
            'reference_id'   => $orderId,
            'reference_type' => 'FNB_POS',
            'description'    => $desc . ' — Settlement',
            'debit'          => round((float) $order['total_amount'], 2),
            'credit'         => 0.00,
            'status'         => JournalEntryModel::STATUS_DRAFT,
            'created_by'     => $uid,
            'created_at'     => $now,
            'updated_at'     => $now,
        ];

        $disc = round((float) ($order['discount_amount'] ?? 0), 2);
        if ($disc > 0 && $fbDiscCoa) {
            $entries[] = [
                'audit_date'     => $date,
                'coa_id'         => $fbDiscCoa,
                'reference_id'   => $orderId,
                'reference_type' => 'FNB_POS',
                'description'    => $desc . ' — Discount',
                'debit'          => $disc,
                'credit'         => 0.00,
                'status'         => JournalEntryModel::STATUS_DRAFT,
                'created_by'     => $uid,
                'created_at'     => $now,
                'updated_at'     => $now,
            ];
        }

        // Revenue credit legs grouped by COA
        $revByCoa = [];
        $svcSum   = 0.0;
        $taxSum   = 0.0;
        foreach ($lines as $ln) {
            $cid = (int) ($ln['coa_id'] ?? 0) ?: JournalEntryModel::resolveCoaId(['42011', '41020']);
            $revByCoa[$cid] = ($revByCoa[$cid] ?? 0.0) + (float) ($ln['net_rev'] ?? $ln['line_total']);
            $svcSum += (float) ($ln['svc_amt'] ?? 0);
            $taxSum += (float) ($ln['tax_amt'] ?? 0);
        }

        $totalDr = round((float) $order['total_amount'] + $disc, 2);
        $totalCr = 0.0;

        foreach ($revByCoa as $cid => $amt) {
            $amt = round($amt, 2);
            if ($amt <= 0) continue;
            $totalCr += $amt;
            $entries[] = [
                'audit_date'     => $date,
                'coa_id'         => $cid,
                'reference_id'   => $orderId,
                'reference_type' => 'FNB_POS',
                'description'    => $desc . ' — Revenue',
                'debit'          => 0.00,
                'credit'         => $amt,
                'status'         => JournalEntryModel::STATUS_DRAFT,
                'created_by'     => $uid,
                'created_at'     => $now,
                'updated_at'     => $now,
            ];
        }

        if ($svcSum > 0 && $fbSvcCoa) {
            $svcSum = round($svcSum, 2);
            $totalCr += $svcSum;
            $entries[] = [
                'audit_date'     => $date,
                'coa_id'         => $fbSvcCoa,
                'reference_id'   => $orderId,
                'reference_type' => 'FNB_POS',
                'description'    => $desc . ' — Service Charge',
                'debit'          => 0.00,
                'credit'         => $svcSum,
                'status'         => JournalEntryModel::STATUS_DRAFT,
                'created_by'     => $uid,
                'created_at'     => $now,
                'updated_at'     => $now,
            ];
        }

        if ($taxSum > 0 && $fbTaxCoa) {
            $taxSum = round($taxSum, 2);
            $totalCr += $taxSum;
            $entries[] = [
                'audit_date'     => $date,
                'coa_id'         => $fbTaxCoa,
                'reference_id'   => $orderId,
                'reference_type' => 'FNB_POS',
                'description'    => $desc . ' — PB1 Tax',
                'debit'          => 0.00,
                'credit'         => $taxSum,
                'status'         => JournalEntryModel::STATUS_DRAFT,
                'created_by'     => $uid,
                'created_at'     => $now,
                'updated_at'     => $now,
            ];
        }

        // Penny rounding reconciliation on last credit leg so DR == CR exactly
        $diff = round($totalDr - $totalCr, 2);
        if (abs($diff) > 0 && abs($diff) <= 1.00 && count($entries) > 1) {
            $lastIdx = count($entries) - 1;
            $entries[$lastIdx]['credit'] = round($entries[$lastIdx]['credit'] + $diff, 2);
        }

        $db->table('pms_journal_entries')->insertBatch($entries);
    }

    // =========================================================================
    // 2. TABLE MANAGEMENT (fnb/pos-table)
    // =========================================================================
    public function posTable()
    {
        $db       = \Config\Database::connect();
        $outlets  = $this->outletModel->where('is_active', 1)->orderBy('id', 'ASC')->findAll();
        $outletId = trim((string) ($this->request->getGet('outlet_id') ?: ''));

        $qb = $db->table('pms_fnb_tables t')
            ->select('t.*, o.name AS outlet_name')
            ->join('pms_fnb_outlets o', 'o.id = t.outlet_id', 'left')
            ->where('t.deleted_at', null);
        if ($outletId !== '') {
            $qb->where('t.outlet_id', (int) $outletId);
        }
        $tables = $qb->orderBy('t.outlet_id', 'ASC')->orderBy('t.table_no', 'ASC')->get()->getResultArray();

        // Active unpaid orders per table
        $openOrders = $db->table('pms_fnb_orders')
            ->where('deleted_at', null)
            ->where('payment_status', 'Unpaid')
            ->where('table_id IS NOT NULL', null, false)
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
        $openByTable = [];
        foreach ($openOrders as $oo) {
            if (! isset($openByTable[(int) $oo['table_id']])) {
                $openByTable[(int) $oo['table_id']] = $oo;
            }
        }

        $kpi = ['available' => 0, 'occupied' => 0, 'reserved' => 0, 'cleaning' => 0];
        foreach ($tables as $t) {
            $k = strtolower((string) $t['status']);
            if (isset($kpi[$k])) $kpi[$k]++;
        }

        $this->viewData['title']          = ld('App.fnb_table_title');
        $this->viewData['tables']         = $tables;
        $this->viewData['open_by_table']  = $openByTable;
        $this->viewData['outlets']        = $outlets;
        $this->viewData['outlet_filter']  = $outletId;
        $this->viewData['kpi']            = $kpi;

        return view('fnb/pos_table', $this->viewData);
    }

    public function storeTable()
    {
        $outletId = (int) $this->request->getPost('outlet_id');
        $tableNo  = strtoupper(trim((string) $this->request->getPost('table_no')));
        if ($outletId <= 0 || $tableNo === '') {
            return redirect()->back()->with('error', ld('App.hk_err_code_name_required'));
        }

        $this->tableModel->insert([
            'outlet_id'  => $outletId,
            'table_no'   => $tableNo,
            'table_name' => trim((string) $this->request->getPost('table_name')) ?: ('Table ' . $tableNo),
            'capacity'   => max(1, (int) ($this->request->getPost('capacity') ?: 4)),
            'area'       => trim((string) $this->request->getPost('area')) ?: 'Indoor',
            'status'     => 'Available',
            'is_active'  => 1,
        ]);

        return redirect()->to(base_url('fnb/pos-table'))->with('success', ld('App.fnb_table_saved'));
    }

    public function updateTableStatus(int $id)
    {
        if (! $this->tableModel->find($id)) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $st = trim((string) $this->request->getPost('status'));
        if (! in_array($st, ['Available', 'Occupied', 'Reserved', 'Cleaning'], true)) {
            return redirect()->back()->with('error', ld('App.invalid_request'));
        }
        $this->tableModel->update($id, ['status' => $st]);
        return redirect()->back()->with('success', ld('App.fnb_table_updated'));
    }

    public function deleteTable(int $id)
    {
        if (! $this->tableModel->find($id)) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $this->tableModel->delete($id);
        return redirect()->to(base_url('fnb/pos-table'))->with('success', ld('App.fnb_table_deleted'));
    }

    // =========================================================================
    // 3. ORDER HISTORY & BILL SETTLEMENT (fnb/pos-history)
    // =========================================================================
    public function posHistory()
    {
        $db = \Config\Database::connect();
        $filters = [
            'outlet_id'      => trim((string) ($this->request->getGet('outlet_id') ?: '')),
            'order_type'     => trim((string) ($this->request->getGet('order_type') ?: '')),
            'payment_status' => trim((string) ($this->request->getGet('payment_status') ?: '')),
            'date'           => trim((string) ($this->request->getGet('date') ?: '')),
            'q'              => trim((string) ($this->request->getGet('q') ?: '')),
        ];

        $qb = $db->table('pms_fnb_orders o')
            ->select('o.*, ot.name AS outlet_name, tb.table_no, rm.room_number, r.booking_code, pt.name AS payment_type_name, u.full_name AS cashier_name')
            ->join('pms_fnb_outlets ot', 'ot.id = o.outlet_id', 'left')
            ->join('pms_fnb_tables tb', 'tb.id = o.table_id', 'left')
            ->join('pms_rooms rm', 'rm.id = o.room_id', 'left')
            ->join('pms_reservations r', 'r.id = o.reservation_id', 'left')
            ->join('pms_payment_types pt', 'pt.id = o.payment_type_id', 'left')
            ->join('pms_users u', 'u.id = o.created_by', 'left')
            ->where('o.deleted_at', null);

        if ($filters['outlet_id'] !== '') $qb->where('o.outlet_id', (int) $filters['outlet_id']);
        if ($filters['order_type'] !== '') $qb->where('o.order_type', $filters['order_type']);
        if ($filters['payment_status'] !== '') $qb->where('o.payment_status', $filters['payment_status']);
        if ($filters['date'] !== '') $qb->where('o.order_date', $filters['date']);
        if ($filters['q'] !== '') {
            $qb->groupStart()
                ->like('o.order_no', $filters['q'])
                ->orLike('o.customer_name', $filters['q'])
                ->orLike('rm.room_number', $filters['q'])
                ->orLike('tb.table_no', $filters['q'])
            ->groupEnd();
        }

        $orders   = $qb->orderBy('o.id', 'DESC')->limit(200)->get()->getResultArray();
        $orderIds = array_map('intval', array_column($orders, 'id'));
        $itemsByOrder = [];
        if (! empty($orderIds)) {
            foreach ($db->table('pms_fnb_order_items')->whereIn('order_id', $orderIds)->get()->getResultArray() as $oi) {
                $itemsByOrder[(int) $oi['order_id']][] = $oi;
            }
        }

        $today = $this->getBusinessDate();
        $kpi = [
            'today_sales' => (float) ($db->table('pms_fnb_orders')->selectSum('total_amount')->where('deleted_at', null)->where('order_date', $today)->where('payment_status !=', 'Void')->get()->getRowArray()['total_amount'] ?? 0),
            'unpaid_cnt'  => (int) $db->table('pms_fnb_orders')->where('deleted_at', null)->where('payment_status', 'Unpaid')->countAllResults(),
            'room_chg'    => (float) ($db->table('pms_fnb_orders')->selectSum('total_amount')->where('deleted_at', null)->where('order_date', $today)->where('payment_status', 'Room Charge')->get()->getRowArray()['total_amount'] ?? 0),
            'today_cnt'   => (int) $db->table('pms_fnb_orders')->where('deleted_at', null)->where('order_date', $today)->where('payment_status !=', 'Void')->countAllResults(),
        ];

        $this->viewData['title']          = ld('App.fnb_history_title');
        $this->viewData['orders']         = $orders;
        $this->viewData['items_by_order'] = $itemsByOrder;
        $this->viewData['kpi']            = $kpi;
        $this->viewData['filters']        = $filters;
        $this->viewData['outlets']        = $this->outletModel->where('is_active', 1)->findAll();
        $this->viewData['payment_types']  = (new PaymentTypeModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $this->viewData['in_house_rooms'] = $this->getInHouseRooms();

        return view('fnb/pos_history', $this->viewData);
    }

    public function settleOrder(int $id)
    {
        $order = $this->orderModel->find($id);
        if (! $order || $order['payment_status'] !== 'Unpaid') {
            return redirect()->back()->with('error', ld('App.invalid_request'));
        }

        $method    = trim((string) $this->request->getPost('settle_method')) ?: 'direct'; // direct | room_charge
        $payTypeId = (int) $this->request->getPost('payment_type_id') ?: null;
        $roomPair  = trim((string) $this->request->getPost('in_house_room'));

        $outlet    = $this->outletModel->find((int) $order['outlet_id']);
        $rawItems  = $this->orderItemModel->where('order_id', $id)->findAll();
        $taxModel  = new TaxServiceModel();
        $lines     = [];
        $svcTotal  = 0.0;
        $taxTotal  = 0.0;
        foreach ($rawItems as $ri) {
            $taxSplit = $this->computeLineTaxBreakdown(
                $taxModel,
                (float) $ri['line_total'],
                (bool) $ri['is_taxable'],
                (bool) $ri['is_serviceable'],
                (bool) $ri['is_tax_inclusive']
            );
            $svcTotal += $taxSplit['svc_amt'];
            $taxTotal += $taxSplit['tax_amt'];
            $lines[]   = array_merge($ri, $taxSplit);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        // Sync service/tax columns on order in case bill was created before tax-split fix
        $this->orderModel->update($id, [
            'service_amount' => round($svcTotal, 2),
            'tax_amount'     => round($taxTotal, 2),
        ]);

        if ($method === 'room_charge') {
            $resId  = (int) ($order['reservation_id'] ?? 0);
            $roomId = (int) ($order['room_id'] ?? 0);
            if ($roomPair !== '') {
                $parts  = explode('|', $roomPair);
                $resId  = (int) ($parts[0] ?? 0);
                $roomId = (int) ($parts[1] ?? 0);
            }
            if ($resId <= 0) {
                $db->transRollback();
                return redirect()->back()->with('error', ld('App.hk_err_select_inhouse_room'));
            }
            $this->orderModel->update($id, [
                'reservation_id' => $resId,
                'room_id'        => $roomId ?: null,
                'payment_status' => 'Room Charge',
                'paid_at'        => $this->getBusinessTimestamp(),
            ]);
            $this->postOrderToRoomFolio($id, $outlet, $lines);
        } else {
            $this->orderModel->update($id, [
                'payment_status'  => 'Paid',
                'payment_type_id' => $payTypeId,
                'paid_at'         => $this->getBusinessTimestamp(),
            ]);
            $this->postDirectPosJournal($id, $outlet, $lines, $payTypeId);
        }

        if (! empty($order['table_id'])) {
            $this->tableModel->update((int) $order['table_id'], ['status' => 'Cleaning']);
        }

        $db->transComplete();

        return redirect()->back()->with('success', ld('App.fnb_order_settled_ok'));
    }

    public function voidOrder(int $id)
    {
        $order = $this->orderModel->find($id);
        if (! $order) {
            return redirect()->back()->with('error', ld('App.data_not_found'));
        }
        $db = \Config\Database::connect();
        $db->transStart();

        $this->orderModel->update($id, [
            'payment_status' => 'Void',
            'kitchen_status' => 'Cancelled',
        ]);
        $db->table('pms_fnb_order_items')->where('order_id', $id)->update(['kitchen_status' => 'Cancelled']);

        // Void DRAFT journals for this POS order
        $db->table('pms_journal_entries')
            ->where('reference_type', 'FNB_POS')
            ->where('reference_id', $id)
            ->where('status', JournalEntryModel::STATUS_DRAFT)
            ->update(['status' => JournalEntryModel::STATUS_VOIDED, 'updated_at' => $this->getBusinessTimestamp()]);

        if (! empty($order['table_id'])) {
            $this->tableModel->update((int) $order['table_id'], ['status' => 'Available']);
        }

        $db->transComplete();

        return redirect()->back()->with('success', ld('App.fnb_order_voided'));
    }

    // =========================================================================
    // 4. ROOM SERVICE (fnb/room-service)
    // =========================================================================
    public function roomService()
    {
        $db = \Config\Database::connect();
        $rsOutlet = $this->outletModel->where('outlet_type', 'room_service')->first()
            ?: $this->outletModel->orderBy('id', 'ASC')->first();

        $orders = $db->table('pms_fnb_orders o')
            ->select('o.*, rm.room_number, r.booking_code, u.full_name AS staff_name')
            ->join('pms_rooms rm', 'rm.id = o.room_id', 'left')
            ->join('pms_reservations r', 'r.id = o.reservation_id', 'left')
            ->join('pms_users u', 'u.id = o.created_by', 'left')
            ->where('o.deleted_at', null)
            ->where('o.order_type', 'Room Service')
            ->orderBy('o.id', 'DESC')
            ->limit(150)
            ->get()
            ->getResultArray();

        $orderIds = array_map('intval', array_column($orders, 'id'));
        $itemsByOrder = [];
        if (! empty($orderIds)) {
            foreach ($db->table('pms_fnb_order_items')->whereIn('order_id', $orderIds)->get()->getResultArray() as $oi) {
                $itemsByOrder[(int) $oi['order_id']][] = $oi;
            }
        }

        $this->viewData['title']          = ld('App.fnb_room_service_title');
        $this->viewData['rs_outlet']      = $rsOutlet;
        $this->viewData['orders']         = $orders;
        $this->viewData['items_by_order'] = $itemsByOrder;
        $this->viewData['in_house_rooms'] = $this->getInHouseRooms();
        $rsMenusQb = $this->menuModel->where('is_active', 1)->where('is_available', 1);
        if ($rsOutlet) {
            $rsMenusQb->where('outlet_id', (int) $rsOutlet['id']);
        }
        $this->viewData['menus'] = $rsMenusQb->orderBy('name', 'ASC')->findAll();
        $this->viewData['payment_types']  = (new PaymentTypeModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        return view('fnb/room_service', $this->viewData);
    }

    // =========================================================================
    // 5. OUTLET SHIFT CLOSING (fnb/shift-closing)
    // =========================================================================
    public function shiftClosing()
    {
        $db       = \Config\Database::connect();
        $outlets  = $this->outletModel->where('is_active', 1)->orderBy('id', 'ASC')->findAll();
        $outletId = (int) ($this->request->getGet('outlet_id') ?: (! empty($outlets) ? $outlets[0]['id'] : 0));
        $bizDate  = trim((string) ($this->request->getGet('date') ?: $this->getBusinessDate()));

        // Compute live shift sales summary for selected outlet & date
        $orders = $db->table('pms_fnb_orders o')
            ->select('o.*, pt.code AS pay_code')
            ->join('pms_payment_types pt', 'pt.id = o.payment_type_id', 'left')
            ->where('o.deleted_at', null)
            ->where('o.outlet_id', $outletId)
            ->where('o.order_date', $bizDate)
            ->where('o.payment_status !=', 'Void')
            ->get()
            ->getResultArray();

        $summary = [
            'orders_count'      => count($orders),
            'total_food'        => 0.0,
            'total_beverage'    => 0.0,
            'total_other'       => 0.0,
            'total_discount'    => 0.0,
            'total_service'     => 0.0,
            'total_tax'         => 0.0,
            'grand_total'       => 0.0,
            'cash_expected'     => 0.0,
            'card_total'        => 0.0,
            'room_charge_total' => 0.0,
            'unpaid_total'      => 0.0,
        ];

        $oids = array_map('intval', array_column($orders, 'id'));
        if (! empty($oids)) {
            $itemRows = $db->table('pms_fnb_order_items')
                ->select('item_type, SUM(line_total) AS sum_line')
                ->whereIn('order_id', $oids)
                ->where('kitchen_status !=', 'Cancelled')
                ->groupBy('item_type')
                ->get()
                ->getResultArray();
            foreach ($itemRows as $ir) {
                if ($ir['item_type'] === 'food') $summary['total_food'] = (float) $ir['sum_line'];
                elseif ($ir['item_type'] === 'beverage') $summary['total_beverage'] = (float) $ir['sum_line'];
                else $summary['total_other'] += (float) $ir['sum_line'];
            }
        }

        foreach ($orders as $o) {
            $tot = (float) $o['total_amount'];
            $summary['total_discount'] += (float) $o['discount_amount'];
            $summary['total_service']  += (float) $o['service_amount'];
            $summary['total_tax']      += (float) $o['tax_amount'];
            $summary['grand_total']    += $tot;

            if ($o['payment_status'] === 'Room Charge') {
                $summary['room_charge_total'] += $tot;
            } elseif ($o['payment_status'] === 'Paid') {
                $pCode = strtoupper((string) ($o['pay_code'] ?? ''));
                if ($pCode === '' || str_starts_with($pCode, 'CASH')) {
                    $summary['cash_expected'] += $tot;
                } else {
                    $summary['card_total'] += $tot;
                }
            } else {
                $summary['unpaid_total'] += $tot;
            }
        }

        $closings = $db->table('pms_fnb_shift_closings sc')
            ->select('sc.*, o.name AS outlet_name, ws.name AS shift_name, u.full_name AS cashier_name')
            ->join('pms_fnb_outlets o', 'o.id = sc.outlet_id', 'left')
            ->join('pms_work_shifts ws', 'ws.id = sc.shift_id', 'left')
            ->join('pms_users u', 'u.id = sc.cashier_id', 'left')
            ->where('sc.deleted_at', null)
            ->orderBy('sc.id', 'DESC')
            ->limit(100)
            ->get()
            ->getResultArray();

        $this->viewData['title']              = ld('App.fnb_shift_closing_title');
        $this->viewData['outlets']            = $outlets;
        $this->viewData['shifts']             = (new WorkShiftModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $this->viewData['selected_outlet_id'] = $outletId;
        $this->viewData['selected_date']      = $bizDate;
        $this->viewData['summary']            = $summary;
        $this->viewData['closings']           = $closings;

        return view('fnb/shift_closing', $this->viewData);
    }

    public function storeShiftClosing()
    {
        $outletId   = (int) $this->request->getPost('outlet_id');
        $shiftId    = (int) $this->request->getPost('shift_id') ?: null;
        $bizDate    = trim((string) $this->request->getPost('business_date')) ?: $this->getBusinessDate();
        $cashActual = max(0, (float) $this->request->getPost('cash_actual'));
        $notes      = trim((string) $this->request->getPost('notes')) ?: null;

        if ($outletId <= 0) {
            return redirect()->back()->with('error', ld('App.invalid_request'));
        }

        $db         = \Config\Database::connect();
        $uid        = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $prefix     = 'CLS-' . date('Ymd', strtotime($bizDate)) . '-';
        $seq        = (int) $db->table('pms_fnb_shift_closings')->like('closing_no', $prefix, 'after')->countAllResults() + 1;
        $closingNo  = $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);

        $cashExpected = (float) $this->request->getPost('cash_expected');
        $variance     = round($cashActual - $cashExpected, 2);

        $this->closingModel->insert([
            'closing_no'        => $closingNo,
            'outlet_id'         => $outletId,
            'shift_id'          => $shiftId,
            'business_date'     => $bizDate,
            'cashier_id'        => $uid,
            'orders_count'      => (int) $this->request->getPost('orders_count'),
            'total_food'        => (float) $this->request->getPost('total_food'),
            'total_beverage'    => (float) $this->request->getPost('total_beverage'),
            'total_other'       => (float) $this->request->getPost('total_other'),
            'total_discount'    => (float) $this->request->getPost('total_discount'),
            'total_service'     => (float) $this->request->getPost('total_service'),
            'total_tax'         => (float) $this->request->getPost('total_tax'),
            'grand_total'       => (float) $this->request->getPost('grand_total'),
            'cash_expected'     => $cashExpected,
            'card_total'        => (float) $this->request->getPost('card_total'),
            'room_charge_total' => (float) $this->request->getPost('room_charge_total'),
            'cash_actual'       => $cashActual,
            'cash_variance'     => $variance,
            'notes'             => $notes,
            'status'            => 'Closed',
        ]);

        return redirect()->to(base_url('fnb/shift-closing?outlet_id=' . $outletId . '&date=' . $bizDate))
            ->with('success', ld('App.fnb_closing_saved'));
    }
}
