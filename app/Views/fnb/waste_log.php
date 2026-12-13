<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-trash mr-2"></i><?= ld('App.fnb_waste_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-fnb-waste')" class="bg-rose-600 hover:bg-rose-700 text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= ld('App.fnb_add_waste') ?>
</button>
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
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.fnb_waste_today') ?></div>
        <div class="text-2xl font-black text-rose-600 mt-1">Rp <?= number_format((float) ($kpi['today_cost'] ?? 0), 0, ',', '.') ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.fnb_waste_mtd') ?></div>
        <div class="text-2xl font-black text-amber-600 mt-1">Rp <?= number_format((float) ($kpi['mtd_cost'] ?? 0), 0, ',', '.') ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.fnb_waste_entries') ?></div>
        <div class="text-2xl font-black text-slate-800 mt-1"><?= (int) ($kpi['total_logs'] ?? 0) ?></div>
    </div>
</div>

<form method="get" action="<?= base_url('fnb/waste-log') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 mb-4 flex flex-wrap items-center gap-2 text-xs">
    <select name="reason" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.reason') ?></option>
        <?php foreach (['Expired', 'Spoiled', 'Kitchen Error', 'Damaged', 'Spillage', 'Other'] as $rs): ?>
            <option value="<?= $rs ?>" <?= $reason_filter === $rs ? 'selected' : '' ?>><?= $rs ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" name="date" value="<?= esc($date_filter) ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-pms-primary text-white font-bold"><?= ld('App.filter') ?></button>
    <a href="<?= base_url('fnb/waste-log') ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-500 font-semibold"><?= ld('App.reset') ?></a>
</form>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3">Waste No</th>
                    <th class="py-2.5 px-3"><?= ld('App.date') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_ingredient') ?></th>
                    <th class="py-2.5 px-3">Outlet</th>
                    <th class="py-2.5 px-3 text-right">Qty</th>
                    <th class="py-2.5 px-3 text-right">Waste Cost</th>
                    <th class="py-2.5 px-3"><?= ld('App.reason') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.user_actor') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($logs)): ?>
                    <tr><td colspan="8" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($logs as $lg): ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 font-mono font-bold text-slate-800"><?= esc($lg['waste_no']) ?></td>
                        <td class="py-2.5 px-3 font-mono text-[11px]"><?= date('d/m/Y', strtotime($lg['waste_date'])) ?></td>
                        <td class="py-2.5 px-3 font-bold text-slate-800"><?= esc($lg['ing_name']) ?></td>
                        <td class="py-2.5 px-3 text-slate-500"><?= esc($lg['outlet_name'] ?: 'General Kitchen') ?></td>
                        <td class="py-2.5 px-3 text-right font-mono font-bold"><?= number_format((float) $lg['qty'], 2) ?> <?= esc($lg['unit']) ?></td>
                        <td class="py-2.5 px-3 text-right font-mono font-black text-rose-600">Rp <?= number_format((float) $lg['total_cost'], 0, ',', '.') ?></td>
                        <td class="py-2.5 px-3">
                            <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 text-[10px] font-bold"><?= esc($lg['reason']) ?></span>
                            <?php if (! empty($lg['notes'])): ?><div class="text-[10px] text-slate-400 mt-0.5"><?= esc($lg['notes']) ?></div><?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 text-[11px] text-slate-500"><?= esc($lg['logged_by_name'] ?: 'System') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Waste Modal -->
<div id="modal-fnb-waste" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.fnb_add_waste') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-fnb-waste')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('fnb/waste-log/store') ?>" class="p-5 space-y-3 text-xs">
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
                    <label class="block font-bold text-slate-600 mb-1">Outlet</label>
                    <select name="outlet_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— General Kitchen —</option>
                        <?php foreach ($outlets as $o): ?><option value="<?= (int) $o['id'] ?>"><?= esc($o['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.date') ?></label>
                    <input type="date" name="waste_date" value="<?= esc($business_date ?? date('Y-m-d')) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Qty *</label>
                    <input type="number" name="qty" step="0.01" min="0.01" value="1" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.reason') ?></label>
                    <select name="reason" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="Spoiled">Spoiled</option>
                        <option value="Expired">Expired</option>
                        <option value="Kitchen Error">Kitchen Error</option>
                        <option value="Damaged">Damaged</option>
                        <option value="Spillage">Spillage</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></textarea>
            </div>
            <div class="text-[10.5px] text-amber-700 bg-amber-50 border border-amber-200 rounded-xl p-2.5 font-semibold">
                <i class="cil-info mr-1"></i> <?= ld('App.fnb_waste_journal_hint') ?>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-fnb-waste')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 text-white font-bold hover:bg-rose-700"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
