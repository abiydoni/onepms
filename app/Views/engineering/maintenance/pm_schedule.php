<?= $this->extend('layouts/main') ?>

<?php
$freqLabels = [
    'DAILY'       => pms_t('Harian', 'Daily'),
    'WEEKLY'      => pms_t('Mingguan', 'Weekly'),
    'MONTHLY'     => pms_t('Bulanan', 'Monthly'),
    'QUARTERLY'   => pms_t('Triwulanan', 'Quarterly'),
    'SEMI_ANNUAL' => pms_t('Semesteran', 'Semi-Annual'),
    'ANNUAL'      => pms_t('Tahunan', 'Annual'),
];
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-calendar-check mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-add-pm')" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
    <i class="fa-solid fa-plus"></i><?= esc(pms_t('Tambah Jadwal PM', 'Add PM Schedule')) ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Kode & Tugas PM', 'PM Code & Task')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Aset / Lokasi', 'Asset / Location')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Frekuensi', 'Frequency')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Jadwal Berikutnya', 'Next Due Date')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('WO Terakhir', 'Last WO')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Aksi', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($schedules)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada jadwal preventive maintenance.', 'No preventive maintenance schedules yet.')) ?></td></tr>
                    <?php else: foreach ($schedules as $s):
                        $overdue = ($s['next_due_date'] && $s['next_due_date'] <= $businessDate);
                    ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($s['title']) ?></div>
                                <div class="text-[11px] font-mono text-slate-400"><?= esc($s['pm_code']) ?> &bull; PIC: <?= esc($s['assigned_name'] ?: '-') ?></div>
                            </td>
                            <td class="px-4 py-3 text-slate-700"><?= esc($s['asset_name'] ?: ($s['room_number'] ? pms_t('Kamar', 'Room') . ' ' . $s['room_number'] : ($s['venue_name'] ?: ($s['location_detail'] ?: '-')))) ?></td>
                            <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]"><?= esc($freqLabels[$s['frequency']] ?? $s['frequency']) ?></span></td>
                            <td class="px-4 py-3 text-center font-mono font-bold <?= $overdue ? 'text-rose-600' : 'text-emerald-700' ?>">
                                <?= esc($s['next_due_date']) ?> <?= $overdue ? esc(pms_t('(Jatuh Tempo)', '(Due / Overdue)')) : '' ?>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-blue-600"><?= esc($s['last_wo_no'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <form method="post" action="<?= base_url('engineering/pm-schedule/generate/' . $s['id']) ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold"><i class="fa-solid fa-wrench mr-1"></i><?= esc(pms_t('Buat WO', 'Generate WO')) ?></button>
                                </form>
                                <form method="post" action="<?= base_url('engineering/pm-schedule/delete/' . $s['id']) ?>" class="inline" onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus Jadwal PM?', 'Delete PM Schedule?'), 'js') ?>', text: '<?= esc(pms_t('Hapus jadwal PM ini?', 'Delete this PM schedule?'), 'js') ?>', danger: true })">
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

<?= $this->section('extra_content') ?>
<div id="modal-add-pm" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-pm')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-calendar-check text-blue-600"></i><?= esc(pms_t('Tambah Jadwal Preventive Maintenance', 'Add Preventive Maintenance Schedule')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-pm')" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/70 inline-flex items-center justify-center transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('engineering/pm-schedule/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Judul Tugas PM', 'PM Task Title')) ?> *</label>
                <input type="text" name="title" required placeholder="<?= esc(pms_t('Contoh: Service AC Chiller Bulanan', 'e.g., Monthly AC Chiller Service')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Frekuensi', 'Frequency')) ?></label>
                    <select name="frequency" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <?php foreach (['DAILY', 'WEEKLY', 'MONTHLY', 'QUARTERLY', 'SEMI_ANNUAL', 'ANNUAL'] as $f): ?><option value="<?= esc($f) ?>" <?= $f === 'MONTHLY' ? 'selected' : '' ?>><?= esc($freqLabels[$f] ?? $f) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Jadwal Berikutnya', 'Next Due Date')) ?></label>
                    <input type="date" name="next_due_date" value="<?= esc($businessDate) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Aset (Opsional)', 'Asset (Optional)')) ?></label>
                    <select name="asset_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('-- Kaitkan Aset (Opsional) --', '-- Link Asset (Optional) --')) ?></option>
                        <?php foreach ($assets as $a): ?><option value="<?= (int) $a['id'] ?>">[<?= esc($a['asset_code']) ?>] <?= esc($a['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Kamar (Opsional)', 'Room (Optional)')) ?></label>
                    <select name="room_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('-- Kaitkan Kamar (Opsional) --', '-- Link Room (Optional) --')) ?></option>
                        <?php foreach ($rooms as $r): ?><option value="<?= (int) $r['id'] ?>"><?= esc(pms_t('Kamar', 'Room')) ?> <?= esc($r['room_number']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Teknisi PIC', 'Technician PIC')) ?></label>
                <select name="assigned_to" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= esc(pms_t('-- Teknisi PIC --', '-- Technician PIC --')) ?></option>
                    <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"><?= esc($u['full_name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-add-pm')" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Simpan Jadwal', 'Save Schedule')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
