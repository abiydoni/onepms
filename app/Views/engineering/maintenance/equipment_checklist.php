<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-clipboard-check mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-record-checklist')" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
    <i class="fa-solid fa-plus"></i><?= esc(pms_t('Catat Inspeksi', 'Record Equipment Check')) ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$shiftLabels = [
    'morning'   => pms_t('Pagi', 'Morning'),
    'afternoon' => pms_t('Siang', 'Afternoon'),
    'night'     => pms_t('Malam', 'Night'),
];
$statusLabels = [
    'NORMAL'  => pms_t('NORMAL', 'NORMAL'),
    'WARNING' => pms_t('PERINGATAN', 'WARNING'),
    'FAULT'   => pms_t('RUSAK (FAULT)', 'FAULT'),
];
?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <span class="font-bold text-xs text-slate-800"><?= esc(pms_t('Log Checklist Tanggal', 'Checklist Log for')) ?> <?= esc($date) ?></span>
            <form method="get" action="<?= base_url('engineering/equipment-checklist') ?>"><input type="date" name="date" value="<?= esc($date) ?>" onchange="this.form.submit()" class="px-2.5 py-1 rounded border border-slate-300 text-xs"></form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5"><?= esc(pms_t('Shift', 'Shift')) ?></th>
                        <th class="px-4 py-2.5"><?= esc(pms_t('Peralatan & Area', 'Equipment & Area')) ?></th>
                        <th class="px-4 py-2.5"><?= esc(pms_t('Bacaan', 'Reading')) ?></th>
                        <th class="px-4 py-2.5 text-center"><?= esc(pms_t('Status', 'Status')) ?></th>
                        <th class="px-4 py-2.5"><?= esc(pms_t('Pemeriksa & WO', 'Inspector & WO')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($items)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada checklist dicatat pada tanggal ini.', 'No checklist recorded on this date.')) ?></td></tr>
                    <?php else: foreach ($items as $it): ?>
                        <tr>
                            <td class="px-4 py-3 font-semibold"><?= esc($shiftLabels[$it['shift']] ?? ucfirst((string) $it['shift'])) ?></td>
                            <td class="px-4 py-3"><div class="font-bold text-slate-900"><?= esc($it['equipment_name']) ?></div><div class="text-[11px] text-slate-400"><?= esc($it['area'] ?: '-') ?></div></td>
                            <td class="px-4 py-3 font-mono"><?= esc($it['reading_value'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $it['status'] === 'NORMAL' ? 'bg-emerald-100 text-emerald-700' : ($it['status'] === 'FAULT' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') ?>"><?= esc($statusLabels[$it['status']] ?? $it['status']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                <?= esc($it['checker_name'] ?: '-') ?>
                                <?php if ($it['wo_no']): ?><a href="<?= base_url('engineering/wo-list') ?>" class="ml-1.5 px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($it['wo_no']) ?></a><?php endif; ?>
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
<div id="modal-record-checklist" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-record-checklist')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-clipboard-check text-blue-600"></i><?= esc(pms_t('Catat Inspeksi / Checklist Peralatan', 'Record Equipment Inspection / Checklist')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-record-checklist')" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/70 inline-flex items-center justify-center transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('engineering/equipment-checklist/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tanggal', 'Date')) ?></label>
                    <input type="date" name="check_date" value="<?= esc($date) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Shift', 'Shift')) ?></label>
                    <select name="shift" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="morning"><?= esc(pms_t('Shift Pagi', 'Morning Shift')) ?></option>
                        <option value="afternoon"><?= esc(pms_t('Shift Siang', 'Afternoon Shift')) ?></option>
                        <option value="night"><?= esc(pms_t('Shift Malam', 'Night Shift')) ?></option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Aset (Opsional)', 'Asset (Optional)')) ?></label>
                <select name="asset_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= esc(pms_t('-- Pilih Aset (Opsional) --', '-- Select Asset (Optional) --')) ?></option>
                    <?php foreach ($assets as $a): ?><option value="<?= (int) $a['id'] ?>">[<?= esc($a['asset_code']) ?>] <?= esc($a['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Nama Peralatan (jika manual)', 'Equipment Name (if manual)')) ?></label>
                    <input type="text" name="equipment_name" placeholder="<?= esc(pms_t('Nama Peralatan (jika manual)', 'Equipment Name (if manual)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Area', 'Area')) ?></label>
                    <input type="text" name="area" placeholder="<?= esc(pms_t('Area (mis. Ruang Pompa / Rooftop)', 'Area (e.g., Pump Room / Rooftop)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Nilai Bacaan', 'Reading Value')) ?></label>
                    <input type="text" name="reading_value" placeholder="<?= esc(pms_t('Nilai Bacaan (mis. 220V / 4.2 Bar)', 'Reading Value (e.g., 220V / 4.2 Bar)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Status', 'Status')) ?></label>
                    <select name="status" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="NORMAL"><?= esc(pms_t('NORMAL', 'NORMAL')) ?></option>
                        <option value="WARNING"><?= esc(pms_t('WARNING (Peringatan)', 'WARNING')) ?></option>
                        <option value="FAULT"><?= esc(pms_t('FAULT (Rusak)', 'FAULT')) ?></option>
                    </select>
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 pt-1">
                <input type="checkbox" name="auto_wo" value="1" checked class="rounded border-slate-300 text-blue-600">
                <?= esc(pms_t('Auto WO jika FAULT', 'Auto WO on FAULT')) ?>
            </label>
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-record-checklist')" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-check mr-1"></i><?= esc(pms_t('Simpan', 'Save')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
