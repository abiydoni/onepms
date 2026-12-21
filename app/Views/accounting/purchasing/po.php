<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-cart-shopping mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-add-po')" class="px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= pms_t('Buat PO', 'Create PO') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3"><?= pms_t('No. PO &amp; Tanggal', 'PO No. &amp; Date') ?></th><th class="px-4 py-3"><?= pms_t('Vendor / Ref PR', 'Vendor / PR Ref') ?></th><th class="px-4 py-3"><?= pms_t('Deskripsi', 'Description') ?></th><th class="px-4 py-3 text-center">Qty</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3 text-center">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($pos)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada Purchase Order.', 'No Purchase Orders yet.') ?></td></tr>
                <?php else: foreach ($pos as $po): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($po['po_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($po['po_date']) ?></div></td>
                        <td class="px-4 py-3 font-semibold"><?= esc($po['vendor_name'] ?: '-') ?><div class="text-[10px] text-slate-400"><?= $po['pr_no'] ? 'PR: ' . esc($po['pr_no']) : pms_t('PO Langsung', 'Direct PO') ?></div></td>
                        <td class="px-4 py-3"><?= esc($po['description']) ?></td>
                        <td class="px-4 py-3 text-center font-bold"><?= number_format((float) $po['qty'], 2) ?></td>
                        <td class="px-4 py-3 text-right font-bold">Rp <?= number_format((float) $po['total_amount'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $po['status'] === 'RECEIVED' ? 'bg-emerald-100 text-emerald-700' : ($po['status'] === 'APPROVED' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-800') ?>"><?= esc($po['status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-po" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-po')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-cart-shopping text-blue-600"></i> <?= pms_t('Buat Pesanan Pembelian (PO)', 'Create Purchase Order (PO)') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-po')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('accounting/purchase-order/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Pilih Vendor *', 'Select Vendor *') ?></label>
                    <select name="vendor_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= pms_t('-- Pilih Vendor * --', '-- Select Vendor * --') ?></option>
                        <?php foreach ($vendors as $v): ?><option value="<?= (int) $v['id'] ?>"><?= esc($v['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Dari PR (Opsional)', 'From PR (Optional)') ?></label>
                    <select name="pr_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= pms_t('-- Dari PR (Opsional) --', '-- From PR (Optional) --') ?></option>
                        <?php foreach ($openPrs as $pr): ?><option value="<?= (int) $pr['id'] ?>">[<?= esc($pr['pr_no']) ?>] <?= esc($pr['item_name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Deskripsi Barang *', 'Item Description *') ?></label>
                <input type="text" name="description" placeholder="<?= esc(pms_t('Deskripsi Barang *', 'Item Description *')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Qty</label>
                    <input type="number" step="0.01" min="0.01" name="qty" value="1" placeholder="Qty" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Harga Satuan (Rp)', 'Unit Price (Rp)') ?></label>
                    <input type="number" name="unit_price" value="0" placeholder="<?= esc(pms_t('Harga Satuan (Rp)', 'Unit Price (Rp)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-po')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-plus mr-1"></i><?= pms_t('Buat PO', 'Create PO') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
