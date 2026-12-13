<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-task mr-2"></i><?= ld('App.fnb_prep_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-prep-add')" class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= ld('App.fnb_prep_add') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span></div>
<?php endif; ?>

<!-- KPI Summary -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-slate-500"><?= ld('App.total') ?></div>
        <div class="text-2xl font-black text-slate-800 mt-0.5"><?= (int) $kpi['total'] ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-amber-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-amber-600">Pending</div>
        <div class="text-2xl font-black text-amber-700 mt-0.5"><?= (int) $kpi['pending'] ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-blue-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-blue-600">In Progress</div>
        <div class="text-2xl font-black text-blue-700 mt-0.5"><?= (int) $kpi['in_progress'] ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-emerald-600">Done</div>
        <div class="text-2xl font-black text-emerald-700 mt-0.5"><?= (int) $kpi['done'] ?></div>
    </div>
</div>

<!-- Filter Bar -->
<form method="get" class="bg-white rounded-2xl border border-slate-200/80 p-3.5 mb-4 flex flex-wrap items-center gap-3 text-xs shadow-sm">
    <input type="date" name="date" value="<?= esc($prep_date) ?>" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
    <select name="outlet_id" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
        <option value="0"><?= ld('App.all_outlets') ?></option>
        <?php foreach ($outlets as $o): ?>
            <option value="<?= (int) $o['id'] ?>" <?= (int) $outlet_filter === (int) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="station" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
        <option value=""><?= ld('App.fnb_all_stations') ?></option>
        <?php foreach ($stations as $st): ?>
            <option value="<?= esc($st) ?>" <?= $station_filter === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
        <?php endforeach; ?>
    </select>
</form>

<!-- Prep Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3"><?= ld('App.fnb_station') ?> / <?= ld('App.fnb_outlet') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_prep_item') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_ingredient') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.assigned_to') ?></th>
                    <th class="py-2.5 px-3 text-center"><?= ld('App.fnb_prep_progress') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($preps)): ?>
                    <tr><td colspan="7" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($preps as $p): ?>
                        <?php
                            $target = max(0.01, (float) $p['target_qty']);
                            $done   = (float) $p['completed_qty'];
                            $pct    = min(100, (int) round(($done / $target) * 100));
                        ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-bold text-[11px]"><?= esc($p['station']) ?></span>
                                <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($p['outlet_name'] ?: ld('App.all_outlets')) ?></div>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-800"><?= esc($p['item_name']) ?></div>
                                <?php if (! empty($p['notes'])): ?>
                                    <div class="text-[10px] text-slate-400"><?= esc($p['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <?php if (! empty($p['ingredient_name'])): ?>
                                    <div class="font-semibold text-slate-700"><?= esc($p['ingredient_name']) ?></div>
                                    <div class="text-[10px] text-slate-400">Stock: <?= number_format((float) $p['ingredient_stock'], 2) ?> <?= esc($p['ingredient_unit']) ?></div>
                                <?php else: ?>
                                    <span class="text-slate-400">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap font-semibold text-slate-700"><?= esc($p['assigned_name'] ?: '—') ?></td>
                            <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                <div class="font-mono font-bold text-slate-700"><?= rtrim(rtrim(number_format($done, 2), '0'), '.') ?> / <?= rtrim(rtrim(number_format($target, 2), '0'), '.') ?> <?= esc($p['unit']) ?></div>
                                <div class="w-24 h-1.5 bg-slate-100 rounded-full overflow-hidden mx-auto mt-1">
                                    <div class="h-full <?= $pct >= 100 ? 'bg-emerald-500' : 'bg-blue-500' ?>" style="width: <?= $pct ?>%"></div>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <form method="post" action="<?= base_url('fnb/prep-list/status/' . (int) $p['id']) ?>" class="flex items-center gap-1.5">
                                    <?= csrf_field() ?>
                                    <input type="number" step="0.5" min="0" name="completed_qty" value="<?= esc((float) $p['completed_qty']) ?>" class="w-16 px-2 py-1 border border-slate-200 rounded-lg text-[11px] font-mono text-right">
                                    <select name="status" class="px-2 py-1 border border-slate-200 rounded-lg text-[11px] font-bold bg-white">
                                        <?php foreach (['Pending', 'In Progress', 'Done'] as $st): ?>
                                            <option value="<?= $st ?>" <?= $p['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-pms-primary text-white font-bold text-[10px] hover:opacity-90"><?= ld('App.save') ?></button>
                                </form>
                            </td>
                            <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                <form method="post" action="<?= base_url('fnb/prep-list/delete/' . (int) $p['id']) ?>" onsubmit="return confirm('<?= ld('App.confirm_delete') ?>')" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50"><i class="cil-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add Prep Modal -->
<div id="modal-prep-add" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.fnb_prep_add') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-prep-add')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('fnb/prep-list/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.date') ?> *</label>
                    <input type="date" name="prep_date" value="<?= esc($prep_date) ?>" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_outlet') ?></label>
                    <select name="outlet_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="0">— <?= ld('App.all_outlets') ?> —</option>
                        <?php foreach ($outlets as $o): ?>
                            <option value="<?= (int) $o['id'] ?>"><?= esc($o['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_station') ?> *</label>
                    <input type="text" name="station" list="kds-station-list" value="Hot Kitchen" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                    <datalist id="kds-station-list">
                        <?php foreach ($stations as $st): ?><option value="<?= esc($st) ?>"><?php endforeach; ?>
                    </datalist>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.assigned_to') ?></label>
                    <select name="assigned_to" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="0">— <?= ld('App.select') ?> —</option>
                        <?php foreach ($staff as $u): ?>
                            <option value="<?= (int) $u['id'] ?>"><?= esc($u['full_name'] ?: $u['username']) ?><?= ! empty($u['role_name']) ? ' (' . esc($u['role_name']) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_prep_item') ?> *</label>
                <input type="text" name="item_name" required placeholder="e.g. Chopped Shallots / Bumbu Dasar Merah" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-1">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_target_qty') ?> *</label>
                    <input type="number" step="0.5" min="0.5" name="target_qty" value="10" required class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div class="col-span-1">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.unit') ?> *</label>
                    <input type="text" name="unit" value="portion" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div class="col-span-1">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_ingredient') ?></label>
                    <select name="ingredient_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="0">— Optional —</option>
                        <?php foreach ($ingredients as $ing): ?>
                            <option value="<?= (int) $ing['id'] ?>"><?= esc($ing['name']) ?> (<?= esc($ing['unit']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-prep-add')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>
