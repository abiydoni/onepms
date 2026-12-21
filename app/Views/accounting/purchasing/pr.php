<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-file-pen mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-add-pr')" class="px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= pms_t('Buat PR', 'Create PR') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3"><?= pms_t('No. PR &amp; Tanggal', 'PR No. &amp; Date') ?></th><th class="px-4 py-3"><?= pms_t('Departemen', 'Department') ?></th><th class="px-4 py-3"><?= pms_t('Barang', 'Item') ?></th><th class="px-4 py-3 text-center">Qty</th><th class="px-4 py-3 text-right"><?= pms_t('Estimasi Total', 'Est. Total') ?></th><th class="px-4 py-3 text-center">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($prs)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada Purchase Request.', 'No Purchase Requests yet.') ?></td></tr>
                <?php else: foreach ($prs as $p): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($p['pr_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($p['pr_date']) ?></div></td>
                        <td class="px-4 py-3"><?= esc($p['dept_name'] ?: '-') ?></td>
                        <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($p['item_name']) ?></td>
                        <td class="px-4 py-3 text-center font-bold"><?= number_format((float) $p['qty'], 2) ?> <?= esc($p['unit']) ?></td>
                        <td class="px-4 py-3 text-right font-bold">Rp <?= number_format((float) $p['est_total'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $p['status'] === 'CONVERTED_PO' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>"><?= esc($p['status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-pr" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-pr')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-file-pen text-blue-600"></i> <?= pms_t('Buat Permintaan Pembelian (PR)', 'Create Purchase Request (PR)') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-pr')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('accounting/purchase-request/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Departemen', 'Department') ?></label>
                    <select name="department_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= pms_t('-- Departemen --', '-- Department --') ?></option>
                        <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= esc($d['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Master Barang (Opsional)', 'Master Item (Optional)') ?></label>
                    <select name="item_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= pms_t('-- Master Barang (Opsional) --', '-- Master Item (Optional) --') ?></option>
                        <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>"><?= esc($i['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Atau Nama Barang Manual', 'Or Manual Item Name') ?></label>
                <input type="text" name="item_name" placeholder="<?= esc(pms_t('Atau Nama Barang Manual', 'Or Manual Item Name')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Qty</label>
                    <input type="number" step="0.01" min="0.01" name="qty" value="1" placeholder="Qty" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Est. Harga Satuan', 'Est. Unit Cost') ?></label>
                    <input type="number" name="est_unit_cost" value="0" placeholder="<?= esc(pms_t('Est. Harga Satuan', 'Est. Unit Cost')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-pr')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-plus mr-1"></i><?= pms_t('Buat PR', 'Create PR') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
