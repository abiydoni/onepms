<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-scale-balanced mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
            <tr><th class="px-4 py-3"><?= pms_t('Karyawan', 'Employee') ?></th><th class="px-4 py-3"><?= pms_t('Departemen', 'Department') ?></th><th class="px-4 py-3 text-center"><?= pms_t('Kuota Tahunan', 'Annual Quota') ?></th><th class="px-4 py-3 text-center"><?= pms_t('Terpakai', 'Used') ?></th><th class="px-4 py-3 text-center"><?= pms_t('Sisa Cuti', 'Remaining') ?></th><th class="px-4 py-3 text-center"><?= pms_t('Sakit', 'Sick') ?></th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if (empty($rows)): ?>
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada karyawan aktif.', 'No active employees yet.') ?></td></tr>
            <?php else: foreach ($rows as $r):
                $rem = max(0, (int) $r['annual_leave_quota'] - (int) $r['used_annual']);
                $dayUnit = pms_t('hr', 'd');
            ?>
                <tr>
                    <td class="px-4 py-3 font-bold text-slate-900"><?= esc($r['full_name']) ?> <span class="text-[11px] font-mono text-slate-400">(<?= esc($r['employee_no']) ?>)</span></td>
                    <td class="px-4 py-3 text-slate-600"><?= esc($r['dept_name'] ?: '-') ?></td>
                    <td class="px-4 py-3 text-center font-bold"><?= (int) $r['annual_leave_quota'] ?> <?= esc($dayUnit) ?></td>
                    <td class="px-4 py-3 text-center text-amber-600 font-bold"><?= (int) $r['used_annual'] ?> <?= esc($dayUnit) ?></td>
                    <td class="px-4 py-3 text-center font-extrabold <?= $rem > 0 ? 'text-emerald-600' : 'text-rose-600' ?>"><?= $rem ?> <?= esc($dayUnit) ?></td>
                    <td class="px-4 py-3 text-center text-slate-500"><?= (int) $r['used_sick'] ?> <?= esc($dayUnit) ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
