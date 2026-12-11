<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\TransactionTypeModel;

class TransactionTypeController extends BaseController
{
    protected TransactionTypeModel $transactionTypeModel;

    public function __construct()
    {
        $this->transactionTypeModel = new TransactionTypeModel();
    }

    public function index()
    {
        $filterType = $this->request->getGet('type');
        $coaList    = \Config\Database::connect()->table('pms_coa')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->where('is_header', 0)
            ->orderBy('code', 'ASC')
            ->get()
            ->getResultArray();

        $arGuestCoa = \Config\Database::connect()->table('pms_coa')
            ->select('id')
            ->where('code', '11020')
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        return view('setup/transaction_type/index', array_merge($this->viewData, [
            'title'            => ld('App.transaction_types_title'),
            'types'            => $this->transactionTypeModel->getAllWithCoa($filterType ?: null),
            'active_type'      => $filterType ?: '',
            'coa_list'         => $coaList,
            'ar_guest_coa_id'  => (int) ($arGuestCoa['id'] ?? 0),
        ]));
    }

    public function store()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        $type = strtoupper(trim((string) ($this->request->getPost('type') ?: 'DEBIT')));

        if ($code === '' || $name === '' || ! in_array($type, ['DEBIT', 'CREDIT'], true)) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->transactionTypeModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $debitCoaId  = (int) ($this->request->getPost('debit_coa_id') ?: 0);
        $creditCoaId = (int) ($this->request->getPost('credit_coa_id') ?: 0);
        // Keep legacy coa_id synced with primary revenue/offset COA (CR for DEBIT charges, DR for CREDIT allowances)
        $legacyCoaId = ($type === 'DEBIT')
            ? ($creditCoaId ?: (int) ($this->request->getPost('coa_id') ?: 0))
            : ($debitCoaId ?: ($creditCoaId ?: (int) ($this->request->getPost('coa_id') ?: 0)));

        $payload = [
            'code'          => $code,
            'name'          => $name,
            'type'          => $type,
            'coa_id'        => $legacyCoaId > 0 ? $legacyCoaId : null,
            'debit_coa_id'  => $debitCoaId > 0 ? $debitCoaId : null,
            'credit_coa_id' => $creditCoaId > 0 ? $creditCoaId : null,
        ];

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->transactionTypeModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->transactionTypeModel->insert($payload);
        }

        return redirect()->to('setup/finance/transaction-types')->with('success', ld('App.tx_type_created'));
    }

    public function update($id)
    {
        $id       = (int) $id;
        $existing = $this->transactionTypeModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/finance/transaction-types')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        $type = strtoupper(trim((string) ($this->request->getPost('type') ?: $existing['type'])));

        if ($code === '' || $name === '' || ! in_array($type, ['DEBIT', 'CREDIT'], true)) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->transactionTypeModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $debitCoaId  = (int) ($this->request->getPost('debit_coa_id') ?: 0);
        $creditCoaId = (int) ($this->request->getPost('credit_coa_id') ?: 0);
        $legacyCoaId = ($type === 'DEBIT')
            ? ($creditCoaId ?: (int) ($this->request->getPost('coa_id') ?: 0))
            : ($debitCoaId ?: ($creditCoaId ?: (int) ($this->request->getPost('coa_id') ?: 0)));

        $this->transactionTypeModel->update($id, [
            'code'          => $code,
            'name'          => $name,
            'type'          => $type,
            'coa_id'        => $legacyCoaId > 0 ? $legacyCoaId : null,
            'debit_coa_id'  => $debitCoaId > 0 ? $debitCoaId : null,
            'credit_coa_id' => $creditCoaId > 0 ? $creditCoaId : null,
        ]);

        return redirect()->to('setup/finance/transaction-types')->with('success', ld('App.tx_type_updated'));
    }

    public function delete($id)
    {
        $id   = (int) $id;
        $item = $this->transactionTypeModel->find($id);
        if (! $item) {
            return redirect()->to('setup/finance/transaction-types')->with('error', ld('App.no_data'));
        }

        $db = \Config\Database::connect();
        $usedFolio = $db->table('pms_folios')->where('transaction_type_id', $id)->where('deleted_at', null)->countAllResults();
        $usedBreak = $db->table('pms_rate_plan_breakdowns')->where('transaction_type_id', $id)->countAllResults();

        if ($usedFolio > 0 || $usedBreak > 0) {
            return redirect()->to('setup/finance/transaction-types')->with('error', ld('App.err_tx_type_in_use'));
        }

        $this->transactionTypeModel->delete($id);

        return redirect()->to('setup/finance/transaction-types')->with('success', ld('App.tx_type_deleted'));
    }
}
