<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-file-contract mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-corporate-rate-add')" class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= esc(pms_t('Kontrak Tarif Baru', 'New Rate Contract')) ?>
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
                        <th class="px-4 py-3"><?= esc(pms_t('No. Kontrak', 'Contract No.')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Perusahaan / TA', 'Company / TA')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Tipe Kamar / Rate Plan', 'Room Type / Rate Plan')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Tarif Kontrak / Diskon', 'Contract Rate / Discount')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Periode Berlaku', 'Validity Period')) ?></th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Aksi', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($rates)): ?>
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada kontrak tarif corporate.', 'No corporate rate contracts yet.')) ?></td></tr>
                    <?php else: foreach ($rates as $r): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($r['contract_no']) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($r['company_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($r['room_type_name'] ?: pms_t('Semua Tipe', 'All Types')) ?> &bull; <?= esc($r['rate_plan_name'] ?: pms_t('Semua Plan', 'All Plans')) ?></td>
                            <td class="px-4 py-3 text-right font-bold">
                                Rp <?= number_format((float) $r['contract_rate'], 0, ',', '.') ?>
                                <?php if ((float) $r['discount_percent'] > 0): ?><span class="text-emerald-600 ml-1">(-<?= esc($r['discount_percent']) ?>%)</span><?php endif; ?>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($r['valid_from']) ?> &rarr; <?= esc($r['valid_to']) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $r['status'] === 'ACTIVE' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>"><?= esc($r['status']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url('sales/corporate-rates/delete/' . $r['id']) ?>" class="inline" onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus kontrak ini?', 'Delete this contract?'), 'js') ?>', text: '<?= esc(pms_t('Kontrak tarif yang dihapus tidak dapat dikembalikan.', 'Deleted rate contract cannot be restored.'), 'js') ?>', danger: true })">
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
<div id="modal-corporate-rate-add" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-corporate-rate-add')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl overflow-hidden border border-slate-200">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-file-contract text-blue-600"></i>
                <span><?= esc(pms_t('Buat Kontrak Tarif Corporate / TA', 'Create Corporate / TA Rate Contract')) ?></span>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-corporate-rate-add')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('sales/corporate-rates/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Perusahaan / TA *', 'Company / TA *')) ?></label>
                    <select name="fo_company_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('-- Pilih Perusahaan / TA * --', '-- Select Company / TA * --')) ?></option>
                        <?php foreach ($companies as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?> (<?= esc($c['segment']) ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tipe Kamar', 'Room Type')) ?></label>
                    <select name="room_type_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('Semua Tipe Kamar', 'All Room Types')) ?></option>
                        <?php foreach ($roomTypes as $rt): ?><option value="<?= (int) $rt['id'] ?>"><?= esc($rt['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Rate Plan', 'Rate Plan')) ?></label>
                    <select name="rate_plan_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('Semua Rate Plan', 'All Rate Plans')) ?></option>
                        <?php foreach ($ratePlans as $rp): ?><option value="<?= (int) $rp['id'] ?>"><?= esc($rp['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Harga Kontrak / Malam (Rp)', 'Contract Rate / Night (Rp)')) ?></label>
                    <input type="number" name="contract_rate" min="0" placeholder="<?= esc(pms_t('Harga Kontrak / Malam (Rp)', 'Contract Rate / Night (Rp)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Diskon (%)', 'Discount (%)')) ?></label>
                    <input type="number" step="0.5" name="discount_percent" min="0" max="100" placeholder="<?= esc(pms_t('Diskon (%)', 'Discount (%)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Berlaku Dari', 'Valid From')) ?></label>
                    <input type="date" name="valid_from" value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Berlaku Sampai', 'Valid To')) ?></label>
                    <input type="date" name="valid_to" value="<?= date('Y-12-31') ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-corporate-rate-add')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Simpan Kontrak', 'Save Contract')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
