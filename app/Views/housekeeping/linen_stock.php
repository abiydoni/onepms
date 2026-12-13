<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-layers mr-2"></i><?= ld('App.hk_linen_stock_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('housekeeping/linen-laundry') ?>"
       class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-loop"></i> <?= ld('App.hk_linen_laundry_title') ?>
    </a>
    <a href="<?= base_url('housekeeping/linen-par-stock') ?>"
       class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-chart"></i> <?= ld('App.hk_par_stock_title') ?>
    </a>
    <button type="button" onclick="openCreateLinenModal()"
            class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
        <i class="cil-plus"></i> <?= ld('App.hk_linen_add_item') ?>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span>
</div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span>
</div>
<?php endif; ?>

<!-- KPI Strip -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_linen_clean') ?></div>
        <div class="text-2xl font-black text-emerald-600 mt-1"><?= number_format((int) ($kpi['clean'] ?? 0)) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_linen_dirty') ?></div>
        <div class="text-2xl font-black text-amber-600 mt-1"><?= number_format((int) ($kpi['dirty'] ?? 0)) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_linen_in_laundry') ?></div>
        <div class="text-2xl font-black text-blue-600 mt-1"><?= number_format((int) ($kpi['in_laundry'] ?? 0)) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_linen_damaged') ?></div>
        <div class="text-2xl font-black text-rose-600 mt-1"><?= number_format((int) ($kpi['damaged'] ?? 0)) ?></div>
    </div>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= base_url('housekeeping/linen-stock') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 mb-4 flex flex-wrap items-center gap-2 text-xs">
    <input type="text" name="q" value="<?= esc($search) ?>" placeholder="<?= esc(ld('App.search_placeholder')) ?>"
           class="px-3 py-1.5 rounded-xl border border-slate-200 w-52">
    <select name="category" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.category') ?></option>
        <?php foreach ($categories as $ck => $cl): ?>
            <option value="<?= esc($ck) ?>" <?= $category === $ck ? 'selected' : '' ?>><?= esc($cl) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-pms-primary text-white font-bold"><?= ld('App.filter') ?></button>
    <a href="<?= base_url('housekeeping/linen-stock') ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-500 font-semibold"><?= ld('App.reset') ?></a>
</form>

<!-- Linen Stock Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3"><?= ld('App.code') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_item_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.category') ?></th>
                    <th class="py-2.5 px-3 text-right text-emerald-700"><?= ld('App.hk_linen_clean') ?></th>
                    <th class="py-2.5 px-3 text-right text-amber-700"><?= ld('App.hk_linen_dirty') ?></th>
                    <th class="py-2.5 px-3 text-right text-blue-700"><?= ld('App.hk_linen_in_laundry') ?></th>
                    <th class="py-2.5 px-3 text-right text-rose-700"><?= ld('App.hk_linen_damaged') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.total') ?></th>
                    <th class="py-2.5 px-3 text-right w-40"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($items)): ?>
                    <tr><td colspan="9" class="text-center py-10 text-slate-400"><?= ld('App.hk_no_linen_items') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($items as $li): ?>
                    <?php $totalActive = (int) $li['qty_clean'] + (int) $li['qty_dirty'] + (int) $li['qty_in_laundry']; ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 font-mono font-bold text-slate-700 whitespace-nowrap"><?= esc($li['code']) ?></td>
                        <td class="py-2.5 px-3">
                            <div class="font-bold text-slate-800"><?= esc($li['name']) ?></div>
                            <div class="text-[10px] text-slate-400"><?= esc($li['par_per_room']) ?>/rm • Target <?= esc($li['target_par_level']) ?> Par • Rp <?= number_format((float) $li['unit_cost'], 0, ',', '.') ?></div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold"><?= esc($categories[$li['category']] ?? $li['category']) ?></span>
                        </td>
                        <td class="py-2.5 px-3 text-right font-black text-emerald-700"><?= number_format((int) $li['qty_clean']) ?></td>
                        <td class="py-2.5 px-3 text-right font-black text-amber-700"><?= number_format((int) $li['qty_dirty']) ?></td>
                        <td class="py-2.5 px-3 text-right font-black text-blue-700"><?= number_format((int) $li['qty_in_laundry']) ?></td>
                        <td class="py-2.5 px-3 text-right font-bold text-rose-600"><?= number_format((int) $li['qty_damaged']) ?></td>
                        <td class="py-2.5 px-3 text-right font-black text-slate-800 whitespace-nowrap"><?= number_format($totalActive) ?> <?= esc($li['unit']) ?></td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button type="button" onclick="openAdjustLinenModal(<?= (int) $li['id'] ?>, '<?= esc($li['name'], 'js') ?>')"
                                        class="px-2 py-1 rounded-lg bg-blue-50 text-blue-700 text-[10px] font-bold hover:bg-blue-100">
                                    <?= ld('App.hk_adjust_btn') ?>
                                </button>
                                <button type="button" onclick='openEditLinenModal(<?= json_encode($li, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"><i class="cil-pencil"></i></button>
                                <form method="post" action="<?= base_url('housekeeping/linen-stock/delete/' . (int) $li['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete'), 'js') ?>', icon: 'warning', confirmText: '<?= esc(ld('App.delete'), 'js') ?>' })">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="p-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50"><i class="cil-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create / Edit Linen Item Modal -->
<div id="modal-linen-item" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="modal-linen-title" class="font-black text-slate-800 text-sm"><?= ld('App.hk_linen_add_item') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-linen-item')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-linen-item" method="post" action="<?= base_url('housekeeping/linen-stock/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-3 gap-3">
                <div id="field-linen-code">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> *</label>
                    <input type="text" name="code" id="lin-code" required class="w-full px-3 py-2 border border-slate-200 rounded-xl uppercase font-mono">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_item_name') ?> *</label>
                    <input type="text" name="name" id="lin-name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.category') ?></label>
                    <select name="category" id="lin-cat" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($categories as $ck => $cl): ?>
                            <option value="<?= esc($ck) ?>"><?= esc($cl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_unit') ?></label>
                    <input type="text" name="unit" id="lin-unit" value="pcs" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_unit_cost') ?> (Rp)</label>
                    <input type="number" name="unit_cost" id="lin-cost" value="0" min="0" step="1000" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Par / Room</label>
                    <input type="number" name="par_per_room" id="lin-ppr" value="1" min="0.1" step="0.5" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Target Par Level (e.g. 3 or 4)</label>
                    <input type="number" name="target_par_level" id="lin-tpl" value="3" min="1" step="0.5" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div id="field-linen-opening" class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_linen_clean') ?></label>
                    <input type="number" name="qty_clean" id="lin-clean" value="0" min="0" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_linen_dirty') ?></label>
                    <input type="number" name="qty_dirty" id="lin-dirty" value="0" min="0" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_linen_damaged') ?></label>
                    <input type="number" name="qty_damaged" id="lin-dmg" value="0" min="0" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <input type="text" name="notes" id="lin-notes" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-linen-item')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Quick Adjust Linen Modal -->
<div id="modal-linen-adjust" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="linen-adj-title" class="font-black text-slate-800 text-sm"><?= ld('App.hk_adjust_btn') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-linen-adjust')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-linen-adjust" method="post" action="" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.action') ?></label>
                <select name="adjust_action" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
                    <option value="collect_dirty">Collect Dirty from Rooms (Clean &rarr; Dirty)</option>
                    <option value="restock_clean">Restock / New Purchase (+Clean)</option>
                    <option value="mark_damaged_clean">Mark Damaged from Clean (Clean &rarr; Damaged)</option>
                    <option value="mark_damaged_dirty">Mark Damaged from Dirty (Dirty &rarr; Damaged)</option>
                    <option value="discard_damaged">Condemn / Write-Off Damaged (-Damaged)</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Qty *</label>
                <input type="number" name="qty" value="1" min="1" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-linen-adjust')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateLinenModal() {
    document.getElementById('modal-linen-title').textContent = '<?= esc(ld('App.hk_linen_add_item'), 'js') ?>';
    document.getElementById('form-linen-item').action = '<?= base_url('housekeeping/linen-stock/store') ?>';
    document.getElementById('field-linen-code').classList.remove('hidden');
    document.getElementById('lin-code').required = true;
    document.getElementById('field-linen-opening').classList.remove('hidden');
    document.getElementById('lin-code').value = '';
    document.getElementById('lin-name').value = '';
    document.getElementById('lin-cat').value = 'bed_linen';
    document.getElementById('lin-unit').value = 'pcs';
    document.getElementById('lin-cost').value = 0;
    document.getElementById('lin-ppr').value = 1;
    document.getElementById('lin-tpl').value = 3;
    document.getElementById('lin-notes').value = '';
    pmsOpenModal('modal-linen-item');
}
function openEditLinenModal(li) {
    document.getElementById('modal-linen-title').textContent = '<?= esc(ld('App.edit'), 'js') ?> — ' + li.code;
    document.getElementById('form-linen-item').action = '<?= base_url('housekeeping/linen-stock/update') ?>/' + li.id;
    document.getElementById('field-linen-code').classList.add('hidden');
    document.getElementById('lin-code').required = false;
    document.getElementById('field-linen-opening').classList.add('hidden');
    document.getElementById('lin-name').value = li.name || '';
    document.getElementById('lin-cat').value = li.category || 'bed_linen';
    document.getElementById('lin-unit').value = li.unit || 'pcs';
    document.getElementById('lin-cost').value = li.unit_cost || 0;
    document.getElementById('lin-ppr').value = li.par_per_room || 1;
    document.getElementById('lin-tpl').value = li.target_par_level || 3;
    document.getElementById('lin-notes').value = li.notes || '';
    pmsOpenModal('modal-linen-item');
}
function openAdjustLinenModal(id, name) {
    document.getElementById('linen-adj-title').textContent = '<?= esc(ld('App.hk_adjust_btn'), 'js') ?> — ' + name;
    document.getElementById('form-linen-adjust').action = '<?= base_url('housekeeping/linen-stock/adjust') ?>/' + id;
    pmsOpenModal('modal-linen-adjust');
}
</script>

<?= $this->endSection() ?>
