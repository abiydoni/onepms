<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-gears mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= base_url('accounting/purchase-request') ?>" class="px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-xs inline-flex items-center gap-1.5 border border-indigo-200/70 transition-colors">
    <i class="fa-solid fa-cart-plus"></i><?= esc(pms_t('Buat PR Pembelian', 'Create Purchase Request')) ?>
</a>
<a href="<?= base_url('accounting/vendor-list') ?>" class="px-3 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 border border-slate-200 transition-colors">
    <i class="fa-solid fa-truck-field"></i><?= esc(pms_t('Daftar Vendor', 'Vendor List')) ?>
</a>
<button type="button" onclick="pmsOpenModal('modal-add-sparepart')" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
    <i class="fa-solid fa-plus"></i><?= esc(pms_t('Tambah Sparepart', 'Add Sparepart')) ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Kode & Sparepart', 'Code & Sparepart')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Stok / Min', 'Stock / Min')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Harga Satuan', 'Unit Cost')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Mutasi Stok (IN / OUT ke Work Order)', 'Stock Movement (IN / OUT to Work Order)')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($parts)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada data sparepart.', 'No sparepart records yet.')) ?></td></tr>
                    <?php else: foreach ($parts as $p):
                        $low = (float) $p['current_stock'] <= (float) $p['min_stock'];
                    ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($p['name']) ?></div>
                                <div class="text-[11px] font-mono text-slate-400"><?= esc($p['part_code']) ?> &bull; <?= esc($p['category']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full font-bold <?= $low ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' ?>">
                                    <?= number_format((float) $p['current_stock'], 0) ?> <?= esc($p['unit']) ?>
                                </span>
                                <div class="text-[10px] text-slate-400 mt-0.5">Min: <?= number_format((float) $p['min_stock'], 0) ?></div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">Rp <?= number_format((float) $p['unit_cost'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url('engineering/sparepart-stock/update/' . $p['id']) ?>" class="inline-flex flex-wrap items-center justify-end gap-1">
                                    <?= csrf_field() ?>
                                    <select name="movement_type" class="px-2 py-1 rounded border border-slate-300 text-[11px] bg-white">
                                        <option value="OUT"><?= esc(pms_t('OUT (Pakai)', 'OUT (Use)')) ?></option>
                                        <option value="IN"><?= esc(pms_t('IN (Masuk)', 'IN (Restock)')) ?></option>
                                    </select>
                                    <input type="number" step="1" min="1" name="qty" value="1" class="w-14 px-2 py-1 rounded border border-slate-300 text-center">
                                    <select name="wo_id" class="px-2 py-1 rounded border border-slate-300 text-[11px] bg-white max-w-[150px]">
                                        <option value=""><?= esc(pms_t('-- WO (Opsional) --', '-- WO (Optional) --')) ?></option>
                                        <?php foreach ($openWos as $wo): ?><option value="<?= (int) $wo['id'] ?>"><?= esc($wo['wo_no']) ?></option><?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-white font-semibold"><?= esc(pms_t('Proses', 'Process')) ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Mutasi -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800"><?= esc(pms_t('Riwayat Mutasi Sparepart Terbaru', 'Recent Sparepart Movement History')) ?></div>
        <div class="divide-y divide-slate-100 text-xs">
            <?php if (empty($movements)): ?>
                <div class="p-6 text-center text-slate-400"><?= esc(pms_t('Belum ada mutasi stok.', 'No stock movements yet.')) ?></div>
            <?php else: foreach ($movements as $m): ?>
                <div class="px-4 py-2.5 flex items-center justify-between">
                    <div>
                        <span class="px-1.5 py-0.5 rounded font-bold text-[10px] mr-1.5 <?= $m['movement_type'] === 'IN' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>"><?= esc($m['movement_type']) ?></span>
                        <strong><?= esc($m['part_name']) ?></strong> (<?= number_format((float) $m['qty'], 0) ?> <?= esc($m['unit']) ?>)
                        <?php if ($m['wo_no']): ?><span class="ml-1.5 font-mono text-blue-600 font-bold">WO: <?= esc($m['wo_no']) ?></span><?php endif; ?>
                    </div>
                    <span class="text-[11px] text-slate-400 font-mono"><?= esc($m['created_at']) ?></span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-sparepart" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-sparepart')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-gears text-blue-600"></i><?= esc(pms_t('Tambah Item Sparepart Baru', 'Add New Sparepart Item')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-sparepart')" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/70 inline-flex items-center justify-center transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('engineering/sparepart-stock/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Nama Sparepart', 'Sparepart Name')) ?> *</label>
                <input type="text" name="name" required placeholder="<?= esc(pms_t('Nama Sparepart (mis. Lampu LED 12W)', 'Sparepart Name (e.g., 12W LED Bulb)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Kategori', 'Category')) ?></label>
                    <input type="text" name="category" placeholder="<?= esc(pms_t('Kategori (Electrical/Plumbing)', 'Category (Electrical/Plumbing)')) ?>" value="Electrical" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Satuan', 'Unit')) ?></label>
                    <input type="text" name="unit" value="pcs" placeholder="<?= esc(pms_t('Satuan', 'Unit')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Stok Awal', 'Initial Stock')) ?></label>
                    <input type="number" step="0.01" name="current_stock" value="10" placeholder="<?= esc(pms_t('Stok Awal', 'Initial Stock')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Min. Stok', 'Min. Stock')) ?></label>
                    <input type="number" step="0.01" name="min_stock" value="5" placeholder="<?= esc(pms_t('Min. Stok', 'Min. Stock')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Harga Satuan (Rp)', 'Unit Cost (Rp)')) ?></label>
                    <input type="number" name="unit_cost" value="0" placeholder="<?= esc(pms_t('Harga Satuan (Rp)', 'Unit Cost (Rp)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-add-sparepart')" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Simpan Sparepart', 'Save Sparepart')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
