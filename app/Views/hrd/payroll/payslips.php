<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-file-invoice-dollar mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('error')): ?><div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div><?php endif; ?>
    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between text-xs">
        <form method="get" action="<?= base_url('hrd/payslips') ?>" class="flex items-center gap-2">
            <label class="font-bold"><?= pms_t('Periode Payroll:', 'Payroll Period:') ?></label>
            <select name="run_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold">
                <?php foreach ($runs as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (int) $r['id'] === $runId ? 'selected' : '' ?>><?= esc($r['payroll_no']) ?> (<?= esc($r['period_ym']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </form>
        <a href="<?= base_url('hrd/payroll-run') ?>" class="font-bold text-blue-600 hover:underline">&larr; <?= pms_t('Kembali ke Payroll Run', 'Back to Payroll Run') ?></a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3"><?= pms_t('Karyawan', 'Employee') ?></th>
                    <th class="px-4 py-3 text-right"><?= pms_t('Gaji Pokok', 'Basic Salary') ?></th>
                    <th class="px-4 py-3 text-right"><?= pms_t('Tunjangan + Lembur', 'Allowances + Overtime') ?></th>
                    <th class="px-4 py-3 text-right"><?= pms_t('Service Charge', 'Service Charge') ?></th>
                    <th class="px-4 py-3 text-right"><?= pms_t('Potongan', 'Deductions') ?></th>
                    <th class="px-4 py-3 text-right"><?= pms_t('Take Home Pay', 'Take Home Pay') ?></th>
                    <th class="px-4 py-3 text-right"><?= pms_t('Cetak', 'Print') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($items)): ?>
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada slip gaji. Jalankan Payroll Run terlebih dahulu.', 'No payslips yet. Please run Payroll first.') ?></td></tr>
                <?php else: foreach ($items as $it): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3"><div class="font-bold text-slate-900"><?= esc($it['full_name']) ?></div><div class="text-[11px] text-slate-400"><?= esc($it['employee_no']) ?> · <?= esc($it['dept_name'] ?: '-') ?></div></td>
                        <td class="px-4 py-3 text-right">Rp <?= number_format((float) $it['basic_salary'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right">Rp <?= number_format((float) $it['allowances'] + (float) $it['overtime_pay'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right text-blue-700 font-semibold">Rp <?= number_format((float) $it['service_charge'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right text-rose-600">-Rp <?= number_format((float) $it['bpjs_deduction'] + (float) $it['tax_deduction'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right font-extrabold text-emerald-700">Rp <?= number_format((float) $it['net_pay'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?= base_url('hrd/payslips/print/' . $it['id']) ?>" target="_blank" class="px-2.5 py-1 rounded bg-slate-800 text-white font-semibold"><i class="fa-solid fa-print mr-1"></i><?= pms_t('Slip', 'Payslip') ?></a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
