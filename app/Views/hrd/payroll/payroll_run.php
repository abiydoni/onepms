<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-money-bill-wave mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>
    <?php if (session('error')): ?><div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-xs font-bold text-slate-800 uppercase"><?= pms_t('Generate Payroll Bulanan', 'Generate Monthly Payroll') ?></h3>
            <p class="text-[11px] text-slate-500"><?= pms_t('Otomatis menggabungkan Gaji Pokok + Tunjangan + Lembur Approved + Service Charge - Potongan BPJS & PPh21.', 'Automatically combines Basic Salary + Allowances + Approved Overtime + Service Charge - BPJS & Income Tax Deductions.') ?></p>
        </div>
        <form method="post" action="<?= base_url('hrd/payroll-run/store') ?>" class="flex items-center gap-2 text-xs">
            <?= csrf_field() ?>
            <input type="month" name="period_ym" value="<?= esc($defaultPeriod) ?>" required class="px-3 py-2 rounded-lg border border-slate-300 font-semibold">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-play mr-1"></i><?= pms_t('Proses Payroll', 'Run Payroll') ?></button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3"><?= pms_t('No. Payroll & Periode', 'Payroll No. & Period') ?></th>
                    <th class="px-4 py-3 text-center"><?= pms_t('Karyawan', 'Employees') ?></th>
                    <th class="px-4 py-3 text-right"><?= pms_t('Total Gross', 'Total Gross') ?></th>
                    <th class="px-4 py-3 text-right"><?= pms_t('Potongan', 'Deductions') ?></th>
                    <th class="px-4 py-3 text-right"><?= pms_t('Total Net Pay', 'Total Net Pay') ?></th>
                    <th class="px-4 py-3 text-center"><?= pms_t('Jurnal Accounting', 'Accounting Journal') ?></th>
                    <th class="px-4 py-3 text-right"><?= pms_t('Aksi', 'Action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($runs)): ?>
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada proses payroll.', 'No payroll runs yet.') ?></td></tr>
                <?php else: foreach ($runs as $r): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3"><div class="font-mono font-bold text-blue-600"><?= esc($r['payroll_no']) ?></div><div class="text-[11px] text-slate-400"><?= pms_t('Periode', 'Period') ?> <?= esc($r['period_ym']) ?></div></td>
                        <td class="px-4 py-3 text-center font-bold"><?= (int) $r['employee_count'] ?></td>
                        <td class="px-4 py-3 text-right">Rp <?= number_format((float) $r['total_gross'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right text-rose-600">-Rp <?= number_format((float) $r['total_deductions'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right font-extrabold text-emerald-700">Rp <?= number_format((float) $r['total_net'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-center">
                            <?php if (! empty($r['journal_posted'])): ?>
                                <a href="<?= base_url('accounting/journal-list') ?>" class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold text-[10px]">POSTED &rarr; GL</a>
                            <?php else: ?>
                                <form method="post" action="<?= base_url('hrd/payroll-run/update/' . $r['id']) ?>" class="inline" onsubmit="return confirm('<?= esc(pms_t('Posting Jurnal Gaji ini ke Accounting?', 'Post this Payroll Journal to Accounting?'), 'js') ?>')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-[11px]"><?= pms_t('Posting Jurnal', 'Post Journal') ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="<?= base_url('hrd/payslips?run_id=' . $r['id']) ?>" class="px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-800 font-semibold"><?= pms_t('Slip Gaji', 'Payslips') ?></a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
