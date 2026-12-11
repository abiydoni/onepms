<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\ExtraChargeModel;
use App\Models\RatePlanModel;
use App\Models\RoomRateModel;
use App\Models\RoomTypeModel;
use App\Models\TaxServiceModel;
use App\Models\TransactionTypeModel;

class RateMasterController extends BaseController
{
    protected RoomRateModel $roomRateModel;
    protected ExtraChargeModel $extraChargeModel;
    protected RoomTypeModel $roomTypeModel;
    protected RatePlanModel $ratePlanModel;
    protected TransactionTypeModel $txTypeModel;

    public function __construct()
    {
        $this->roomRateModel    = new RoomRateModel();
        $this->extraChargeModel = new ExtraChargeModel();
        $this->roomTypeModel    = new RoomTypeModel();
        $this->ratePlanModel    = new RatePlanModel();
        $this->txTypeModel      = new TransactionTypeModel();
    }

    // =========================================================================
    // 1. ROOM RATES (setup/room-rate)
    // =========================================================================

    public function roomRates()
    {
        $filters = [
            'room_type_id' => $this->request->getGet('room_type_id'),
            'rate_plan_id' => $this->request->getGet('rate_plan_id'),
            'season_type'  => $this->request->getGet('season_type'),
        ];

        $coas = \Config\Database::connect()->table('pms_coa')
            ->where('is_active', 1)
            ->orderBy('code', 'ASC')
            ->get()->getResultArray();

        return view('setup/rate_master/room_rates', array_merge($this->viewData, [
            'title'                => ld('App.room_rate_master'),
            'rates'                => $this->roomRateModel->getFilteredRates($filters),
            'filters'              => $filters,
            'room_types'           => $this->roomTypeModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll(),
            'rate_plans'           => $this->ratePlanModel->where('is_active', 1)->orderBy('code', 'ASC')->findAll(),
            'coas'                 => $coas,
            'global_tax_inclusive' => (new TaxServiceModel())->isGlobalTaxInclusive(),
        ]));
    }

    public function storeRoomRate()
    {
        $code       = strtoupper(trim((string) $this->request->getPost('code')));
        $name       = trim((string) $this->request->getPost('name'));
        $roomTypeId = (int) $this->request->getPost('room_type_id');

        if ($code === '' || $name === '' || $roomTypeId <= 0) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->roomRateModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildRoomRatePayload($code, $name, $roomTypeId);

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->roomRateModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->roomRateModel->insert($payload);
        }

        $this->roomRateModel->syncBasePriceToRoomType($roomTypeId);

        return redirect()->to('setup/room-rate')->with('success', ld('App.room_rate_created'));
    }

    public function updateRoomRate($id)
    {
        $id       = (int) $id;
        $existing = $this->roomRateModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/room-rate')->with('error', ld('App.no_data'));
        }

        $code       = strtoupper(trim((string) $this->request->getPost('code')));
        $name       = trim((string) $this->request->getPost('name'));
        $roomTypeId = (int) $this->request->getPost('room_type_id');

        if ($code === '' || $name === '' || $roomTypeId <= 0) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->roomRateModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $this->roomRateModel->update($id, $this->buildRoomRatePayload($code, $name, $roomTypeId, $existing));
        $this->roomRateModel->syncBasePriceToRoomType($roomTypeId);
        if ((int) $existing['room_type_id'] !== $roomTypeId) {
            $this->roomRateModel->syncBasePriceToRoomType((int) $existing['room_type_id']);
        }

        return redirect()->to('setup/room-rate')->with('success', ld('App.room_rate_updated'));
    }

    public function toggleRoomRate($id)
    {
        $id   = (int) $id;
        $item = $this->roomRateModel->find($id);
        if (! $item) {
            return redirect()->to('setup/room-rate')->with('error', ld('App.no_data'));
        }

        $this->roomRateModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);
        $this->roomRateModel->syncBasePriceToRoomType((int) $item['room_type_id']);

        return redirect()->to('setup/room-rate')->with('success', ld('App.status_updated'));
    }

    public function deleteRoomRate($id)
    {
        $id   = (int) $id;
        $item = $this->roomRateModel->find($id);
        if (! $item) {
            return redirect()->to('setup/room-rate')->with('error', ld('App.no_data'));
        }

        $this->roomRateModel->delete($id);
        $this->roomRateModel->syncBasePriceToRoomType((int) $item['room_type_id']);

        return redirect()->to('setup/room-rate')->with('success', ld('App.room_rate_deleted'));
    }

    private function buildRoomRatePayload(string $code, string $name, int $roomTypeId, ?array $existing = null): array
    {
        $season = (string) ($this->request->getPost('season_type') ?: 'regular');
        if (! in_array($season, ['regular', 'weekend', 'high_season', 'peak_season', 'corporate', 'promo'], true)) {
            $season = 'regular';
        }

        $ratePlanId = (int) ($this->request->getPost('rate_plan_id') ?: 0);
        $coaId      = (int) ($this->request->getPost('coa_id') ?: 0);
        $validFrom  = trim((string) ($this->request->getPost('valid_from') ?? ''));
        $validTo    = trim((string) ($this->request->getPost('valid_to') ?? ''));

        return [
            'code'             => substr($code, 0, 30),
            'name'             => $name,
            'room_type_id'     => $roomTypeId,
            'rate_plan_id'     => $ratePlanId > 0 ? $ratePlanId : null,
            'coa_id'           => $coaId > 0 ? $coaId : null,
            'season_type'      => $season,
            'weekday_rate'     => $this->parseMoney($this->request->getPost('weekday_rate')),
            'weekend_rate'     => $this->parseMoney($this->request->getPost('weekend_rate')),
            'extra_bed_rate'   => $this->parseMoney($this->request->getPost('extra_bed_rate')),
            'valid_from'       => $validFrom !== '' ? $validFrom : null,
            'valid_to'         => $validTo !== '' ? $validTo : null,
            'is_tax_inclusive' => $this->request->getPost('is_tax_inclusive') ? 1 : 0,
            'notes'            => trim((string) ($this->request->getPost('notes') ?? '')) ?: null,
            'is_active'        => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) ($existing['is_active'] ?? 1),
        ];
    }

    // =========================================================================
    // 2. EXTRA CHARGES (setup/extra-charge)
    // =========================================================================

    public function extraCharges()
    {
        $cat = $this->request->getGet('category');

        $coas = \Config\Database::connect()->table('pms_coa')
            ->where('is_active', 1)
            ->orderBy('code', 'ASC')
            ->get()->getResultArray();

        return view('setup/rate_master/extra_charges', array_merge($this->viewData, [
            'title'                => ld('App.extra_charge_master'),
            'charges'              => $this->extraChargeModel->getAllWithTxType($cat ?: null),
            'active_category'      => $cat ?: '',
            'tx_types'             => $this->txTypeModel->where('type', 'DEBIT')->orderBy('code', 'ASC')->findAll(),
            'coas'                 => $coas,
            'global_tax_inclusive' => (new TaxServiceModel())->isGlobalTaxInclusive(),
        ]));
    }

    public function storeExtraCharge()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->extraChargeModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildExtraChargePayload($code, $name);

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->extraChargeModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->extraChargeModel->insert($payload);
        }

        return redirect()->to('setup/extra-charge')->with('success', ld('App.extra_charge_created'));
    }

    public function updateExtraCharge($id)
    {
        $id       = (int) $id;
        $existing = $this->extraChargeModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/extra-charge')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->extraChargeModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $this->extraChargeModel->update($id, $this->buildExtraChargePayload($code, $name, $existing));

        return redirect()->to('setup/extra-charge')->with('success', ld('App.extra_charge_updated'));
    }

    public function toggleExtraCharge($id)
    {
        $id   = (int) $id;
        $item = $this->extraChargeModel->find($id);
        if (! $item) {
            return redirect()->to('setup/extra-charge')->with('error', ld('App.no_data'));
        }

        $this->extraChargeModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/extra-charge')->with('success', ld('App.status_updated'));
    }

    public function deleteExtraCharge($id)
    {
        $id   = (int) $id;
        $item = $this->extraChargeModel->find($id);
        if (! $item) {
            return redirect()->to('setup/extra-charge')->with('error', ld('App.no_data'));
        }

        $this->extraChargeModel->delete($id);

        return redirect()->to('setup/extra-charge')->with('success', ld('App.extra_charge_deleted'));
    }

    private function buildExtraChargePayload(string $code, string $name, ?array $existing = null): array
    {
        $cat = (string) ($this->request->getPost('category') ?: 'room');
        if (! in_array($cat, ['room', 'fnb', 'transport', 'laundry', 'facility', 'other'], true)) {
            $cat = 'room';
        }

        $unit = (string) ($this->request->getPost('charge_unit') ?: 'per_item');
        if (! in_array($unit, ['per_night', 'per_stay', 'per_pax', 'per_hour', 'per_item'], true)) {
            $unit = 'per_item';
        }

        $txId  = (int) ($this->request->getPost('transaction_type_id') ?: 0);
        $coaId = (int) ($this->request->getPost('coa_id') ?: 0);
        if ($coaId <= 0 && $txId > 0) {
            $txRow = $this->txTypeModel->find($txId);
            if ($txRow && ! empty($txRow['coa_id'])) {
                $coaId = (int) $txRow['coa_id'];
            }
        }

        return [
            'code'                => substr($code, 0, 30),
            'name'                => $name,
            'category'            => $cat,
            'price'               => $this->parseMoney($this->request->getPost('price')),
            'charge_unit'         => $unit,
            'transaction_type_id' => $txId > 0 ? $txId : null,
            'coa_id'              => $coaId > 0 ? $coaId : null,
            'is_taxable'          => $this->request->getPost('is_taxable') ? 1 : 0,
            'is_tax_inclusive'    => $this->request->getPost('is_tax_inclusive') ? 1 : 0,
            'description'         => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'          => (int) ($this->request->getPost('sort_order') ?? ($existing['sort_order'] ?? 0)),
            'is_active'           => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) ($existing['is_active'] ?? 1),
        ];
    }

    private function parseMoney($value): float
    {
        $clean = preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) ($value ?? '0')));
        return is_numeric($clean) ? (float) $clean : 0.00;
    }
}
