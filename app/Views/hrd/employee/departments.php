<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-sitemap mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-blue-50 border border-blue-200 rounded-xl px-4 py-2.5 text-xs text-blue-800 flex items-center justify-between">
        <span><i class="fa-solid fa-link mr-1"></i>Master Departemen terintegrasi dengan <strong>Setup → Master Departemen</strong> (`pms_departments`).</span>
        <a href="<?= base_url('setup/departments') ?>" class="font-bold underline">Kelola Master Departemen &rarr;</a>
    </div>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Tambah Jabatan / Posisi</h3>
        <form method="post" action="<?= base_url('hrd/departments/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="department_id" required class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Departemen * --</option>
                <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= esc($d['name']) ?></option><?php endforeach; ?>
            </select>
            <input type="text" name="title" required placeholder="Nama Jabatan (mis. Supervisor FO)" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="grade_level" placeholder="Level (Staff/SPV/Mgr)" value="Staff" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" name="base_salary" min="0" placeholder="Gaji Standar (Rp)" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Simpan</button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800">Departemen &amp; Jumlah Karyawan</div>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200"><tr><th class="px-4 py-2.5">Kode</th><th class="px-4 py-2.5">Departemen</th><th class="px-4 py-2.5 text-center">Karyawan Aktif</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($departments as $d): ?>
                        <tr>
                            <td class="px-4 py-2.5 font-mono font-bold"><?= esc($d['code']) ?></td>
                            <td class="px-4 py-2.5 font-semibold text-slate-900"><?= esc($d['name']) ?><div class="text-[10px] text-slate-400"><?= esc($d['head_title'] ?: '-') ?></div></td>
                            <td class="px-4 py-2.5 text-center font-bold text-blue-600"><?= (int) $d['emp_count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800">Daftar Jabatan (<?= count($positions) ?>)</div>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200"><tr><th class="px-4 py-2.5">Jabatan</th><th class="px-4 py-2.5">Departemen</th><th class="px-4 py-2.5 text-right">Gaji Standar</th><th class="px-4 py-2.5 text-right">Aksi</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($positions)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada jabatan dibuat.</td></tr>
                    <?php else: foreach ($positions as $p): ?>
                        <tr>
                            <td class="px-4 py-2.5 font-bold text-slate-900"><?= esc($p['title']) ?> <span class="text-[10px] text-slate-400">(<?= esc($p['grade_level']) ?>)</span></td>
                            <td class="px-4 py-2.5 text-slate-600"><?= esc($p['dept_name'] ?: '-') ?></td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rp <?= number_format((float) $p['base_salary'], 0, ',', '.') ?></td>
                            <td class="px-4 py-2.5 text-right">
                                <form method="post" action="<?= base_url('hrd/departments/delete/' . $p['id']) ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-600"><i class="fa-solid fa-trash"></i></button>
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
