<?php

namespace App\Controllers\Hrd;

use App\Controllers\BaseController;
use App\Models\JournalEntryModel;

class PayrollController extends BaseController
{
    /** GET /hrd/salary-structure */
    public function salaryStructure()
    {
        $db        = \Config\Database::connect();
        $employees = $db->table('pms_hr_employees e')
            ->select('e.*, d.name AS dept_name')
            ->join('pms_departments d', 'd.id = e.department_id', 'left')
            ->where('e.deleted_at', null)
            ->where('e.employment_status', 'ACTIVE')
            ->orderBy('d.name', 'ASC')->orderBy('e.full_name', 'ASC')
            ->get()->getResultArray();

        return view('hrd/payroll/salary_structure', array_merge($this->viewData, [
            'title'     => pms_t('Struktur Gaji Karyawan', 'Employee Salary Structure'),
            'employees' => $employees,
        ]));
    }

    /** POST /hrd/salary-structure/update/(:num) */
    public function updateSalary(int $id)
    {
        \Config\Database::connect()->table('pms_hr_employees')->where('id', $id)->update([
            'basic_salary'    => max(0, (float) $this->request->getPost('basic_salary')),
            'allowance_fixed' => max(0, (float) $this->request->getPost('allowance_fixed')),
            'bpjs_deduction'  => max(0, (float) $this->request->getPost('bpjs_deduction')),
            'tax_deduction'   => max(0, (float) $this->request->getPost('tax_deduction')),
            'sc_point'        => max(0, (float) ($this->request->getPost('sc_point') ?: 1.0)),
            'updated_by'      => session('pms_user_id') ?: null,
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('hrd/salary-structure')->with('success', pms_t('Struktur gaji karyawan diperbarui.', 'Employee salary structure updated.'));
    }

    /** GET /hrd/service-charge — Menarik pool Service Charge live dari F&B & Hotel Revenue */
    public function serviceCharge()
    {
        $db     = \Config\Database::connect();
        $period = trim((string) ($this->request->getGet('period') ?: substr($this->getBusinessDate(), 0, 7)));

        // Pull live F&B service charge + estimated 10% of FO room folio subtotal for the month
        $fnbSc = (float) ($db->query(
            "SELECT COALESCE(SUM(service_amount), 0) AS total FROM pms_fnb_orders WHERE deleted_at IS NULL AND payment_status = 'PAID' AND DATE_FORMAT(order_date, '%Y-%m') = ?",
            [$period]
        )->getRowArray()['total'] ?? 0);

        $folioBase = (float) ($db->query(
            "SELECT COALESCE(SUM(subtotal), 0) AS total FROM pms_folios WHERE deleted_at IS NULL AND DATE_FORMAT(created_at, '%Y-%m') = ?",
            [$period]
        )->getRowArray()['total'] ?? 0);

        $estimatedPool = round($fnbSc + ($folioBase * 0.10), 2);
        $employees     = $db->table('pms_hr_employees e')
            ->select('e.id, e.employee_no, e.full_name, e.sc_point, d.name AS dept_name')
            ->join('pms_departments d', 'd.id = e.department_id', 'left')
            ->where('e.deleted_at', null)->where('e.employment_status', 'ACTIVE')
            ->orderBy('d.name', 'ASC')->get()->getResultArray();

        $totalPoints = array_sum(array_map(fn($e) => (float) $e['sc_point'], $employees));
        $history     = $db->table('pms_hr_service_charges')->orderBy('period_ym', 'DESC')->get()->getResultArray();
        $currentSc   = $db->table('pms_hr_service_charges')->where('period_ym', $period)->get()->getRowArray();

        return view('hrd/payroll/service_charge', array_merge($this->viewData, [
            'title'         => pms_t('Distribusi Service Charge', 'Service Charge Distribution'),
            'period'        => $period,
            'estimatedPool' => $estimatedPool,
            'fnbSc'         => $fnbSc,
            'employees'     => $employees,
            'totalPoints'   => $totalPoints,
            'history'       => $history,
            'currentSc'     => $currentSc,
        ]));
    }

    /** POST /hrd/service-charge/store */
    public function storeServiceCharge()
    {
        $db          = \Config\Database::connect();
        $period      = trim((string) ($this->request->getPost('period_ym') ?: substr($this->getBusinessDate(), 0, 7)));
        $pool        = max(0, (float) $this->request->getPost('total_pool'));
        $breakagePct = max(0, min(50, (float) ($this->request->getPost('breakage_pct') ?? 5)));
        $dist        = round($pool * (1 - ($breakagePct / 100)), 2);

        $totalPts = (float) ($db->query(
            "SELECT COALESCE(SUM(sc_point), 0) AS pts FROM pms_hr_employees WHERE deleted_at IS NULL AND employment_status = 'ACTIVE'"
        )->getRowArray()['pts'] ?? 0);
        $perPt = $totalPts > 0 ? round($dist / $totalPts, 2) : 0.0;

        $payload = [
            'period_ym'     => $period,
            'total_pool'    => $pool,
            'breakage_pct'  => $breakagePct,
            'distributable' => $dist,
            'total_points'  => $totalPts,
            'amount_per_pt' => $perPt,
            'status'        => 'FINALIZED',
            'notes'         => trim((string) $this->request->getPost('notes')) ?: null,
            'updated_by'    => session('pms_user_id') ?: null,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        $exists = $db->table('pms_hr_service_charges')->where('period_ym', $period)->get()->getRowArray();
        if ($exists) {
            $db->table('pms_hr_service_charges')->where('id', $exists['id'])->update($payload);
        } else {
            $payload['created_by'] = session('pms_user_id') ?: null;
            $payload['created_at'] = date('Y-m-d H:i:s');
            $db->table('pms_hr_service_charges')->insert($payload);
        }

        return redirect()->to('hrd/service-charge?period=' . urlencode($period))
            ->with('success', pms_t(
                "Distribusi Service Charge {$period} difinalisasi (Rp " . number_format($perPt, 0, ',', '.') . ' / poin).',
                "Service Charge distribution for {$period} finalized (Rp " . number_format($perPt, 0, ',', '.') . ' / pt).'
            ));
    }

    /** GET /hrd/payroll-run */
    public function payrollRun()
    {
        $db   = \Config\Database::connect();
        $runs = $db->table('pms_hr_payroll_runs')->orderBy('period_ym', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();

        return view('hrd/payroll/payroll_run', array_merge($this->viewData, [
            'title'         => pms_t('Proses Penggajian (Payroll Run)', 'Payroll Run'),
            'runs'          => $runs,
            'defaultPeriod' => substr($this->getBusinessDate(), 0, 7),
        ]));
    }

    /** POST /hrd/payroll-run/store */
    public function generatePayroll()
    {
        $db     = \Config\Database::connect();
        $period = trim((string) ($this->request->getPost('period_ym') ?: substr($this->getBusinessDate(), 0, 7)));

        $employees = $db->table('pms_hr_employees')
            ->where('deleted_at', null)->where('employment_status', 'ACTIVE')->get()->getResultArray();

        if (empty($employees)) {
            return redirect()->to('hrd/payroll-run')->with('error', pms_t('Belum ada karyawan aktif. Tambahkan karyawan terlebih dahulu di Daftar Karyawan.', 'No active employees found. Please add employees in the Employee List first.'));
        }

        $scRow = $db->table('pms_hr_service_charges')->where('period_ym', $period)->get()->getRowArray();
        $perPt = (float) ($scRow['amount_per_pt'] ?? 0);

        $otRows = $db->query(
            "SELECT employee_id, COALESCE(SUM(total_amount), 0) AS ot_total
             FROM pms_hr_overtimes
             WHERE deleted_at IS NULL AND status = 'APPROVED' AND DATE_FORMAT(overtime_date, '%Y-%m') = ?
             GROUP BY employee_id",
            [$period]
        )->getResultArray();
        $otMap = array_column($otRows, 'ot_total', 'employee_id');

        $cnt   = (int) $db->table('pms_hr_payroll_runs')->countAllResults() + 1;
        $payNo = 'PAY-' . str_replace('-', '', $period) . '-' . str_pad((string) $cnt, 3, '0', STR_PAD_LEFT);

        $db->table('pms_hr_payroll_runs')->insert([
            'payroll_no'     => $payNo,
            'period_ym'      => $period,
            'employee_count' => count($employees),
            'status'         => 'APPROVED',
            'created_by'     => session('pms_user_id') ?: null,
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        $runId = (int) $db->insertID();

        $sumGross = 0.0;
        $sumDed   = 0.0;
        $sumNet   = 0.0;

        foreach ($employees as $e) {
            $basic = (float) $e['basic_salary'];
            $allow = (float) $e['allowance_fixed'];
            $ot    = (float) ($otMap[$e['id']] ?? 0);
            $sc    = round((float) $e['sc_point'] * $perPt, 2);
            $bpjs  = (float) $e['bpjs_deduction'];
            $tax   = (float) $e['tax_deduction'];
            $gross = $basic + $allow + $ot + $sc;
            $ded   = $bpjs + $tax;
            $net   = max(0, $gross - $ded);

            $sumGross += $gross;
            $sumDed   += $ded;
            $sumNet   += $net;

            $db->table('pms_hr_payroll_items')->insert([
                'payroll_run_id' => $runId,
                'employee_id'    => (int) $e['id'],
                'basic_salary'   => $basic,
                'allowances'     => $allow,
                'overtime_pay'   => $ot,
                'service_charge' => $sc,
                'bpjs_deduction' => $bpjs,
                'tax_deduction'  => $tax,
                'gross_pay'      => $gross,
                'net_pay'        => $net,
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
        }

        $db->table('pms_hr_payroll_runs')->where('id', $runId)->update([
            'total_gross'      => $sumGross,
            'total_deductions' => $sumDed,
            'total_net'        => $sumNet,
        ]);

        return redirect()->to('hrd/payroll-run')->with('success', pms_t(
            "Payroll {$payNo} berhasil diproses untuk " . count($employees) . ' karyawan.',
            "Payroll {$payNo} processed successfully for " . count($employees) . ' employees.'
        ));
    }

    /** POST /hrd/payroll-run/update/(:num) — Posting Jurnal Gaji otomatis ke Accounting (pms_journal_entries) */
    public function postPayrollJournal(int $id)
    {
        $db  = \Config\Database::connect();
        $run = $db->table('pms_hr_payroll_runs')->where('id', $id)->get()->getRowArray();
        if (! $run || ! empty($run['journal_posted'])) {
            return redirect()->to('hrd/payroll-run')->with('error', pms_t('Payroll tidak ditemukan atau jurnal sudah pernah diposting.', 'Payroll not found or journal has already been posted.'));
        }

        $expenseCoa = JournalEntryModel::resolveCoaId(['6100', '5100', '6000', '5000']);
        $cashCoa    = JournalEntryModel::resolveCoaId(['1110', '1120', '1100', '1000']);
        $auditDate  = $this->getBusinessDate();
        $amount     = (float) $run['total_net'];

        if ($expenseCoa && $cashCoa && $amount > 0) {
            $now = date('Y-m-d H:i:s');
            $uid = session('pms_user_id') ?: null;
            $db->table('pms_journal_entries')->insertBatch([
                [
                    'audit_date'     => $auditDate,
                    'coa_id'         => $expenseCoa,
                    'reference_id'   => $id,
                    'reference_type' => 'HR_PAYROLL',
                    'description'    => pms_t("Beban Gaji & Service Charge {$run['payroll_no']} ({$run['period_ym']})", "Salary & Service Charge Expense {$run['payroll_no']} ({$run['period_ym']})"),
                    'debit'          => $amount,
                    'credit'         => 0,
                    'status'         => JournalEntryModel::STATUS_POSTED,
                    'posted_at'      => $now,
                    'posted_by'      => $uid,
                    'created_by'     => $uid,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ],
                [
                    'audit_date'     => $auditDate,
                    'coa_id'         => $cashCoa,
                    'reference_id'   => $id,
                    'reference_type' => 'HR_PAYROLL',
                    'description'    => pms_t("Pembayaran Gaji {$run['payroll_no']} ({$run['period_ym']})", "Salary Payment {$run['payroll_no']} ({$run['period_ym']})"),
                    'debit'          => 0,
                    'credit'         => $amount,
                    'status'         => JournalEntryModel::STATUS_POSTED,
                    'posted_at'      => $now,
                    'posted_by'      => $uid,
                    'created_by'     => $uid,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ],
            ]);
        }

        $db->table('pms_hr_payroll_runs')->where('id', $id)->update([
            'status'         => 'PAID',
            'journal_posted' => 1,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('hrd/payroll-run')->with('success', pms_t(
            "Jurnal Gaji {$run['payroll_no']} berhasil diposting ke Accounting (General Ledger).",
            "Payroll journal {$run['payroll_no']} posted to Accounting (General Ledger) successfully."
        ));
    }

    /** GET /hrd/payslips */
    public function payslips()
    {
        $db    = \Config\Database::connect();
        $runId = (int) ($this->request->getGet('run_id') ?: 0);

        $runs = $db->table('pms_hr_payroll_runs')->orderBy('id', 'DESC')->get()->getResultArray();
        if ($runId === 0 && ! empty($runs)) {
            $runId = (int) $runs[0]['id'];
        }

        $items = $runId > 0
            ? $db->table('pms_hr_payroll_items pi')
                ->select('pi.*, e.employee_no, e.full_name, e.position_title, d.name AS dept_name, r.payroll_no, r.period_ym')
                ->join('pms_hr_employees e', 'e.id = pi.employee_id', 'left')
                ->join('pms_departments d', 'd.id = e.department_id', 'left')
                ->join('pms_hr_payroll_runs r', 'r.id = pi.payroll_run_id', 'left')
                ->where('pi.payroll_run_id', $runId)
                ->orderBy('e.full_name', 'ASC')
                ->get()->getResultArray()
            : [];

        return view('hrd/payroll/payslips', array_merge($this->viewData, [
            'title' => pms_t('Slip Gaji Karyawan', 'Employee Payslips'),
            'runs'  => $runs,
            'runId' => $runId,
            'items' => $items,
        ]));
    }

    /** GET /hrd/payslips/print/(:num) */
    public function printPayslip(int $itemId)
    {
        $db   = \Config\Database::connect();
        $item = $db->table('pms_hr_payroll_items pi')
            ->select('pi.*, e.employee_no, e.full_name, e.position_title, e.bank_name, e.bank_account_no, d.name AS dept_name, r.payroll_no, r.period_ym')
            ->join('pms_hr_employees e', 'e.id = pi.employee_id', 'left')
            ->join('pms_departments d', 'd.id = e.department_id', 'left')
            ->join('pms_hr_payroll_runs r', 'r.id = pi.payroll_run_id', 'left')
            ->where('pi.id', $itemId)
            ->get()->getRowArray();

        if (! $item) {
            return redirect()->to('hrd/payslips')->with('error', pms_t('Slip gaji tidak ditemukan.', 'Payslip not found.'));
        }

        $company = $db->table('pms_companies')->where('deleted_at', null)->orderBy('is_default', 'DESC')->get()->getRowArray();

        return view('hrd/payroll/payslip_print', [
            'item'    => $item,
            'company' => $company,
        ]);
    }
}
