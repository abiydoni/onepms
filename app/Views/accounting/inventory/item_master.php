<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-boxes-stacked mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-add-item')" class="px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= pms_t('Tambah Barang', 'Add Item') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3"><?= pms_t('Kode &amp; Nama Barang', 'Item Code &amp; Name') ?></th><th class="px-4 py-3"><?= pms_t('Gudang / Kategori', 'Store / Category') ?></th><th class="px-4 py-3 text-center"><?= pms_t('Stok', 'Stock') ?></th><th class="px-4 py-3 text-right"><?= pms_t('Harga Satuan', 'Unit Cost') ?></th><th class="px-4 py-3 text-right"><?= pms_t('Nilai Stok', 'Stock Value') ?></th><th class="px-4 py-3 text-right"><?= pms_t('Kartu Stok', 'Stock Card') ?></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada master barang.', 'No master items yet.') ?></td></tr>
                <?php else: foreach ($items as $i): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3"><div class="font-bold text-slate-900"><?= esc($i['name']) ?></div><div class="text-[11px] font-mono text-blue-600"><?= esc($i['item_code']) ?></div></td>
                        <td class="px-4 py-3"><?= esc($i['store_name'] ?: '-') ?> · <span class="text-slate-400"><?= esc($i['category']) ?></span></td>
                        <td class="px-4 py-3 text-center font-bold <?= (float) $i['current_stock'] <= (float) $i['min_stock'] ? 'text-rose-600' : 'text-emerald-700' ?>"><?= number_format((float) $i['current_stock'], 2) ?> <?= esc($i['unit']) ?></td>
                        <td class="px-4 py-3 text-right">Rp <?= number_format((float) $i['unit_cost'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right font-bold">Rp <?= number_format((float) $i['current_stock'] * (float) $i['unit_cost'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right"><a href="<?= base_url('accounting/stock-card?item_id=' . $i['id']) ?>" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold"><?= pms_t('Kartu Stok', 'Stock Card') ?></a></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-item" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-item')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-boxes-stacked text-blue-600"></i> <?= pms_t('Tambah Master Barang', 'Add Master Item') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-item')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('accounting/item-master/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Nama Barang *', 'Item Name *') ?></label>
                <input type="text" name="name" required placeholder="<?= esc(pms_t('Nama Barang *', 'Item Name *')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Kategori', 'Category') ?></label>
                    <input type="text" name="category" value="Supplies" placeholder="<?= esc(pms_t('Kategori', 'Category')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Satuan', 'Unit') ?></label>
                    <input type="text" name="unit" value="pcs" placeholder="<?= esc(pms_t('Satuan', 'Unit')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Gudang Default', 'Default Store') ?></label>
                <select name="store_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= pms_t('-- Gudang Default --', '-- Default Store --') ?></option>
                    <?php foreach ($stores as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Stok Awal', 'Initial Stock') ?></label>
                    <input type="number" step="0.01" name="current_stock" value="0" placeholder="<?= esc(pms_t('Stok Awal', 'Initial Stock')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Harga Satuan (Rp)', 'Unit Cost (Rp)') ?></label>
                    <input type="number" name="unit_cost" value="0" placeholder="<?= esc(pms_t('Harga Satuan (Rp)', 'Unit Cost (Rp)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-item')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-plus mr-1"></i><?= pms_t('Simpan Barang', 'Save Item') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
