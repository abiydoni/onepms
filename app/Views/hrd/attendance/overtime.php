<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-business-time mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <button type="button" onclick="pmsOpenModal('modal-hrd-overtime')"
            class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm flex items-center gap-1.5 transition cursor-pointer">
        <i class="fa-solid fa-plus"></i> <?= pms_t('Input Lembur', 'Record Overtime') ?>
    </button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>
    <?php if (session('error')): ?><div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr><th class="px-4 py-3"><?= pms_t('Tanggal', 'Date') ?></th><th class="px-4 py-3"><?= pms_t('Karyawan', 'Employee') ?></th><th class="px-4 py-3 text-center"><?= pms_t('Durasi', 'Duration') ?></th><th class="px-4 py-3 text-right"><?= pms_t('Total Upah', 'Total Pay') ?></th><th class="px-4 py-3 text-center"><?= pms_t('Status', 'Status') ?></th><th class="px-4 py-3 text-right"><?= pms_t('Approval', 'Approval') ?></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($overtimes)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada data lembur.', 'No overtime records yet.') ?></td></tr>
                    <?php else: foreach ($overtimes as $o): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($o['overtime_date']) ?></td>
                            <td class="px-4 py-3 font-bold text-slate-900"><?= esc($o['full_name']) ?> <span class="text-[10px] font-normal text-slate-400">(<?= esc($o['dept_name'] ?: '-') ?>)</span></td>
                            <td class="px-4 py-3 text-center font-bold"><?= esc($o['hours']) ?> <?= pms_t('jam', 'hrs') ?></td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700">Rp <?= number_format((float) $o['total_amount'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $o['status'] === 'APPROVED' ? 'bg-emerald-100 text-emerald-700' : ($o['status'] === 'REJECTED' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') ?>"><?= esc($o['status']) ?></span></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <?php if ($o['status'] === 'PENDING'): ?>
                                    <form method="post" action="<?= base_url('hrd/overtime/update/' . $o['id']) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="status" value="APPROVED"><button type="submit" class="px-2 py-1 rounded bg-emerald-600 text-white font-semibold"><?= pms_t('Setujui', 'Approve') ?></button></form>
                                    <form method="post" action="<?= base_url('hrd/overtime/update/' . $o['id']) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="status" value="REJECTED"><button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-600 font-semibold"><?= pms_t('Tolak', 'Reject') ?></button></form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-hrd-overtime" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-hrd-overtime')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-business-time text-blue-600"></i>
                <?= pms_t('Input Lembur Karyawan', 'Record Employee Overtime') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-hrd-overtime')" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('hrd/overtime/store') ?>" class="p-5 overflow-y-auto space-y-4 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Karyawan', 'Employee') ?> <span class="text-rose-500">*</span></label>
                <select name="employee_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white focus:border-blue-500 focus:outline-none">
                    <option value=""><?= pms_t('-- Pilih Karyawan * --', '-- Select Employee * --') ?></option>
                    <?php foreach ($employees as $e): ?><option value="<?= (int) $e['id'] ?>"><?= esc($e['full_name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Tanggal', 'Date') ?></label>
                    <input type="date" name="overtime_date" value="<?= esc($businessDate) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Jam', 'Hours') ?></label>
                    <input type="number" step="0.5" min="0.5" name="hours" value="2" placeholder="<?= esc(pms_t('Jam', 'Hours')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-blue-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Tarif/Jam', 'Rate/Hour') ?></label>
                    <input type="number" name="rate_per_hour" value="25000" placeholder="<?= esc(pms_t('Tarif/Jam', 'Rate/Hour')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-blue-500 focus:outline-none">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-hrd-overtime')" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold transition cursor-pointer">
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
