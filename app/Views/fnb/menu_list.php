<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-list mr-2"></i><?= ld('App.fnb_menu_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('fnb/recipe-costing') ?>" class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-calculator"></i> <?= ld('App.fnb_recipe_title') ?>
    </a>
    <button type="button" onclick="openCreateMenuModal()" class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
        <i class="cil-plus"></i> <?= ld('App.fnb_add_menu') ?>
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
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.fnb_total_menus') ?></div>
        <div class="text-2xl font-black text-slate-800 mt-1"><?= (int) ($kpi['total'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase">Food Items</div>
        <div class="text-2xl font-black text-orange-600 mt-1"><?= (int) ($kpi['food'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase">Beverage Items</div>
        <div class="text-2xl font-black text-sky-600 mt-1"><?= (int) ($kpi['beverage'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.fnb_sold_out') ?></div>
        <div class="text-2xl font-black text-rose-600 mt-1"><?= (int) ($kpi['unavailable'] ?? 0) ?></div>
    </div>
</div>

<!-- Filters -->
<form method="get" action="<?= base_url('fnb/menu-list') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 mb-4 flex flex-wrap items-center gap-2 text-xs">
    <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="<?= esc(ld('App.search_placeholder')) ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 w-44">
    <select name="outlet_id" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> Outlet</option>
        <?php foreach ($outlets as $o): ?>
            <option value="<?= (int) $o['id'] ?>" <?= (string) ($filters['outlet_id'] ?? '') === (string) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="category_id" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.category') ?></option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (string) ($filters['category_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="item_type" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.type') ?></option>
        <option value="food" <?= ($filters['item_type'] ?? '') === 'food' ? 'selected' : '' ?>>Food</option>
        <option value="beverage" <?= ($filters['item_type'] ?? '') === 'beverage' ? 'selected' : '' ?>>Beverage</option>
        <option value="other" <?= ($filters['item_type'] ?? '') === 'other' ? 'selected' : '' ?>>Other</option>
    </select>
    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-pms-primary text-white font-bold"><?= ld('App.filter') ?></button>
    <a href="<?= base_url('fnb/menu-list') ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-500 font-semibold"><?= ld('App.reset') ?></a>
</form>

<!-- Menu Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3"><?= ld('App.code') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_menu_name') ?></th>
                    <th class="py-2.5 px-3">Outlet / Station</th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.hk_selling_price') ?></th>
                    <th class="py-2.5 px-3 text-right">HPP / Cost %</th>
                    <th class="py-2.5 px-3">COA / Tax</th>
                    <th class="py-2.5 px-3 w-28"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-36"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($menus)): ?>
                    <tr><td colspan="8" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($menus as $m): ?>
                    <?php
                        $price = (float) $m['selling_price'];
                        $cost  = (float) $m['cost_price'];
                        $costPct = $price > 0 ? round(($cost / $price) * 100, 1) : 0;
                    ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 font-mono font-bold text-slate-700 whitespace-nowrap"><?= esc($m['code']) ?></td>
                        <td class="py-2.5 px-3">
                            <div class="font-bold text-slate-800"><?= esc($m['name']) ?></div>
                            <div class="text-[10px] text-slate-400"><?= esc($m['category_name'] ?: '—') ?> • <span class="uppercase font-semibold"><?= esc($m['item_type']) ?></span></div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <div class="text-slate-700 font-semibold"><?= esc($m['outlet_name'] ?: 'All Outlets') ?></div>
                            <div class="text-[10px] text-slate-400"><?= esc($m['kitchen_station']) ?></div>
                        </td>
                        <td class="py-2.5 px-3 text-right font-mono font-black text-slate-800 whitespace-nowrap">
                            Rp <?= number_format($price, 0, ',', '.') ?>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <div class="font-mono text-slate-600">Rp <?= number_format($cost, 0, ',', '.') ?></div>
                            <a href="<?= base_url('fnb/recipe-costing?menu_id=' . (int) $m['id']) ?>" class="text-[10px] font-bold <?= $costPct > 35 ? 'text-rose-600' : 'text-emerald-600' ?> hover:underline">
                                <?= $costPct ?>% (<?= (int) $m['recipe_count'] ?> ing)
                            </a>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap text-[10.5px]">
                            <?php if (! empty($m['coa_code'])): ?>
                                <a href="<?= base_url('accounting/coa-list?q=' . urlencode((string) $m['coa_code'])) ?>" class="font-mono font-bold text-pms-primary hover:underline"><?= esc($m['coa_code']) ?></a>
                            <?php else: ?>
                                <span class="text-slate-400">Auto</span>
                            <?php endif; ?>
                            <div class="text-[9.5px] text-slate-400">
                                <?= (int) $m['is_taxable'] ? 'Tax' : 'NoTax' ?> / <?= (int) $m['is_serviceable'] ? 'Svc' : 'NoSvc' ?><?= ((int) $m['is_tax_inclusive'] || ! empty($global_tax_inclusive)) ? ' • Nett' : '' ?>
                            </div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <form method="post" action="<?= base_url('fnb/menu-list/toggle/' . (int) $m['id']) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= (int) $m['is_available'] === 1 ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-rose-100 text-rose-700 hover:bg-rose-200' ?>">
                                    <?= (int) $m['is_available'] === 1 ? ld('App.fnb_available') : ld('App.fnb_sold_out') ?>
                                </button>
                            </form>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <a href="<?= base_url('fnb/recipe-costing?menu_id=' . (int) $m['id']) ?>" class="p-1.5 rounded-lg border border-indigo-200 text-indigo-600 hover:bg-indigo-50 inline-block" title="<?= esc(ld('App.fnb_recipe_title')) ?>"><i class="cil-calculator"></i></a>
                            <button type="button" onclick='openEditMenuModal(<?= json_encode($m, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"><i class="cil-pencil"></i></button>
                            <form method="post" action="<?= base_url('fnb/menu-list/delete/' . (int) $m['id']) ?>" class="inline"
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

<!-- Menu Create/Edit Modal -->
<div id="modal-fnb-menu" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="modal-menu-title" class="font-black text-slate-800 text-sm"><?= ld('App.fnb_add_menu') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-fnb-menu')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-fnb-menu" method="post" action="<?= base_url('fnb/menu-list/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-3 gap-3">
                <div id="field-mnu-code">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> *</label>
                    <input type="text" name="code" id="mnu-code" required class="w-full px-3 py-2 border border-slate-200 rounded-xl uppercase font-mono">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_menu_name') ?> *</label>
                    <input type="text" name="name" id="mnu-name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_outlet') ?> *</label>
                    <select name="outlet_id" id="mnu-outlet" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— <?= ld('App.select') ?> —</option>
                        <?php foreach ($outlets as $o): ?>
                            <option value="<?= (int) $o['id'] ?>"><?= esc($o['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.category') ?></label>
                    <select name="category_id" id="mnu-cat" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— <?= ld('App.select') ?> —</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.type') ?></label>
                    <select name="item_type" id="mnu-type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="food">Food</option>
                        <option value="beverage">Beverage</option>
                        <option value="other">Other</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_selling_price') ?> (Rp) *</label>
                    <input type="number" name="selling_price" id="mnu-price" value="0" min="0" step="500" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">HPP / Cost (Rp)</label>
                    <input type="number" name="cost_price" id="mnu-cost" value="0" min="0" step="500" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Kitchen Station</label>
                    <input type="text" name="kitchen_station" id="mnu-station" list="fnb-station-list" value="Hot Kitchen" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                    <datalist id="fnb-station-list">
                        <?php foreach ($stations as $st): ?><option value="<?= esc($st) ?>"><?php endforeach; ?>
                    </datalist>
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">USALI Revenue COA</label>
                <select name="coa_id" id="mnu-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="">— Auto from Category / Outlet —</option>
                    <?php foreach ($revenue_coas as $coa): ?>
                        <option value="<?= (int) $coa['id'] ?>"><?= esc($coa['code']) ?> — <?= esc($coa['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <label class="inline-flex items-center gap-1.5 font-semibold text-slate-600"><input type="checkbox" name="is_taxable" id="mnu-tax" value="1" checked> Tax (PB1)</label>
                <label class="inline-flex items-center gap-1.5 font-semibold text-slate-600"><input type="checkbox" name="is_serviceable" id="mnu-svc" value="1" checked> Service Charge</label>
                <label class="inline-flex items-center gap-1.5 font-semibold text-slate-600"><input type="checkbox" name="is_tax_inclusive" id="mnu-inc" value="1" <?= ! empty($global_tax_inclusive) ? 'checked' : '' ?>> Nett (Inclusive)</label>
                <label class="inline-flex items-center gap-1.5 font-semibold text-emerald-700"><input type="checkbox" name="is_available" id="mnu-avail" value="1" checked> <?= ld('App.fnb_available') ?></label>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <input type="text" name="description" id="mnu-desc" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-fnb-menu')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateMenuModal() {
    document.getElementById('modal-menu-title').textContent = '<?= esc(ld('App.fnb_add_menu'), 'js') ?>';
    document.getElementById('form-fnb-menu').action = '<?= base_url('fnb/menu-list/store') ?>';
    document.getElementById('field-mnu-code').classList.remove('hidden');
    document.getElementById('mnu-code').required = true;
    document.getElementById('mnu-code').value = '';
    document.getElementById('mnu-name').value = '';
    document.getElementById('mnu-price').value = 0;
    document.getElementById('mnu-cost').value = 0;
    document.getElementById('mnu-coa').value = '';
    document.getElementById('mnu-tax').checked = true;
    document.getElementById('mnu-svc').checked = true;
    document.getElementById('mnu-inc').checked = <?= ! empty($global_tax_inclusive) ? 'true' : 'false' ?>;
    document.getElementById('mnu-avail').checked = true;
    document.getElementById('mnu-desc').value = '';
    pmsOpenModal('modal-fnb-menu');
}
function openEditMenuModal(m) {
    document.getElementById('modal-menu-title').textContent = '<?= esc(ld('App.edit'), 'js') ?> — ' + m.code;
    document.getElementById('form-fnb-menu').action = '<?= base_url('fnb/menu-list/update') ?>/' + m.id;
    document.getElementById('field-mnu-code').classList.add('hidden');
    document.getElementById('mnu-code').required = false;
    document.getElementById('mnu-name').value = m.name || '';
    document.getElementById('mnu-outlet').value = m.outlet_id || '';
    document.getElementById('mnu-cat').value = m.category_id || '';
    document.getElementById('mnu-type').value = m.item_type || 'food';
    document.getElementById('mnu-price').value = m.selling_price || 0;
    document.getElementById('mnu-cost').value = m.cost_price || 0;
    document.getElementById('mnu-station').value = m.kitchen_station || 'Hot Kitchen';
    document.getElementById('mnu-coa').value = m.coa_id || '';
    document.getElementById('mnu-tax').checked = parseInt(m.is_taxable || 0, 10) === 1;
    document.getElementById('mnu-svc').checked = parseInt(m.is_serviceable || 0, 10) === 1;
    document.getElementById('mnu-inc').checked = parseInt(m.is_tax_inclusive || 0, 10) === 1;
    document.getElementById('mnu-avail').checked = parseInt(m.is_available || 0, 10) === 1;
    document.getElementById('mnu-desc').value = m.description || '';
    pmsOpenModal('modal-fnb-menu');
}
</script>

<?= $this->endSection() ?>
