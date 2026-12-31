<?php

namespace App\Controllers\Engineering;

use App\Controllers\BaseController;
use App\Models\ActivityLogModel;
use App\Models\BranchModel;
use App\Models\EngEnergyLogModel;
use App\Models\EngUtilityConfigModel;

class EnergyController extends BaseController
{
    protected EngEnergyLogModel     $energyModel;
    protected EngUtilityConfigModel $utilityConfigModel;
    protected BranchModel           $branchModel;

    public function __construct()
    {
        $this->energyModel        = new EngEnergyLogModel();
        $this->utilityConfigModel = new EngUtilityConfigModel();
        $this->branchModel        = new BranchModel();
    }

    /**
     * Resolve target property/branch ID respecting property-scoped RBAC.
     */
    private function resolveTargetBranchId(?int $requestedBranchId = null): ?int
    {
        if (! $this->canAccessAllBranches()) {
            return $this->getScopedBranchId();
        }
        if ($requestedBranchId !== null && $requestedBranchId > 0) {
            return $requestedBranchId;
        }
        if (! empty($this->viewData['active_branch_id'])) {
            return (int) $this->viewData['active_branch_id'];
        }
        $main = $this->branchModel->where('is_active', 1)->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->first();

        return $main ? (int) $main['id'] : null;
    }

    /** GET /engineering/utility-setup */
    public function utilitySetup()
    {
        $reqBranchId = (int) ($this->request->getGet('branch_id') ?: 0);
        $branchId    = $this->resolveTargetBranchId($reqBranchId ?: null);
        $config      = $this->utilityConfigModel->getEffectiveConfig($branchId);

        $branches = $this->canAccessAllBranches()
            ? $this->branchModel->getActiveBranches()
            : (! empty($this->viewData['active_branch']) ? [$this->viewData['active_branch']] : []);

        // Selected branch info
        $selectedBranch = null;
        foreach ($branches as $b) {
            if ((int) $b['id'] === (int) $branchId) {
                $selectedBranch = $b;
                break;
            }
        }
        if (empty($config['city_name']) && ! empty($selectedBranch['city'])) {
            $config['city_name'] = (string) $selectedBranch['city'];
        }

        // Month-to-date Engineering utility cost breakdown from pms_eng_energy_logs
        $bizDate    = $this->getBusinessDate();
        $monthStart = date('Y-m-01', strtotime($bizDate));
        $db         = \Config\Database::connect();
        $hasSubType = $db->fieldExists('sub_type', 'pms_eng_energy_logs');
        $hasBranch  = $db->fieldExists('branch_id', 'pms_eng_energy_logs');

        $mtdBuilder = $db->table('pms_eng_energy_logs')
            ->where('deleted_at', null)
            ->where('log_date >=', $monthStart)
            ->where('log_date <=', $bizDate);
        if ($hasBranch && $branchId) {
            $mtdBuilder->groupStart()
                ->where('branch_id', $branchId)
                ->orWhere('branch_id', null)
                ->groupEnd();
        }
        $mtdLogs = $mtdBuilder->get()->getResultArray();

        $mtdSummary = [
            'lwbp_usage'  => 0.0, 'lwbp_cost'  => 0.0,
            'wbp_usage'   => 0.0, 'wbp_cost'   => 0.0,
            'elec_usage'  => 0.0, 'elec_cost'  => 0.0,
            'water_usage' => 0.0, 'water_cost' => 0.0,
            'gas_usage'   => 0.0, 'gas_cost'   => 0.0,
            'solar_usage' => 0.0, 'solar_cost' => 0.0,
            'total_cost'  => 0.0,
            'log_count'   => count($mtdLogs),
        ];

        foreach ($mtdLogs as $row) {
            $mt    = strtoupper((string) ($row['meter_type'] ?? ''));
            $st    = strtoupper((string) ($hasSubType ? ($row['sub_type'] ?? '') : ''));
            $usage = (float) ($row['usage_amount'] ?? 0);
            $cost  = (float) ($row['total_cost'] ?? 0);

            $mtdSummary['total_cost'] += $cost;

            if ($mt === 'ELECTRICITY') {
                $mtdSummary['elec_usage'] += $usage;
                $mtdSummary['elec_cost']  += $cost;
                if ($st === 'WBP') {
                    $mtdSummary['wbp_usage'] += $usage;
                    $mtdSummary['wbp_cost']  += $cost;
                } else {
                    $mtdSummary['lwbp_usage'] += $usage;
                    $mtdSummary['lwbp_cost']  += $cost;
                }
            } elseif ($mt === 'WATER') {
                $mtdSummary['water_usage'] += $usage;
                $mtdSummary['water_cost']  += $cost;
            } elseif ($mt === 'GAS_FUEL') {
                $unitLow = strtolower((string) ($row['unit'] ?? ''));
                $nameLow = strtolower((string) ($row['meter_name'] ?? ''));
                if ($st === 'GAS_KITCHEN' || ($st === '' && (str_contains($nameLow, 'gas') || str_contains($nameLow, 'lpg') || str_contains($unitLow, 'unit') || str_contains($unitLow, 'kg')))) {
                    $mtdSummary['gas_usage'] += $usage;
                    $mtdSummary['gas_cost']  += $cost;
                } else {
                    $mtdSummary['solar_usage'] += $usage;
                    $mtdSummary['solar_cost']  += $cost;
                }
            }
        }

        return view('engineering/energy/utility_setup', array_merge($this->viewData, [
            'title'          => pms_t('Setup Tarif Utilitas', 'Utility Price Configurations'),
            'config'         => $config,
            'branches'       => $branches,
            'selectedBranch' => $selectedBranch,
            'branchId'       => $branchId,
            'mtdSummary'     => $mtdSummary,
            'monthStart'     => $monthStart,
            'businessDate'   => $bizDate,
        ]));
    }

    /** POST /engineering/utility-setup/save */
    public function saveUtilitySetup()
    {
        $reqBranchId = (int) ($this->request->getPost('branch_id') ?: 0);
        $branchId    = $this->resolveTargetBranchId($reqBranchId ?: null);

        $cityName        = trim((string) $this->request->getPost('city_name')) ?: 'Jakarta';
        $ctMultiplier    = max(1, (float) $this->request->getPost('ct_multiplier'));
        $lwbpPrice       = max(0, (float) $this->request->getPost('lwbp_price'));
        $wbpPrice        = max(0, (float) $this->request->getPost('wbp_price'));
        $pdamWaterPrice  = max(0, (float) $this->request->getPost('pdam_water_price'));
        $gasKitchenPrice = max(0, (float) $this->request->getPost('gas_kitchen_price'));
        $gasKitchenUnit  = trim((string) $this->request->getPost('gas_kitchen_unit')) ?: 'unit';
        $solarFuelPrice  = max(0, (float) $this->request->getPost('solar_fuel_price'));
        $notes           = trim((string) $this->request->getPost('notes')) ?: null;

        $actorId = session('pms_user_id') ? (int) session('pms_user_id') : null;
        $payload = [
            'branch_id'         => $branchId,
            'city_name'         => $cityName,
            'ct_multiplier'     => round($ctMultiplier, 2),
            'lwbp_price'        => round($lwbpPrice, 2),
            'wbp_price'         => round($wbpPrice, 2),
            'pdam_water_price'  => round($pdamWaterPrice, 2),
            'gas_kitchen_price' => round($gasKitchenPrice, 2),
            'gas_kitchen_unit'  => $gasKitchenUnit,
            'solar_fuel_price'  => round($solarFuelPrice, 2),
            'notes'             => $notes,
            'updated_by'        => $actorId,
        ];

        $existing = $branchId
            ? $this->utilityConfigModel->where('branch_id', $branchId)->first()
            : $this->utilityConfigModel->where('branch_id', null)->first();

        if ($existing) {
            $this->utilityConfigModel->update((int) $existing['id'], $payload);
            $recId = (int) $existing['id'];
        } else {
            $payload['created_by'] = $actorId;
            $recId = (int) $this->utilityConfigModel->insert($payload, true);
        }

        ActivityLogModel::record(
            'UPDATE',
            'pms_eng_utility_configs',
            $recId,
            "Update Utility Price Config ({$cityName}): CT={$ctMultiplier}, LWBP={$lwbpPrice}, WBP={$wbpPrice}, PDAM={$pdamWaterPrice}, Gas={$gasKitchenPrice}, Solar={$solarFuelPrice}"
        );

        $qs = ($this->canAccessAllBranches() && $branchId) ? '?branch_id=' . $branchId : '';

        return redirect()->to('engineering/utility-setup' . $qs)->with('success', pms_t(
            "Konfigurasi tarif utilitas ({$cityName}) berhasil disimpan dan langsung aktif di seluruh halaman pencatatan Engineering.",
            "Utility price configurations ({$cityName}) saved and are now active across all Engineering metering pages."
        ));
    }

    /** POST /engineering/utility-setup/recalculate */
    public function recalculateCosts()
    {
        $reqBranchId = (int) ($this->request->getPost('branch_id') ?: 0);
        $branchId    = $this->resolveTargetBranchId($reqBranchId ?: null);
        $fromDate    = trim((string) ($this->request->getPost('from_date') ?: date('Y-m-01', strtotime($this->getBusinessDate()))));
        $toDate      = trim((string) ($this->request->getPost('to_date') ?: $this->getBusinessDate()));

        $cfg = $this->utilityConfigModel->getEffectiveConfig($branchId);
        $db  = \Config\Database::connect();

        $hasSubType = $db->fieldExists('sub_type', 'pms_eng_energy_logs');
        $hasCtCol   = $db->fieldExists('ct_multiplier', 'pms_eng_energy_logs');
        $hasRawCol  = $db->fieldExists('raw_diff', 'pms_eng_energy_logs');
        $hasBranch  = $db->fieldExists('branch_id', 'pms_eng_energy_logs');

        $qb = $db->table('pms_eng_energy_logs')
            ->where('deleted_at', null)
            ->where('log_date >=', $fromDate)
            ->where('log_date <=', $toDate);
        if ($hasBranch && $branchId) {
            $qb->groupStart()->where('branch_id', $branchId)->orWhere('branch_id', null)->groupEnd();
        }
        $rows    = $qb->get()->getResultArray();
        $updated = 0;

        foreach ($rows as $row) {
            $mt      = strtoupper((string) ($row['meter_type'] ?? ''));
            $st      = strtoupper((string) ($hasSubType ? ($row['sub_type'] ?? '') : ''));
            $rawDiff = max(0, (float) $row['curr_reading'] - (float) $row['prev_reading']);

            $ct   = 1.0;
            $rate = (float) $row['unit_rate'];

            if ($mt === 'ELECTRICITY') {
                if ($st === 'WBP') {
                    $ct   = (float) $cfg['ct_multiplier'];
                    $rate = (float) $cfg['wbp_price'];
                } elseif ($st === 'FLAT') {
                    $ct   = 1.0;
                    $rate = (float) $cfg['lwbp_price'];
                } else {
                    $ct   = (float) $cfg['ct_multiplier'];
                    $rate = (float) $cfg['lwbp_price'];
                }
            } elseif ($mt === 'WATER') {
                $rate = (float) $cfg['pdam_water_price'];
            } elseif ($mt === 'GAS_FUEL') {
                $nameLow = strtolower((string) ($row['meter_name'] ?? ''));
                $unitLow = strtolower((string) ($row['unit'] ?? ''));
                if ($st === 'GAS_KITCHEN' || ($st === '' && (str_contains($nameLow, 'gas') || str_contains($nameLow, 'lpg') || str_contains($unitLow, 'unit')))) {
                    $rate = (float) $cfg['gas_kitchen_price'];
                } else {
                    $rate = (float) $cfg['solar_fuel_price'];
                }
            }

            $usage = round($rawDiff * $ct, 2);
            $cost  = round($usage * $rate, 2);

            $patch = [
                'usage_amount' => $usage,
                'unit_rate'    => $rate,
                'total_cost'   => $cost,
                'updated_at'   => date('Y-m-d H:i:s'),
            ];
            if ($hasCtCol) {
                $patch['ct_multiplier'] = $ct;
            }
            if ($hasRawCol) {
                $patch['raw_diff'] = $rawDiff;
            }

            $db->table('pms_eng_energy_logs')->where('id', (int) $row['id'])->update($patch);
            $updated++;
        }

        ActivityLogModel::record('UPDATE', 'pms_eng_energy_logs', null, "Recalculate {$updated} energy logs ({$fromDate} s/d {$toDate}) dengan tarif utilitas terbaru.");

        $qs = ($this->canAccessAllBranches() && $branchId) ? '?branch_id=' . $branchId : '';

        return redirect()->to('engineering/utility-setup' . $qs)->with('success', pms_t(
            "{$updated} catatan meter periode {$fromDate} s/d {$toDate} berhasil dihitung ulang sesuai tarif standar terbaru.",
            "{$updated} meter log(s) from {$fromDate} to {$toDate} recalculated using the latest standard tariffs."
        ));
    }

    /** GET /engineering/electricity-log */
    public function electricity()
    {
        $branchId = $this->resolveTargetBranchId();
        $cfg      = $this->utilityConfigModel->getEffectiveConfig($branchId);

        return $this->renderEnergy(
            'ELECTRICITY',
            pms_t('Catat Meter Listrik', 'Electricity Meter Log'),
            'kWh',
            pms_t('Main PLN (LWBP/WBP)', 'Main PLN (LWBP/WBP)'),
            (float) $cfg['lwbp_price'],
            'engineering/electricity-log',
            $cfg,
            $branchId
        );
    }

    /** GET /engineering/water-log */
    public function water()
    {
        $branchId = $this->resolveTargetBranchId();
        $cfg      = $this->utilityConfigModel->getEffectiveConfig($branchId);

        return $this->renderEnergy(
            'WATER',
            pms_t('Catat Meter Air', 'Water Meter Log'),
            'm³',
            pms_t('PDAM Utama', 'Main PDAM Water Meter'),
            (float) $cfg['pdam_water_price'],
            'engineering/water-log',
            $cfg,
            $branchId
        );
    }

    /** GET /engineering/gas-fuel-log */
    public function gasFuel()
    {
        $branchId = $this->resolveTargetBranchId();
        $cfg      = $this->utilityConfigModel->getEffectiveConfig($branchId);

        return $this->renderEnergy(
            'GAS_FUEL',
            pms_t('Catat Gas & BBM', 'Gas & Fuel Log'),
            (string) ($cfg['gas_kitchen_unit'] ?: 'unit'),
            pms_t('Gas Kitchen (LPG)', 'Gas Kitchen (LPG)'),
            (float) $cfg['gas_kitchen_price'],
            'engineering/gas-fuel-log',
            $cfg,
            $branchId
        );
    }

    private function renderEnergy(
        string $meterType,
        string $title,
        string $defaultUnit,
        string $defaultMeter,
        float $defaultRate,
        string $routeBase,
        array $utilityConfig,
        ?int $branchId
    ) {
        $db        = \Config\Database::connect();
        $hasBranch = $db->fieldExists('branch_id', 'pms_eng_energy_logs');

        $qb = $db->table('pms_eng_energy_logs e')
            ->select('e.*, u.full_name AS recorder_name')
            ->join('pms_users u', 'u.id = e.recorded_by', 'left')
            ->where('e.deleted_at', null)
            ->where('e.meter_type', $meterType)
            ->orderBy('e.log_date', 'DESC')
            ->orderBy('e.id', 'DESC')
            ->limit(60);

        if ($hasBranch && ! $this->canAccessAllBranches() && $branchId) {
            $qb->groupStart()->where('e.branch_id', $branchId)->orWhere('e.branch_id', null)->groupEnd();
        }

        $logs = $qb->get()->getResultArray();

        $lastReading = ! empty($logs) ? (float) $logs[0]['curr_reading'] : 0.0;
        $totalUsage  = array_sum(array_map(static fn ($l) => (float) $l['usage_amount'], $logs));
        $totalCost   = array_sum(array_map(static fn ($l) => (float) $l['total_cost'], $logs));

        // Sub-type breakdowns for Electricity (LWBP vs WBP) and Gas & Fuel (Gas Kitchen vs Solar Fuel)
        $breakdown = [
            'lwbp_usage' => 0.0, 'lwbp_cost' => 0.0,
            'wbp_usage'  => 0.0, 'wbp_cost'  => 0.0,
            'gas_usage'  => 0.0, 'gas_cost'  => 0.0,
            'solar_usage'=> 0.0, 'solar_cost'=> 0.0,
        ];
        foreach ($logs as $l) {
            $st = strtoupper((string) ($l['sub_type'] ?? ''));
            $u  = (float) ($l['usage_amount'] ?? 0);
            $c  = (float) ($l['total_cost'] ?? 0);
            if ($meterType === 'ELECTRICITY') {
                if ($st === 'WBP') {
                    $breakdown['wbp_usage'] += $u;
                    $breakdown['wbp_cost']  += $c;
                } else {
                    $breakdown['lwbp_usage'] += $u;
                    $breakdown['lwbp_cost']  += $c;
                }
            } elseif ($meterType === 'GAS_FUEL') {
                if ($st === 'SOLAR_FUEL' || ($st === '' && str_contains(strtolower((string) ($l['meter_name'] ?? '')), 'solar'))) {
                    $breakdown['solar_usage'] += $u;
                    $breakdown['solar_cost']  += $c;
                } else {
                    $breakdown['gas_usage'] += $u;
                    $breakdown['gas_cost']  += $c;
                }
            }
        }

        $chartRows = array_reverse(array_slice($logs, 0, 14));

        return view('engineering/energy/index', array_merge($this->viewData, [
            'title'         => $title,
            'meterType'     => $meterType,
            'defaultUnit'   => $defaultUnit,
            'defaultMeter'  => $defaultMeter,
            'defaultRate'   => $defaultRate,
            'routeBase'     => $routeBase,
            'utilityConfig' => $utilityConfig,
            'breakdown'     => $breakdown,
            'logs'          => $logs,
            'lastReading'   => $lastReading,
            'totalUsage'    => $totalUsage,
            'totalCost'     => $totalCost,
            'chartRows'     => $chartRows,
            'businessDate'  => $this->getBusinessDate(),
        ]));
    }

    /** POST /engineering/{electricity-log|water-log|gas-fuel-log}/store */
    public function store()
    {
        $meterType  = strtoupper(trim((string) ($this->request->getPost('meter_type') ?: 'ELECTRICITY')));
        $meterType  = in_array($meterType, ['ELECTRICITY', 'WATER', 'GAS_FUEL'], true) ? $meterType : 'ELECTRICITY';
        $subType    = strtoupper(trim((string) ($this->request->getPost('sub_type') ?: '')));
        $redirectTo = (string) ($this->request->getPost('redirect_to') ?: 'engineering/electricity-log');
        $meterName  = trim((string) $this->request->getPost('meter_name')) ?: 'Main Meter';
        $branchId   = $this->resolveTargetBranchId();
        $cfg        = $this->utilityConfigModel->getEffectiveConfig($branchId);

        $prev    = max(0, (float) $this->request->getPost('prev_reading'));
        $curr    = max(0, (float) $this->request->getPost('curr_reading'));
        $rawDiff = max(0, round($curr - $prev, 2));

        // Determine standard multiplier, unit, and fallback tariff from Utility Price Configurations
        $ctMultiplier = 1.0;
        $defaultRate  = 0.0;
        $defaultUnit  = 'unit';

        if ($meterType === 'ELECTRICITY') {
            $subType     = in_array($subType, ['LWBP', 'WBP', 'FLAT'], true) ? $subType : 'LWBP';
            $defaultUnit = 'kWh';
            if ($subType === 'WBP') {
                $defaultRate  = (float) $cfg['wbp_price'];
                $ctMultiplier = max(1, (float) ($this->request->getPost('ct_multiplier') ?: $cfg['ct_multiplier']));
            } elseif ($subType === 'FLAT') {
                $defaultRate  = (float) $cfg['lwbp_price'];
                $ctMultiplier = max(1, (float) ($this->request->getPost('ct_multiplier') ?: 1));
            } else {
                $defaultRate  = (float) $cfg['lwbp_price'];
                $ctMultiplier = max(1, (float) ($this->request->getPost('ct_multiplier') ?: $cfg['ct_multiplier']));
            }
        } elseif ($meterType === 'WATER') {
            $subType     = 'PDAM';
            $defaultUnit = 'm³';
            $defaultRate = (float) $cfg['pdam_water_price'];
        } elseif ($meterType === 'GAS_FUEL') {
            $subType = in_array($subType, ['GAS_KITCHEN', 'SOLAR_FUEL'], true) ? $subType : 'GAS_KITCHEN';
            if ($subType === 'SOLAR_FUEL') {
                $defaultUnit = 'Liter';
                $defaultRate = (float) $cfg['solar_fuel_price'];
            } else {
                $defaultUnit = (string) ($cfg['gas_kitchen_unit'] ?: 'unit');
                $defaultRate = (float) $cfg['gas_kitchen_price'];
            }
        }

        $postedRate = $this->request->getPost('unit_rate');
        $rate       = ($postedRate !== null && $postedRate !== '') ? max(0, (float) $postedRate) : $defaultRate;
        $unit       = trim((string) $this->request->getPost('unit')) ?: $defaultUnit;
        $usage      = round($rawDiff * $ctMultiplier, 2);
        $cost       = round($usage * $rate, 2);

        $insertData = [
            'branch_id'     => $branchId,
            'log_date'      => (string) ($this->request->getPost('log_date') ?: $this->getBusinessDate()),
            'meter_type'    => $meterType,
            'sub_type'      => $subType,
            'meter_name'    => $meterName,
            'prev_reading'  => $prev,
            'curr_reading'  => $curr,
            'ct_multiplier' => $ctMultiplier,
            'raw_diff'      => $rawDiff,
            'usage_amount'  => $usage,
            'unit'          => $unit,
            'unit_rate'     => $rate,
            'total_cost'    => $cost,
            'recorded_by'   => session('pms_user_id') ?: null,
            'notes'         => trim((string) $this->request->getPost('notes')) ?: null,
        ];

        $this->energyModel->insert($insertData);

        $ctNote = ($meterType === 'ELECTRICITY' && $ctMultiplier > 1)
            ? " (Δ " . number_format($rawDiff, 2) . " × CT " . number_format($ctMultiplier, 0) . " = " . number_format($usage, 2) . " {$unit})"
            : " (" . number_format($usage, 2) . " {$unit})";

        return redirect()->to($redirectTo)->with('success', pms_t(
            "Pencatatan meter '{$meterName}' tersimpan{$ctNote} — Estimasi: Rp " . number_format($cost, 0, ',', '.'),
            "Meter reading '{$meterName}' saved{$ctNote} — Est. Cost: Rp " . number_format($cost, 0, ',', '.')
        ));
    }

    /** POST /engineering/{electricity-log|water-log|gas-fuel-log}/delete/(:num) */
    public function delete(int $id)
    {
        $redirectTo = (string) ($this->request->getPost('redirect_to') ?: 'engineering/electricity-log');
        $this->energyModel->delete($id);
        return redirect()->to($redirectTo)->with('success', pms_t('Data meter dihapus.', 'Meter record deleted.'));
    }
}
