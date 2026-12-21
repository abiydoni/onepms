<?php

namespace App\Controllers\Accounting;

use App\Controllers\BaseController;
use App\Models\BankAccountModel;
use App\Models\FoCompanyModel;
use App\Models\JournalEntryModel;

class ArController extends BaseController
{
    /** GET /accounting/invoice-list */
    public function invoiceList()
    {
        $db       = \Config\Database::connect();
        $invoices = $db->table('pms_acct_ar_invoices inv')
            ->select('inv.*, c.name AS company_name, c.segment, r.booking_code, b.booking_no AS banquet_no')
            ->join('pms_fo_companies c', 'c.id = inv.fo_company_id', 'left')
            ->join('pms_reservations r', 'r.id = inv.reservation_id', 'left')
            ->join('pms_sales_banquet_bookings b', 'b.id = inv.banquet_booking_id', 'left')
            ->where('inv.deleted_at', null)
            ->orderBy('inv.id', 'DESC')
            ->get()->getResultArray();

        $companies = (new FoCompanyModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $banquets  = $db->tableExists('pms_sales_banquet_bookings')
            ? $db->table('pms_sales_banquet_bookings')->where('deleted_at', null)->whereNotIn('status', ['CANCELLED'])->orderBy('id', 'DESC')->limit(30)->get()->getResultArray()
            : [];

        return view('accounting/invoice_list', array_merge($this->viewData, [
            'title'        => pms_t('Daftar Invoice Piutang (AR)', 'Accounts Receivable Invoices'),
            'invoices'     => $invoices,
            'companies'    => $companies,
            'banquets'     => $banquets,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /accounting/invoice-list/store */
    public function storeInvoice()
    {
        $companyId = (int) $this->request->getPost('fo_company_id');
        $amount    = max(0, (float) $this->request->getPost('total_amount'));
        if ($companyId <= 0 || $amount <= 0) {
            return redirect()->back()->with('error', pms_t('Perusahaan/City Ledger dan Total Tagihan wajib diisi.', 'Company/City Ledger and total amount are required.'));
        }

        $db    = \Config\Database::connect();
        $invNo = 'AR-' . date('Ym') . '-' . str_pad((string) ($db->table('pms_acct_ar_invoices')->countAllResults() + 1), 4, '0', STR_PAD_LEFT);
        $date  = (string) ($this->request->getPost('invoice_date') ?: $this->getBusinessDate());
        $bnqId = trim((string) $this->request->getPost('banquet_booking_id'));

        $db->table('pms_acct_ar_invoices')->insert([
            'invoice_no'         => $invNo,
            'fo_company_id'      => $companyId,
            'banquet_booking_id' => $bnqId !== '' ? (int) $bnqId : null,
            'invoice_date'       => $date,
            'due_date'           => (string) ($this->request->getPost('due_date') ?: date('Y-m-d', strtotime($date . ' +30 days'))),
            'description'        => trim((string) $this->request->getPost('description')) ?: pms_t('Tagihan City Ledger / Corporate', 'City Ledger / Corporate Invoice'),
            'total_amount'       => $amount,
            'paid_amount'        => 0,
            'status'             => 'UNPAID',
            'created_by'         => session('pms_user_id') ?: null,
            'created_at'         => date('Y-m-d H:i:s'),
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('accounting/invoice-list')->with('success', pms_t("Invoice AR {$invNo} berhasil diterbitkan.", "AR Invoice {$invNo} issued successfully."));
    }

    /** GET /accounting/outstanding */
    public function outstanding()
    {
        $db       = \Config\Database::connect();
        $invoices = $db->table('pms_acct_ar_invoices inv')
            ->select('inv.*, c.name AS company_name, c.phone, c.contact_person')
            ->join('pms_fo_companies c', 'c.id = inv.fo_company_id', 'left')
            ->where('inv.deleted_at', null)
            ->whereIn('inv.status', ['UNPAID', 'PARTIAL'])
            ->orderBy('inv.due_date', 'ASC')
            ->get()->getResultArray();

        $foUnpaid = $db->table('pms_reservations r')
            ->select('r.id, r.booking_code, r.check_in_date, r.check_out_date, r.total_amount, r.paid_amount, r.balance_amount, r.status, c.name AS company_name')
            ->join('pms_fo_companies c', 'c.id = r.fo_company_id', 'left')
            ->where('r.deleted_at', null)
            ->where('r.balance_amount >', 0)
            ->whereIn('r.status', ['Checked-In', 'Checked-Out'])
            ->orderBy('r.check_out_date', 'ASC')
            ->limit(30)->get()->getResultArray();

        return view('accounting/outstanding', array_merge($this->viewData, [
            'title'        => pms_t('Piutang Belum Dibayar (Outstanding AR)', 'Outstanding Receivables (AR)'),
            'invoices'     => $invoices,
            'foUnpaid'     => $foUnpaid,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** GET /accounting/ar-payment */
    public function arPayment()
    {
        $db       = \Config\Database::connect();
        $payments = $db->table('pms_acct_ar_payments p')
            ->select('p.*, inv.invoice_no, c.name AS company_name, b.bank_name')
            ->join('pms_acct_ar_invoices inv', 'inv.id = p.ar_invoice_id', 'left')
            ->join('pms_fo_companies c', 'c.id = inv.fo_company_id', 'left')
            ->join('pms_bank_accounts b', 'b.id = p.bank_account_id', 'left')
            ->orderBy('p.id', 'DESC')->limit(50)->get()->getResultArray();

        $openInvoices = $db->table('pms_acct_ar_invoices inv')
            ->select('inv.*, c.name AS company_name')
            ->join('pms_fo_companies c', 'c.id = inv.fo_company_id', 'left')
            ->where('inv.deleted_at', null)->whereIn('inv.status', ['UNPAID', 'PARTIAL'])
            ->orderBy('inv.due_date', 'ASC')->get()->getResultArray();

        $banks = (new BankAccountModel())->where('is_active', 1)->findAll();

        return view('accounting/ar_payment', array_merge($this->viewData, [
            'title'        => pms_t('Pembayaran Piutang (AR Payment)', 'Accounts Receivable Payment'),
            'payments'     => $payments,
            'openInvoices' => $openInvoices,
            'banks'        => $banks,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /accounting/ar-payment/store — Catat pembayaran & posting jurnal Debit Kas/Bank vs Kredit AR */
    public function storePayment()
    {
        $db    = \Config\Database::connect();
        $invId = (int) $this->request->getPost('ar_invoice_id');
        $amt   = max(0, (float) $this->request->getPost('amount'));
        $inv   = $db->table('pms_acct_ar_invoices')->where('id', $invId)->get()->getRowArray();

        if (! $inv || $amt <= 0) {
            return redirect()->back()->with('error', pms_t('Invoice AR dan nominal pembayaran wajib diisi.', 'AR invoice and payment amount are required.'));
        }

        $rcptNo = 'RCP-' . date('Ym') . '-' . str_pad((string) ($db->table('pms_acct_ar_payments')->countAllResults() + 1), 4, '0', STR_PAD_LEFT);
        $date   = (string) ($this->request->getPost('payment_date') ?: $this->getBusinessDate());
        $bankId = trim((string) $this->request->getPost('bank_account_id'));

        $db->table('pms_acct_ar_payments')->insert([
            'receipt_no'      => $rcptNo,
            'ar_invoice_id'   => $invId,
            'payment_date'    => $date,
            'amount'          => $amt,
            'bank_account_id' => $bankId !== '' ? (int) $bankId : null,
            'reference_no'    => trim((string) $this->request->getPost('reference_no')) ?: null,
            'notes'           => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'      => session('pms_user_id') ?: null,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
        $payId = (int) $db->insertID();

        $newPaid = min((float) $inv['total_amount'], (float) $inv['paid_amount'] + $amt);
        $status  = $newPaid >= (float) $inv['total_amount'] ? 'PAID' : 'PARTIAL';
        $db->table('pms_acct_ar_invoices')->where('id', $invId)->update(['paid_amount' => $newPaid, 'status' => $status, 'updated_at' => date('Y-m-d H:i:s')]);

        // Auto-post AR Payment Journal (Dr Bank/Cash, Cr AR City Ledger)
        $cashCoa = JournalEntryModel::resolveCoaId(['1120', '1110', '1100']);
        $arCoa   = JournalEntryModel::resolveCoaId(['1130', '1140', '1200']);
        if ($cashCoa && $arCoa) {
            $now = date('Y-m-d H:i:s');
            $uid = session('pms_user_id') ?: null;
            $db->table('pms_journal_entries')->insertBatch([
                ['audit_date' => $date, 'coa_id' => $cashCoa, 'reference_id' => $payId, 'reference_type' => 'AR_PAYMENT', 'description' => "Penerimaan AR {$rcptNo} ({$inv['invoice_no']})", 'debit' => $amt, 'credit' => 0, 'status' => 'POSTED', 'posted_at' => $now, 'posted_by' => $uid, 'created_by' => $uid, 'created_at' => $now, 'updated_at' => $now],
                ['audit_date' => $date, 'coa_id' => $arCoa, 'reference_id' => $payId, 'reference_type' => 'AR_PAYMENT', 'description' => "Pelunasan Piutang {$inv['invoice_no']}", 'debit' => 0, 'credit' => $amt, 'status' => 'POSTED', 'posted_at' => $now, 'posted_by' => $uid, 'created_by' => $uid, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        return redirect()->to('accounting/ar-payment')->with('success', pms_t("Pembayaran AR {$rcptNo} tersimpan & otomatis masuk Jurnal Umum.", "AR payment {$rcptNo} saved & auto-posted to General Journal."));
    }

    /** GET /accounting/ar-aging */
    public function arAging()
    {
        $db       = \Config\Database::connect();
        $today    = $this->getBusinessDate();
        $invoices = $db->table('pms_acct_ar_invoices inv')
            ->select('inv.*, c.name AS company_name')
            ->join('pms_fo_companies c', 'c.id = inv.fo_company_id', 'left')
            ->where('inv.deleted_at', null)->whereIn('inv.status', ['UNPAID', 'PARTIAL'])
            ->get()->getResultArray();

        $buckets = [];
        foreach ($invoices as $inv) {
            $comp = $inv['company_name'] ?: 'Unknown';
            $bal  = max(0, (float) $inv['total_amount'] - (float) $inv['paid_amount']);
            $days = (int) floor((strtotime($today) - strtotime($inv['due_date'])) / 86400);
            if (! isset($buckets[$comp])) {
                $buckets[$comp] = ['name' => $comp, 'current' => 0, 'd30' => 0, 'd60' => 0, 'd90' => 0, 'd90p' => 0, 'total' => 0];
            }
            if ($days <= 0) $buckets[$comp]['current'] += $bal;
            elseif ($days <= 30) $buckets[$comp]['d30'] += $bal;
            elseif ($days <= 60) $buckets[$comp]['d60'] += $bal;
            elseif ($days <= 90) $buckets[$comp]['d90'] += $bal;
            else $buckets[$comp]['d90p'] += $bal;
            $buckets[$comp]['total'] += $bal;
        }

        return view('accounting/ar/aging', array_merge($this->viewData, [
            'title'   => pms_t('Aging Piutang (AR Aging)', 'Accounts Receivable Aging'),
            'today'   => $today,
            'buckets' => array_values($buckets),
        ]));
    }
}
