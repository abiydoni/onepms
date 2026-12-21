<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-warehouse mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-add-store')" class="px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= pms_t('Tambah Gudang', 'Add Store') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3"><?= pms_t('Kode', 'Code') ?></th><th class="px-4 py-3"><?= pms_t('Nama Gudang', 'Store Name') ?></th><th class="px-4 py-3"><?= pms_t('Tipe', 'Type') ?></th><th class="px-4 py-3"><?= pms_t('PIC / Lokasi', 'PIC / Location') ?></th><th class="px-4 py-3 text-center"><?= pms_t('Jumlah Item', 'Item Count') ?></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($stores)): ?>
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada gudang terdaftar.', 'No stores registered yet.') ?></td></tr>
                <?php else: foreach ($stores as $s): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($s['code']) ?></td>
                        <td class="px-4 py-3 font-bold text-slate-900"><?= esc($s['name']) ?></td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-bold text-[10px]"><?= esc($s['store_type']) ?></span></td>
                        <td class="px-4 py-3 text-slate-600"><?= esc($s['pic_name'] ?: '-') ?> · <?= esc($s['location'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-center font-bold"><?= (int) $s['item_count'] ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-store" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-store')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-warehouse text-blue-600"></i> <?= pms_t('Tambah Gudang / Store', 'Add Store / Warehouse') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-store')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('accounting/store-list/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Kode (Auto)', 'Code (Auto)') ?></label>
                    <input type="text" name="code" placeholder="<?= esc(pms_t('Kode (Auto)', 'Code (Auto)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 uppercase">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Tipe', 'Type') ?></label>
                    <select name="store_type" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="GENERAL">GENERAL</option>
                        <option value="FNB">FNB</option>
                        <option value="HOUSEKEEPING">HOUSEKEEPING</option>
                        <option value="ENGINEERING">ENGINEERING</option>
                        <option value="OFFICE">OFFICE</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Nama Gudang *', 'Store Name *') ?></label>
                <input type="text" name="name" required placeholder="<?= esc(pms_t('Nama Gudang *', 'Store Name *')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('PIC Gudang', 'Store PIC') ?></label>
                <input type="text" name="pic_name" placeholder="<?= esc(pms_t('PIC Gudang', 'Store PIC')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-store')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-plus mr-1"></i><?= pms_t('Simpan', 'Save') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
