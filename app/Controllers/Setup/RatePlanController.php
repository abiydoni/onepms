<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\RatePlanBreakdownModel;
use App\Models\RatePlanModel;
use App\Models\TransactionTypeModel;

class RatePlanController extends BaseController
{
    protected RatePlanModel $ratePlanModel;
    protected RatePlanBreakdownModel $breakdownModel;
    protected TransactionTypeModel $transactionTypeModel;

    public function __construct()
    {
        $this->ratePlanModel        = new RatePlanModel();
        $this->breakdownModel       = new RatePlanBreakdownModel();
        $this->transactionTypeModel = new TransactionTypeModel();
    }

    public function index()
    {
        $ratePlans = $this->ratePlanModel->orderBy('code', 'ASC')->findAll();
        foreach ($ratePlans as &$rp) {
            $rp['breakdowns'] = $this->breakdownModel
                ->select('pms_rate_plan_breakdowns.*, pms_transaction_types.code AS transaction_code, pms_transaction_types.name AS transaction_name')
                ->join('pms_transaction_types', 'pms_transaction_types.id = pms_rate_plan_breakdowns.transaction_type_id', 'left')
                ->where('rate_plan_id', $rp['id'])
                ->findAll();
        }
        unset($rp);

        return view('setup/rate_plan/index', array_merge($this->viewData, [
            'title'             => ld('App.rate_plans_title'),
            'rate_plans'        => $ratePlans,
            'transaction_types' => $this->transactionTypeModel->orderBy('code', 'ASC')->findAll(),
        ]));
    }

    public function store()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->ratePlanModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = [
            'code'        => $code,
            'name'        => $name,
            'description' => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'is_active'   => $this->request->getPost('is_active') !== null ? (int) ((bool) $this->request->getPost('is_active')) : 1,
        ];

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->ratePlanModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->ratePlanModel->insert($payload);
        }

        return redirect()->to('setup/room/rates')->with('success', ld('App.rate_plan_created'));
    }

    public function update($id)
    {
        $id       = (int) $id;
        $existing = $this->ratePlanModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/room/rates')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->ratePlanModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $this->ratePlanModel->update($id, [
            'code'        => $code,
            'name'        => $name,
            'description' => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'is_active'   => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) $existing['is_active'],
        ]);

        return redirect()->to('setup/room/rates')->with('success', ld('App.rate_plan_updated'));
    }

    public function toggle($id)
    {
        $id   = (int) $id;
        $item = $this->ratePlanModel->find($id);
        if (! $item) {
            return redirect()->to('setup/room/rates')->with('error', ld('App.no_data'));
        }

        $this->ratePlanModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/room/rates')->with('success', ld('App.status_updated'));
    }

    public function delete($id)
    {
        $id   = (int) $id;
        $item = $this->ratePlanModel->find($id);
        if (! $item) {
            return redirect()->to('setup/room/rates')->with('error', ld('App.no_data'));
        }

        $db = \Config\Database::connect();
        $usedRates = $db->table('pms_room_rates')->where('rate_plan_id', $id)->where('deleted_at', null)->countAllResults();
        $usedRes   = $db->table('pms_reservation_rooms')->where('rate_plan_id', $id)->where('deleted_at', null)->countAllResults();

        if ($usedRates > 0 || $usedRes > 0) {
            return redirect()->to('setup/room/rates')->with('error', ld('App.err_rate_plan_in_use'));
        }

        $this->ratePlanModel->delete($id);

        return redirect()->to('setup/room/rates')->with('success', ld('App.rate_plan_deleted'));
    }

    public function storeBreakdown($ratePlanId)
    {
        $ratePlanId = (int) $ratePlanId;
        $txId       = (int) $this->request->getPost('transaction_type_id');
        $rawAmt     = preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) ($this->request->getPost('amount') ?? '0')));

        if ($ratePlanId <= 0 || $txId <= 0) {
            return redirect()->to('setup/room/rates')->with('error', ld('App.err_code_name_required'));
        }

        $this->breakdownModel->insert([
            'rate_plan_id'        => $ratePlanId,
            'transaction_type_id' => $txId,
            'amount'              => is_numeric($rawAmt) ? (float) $rawAmt : 0.00,
            'is_percentage'       => (int) ($this->request->getPost('is_percentage') ?? 0),
        ]);

        return redirect()->to('setup/room/rates')->with('success', ld('App.breakdown_added'));
    }

    public function deleteBreakdown($id)
    {
        $this->breakdownModel->delete((int) $id);

        return redirect()->to('setup/room/rates')->with('success', ld('App.breakdown_deleted'));
    }
}
