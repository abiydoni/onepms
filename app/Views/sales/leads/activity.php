<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-phone-volume mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-activity-add')" class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= esc(pms_t('Catat Aktivitas Baru', 'Log New Activity')) ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Tanggal', 'Date')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Tipe & Subjek', 'Type & Subject')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Prospek / Perusahaan', 'Lead / Company')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Next Follow Up', 'Next Follow-Up')) ?></th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Aksi', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($activities)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada aktivitas sales tercatat.', 'No sales activities logged yet.')) ?></td></tr>
                    <?php else: foreach ($activities as $a): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500"><?= esc($a['activity_date']) ?></td>
                            <td class="px-4 py-3">
                                <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px] mr-1"><?= esc($a['activity_type']) ?></span>
                                <span class="font-semibold text-slate-900"><?= esc($a['subject']) ?></span>
                                <?php if ($a['outcome']): ?><div class="text-[11px] text-slate-500 mt-0.5"><?= esc(pms_t('Hasil:', 'Outcome:')) ?> <?= esc($a['outcome']) ?></div><?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-slate-700"><?= esc($a['lead_title'] ?: ($a['company_name'] ?: '-')) ?></td>
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($a['next_follow_up'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $a['status'] === 'DONE' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>"><?= esc($a['status']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <?php if ($a['status'] !== 'DONE'): ?>
                                    <form method="post" action="<?= base_url('sales/activity/update/' . $a['id']) ?>" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="DONE">
                                        <button type="submit" class="px-2 py-1 rounded bg-emerald-50 text-emerald-700 font-semibold hover:bg-emerald-100"><i class="fa-solid fa-check"></i> <?= esc(pms_t('Selesai', 'Done')) ?></button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= base_url('sales/activity/delete/' . $a['id']) ?>" class="inline" onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus aktivitas ini?', 'Delete this activity?'), 'js') ?>', text: '<?= esc(pms_t('Aktivitas yang dihapus tidak dapat dikembalikan.', 'Deleted activity cannot be restored.'), 'js') ?>', danger: true })">
                                    <?= csrf_field() ?>
                                    <button type="submit" title="<?= esc(pms_t('Hapus', 'Delete')) ?>" class="px-2 py-1 rounded bg-rose-50 text-rose-600"><i class="fa-solid fa-trash"></i></button>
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
<div id="modal-activity-add" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-activity-add')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl overflow-hidden border border-slate-200">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-phone-volume text-blue-600"></i>
                <span><?= esc(pms_t('Catat Aktivitas / Follow Up Baru', 'Log New Activity / Follow-Up')) ?></span>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-activity-add')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('sales/activity/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Subjek *', 'Subject *')) ?></label>
                    <input type="text" name="subject" required placeholder="<?= esc(pms_t('Subjek (mis. Kirim penawaran meeting)...', 'Subject (e.g., Send meeting proposal)...')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tipe Aktivitas', 'Activity Type')) ?></label>
                    <select name="activity_type" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <?php foreach (['CALL', 'EMAIL', 'MEETING', 'SITE_VISIT', 'PROPOSAL', 'FOLLOW_UP'] as $t): ?>
                            <option value="<?= esc($t) ?>"><?= esc($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tanggal & Waktu', 'Date & Time')) ?></label>
                    <input type="datetime-local" name="activity_date" value="<?= date('Y-m-d\TH:i') ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Prospek', 'Lead')) ?></label>
                    <select name="lead_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('-- Kaitkan Prospek (Opsional) --', '-- Link Lead (Optional) --')) ?></option>
                        <?php foreach ($leads as $l): ?>
                            <option value="<?= (int) $l['id'] ?>">[<?= esc($l['lead_code']) ?>] <?= esc($l['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Corporate / TA', 'Corporate / TA')) ?></label>
                    <select name="fo_company_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('-- Kaitkan Corporate/TA (Opsional) --', '-- Link Corporate/TA (Optional) --')) ?></option>
                        <?php foreach ($companies as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tanggal Follow Up Berikutnya', 'Next Follow-Up Date')) ?></label>
                    <input type="date" name="next_follow_up" title="<?= esc(pms_t('Tanggal Follow Up Berikutnya', 'Next Follow-Up Date')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-activity-add')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Simpan Aktivitas', 'Save Activity')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
