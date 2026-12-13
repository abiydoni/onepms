<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-screen-desktop mr-2"></i><?= ld('App.fnb_kds_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('fnb/kitchen-queue') ?>" class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-list"></i> <?= ld('App.fnb_queue_title') ?>
    </a>
    <a href="<?= current_url() . ($_SERVER['QUERY_STRING'] ?? '' ? '?' . $_SERVER['QUERY_STRING'] : '') ?>" class="pms-gradient px-3.5 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
        <i class="cil-reload"></i> <?= ld('App.refresh') ?>
    </a>
</div>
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
    <div class="bg-white rounded-2xl border border-amber-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-amber-600"><?= ld('App.fnb_kds_pending') ?></div>
        <div class="text-2xl font-black text-amber-700 mt-0.5"><?= (int) ($kpi['Pending'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-blue-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-blue-600"><?= ld('App.fnb_kds_preparing') ?></div>
        <div class="text-2xl font-black text-blue-700 mt-0.5"><?= (int) ($kpi['Preparing'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-emerald-600"><?= ld('App.fnb_kds_ready') ?></div>
        <div class="text-2xl font-black text-emerald-700 mt-0.5"><?= (int) ($kpi['Ready'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-slate-500"><?= ld('App.fnb_kds_served_today') ?></div>
        <div class="text-2xl font-black text-slate-700 mt-0.5"><?= (int) ($kpi['Served'] ?? 0) ?></div>
    </div>
</div>

<!-- Filter Bar -->
<form method="get" class="bg-white rounded-2xl border border-slate-200/80 p-3.5 mb-4 flex flex-wrap items-center gap-3 text-xs shadow-sm">
    <div>
        <select name="outlet_id" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
            <option value="0"><?= ld('App.all_outlets') ?></option>
            <?php foreach ($outlets as $o): ?>
                <option value="<?= (int) $o['id'] ?>" <?= (int) $outlet_filter === (int) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <select name="station" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
            <option value=""><?= ld('App.fnb_all_stations') ?></option>
            <?php foreach ($stations as $st): ?>
                <option value="<?= esc($st) ?>" <?= $station_filter === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <label class="inline-flex items-center gap-1.5 font-semibold text-slate-600 cursor-pointer ml-auto">
        <input type="checkbox" name="show_served" value="1" <?= $show_served ? 'checked' : '' ?> onchange="this.form.submit()" class="rounded border-slate-300">
        <span><?= ld('App.fnb_kds_show_served') ?> (<?= esc($business_date) ?>)</span>
    </label>
</form>

<!-- KDS Ticket Grid -->
<?php if (empty($orders)): ?>
<div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center shadow-sm">
    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mx-auto mb-3 text-2xl"><i class="cil-check-alt"></i></div>
    <div class="text-sm font-black text-slate-700"><?= ld('App.fnb_kds_empty') ?></div>
    <p class="text-xs text-slate-400 mt-1"><?= ld('App.fnb_kds_empty_hint') ?></p>
</div>
<?php else: ?>
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
    <?php foreach ($orders as $o): ?>
        <?php
            $oItems = $items_by_order[(int) $o['id']] ?? [];
            $st     = (string) $o['kitchen_status'];
            $hdrCls = match ($st) {
                'Pending'   => 'bg-amber-50 border-amber-200 text-amber-900',
                'Preparing' => 'bg-blue-50 border-blue-200 text-blue-900',
                'Ready'     => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                default     => 'bg-slate-100 border-slate-200 text-slate-700',
            };
            $badgeCls = match ($st) {
                'Pending'   => 'bg-amber-500 text-white',
                'Preparing' => 'bg-blue-600 text-white',
                'Ready'     => 'bg-emerald-600 text-white',
                default     => 'bg-slate-500 text-white',
            };
            $locLabel = $o['order_type'];
            if (! empty($o['table_no'])) {
                $locLabel .= ' · ' . ld('App.fnb_table') . ' ' . $o['table_no'];
            } elseif (! empty($o['room_number'])) {
                $locLabel .= ' · ' . ld('App.room_short') . ' #' . $o['room_number'];
            }
            $createdTs  = ! empty($o['created_at']) ? strtotime($o['created_at']) : time();
            $elapsedMin = max(0, (int) floor((time() - $createdTs) / 60));
        ?>
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm flex flex-col overflow-hidden">
            <!-- Ticket Header -->
            <div class="px-4 py-3 border-b <?= $hdrCls ?> flex items-start justify-between gap-2">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-mono font-black text-sm"><?= esc($o['order_no']) ?></span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase <?= $badgeCls ?>"><?= esc($st) ?></span>
                    </div>
                    <div class="text-[11px] font-bold mt-0.5"><?= esc($locLabel) ?></div>
                    <div class="text-[10px] opacity-80"><?= esc($o['outlet_name'] ?: '-') ?> · <?= esc($o['customer_name'] ?: '-') ?></div>
                </div>
                <div class="text-right shrink-0">
                    <div class="font-mono text-xs font-black"><?= ! empty($o['created_at']) ? date('H:i', $createdTs) : '--:--' ?></div>
                    <div class="text-[10px] font-bold <?= $elapsedMin >= 20 && $st !== 'Served' ? 'text-rose-600' : 'opacity-70' ?>"><?= $elapsedMin ?> min</div>
                </div>
            </div>

            <!-- Ticket Items -->
            <div class="p-3.5 flex-1 divide-y divide-slate-100">
                <?php foreach ($oItems as $it): ?>
                    <?php
                        $ist = (string) $it['kitchen_status'];
                        $nextItemSt = match ($ist) {
                            'Pending'   => 'Preparing',
                            'Preparing' => 'Ready',
                            'Ready'     => 'Served',
                            default     => null,
                        };
                        $pillCls = match ($ist) {
                            'Pending'   => 'bg-amber-100 text-amber-800',
                            'Preparing' => 'bg-blue-100 text-blue-800',
                            'Ready'     => 'bg-emerald-100 text-emerald-800',
                            'Served'    => 'bg-slate-100 text-slate-500 line-through',
                            default     => 'bg-rose-100 text-rose-700',
                        };
                    ?>
                    <div class="py-2 first:pt-0 last:pb-0 flex items-start justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded-md bg-slate-900 text-white font-mono font-black text-[11px]"><?= (int) $it['qty'] ?>x</span>
                                <span class="font-bold text-slate-800 <?= $ist === 'Served' ? 'line-through text-slate-400' : '' ?>"><?= esc($it['item_name']) ?></span>
                            </div>
                            <div class="text-[10px] text-slate-400 mt-0.5 flex items-center gap-1.5">
                                <span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-600 font-semibold"><?= esc($it['kitchen_station'] ?: 'Hot Kitchen') ?></span>
                                <?php if (! empty($it['notes'])): ?>
                                    <span class="text-rose-600 font-semibold italic">Note: <?= esc($it['notes']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="shrink-0 flex items-center gap-1">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $pillCls ?>"><?= esc($ist) ?></span>
                            <?php if ($nextItemSt): ?>
                                <form method="post" action="<?= base_url('fnb/kitchen-display/item-status/' . (int) $it['id']) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="kitchen_status" value="<?= $nextItemSt ?>">
                                    <button type="submit" title="Mark <?= $nextItemSt ?>" class="w-6 h-6 rounded-lg bg-slate-100 hover:bg-pms-primary hover:text-white text-slate-600 flex items-center justify-center transition">
                                        <i class="cil-arrow-right text-[10px]"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (! empty($o['notes'])): ?>
                    <div class="pt-2 text-[11px] text-amber-800 bg-amber-50/60 rounded-lg px-2.5 py-1.5 mt-2 font-medium">
                        <i class="cil-notes mr-1"></i><?= esc($o['notes']) ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Ticket Footer Actions -->
            <div class="px-3.5 py-2.5 bg-slate-50 border-t border-slate-100 flex items-center gap-2">
                <?php if ($st === 'Pending'): ?>
                    <form method="post" action="<?= base_url('fnb/kitchen-display/order-status/' . (int) $o['id']) ?>" class="flex-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="kitchen_status" value="Preparing">
                        <button type="submit" class="w-full py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs transition">
                            <i class="cil-fire mr-1"></i> <?= ld('App.fnb_kds_start_cook') ?>
                        </button>
                    </form>
                <?php elseif ($st === 'Preparing'): ?>
                    <form method="post" action="<?= base_url('fnb/kitchen-display/order-status/' . (int) $o['id']) ?>" class="flex-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="kitchen_status" value="Ready">
                        <button type="submit" class="w-full py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs transition">
                            <i class="cil-check-alt mr-1"></i> <?= ld('App.fnb_kds_mark_ready') ?>
                        </button>
                    </form>
                <?php elseif ($st === 'Ready'): ?>
                    <form method="post" action="<?= base_url('fnb/kitchen-display/order-status/' . (int) $o['id']) ?>" class="flex-1">
                        <?= csrf_field() ?>
                        <input type="hidden" name="kitchen_status" value="Served">
                        <button type="submit" class="w-full py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs transition">
                            <i class="cil-restaurant mr-1"></i> <?= ld('App.fnb_kds_mark_served') ?>
                        </button>
                    </form>
                <?php else: ?>
                    <span class="text-[11px] font-bold text-slate-400 mx-auto"><i class="cil-check-circle mr-1"></i><?= ld('App.completed') ?></span>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
