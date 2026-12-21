<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-dolly mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-add-requisition')" class="px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= pms_t('Buat Permintaan', 'New Requisition') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3"><?= pms_t('No. Req &amp; Tanggal', 'Req No. &amp; Date') ?></th><th class="px-4 py-3"><?= pms_t('Departemen / Gudang', 'Department / Store') ?></th><th class="px-4 py-3"><?= pms_t('Barang', 'Item') ?></th><th class="px-4 py-3 text-center">Qty</th><th class="px-4 py-3 text-center">Status</th><th class="px-4 py-3 text-right"><?= pms_t('Aksi', 'Action') ?></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($reqs)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada permintaan barang gudang.', 'No store requisitions yet.') ?></td></tr>
                <?php else: foreach ($reqs as $r): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($r['req_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($r['req_date']) ?></div></td>
                        <td class="px-4 py-3"><?= esc($r['dept_name'] ?: '-') ?><div class="text-[10px] text-slate-400"><?= esc($r['store_name'] ?: '-') ?></div></td>
                        <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($r['item_name']) ?></td>
                        <td class="px-4 py-3 text-center font-bold"><?= number_format((float) $r['qty'], 2) ?> <?= esc($r['unit']) ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $r['status'] === 'ISSUED' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>"><?= esc($r['status']) ?></span></td>
                        <td class="px-4 py-3 text-right">
                            <?php if ($r['status'] === 'PENDING'): ?>
                                <form method="post" action="<?= base_url('accounting/requisition/update/' . $r['id']) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="status" value="ISSUED"><button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold"><?= pms_t('Keluarkan Stok', 'Issue Stock') ?></button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-requisition" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-requisition')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-dolly text-blue-600"></i> <?= pms_t('Buat Permintaan Barang (Store Requisition)', 'Create Store Requisition') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-requisition')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('accounting/requisition/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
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
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Gudang', 'Store') ?></label>
                    <select name="store_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= pms_t('-- Gudang --', '-- Store --') ?></option>
                        <?php foreach ($stores as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Pilih Barang *', 'Select Item *') ?></label>
                <select name="item_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= pms_t('-- Pilih Barang * --', '-- Select Item * --') ?></option>
                    <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>">[<?= esc($i['item_code']) ?>] <?= esc($i['name']) ?> (<?= pms_t('stok', 'stock') ?>: <?= esc($i['current_stock']) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Qty *</label>
                <input type="number" step="0.01" min="0.01" name="qty" value="1" required placeholder="Qty" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-requisition')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-plus mr-1"></i><?= pms_t('Ajukan', 'Submit') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
