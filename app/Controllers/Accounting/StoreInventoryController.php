<?php

namespace App\Controllers\Accounting;

use App\Controllers\BaseController;
use App\Models\DepartmentModel;

class StoreInventoryController extends BaseController
{
    /** GET /accounting/store-list */
    public function storeList()
    {
        $db     = \Config\Database::connect();
        $stores = $db->table('pms_acct_stores s')
            ->select('s.*, (SELECT COUNT(*) FROM pms_acct_items i WHERE i.store_id = s.id AND i.deleted_at IS NULL) AS item_count')
            ->where('s.deleted_at', null)->orderBy('s.name', 'ASC')->get()->getResultArray();

        return view('accounting/store_list', array_merge($this->viewData, [
            'title'  => pms_t('Daftar Gudang (Store List)', 'Store List'),
            'stores' => $stores,
        ]));
    }

    /** POST /accounting/store-list/store */
    public function storeStore()
    {
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', pms_t('Nama gudang wajib diisi.', 'Store name is required.'));
        }
        $db   = \Config\Database::connect();
        $code = strtoupper(trim((string) $this->request->getPost('code'))) ?: ('STR-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4)));

        $db->table('pms_acct_stores')->insert([
            'code'       => $code,
            'name'       => $name,
            'store_type' => (string) ($this->request->getPost('store_type') ?: 'GENERAL'),
            'location'   => trim((string) $this->request->getPost('location')) ?: null,
            'pic_name'   => trim((string) $this->request->getPost('pic_name')) ?: null,
            'is_active'  => 1,
            'created_by' => session('pms_user_id') ?: null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/store-list')->with('success', pms_t("Gudang '{$name}' berhasil ditambahkan.", "Store '{$name}' added successfully."));
    }

    /** GET /accounting/item-master */
    public function itemMaster()
    {
        $db    = \Config\Database::connect();
        $items = $db->table('pms_acct_items i')
            ->select('i.*, s.name AS store_name, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_acct_stores s', 's.id = i.store_id', 'left')
            ->join('pms_coa c', 'c.id = i.coa_id', 'left')
            ->where('i.deleted_at', null)->orderBy('i.name', 'ASC')->get()->getResultArray();

        $stores = $db->table('pms_acct_stores')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray();
        $coas   = $db->table('pms_coa')->where('deleted_at', null)->where('is_active', 1)->orderBy('code', 'ASC')->get()->getResultArray();

        return view('accounting/inventory/item_master', array_merge($this->viewData, [
            'title'  => pms_t('Master Barang (Item Master)', 'Item Master'),
            'items'  => $items,
            'stores' => $stores,
            'coas'   => $coas,
        ]));
    }

    /** POST /accounting/item-master/store */
    public function storeItem()
    {
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', pms_t('Nama barang wajib diisi.', 'Item name is required.'));
        }

        $db   = \Config\Database::connect();
        $code = strtoupper(trim((string) $this->request->getPost('item_code'))) ?: ('ITM-' . str_pad((string) ($db->table('pms_acct_items')->countAllResults() + 1), 4, '0', STR_PAD_LEFT));
        $sid  = trim((string) $this->request->getPost('store_id'));
        $cid  = trim((string) $this->request->getPost('coa_id'));

        $db->table('pms_acct_items')->insert([
            'item_code'     => $code,
            'name'          => $name,
            'category'      => trim((string) $this->request->getPost('category')) ?: 'General',
            'store_id'      => $sid !== '' ? (int) $sid : null,
            'coa_id'        => $cid !== '' ? (int) $cid : null,
            'unit'          => trim((string) $this->request->getPost('unit')) ?: 'pcs',
            'current_stock' => max(0, (float) $this->request->getPost('current_stock')),
            'min_stock'     => max(0, (float) ($this->request->getPost('min_stock') ?? 5)),
            'unit_cost'     => max(0, (float) $this->request->getPost('unit_cost')),
            'is_active'     => 1,
            'created_by'    => session('pms_user_id') ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/item-master')->with('success', pms_t("Master barang '{$name}' ({$code}) ditambahkan.", "Item master '{$name}' ({$code}) added."));
    }

    /** GET /accounting/requisition */
    public function requisition()
    {
        $db   = \Config\Database::connect();
        $reqs = $db->table('pms_acct_requisitions r')
            ->select('r.*, d.name AS dept_name, s.name AS store_name, i.item_code, i.name AS item_name, i.unit')
            ->join('pms_departments d', 'd.id = r.department_id', 'left')
            ->join('pms_acct_stores s', 's.id = r.store_id', 'left')
            ->join('pms_acct_items i', 'i.id = r.item_id', 'left')
            ->where('r.deleted_at', null)->orderBy('r.id', 'DESC')->get()->getResultArray();

        $departments = (new DepartmentModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $stores      = $db->table('pms_acct_stores')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray();
        $items       = $db->table('pms_acct_items')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray();

        return view('accounting/requisition', array_merge($this->viewData, [
            'title'        => pms_t('Permintaan Barang Gudang (Requisition)', 'Store Requisition'),
            'reqs'         => $reqs,
            'departments'  => $departments,
            'stores'       => $stores,
            'items'        => $items,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /accounting/requisition/store */
    public function storeRequisition()
    {
        $itemId = (int) $this->request->getPost('item_id');
        if ($itemId <= 0) {
            return redirect()->back()->with('error', pms_t('Barang wajib dipilih.', 'Please select an item.'));
        }

        $db    = \Config\Database::connect();
        $reqNo = 'SR-' . date('Ym') . '-' . str_pad((string) ($db->table('pms_acct_requisitions')->countAllResults() + 1), 3, '0', STR_PAD_LEFT);
        $dept  = trim((string) $this->request->getPost('department_id'));
        $store = trim((string) $this->request->getPost('store_id'));

        $db->table('pms_acct_requisitions')->insert([
            'req_no'        => $reqNo,
            'req_date'      => (string) ($this->request->getPost('req_date') ?: $this->getBusinessDate()),
            'department_id' => $dept !== '' ? (int) $dept : null,
            'store_id'      => $store !== '' ? (int) $store : null,
            'item_id'       => $itemId,
            'qty'           => max(0.01, (float) ($this->request->getPost('qty') ?: 1)),
            'status'        => 'PENDING',
            'notes'         => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'    => session('pms_user_id') ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/requisition')->with('success', pms_t("Permintaan barang {$reqNo} berhasil dibuat.", "Store requisition {$reqNo} created successfully."));
    }

    /** POST /accounting/requisition/update/(:num) — Issue barang & kurangi stok + catat kartu stok */
    public function issueRequisition(int $id)
    {
        $db  = \Config\Database::connect();
        $req = $db->table('pms_acct_requisitions')->where('id', $id)->get()->getRowArray();
        if (! $req || $req['status'] !== 'PENDING') {
            return redirect()->to('accounting/requisition')->with('error', pms_t('Permintaan sudah diproses.', 'Requisition has already been processed.'));
        }

        $status = (string) ($this->request->getPost('status') ?: 'ISSUED');
        $db->table('pms_acct_requisitions')->where('id', $id)->update(['status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);

        if ($status === 'ISSUED') {
            $item = $db->table('pms_acct_items')->where('id', $req['item_id'])->get()->getRowArray();
            if ($item) {
                $before = (float) $item['current_stock'];
                $after  = max(0, $before - (float) $req['qty']);
                $db->table('pms_acct_items')->where('id', $item['id'])->update(['current_stock' => $after]);
                $db->table('pms_acct_stock_movements')->insert([
                    'item_id'       => (int) $item['id'],
                    'store_id'      => $req['store_id'] ?: $item['store_id'],
                    'movement_date' => $this->getBusinessDate(),
                    'movement_type' => 'OUT',
                    'qty'           => (float) $req['qty'],
                    'stock_before'  => $before,
                    'stock_after'   => $after,
                    'unit_cost'     => (float) $item['unit_cost'],
                    'reference_no'  => $req['req_no'],
                    'notes'         => 'Store Requisition Issued',
                    'created_by'    => session('pms_user_id') ?: null,
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);
            }
        }

        return redirect()->to('accounting/requisition')->with('success', pms_t("Status {$req['req_no']} diperbarui ke {$status}.", "Status of {$req['req_no']} updated to {$status}."));
    }

    /** GET /accounting/stock-opname */
    public function stockOpname()
    {
        $db    = \Config\Database::connect();
        $items = $db->table('pms_acct_items i')
            ->select('i.*, s.name AS store_name')
            ->join('pms_acct_stores s', 's.id = i.store_id', 'left')
            ->where('i.deleted_at', null)->orderBy('i.name', 'ASC')->get()->getResultArray();

        $logs = $db->table('pms_acct_stock_movements m')
            ->select('m.*, i.item_code, i.name AS item_name, i.unit')
            ->join('pms_acct_items i', 'i.id = m.item_id', 'left')
            ->where('m.movement_type', 'OPNAME')
            ->orderBy('m.id', 'DESC')->limit(30)->get()->getResultArray();

        return view('accounting/stock_opname', array_merge($this->viewData, [
            'title' => pms_t('Stock Opname Gudang', 'Warehouse Stock Opname'),
            'items' => $items,
            'logs'  => $logs,
        ]));
    }

    /** POST /accounting/stock-opname/store */
    public function storeOpname()
    {
        $db     = \Config\Database::connect();
        $itemId = (int) $this->request->getPost('item_id');
        $actual = max(0, (float) $this->request->getPost('actual_stock'));
        $item   = $db->table('pms_acct_items')->where('id', $itemId)->get()->getRowArray();
        if (! $item) {
            return redirect()->back()->with('error', pms_t('Barang tidak ditemukan.', 'Item not found.'));
        }

        $before = (float) $item['current_stock'];
        $diff   = $actual - $before;
        $db->table('pms_acct_items')->where('id', $itemId)->update(['current_stock' => $actual, 'updated_at' => date('Y-m-d H:i:s')]);
        $db->table('pms_acct_stock_movements')->insert([
            'item_id'       => $itemId,
            'store_id'      => $item['store_id'],
            'movement_date' => $this->getBusinessDate(),
            'movement_type' => 'OPNAME',
            'qty'           => $diff,
            'stock_before'  => $before,
            'stock_after'   => $actual,
            'unit_cost'     => (float) $item['unit_cost'],
            'reference_no'  => 'OPN-' . date('Ymd'),
            'notes'         => trim((string) $this->request->getPost('notes')) ?: pms_t('Penyesuaian Stock Opname', 'Stock Opname Adjustment'),
            'created_by'    => session('pms_user_id') ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/stock-opname')->with('success', pms_t("Stock opname '{$item['name']}' disimpan (Selisih: " . number_format($diff, 2) . ').', "Stock opname for '{$item['name']}' saved (Variance: " . number_format($diff, 2) . ').'));
    }

    /** GET /accounting/stock-card */
    public function stockCard()
    {
        $db     = \Config\Database::connect();
        $itemId = (int) ($this->request->getGet('item_id') ?: 0);

        $builder = $db->table('pms_acct_stock_movements m')
            ->select('m.*, i.item_code, i.name AS item_name, i.unit, s1.name AS store_name, s2.name AS to_store_name')
            ->join('pms_acct_items i', 'i.id = m.item_id', 'left')
            ->join('pms_acct_stores s1', 's1.id = m.store_id', 'left')
            ->join('pms_acct_stores s2', 's2.id = m.to_store_id', 'left');
        if ($itemId > 0) {
            $builder->where('m.item_id', $itemId);
        }

        $movements = $builder->orderBy('m.id', 'DESC')->limit(100)->get()->getResultArray();
        $items     = $db->table('pms_acct_items')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray();

        return view('accounting/inventory/stock_card', array_merge($this->viewData, [
            'title'     => pms_t('Kartu Stok (Stock Card)', 'Stock Card'),
            'movements' => $movements,
            'items'     => $items,
            'itemId'    => $itemId,
        ]));
    }

    /** GET /accounting/stock-transfer */
    public function stockTransfer()
    {
        $db        = \Config\Database::connect();
        $transfers = $db->table('pms_acct_stock_movements m')
            ->select('m.*, i.item_code, i.name AS item_name, i.unit, s1.name AS from_store, s2.name AS to_store')
            ->join('pms_acct_items i', 'i.id = m.item_id', 'left')
            ->join('pms_acct_stores s1', 's1.id = m.store_id', 'left')
            ->join('pms_acct_stores s2', 's2.id = m.to_store_id', 'left')
            ->where('m.movement_type', 'TRANSFER')
            ->orderBy('m.id', 'DESC')->limit(50)->get()->getResultArray();

        $items  = $db->table('pms_acct_items')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray();
        $stores = $db->table('pms_acct_stores')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray();

        return view('accounting/inventory/stock_transfer', array_merge($this->viewData, [
            'title'     => pms_t('Transfer / Mutasi Stok', 'Stock Transfer'),
            'transfers' => $transfers,
            'items'     => $items,
            'stores'    => $stores,
        ]));
    }

    /** POST /accounting/stock-transfer/store */
    public function storeTransfer()
    {
        $db     = \Config\Database::connect();
        $itemId = (int) $this->request->getPost('item_id');
        $fromId = (int) $this->request->getPost('from_store_id');
        $toId   = (int) $this->request->getPost('to_store_id');
        $qty    = max(0.01, (float) $this->request->getPost('qty'));
        $item   = $db->table('pms_acct_items')->where('id', $itemId)->get()->getRowArray();
        if (! $item || $toId <= 0) {
            return redirect()->back()->with('error', pms_t('Barang dan gudang tujuan wajib dipilih.', 'Item and destination store are required.'));
        }

        $db->table('pms_acct_items')->where('id', $itemId)->update(['store_id' => $toId, 'updated_at' => date('Y-m-d H:i:s')]);
        $db->table('pms_acct_stock_movements')->insert([
            'item_id'       => $itemId,
            'store_id'      => $fromId ?: $item['store_id'],
            'to_store_id'   => $toId,
            'movement_date' => $this->getBusinessDate(),
            'movement_type' => 'TRANSFER',
            'qty'           => $qty,
            'stock_before'  => (float) $item['current_stock'],
            'stock_after'   => (float) $item['current_stock'],
            'unit_cost'     => (float) $item['unit_cost'],
            'reference_no'  => 'TRF-' . date('YmdHis'),
            'notes'         => trim((string) $this->request->getPost('notes')) ?: pms_t('Transfer antar gudang', 'Inter-store transfer'),
            'created_by'    => session('pms_user_id') ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/stock-transfer')->with('success', pms_t("Transfer stok '{$item['name']}' berhasil dicatat.", "Stock transfer for '{$item['name']}' recorded successfully."));
    }

    /** GET /accounting/receiving */
    public function receiving()
    {
        $db         = \Config\Database::connect();
        $receivings = $db->table('pms_acct_receivings r')
            ->select('r.*, po.po_no, v.name AS vendor_name, s.name AS store_name, i.name AS item_name')
            ->join('pms_acct_pos po', 'po.id = r.po_id', 'left')
            ->join('pms_acct_vendors v', 'v.id = r.vendor_id', 'left')
            ->join('pms_acct_stores s', 's.id = r.store_id', 'left')
            ->join('pms_acct_items i', 'i.id = r.item_id', 'left')
            ->orderBy('r.id', 'DESC')->limit(60)->get()->getResultArray();

        $approvedPos = $db->table('pms_acct_pos po')
            ->select('po.*, v.name AS vendor_name')
            ->join('pms_acct_vendors v', 'v.id = po.vendor_id', 'left')
            ->where('po.deleted_at', null)->where('po.status', 'APPROVED')
            ->orderBy('po.id', 'DESC')->get()->getResultArray();

        $stores = $db->table('pms_acct_stores')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray();

        return view('accounting/inventory/receiving', array_merge($this->viewData, [
            'title'        => pms_t('Penerimaan Barang (Receiving)', 'Goods Receiving'),
            'receivings'   => $receivings,
            'approvedPos'  => $approvedPos,
            'stores'       => $stores,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /accounting/receiving/store — Terima barang dari PO Approved, tambah stok, & opsional buat AP Invoice */
    public function storeReceiving()
    {
        $db   = \Config\Database::connect();
        $poId = (int) $this->request->getPost('po_id');
        $po   = $db->table('pms_acct_pos')->where('id', $poId)->get()->getRowArray();
        if (! $po) {
            return redirect()->back()->with('error', pms_t('Purchase Order tidak ditemukan.', 'Purchase Order not found.'));
        }

        $rcvNo   = 'RCV-' . date('Ym') . '-' . str_pad((string) ($db->table('pms_acct_receivings')->countAllResults() + 1), 3, '0', STR_PAD_LEFT);
        $storeId = trim((string) $this->request->getPost('store_id'));
        $qty     = max(0.01, (float) ($this->request->getPost('qty_received') ?: $po['qty']));
        $total   = round($qty * (float) $po['unit_price'], 2);
        $date    = (string) ($this->request->getPost('rcv_date') ?: $this->getBusinessDate());

        $db->table('pms_acct_receivings')->insert([
            'rcv_no'        => $rcvNo,
            'rcv_date'      => $date,
            'po_id'         => $poId,
            'vendor_id'     => $po['vendor_id'],
            'store_id'      => $storeId !== '' ? (int) $storeId : null,
            'item_id'       => $po['item_id'],
            'qty_received'  => $qty,
            'total_amount'  => $total,
            'delivery_note' => trim((string) $this->request->getPost('delivery_note')) ?: null,
            'notes'         => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'    => session('pms_user_id') ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);

        $db->table('pms_acct_pos')->where('id', $poId)->update(['status' => 'RECEIVED', 'updated_at' => date('Y-m-d H:i:s')]);

        if (! empty($po['item_id'])) {
            $item = $db->table('pms_acct_items')->where('id', $po['item_id'])->get()->getRowArray();
            if ($item) {
                $before = (float) $item['current_stock'];
                $after  = $before + $qty;
                $db->table('pms_acct_items')->where('id', $item['id'])->update(['current_stock' => $after, 'unit_cost' => (float) $po['unit_price']]);
                $db->table('pms_acct_stock_movements')->insert([
                    'item_id'       => (int) $item['id'],
                    'store_id'      => $storeId !== '' ? (int) $storeId : $item['store_id'],
                    'movement_date' => $date,
                    'movement_type' => 'IN',
                    'qty'           => $qty,
                    'stock_before'  => $before,
                    'stock_after'   => $after,
                    'unit_cost'     => (float) $po['unit_price'],
                    'reference_no'  => $rcvNo,
                    'notes'         => 'Receiving PO ' . $po['po_no'],
                    'created_by'    => session('pms_user_id') ?: null,
                    'created_at'    => date('Y-m-d H:i:s'),
                ]);
            }
        }

        // Auto-create AP Purchase Invoice if checked
        if ($this->request->getPost('auto_ap') === '1') {
            $billNo = 'BILL-' . date('Ym') . '-' . str_pad((string) ($db->table('pms_acct_ap_invoices')->countAllResults() + 1), 3, '0', STR_PAD_LEFT);
            $db->table('pms_acct_ap_invoices')->insert([
                'bill_no'      => $billNo,
                'vendor_id'    => $po['vendor_id'],
                'po_id'        => $poId,
                'bill_date'    => $date,
                'due_date'     => date('Y-m-d', strtotime($date . ' +30 days')),
                'description'  => "Receiving {$rcvNo} / PO {$po['po_no']}: {$po['description']}",
                'total_amount' => $total,
                'paid_amount'  => 0,
                'status'       => 'UNPAID',
                'created_by'   => session('pms_user_id') ?: null,
                'created_at'   => date('Y-m-d H:i:s'),
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
        }

        return redirect()->to('accounting/receiving')->with('success', pms_t("Penerimaan {$rcvNo} berhasil dicatat & stok diperbarui.", "Receiving {$rcvNo} recorded & stock updated."));
    }
}
