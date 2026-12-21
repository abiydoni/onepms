<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-money-check-dollar mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3"><?= pms_t('Karyawan', 'Employee') ?></th><th class="px-4 py-3 text-right"><?= pms_t('Gaji Pokok / Tunjangan / BPJS / PPh21 / Poin SC', 'Basic Salary / Allowance / BPJS / Income Tax / SC Points') ?></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($employees)): ?>
                    <tr><td colspan="2" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada karyawan aktif.', 'No active employees yet.') ?></td></tr>
                <?php else: foreach ($employees as $e): ?>
                    <tr>
                        <td class="px-4 py-3"><div class="font-bold text-slate-900"><?= esc($e['full_name']) ?></div><div class="text-[11px] text-slate-400"><?= esc($e['dept_name'] ?: '-') ?> · <?= esc($e['position_title'] ?: '-') ?></div></td>
                        <td class="px-4 py-3 text-right">
                            <form method="post" action="<?= base_url('hrd/salary-structure/update/' . $e['id']) ?>" class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                <?= csrf_field() ?>
                                <input type="number" name="basic_salary" value="<?= esc($e['basic_salary']) ?>" title="<?= esc(pms_t('Gaji Pokok', 'Basic Salary')) ?>" class="w-28 px-2 py-1 rounded border border-slate-300 text-right">
                                <input type="number" name="allowance_fixed" value="<?= esc($e['allowance_fixed']) ?>" title="<?= esc(pms_t('Tunjangan Tetap', 'Fixed Allowance')) ?>" class="w-24 px-2 py-1 rounded border border-slate-300 text-right">
                                <input type="number" name="bpjs_deduction" value="<?= esc($e['bpjs_deduction']) ?>" title="<?= esc(pms_t('Potongan BPJS', 'BPJS Deduction')) ?>" class="w-20 px-2 py-1 rounded border border-slate-300 text-right">
                                <input type="number" name="tax_deduction" value="<?= esc($e['tax_deduction']) ?>" title="<?= esc(pms_t('Potongan PPh21', 'Income Tax (PPh21) Deduction')) ?>" class="w-20 px-2 py-1 rounded border border-slate-300 text-right">
                                <input type="number" step="0.1" name="sc_point" value="<?= esc($e['sc_point']) ?>" title="<?= esc(pms_t('Poin SC', 'SC Points')) ?>" class="w-16 px-2 py-1 rounded border border-slate-300 text-center">
                                <button type="submit" class="px-2.5 py-1 rounded bg-blue-600 text-white font-semibold"><?= pms_t('Simpan', 'Save') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
