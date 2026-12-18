<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-fingerprint mr-2 text-blue-600"></i><?= esc($title) ?> (<?= esc($date) ?>)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white p-4 rounded-xl border border-slate-200"><div class="text-[11px] font-bold text-slate-500 uppercase">Hadir</div><div class="text-xl font-extrabold text-emerald-600 mt-1"><?= (int) $kpi['present'] ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-slate-200"><div class="text-[11px] font-bold text-slate-500 uppercase">Terlambat</div><div class="text-xl font-extrabold text-amber-600 mt-1"><?= (int) $kpi['late'] ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-slate-200"><div class="text-[11px] font-bold text-slate-500 uppercase">Cuti / Sakit</div><div class="text-xl font-extrabold text-sky-600 mt-1"><?= (int) $kpi['leave'] ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-slate-200"><div class="text-[11px] font-bold text-slate-500 uppercase">Alpha</div><div class="text-xl font-extrabold text-rose-600 mt-1"><?= (int) $kpi['absent'] ?></div></div>
    </div>

    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
        <form method="get" action="<?= base_url('hrd/daily-attendance') ?>" class="flex items-center gap-2 text-xs">
            <label class="font-bold text-slate-700">Tanggal:</label>
            <input type="date" name="date" value="<?= esc($date) ?>" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 font-semibold">
        </form>
        <a href="<?= base_url('hrd/shift-roster') ?>" class="text-xs font-bold text-blue-600 hover:underline">Lihat Jadwal Shift &rarr;</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr><th class="px-4 py-3">Karyawan</th><th class="px-4 py-3">Dept &amp; Shift</th><th class="px-4 py-3 text-right">Catat Kehadiran (Jam Masuk / Pulang / Status)</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($employees)): ?>
                        <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400">Belum ada karyawan aktif. Tambahkan di Daftar Karyawan terlebih dahulu.</td></tr>
                    <?php else: foreach ($employees as $e): ?>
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
                                        <?php foreach (['PRESENT', 'LATE', 'LEAVE', 'SICK', 'OFF', 'ABSENT'] as $st): ?>
                                            <option value="<?= esc($st) ?>" <?= ($e['att_status'] ?? 'PRESENT') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-blue-600 hover:bg-blue-700 text-white font-semibold">Simpan</button>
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
