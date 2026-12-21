<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-users mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>
    <?php if (session('error')): ?><div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div><?php endif; ?>

    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <form method="get" action="<?= base_url('hrd/employee-list') ?>" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" placeholder="<?= esc(pms_t('Cari NIK, nama, jabatan...', 'Search ID, name, position...')) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 min-w-[200px]">
            <select name="department_id" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
                <option value=""><?= pms_t('Semua Departemen', 'All Departments') ?></option>
                <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>" <?= $filters['department_id'] === (string) $d['id'] ? 'selected' : '' ?>><?= esc($d['name']) ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-800 text-white font-semibold"><?= pms_t('Filter', 'Filter') ?></button>
        </form>
        <button type="button" onclick="document.getElementById('modalAddEmp').classList.remove('hidden')" class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"><i class="fa-solid fa-user-plus mr-1"></i><?= pms_t('Tambah Karyawan', 'Add Employee') ?></button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= pms_t('NIP & Nama', 'Employee ID & Name') ?></th>
                        <th class="px-4 py-3"><?= pms_t('Departemen & Jabatan', 'Department & Position') ?></th>
                        <th class="px-4 py-3"><?= pms_t('Shift / Akun PMS', 'Shift / PMS Account') ?></th>
                        <th class="px-4 py-3 text-right"><?= pms_t('Gaji Pokok', 'Basic Salary') ?></th>
                        <th class="px-4 py-3 text-center"><?= pms_t('Tipe / Status', 'Type / Status') ?></th>
                        <th class="px-4 py-3 text-right"><?= pms_t('Aksi', 'Action') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($employees)): ?>
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400"><?= pms_t('Belum ada data karyawan.', 'No employee records yet.') ?></td></tr>
                    <?php else: foreach ($employees as $e): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><div class="font-bold text-slate-900"><?= esc($e['full_name']) ?></div><div class="text-[11px] font-mono text-blue-600"><?= esc($e['employee_no']) ?> <?= $e['phone'] ? '· ' . esc($e['phone']) : '' ?></div></td>
                            <td class="px-4 py-3"><div class="font-semibold text-slate-800"><?= esc($e['dept_name'] ?: '-') ?></div><div class="text-[11px] text-slate-500"><?= esc($e['position_title'] ?: '-') ?></div></td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($e['shift_name'] ?: '-') ?><div class="text-[11px] text-slate-400"><?= $e['pms_username'] ? '@' . esc($e['pms_username']) : pms_t('Tanpa login PMS', 'No PMS login') ?></div></td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900">Rp <?= number_format((float) $e['basic_salary'], 0, ',', '.') ?><div class="text-[10px] text-slate-400"><?= pms_t('Poin SC', 'SC Pt') ?>: <?= esc($e['sc_point']) ?></div></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $e['employment_status'] === 'ACTIVE' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>"><?= esc($e['employment_status']) ?></span>
                                <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($e['employment_type']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url('hrd/employee-list/delete/' . $e['id']) ?>" class="inline" onsubmit="return confirm('<?= esc(pms_t('Hapus karyawan ini?', 'Delete this employee?'), 'js') ?>')">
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

<div id="modalAddEmp" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900"><?= pms_t('Tambah Karyawan Baru', 'Add New Employee') ?></h3>
            <button type="button" onclick="document.getElementById('modalAddEmp').classList.add('hidden')" class="text-slate-400"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="post" action="<?= base_url('hrd/employee-list/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div><label class="block font-semibold mb-1"><?= pms_t('NIP (Kosong = Auto)', 'Employee ID (Blank = Auto)') ?></label><input type="text" name="employee_no" class="w-full px-3 py-2 rounded-lg border border-slate-300 uppercase"></div>
                <div><label class="block font-semibold mb-1"><?= pms_t('Nama Lengkap *', 'Full Name *') ?></label><input type="text" name="full_name" required class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div>
                    <label class="block font-semibold mb-1"><?= pms_t('Departemen', 'Department') ?></label>
                    <select name="department_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= pms_t('-- Pilih Departemen --', '-- Select Department --') ?></option>
                        <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= esc($d['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="block font-semibold mb-1"><?= pms_t('Jabatan', 'Position') ?></label><input type="text" name="position_title" placeholder="<?= esc(pms_t('Front Desk Agent / Chef', 'Front Desk Agent / Chef')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div>
                    <label class="block font-semibold mb-1"><?= pms_t('Shift Default', 'Default Shift') ?></label>
                    <select name="work_shift_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= pms_t('-- Pilih Shift --', '-- Select Shift --') ?></option>
                        <?php foreach ($shifts as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1"><?= pms_t('Kaitkan Akun User PMS (Opsional)', 'Link PMS User Account (Optional)') ?></label>
                    <select name="user_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= pms_t('-- Tidak Ada --', '-- None --') ?></option>
                        <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"><?= esc($u['full_name']) ?> (@<?= esc($u['username']) ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="block font-semibold mb-1"><?= pms_t('Gaji Pokok (Rp)', 'Basic Salary (Rp)') ?></label><input type="number" name="basic_salary" min="0" value="4500000" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1"><?= pms_t('Tunjangan Tetap (Rp)', 'Fixed Allowance (Rp)') ?></label><input type="number" name="allowance_fixed" min="0" value="500000" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1"><?= pms_t('Poin Service Charge', 'Service Charge Points') ?></label><input type="number" step="0.1" name="sc_point" value="1.0" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div>
                    <label class="block font-semibold mb-1"><?= pms_t('Status Kepegawaian', 'Employment Type') ?></label>
                    <select name="employment_type" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="PERMANENT"><?= pms_t('Tetap (PERMANENT)', 'Permanent') ?></option><option value="CONTRACT"><?= pms_t('Kontrak (CONTRACT)', 'Contract') ?></option><option value="PROBATION"><?= pms_t('Masa Percobaan (PROBATION)', 'Probation') ?></option><option value="DAILY_WORKER"><?= pms_t('Harian (DAILY_WORKER)', 'Daily Worker') ?></option>
                    </select>
                </div>
                <div><label class="block font-semibold mb-1"><?= pms_t('Telepon', 'Phone') ?></label><input type="text" name="phone" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1"><?= pms_t('Tanggal Bergabung', 'Join Date') ?></label><input type="date" name="join_date" value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalAddEmp').classList.add('hidden')" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-semibold"><?= pms_t('Batal', 'Cancel') ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><?= pms_t('Simpan', 'Save') ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
