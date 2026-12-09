<?php
namespace App\Controllers;

class AccountingController extends BaseController
{
    public function storeList()
    {
        return view('accounting/store_list', $this->viewData);
    }

    public function requisition()
    {
        return view('accounting/requisition', $this->viewData);
    }

    public function stockOpname()
    {
        return view('accounting/stock_opname', $this->viewData);
    }

    public function invoiceList()
    {
        return view('accounting/invoice_list', $this->viewData);
    }

    public function outstanding()
    {
        return view('accounting/outstanding', $this->viewData);
    }

    public function arPayment()
    {
        return view('accounting/ar_payment', $this->viewData);
    }

    public function purchaseInvoice()
    {
        return view('accounting/purchase_invoice', $this->viewData);
    }

    public function vendorList()
    {
        return view('accounting/vendor_list', $this->viewData);
    }

    public function paymentVoucher()
    {
        return view('accounting/payment_voucher', $this->viewData);
    }

    public function coaList()
    {
        return view('accounting/coa_list', $this->viewData);
    }

    public function coaGroups()
    {
        return view('accounting/coa_groups', $this->viewData);
    }

    public function journalEntry()
    {
        return view('accounting/journal_entry', $this->viewData);
    }

    public function journalList()
    {
        return view('accounting/journal_list', $this->viewData);
    }

    public function journalApprove()
    {
        return view('accounting/journal_approve', $this->viewData);
    }

    public function generalLedger()
    {
        return view('accounting/general_ledger', $this->viewData);
    }

    public function trialBalance()
    {
        return view('accounting/trial_balance', $this->viewData);
    }

    public function incomeStatement()
    {
        return view('accounting/income_statement', $this->viewData);
    }

    public function balanceSheet()
    {
        return view('accounting/balance_sheet', $this->viewData);
    }

    public function cashFlow()
    {
        return view('accounting/cash_flow', $this->viewData);
    }

}
