<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-list-numbered mr-2"></i><?= ld('App.fnb_queue_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= base_url('fnb/kitchen-display') ?>" class="pms-gradient px-3.5 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="cil-screen-desktop"></i> <?= ld('App.fnb_kds_title') ?>
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span></div>
<?php endif; ?>

<!-- Station Workload Strip -->
<?php if (! empty($by_station)): ?>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
    <?php foreach ($by_station as $stName => $stData): ?>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-xs font-black text-slate-800"><?= esc($stName) ?></span>
                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-black"><?= (int) $stData['qty'] ?> pcs</span>
            </div>
            <div class="flex items-center gap-2 mt-2 text-[10px] font-bold">
                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">P: <?= (int) $stData['Pending'] ?></span>
                <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800">C: <?= (int) $stData['Preparing'] ?></span>
                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800">R: <?= (int) $stData['Ready'] ?></span>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Filter Bar -->
<form method="get" class="bg-white rounded-2xl border border-slate-200/80 p-3.5 mb-4 flex flex-wrap items-center gap-3 text-xs shadow-sm">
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
    <select name="status" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
        <option value="active" <?= $status_filter === 'active' ? 'selected' : '' ?>><?= ld('App.fnb_queue_active_only') ?></option>
        <option value="Pending" <?= $status_filter === 'Pending' ? 'selected' : '' ?>>Pending</option>
        <option value="Preparing" <?= $status_filter === 'Preparing' ? 'selected' : '' ?>>Preparing</option>
        <option value="Ready" <?= $status_filter === 'Ready' ? 'selected' : '' ?>>Ready</option>
        <option value="Served" <?= $status_filter === 'Served' ? 'selected' : '' ?>>Served</option>
        <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>><?= ld('App.all_statuses') ?></option>
    </select>
</form>

<!-- Queue Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3">Order / Time</th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_outlet') ?> / Loc</th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_station') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_menu_item') ?></th>
                    <th class="py-2.5 px-3 text-center">Qty</th>
                    <th class="py-2.5 px-3"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($queue)): ?>
                    <tr><td colspan="7" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($queue as $q): ?>
                        <?php
                            $st = (string) $q['kitchen_status'];
                            $pillCls = match ($st) {
                                'Pending'   => 'bg-amber-100 text-amber-800',
                                'Preparing' => 'bg-blue-100 text-blue-800',
                                'Ready'     => 'bg-emerald-100 text-emerald-800',
                                'Served'    => 'bg-slate-100 text-slate-600',
                                default     => 'bg-rose-100 text-rose-700',
                            };
                            $nextSt = match ($st) {
                                'Pending'   => 'Preparing',
                                'Preparing' => 'Ready',
                                'Ready'     => 'Served',
                                default     => null,
                            };
                            $loc = $q['order_type'];
                            if (! empty($q['table_no'])) $loc .= ' #' . $q['table_no'];
                            elseif (! empty($q['room_number'])) $loc .= ' Rm ' . $q['room_number'];
                        ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <div class="font-mono font-black text-slate-800"><?= esc($q['order_no']) ?></div>
                                <div class="text-[10px] text-slate-400"><?= ! empty($q['order_time']) ? date('d/m H:i', strtotime($q['order_time'])) : esc($q['order_date']) ?></div>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <div class="font-bold text-slate-700"><?= esc($q['outlet_name'] ?: '-') ?></div>
                                <div class="text-[10px] text-slate-400"><?= esc($loc) ?> · <?= esc($q['customer_name'] ?: '-') ?></div>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-700 font-bold text-[11px]"><?= esc($q['kitchen_station'] ?: 'Hot Kitchen') ?></span>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-800"><?= esc($q['item_name']) ?></div>
                                <?php if (! empty($q['notes'])): ?>
                                    <div class="text-[10px] text-rose-600 font-semibold italic"><?= esc($q['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <span class="px-2 py-0.5 rounded-md bg-slate-900 text-white font-mono font-black"><?= (int) $q['qty'] ?></span>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $pillCls ?>"><?= esc($st) ?></span>
                            </td>
                            <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                <?php if ($nextSt): ?>
                                    <form method="post" action="<?= base_url('fnb/kitchen-display/item-status/' . (int) $q['id']) ?>" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="kitchen_status" value="<?= $nextSt ?>">
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-pms-primary text-white font-bold text-[11px] hover:opacity-90">
                                            → <?= $nextSt ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-[11px] text-slate-400">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
