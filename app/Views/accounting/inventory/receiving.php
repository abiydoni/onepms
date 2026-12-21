<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-truck-ramp-box mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-add-receiving')" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= pms_t('Terima Barang', 'Receive Goods') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3"><?= pms_t('No. Receiving', 'Receiving No.') ?></th><th class="px-4 py-3">PO / Vendor</th><th class="px-4 py-3"><?= pms_t('Gudang / SJ', 'Store / DN') ?></th><th class="px-4 py-3 text-center">Qty</th><th class="px-4 py-3 text-right"><?= pms_t('Total Nilai', 'Total Value') ?></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($receivings)): ?>
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada penerimaan barang.', 'No goods receiving records yet.') ?></td></tr>
                <?php else: foreach ($receivings as $r): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-bold text-emerald-700"><?= esc($r['rcv_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($r['rcv_date']) ?></div></td>
                        <td class="px-4 py-3 font-semibold"><?= esc($r['po_no'] ?: '-') ?> · <?= esc($r['vendor_name'] ?: '-') ?></td>
                        <td class="px-4 py-3"><?= esc($r['store_name'] ?: '-') ?> · <?= pms_t('SJ', 'DN') ?>: <?= esc($r['delivery_note'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-center font-bold"><?= number_format((float) $r['qty_received'], 2) ?></td>
                        <td class="px-4 py-3 text-right font-bold">Rp <?= number_format((float) $r['total_amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-receiving" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-receiving')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-truck-ramp-box text-emerald-600"></i> <?= pms_t('Terima Barang dari PO yang Disetujui', 'Receive Goods from Approved PO') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-receiving')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('accounting/receiving/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Pilih PO Approved *', 'Select Approved PO *') ?></label>
                <select name="po_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= pms_t('-- Pilih PO Approved * --', '-- Select Approved PO * --') ?></option>
                    <?php foreach ($approvedPos as $po): ?>
                        <option value="<?= (int) $po['id'] ?>">[<?= esc($po['po_no']) ?>] <?= esc($po['vendor_name']) ?> — <?= esc($po['description']) ?> (Qty: <?= esc($po['qty']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Gudang Penerima', 'Receiving Store') ?></label>
                    <select name="store_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= pms_t('-- Gudang Penerima --', '-- Receiving Store --') ?></option>
                        <?php foreach ($stores as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('No. Surat Jalan', 'Delivery Note No.') ?></label>
                    <input type="text" name="delivery_note" placeholder="<?= esc(pms_t('No. Surat Jalan', 'Delivery Note No.')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 cursor-pointer">
                <input type="checkbox" name="auto_ap" value="1" checked class="rounded accent-emerald-600">
                <span>+ AP Bill</span>
            </label>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-receiving')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-check mr-1"></i><?= pms_t('Terima', 'Receive') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
