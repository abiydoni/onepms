<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-calendar-week mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>
    <?php if (session('error')): ?><div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div><?php endif; ?>

    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3 text-xs">
        <form method="get" action="<?= base_url('hrd/shift-roster') ?>" class="flex items-center gap-2">
            <label class="font-bold"><?= pms_t('Mulai Tanggal:', 'Start Date:') ?></label>
            <input type="date" name="start_date" value="<?= esc($startDate) ?>" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300">
        </form>
        <a href="<?= base_url('setup/work-shifts') ?>" class="font-bold text-blue-600 hover:underline"><?= pms_t('Master Shift Kerja', 'Master Work Shifts') ?> &rarr;</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[10px] border-b border-slate-200">
                <tr>
                    <th class="px-3 py-3"><?= pms_t('Karyawan', 'Employee') ?></th>
                    <?php
                    $dayNamesId = ['Sun' => 'Min', 'Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam', 'Fri' => 'Jum', 'Sat' => 'Sab'];
                    foreach ($days as $d):
                        $ts = strtotime($d);
                        $dayShort = date('D', $ts);
                        $dayLabel = pms_is_id() ? ($dayNamesId[$dayShort] ?? $dayShort) : $dayShort;
                    ?>
                        <th class="px-2 py-3 text-center"><?= esc($dayLabel . ' ' . date('d/m', $ts)) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($employees)): ?>
                    <tr><td colspan="8" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada karyawan aktif.', 'No active employees yet.') ?></td></tr>
                <?php else: foreach ($employees as $e): ?>
                    <tr>
                        <td class="px-3 py-2.5 font-bold text-slate-900 whitespace-nowrap"><?= esc($e['full_name']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($e['dept_name'] ?: '-') ?></div></td>
                        <?php foreach ($days as $d):
                            $cur = $rosterMap[$e['id']][$d] ?? null;
                            $val = $cur ? (! empty($cur['is_off']) ? 'OFF' : (string) $cur['work_shift_id']) : '';
                        ?>
                            <td class="px-1.5 py-2 text-center">
                                <form method="post" action="<?= base_url('hrd/shift-roster/store') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="employee_id" value="<?= (int) $e['id'] ?>">
                                    <input type="hidden" name="roster_date" value="<?= esc($d) ?>">
                                    <input type="hidden" name="start_date" value="<?= esc($startDate) ?>">
                                    <select name="work_shift_id" onchange="this.form.submit()" class="px-1.5 py-1 rounded border text-[10px] w-full <?= $val === 'OFF' ? 'bg-rose-50 border-rose-200 text-rose-700 font-bold' : 'bg-white border-slate-200' ?>">
                                        <option value="">--</option>
                                        <option value="OFF" <?= $val === 'OFF' ? 'selected' : '' ?>>OFF</option>
                                        <?php foreach ($shifts as $s): ?>
                                            <option value="<?= (int) $s['id'] ?>" <?= $val === (string) $s['id'] ? 'selected' : '' ?>><?= esc($s['code']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </form>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
