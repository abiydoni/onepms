<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-right-left mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-stock-transfer')" class="px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= pms_t('Transfer Stok', 'Stock Transfer') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3"><?= pms_t('Tanggal', 'Date') ?></th><th class="px-4 py-3"><?= pms_t('Barang', 'Item') ?></th><th class="px-4 py-3"><?= pms_t('Dari &rarr; Ke Gudang', 'From &rarr; To Store') ?></th><th class="px-4 py-3 text-right">Qty</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($transfers)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada riwayat transfer stok.', 'No stock transfer history yet.') ?></td></tr>
                <?php else: foreach ($transfers as $t): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-[11px]"><?= esc($t['movement_date']) ?></td>
                        <td class="px-4 py-3 font-bold"><?= esc($t['item_name']) ?></td>
                        <td class="px-4 py-3"><?= esc($t['from_store'] ?: '-') ?> &rarr; <strong><?= esc($t['to_store'] ?: '-') ?></strong></td>
                        <td class="px-4 py-3 text-right font-bold"><?= number_format((float) $t['qty'], 2) ?> <?= esc($t['unit']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-stock-transfer" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-stock-transfer')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-right-left text-blue-600"></i> <?= pms_t('Transfer Stok Antar Gudang', 'Inter-Store Stock Transfer') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-stock-transfer')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('accounting/stock-transfer/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Pilih Barang *', 'Select Item *') ?></label>
                <select name="item_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= pms_t('-- Pilih Barang * --', '-- Select Item * --') ?></option>
                    <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>"><?= esc($i['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Dari Gudang', 'From Store') ?></label>
                    <select name="from_store_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= pms_t('-- Dari Gudang --', '-- From Store --') ?></option>
                        <?php foreach ($stores as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Ke Gudang Tujuan *', 'To Destination Store *') ?></label>
                    <select name="to_store_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= pms_t('-- Ke Gudang Tujuan * --', '-- To Destination Store * --') ?></option>
                        <?php foreach ($stores as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Qty *</label>
                <input type="number" step="0.01" min="0.01" name="qty" value="1" required placeholder="Qty" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-stock-transfer')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-right-left mr-1"></i>Transfer
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
