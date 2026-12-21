<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-fingerprint mr-2 text-blue-600"></i><?= esc($title) ?> (<?= esc($date) ?>)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>
    <?php if (session('error')): ?><div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div><?php endif; ?>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white p-4 rounded-xl border border-slate-200"><div class="text-[11px] font-bold text-slate-500 uppercase"><?= pms_t('Hadir', 'Present') ?></div><div class="text-xl font-extrabold text-emerald-600 mt-1"><?= (int) $kpi['present'] ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-slate-200"><div class="text-[11px] font-bold text-slate-500 uppercase"><?= pms_t('Terlambat', 'Late') ?></div><div class="text-xl font-extrabold text-amber-600 mt-1"><?= (int) $kpi['late'] ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-slate-200"><div class="text-[11px] font-bold text-slate-500 uppercase"><?= pms_t('Cuti / Sakit', 'Leave / Sick') ?></div><div class="text-xl font-extrabold text-sky-600 mt-1"><?= (int) $kpi['leave'] ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-slate-200"><div class="text-[11px] font-bold text-slate-500 uppercase"><?= pms_t('Alpha', 'Absent') ?></div><div class="text-xl font-extrabold text-rose-600 mt-1"><?= (int) $kpi['absent'] ?></div></div>
    </div>

    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
        <form method="get" action="<?= base_url('hrd/daily-attendance') ?>" class="flex items-center gap-2 text-xs">
            <label class="font-bold text-slate-700"><?= pms_t('Tanggal:', 'Date:') ?></label>
            <input type="date" name="date" value="<?= esc($date) ?>" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 font-semibold">
        </form>
        <a href="<?= base_url('hrd/shift-roster') ?>" class="text-xs font-bold text-blue-600 hover:underline"><?= pms_t('Lihat Jadwal Shift', 'View Shift Schedule') ?> &rarr;</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr><th class="px-4 py-3"><?= pms_t('Karyawan', 'Employee') ?></th><th class="px-4 py-3"><?= pms_t('Dept & Shift', 'Dept & Shift') ?></th><th class="px-4 py-3 text-right"><?= pms_t('Catat Kehadiran (Jam Masuk / Pulang / Status)', 'Record Attendance (Check-In / Check-Out / Status)') ?></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($employees)): ?>
                        <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada karyawan aktif. Tambahkan di Daftar Karyawan terlebih dahulu.', 'No active employees yet. Please add employees in the Employee List first.') ?></td></tr>
                    <?php else:
                        $attStatusLabels = [
                            'PRESENT' => pms_t('HADIR', 'PRESENT'),
                            'LATE'    => pms_t('TERLAMBAT', 'LATE'),
                            'LEAVE'   => pms_t('CUTI', 'LEAVE'),
                            'SICK'    => pms_t('SAKIT', 'SICK'),
                            'OFF'     => pms_t('LIBUR', 'OFF'),
                            'ABSENT'  => pms_t('ALPHA', 'ABSENT'),
                        ];
                        foreach ($employees as $e): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><div class="font-bold text-slate-900"><?= esc($e['full_name']) ?></div><div class="text-[11px] font-mono text-slate-400"><?= esc($e['employee_no']) ?></div></td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($e['dept_name'] ?: '-') ?><div class="text-[11px] text-slate-400"><?= esc($e['shift_name'] ?: '-') ?></div></td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url('hrd/daily-attendance/store') ?>" class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="employee_id" value="<?= (int) $e['id'] ?>">
                                    <input type="hidden" name="attendance_date" value="<?= esc($date) ?>">
                                    <input type="time" name="check_in" value="<?= esc($e['check_in'] ? substr($e['check_in'], 0, 5) : '08:00') ?>" class="px-2 py-1 rounded border border-slate-300 text-[11px]">
                                    <input type="time" name="check_out" value="<?= esc($e['check_out'] ? substr($e['check_out'], 0, 5) : '17:00') ?>" class="px-2 py-1 rounded border border-slate-300 text-[11px]">
                                    <select name="status" class="px-2 py-1 rounded border border-slate-300 text-[11px] bg-white">
                                        <?php foreach ($attStatusLabels as $st => $stLabel): ?>
                                            <option value="<?= esc($st) ?>" <?= ($e['att_status'] ?? 'PRESENT') === $st ? 'selected' : '' ?>><?= esc($stLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-blue-600 hover:bg-blue-700 text-white font-semibold"><?= pms_t('Simpan', 'Save') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
