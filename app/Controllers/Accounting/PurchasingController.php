<?php

namespace App\Controllers\Accounting;

use App\Controllers\BaseController;
use App\Models\DepartmentModel;

class PurchasingController extends BaseController
{
    /** GET /accounting/purchase-request */
    public function purchaseRequest()
    {
        $db  = \Config\Database::connect();
        $prs = $db->table('pms_acct_prs pr')
            ->select('pr.*, d.name AS dept_name')
            ->join('pms_departments d', 'd.id = pr.department_id', 'left')
            ->where('pr.deleted_at', null)->orderBy('pr.id', 'DESC')->get()->getResultArray();

        $departments = (new DepartmentModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $items       = $db->table('pms_acct_items')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray();
        $vendors     = $db->table('pms_acct_vendors')->where('deleted_at', null)->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray();

        return view('accounting/purchasing/pr', array_merge($this->viewData, [
            'title'        => pms_t('Permintaan Pembelian (PR)', 'Purchase Request (PR)'),
            'prs'          => $prs,
            'departments'  => $departments,
            'items'        => $items,
            'vendors'      => $vendors,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /accounting/purchase-request/store */
    public function storePr()
    {
        $db       = \Config\Database::connect();
        $itemId   = trim((string) $this->request->getPost('item_id'));
        $itemName = trim((string) $this->request->getPost('item_name'));
        if ($itemName === '' && $itemId !== '') {
            $itm      = $db->table('pms_acct_items')->where('id', (int) $itemId)->get()->getRowArray();
            $itemName = $itm['name'] ?? 'Item';
        }
        if ($itemName === '') {
            return redirect()->back()->with('error', pms_t('Nama barang wajib diisi.', 'Item name is required.'));
        }

        $qty  = max(0.01, (float) ($this->request->getPost('qty') ?: 1));
        $cost = max(0, (float) $this->request->getPost('est_unit_cost'));
        $prNo = 'PR-' . date('Ym') . '-' . str_pad((string) ($db->table('pms_acct_prs')->countAllResults() + 1), 3, '0', STR_PAD_LEFT);
        $dept = trim((string) $this->request->getPost('department_id'));

        $db->table('pms_acct_prs')->insert([
            'pr_no'         => $prNo,
            'pr_date'       => (string) ($this->request->getPost('pr_date') ?: $this->getBusinessDate()),
            'department_id' => $dept !== '' ? (int) $dept : null,
            'item_id'       => $itemId !== '' ? (int) $itemId : null,
            'item_name'     => $itemName,
            'qty'           => $qty,
            'unit'          => trim((string) $this->request->getPost('unit')) ?: 'pcs',
            'est_unit_cost' => $cost,
            'est_total'     => round($qty * $cost, 2),
            'status'        => 'OPEN',
            'notes'         => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'    => session('pms_user_id') ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/purchase-request')->with('success', pms_t("Purchase Request {$prNo} berhasil dibuat.", "Purchase Request {$prNo} created successfully."));
    }

    /** GET /accounting/purchase-order */
    public function purchaseOrder()
    {
        $db  = \Config\Database::connect();
        $pos = $db->table('pms_acct_pos po')
            ->select('po.*, v.name AS vendor_name, pr.pr_no')
            ->join('pms_acct_vendors v', 'v.id = po.vendor_id', 'left')
            ->join('pms_acct_prs pr', 'pr.id = po.pr_id', 'left')
            ->where('po.deleted_at', null)->orderBy('po.id', 'DESC')->get()->getResultArray();

        $vendors = $db->table('pms_acct_vendors')->where('deleted_at', null)->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray();
        $openPrs = $db->table('pms_acct_prs')->where('deleted_at', null)->where('status', 'OPEN')->orderBy('id', 'DESC')->get()->getResultArray();
        $items   = $db->table('pms_acct_items')->where('deleted_at', null)->orderBy('name', 'ASC')->get()->getResultArray();

        return view('accounting/purchasing/po', array_merge($this->viewData, [
            'title'        => pms_t('Pesanan Pembelian (PO)', 'Purchase Order (PO)'),
            'pos'          => $pos,
            'vendors'      => $vendors,
            'openPrs'      => $openPrs,
            'items'        => $items,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /accounting/purchase-order/store */
    public function storePo()
    {
        $db       = \Config\Database::connect();
        $vendorId = (int) $this->request->getPost('vendor_id');
        $desc     = trim((string) $this->request->getPost('description'));
        $prId     = trim((string) $this->request->getPost('pr_id'));
        $itemId   = trim((string) $this->request->getPost('item_id'));

        if ($prId !== '') {
            $pr = $db->table('pms_acct_prs')->where('id', (int) $prId)->get()->getRowArray();
            if ($pr) {
                if ($desc === '') $desc = $pr['item_name'];
                if ($itemId === '' && ! empty($pr['item_id'])) $itemId = (string) $pr['item_id'];
            }
        }
        if ($vendorId <= 0 || $desc === '') {
            return redirect()->back()->with('error', pms_t('Vendor dan Deskripsi barang wajib diisi.', 'Vendor and item description are required.'));
        }

        $qty   = max(0.01, (float) ($this->request->getPost('qty') ?: 1));
        $price = max(0, (float) $this->request->getPost('unit_price'));
        $poNo  = 'PO-' . date('Ym') . '-' . str_pad((string) ($db->table('pms_acct_pos')->countAllResults() + 1), 3, '0', STR_PAD_LEFT);

        $db->table('pms_acct_pos')->insert([
            'po_no'        => $poNo,
            'po_date'      => (string) ($this->request->getPost('po_date') ?: $this->getBusinessDate()),
            'pr_id'        => $prId !== '' ? (int) $prId : null,
            'vendor_id'    => $vendorId,
            'item_id'      => $itemId !== '' ? (int) $itemId : null,
            'description'  => $desc,
            'qty'          => $qty,
            'unit_price'   => $price,
            'total_amount' => round($qty * $price, 2),
            'status'       => 'PENDING_APPROVAL',
            'notes'        => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'   => session('pms_user_id') ?: null,
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        if ($prId !== '') {
            $db->table('pms_acct_prs')->where('id', (int) $prId)->update(['status' => 'CONVERTED_PO', 'updated_at' => date('Y-m-d H:i:s')]);
        }

        return redirect()->to('accounting/purchase-order')->with('success', pms_t("Purchase Order {$poNo} dibuat (menunggu persetujuan di PO Approval).", "Purchase Order {$poNo} created (awaiting approval in PO Approval)."));
    }

    /** GET /accounting/po-approval */
    public function poApproval()
    {
        $db  = \Config\Database::connect();
        $pos = $db->table('pms_acct_pos po')
            ->select('po.*, v.name AS vendor_name')
            ->join('pms_acct_vendors v', 'v.id = po.vendor_id', 'left')
            ->where('po.deleted_at', null)
            ->orderBy("FIELD(po.status, 'PENDING_APPROVAL', 'APPROVED', 'RECEIVED', 'CANCELLED')", '', false)
            ->orderBy('po.id', 'DESC')
            ->get()->getResultArray();

        return view('accounting/purchasing/po_approval', array_merge($this->viewData, [
            'title' => pms_t('Persetujuan Purchase Order (PO Approval)', 'Purchase Order Approval'),
            'pos'   => $pos,
        ]));
    }

    /** POST /accounting/po-approval/update/(:num) */
    public function approvePo(int $id)
    {
        $status = (string) ($this->request->getPost('status') ?: 'APPROVED');
        \Config\Database::connect()->table('pms_acct_pos')->where('id', $id)->update([
            'status'      => in_array($status, ['APPROVED', 'CANCELLED'], true) ? $status : 'APPROVED',
            'approved_by' => session('pms_user_id') ?: null,
            'approved_at' => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/po-approval')->with('success', pms_t("Status PO diperbarui ke {$status}.", "PO status updated to {$status}."));
    }
}
