<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-swap-horizontal mr-2"></i><?= ld('App.fnb_movement_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('fnb/stock-list') ?>" class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50"><i class="cil-storage mr-1"></i><?= ld('App.fnb_stock_title') ?></a>
    <button type="button" onclick="pmsOpenModal('modal-fnb-mv-page')" class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5"><i class="cil-plus"></i> <?= ld('App.hk_stock_move_btn') ?></button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span></div>
<?php endif; ?>

<form method="get" action="<?= base_url('fnb/stock-movement') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 mb-4 flex flex-wrap items-center gap-2 text-xs">
    <select name="ingredient_id" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.fnb_ingredient') ?></option>
        <?php foreach ($ingredients as $ig): ?>
            <option value="<?= (int) $ig['id'] ?>" <?= (string) $ing_filter === (string) $ig['id'] ? 'selected' : '' ?>><?= esc($ig['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="type" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.type') ?></option>
        <?php foreach (['IN', 'OUT', 'ADJUST', 'RECIPE_SALE', 'REQUISITION', 'WASTE'] as $mt): ?>
            <option value="<?= $mt ?>" <?= $type_filter === $mt ? 'selected' : '' ?>><?= $mt ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" name="date" value="<?= esc($date_filter) ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-pms-primary text-white font-bold"><?= ld('App.filter') ?></button>
    <a href="<?= base_url('fnb/stock-movement') ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-500 font-semibold"><?= ld('App.reset') ?></a>
</form>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3"><?= ld('App.date') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_ingredient') ?></th>
                    <th class="py-2.5 px-3 w-32"><?= ld('App.type') ?></th>
                    <th class="py-2.5 px-3 text-right">Qty</th>
                    <th class="py-2.5 px-3 text-right">Before &rarr; After</th>
                    <th class="py-2.5 px-3">Ref</th>
                    <th class="py-2.5 px-3"><?= ld('App.notes') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.user_actor') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($movements)): ?>
                    <tr><td colspan="8" class="text-center py-10 text-slate-400"><?= ld('App.hk_no_movements') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($movements as $mv): ?>
                    <?php
                        $cls = match ($mv['movement_type']) {
                            'IN'          => 'bg-emerald-100 text-emerald-700',
                            'WASTE'       => 'bg-rose-100 text-rose-700',
                            'RECIPE_SALE' => 'bg-indigo-100 text-indigo-700',
                            'REQUISITION' => 'bg-purple-100 text-purple-700',
                            'ADJUST'      => 'bg-blue-100 text-blue-700',
                            default       => 'bg-amber-100 text-amber-700',
                        };
                    ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 font-mono text-[11px] whitespace-nowrap"><?= ! empty($mv['moved_at']) ? date('d/m/Y H:i', strtotime($mv['moved_at'])) : '—' ?></td>
                        <td class="py-2.5 px-3 font-bold text-slate-800"><?= esc($mv['ing_name']) ?> <span class="font-mono text-[10px] text-slate-400">(<?= esc($mv['ing_code']) ?>)</span></td>
                        <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $cls ?>"><?= esc($mv['movement_type']) ?></span></td>
                        <td class="py-2.5 px-3 text-right font-mono font-black"><?= number_format((float) $mv['qty'], 3) ?> <?= esc($mv['unit']) ?></td>
                        <td class="py-2.5 px-3 text-right font-mono text-[11px] text-slate-500"><?= number_format((float) $mv['stock_before'], 2) ?> &rarr; <b><?= number_format((float) $mv['stock_after'], 2) ?></b></td>
                        <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600"><?= esc($mv['reference_no'] ?: '—') ?></td>
                        <td class="py-2.5 px-3 text-[11px] text-slate-600"><?= esc($mv['notes'] ?: '—') ?></td>
                        <td class="py-2.5 px-3 text-[11px] text-slate-500"><?= esc($mv['moved_by_name'] ?: 'System') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Manual Movement Modal -->
<div id="modal-fnb-mv-page" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.hk_stock_move_btn') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-fnb-mv-page')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('fnb/stock-movement/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_ingredient') ?> *</label>
                <select name="ingredient_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="">— <?= ld('App.select') ?> —</option>
                    <?php foreach ($ingredients as $ig): ?>
                        <option value="<?= (int) $ig['id'] ?>">[<?= esc($ig['code']) ?>] <?= esc($ig['name']) ?> (<?= number_format((float) $ig['current_stock'], 2) ?> <?= esc($ig['unit']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.type') ?></label>
                    <select name="movement_type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-bold">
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
                <button type="button" onclick="pmsCloseModal('modal-fnb-mv-page')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
