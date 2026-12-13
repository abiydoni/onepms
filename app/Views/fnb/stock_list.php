<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-storage mr-2"></i><?= ld('App.fnb_stock_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('fnb/stock-movement') ?>" class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50"><i class="cil-swap-horizontal mr-1"></i><?= ld('App.fnb_movement_title') ?></a>
    <button type="button" onclick="openMoveIngModal(0, 'IN')" class="bg-white border border-slate-200 text-slate-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50"><i class="cil-loop mr-1"></i><?= ld('App.hk_stock_move_btn') ?></button>
    <button type="button" onclick="openCreateIngModal()" class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5"><i class="cil-plus"></i> <?= ld('App.fnb_add_ingredient') ?></button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span></div>
<?php endif; ?>

<div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_inv_total_sku') ?></div>
        <div class="text-2xl font-black text-slate-800 mt-1"><?= (int) ($kpi['sku'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_inv_low_stock') ?></div>
        <div class="text-2xl font-black <?= (int) ($kpi['low_stock'] ?? 0) > 0 ? 'text-rose-600' : 'text-emerald-600' ?> mt-1"><?= (int) ($kpi['low_stock'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_inv_valuation') ?></div>
        <div class="text-2xl font-black text-emerald-700 mt-1">Rp <?= number_format((float) ($kpi['valuation'] ?? 0), 0, ',', '.') ?></div>
    </div>
</div>

<form method="get" action="<?= base_url('fnb/stock-list') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 mb-4 flex flex-wrap items-center gap-2 text-xs">
    <input type="text" name="q" value="<?= esc($search) ?>" placeholder="<?= esc(ld('App.search_placeholder')) ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 w-52">
    <select name="category" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.category') ?></option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= esc($c) ?>" <?= $cat_filter === $c ? 'selected' : '' ?>><?= esc($c) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 cursor-pointer">
        <input type="checkbox" name="low_only" value="1" <?= $low_only ? 'checked' : '' ?> onchange="this.form.submit()">
        <span class="font-bold text-rose-600"><?= ld('App.hk_inv_low_only') ?></span>
    </label>
    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-pms-primary text-white font-bold"><?= ld('App.filter') ?></button>
    <a href="<?= base_url('fnb/stock-list') ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-500 font-semibold"><?= ld('App.reset') ?></a>
</form>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3"><?= ld('App.code') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_ingredient') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.category') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.hk_current_stock') ?></th>
                    <th class="py-2.5 px-3 text-right">Min / Par</th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.hk_unit_cost') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.total') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_storage') ?></th>
                    <th class="py-2.5 px-3 text-right w-40"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($items)): ?>
                    <tr><td colspan="9" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($items as $it): ?>
                    <?php $isLow = (float) $it['current_stock'] <= (float) $it['min_stock']; ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 font-mono font-bold text-slate-700"><?= esc($it['code']) ?></td>
                        <td class="py-2.5 px-3 font-bold text-slate-800"><?= esc($it['name']) ?></td>
                        <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold"><?= esc($it['category']) ?></span></td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full font-black <?= $isLow ? 'bg-rose-100 text-rose-700' : 'bg-emerald-50 text-emerald-700' ?>">
                                <?= number_format((float) $it['current_stock'], 2) ?> <?= esc($it['unit']) ?>
                            </span>
                        </td>
                        <td class="py-2.5 px-3 text-right font-mono text-[11px] text-slate-500"><?= number_format((float) $it['min_stock'], 1) ?> / <?= number_format((float) $it['par_stock'], 1) ?></td>
                        <td class="py-2.5 px-3 text-right font-mono text-slate-600">Rp <?= number_format((float) $it['unit_cost'], 0, ',', '.') ?></td>
                        <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-800">Rp <?= number_format((float) $it['current_stock'] * (float) $it['unit_cost'], 0, ',', '.') ?></td>
                        <td class="py-2.5 px-3 text-[11px] text-slate-500"><?= esc($it['storage_location'] ?: '—') ?></td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <button type="button" onclick="openMoveIngModal(<?= (int) $it['id'] ?>, 'IN')" class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-bold hover:bg-emerald-100">+IN</button>
                            <button type="button" onclick="openMoveIngModal(<?= (int) $it['id'] ?>, 'OUT')" class="px-2 py-1 rounded-lg bg-amber-50 text-amber-700 text-[10px] font-bold hover:bg-amber-100">-OUT</button>
                            <button type="button" onclick='openEditIngModal(<?= json_encode($it, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"><i class="cil-pencil"></i></button>
                            <form method="post" action="<?= base_url('fnb/stock-list/delete/' . (int) $it['id']) ?>" class="inline"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete'), 'js') ?>', icon: 'warning', confirmText: '<?= esc(ld('App.delete'), 'js') ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit" class="p-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50"><i class="cil-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Ingredient Create/Edit Modal -->
<div id="modal-fnb-ing" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="modal-ing-title" class="font-black text-slate-800 text-sm"><?= ld('App.fnb_add_ingredient') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-fnb-ing')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-fnb-ing" method="post" action="<?= base_url('fnb/stock-list/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-3 gap-3">
                <div id="field-ing-code">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> *</label>
                    <input type="text" name="code" id="ing-code" required class="w-full px-3 py-2 border border-slate-200 rounded-xl uppercase font-mono">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_ingredient') ?> *</label>
                    <input type="text" name="name" id="ing-name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.category') ?></label>
                    <input type="text" name="category" id="ing-cat" list="ing-cat-list" value="Dry Goods" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                    <datalist id="ing-cat-list"><?php foreach ($categories as $c): ?><option value="<?= esc($c) ?>"><?php endforeach; ?></datalist>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_unit') ?></label>
                    <input type="text" name="unit" id="ing-unit" value="kg" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_unit_cost') ?> (Rp)</label>
                    <input type="number" name="unit_cost" id="ing-cost" value="0" min="0" step="100" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div id="field-ing-stock">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_opening_stock') ?></label>
                    <input type="number" name="current_stock" id="ing-stock" value="0" min="0" step="0.1" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Min Stock</label>
                    <input type="number" name="min_stock" id="ing-min" value="5" min="0" step="0.1" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Par Stock</label>
                    <input type="number" name="par_stock" id="ing-par" value="20" min="0" step="0.1" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_storage') ?></label>
                <input type="text" name="storage_location" id="ing-loc" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-fnb-ing')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Stock Movement Modal -->
<div id="modal-fnb-move" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.hk_stock_move_btn') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-fnb-move')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('fnb/stock-movement/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_ingredient') ?> *</label>
                <select name="ingredient_id" id="fmv-ing" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="">— <?= ld('App.select') ?> —</option>
                    <?php foreach ($items as $it): ?>
                        <option value="<?= (int) $it['id'] ?>">[<?= esc($it['code']) ?>] <?= esc($it['name']) ?> (<?= number_format((float) $it['current_stock'], 2) ?> <?= esc($it['unit']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.type') ?></label>
                    <select name="movement_type" id="fmv-type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-bold">
                        <option value="IN">IN (Restock)</option>
                        <option value="OUT">OUT (Issue)</option>
                        <option value="ADJUST">ADJUST (Opname)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Qty *</label>
                    <input type="number" name="qty" step="0.01" min="0" value="1" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Ref No.</label>
                <input type="text" name="reference_no" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <input type="text" name="notes" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-fnb-move')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateIngModal() {
    document.getElementById('modal-ing-title').textContent = '<?= esc(ld('App.fnb_add_ingredient'), 'js') ?>';
    document.getElementById('form-fnb-ing').action = '<?= base_url('fnb/stock-list/store') ?>';
    document.getElementById('field-ing-code').classList.remove('hidden');
    document.getElementById('ing-code').required = true;
    document.getElementById('field-ing-stock').classList.remove('hidden');
    document.getElementById('ing-code').value = '';
    document.getElementById('ing-name').value = '';
    document.getElementById('ing-cost').value = 0;
    document.getElementById('ing-stock').value = 0;
    pmsOpenModal('modal-fnb-ing');
}
function openEditIngModal(it) {
    document.getElementById('modal-ing-title').textContent = '<?= esc(ld('App.edit'), 'js') ?> — ' + it.code;
    document.getElementById('form-fnb-ing').action = '<?= base_url('fnb/stock-list/update') ?>/' + it.id;
    document.getElementById('field-ing-code').classList.add('hidden');
    document.getElementById('ing-code').required = false;
    document.getElementById('field-ing-stock').classList.add('hidden');
    document.getElementById('ing-name').value = it.name || '';
    document.getElementById('ing-cat').value = it.category || '';
    document.getElementById('ing-unit').value = it.unit || 'kg';
    document.getElementById('ing-cost').value = it.unit_cost || 0;
    document.getElementById('ing-min').value = it.min_stock || 0;
    document.getElementById('ing-par').value = it.par_stock || 0;
    document.getElementById('ing-loc').value = it.storage_location || '';
    pmsOpenModal('modal-fnb-ing');
}
function openMoveIngModal(id, type) {
    document.getElementById('fmv-ing').value = id || '';
    document.getElementById('fmv-type').value = type || 'IN';
    pmsOpenModal('modal-fnb-move');
}
</script>

<?= $this->endSection() ?>
