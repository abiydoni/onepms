<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-umbrella-beach mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Ajukan Cuti Karyawan</h3>
        <form method="post" action="<?= base_url('hrd/leave-requests/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="employee_id" required class="lg:col-span-2 px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Karyawan * --</option>
                <?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>"><?= esc($e['full_name']) ?></option><?php endforeach; ?>
            </select>
            <select name="leave_type" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="ANNUAL">Cuti Tahunan</option><option value="SICK">Sakit</option><option value="SPECIAL">Izin Khusus</option><option value="UNPAID">Unpaid Leave</option>
            </select>
            <input type="date" name="start_date" value="<?= esc($businessDate) ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="date" name="end_date" value="<?= esc($businessDate) ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Ajukan</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3">Karyawan</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Tanggal &amp; Durasi</th><th class="px-4 py-3 text-center">Status</th><th class="px-4 py-3 text-right">Approval</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($requests)): ?>
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada pengajuan cuti.</td></tr>
                <?php else: foreach ($requests as $r): ?>
                    <tr>
                        <td class="px-4 py-3 font-bold text-slate-900"><?= esc($r['full_name']) ?> <span class="text-[10px] font-normal text-slate-400">(<?= esc($r['dept_name'] ?: '-') ?>)</span></td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-bold text-[10px]"><?= esc($r['leave_type']) ?></span></td>
                        <td class="px-4 py-3 font-mono text-[11px]"><?= esc($r['start_date']) ?> &rarr; <?= esc($r['end_date']) ?> (<strong><?= (int) $r['total_days'] ?> hr</strong>)</td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $r['status'] === 'APPROVED' ? 'bg-emerald-100 text-emerald-700' : ($r['status'] === 'REJECTED' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') ?>"><?= esc($r['status']) ?></span></td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                            <?php if ($r['status'] === 'PENDING'): ?>
                                <form method="post" action="<?= base_url('hrd/leave-requests/update/' . $r['id']) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="status" value="APPROVED"><button type="submit" class="px-2 py-1 rounded bg-emerald-600 text-white font-semibold">Setujui</button></form>
                                <form method="post" action="<?= base_url('hrd/leave-requests/update/' . $r['id']) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="status" value="REJECTED"><button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-600 font-semibold">Tolak</button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
