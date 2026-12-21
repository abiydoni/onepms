<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-tags mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-promo-add')" class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= esc(pms_t('Promo / Voucher Baru', 'New Promo / Voucher')) ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-blue-50 border border-blue-200 rounded-xl px-4 py-2.5 text-xs text-blue-800">
        <i class="fa-solid fa-link mr-1.5"></i><?= pms_t('Terintegrasi langsung ke tabel <strong>`pms_promos`</strong> — promo yang aktif di sini otomatis dapat dipilih di <strong>Front Office Reservasi</strong> &amp; tampil di <strong>Dashboard Berita Hotel</strong>.', 'Directly integrated with the <strong>`pms_promos`</strong> table — active promos here are automatically selectable in <strong>Front Office Reservations</strong> &amp; shown on the <strong>Hotel News Dashboard</strong>.') ?>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Kode & Nama Promo', 'Code & Promo Name')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Diskon', 'Discount')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Periode & Min. Malam', 'Period & Min. Nights')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Dipakai di FO', 'Used in FO')) ?></th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Aksi', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($promos)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada promo terdaftar.', 'No promos registered yet.')) ?></td></tr>
                    <?php else: foreach ($promos as $p): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <span class="font-mono font-bold text-indigo-600 mr-1.5"><?= esc($p['code']) ?></span>
                                <span class="font-semibold text-slate-900"><?= esc($p['name']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700">
                                <?= $p['discount_type'] === 'percentage' ? esc($p['discount_value']) . '%' : 'Rp ' . number_format((float) $p['discount_value'], 0, ',', '.') ?>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($p['start_date']) ?> &rarr; <?= esc($p['end_date']) ?> (min <?= (int) $p['min_nights'] ?> <?= esc(pms_t('mlm', 'nights')) ?>)</td>
                            <td class="px-4 py-3 text-center font-bold"><?= (int) $p['usage_count'] ?>x</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= ! empty($p['is_active']) ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>"><?= ! empty($p['is_active']) ? esc(pms_t('Aktif', 'Active')) : esc(pms_t('Nonaktif', 'Inactive')) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <form method="post" action="<?= base_url('sales/promos/toggle/' . $p['id']) ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold"><?= esc(pms_t('Ubah Status', 'Toggle')) ?></button>
                                </form>
                                <form method="post" action="<?= base_url('sales/promos/delete/' . $p['id']) ?>" class="inline" onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus promo ini?', 'Delete this promo?'), 'js') ?>', text: '<?= esc(pms_t('Promo yang dihapus tidak dapat dikembalikan.', 'Deleted promo cannot be restored.'), 'js') ?>', danger: true })">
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
<div id="modal-promo-add" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-promo-add')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl overflow-hidden border border-slate-200">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-tags text-blue-600"></i>
                <span><?= esc(pms_t('Buat Promo / Voucher Baru', 'Create New Promo / Voucher')) ?></span>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-promo-add')" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('sales/promos/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Kode Promo *', 'Promo Code *')) ?></label>
                    <input type="text" name="code" required placeholder="<?= esc(pms_t('Kode Promo (mis. EARLY20)', 'Promo Code (e.g., EARLY20)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 uppercase">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Nama Promo *', 'Promo Name *')) ?></label>
                    <input type="text" name="name" required placeholder="<?= esc(pms_t('Nama Promo *', 'Promo Name *')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tipe Diskon', 'Discount Type')) ?></label>
                    <select name="discount_type" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="percentage"><?= esc(pms_t('Persentase (%)', 'Percentage (%)')) ?></option>
                        <option value="fixed"><?= esc(pms_t('Nominal Tetap (Rp)', 'Fixed Amount (Rp)')) ?></option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Nilai Diskon *', 'Discount Value *')) ?></label>
                    <input type="number" name="discount_value" min="0" step="0.01" required placeholder="<?= esc(pms_t('Nilai Diskon', 'Discount Value')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tanggal Mulai', 'Start Date')) ?></label>
                    <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tanggal Selesai', 'End Date')) ?></label>
                    <input type="date" name="end_date" value="<?= date('Y-12-31') ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Min. Malam', 'Min. Nights')) ?></label>
                    <input type="number" name="min_nights" min="1" value="1" placeholder="<?= esc(pms_t('Min. Malam', 'Min. Nights')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-promo-add')" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Simpan Promo', 'Save Promo')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
