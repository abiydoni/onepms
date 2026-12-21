<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-cubes-stacked mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-allotment-add')" class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= esc(pms_t('Alokasi Kamar Baru', 'New Room Allotment')) ?>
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
                        <th class="px-4 py-3">Partner (TA/OTA/Corp)</th>
                        <th class="px-4 py-3"><?= esc(pms_t('Tipe Kamar', 'Room Type')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Periode', 'Period')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Alokasi / Terpakai / Sisa', 'Allotted / Picked Up / Remaining')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Cut-off & Tipe', 'Cut-off & Type')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Update Terpakai / Aksi', 'Update Picked Up / Actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($allotments)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada data allotment kamar.', 'No room allotments yet.')) ?></td></tr>
                    <?php else: foreach ($allotments as $al):
                        $rem = max(0, (int) $al['allotted_rooms'] - (int) $al['picked_up_rooms']);
                    ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-bold text-slate-900"><?= esc($al['company_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-700"><?= esc($al['room_type_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($al['start_date']) ?> &rarr; <?= esc($al['end_date']) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="font-bold text-slate-800"><?= (int) $al['allotted_rooms'] ?></span> /
                                <span class="font-bold text-blue-600"><?= (int) $al['picked_up_rooms'] ?></span> /
                                <span class="font-bold <?= $rem > 0 ? 'text-emerald-600' : 'text-rose-600' ?>"><?= $rem ?></span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold"><?= esc($al['release_type']) ?></span>
                                <span class="text-[11px] text-slate-400 ml-1"><?= esc(pms_t('H-', 'D-')) ?><?= (int) $al['cutoff_days'] ?></span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <form method="post" action="<?= base_url('sales/allotment/update/' . $al['id']) ?>" class="inline-flex items-center gap-1">
                                    <?= csrf_field() ?>
                                    <input type="number" name="picked_up_rooms" min="0" max="<?= (int) $al['allotted_rooms'] ?>" value="<?= (int) $al['picked_up_rooms'] ?>" class="w-16 px-2 py-1 rounded border border-slate-300 text-center">
                                    <button type="submit" class="px-2 py-1 rounded bg-blue-50 text-blue-700 font-semibold hover:bg-blue-100"><?= esc(pms_t('Simpan', 'Save')) ?></button>
                                </form>
                                <form method="post" action="<?= base_url('sales/allotment/delete/' . $al['id']) ?>" class="inline ml-1" onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus allotment ini?', 'Delete this allotment?'), 'js') ?>', text: '<?= esc(pms_t('Data allotment yang dihapus tidak dapat dikembalikan.', 'Deleted allotment data cannot be restored.'), 'js') ?>', danger: true })">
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
<div id="modal-allotment-add" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-allotment-add')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl overflow-hidden border border-slate-200">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-cubes-stacked text-blue-600"></i>
                <span><?= esc(pms_t('Alokasi Kamar (Allotment) Baru', 'New Room Allotment')) ?></span>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-allotment-add')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('sales/allotment/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Partner (TA/OTA/Corp) *', 'Partner (TA/OTA/Corp) *')) ?></label>
                    <select name="fo_company_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('-- Pilih Travel Agent / OTA / Corp * --', '-- Select Travel Agent / OTA / Corp * --')) ?></option>
                        <?php foreach ($companies as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?> (<?= esc($c['segment']) ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tipe Kamar *', 'Room Type *')) ?></label>
                    <select name="room_type_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('-- Pilih Tipe Kamar * --', '-- Select Room Type * --')) ?></option>
                        <?php foreach ($roomTypes as $rt): ?><option value="<?= (int) $rt['id'] ?>"><?= esc($rt['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tanggal Mulai', 'Start Date')) ?></label>
                    <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tanggal Selesai', 'End Date')) ?></label>
                    <input type="date" name="end_date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Jumlah Kamar', 'Number of Rooms')) ?></label>
                    <input type="number" name="allotted_rooms" min="1" value="5" placeholder="<?= esc(pms_t('Jumlah Kamar', 'Number of Rooms')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Cut-off (Hari)', 'Cut-off (Days)')) ?></label>
                    <input type="number" name="cutoff_days" min="0" value="3" placeholder="<?= esc(pms_t('Cut-off (Hari)', 'Cut-off (Days)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tipe Release', 'Release Type')) ?></label>
                    <select name="release_type" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="COMMITTED">COMMITTED</option>
                        <option value="FREE_SALE">FREE_SALE</option>
                        <option value="ON_REQUEST">ON_REQUEST</option>
                    </select>
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-allotment-add')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Simpan Allotment', 'Save Allotment')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
