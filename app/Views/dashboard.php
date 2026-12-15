<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.dashboard') ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-2.5 flex-wrap">
    <span><i class="cil-speedometer mr-1.5 text-pms-primary"></i><?= ld('App.dash_exec_title') ?></span>
    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-pms-primary font-mono text-[11px] font-bold not-italic">
        <?= date('d M Y', strtotime($dash['business_date'] ?? date('Y-m-d'))) ?>
    </span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('front-office/check-in') ?>" class="bg-white border border-slate-200 text-slate-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-door"></i> <?= ld('App.check_in') ?>
    </a>
    <a href="<?= base_url('reports/daily-flash') ?>" class="bg-white border border-slate-200 text-slate-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-chart-line"></i> DRR
    </a>
    <?php if (! empty($is_superadmin) || ! empty($authorized_routes['front-office/reservation?tab=new'])): ?>
    <a href="<?= base_url('front-office/reservation?tab=new') ?>" class="pms-gradient px-3.5 py-2 rounded-xl shadow-sm font-bold text-xs text-white flex items-center gap-1.5">
        <i class="cil-plus"></i> <?= ld('App.new_booking') ?>
    </a>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
    $kpi        = $dash['kpi'] ?? [];
    $stCounts   = $dash['status_counts'] ?? [];
    $byRoomType = $dash['by_room_type'] ?? [];
    $venues     = $dash['venues'] ?? [];
    $hkLow      = $dash['hk_low_stock'] ?? [];
    $fnb        = $dash['fnb_stats'] ?? [];
    $movements  = $dash['today_movements'] ?? [];
    $recentTx   = $dash['recent_tx'] ?? [];
    $charts     = $dash['charts'] ?? [];
    $bizDate    = (string) ($dash['business_date'] ?? date('Y-m-d'));

    $occPct   = (float) ($kpi['occupancy_pct'] ?? 0);
    $occDelta = (float) ($kpi['occupancy_delta'] ?? 0);
    $occTotal = (int) ($stCounts['OR'] ?? 0) + (int) ($stCounts['OC'] ?? 0) + (int) ($stCounts['OD'] ?? 0);
?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span></div>
<?php endif; ?>

<!-- ======================================================================= -->
<!-- 1. EXECUTIVE KPI STRIP (6 LIVE CARDS)                                   -->
<!-- ======================================================================= -->
<div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3 mb-5">
    <!-- Occupancy % -->
    <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between mb-1.5">
            <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center"><i class="cil-chart-pie"></i></span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $occDelta >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' ?>">
                <?= $occDelta >= 0 ? '+' : '' ?><?= number_format($occDelta, 1) ?>%
            </span>
        </div>
        <div class="text-[10px] font-bold uppercase text-slate-400"><?= ld('App.dash_occupancy') ?></div>
        <div class="text-2xl font-black text-slate-800 mt-0.5"><?= number_format($occPct, 1) ?>%</div>
        <div class="text-[10px] text-slate-500 mt-0.5"><?= (int) ($kpi['occupied_rooms'] ?? 0) ?> / <?= (int) ($kpi['sellable_rooms'] ?? 0) ?> <?= ld('App.dash_sellable_rooms') ?></div>
    </div>

    <!-- Room Availability (VR Ready) -->
    <a href="<?= base_url('housekeeping/status') ?>" class="bg-white p-3.5 rounded-2xl border border-emerald-200/80 shadow-sm hover:border-emerald-400 transition block">
        <div class="flex items-center justify-between mb-1.5">
            <span class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="cil-bed"></i></span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">VR Ready</span>
        </div>
        <div class="text-[10px] font-bold uppercase text-slate-400"><?= ld('App.available_rooms') ?></div>
        <div class="text-2xl font-black text-emerald-700 mt-0.5"><?= (int) ($kpi['vacant_ready'] ?? 0) ?> <span class="text-xs font-semibold text-slate-400">/ <?= (int) ($kpi['total_rooms'] ?? 0) ?></span></div>
        <div class="text-[10px] text-slate-500 mt-0.5">VC: <?= (int) ($kpi['vacant_clean'] ?? 0) ?> · VD: <?= (int) ($kpi['vacant_dirty'] ?? 0) ?> · OOO: <?= (int) ($kpi['ooo_ooi'] ?? 0) ?></div>
    </a>

    <!-- ADR & RevPAR -->
    <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm">
        <div class="flex items-center justify-between mb-1.5">
            <span class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="cil-graph"></i></span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-indigo-50 text-indigo-700">ADR</span>
        </div>
        <div class="text-[10px] font-bold uppercase text-slate-400">ADR / RevPAR</div>
        <div class="text-lg font-black text-slate-800 font-mono mt-1">Rp <?= number_format((float) ($kpi['adr_today'] ?? 0), 0, ',', '.') ?></div>
        <div class="text-[10px] text-slate-500 font-mono mt-0.5">RevPAR: Rp <?= number_format((float) ($kpi['revpar_today'] ?? 0), 0, ',', '.') ?></div>
    </div>

    <!-- Today & MTD Revenue -->
    <a href="<?= base_url('reports/daily-flash') ?>" class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm hover:border-blue-400 transition block">
        <div class="flex items-center justify-between mb-1.5">
            <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center"><i class="cil-money"></i></span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-50 text-amber-700"><?= ld('App.today') ?></span>
        </div>
        <div class="text-[10px] font-bold uppercase text-slate-400"><?= ld('App.dash_revenue_today') ?></div>
        <div class="text-lg font-black text-slate-800 font-mono mt-1">Rp <?= number_format((float) ($kpi['rev_today'] ?? 0), 0, ',', '.') ?></div>
        <div class="text-[10px] text-slate-500 font-mono mt-0.5">MTD: Rp <?= number_format((float) ($kpi['rev_mtd'] ?? 0), 0, ',', '.') ?></div>
    </a>

    <!-- FO Movement: Arrivals / In-House / Departures -->
    <a href="<?= base_url('front-office/check-in') ?>" class="bg-white p-3.5 rounded-2xl border border-slate-200/80 shadow-sm hover:border-sky-400 transition block">
        <div class="flex items-center justify-between mb-1.5">
            <span class="w-8 h-8 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center"><i class="cil-people"></i></span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-sky-50 text-sky-700"><?= (int) ($kpi['in_house_guests'] ?? 0) ?> Pax</span>
        </div>
        <div class="text-[10px] font-bold uppercase text-slate-400"><?= ld('App.dash_fo_movement') ?></div>
        <div class="flex items-center gap-2 mt-1.5 text-xs font-black">
            <span class="text-emerald-600" title="Expected Arrivals">IN <?= (int) ($kpi['exp_arrivals'] ?? 0) ?></span>
            <span class="text-slate-300">|</span>
            <span class="text-blue-600" title="In-House Rooms">IH <?= (int) ($kpi['occupied_rooms'] ?? 0) ?></span>
            <span class="text-slate-300">|</span>
            <span class="text-rose-600" title="Expected Departures">OUT <?= (int) ($kpi['exp_departures'] ?? 0) ?></span>
        </div>
        <div class="text-[10px] text-slate-500 mt-1"><?= ld('App.dash_fo_movement_hint') ?></div>
    </a>

    <!-- Operational Attention / Alerts -->
    <a href="<?= base_url('front-office/rebate-approval') ?>" class="bg-white p-3.5 rounded-2xl border <?= ((int) ($kpi['pending_rebates'] ?? 0) + (int) ($kpi['dirty_rooms'] ?? 0)) > 0 ? 'border-rose-200/90' : 'border-slate-200/80' ?> shadow-sm hover:border-rose-400 transition block">
        <div class="flex items-center justify-between mb-1.5">
            <span class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center"><i class="cil-bell"></i></span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700"><?= ld('App.dash_alerts') ?></span>
        </div>
        <div class="text-[10px] font-bold uppercase text-slate-400"><?= ld('App.dash_action_needed') ?></div>
        <div class="text-xs font-bold text-slate-700 mt-1 space-y-0.5">
            <div><?= ld('App.dash_dirty_rooms') ?>: <b class="text-rose-600"><?= (int) ($kpi['dirty_rooms'] ?? 0) ?></b></div>
            <div>Rebate Pending: <b class="text-indigo-600"><?= (int) ($kpi['pending_rebates'] ?? 0) ?></b> · Stock Low: <b class="text-amber-600"><?= count($hkLow) + count($fnb['low_stock'] ?? []) ?></b></div>
        </div>
    </a>
</div>

<!-- ======================================================================= -->
<!-- 2. GROWTH & ANALYTICS CHARTS (OCCUPANCY + REVENUE + STATUS + SEGMENT)   -->
<!-- ======================================================================= -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-4 mb-5">
    <!-- Chart 1: 14-Day Occupancy % & ADR Growth / Forecast -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                    <i class="cil-chart-line text-blue-600"></i> <?= ld('App.dash_chart_occ_title') ?>
                </h3>
                <p class="text-[10.5px] text-slate-400"><?= ld('App.dash_chart_occ_sub') ?></p>
            </div>
            <span class="px-2 py-0.5 rounded-lg bg-blue-50 text-blue-700 text-[10px] font-bold">14 Days (-7d / +6d)</span>
        </div>
        <div class="h-60 relative">
            <canvas id="chart-dash-occupancy"></canvas>
        </div>
    </div>

    <!-- Chart 2: 7-Day Revenue Growth by Department -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <div>
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                    <i class="cil-bar-chart text-emerald-600"></i> <?= ld('App.dash_chart_rev_title') ?>
                </h3>
                <p class="text-[10.5px] text-slate-400"><?= ld('App.dash_chart_rev_sub') ?></p>
            </div>
            <span class="px-2 py-0.5 rounded-lg bg-emerald-50 text-emerald-700 text-[10px] font-bold">7 Days</span>
        </div>
        <div class="h-60 relative">
            <canvas id="chart-dash-revenue"></canvas>
        </div>
    </div>
</div>

<!-- ======================================================================= -->
<!-- 3. ROOM AVAILABILITY & INVENTORY BY ROOM TYPE + STATUS DONUT & SOURCES  -->
<!-- ======================================================================= -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-4 mb-5">
    <!-- Room Availability Matrix by Room Type (7 cols) -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col">
        <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
            <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                <i class="cil-bed text-pms-primary"></i> <?= ld('App.dash_room_avail_by_type') ?>
            </h3>
            <a href="<?= base_url('housekeeping/status') ?>" class="text-[11px] font-bold text-pms-primary hover:underline"><?= ld('App.dash_open_hk_matrix') ?> &rarr;</a>
        </div>
        <div class="overflow-x-auto flex-1">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                        <th class="py-2.5 px-3"><?= ld('App.room_type') ?></th>
                        <th class="py-2.5 px-2 text-center"><?= ld('App.total') ?></th>
                        <th class="py-2.5 px-2 text-center text-emerald-700">VR</th>
                        <th class="py-2.5 px-2 text-center text-amber-700">VC/VD</th>
                        <th class="py-2.5 px-2 text-center text-blue-700">Occ</th>
                        <th class="py-2.5 px-2 text-center text-rose-700">OOO</th>
                        <th class="py-2.5 px-2 text-center text-indigo-700">Arr</th>
                        <th class="py-2.5 px-3 text-right"><?= ld('App.dash_net_avail') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <?php if (empty($byRoomType)): ?>
                        <tr><td colspan="8" class="text-center py-8 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($byRoomType as $rt): ?>
                            <?php
                                $sell = max(1, (int) $rt['total'] - (int) $rt['ooo_ooi']);
                                $netAvail = max(0, (int) $rt['total'] - (int) $rt['occupied'] - (int) $rt['ooo_ooi'] - (int) $rt['arrivals']);
                                $rtOccPct = min(100, (int) round((((int) $rt['occupied'] + (int) $rt['arrivals']) / $sell) * 100));
                            ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-3">
                                    <div class="font-bold text-slate-800"><?= esc($rt['name']) ?></div>
                                    <div class="flex items-center gap-2 mt-0.5">
                                        <span class="font-mono text-[10px] text-slate-400"><?= esc($rt['code']) ?></span>
                                        <div class="w-16 h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                            <div class="h-full <?= $rtOccPct >= 85 ? 'bg-rose-500' : ($rtOccPct >= 50 ? 'bg-blue-500' : 'bg-emerald-500') ?>" style="width: <?= $rtOccPct ?>%"></div>
                                        </div>
                                        <span class="text-[10px] font-bold text-slate-500"><?= $rtOccPct ?>%</span>
                                    </div>
                                </td>
                                <td class="py-2.5 px-2 text-center font-mono font-bold text-slate-700"><?= (int) $rt['total'] ?></td>
                                <td class="py-2.5 px-2 text-center">
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 font-mono font-black text-[11px]"><?= (int) $rt['vr'] ?></span>
                                </td>
                                <td class="py-2.5 px-2 text-center font-mono text-amber-700 font-semibold"><?= (int) $rt['vc_vd'] ?></td>
                                <td class="py-2.5 px-2 text-center font-mono text-blue-700 font-bold"><?= (int) $rt['occupied'] ?></td>
                                <td class="py-2.5 px-2 text-center font-mono text-rose-600"><?= (int) $rt['ooo_ooi'] ?></td>
                                <td class="py-2.5 px-2 text-center font-mono text-indigo-700 font-bold"><?= (int) $rt['arrivals'] ?></td>
                                <td class="py-2.5 px-3 text-right">
                                    <span class="px-2 py-0.5 rounded-lg font-mono font-black text-xs <?= $netAvail === 0 ? 'bg-rose-100 text-rose-700' : 'bg-blue-50 text-blue-700' ?>">
                                        <?= $netAvail ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Room Status Donut + Booking Source Mix (5 cols) -->
    <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider"><?= ld('App.dash_room_status_mix') ?></h3>
                <span class="text-[10px] font-bold text-slate-400"><?= (int) ($kpi['total_rooms'] ?? 0) ?> <?= ld('App.room_short') ?></span>
            </div>
            <div class="grid grid-cols-2 gap-3 items-center">
                <div class="h-36 relative">
                    <canvas id="chart-dash-room-status"></canvas>
                </div>
                <div class="space-y-1.5 text-[11px]">
                    <div class="flex justify-between"><span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>VR (Ready)</span><b class="font-mono"><?= (int) ($stCounts['VR'] ?? 0) ?></b></div>
                    <div class="flex justify-between"><span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-sky-400"></span>VC (Clean)</span><b class="font-mono"><?= (int) ($stCounts['VC'] ?? 0) ?></b></div>
                    <div class="flex justify-between"><span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>VD (Dirty)</span><b class="font-mono"><?= (int) ($stCounts['VD'] ?? 0) ?></b></div>
                    <div class="flex justify-between"><span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>Occupied</span><b class="font-mono"><?= $occTotal ?></b></div>
                    <div class="flex justify-between"><span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>OOO / OOI</span><b class="font-mono"><?= (int) ($kpi['ooo_ooi'] ?? 0) ?></b></div>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
            <div class="flex items-center justify-between mb-2">
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider"><?= ld('App.dash_booking_source_mix') ?></h3>
                <a href="<?= base_url('reports/segment-production') ?>" class="text-[10px] font-bold text-pms-primary hover:underline">Detail &rarr;</a>
            </div>
            <div class="h-32 relative">
                <canvas id="chart-dash-sources"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================================= -->
<!-- 4. MEETING ROOMS & BANQUET VENUES AVAILABILITY                          -->
<!-- ======================================================================= -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden mb-5">
    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
            <i class="cil-institution text-indigo-600"></i> <?= ld('App.dash_meeting_rooms_title') ?>
            <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black"><?= count($venues) ?> Venues · <?= (int) ($dash['banquet_pkg_count'] ?? 0) ?> Packages</span>
        </h3>
        <a href="<?= base_url('info/meeting-rooms') ?>" class="text-[11px] font-bold text-pms-primary hover:underline"><?= ld('App.view_all') ?> &rarr;</a>
    </div>
    <?php if (empty($venues)): ?>
        <div class="p-8 text-center text-xs text-slate-400"><?= ld('App.no_data') ?></div>
    <?php else: ?>
        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
            <?php foreach ($venues as $v): ?>
                <div class="rounded-2xl border border-slate-200 bg-slate-50/50 p-3.5 hover:border-indigo-300 hover:bg-indigo-50/20 transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-black text-slate-800 text-xs truncate"><?= esc($v['name']) ?></div>
                                <div class="text-[10px] text-slate-500 mt-0.5">
                                    <?= esc($v['code']) ?> · <?= esc($v['floor_location'] ?: '-') ?> · <?= (float) ($v['area_sqm'] ?? 0) ?> m&sup2;
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[9.5px] font-black uppercase shrink-0">
                                <?= ld('App.fnb_available') ?>
                            </span>
                        </div>
                        <div class="grid grid-cols-4 gap-1 mt-2.5 text-center text-[10px]">
                            <div class="bg-white rounded-lg border border-slate-200/80 py-1">
                                <div class="text-[9px] text-slate-400">Theater</div>
                                <div class="font-black text-slate-700"><?= (int) ($v['cap_theater'] ?? 0) ?></div>
                            </div>
                            <div class="bg-white rounded-lg border border-slate-200/80 py-1">
                                <div class="text-[9px] text-slate-400">Class</div>
                                <div class="font-black text-slate-700"><?= (int) ($v['cap_classroom'] ?? 0) ?></div>
                            </div>
                            <div class="bg-white rounded-lg border border-slate-200/80 py-1">
                                <div class="text-[9px] text-slate-400">Round</div>
                                <div class="font-black text-slate-700"><?= (int) ($v['cap_roundtable'] ?? 0) ?></div>
                            </div>
                            <div class="bg-white rounded-lg border border-slate-200/80 py-1">
                                <div class="text-[9px] text-slate-400">U-Shape</div>
                                <div class="font-black text-slate-700"><?= (int) ($v['cap_ushape'] ?? 0) ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-2.5 pt-2 border-t border-slate-200/70 flex items-center justify-between text-[10.5px]">
                        <span class="text-slate-500">Half: <b class="font-mono text-slate-700">Rp <?= number_format((float) ($v['half_day_rate'] ?? 0), 0, ',', '.') ?></b></span>
                        <span class="text-indigo-700 font-bold font-mono">Full: Rp <?= number_format((float) ($v['full_day_rate'] ?? 0), 0, ',', '.') ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- ======================================================================= -->
<!-- 5. OPERATIONAL INVENTORY & ALERTS (HOUSEKEEPING / F&B / ACCOUNTING)     -->
<!-- ======================================================================= -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-5">
    <!-- Housekeeping & Room Inventory Alerts -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                    <i class="cil-room text-amber-600"></i> <?= ld('App.dash_hk_inventory_pulse') ?>
                </h3>
                <a href="<?= base_url('housekeeping/amenities-stock') ?>" class="text-[10.5px] font-bold text-pms-primary hover:underline">Inventory &rarr;</a>
            </div>
            <div class="grid grid-cols-3 gap-2 mb-3 text-center text-xs">
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-2">
                    <div class="text-[9.5px] font-bold text-amber-700 uppercase">HK Tasks</div>
                    <div class="text-lg font-black text-amber-800"><?= (int) ($kpi['hk_tasks_open'] ?? 0) ?></div>
                </div>
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-2">
                    <div class="text-[9.5px] font-bold text-rose-700 uppercase">Linen &lt; Par</div>
                    <div class="text-lg font-black text-rose-800"><?= (int) ($kpi['linen_shortage'] ?? 0) ?></div>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 p-2">
                    <div class="text-[9.5px] font-bold text-slate-600 uppercase">OOO Blocks</div>
                    <div class="text-lg font-black text-slate-800"><?= (int) ($kpi['active_blocks'] ?? 0) ?></div>
                </div>
            </div>
            <div class="text-[10px] font-bold uppercase text-slate-400 mb-1.5"><?= ld('App.dash_low_stock_items') ?> (HK)</div>
            <?php if (empty($hkLow)): ?>
                <div class="text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2 font-semibold">
                    <i class="cil-check-circle mr-1"></i><?= ld('App.dash_all_stock_healthy') ?>
                </div>
            <?php else: ?>
                <div class="space-y-1.5 text-xs">
                    <?php foreach ($hkLow as $it): ?>
                        <div class="flex items-center justify-between bg-rose-50/60 border border-rose-100 rounded-lg px-2.5 py-1.5">
                            <span class="font-semibold text-slate-700 truncate"><?= esc($it['name']) ?></span>
                            <span class="font-mono font-black text-rose-700 shrink-0"><?= rtrim(rtrim(number_format((float) $it['current_stock'], 2), '0'), '.') ?> / <?= rtrim(rtrim(number_format((float) $it['min_stock'], 2), '0'), '.') ?> <?= esc($it['unit']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- F&B Outlets & Kitchen Stock Pulse -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                    <i class="cil-fastfood text-emerald-600"></i> <?= ld('App.dash_fnb_pulse') ?>
                </h3>
                <a href="<?= base_url('fnb/pos-order') ?>" class="text-[10.5px] font-bold text-pms-primary hover:underline">POS &rarr;</a>
            </div>
            <div class="grid grid-cols-3 gap-2 mb-3 text-center text-xs">
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-2">
                    <div class="text-[9.5px] font-bold text-emerald-700 uppercase">Orders</div>
                    <div class="text-lg font-black text-emerald-800"><?= (int) ($fnb['orders_today'] ?? 0) ?></div>
                </div>
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-2">
                    <div class="text-[9.5px] font-bold text-amber-700 uppercase">Open Bills</div>
                    <div class="text-lg font-black text-amber-800"><?= (int) ($fnb['open_bills'] ?? 0) ?></div>
                </div>
                <div class="rounded-xl bg-blue-50 border border-blue-200 p-2">
                    <div class="text-[9.5px] font-bold text-blue-700 uppercase">KDS Queue</div>
                    <div class="text-lg font-black text-blue-800"><?= (int) ($fnb['kds_active'] ?? 0) ?></div>
                </div>
            </div>
            <div class="text-[11px] font-bold text-slate-600 mb-2 flex justify-between">
                <span><?= ld('App.fnb_today_sales') ?>:</span>
                <span class="font-mono font-black text-emerald-700">Rp <?= number_format((float) ($fnb['sales_today'] ?? 0), 0, ',', '.') ?></span>
            </div>
            <div class="text-[10px] font-bold uppercase text-slate-400 mb-1.5"><?= ld('App.dash_low_stock_items') ?> (F&amp;B)</div>
            <?php if (empty($fnb['low_stock'])): ?>
                <div class="text-xs text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-xl px-3 py-2 font-semibold">
                    <i class="cil-check-circle mr-1"></i><?= ld('App.dash_all_stock_healthy') ?>
                </div>
            <?php else: ?>
                <div class="space-y-1.5 text-xs">
                    <?php foreach ($fnb['low_stock'] as $ing): ?>
                        <div class="flex items-center justify-between bg-amber-50/70 border border-amber-200 rounded-lg px-2.5 py-1.5">
                            <span class="font-semibold text-slate-700 truncate"><?= esc($ing['name']) ?></span>
                            <span class="font-mono font-black text-amber-800 shrink-0"><?= rtrim(rtrim(number_format((float) $ing['current_stock'], 2), '0'), '.') ?> / <?= rtrim(rtrim(number_format((float) $ing['min_stock'], 2), '0'), '.') ?> <?= esc($ing['unit']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Approvals, Cashier & Night Audit Watch -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                    <i class="cil-shield-alt text-indigo-600"></i> <?= ld('App.dash_audit_watch') ?>
                </h3>
                <a href="<?= base_url('accounting/audit') ?>" class="text-[10.5px] font-bold text-pms-primary hover:underline">Night Audit &rarr;</a>
            </div>
            <div class="space-y-2 text-xs">
                <a href="<?= base_url('front-office/rebate-approval?status=Pending+L1') ?>" class="flex items-center justify-between p-2.5 rounded-xl bg-amber-50/70 border border-amber-200 hover:bg-amber-50 transition">
                    <span class="font-bold text-amber-900"><i class="cil-contrast mr-1.5"></i>Rebate <?= ld('App.rebate_status_pending_l1') ?></span>
                    <span class="px-2 py-0.5 rounded-full bg-amber-600 text-white font-mono font-black text-[11px]"><?= (int) ($kpi['pending_reb_l1'] ?? 0) ?></span>
                </a>
                <a href="<?= base_url('front-office/rebate-approval?status=Pending+Final') ?>" class="flex items-center justify-between p-2.5 rounded-xl bg-blue-50/70 border border-blue-200 hover:bg-blue-50 transition">
                    <span class="font-bold text-blue-900"><i class="cil-check-alt mr-1.5"></i>Rebate <?= ld('App.rebate_status_pending_final') ?></span>
                    <span class="px-2 py-0.5 rounded-full bg-blue-600 text-white font-mono font-black text-[11px]"><?= (int) ($kpi['pending_reb_fin'] ?? 0) ?></span>
                </a>
                <a href="<?= base_url('accounting/journal-list') ?>" class="flex items-center justify-between p-2.5 rounded-xl bg-indigo-50/70 border border-indigo-200 hover:bg-indigo-50 transition">
                    <span class="font-bold text-indigo-900"><i class="cil-book mr-1.5"></i><?= ld('App.dash_draft_journals') ?></span>
                    <span class="px-2 py-0.5 rounded-full bg-indigo-600 text-white font-mono font-black text-[11px]"><?= (int) ($kpi['draft_journals'] ?? 0) ?></span>
                </a>
                <a href="<?= base_url('front-office/folio') ?>" class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200 hover:bg-slate-100 transition">
                    <span class="font-bold text-slate-700"><i class="cil-wallet mr-1.5"></i><?= ld('App.cashier_tab_inhouse') ?></span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-700 text-white font-mono font-black text-[11px]"><?= (int) ($kpi['occupied_rooms'] ?? 0) ?></span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================================= -->
<!-- 6. TODAY'S ARRIVALS / DEPARTURES & LIVE RECENT FOLIO TRANSACTIONS       -->
<!-- ======================================================================= -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <!-- Today's Arrivals & Departures (5 cols) -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
            <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                <i class="cil-calendar-check text-sky-600"></i> <?= ld('App.dash_today_arr_dep') ?>
            </h3>
            <a href="<?= base_url('front-office/check-in') ?>" class="text-[11px] font-bold text-pms-primary hover:underline"><?= ld('App.view_all') ?> &rarr;</a>
        </div>
        <div class="divide-y divide-slate-100 text-xs max-h-80 overflow-y-auto">
            <?php if (empty($movements)): ?>
                <div class="p-8 text-center text-slate-400"><?= ld('App.no_data') ?></div>
            <?php else: ?>
                <?php foreach ($movements as $mv): ?>
                    <?php
                        $isArr = ($mv['status'] === 'Reserved');
                        $gName = trim(($mv['first_name'] ?? '') . ' ' . ($mv['last_name'] ?? '')) ?: '-';
                    ?>
                    <a href="<?= base_url($isArr ? 'front-office/reservation/' . (int) $mv['id'] : 'front-office/folio/' . (int) $mv['id']) ?>"
                       class="px-4 py-2.5 flex items-center justify-between gap-2 hover:bg-slate-50 transition">
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded text-[9.5px] font-black uppercase <?= $isArr ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                                    <?= $isArr ? 'CI TODAY' : 'CO TODAY' ?>
                                </span>
                                <span class="font-bold text-slate-800 truncate"><?= esc($gName) ?></span>
                            </div>
                            <div class="text-[10.5px] text-slate-400 mt-0.5">
                                <span class="font-mono"><?= esc($mv['booking_code']) ?></span>
                                <?= ! empty($mv['room_numbers']) ? ' · RM ' . esc($mv['room_numbers']) : '' ?>
                                <?= ! empty($mv['source']) ? ' · ' . esc($mv['source']) : '' ?>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="font-mono font-black text-slate-700">Rp <?= number_format((float) ($mv['balance_amount'] ?? 0), 0, ',', '.') ?></div>
                            <div class="text-[10px] text-slate-400"><?= date('d/m', strtotime($mv['check_in_date'])) ?> &rarr; <?= date('d/m', strtotime($mv['check_out_date'])) ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Live Recent Folio Ledger Transactions (7 cols) -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70 flex items-center justify-between">
            <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                <i class="cil-list-rich text-pms-primary"></i> <?= ld('App.dash_recent_folio_tx') ?>
            </h3>
            <a href="<?= base_url('front-office/cashier?tab=billing') ?>" class="text-[11px] font-bold text-pms-primary hover:underline"><?= ld('App.view_all') ?> &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                        <th class="py-2 px-3">Folio / <?= ld('App.guest_name') ?></th>
                        <th class="py-2 px-3"><?= ld('App.folio_tx_type') ?></th>
                        <th class="py-2 px-3"><?= ld('App.folio_description') ?></th>
                        <th class="py-2 px-3 text-right"><?= ld('App.amount') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <?php if (empty($recentTx)): ?>
                        <tr><td colspan="4" class="text-center py-8 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($recentTx as $tx): ?>
                            <?php
                                $isCr  = strtoupper((string) ($tx['tx_type'] ?? 'DEBIT')) === 'CREDIT';
                                $isRef = in_array(strtoupper((string) ($tx['tx_code'] ?? '')), ['REFUND', 'PAID_OUT'], true);
                                $gName = trim(($tx['first_name'] ?? '') . ' ' . ($tx['last_name'] ?? '')) ?: '-';
                            ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2 px-3 whitespace-nowrap">
                                    <a href="<?= base_url('front-office/folio/' . (int) $tx['reservation_id']) ?>" class="font-mono font-bold text-pms-primary hover:underline text-[11px]"><?= esc($tx['booking_code'] ?: ('RES#' . $tx['reservation_id'])) ?></a>
                                    <div class="text-[10.5px] text-slate-600 truncate max-w-[140px]"><?= esc($gName) ?><?= ! empty($tx['room_number']) ? ' · #' . esc($tx['room_number']) : '' ?></div>
                                </td>
                                <td class="py-2 px-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $isRef ? 'bg-amber-100 text-amber-800' : ($isCr ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700') ?>">
                                        <?= esc($tx['tx_name'] ?: '-') ?>
                                    </span>
                                </td>
                                <td class="py-2 px-3 max-w-[220px]">
                                    <div class="truncate text-slate-700 font-medium"><?= esc($tx['description']) ?></div>
                                    <div class="text-[10px] text-slate-400"><?= ! empty($tx['created_at']) ? date('d/m H:i', strtotime($tx['created_at'])) : '' ?> · <?= esc($tx['posted_by'] ?: '-') ?></div>
                                </td>
                                <td class="py-2 px-3 text-right whitespace-nowrap font-mono font-black <?= $isCr ? 'text-emerald-600' : 'text-slate-800' ?>">
                                    <?= $isCr ? '-' : '' ?>Rp <?= number_format((float) ($tx['total_amount'] ?? 0), 0, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    if (typeof Chart === 'undefined') return;

    // Destroy previous chart instances cleanly on SPA reload
    window._pmsDashCharts = window._pmsDashCharts || {};
    Object.keys(window._pmsDashCharts).forEach(function(k) {
        try { window._pmsDashCharts[k].destroy(); } catch (e) {}
        delete window._pmsDashCharts[k];
    });

    const dashCharts = <?= json_encode($charts) ?>;
    const stCounts   = <?= json_encode([
        (int) ($stCounts['VR'] ?? 0),
        (int) ($stCounts['VC'] ?? 0),
        (int) ($stCounts['VD'] ?? 0),
        (int) $occTotal,
        (int) ($kpi['ooo_ooi'] ?? 0),
    ]) ?>;

    // 1. Occupancy % & ADR Dual-Axis Growth / Forecast Chart
    const occEl = document.getElementById('chart-dash-occupancy');
    if (occEl) {
        const ptColors = (dashCharts.occ_is_fcst || []).map(f => f ? '#8b5cf6' : '#2563eb');
        window._pmsDashCharts.occ = new Chart(occEl, {
            type: 'line',
            data: {
                labels: dashCharts.occ_labels || [],
                datasets: [
                    {
                        label: 'Occupancy %',
                        data: dashCharts.occ_pct || [],
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.12)',
                        pointBackgroundColor: ptColors,
                        pointRadius: 3.5,
                        borderWidth: 2.5,
                        tension: 0.35,
                        fill: true,
                        yAxisID: 'yOcc'
                    },
                    {
                        label: 'ADR (Rp)',
                        data: dashCharts.occ_adr || [],
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.12)',
                        borderDash: [4, 4],
                        pointRadius: 2.5,
                        borderWidth: 2,
                        tension: 0.3,
                        fill: false,
                        yAxisID: 'yAdr'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 10, font: { size: 11, weight: 'bold' } } },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                if (ctx.datasetIndex === 0) return 'Occupancy: ' + ctx.parsed.y + '% (' + ((dashCharts.occ_rooms || [])[ctx.dataIndex] || 0) + ' rooms)';
                                return 'ADR: Rp ' + Math.round(ctx.parsed.y || 0).toLocaleString('id-ID');
                            }
                        }
                    }
                },
                scales: {
                    yOcc: {
                        type: 'linear', position: 'left', min: 0, max: 100,
                        ticks: { callback: v => v + '%', font: { size: 10 } },
                        grid: { color: '#f1f5f9' }
                    },
                    yAdr: {
                        type: 'linear', position: 'right', min: 0,
                        ticks: { callback: v => 'Rp ' + (v >= 1000000 ? (v/1000000).toFixed(1)+'M' : (v/1000).toFixed(0)+'k'), font: { size: 10 } },
                        grid: { drawOnChartArea: false }
                    },
                    x: { ticks: { font: { size: 10 } }, grid: { display: false } }
                }
            }
        });
    }

    // 2. 7-Day Revenue Growth by Department (Stacked Bar)
    const revEl = document.getElementById('chart-dash-revenue');
    if (revEl) {
        window._pmsDashCharts.rev = new Chart(revEl, {
            type: 'bar',
            data: {
                labels: dashCharts.rev_labels || [],
                datasets: [
                    { label: 'Rooms', data: dashCharts.rev_room || [], backgroundColor: '#3b82f6', borderRadius: 4 },
                    { label: 'F&B',   data: dashCharts.rev_fnb || [],  backgroundColor: '#10b981', borderRadius: 4 },
                    { label: 'Other', data: dashCharts.rev_other || [],backgroundColor: '#f59e0b', borderRadius: 4 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 10, font: { size: 11, weight: 'bold' } } },
                    tooltip: {
                        callbacks: {
                            label: ctx => ctx.dataset.label + ': Rp ' + Math.round(ctx.parsed.y || 0).toLocaleString('id-ID')
                        }
                    }
                },
                scales: {
                    x: { stacked: true, ticks: { font: { size: 10 } }, grid: { display: false } },
                    y: {
                        stacked: true, min: 0,
                        ticks: { callback: v => 'Rp ' + (v >= 1000000 ? (v/1000000).toFixed(1)+'M' : (v/1000).toFixed(0)+'k'), font: { size: 10 } },
                        grid: { color: '#f1f5f9' }
                    }
                }
            }
        });
    }

    // 3. Room Inventory Status Doughnut
    const stEl = document.getElementById('chart-dash-room-status');
    if (stEl) {
        window._pmsDashCharts.status = new Chart(stEl, {
            type: 'doughnut',
            data: {
                labels: ['VR Ready', 'VC Clean', 'VD Dirty', 'Occupied', 'OOO/OOI'],
                datasets: [{
                    data: stCounts,
                    backgroundColor: ['#10b981', '#38bdf8', '#fbbf24', '#2563eb', '#f43f5e'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: { legend: { display: false } }
            }
        });
    }

    // 4. Booking Source / Market Segment Horizontal Bar
    const srcEl = document.getElementById('chart-dash-sources');
    if (srcEl) {
        window._pmsDashCharts.sources = new Chart(srcEl, {
            type: 'bar',
            data: {
                labels: (dashCharts.source_labels && dashCharts.source_labels.length) ? dashCharts.source_labels : ['No Data'],
                datasets: [{
                    label: 'Bookings',
                    data: (dashCharts.source_counts && dashCharts.source_counts.length) ? dashCharts.source_counts : [0],
                    backgroundColor: '#6366f1',
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: '#f1f5f9' } },
                    y: { ticks: { font: { size: 10, weight: 'bold' } }, grid: { display: false } }
                }
            }
        });
    }
})();
</script>
<?= $this->endSection() ?>
