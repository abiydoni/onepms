<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="<?= esc($icon) ?> mr-2"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <?php if ($category === 'minibar'): ?>
        <button type="button" onclick="pmsOpenModal('modal-minibar-consume')"
                class="bg-amber-600 hover:bg-amber-700 text-white px-3.5 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
            <i class="cil-money"></i> <?= ld('App.hk_post_minibar_btn') ?>
        </button>
    <?php endif; ?>
    <button type="button" onclick="openMoveModal(0, '', 0, 'OUT')"
            class="bg-white border border-slate-200 text-slate-700 px-3.5 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-swap-horizontal"></i> <?= ld('App.hk_stock_move_btn') ?>
    </button>
    <button type="button" onclick="openCreateInvModal()"
            class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
        <i class="cil-plus"></i> <?= ld('App.hk_inv_add_item') ?>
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
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_inv_total_sku') ?></div>
        <div class="text-2xl font-black text-slate-800 mt-1"><?= (int) ($kpi['sku'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_inv_total_qty') ?></div>
        <div class="text-2xl font-black text-pms-primary mt-1"><?= number_format((int) ($kpi['total_qty'] ?? 0)) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_inv_low_stock') ?></div>
        <div class="text-2xl font-black <?= (int) ($kpi['low_stock'] ?? 0) > 0 ? 'text-rose-600' : 'text-emerald-600' ?> mt-1"><?= (int) ($kpi['low_stock'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_inv_valuation') ?></div>
        <div class="text-xl font-black text-emerald-700 mt-1">Rp <?= number_format((float) ($kpi['valuation'] ?? 0), 0, ',', '.') ?></div>
    </div>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= base_url($current_route) ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 mb-4 flex flex-wrap items-center gap-2 text-xs">
    <input type="text" name="q" value="<?= esc($search) ?>" placeholder="<?= esc(ld('App.search_placeholder')) ?>"
           class="px-3 py-1.5 rounded-xl border border-slate-200 w-56">
    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 cursor-pointer">
        <input type="checkbox" name="low_only" value="1" <?= $low_only ? 'checked' : '' ?> onchange="this.form.submit()">
        <span class="font-bold text-rose-600"><?= ld('App.hk_inv_low_only') ?></span>
    </label>
    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-pms-primary text-white font-bold"><?= ld('App.filter') ?></button>
    <a href="<?= base_url($current_route) ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-500 font-semibold"><?= ld('App.reset') ?></a>
</form>

<!-- Stock Items Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden mb-5">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3"><?= ld('App.code') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_item_name') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.hk_current_stock') ?></th>
                    <th class="py-2.5 px-3 text-right">Min / Par</th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.hk_unit_cost') ?></th>
                    <?php if ($category === 'minibar'): ?>
                        <th class="py-2.5 px-3 text-right"><?= ld('App.hk_selling_price') ?></th>
                        <th class="py-2.5 px-3">COA</th>
                    <?php endif; ?>
                    <th class="py-2.5 px-3"><?= ld('App.hk_storage') ?></th>
                    <th class="py-2.5 px-3 text-right w-44"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($items)): ?>
                    <tr><td colspan="<?= $category === 'minibar' ? 9 : 7 ?>" class="text-center py-10 text-slate-400"><?= ld('App.hk_no_inv_items') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($items as $it): ?>
                    <?php $isLow = (int) $it['current_stock'] <= (int) $it['min_stock']; ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 font-mono font-bold text-slate-700 whitespace-nowrap"><?= esc($it['code']) ?></td>
                        <td class="py-2.5 px-3">
                            <div class="font-bold text-slate-800"><?= esc($it['name']) ?></div>
                            <?php if (! empty($it['notes'])): ?>
                                <div class="text-[10px] text-slate-400"><?= esc($it['notes']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full font-black <?= $isLow ? 'bg-rose-100 text-rose-700' : 'bg-emerald-50 text-emerald-700' ?>">
                                <?= number_format((int) $it['current_stock']) ?> <?= esc($it['unit']) ?>
                            </span>
                            <?php if ($isLow): ?>
                                <div class="text-[9px] font-bold text-rose-500 mt-0.5">LOW STOCK</div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 text-right font-mono text-[11px] text-slate-500 whitespace-nowrap">
                            <?= (int) $it['min_stock'] ?> / <?= (int) $it['par_stock'] ?>
                        </td>
                        <td class="py-2.5 px-3 text-right font-mono text-slate-700 whitespace-nowrap">
                            Rp <?= number_format((float) $it['unit_cost'], 0, ',', '.') ?>
                        </td>
                        <?php if ($category === 'minibar'): ?>
                            <td class="py-2.5 px-3 text-right font-mono font-bold text-emerald-700 whitespace-nowrap">
                                Rp <?= number_format((float) $it['selling_price'], 0, ',', '.') ?>
                            </td>
                            <td class="py-2.5 px-3 text-[11px] font-mono text-slate-500 whitespace-nowrap">
                                <?php if (! empty($it['coa_code'])): ?>
                                    <a href="<?= base_url('accounting/coa-list?q=' . urlencode((string) $it['coa_code'])) ?>" class="text-pms-primary hover:underline font-bold" title="<?= esc($it['coa_name'] ?? '') ?>">
                                        <?= esc($it['coa_code']) ?>
                                    </a>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                        <td class="py-2.5 px-3 text-[11px] text-slate-500"><?= esc($it['location'] ?: '—') ?></td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button type="button" onclick="openMoveModal(<?= (int) $it['id'] ?>, '<?= esc($it['name'], 'js') ?>', <?= (int) $it['current_stock'] ?>, 'IN')"
                                        class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-bold hover:bg-emerald-100" title="Stock In">+IN</button>
                                <button type="button" onclick="openMoveModal(<?= (int) $it['id'] ?>, '<?= esc($it['name'], 'js') ?>', <?= (int) $it['current_stock'] ?>, 'OUT')"
                                        class="px-2 py-1 rounded-lg bg-amber-50 text-amber-700 text-[10px] font-bold hover:bg-amber-100" title="Stock Out">-OUT</button>
                                <button type="button" onclick='openEditInvModal(<?= json_encode($it, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"><i class="cil-pencil"></i></button>
                                <form method="post" action="<?= base_url('housekeeping/inventory/delete/' . (int) $it['id']) ?>" class="inline"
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

<!-- Recent Stock Movements -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200">
        <h3 class="font-black text-slate-700 text-xs uppercase tracking-wider"><i class="cil-history mr-1.5"></i><?= ld('App.hk_inv_movements_title') ?></h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50/60 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2 px-3"><?= ld('App.date') ?></th>
                    <th class="py-2 px-3"><?= ld('App.hk_item_name') ?></th>
                    <th class="py-2 px-3 w-28"><?= ld('App.type') ?></th>
                    <th class="py-2 px-3 text-right">Qty</th>
                    <th class="py-2 px-3 text-right">Before &rarr; After</th>
                    <th class="py-2 px-3"><?= ld('App.room_short') ?> / Ref</th>
                    <th class="py-2 px-3"><?= ld('App.notes') ?></th>
                    <th class="py-2 px-3"><?= ld('App.user_actor') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($movements)): ?>
                    <tr><td colspan="8" class="text-center py-6 text-slate-400"><?= ld('App.hk_no_movements') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($movements as $mv): ?>
                    <?php
                        $mvCls = match ($mv['movement_type']) {
                            'IN'          => 'bg-emerald-100 text-emerald-700',
                            'CONSUMPTION' => 'bg-purple-100 text-purple-700',
                            'ADJUST'      => 'bg-blue-100 text-blue-700',
                            default       => 'bg-amber-100 text-amber-700',
                        };
                    ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2 px-3 font-mono text-[11px] whitespace-nowrap"><?= ! empty($mv['moved_at']) ? date('d/m H:i', strtotime($mv['moved_at'])) : '—' ?></td>
                        <td class="py-2 px-3 font-bold text-slate-700"><?= esc($mv['item_name']) ?> <span class="font-mono text-[10px] text-slate-400">(<?= esc($mv['item_code']) ?>)</span></td>
                        <td class="py-2 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $mvCls ?>"><?= esc($mv['movement_type']) ?></span></td>
                        <td class="py-2 px-3 text-right font-black"><?= (int) $mv['qty'] ?> <?= esc($mv['unit']) ?></td>
                        <td class="py-2 px-3 text-right font-mono text-[11px] text-slate-500"><?= (int) $mv['stock_before'] ?> &rarr; <b><?= (int) $mv['stock_after'] ?></b></td>
                        <td class="py-2 px-3 text-[11px]">
                            <?php if (! empty($mv['room_number'])): ?>
                                <a href="<?= base_url('housekeeping/status?tab=map&q=' . urlencode((string) $mv['room_number'])) ?>" class="font-bold text-slate-800 hover:text-pms-primary hover:underline">#<?= esc($mv['room_number']) ?></a>
                            <?php endif; ?>
                            <?php if (! empty($mv['folio_id']) && ! empty($mv['reservation_id'])): ?>
                                <a href="<?= base_url('front-office/folio/' . (int) $mv['reservation_id']) ?>" class="ml-1 px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono font-bold hover:underline">
                                    <?= esc($mv['reference_no'] ?: ('FOLIO-' . $mv['folio_id'])) ?>
                                </a>
                            <?php else: ?>
                                <span class="font-mono text-slate-500"><?= esc($mv['reference_no'] ?: '') ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="py-2 px-3 text-[11px] text-slate-600"><?= esc($mv['notes'] ?: '—') ?></td>
                        <td class="py-2 px-3 text-[11px] text-slate-500"><?= esc($mv['moved_by_name'] ?: 'System') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add / Edit Item Modal -->
<div id="modal-inv-item" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="modal-inv-title" class="font-black text-slate-800 text-sm"><?= ld('App.hk_inv_add_item') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-inv-item')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-inv-item" method="post" action="<?= base_url('housekeeping/inventory/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="category" value="<?= esc($category) ?>">
            <div class="grid grid-cols-3 gap-3">
                <div id="field-inv-code">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> *</label>
                    <input type="text" name="code" id="inv-code" required class="w-full px-3 py-2 border border-slate-200 rounded-xl uppercase font-mono">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_item_name') ?> *</label>
                    <input type="text" name="name" id="inv-name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_unit') ?></label>
                    <input type="text" name="unit" id="inv-unit" value="pcs" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div id="field-inv-stock">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_opening_stock') ?></label>
                    <input type="number" name="current_stock" id="inv-stock" value="0" min="0" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Min Stock</label>
                    <input type="number" name="min_stock" id="inv-min" value="10" min="0" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Par Stock</label>
                    <input type="number" name="par_stock" id="inv-par" value="50" min="0" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_unit_cost') ?> (Rp)</label>
                    <input type="number" name="unit_cost" id="inv-cost" value="0" min="0" step="100" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_storage') ?></label>
                    <input type="text" name="location" id="inv-loc" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <?php if ($category === 'minibar'): ?>
            <div class="pt-1 border-t border-slate-100">
                <label class="block font-bold text-slate-600 mb-1">
                    <?= ld('App.hk_link_extra_charge') ?>
                    <a href="<?= base_url('setup/extra-charge') ?>" class="text-[10px] text-pms-primary hover:underline ml-1">(Setup &rarr;)</a>
                </label>
                <select name="extra_charge_id" id="inv-ec" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="">— <?= ld('App.hk_optional_master_charge') ?> —</option>
                    <?php foreach ($extra_charges ?? [] as $ec): ?>
                        <option value="<?= (int) $ec['id'] ?>">[<?= esc($ec['code']) ?>] <?= esc($ec['name']) ?> — Rp <?= number_format((float) $ec['price'], 0, ',', '.') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_selling_price') ?> (Rp)</label>
                    <input type="number" name="selling_price" id="inv-sell" value="0" min="0" step="500" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Revenue COA (USALI)</label>
                    <select name="coa_id" id="inv-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— Auto (42014 / 42024) —</option>
                        <?php foreach ($revenue_coas as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= esc($c['code']) ?> — <?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-4">
                <label class="inline-flex items-center gap-1.5 font-semibold text-slate-600">
                    <input type="checkbox" name="is_taxable" id="inv-tax" value="1" checked> Tax (PB1)
                </label>
                <label class="inline-flex items-center gap-1.5 font-semibold text-slate-600">
                    <input type="checkbox" name="is_serviceable" id="inv-svc" value="1" checked> Service Charge
                </label>
                <label class="inline-flex items-center gap-1.5 font-semibold text-slate-600">
                    <input type="checkbox" name="is_tax_inclusive" id="inv-inc" value="1" <?= ! empty($global_tax_inclusive) ? 'checked' : '' ?>> Nett (Inclusive)
                </label>
                <?php if (! empty($global_tax_inclusive)): ?>
                    <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Global Nett ON</span>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <input type="text" name="notes" id="inv-notes" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-inv-item')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Stock Movement Modal -->
<div id="modal-inv-move" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.hk_stock_move_btn') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-inv-move')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('housekeeping/inventory/move') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_item_name') ?> *</label>
                <select name="item_id" id="mv-item-id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="">— <?= ld('App.select') ?> —</option>
                    <?php foreach ($items as $it): ?>
                        <option value="<?= (int) $it['id'] ?>"><?= esc($it['code']) ?> — <?= esc($it['name']) ?> (Stok: <?= (int) $it['current_stock'] ?> <?= esc($it['unit']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.type') ?></label>
                    <select name="movement_type" id="mv-type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-bold">
                        <option value="IN">IN (Restock / Masuk)</option>
                        <option value="OUT">OUT (Issue / Keluar)</option>
                        <option value="ADJUST">ADJUST (Set Stok Opname)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Qty *</label>
                    <input type="number" name="qty" id="mv-qty" value="1" min="0" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_short') ?> (Opsional)</label>
                    <select name="room_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— General / Store —</option>
                        <?php foreach ($rooms as $r): ?>
                            <option value="<?= (int) $r['id'] ?>">#<?= esc($r['room_number']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Ref No.</label>
                    <input type="text" name="reference_no" placeholder="PO / SR / Opname" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <input type="text" name="notes" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-inv-move')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<?php if ($category === 'minibar'): ?>
<!-- Minibar Consumption -> Guest Folio Modal -->
<div id="modal-minibar-consume" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><i class="cil-drink mr-1.5 text-amber-600"></i><?= ld('App.hk_post_minibar_btn') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-minibar-consume')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('housekeeping/minibar-stock/consume') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_inhouse_room') ?> *</label>
                <select name="in_house_room" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="">— <?= ld('App.select') ?> —</option>
                    <?php foreach ($in_house_rooms as $ih): ?>
                        <?php $gName = trim((string) ($ih['guest_names'] ?: ($ih['first_name'] . ' ' . $ih['last_name']))); ?>
                        <option value="<?= (int) $ih['reservation_id'] ?>:<?= (int) $ih['room_id'] ?>">
                            #<?= esc($ih['room_number']) ?> — <?= esc($gName) ?> (<?= esc($ih['booking_code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_item_name') ?> *</label>
                    <select name="item_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— <?= ld('App.select') ?> —</option>
                        <?php foreach ($items as $it): ?>
                            <option value="<?= (int) $it['id'] ?>"><?= esc($it['name']) ?> — Rp <?= number_format((float) $it['selling_price'], 0, ',', '.') ?> (Stok: <?= (int) $it['current_stock'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Qty *</label>
                    <input type="number" name="qty" value="1" min="1" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <label class="flex items-center gap-2 bg-amber-50 border border-amber-200 rounded-xl p-2.5 cursor-pointer">
                <input type="checkbox" name="charge_to_folio" value="1" checked>
                <span class="font-bold text-amber-800"><?= ld('App.hk_auto_post_folio_journal') ?></span>
            </label>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <input type="text" name="notes" placeholder="Room check / Guest request" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-minibar-consume')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-amber-600 text-white font-bold hover:bg-amber-700"><?= ld('App.hk_post_charge_btn') ?></button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openCreateInvModal() {
    document.getElementById('modal-inv-title').textContent = '<?= esc(ld('App.hk_inv_add_item'), 'js') ?>';
    document.getElementById('form-inv-item').action = '<?= base_url('housekeeping/inventory/store') ?>';
    document.getElementById('field-inv-code').classList.remove('hidden');
    document.getElementById('inv-code').required = true;
    document.getElementById('field-inv-stock').classList.remove('hidden');
    document.getElementById('inv-code').value = '';
    document.getElementById('inv-name').value = '';
    document.getElementById('inv-unit').value = 'pcs';
    document.getElementById('inv-stock').value = 0;
    document.getElementById('inv-min').value = 10;
    document.getElementById('inv-par').value = 50;
    document.getElementById('inv-cost').value = 0;
    document.getElementById('inv-loc').value = '';
    document.getElementById('inv-notes').value = '';
    if (document.getElementById('inv-sell')) {
        document.getElementById('inv-sell').value = 0;
        document.getElementById('inv-coa').value = '';
        if (document.getElementById('inv-ec')) document.getElementById('inv-ec').value = '';
        document.getElementById('inv-tax').checked = true;
        document.getElementById('inv-svc').checked = true;
        document.getElementById('inv-inc').checked = <?= ! empty($global_tax_inclusive) ? 'true' : 'false' ?>;
    }
    pmsOpenModal('modal-inv-item');
}
function openEditInvModal(it) {
    document.getElementById('modal-inv-title').textContent = '<?= esc(ld('App.edit'), 'js') ?> — ' + it.code;
    document.getElementById('form-inv-item').action = '<?= base_url('housekeeping/inventory/update') ?>/' + it.id;
    document.getElementById('field-inv-code').classList.add('hidden');
    document.getElementById('inv-code').required = false;
    document.getElementById('field-inv-stock').classList.add('hidden');
    document.getElementById('inv-name').value = it.name || '';
    document.getElementById('inv-unit').value = it.unit || 'pcs';
    document.getElementById('inv-min').value = it.min_stock || 0;
    document.getElementById('inv-par').value = it.par_stock || 0;
    document.getElementById('inv-cost').value = it.unit_cost || 0;
    document.getElementById('inv-loc').value = it.location || '';
    document.getElementById('inv-notes').value = it.notes || '';
    if (document.getElementById('inv-sell')) {
        document.getElementById('inv-sell').value = it.selling_price || 0;
        document.getElementById('inv-coa').value = it.coa_id || '';
        if (document.getElementById('inv-ec')) document.getElementById('inv-ec').value = it.extra_charge_id || '';
        document.getElementById('inv-tax').checked = parseInt(it.is_taxable || 0, 10) === 1;
        document.getElementById('inv-svc').checked = parseInt(it.is_serviceable || 0, 10) === 1;
        document.getElementById('inv-inc').checked = parseInt(it.is_tax_inclusive || 0, 10) === 1;
    }
    pmsOpenModal('modal-inv-item');
}
function openMoveModal(itemId, name, curStock, type) {
    document.getElementById('mv-item-id').value = itemId || '';
    document.getElementById('mv-type').value = type || 'OUT';
    document.getElementById('mv-qty').value = 1;
    pmsOpenModal('modal-inv-move');
}
</script>

<?= $this->endSection() ?>
