<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-sitemap mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <button type="button" onclick="pmsOpenModal('modal-hrd-position')"
            class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm flex items-center gap-1.5 transition cursor-pointer">
        <i class="fa-solid fa-plus"></i> <?= pms_t('Tambah Jabatan', 'Add Position') ?>
    </button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>
    <?php if (session('error')): ?><div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div><?php endif; ?>

    <div class="bg-blue-50 border border-blue-200 rounded-xl px-4 py-2.5 text-xs text-blue-800 flex items-center justify-between gap-3">
        <span><i class="fa-solid fa-link mr-1"></i><?= pms_t('Master Departemen terintegrasi dengan <strong>Setup → Master Departemen</strong> (`pms_departments`).', 'Department Master is integrated with <strong>Setup → Master Departments</strong> (`pms_departments`).') ?></span>
        <a href="<?= base_url('setup/departments') ?>" class="font-bold underline shrink-0"><?= pms_t('Kelola Master Departemen', 'Manage Master Departments') ?> &rarr;</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800"><?= pms_t('Departemen & Jumlah Karyawan', 'Departments & Employee Count') ?></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200"><tr><th class="px-4 py-2.5"><?= pms_t('Kode', 'Code') ?></th><th class="px-4 py-2.5"><?= pms_t('Departemen', 'Department') ?></th><th class="px-4 py-2.5 text-center"><?= pms_t('Karyawan Aktif', 'Active Employees') ?></th></tr></thead>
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
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800"><?= pms_t('Daftar Jabatan', 'Position List') ?> (<?= count($positions) ?>)</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200"><tr><th class="px-4 py-2.5"><?= pms_t('Jabatan', 'Position') ?></th><th class="px-4 py-2.5"><?= pms_t('Departemen', 'Department') ?></th><th class="px-4 py-2.5 text-right"><?= pms_t('Gaji Standar', 'Standard Salary') ?></th><th class="px-4 py-2.5 text-right"><?= pms_t('Aksi', 'Action') ?></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($positions)): ?>
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada jabatan dibuat.', 'No positions created yet.') ?></td></tr>
                        <?php else: foreach ($positions as $p): ?>
                            <tr>
                                <td class="px-4 py-2.5 font-bold text-slate-900"><?= esc($p['title']) ?> <span class="text-[10px] text-slate-400">(<?= esc($p['grade_level']) ?>)</span></td>
                                <td class="px-4 py-2.5 text-slate-600"><?= esc($p['dept_name'] ?: '-') ?></td>
                                <td class="px-4 py-2.5 text-right font-semibold">Rp <?= number_format((float) $p['base_salary'], 0, ',', '.') ?></td>
                                <td class="px-4 py-2.5 text-right">
                                    <form method="post" action="<?= base_url('hrd/departments/delete/' . $p['id']) ?>" class="inline"
                                          onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus jabatan ini?', 'Delete this position?'), 'js') ?>', text: '<?= esc($p['title'], 'js') ?>', danger: true })">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-600 hover:bg-rose-100 transition cursor-pointer"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-hrd-position" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-hrd-position')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-sitemap text-blue-600"></i>
                <?= pms_t('Tambah Jabatan / Posisi', 'Add Position / Title') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-hrd-position')" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('hrd/departments/store') ?>" class="p-5 overflow-y-auto space-y-4 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Departemen', 'Department') ?> <span class="text-rose-500">*</span></label>
                <select name="department_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white focus:border-blue-500 focus:outline-none">
                    <option value=""><?= pms_t('-- Departemen * --', '-- Department * --') ?></option>
                    <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= esc($d['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Nama Jabatan', 'Position Title') ?> <span class="text-rose-500">*</span></label>
                <input type="text" name="title" required placeholder="<?= esc(pms_t('Nama Jabatan (mis. Supervisor FO)', 'Position Title (e.g. FO Supervisor)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-blue-500 focus:outline-none">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Level', 'Grade Level') ?></label>
                    <input type="text" name="grade_level" placeholder="<?= esc(pms_t('Level (Staff/SPV/Mgr)', 'Grade Level (Staff/SPV/Mgr)')) ?>" value="Staff" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Gaji Standar (Rp)', 'Standard Salary (Rp)') ?></label>
                    <input type="number" name="base_salary" min="0" placeholder="<?= esc(pms_t('Gaji Standar (Rp)', 'Standard Salary (Rp)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-blue-500 focus:outline-none">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-hrd-position')" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold transition cursor-pointer">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold transition cursor-pointer">
                    <i class="fa-solid fa-plus mr-1"></i><?= pms_t('Simpan', 'Save') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
