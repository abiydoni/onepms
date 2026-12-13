<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-calculator mr-2"></i><?= ld('App.fnb_recipe_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('fnb/menu-list') ?>" class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50"><i class="cil-list mr-1"></i><?= ld('App.fnb_menu_title') ?></a>
    <a href="<?= base_url('fnb/stock-list') ?>" class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50"><i class="cil-storage mr-1"></i><?= ld('App.fnb_stock_title') ?></a>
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

<div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <!-- Left: Menu List with HPP & Margin (4 cols) -->
    <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 font-black text-slate-700 text-xs uppercase tracking-wider">
            <?= ld('App.fnb_select_menu') ?>
        </div>
        <div class="divide-y divide-slate-100 max-h-[560px] overflow-y-auto">
            <?php foreach ($menus as $m): ?>
            <?php
                $mid   = (int) $m['id'];
                $isSel = $mid === (int) $selected_menu_id;
                $hpp   = (float) ($hpp_map[$mid]['recipe_hpp'] ?? $m['cost_price'] ?? 0);
                $sell  = (float) ($m['selling_price'] ?? 0);
                $pct   = $sell > 0 ? round(($hpp / $sell) * 100, 1) : 0;
            ?>
            <a href="<?= base_url('fnb/recipe-costing?menu_id=' . $mid) ?>"
               class="block px-4 py-2.5 text-xs transition-colors <?= $isSel ? 'bg-blue-50/80 border-l-4 border-pms-primary' : 'hover:bg-slate-50' ?>">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-slate-800 truncate"><?= esc($m['name']) ?></span>
                    <span class="px-1.5 py-0.5 rounded text-[10px] font-black <?= $pct > 35 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' ?>"><?= $pct ?>%</span>
                </div>
                <div class="flex items-center justify-between text-[10px] text-slate-400 mt-0.5 font-mono">
                    <span>HPP: Rp <?= number_format($hpp, 0, ',', '.') ?></span>
                    <span>Sell: Rp <?= number_format($sell, 0, ',', '.') ?></span>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Right: Selected Menu Recipe & Costing Breakdown (8 cols) -->
    <div class="lg:col-span-8 space-y-4">
        <?php if (! $selected_menu): ?>
            <div class="bg-white rounded-2xl border border-slate-200/80 p-10 text-center text-xs text-slate-400"><?= ld('App.no_data') ?></div>
        <?php else: ?>
            <?php
                $sellPrice  = (float) $selected_menu['selling_price'];
                $margin     = $sellPrice - $calc_cost;
                $foodCostPc = $sellPrice > 0 ? round(($calc_cost / $sellPrice) * 100, 1) : 0;
            ?>
            <!-- Costing KPI Cards -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
                    <div class="text-[10px] font-bold text-slate-400 uppercase"><?= ld('App.hk_selling_price') ?></div>
                    <div class="text-lg font-black text-slate-800 mt-1">Rp <?= number_format($sellPrice, 0, ',', '.') ?></div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Recipe HPP</div>
                    <div class="text-lg font-black text-amber-600 mt-1">Rp <?= number_format($calc_cost, 0, ',', '.') ?></div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Gross Margin</div>
                    <div class="text-lg font-black text-emerald-600 mt-1">Rp <?= number_format($margin, 0, ',', '.') ?></div>
                </div>
                <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
                    <div class="text-[10px] font-bold text-slate-400 uppercase">Food Cost %</div>
                    <div class="text-lg font-black <?= $foodCostPc > 35 ? 'text-rose-600' : 'text-emerald-600' ?> mt-1"><?= $foodCostPc ?>%</div>
                </div>
            </div>

            <!-- Add Ingredient Form -->
            <form method="post" action="<?= base_url('fnb/recipe-costing/store') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
                <?= csrf_field() ?>
                <input type="hidden" name="menu_id" value="<?= (int) $selected_menu['id'] ?>">
                <div class="font-black text-slate-700 text-xs uppercase mb-2.5">
                    <?= ld('App.fnb_add_recipe_ing') ?> — <span class="text-pms-primary"><?= esc($selected_menu['name']) ?></span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-12 gap-2 text-xs">
                    <select name="ingredient_id" required class="md:col-span-5 px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— <?= ld('App.fnb_select_ingredient') ?> —</option>
                        <?php foreach ($ingredients as $ig): ?>
                            <option value="<?= (int) $ig['id'] ?>">[<?= esc($ig['code']) ?>] <?= esc($ig['name']) ?> (Rp <?= number_format((float) $ig['unit_cost'], 0, ',', '.') ?>/<?= esc($ig['unit']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="qty" step="0.001" min="0.001" placeholder="Qty (e.g. 0.200)" required class="md:col-span-2 px-3 py-2 border border-slate-200 rounded-xl">
                    <input type="text" name="notes" placeholder="<?= esc(ld('App.notes')) ?>" class="md:col-span-3 px-3 py-2 border border-slate-200 rounded-xl">
                    <button type="submit" class="md:col-span-2 pms-gradient px-4 py-2 rounded-xl font-bold">+ <?= ld('App.add') ?></button>
                </div>
            </form>

            <!-- Recipe Ingredients Table -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                                <th class="py-2.5 px-3"><?= ld('App.fnb_ingredient') ?></th>
                                <th class="py-2.5 px-3 text-right">Qty / Portion</th>
                                <th class="py-2.5 px-3 text-right"><?= ld('App.hk_unit_cost') ?></th>
                                <th class="py-2.5 px-3 text-right">Line HPP</th>
                                <th class="py-2.5 px-3 text-right">Stock On Hand</th>
                                <th class="py-2.5 px-3 text-right w-16"><?= ld('App.action') ?></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            <?php if (empty($recipe_lines)): ?>
                                <tr><td colspan="6" class="text-center py-8 text-slate-400"><?= ld('App.fnb_no_recipe_lines') ?></td></tr>
                            <?php else: ?>
                                <?php foreach ($recipe_lines as $rl): ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-2.5 px-3">
                                        <div class="font-bold text-slate-800"><?= esc($rl['ing_name']) ?></div>
                                        <div class="text-[10px] font-mono text-slate-400"><?= esc($rl['ing_code']) ?><?= ! empty($rl['notes']) ? ' • ' . esc($rl['notes']) : '' ?></div>
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-mono font-bold"><?= number_format((float) $rl['qty'], 3) ?> <?= esc($rl['ing_unit']) ?></td>
                                    <td class="py-2.5 px-3 text-right font-mono text-slate-600">Rp <?= number_format((float) $rl['unit_cost'], 0, ',', '.') ?></td>
                                    <td class="py-2.5 px-3 text-right font-mono font-black text-amber-700">Rp <?= number_format((float) $rl['line_cost'], 0, ',', '.') ?></td>
                                    <td class="py-2.5 px-3 text-right font-mono text-slate-500"><?= number_format((float) $rl['current_stock'], 2) ?> <?= esc($rl['ing_unit']) ?></td>
                                    <td class="py-2.5 px-3 text-right">
                                        <form method="post" action="<?= base_url('fnb/recipe-costing/delete/' . (int) $rl['id']) ?>"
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
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>
