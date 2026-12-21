<?php

namespace App\Controllers\Engineering;

use App\Controllers\BaseController;
use App\Models\EngEnergyLogModel;

class EnergyController extends BaseController
{
    protected EngEnergyLogModel $energyModel;

    public function __construct()
    {
        $this->energyModel = new EngEnergyLogModel();
    }

    /** GET /engineering/electricity-log */
    public function electricity()
    {
        return $this->renderEnergy('ELECTRICITY', pms_t('Catat Meter Listrik', 'Electricity Meter Log'), 'kWh', pms_t('Main PLN', 'Main Electricity'), 1444.70, 'engineering/electricity-log');
    }

    /** GET /engineering/water-log */
    public function water()
    {
        return $this->renderEnergy('WATER', pms_t('Catat Meter Air', 'Water Meter Log'), 'm3', pms_t('PDAM Utama', 'Main Water Meter'), 7500.00, 'engineering/water-log');
    }

    /** GET /engineering/gas-fuel-log */
    public function gasFuel()
    {
        return $this->renderEnergy('GAS_FUEL', pms_t('Catat Gas & BBM', 'Gas & Fuel Log'), pms_t('Liter', 'Liters'), pms_t('Solar Genset / LPG', 'Genset Diesel / LPG'), 15000.00, 'engineering/gas-fuel-log');
    }

    private function renderEnergy(string $meterType, string $title, string $defaultUnit, string $defaultMeter, float $defaultRate, string $routeBase)
    {
        $db   = \Config\Database::connect();
        $logs = $db->table('pms_eng_energy_logs e')
            ->select('e.*, u.full_name AS recorder_name')
            ->join('pms_users u', 'u.id = e.recorded_by', 'left')
            ->where('e.deleted_at', null)
            ->where('e.meter_type', $meterType)
            ->orderBy('e.log_date', 'DESC')
            ->orderBy('e.id', 'DESC')
            ->limit(60)
            ->get()->getResultArray();

        $lastReading = ! empty($logs) ? (float) $logs[0]['curr_reading'] : 0.0;
        $totalUsage  = array_sum(array_map(fn($l) => (float) $l['usage_amount'], $logs));
        $totalCost   = array_sum(array_map(fn($l) => (float) $l['total_cost'], $logs));

        $chartRows = array_reverse(array_slice($logs, 0, 14));

        return view('engineering/energy/index', array_merge($this->viewData, [
            'title'        => $title,
            'meterType'    => $meterType,
            'defaultUnit'  => $defaultUnit,
            'defaultMeter' => $defaultMeter,
            'defaultRate'  => $defaultRate,
            'routeBase'    => $routeBase,
            'logs'         => $logs,
            'lastReading'  => $lastReading,
            'totalUsage'   => $totalUsage,
            'totalCost'    => $totalCost,
            'chartRows'    => $chartRows,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /engineering/{electricity-log|water-log|gas-fuel-log}/store */
    public function store()
    {
        $meterType  = strtoupper(trim((string) ($this->request->getPost('meter_type') ?: 'ELECTRICITY')));
        $redirectTo = (string) ($this->request->getPost('redirect_to') ?: 'engineering/electricity-log');
        $meterName  = trim((string) $this->request->getPost('meter_name')) ?: 'Main Meter';
        $prev       = max(0, (float) $this->request->getPost('prev_reading'));
        $curr       = max(0, (float) $this->request->getPost('curr_reading'));
        $rate       = max(0, (float) $this->request->getPost('unit_rate'));
        $usage      = max(0, $curr - $prev);
        $cost       = round($usage * $rate, 2);

        $this->energyModel->insert([
            'log_date'     => (string) ($this->request->getPost('log_date') ?: $this->getBusinessDate()),
            'meter_type'   => in_array($meterType, ['ELECTRICITY', 'WATER', 'GAS_FUEL'], true) ? $meterType : 'ELECTRICITY',
            'meter_name'   => $meterName,
            'prev_reading' => $prev,
            'curr_reading' => $curr,
            'usage_amount' => $usage,
            'unit'         => trim((string) $this->request->getPost('unit')) ?: 'kWh',
            'unit_rate'    => $rate,
            'total_cost'   => $cost,
            'recorded_by'  => session('pms_user_id') ?: null,
            'notes'        => trim((string) $this->request->getPost('notes')) ?: null,
        ]);

        return redirect()->to($redirectTo)->with('success', pms_t(
            "Pencatatan meter '{$meterName}' tersimpan (Pemakaian: " . number_format($usage, 2) . ").",
            "Meter reading '{$meterName}' saved (Usage: " . number_format($usage, 2) . ")."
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
