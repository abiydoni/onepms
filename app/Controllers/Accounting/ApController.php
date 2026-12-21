<?php

namespace App\Controllers\Accounting;

use App\Controllers\BaseController;
use App\Models\BankAccountModel;
use App\Models\JournalEntryModel;

class ApController extends BaseController
{
    /** GET /accounting/vendor-list */
    public function vendorList()
    {
        $db      = \Config\Database::connect();
        $vendors = $db->table('pms_acct_vendors v')
            ->select('v.*, (SELECT COALESCE(SUM(b.total_amount - b.paid_amount), 0) FROM pms_acct_ap_invoices b WHERE b.vendor_id = v.id AND b.deleted_at IS NULL AND b.status IN ("UNPAID","PARTIAL")) AS ap_balance')
            ->where('v.deleted_at', null)->orderBy('v.name', 'ASC')->get()->getResultArray();

        return view('accounting/vendor_list', array_merge($this->viewData, [
            'title'   => pms_t('Daftar Vendor / Supplier', 'Vendor / Supplier List'),
            'vendors' => $vendors,
        ]));
    }

    /** POST /accounting/vendor-list/store */
    public function storeVendor()
    {
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', pms_t('Nama vendor wajib diisi.', 'Vendor name is required.'));
        }

        $db   = \Config\Database::connect();
        $code = strtoupper(trim((string) $this->request->getPost('vendor_code'))) ?: ('VND-' . str_pad((string) ($db->table('pms_acct_vendors')->countAllResults() + 1), 4, '0', STR_PAD_LEFT));

        $db->table('pms_acct_vendors')->insert([
            'vendor_code'    => $code,
            'name'           => $name,
            'category'       => trim((string) $this->request->getPost('category')) ?: 'General',
            'contact_person' => trim((string) $this->request->getPost('contact_person')) ?: null,
            'phone'          => trim((string) $this->request->getPost('phone')) ?: null,
            'email'          => trim((string) $this->request->getPost('email')) ?: null,
            'payment_terms'  => max(0, (int) ($this->request->getPost('payment_terms') ?? 30)),
            'bank_info'      => trim((string) $this->request->getPost('bank_info')) ?: null,
            'is_active'      => 1,
            'created_by'     => session('pms_user_id') ?: null,
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/vendor-list')->with('success', pms_t("Vendor '{$name}' berhasil ditambahkan.", "Vendor '{$name}' added successfully."));
    }

    /** GET /accounting/purchase-invoice */
    public function purchaseInvoice()
    {
        $db    = \Config\Database::connect();
        $bills = $db->table('pms_acct_ap_invoices b')
            ->select('b.*, v.name AS vendor_name, po.po_no, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_acct_vendors v', 'v.id = b.vendor_id', 'left')
            ->join('pms_acct_pos po', 'po.id = b.po_id', 'left')
            ->join('pms_coa c', 'c.id = b.expense_coa_id', 'left')
            ->where('b.deleted_at', null)->orderBy('b.id', 'DESC')->get()->getResultArray();

        $vendors = $db->table('pms_acct_vendors')->where('deleted_at', null)->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray();
        $coas    = $db->table('pms_coa')->where('deleted_at', null)->where('is_active', 1)->whereIn('category', ['EXPENSE', 'ASSET'])->orderBy('code', 'ASC')->get()->getResultArray();

        return view('accounting/purchase_invoice', array_merge($this->viewData, [
            'title'        => pms_t('Invoice Pembelian / Hutang (AP)', 'Purchase Invoices / Accounts Payable'),
            'bills'        => $bills,
            'vendors'      => $vendors,
            'coas'         => $coas,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /accounting/purchase-invoice/store */
    public function storeBill()
    {
        $vendorId = (int) $this->request->getPost('vendor_id');
        $amount   = max(0, (float) $this->request->getPost('total_amount'));
        if ($vendorId <= 0 || $amount <= 0) {
            return redirect()->back()->with('error', pms_t('Vendor dan Nominal Invoice wajib diisi.', 'Vendor and invoice amount are required.'));
        }

        $db     = \Config\Database::connect();
        $billNo = strtoupper(trim((string) $this->request->getPost('bill_no'))) ?: ('BILL-' . date('Ym') . '-' . str_pad((string) ($db->table('pms_acct_ap_invoices')->countAllResults() + 1), 3, '0', STR_PAD_LEFT));
        $date   = (string) ($this->request->getPost('bill_date') ?: $this->getBusinessDate());
        $coaId  = trim((string) $this->request->getPost('expense_coa_id'));
        $desc   = trim((string) $this->request->getPost('description')) ?: pms_t('Tagihan Supplier', 'Supplier Bill');

        $db->table('pms_acct_ap_invoices')->insert([
            'bill_no'        => $billNo,
            'vendor_id'      => $vendorId,
            'expense_coa_id' => $coaId !== '' ? (int) $coaId : null,
            'bill_date'      => $date,
            'due_date'       => (string) ($this->request->getPost('due_date') ?: date('Y-m-d', strtotime($date . ' +30 days'))),
            'description'    => $desc,
            'total_amount'   => $amount,
            'paid_amount'    => 0,
            'status'         => 'UNPAID',
            'created_by'     => session('pms_user_id') ?: null,
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        $billId = (int) $db->insertID();

        // Auto-post AP Accrual Journal (Dr Expense/Inventory, Cr Accounts Payable)
        $drCoa = ($coaId !== '' ? (int) $coaId : null) ?: JournalEntryModel::resolveCoaId(['5100', '6100', '5000']);
        $apCoa = JournalEntryModel::resolveCoaId(['2110', '2100', '2000']);
        if ($drCoa && $apCoa) {
            $now = date('Y-m-d H:i:s');
            $uid = session('pms_user_id') ?: null;
            $db->table('pms_journal_entries')->insertBatch([
                ['audit_date' => $date, 'coa_id' => $drCoa, 'reference_id' => $billId, 'reference_type' => 'AP_BILL', 'description' => "Tagihan AP {$billNo}: {$desc}", 'debit' => $amount, 'credit' => 0, 'status' => 'POSTED', 'posted_at' => $now, 'posted_by' => $uid, 'created_by' => $uid, 'created_at' => $now, 'updated_at' => $now],
                ['audit_date' => $date, 'coa_id' => $apCoa, 'reference_id' => $billId, 'reference_type' => 'AP_BILL', 'description' => "Hutang Usaha {$billNo}", 'debit' => 0, 'credit' => $amount, 'status' => 'POSTED', 'posted_at' => $now, 'posted_by' => $uid, 'created_by' => $uid, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        return redirect()->to('accounting/purchase-invoice')->with('success', pms_t("Invoice Pembelian {$billNo} dicatat & otomatis masuk Jurnal.", "Purchase invoice {$billNo} recorded & auto-posted to Journal."));
    }

    /** GET /accounting/payment-voucher */
    public function paymentVoucher()
    {
        $db       = \Config\Database::connect();
        $vouchers = $db->table('pms_acct_ap_payments p')
            ->select('p.*, b.bill_no, v.name AS vendor_name, bk.bank_name')
            ->join('pms_acct_ap_invoices b', 'b.id = p.ap_invoice_id', 'left')
            ->join('pms_acct_vendors v', 'v.id = b.vendor_id', 'left')
            ->join('pms_bank_accounts bk', 'bk.id = p.bank_account_id', 'left')
            ->orderBy('p.id', 'DESC')->limit(50)->get()->getResultArray();

        $openBills = $db->table('pms_acct_ap_invoices b')
            ->select('b.*, v.name AS vendor_name')
            ->join('pms_acct_vendors v', 'v.id = b.vendor_id', 'left')
            ->where('b.deleted_at', null)->whereIn('b.status', ['UNPAID', 'PARTIAL'])
            ->orderBy('b.due_date', 'ASC')->get()->getResultArray();

        $banks = (new BankAccountModel())->where('is_active', 1)->findAll();

        return view('accounting/payment_voucher', array_merge($this->viewData, [
            'title'        => pms_t('Voucher Pembayaran Hutang (AP Payment)', 'AP Payment Voucher'),
            'vouchers'     => $vouchers,
            'openBills'    => $openBills,
            'banks'        => $banks,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /accounting/payment-voucher/store */
    public function storeVoucher()
    {
        $db     = \Config\Database::connect();
        $billId = (int) $this->request->getPost('ap_invoice_id');
        $amt    = max(0, (float) $this->request->getPost('amount'));
        $bill   = $db->table('pms_acct_ap_invoices')->where('id', $billId)->get()->getRowArray();
        if (! $bill || $amt <= 0) {
            return redirect()->back()->with('error', pms_t('Tagihan AP dan nominal bayar wajib diisi.', 'AP bill and payment amount are required.'));
        }

        $vNo    = 'PV-' . date('Ym') . '-' . str_pad((string) ($db->table('pms_acct_ap_payments')->countAllResults() + 1), 4, '0', STR_PAD_LEFT);
        $date   = (string) ($this->request->getPost('payment_date') ?: $this->getBusinessDate());
        $bankId = trim((string) $this->request->getPost('bank_account_id'));

        $db->table('pms_acct_ap_payments')->insert([
            'voucher_no'      => $vNo,
            'ap_invoice_id'   => $billId,
            'payment_date'    => $date,
            'amount'          => $amt,
            'bank_account_id' => $bankId !== '' ? (int) $bankId : null,
            'reference_no'    => trim((string) $this->request->getPost('reference_no')) ?: null,
            'notes'           => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'      => session('pms_user_id') ?: null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $pvId = (int) $db->insertID();

        $newPaid = min((float) $bill['total_amount'], (float) $bill['paid_amount'] + $amt);
        $status  = $newPaid >= (float) $bill['total_amount'] ? 'PAID' : 'PARTIAL';
        $db->table('pms_acct_ap_invoices')->where('id', $billId)->update(['paid_amount' => $newPaid, 'status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);

        $apCoa   = JournalEntryModel::resolveCoaId(['2110', '2100', '2000']);
        $cashCoa = JournalEntryModel::resolveCoaId(['1120', '1110', '1100']);
        if ($apCoa && $cashCoa) {
            $now = date('Y-m-d H:i:s');
            $uid = session('pms_user_id') ?: null;
            $db->table('pms_journal_entries')->insertBatch([
                ['audit_date' => $date, 'coa_id' => $apCoa, 'reference_id' => $pvId, 'reference_type' => 'AP_PAYMENT', 'description' => "Pelunasan AP {$vNo} ({$bill['bill_no']})", 'debit' => $amt, 'credit' => 0, 'status' => 'POSTED', 'posted_at' => $now, 'posted_by' => $uid, 'created_by' => $uid, 'created_at' => $now, 'updated_at' => $now],
                ['audit_date' => $date, 'coa_id' => $cashCoa, 'reference_id' => $pvId, 'reference_type' => 'AP_PAYMENT', 'description' => "Pengeluaran Bank/Kas {$vNo}", 'debit' => 0, 'credit' => $amt, 'status' => 'POSTED', 'posted_at' => $now, 'posted_by' => $uid, 'created_by' => $uid, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        return redirect()->to('accounting/payment-voucher')->with('success', pms_t("Voucher bayar {$vNo} dicatat & otomatis masuk Jurnal.", "Payment voucher {$vNo} recorded & auto-posted to Journal."));
    }

    /** GET /accounting/ap-aging */
    public function apAging()
    {
        $db    = \Config\Database::connect();
        $today = $this->getBusinessDate();
        $bills = $db->table('pms_acct_ap_invoices b')
            ->select('b.*, v.name AS vendor_name')
            ->join('pms_acct_vendors v', 'v.id = b.vendor_id', 'left')
            ->where('b.deleted_at', null)->whereIn('b.status', ['UNPAID', 'PARTIAL'])
            ->get()->getResultArray();

        $buckets = [];
        foreach ($bills as $b) {
            $vnd  = $b['vendor_name'] ?: 'Unknown';
            $bal  = max(0, (float) $b['total_amount'] - (float) $b['paid_amount']);
            $days = (int) floor((strtotime($today) - strtotime($b['due_date'])) / 86400);
            if (! isset($buckets[$vnd])) {
                $buckets[$vnd] = ['name' => $vnd, 'current' => 0, 'd30' => 0, 'd60' => 0, 'd90' => 0, 'd90p' => 0, 'total' => 0];
            }
            if ($days <= 0) $buckets[$vnd]['current'] += $bal;
            elseif ($days <= 30) $buckets[$vnd]['d30'] += $bal;
            elseif ($days <= 60) $buckets[$vnd]['d60'] += $bal;
            elseif ($days <= 90) $buckets[$vnd]['d90'] += $bal;
            else $buckets[$vnd]['d90p'] += $bal;
            $buckets[$vnd]['total'] += $bal;
        }

        return view('accounting/ap/aging', array_merge($this->viewData, [
            'title'   => pms_t('Aging Hutang (AP Aging)', 'Accounts Payable Aging'),
            'today'   => $today,
            'buckets' => array_values($buckets),
        ]));
    }
}
