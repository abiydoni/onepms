<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\BankAccountModel;
use App\Models\BranchModel;
use App\Models\PaymentTypeModel;

class FinanceSetupController extends BaseController
{
    protected PaymentTypeModel $paymentTypeModel;
    protected BankAccountModel $bankAccountModel;
    protected BranchModel $branchModel;

    public function __construct()
    {
        $this->paymentTypeModel = new PaymentTypeModel();
        $this->bankAccountModel = new BankAccountModel();
        $this->branchModel      = new BranchModel();
    }

    // =========================================================================
    // 1. PAYMENT TYPES (setup/finance/payment-types)
    // =========================================================================

    public function paymentTypes()
    {
        $coaList = \Config\Database::connect()->table('pms_coa')
            ->where('is_active', 1)
            ->orderBy('code', 'ASC')
            ->get()
            ->getResultArray();

        return view('setup/finance/payment_types', array_merge($this->viewData, [
            'title'         => ld('App.payment_types_title'),
            'payment_types' => $this->paymentTypeModel->getAllWithCoa(),
            'coa_list'      => $coaList,
        ]));
    }

    public function storePaymentType()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->paymentTypeModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $coaId   = (int) ($this->request->getPost('coa_id') ?: 0);
        $payload = [
            'code'      => $code,
            'name'      => $name,
            'coa_id'    => $coaId > 0 ? $coaId : null,
            'is_active' => $this->request->getPost('is_active') !== null ? (int) ((bool) $this->request->getPost('is_active')) : 1,
        ];

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->paymentTypeModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->paymentTypeModel->insert($payload);
        }

        return redirect()->to('setup/finance/payment-types')->with('success', ld('App.payment_type_created'));
    }

    public function updatePaymentType($id)
    {
        $id       = (int) $id;
        $existing = $this->paymentTypeModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/finance/payment-types')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->paymentTypeModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $coaId = (int) ($this->request->getPost('coa_id') ?: 0);

        $this->paymentTypeModel->update($id, [
            'code'      => $code,
            'name'      => $name,
            'coa_id'    => $coaId > 0 ? $coaId : null,
            'is_active' => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) $existing['is_active'],
        ]);

        return redirect()->to('setup/finance/payment-types')->with('success', ld('App.payment_type_updated'));
    }

    public function togglePaymentType($id)
    {
        $id   = (int) $id;
        $item = $this->paymentTypeModel->find($id);
        if (! $item) {
            return redirect()->to('setup/finance/payment-types')->with('error', ld('App.no_data'));
        }

        $this->paymentTypeModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/finance/payment-types')->with('success', ld('App.status_updated'));
    }

    public function deletePaymentType($id)
    {
        $id   = (int) $id;
        $item = $this->paymentTypeModel->find($id);
        if (! $item) {
            return redirect()->to('setup/finance/payment-types')->with('error', ld('App.no_data'));
        }

        $used = \Config\Database::connect()->table('pms_payments')
            ->where('payment_type_id', $id)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($used > 0) {
            return redirect()->to('setup/finance/payment-types')->with('error', ld('App.err_payment_type_in_use'));
        }

        $this->paymentTypeModel->delete($id);

        return redirect()->to('setup/finance/payment-types')->with('success', ld('App.payment_type_deleted'));
    }

    // =========================================================================
    // 2. BANK ACCOUNTS (setup/finance/bank-accounts)
    // =========================================================================

    public function bankAccounts()
    {
        $coaList = \Config\Database::connect()->table('pms_coa')
            ->where('is_active', 1)
            ->where('category', 'ASSET')
            ->orderBy('code', 'ASC')
            ->get()
            ->getResultArray();

        return view('setup/finance/bank_accounts', array_merge($this->viewData, [
            'title'         => ld('App.bank_accounts_title'),
            'bank_accounts' => $this->bankAccountModel->getAllWithDetails(),
            'coa_list'      => $coaList,
            'branches'      => $this->branchModel->where('is_active', 1)->orderBy('is_main', 'DESC')->orderBy('name', 'ASC')->findAll(),
        ]));
    }

    public function storeBankAccount()
    {
        $code   = strtoupper(trim((string) $this->request->getPost('code')));
        $bank   = trim((string) $this->request->getPost('bank_name'));
        $accNum = trim((string) $this->request->getPost('account_number'));
        $holder = trim((string) $this->request->getPost('account_holder'));

        if ($code === '' || $bank === '' || $accNum === '' || $holder === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_bank_required'));
        }

        $exists = $this->bankAccountModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildBankPayload($code, $bank, $accNum, $holder);

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->bankAccountModel->withDeleted()->update((int) $exists['id'], $payload);
            $newId = (int) $exists['id'];
        } else {
            $newId = (int) $this->bankAccountModel->insert($payload, true);
        }

        if ($newId > 0 && ! empty($payload['is_default'])) {
            $this->bankAccountModel->setAsDefault($newId);
        }

        return redirect()->to('setup/finance/bank-accounts')->with('success', ld('App.bank_account_created'));
    }

    public function updateBankAccount($id)
    {
        $id       = (int) $id;
        $existing = $this->bankAccountModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/finance/bank-accounts')->with('error', ld('App.no_data'));
        }

        $code   = strtoupper(trim((string) $this->request->getPost('code')));
        $bank   = trim((string) $this->request->getPost('bank_name'));
        $accNum = trim((string) $this->request->getPost('account_number'));
        $holder = trim((string) $this->request->getPost('account_holder'));

        if ($code === '' || $bank === '' || $accNum === '' || $holder === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_bank_required'));
        }

        $dup = $this->bankAccountModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildBankPayload($code, $bank, $accNum, $holder, $existing);
        $this->bankAccountModel->update($id, $payload);

        if (! empty($payload['is_default'])) {
            $this->bankAccountModel->setAsDefault($id);
        }

        return redirect()->to('setup/finance/bank-accounts')->with('success', ld('App.bank_account_updated'));
    }

    public function setDefaultBank($id)
    {
        $id   = (int) $id;
        $item = $this->bankAccountModel->find($id);
        if (! $item) {
            return redirect()->to('setup/finance/bank-accounts')->with('error', ld('App.no_data'));
        }

        $this->bankAccountModel->setAsDefault($id);

        return redirect()->to('setup/finance/bank-accounts')->with('success', ld('App.bank_default_updated'));
    }

    public function toggleBankAccount($id)
    {
        $id   = (int) $id;
        $item = $this->bankAccountModel->find($id);
        if (! $item) {
            return redirect()->to('setup/finance/bank-accounts')->with('error', ld('App.no_data'));
        }

        $this->bankAccountModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/finance/bank-accounts')->with('success', ld('App.status_updated'));
    }

    public function deleteBankAccount($id)
    {
        $id   = (int) $id;
        $item = $this->bankAccountModel->find($id);
        if (! $item) {
            return redirect()->to('setup/finance/bank-accounts')->with('error', ld('App.no_data'));
        }

        $this->bankAccountModel->delete($id);

        // If deleted bank was default, promote another active bank
        if (! empty($item['is_default'])) {
            $next = $this->bankAccountModel->where('is_active', 1)->first();
            if ($next) {
                $this->bankAccountModel->setAsDefault((int) $next['id']);
            }
        }

        return redirect()->to('setup/finance/bank-accounts')->with('success', ld('App.bank_account_deleted'));
    }

    private function buildBankPayload(string $code, string $bank, string $accNum, string $holder, ?array $existing = null): array
    {
        $branchId = (int) ($this->request->getPost('branch_id') ?: 0);
        $coaId    = (int) ($this->request->getPost('coa_id') ?: 0);

        return [
            'branch_id'       => $branchId > 0 ? $branchId : null,
            'code'            => substr($code, 0, 30),
            'bank_name'       => $bank,
            'account_number'  => $accNum,
            'account_holder'  => $holder,
            'bank_branch'     => trim((string) ($this->request->getPost('bank_branch') ?? '')) ?: null,
            'currency_code'   => strtoupper(trim((string) ($this->request->getPost('currency_code') ?: 'IDR'))),
            'coa_id'          => $coaId > 0 ? $coaId : null,
            'swift_code'      => strtoupper(trim((string) ($this->request->getPost('swift_code') ?? ''))) ?: null,
            'is_default'      => $this->request->getPost('is_default') ? 1 : (int) ($existing['is_default'] ?? 0),
            'show_on_invoice' => $this->request->getPost('show_on_invoice') ? 1 : 0,
            'is_active'       => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) ($existing['is_active'] ?? 1),
            'notes'           => trim((string) ($this->request->getPost('notes') ?? '')) ?: null,
        ];
    }
}
