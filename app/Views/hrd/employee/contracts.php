<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-file-signature mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Catat Kontrak Kerja Baru</h3>
        <form method="post" action="<?= base_url('hrd/contracts/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="employee_id" required class="lg:col-span-2 px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Karyawan * --</option>
                <?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>">[<?= esc($e['employee_no']) ?>] <?= esc($e['full_name']) ?></option><?php endforeach; ?>
            </select>
            <select name="contract_type" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="PKWT">PKWT (Kontrak)</option><option value="PKWTT">PKWTT (Tetap)</option><option value="PROBATION">Probation</option><option value="DAILY_WORKER">Daily Worker</option>
            </select>
            <input type="date" name="start_date" value="<?= esc($businessDate) ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="date" name="end_date" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Simpan</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3">No. Kontrak</th><th class="px-4 py-3">Karyawan &amp; Dept</th><th class="px-4 py-3 text-center">Jenis</th><th class="px-4 py-3">Masa Berlaku</th><th class="px-4 py-3 text-center">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($contracts)): ?>
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada data kontrak kerja.</td></tr>
                <?php else: foreach ($contracts as $c): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($c['contract_no']) ?></td>
                        <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($c['full_name']) ?> <span class="text-[11px] text-slate-400">(<?= esc($c['dept_name'] ?: '-') ?>)</span></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px]"><?= esc($c['contract_type']) ?></span></td>
                        <td class="px-4 py-3 font-mono text-[11px]"><?= esc($c['start_date']) ?> &rarr; <?= esc($c['end_date'] ?: 'Tetap') ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]"><?= esc($c['status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
