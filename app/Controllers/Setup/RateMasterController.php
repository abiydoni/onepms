<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\ExtraChargeModel;
use App\Models\PackageBreakdownModel;
use App\Models\RatePlanModel;
use App\Models\RoomRateBreakdownModel;
use App\Models\RoomRateModel;
use App\Models\RoomRateTypeModel;
use App\Models\RoomTypeModel;
use App\Models\TaxServiceModel;
use App\Models\TransactionTypeModel;

class RateMasterController extends BaseController
{
    protected RoomRateModel $roomRateModel;
    protected RoomRateTypeModel $roomRateTypeModel;
    protected RoomRateBreakdownModel $roomRateBreakdownModel;
    protected PackageBreakdownModel $packageBreakdownModel;
    protected ExtraChargeModel $extraChargeModel;
    protected RoomTypeModel $roomTypeModel;
    protected RatePlanModel $ratePlanModel;
    protected TransactionTypeModel $txTypeModel;

    public function __construct()
    {
        $this->roomRateModel          = new RoomRateModel();
        $this->roomRateTypeModel      = new RoomRateTypeModel();
        $this->roomRateBreakdownModel = new RoomRateBreakdownModel();
        $this->packageBreakdownModel  = new PackageBreakdownModel();
        $this->extraChargeModel       = new ExtraChargeModel();
        $this->roomTypeModel          = new RoomTypeModel();
        $this->ratePlanModel          = new RatePlanModel();
        $this->txTypeModel            = new TransactionTypeModel();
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

        $rates      = $this->roomRateModel->getFilteredRates($filters);
        $rateIds    = array_map('intval', array_column($rates, 'id'));
        $pkgByRate  = ! empty($rateIds) ? $this->roomRateBreakdownModel->getGroupedByRoomRateIds($rateIds) : [];
        foreach ($rates as &$rateRow) {
            $rateRow['packages'] = $pkgByRate[(int) $rateRow['id']] ?? [];
        }
        unset($rateRow);

        return view('setup/rate_master/room_rates', array_merge($this->viewData, [
            'title'                => ld('App.room_rate_master'),
            'rates'                => $rates,
            'filters'              => $filters,
            'room_types'           => $this->roomTypeModel->where('is_active', 1)->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll(),
            'rate_plans'           => $this->ratePlanModel->where('is_active', 1)->orderBy('code', 'ASC')->findAll(),
            'package_breakdowns'   => $this->packageBreakdownModel->getAllWithRelations(null, true),
            'coas'                 => $coas,
            'global_tax_inclusive' => (new TaxServiceModel())->isGlobalTaxInclusive(),
        ]));
    }

    public function storeRoomRate()
    {
        $isId       = service('request')->getLocale() === 'id';
        $code       = strtoupper(trim((string) $this->request->getPost('code')));
        $name       = trim((string) $this->request->getPost('name'));
        $typePrices = $this->extractRoomTypePricesFromPost();

        if ($code === '' || $name === '' || empty($typePrices)) {
            return redirect()->back()->withInput()->with('error', empty($typePrices)
                ? ($isId ? 'Tambahkan minimal 1 Tipe Kamar beserta harganya.' : 'Please add at least 1 Room Type with its price.')
                : ld('App.err_code_name_required'));
        }

        $exists = $this->roomRateModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildRoomRatePayload($code, $name, $typePrices);

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $savedRateId = (int) $exists['id'];
            $this->roomRateModel->withDeleted()->update($savedRateId, $payload);
        } else {
            $savedRateId = (int) $this->roomRateModel->insert($payload, true);
        }

        $touchedTypes = $this->roomRateTypeModel->syncForRoomRate($savedRateId, $typePrices);
        $this->roomRateBreakdownModel->syncForRoomRate($savedRateId, (array) ($this->request->getPost('packages') ?? []));
        foreach ($touchedTypes as $tid) {
            $this->roomRateModel->syncBasePriceToRoomType((int) $tid);
        }

        return redirect()->to('setup/room-rate')->with('success', ld('App.room_rate_created'));
    }

    public function updateRoomRate($id)
    {
        $isId     = service('request')->getLocale() === 'id';
        $id       = (int) $id;
        $existing = $this->roomRateModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/room-rate')->with('error', ld('App.no_data'));
        }

        $code       = strtoupper(trim((string) $this->request->getPost('code')));
        $name       = trim((string) $this->request->getPost('name'));
        $typePrices = $this->extractRoomTypePricesFromPost();

        if ($code === '' || $name === '' || empty($typePrices)) {
            return redirect()->back()->withInput()->with('error', empty($typePrices)
                ? ($isId ? 'Tambahkan minimal 1 Tipe Kamar beserta harganya.' : 'Please add at least 1 Room Type with its price.')
                : ld('App.err_code_name_required'));
        }

        $dup = $this->roomRateModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $this->roomRateModel->update($id, $this->buildRoomRatePayload($code, $name, $typePrices, $existing));
        $touchedTypes = $this->roomRateTypeModel->syncForRoomRate($id, $typePrices);
        if (! empty($existing['room_type_id'])) {
            $touchedTypes[] = (int) $existing['room_type_id'];
        }
        $this->roomRateBreakdownModel->syncForRoomRate($id, (array) ($this->request->getPost('packages') ?? []));
        foreach (array_unique($touchedTypes) as $tid) {
            $this->roomRateModel->syncBasePriceToRoomType((int) $tid);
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
        $this->syncBasePricesForRate($id, (int) ($item['room_type_id'] ?? 0));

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
        $this->syncBasePricesForRate($id, (int) ($item['room_type_id'] ?? 0));

        return redirect()->to('setup/room-rate')->with('success', ld('App.room_rate_deleted'));
    }

    private function syncBasePricesForRate(int $roomRateId, int $fallbackTypeId = 0): void
    {
        $grouped = $this->roomRateTypeModel->getGroupedByRoomRateIds([$roomRateId]);
        $tids    = [];
        foreach ($grouped[$roomRateId] ?? [] as $row) {
            $tids[(int) $row['room_type_id']] = true;
        }
        if ($fallbackTypeId > 0) {
            $tids[$fallbackTypeId] = true;
        }
        foreach (array_keys($tids) as $tid) {
            $this->roomRateModel->syncBasePriceToRoomType((int) $tid);
        }
    }

    private function extractRoomTypePricesFromPost(): array
    {
        $posted = (array) ($this->request->getPost('room_type_prices') ?? []);
        $clean  = [];
        $seen   = [];

        foreach ($posted as $row) {
            if (! is_array($row)) {
                continue;
            }
            $rtId = (int) ($row['room_type_id'] ?? 0);
            if ($rtId <= 0 || isset($seen[$rtId])) {
                continue;
            }
            $seen[$rtId] = true;
            $wd = $this->parseMoney($row['weekday_rate'] ?? 0);
            $we = isset($row['weekend_rate']) && trim((string) $row['weekend_rate']) !== ''
                ? $this->parseMoney($row['weekend_rate'])
                : $wd;
            $eb = $this->parseMoney($row['extra_bed_rate'] ?? 0);

            $clean[] = [
                'room_type_id'   => $rtId,
                'weekday_rate'   => $wd,
                'weekend_rate'   => $we,
                'extra_bed_rate' => $eb,
            ];
        }

        // Backward-compatible fallback if single room_type_id was posted
        if (empty($clean)) {
            $singleRt = (int) ($this->request->getPost('room_type_id') ?? 0);
            if ($singleRt > 0) {
                $wd = $this->parseMoney($this->request->getPost('weekday_rate'));
                $clean[] = [
                    'room_type_id'   => $singleRt,
                    'weekday_rate'   => $wd,
                    'weekend_rate'   => $this->parseMoney($this->request->getPost('weekend_rate') ?: $wd),
                    'extra_bed_rate' => $this->parseMoney($this->request->getPost('extra_bed_rate')),
                ];
            }
        }

        return $clean;
    }

    private function buildRoomRatePayload(string $code, string $name, array $typePrices, ?array $existing = null): array
    {
        $season = (string) ($this->request->getPost('season_type') ?: 'regular');
        if (! in_array($season, ['regular', 'weekend', 'high_season', 'peak_season', 'corporate', 'promo'], true)) {
            $season = 'regular';
        }

        $ratePlanId = (int) ($this->request->getPost('rate_plan_id') ?: 0);
        $coaId      = (int) ($this->request->getPost('coa_id') ?: 0);
        $validFrom  = trim((string) ($this->request->getPost('valid_from') ?? ''));
        $validTo    = trim((string) ($this->request->getPost('valid_to') ?? ''));

        // Primary room_type_id = single type if only 1 attached, else NULL (multi-type)
        $primaryRoomTypeId = count($typePrices) === 1 ? (int) $typePrices[0]['room_type_id'] : null;
        $minWd = min(array_column($typePrices, 'weekday_rate'));
        $minWe = min(array_column($typePrices, 'weekend_rate'));
        $minEb = min(array_column($typePrices, 'extra_bed_rate'));

        return [
            'code'             => substr($code, 0, 30),
            'name'             => $name,
            'room_type_id'     => $primaryRoomTypeId,
            'rate_plan_id'     => $ratePlanId > 0 ? $ratePlanId : null,
            'coa_id'           => $coaId > 0 ? $coaId : null,
            'season_type'      => $season,
            'weekday_rate'     => $minWd,
            'weekend_rate'     => $minWe,
            'extra_bed_rate'   => $minEb,
            'valid_from'       => $validFrom !== '' ? $validFrom : null,
            'valid_to'         => $validTo !== '' ? $validTo : null,
            'is_taxable'       => $this->request->getPost('is_taxable') ? 1 : 0,
            'is_serviceable'   => $this->request->getPost('is_serviceable') ? 1 : 0,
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
            'is_serviceable'      => $this->request->getPost('is_serviceable') ? 1 : 0,
            'is_tax_inclusive'    => $this->request->getPost('is_tax_inclusive') ? 1 : 0,
            'description'         => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'          => (int) ($this->request->getPost('sort_order') ?? ($existing['sort_order'] ?? 0)),
            'is_active'           => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) ($existing['is_active'] ?? 1),
        ];
    }

    // =========================================================================
    // 3. MASTER PACKAGE BREAKDOWNS (setup/package-breakdown)
    // =========================================================================

    public function packageBreakdowns()
    {
        $isId = service('request')->getLocale() === 'id';
        $cat  = (string) ($this->request->getGet('category') ?? '');

        $coas = \Config\Database::connect()->table('pms_coa')
            ->where('is_active', 1)
            ->orderBy('code', 'ASC')
            ->get()
            ->getResultArray();

        $items = $this->packageBreakdownModel->getAllWithRelations($cat !== '' ? $cat : null, false);

        // Count how many Room Rates currently use each package breakdown
        $usageRows = \Config\Database::connect()->table('pms_room_rate_breakdowns rrb')
            ->select('rrb.package_breakdown_id, COUNT(DISTINCT rrb.room_rate_id) AS rate_count')
            ->join('pms_room_rates rr', 'rr.id = rrb.room_rate_id AND rr.deleted_at IS NULL')
            ->groupBy('rrb.package_breakdown_id')
            ->get()
            ->getResultArray();
        $usageMap = [];
        foreach ($usageRows as $ur) {
            $usageMap[(int) $ur['package_breakdown_id']] = (int) $ur['rate_count'];
        }
        foreach ($items as &$it) {
            $it['used_in_rates'] = $usageMap[(int) $it['id']] ?? 0;
        }
        unset($it);

        return view('setup/rate_master/package_breakdowns', array_merge($this->viewData, [
            'title'                => $isId ? 'Master Breakdown / Package' : 'Package Breakdowns Master',
            'items'                => $items,
            'active_category'      => $cat,
            'categories'           => PackageBreakdownModel::CATEGORIES,
            'tx_types'             => $this->txTypeModel->where('type', 'DEBIT')->orderBy('code', 'ASC')->findAll(),
            'coas'                 => $coas,
            'global_tax_inclusive' => (new TaxServiceModel())->isGlobalTaxInclusive(),
        ]));
    }

    public function storePackageBreakdown()
    {
        $isId = service('request')->getLocale() === 'id';
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->packageBreakdownModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildPackageBreakdownPayload($code, $name);

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->packageBreakdownModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->packageBreakdownModel->insert($payload);
        }

        return redirect()->to('setup/package-breakdown')->with('success', $isId
            ? 'Master Breakdown berhasil ditambahkan.'
            : 'Package Breakdown created successfully.');
    }

    public function updatePackageBreakdown($id)
    {
        $isId     = service('request')->getLocale() === 'id';
        $id       = (int) $id;
        $existing = $this->packageBreakdownModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/package-breakdown')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->packageBreakdownModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $this->packageBreakdownModel->update($id, $this->buildPackageBreakdownPayload($code, $name, $existing));

        return redirect()->to('setup/package-breakdown')->with('success', $isId
            ? 'Master Breakdown berhasil diperbarui.'
            : 'Package Breakdown updated successfully.');
    }

    public function togglePackageBreakdown($id)
    {
        $id   = (int) $id;
        $item = $this->packageBreakdownModel->find($id);
        if (! $item) {
            return redirect()->to('setup/package-breakdown')->with('error', ld('App.no_data'));
        }

        $this->packageBreakdownModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/package-breakdown')->with('success', ld('App.status_updated'));
    }

    public function deletePackageBreakdown($id)
    {
        $isId = service('request')->getLocale() === 'id';
        $id   = (int) $id;
        $item = $this->packageBreakdownModel->find($id);
        if (! $item) {
            return redirect()->to('setup/package-breakdown')->with('error', ld('App.no_data'));
        }

        $usedCount = \Config\Database::connect()->table('pms_room_rate_breakdowns rrb')
            ->join('pms_room_rates rr', 'rr.id = rrb.room_rate_id AND rr.deleted_at IS NULL')
            ->where('rrb.package_breakdown_id', $id)
            ->countAllResults();

        if ($usedCount > 0) {
            return redirect()->to('setup/package-breakdown')->with('error', $isId
                ? "Master Breakdown sedang dipakai di {$usedCount} Tarif Kamar. Lepas dulu dari Tarif Kamar atau nonaktifkan saja."
                : "Package Breakdown is used by {$usedCount} Room Rate(s). Detach it first or deactivate instead.");
        }

        $this->packageBreakdownModel->delete($id);

        return redirect()->to('setup/package-breakdown')->with('success', $isId
            ? 'Master Breakdown berhasil dihapus.'
            : 'Package Breakdown deleted.');
    }

    private function buildPackageBreakdownPayload(string $code, string $name, ?array $existing = null): array
    {
        $cat = (string) ($this->request->getPost('category') ?: 'fnb');
        if (! array_key_exists($cat, PackageBreakdownModel::CATEGORIES)) {
            $cat = 'other';
        }

        $txId  = (int) ($this->request->getPost('transaction_type_id') ?: 0);
        $coaId = (int) ($this->request->getPost('coa_id') ?: 0);
        if ($coaId <= 0 && $txId > 0) {
            $txRow = $this->txTypeModel->find($txId);
            if ($txRow) {
                $coaId = (int) ($txRow['credit_coa_id'] ?: ($txRow['coa_id'] ?? 0));
            }
        }

        return [
            'code'                => substr($code, 0, 30),
            'name'                => $name,
            'category'            => $cat,
            'transaction_type_id' => $txId > 0 ? $txId : null,
            'coa_id'              => $coaId > 0 ? $coaId : null,
            'default_amount'      => $this->parseMoney($this->request->getPost('default_amount')),
            'is_percentage'       => (int) ($this->request->getPost('is_percentage') ?? 0) === 1 ? 1 : 0,
            'is_taxable'          => $this->request->getPost('is_taxable') ? 1 : 0,
            'is_serviceable'      => $this->request->getPost('is_serviceable') ? 1 : 0,
            'is_tax_inclusive'    => $this->request->getPost('is_tax_inclusive') ? 1 : 0,
            'notes'               => trim((string) ($this->request->getPost('notes') ?? '')) ?: null,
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
