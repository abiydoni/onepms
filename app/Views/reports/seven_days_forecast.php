<?= $this->extend('layouts/main') ?>

<?php
$fmtRp = static fn(float $v): string => 'Rp ' . number_format($v, 0, ',', '.');
$fmtNum = static fn($v, int $d = 0): string => number_format((float) $v, $d, ',', '.');
$dayIdMap = [
    'Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam',
    'Fri' => 'Jum', 'Sat' => 'Sab', 'Sun' => 'Min',
];
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-chart-line mr-2 text-blue-600"></i><?= esc($days) ?> Days Forecast<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-1.5 print:hidden">
    <a href="<?= base_url('front-office/room-inventory?start_date=' . esc($start_date)) ?>"
       class="bg-white border border-slate-200 text-slate-700 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50 inline-flex items-center gap-1.5">
        <i class="cil-grid text-blue-600"></i> Room Inventory
    </a>
    <a href="<?= base_url('reports/competitor-analysis?date=' . esc($start_date)) ?>"
       class="bg-white border border-slate-200 text-slate-700 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50 inline-flex items-center gap-1.5">
        <i class="cil-balance-scale text-violet-600"></i> Analisa Kompetitor
    </a>
    <a href="<?= base_url('reports/daily-flash') ?>"
       class="bg-white border border-slate-200 text-slate-700 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50 inline-flex items-center gap-1.5">
        <i class="cil-spreadsheet"></i> Daily Flash (DRR)
    </a>
    <a href="<?= base_url('dashboard/room-statistics') ?>"
       class="bg-white border border-slate-200 text-slate-700 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50 inline-flex items-center gap-1.5">
        <i class="cil-chart"></i> Room Statistics
    </a>
    <button type="button" onclick="fcExportCsv()"
            class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-emerald-100 inline-flex items-center gap-1.5">
        <i class="fa-solid fa-file-csv"></i> Export CSV
    </button>
    <button type="button" onclick="window.print()"
            class="bg-blue-600 text-white px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-blue-700 inline-flex items-center gap-1.5 shadow-sm">
        <i class="cil-print"></i> Print
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">

    <!-- Filter & Date Navigation Bar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-3.5 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= base_url('reports/seven-days-forecast?start_date=' . esc($prev_start) . '&days=' . $days) ?>"
               class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold">
                <i class="fa-solid fa-chevron-left mr-1"></i> Prev
            </a>
            <form method="get" action="<?= base_url('reports/seven-days-forecast') ?>" class="flex flex-wrap items-center gap-2">
                <input type="date" name="start_date" value="<?= esc($start_date) ?>"
                       class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <select name="days" onchange="this.form.submit()"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="7" <?= $days === 7 ? 'selected' : '' ?>>7 Hari (7 Days)</option>
                    <option value="14" <?= $days === 14 ? 'selected' : '' ?>>14 Hari (14 Days)</option>
                    <option value="30" <?= $days === 30 ? 'selected' : '' ?>>30 Hari (30 Days)</option>
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700">
                    Tampilkan
                </button>
            </form>
            <a href="<?= base_url('reports/seven-days-forecast?start_date=' . esc($next_start) . '&days=' . $days) ?>"
               class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold">
                Next <i class="fa-solid fa-chevron-right ml-1"></i>
            </a>
            <a href="<?= base_url('reports/seven-days-forecast?start_date=' . esc($today_date) . '&days=' . $days) ?>"
               class="px-2.5 py-1.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-700 hover:bg-sky-100 text-xs font-bold">
                Today (<?= date('d M', strtotime($today_date)) ?>)
            </a>
        </div>
        <div class="text-xs text-slate-500 font-medium">
            Periode: <span class="font-bold text-slate-800"><?= date('d M Y', strtotime($start_date)) ?></span>
            &ndash;
            <span class="font-bold text-slate-800"><?= date('d M Y', strtotime($end_date)) ?></span>
            <span class="ml-2 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold text-[11px]">
                Biz Date: <?= date('d M Y', strtotime($today_date)) ?>
            </span>
        </div>
    </div>

    <!-- Top KPI Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Avg Occupancy</div>
            <div class="mt-1 text-xl font-black text-blue-600"><?= $fmtNum($summary['avg_occ_pct'], 1) ?>%</div>
            <div class="mt-0.5 text-[11px] text-slate-500"><?= $fmtNum($summary['total_sold_nights']) ?> / <?= $fmtNum($summary['total_salable_nights']) ?> RN</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Available RN</div>
            <div class="mt-1 text-xl font-black text-emerald-600"><?= $fmtNum($summary['total_room_nights_avail']) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500">OOO: <?= $fmtNum($summary['total_ooo']) ?> &bull; OOI: <?= $fmtNum($summary['total_ooi']) ?></div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Est. Room Revenue</div>
            <div class="mt-1 text-lg font-black text-slate-800 truncate" title="<?= esc($fmtRp($summary['total_revenue'])) ?>"><?= $fmtRp($summary['total_revenue']) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500">Proyeksi <?= $days ?> hari</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Avg ADR</div>
            <div class="mt-1 text-lg font-black text-indigo-600"><?= $fmtRp($summary['avg_adr']) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500">Average Daily Rate</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Avg RevPAR</div>
            <div class="mt-1 text-lg font-black text-violet-600"><?= $fmtRp($summary['avg_revpar']) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500">Rev per Avail Room</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Arrival / Departure</div>
            <div class="mt-1 text-xl font-black text-slate-800">
                <span class="text-sky-600"><?= $fmtNum($summary['total_arrivals']) ?></span>
                <span class="text-slate-300 mx-0.5">/</span>
                <span class="text-amber-600"><?= $fmtNum($summary['total_departures']) ?></span>
            </div>
            <div class="mt-0.5 text-[11px] text-slate-500">Total pergerakan kamar</div>
        </div>
    </div>

    <!-- Visual Occupancy Bar Chart -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h3 class="text-sm font-extrabold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-chart-column text-blue-600"></i>
                Grafik Okupansi &amp; Ketersediaan Kamar (<?= $days ?> Hari)
            </h3>
            <div class="flex items-center gap-4 text-[11px] font-semibold text-slate-600">
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-blue-600"></span> Checked-In</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-sky-400"></span> Reserved</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-slate-200"></span> Available</span>
            </div>
        </div>
        <div class="overflow-x-auto pb-1">
            <div class="flex items-end gap-2 min-w-[600px] h-40 pt-6 px-1">
                <?php foreach ($forecast_rows as $r):
                    $sal = max(1, (int) $r['salable_rooms']);
                    $ciPct = min(100, round(($r['checked_in_rooms'] / $sal) * 100, 1));
                    $resPct = min(100 - $ciPct, round(($r['reserved_rooms'] / $sal) * 100, 1));
                    $availPct = max(0, 100 - $ciPct - $resPct);
                    $dLabel = ($dayIdMap[$r['day_name']] ?? $r['day_name']) . ' ' . date('d/m', strtotime($r['date']));
                ?>
                <div class="flex-1 min-w-[38px] flex flex-col items-center h-full justify-end group">
                    <div class="text-[10px] font-black <?= $r['occ_pct'] >= 80 ? 'text-rose-600' : ($r['occ_pct'] >= 50 ? 'text-blue-600' : 'text-slate-600') ?> mb-1">
                        <?= $fmtNum($r['occ_pct'], 0) ?>%
                    </div>
                    <div class="w-full max-w-[44px] h-24 rounded-lg overflow-hidden bg-slate-100 border border-slate-200/70 flex flex-col-reverse relative"
                         title="<?= esc($dLabel) ?>: Sold <?= $r['sold_rooms'] ?> (CI <?= $r['checked_in_rooms'] ?>, Res <?= $r['reserved_rooms'] ?>) / Salable <?= $r['salable_rooms'] ?> | Avail <?= $r['available_rooms'] ?>">
                        <div style="height: <?= $ciPct ?>%" class="w-full bg-blue-600 transition-all"></div>
                        <div style="height: <?= $resPct ?>%" class="w-full bg-sky-400 transition-all"></div>
                        <div style="height: <?= $availPct ?>%" class="w-full bg-slate-100"></div>
                    </div>
                    <div class="mt-1.5 text-[10px] font-bold <?= $r['is_today'] ? 'text-blue-600 underline' : ($r['is_weekend'] ? 'text-rose-600' : 'text-slate-600') ?> whitespace-nowrap">
                        <?= esc($dLabel) ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Main 7-Day Forecast Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-800">Detail Forecast Harian</h3>
            <span class="text-[11px] text-slate-500">RN = Room Nights &bull; OOO = Out of Order &bull; OOI = Out of Inventory</span>
        </div>
        <div class="overflow-x-auto">
            <table id="fc-main-table" class="w-full text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 border-b border-slate-200 text-[11px] uppercase tracking-wider">
                        <th class="py-2.5 px-3 text-left font-bold whitespace-nowrap">Tanggal</th>
                        <th class="py-2.5 px-2.5 text-right font-bold whitespace-nowrap">Total</th>
                        <th class="py-2.5 px-2.5 text-right font-bold whitespace-nowrap">OOO/OOI</th>
                        <th class="py-2.5 px-2.5 text-right font-bold whitespace-nowrap">Salable</th>
                        <th class="py-2.5 px-2.5 text-right font-bold whitespace-nowrap">Stayover</th>
                        <th class="py-2.5 px-2.5 text-right font-bold whitespace-nowrap text-sky-700">Arrival</th>
                        <th class="py-2.5 px-2.5 text-right font-bold whitespace-nowrap text-amber-700">Departure</th>
                        <th class="py-2.5 px-2.5 text-right font-bold whitespace-nowrap bg-blue-50/60 text-blue-800">Sold (Occ)</th>
                        <th class="py-2.5 px-2.5 text-right font-bold whitespace-nowrap">FIT / Grp</th>
                        <th class="py-2.5 px-2.5 text-right font-bold whitespace-nowrap bg-emerald-50/60 text-emerald-800">Available</th>
                        <th class="py-2.5 px-2.5 text-right font-bold whitespace-nowrap">Occ %</th>
                        <th class="py-2.5 px-2.5 text-right font-bold whitespace-nowrap">Pax</th>
                        <th class="py-2.5 px-3 text-right font-bold whitespace-nowrap">Est. Revenue</th>
                        <th class="py-2.5 px-3 text-right font-bold whitespace-nowrap">ADR</th>
                        <th class="py-2.5 px-3 text-right font-bold whitespace-nowrap">RevPAR</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($forecast_rows as $r):
                        $dayLabel = ($dayIdMap[$r['day_name']] ?? $r['day_name']) . ', ' . date('d M Y', strtotime($r['date']));
                        $rowBg = $r['is_today'] ? 'bg-blue-50/40' : ($r['is_weekend'] ? 'bg-rose-50/30' : 'hover:bg-slate-50/70');
                        $occColor = $r['occ_pct'] >= 85 ? 'bg-rose-100 text-rose-700' : ($r['occ_pct'] >= 50 ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-700');
                    ?>
                    <tr class="<?= $rowBg ?> transition-colors">
                        <td class="py-2 px-3 whitespace-nowrap font-semibold <?= $r['is_weekend'] ? 'text-rose-700' : 'text-slate-800' ?>">
                            <?= esc($dayLabel) ?>
                            <?php if ($r['is_today']): ?>
                                <span class="ml-1 px-1.5 py-0.5 rounded bg-blue-600 text-white text-[9px] font-black uppercase">Today</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-2 px-2.5 text-right font-mono text-slate-600"><?= $r['total_rooms'] ?></td>
                        <td class="py-2 px-2.5 text-right font-mono <?= ($r['ooo_rooms'] + $r['ooi_rooms']) > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' ?>">
                            <?= $r['ooo_rooms'] + $r['ooi_rooms'] ?>
                        </td>
                        <td class="py-2 px-2.5 text-right font-mono font-semibold text-slate-700"><?= $r['salable_rooms'] ?></td>
                        <td class="py-2 px-2.5 text-right font-mono text-slate-600"><?= $r['stayover_rooms'] ?></td>
                        <td class="py-2 px-2.5 text-right font-mono font-bold text-sky-700"><?= $r['arrivals_rooms'] ?></td>
                        <td class="py-2 px-2.5 text-right font-mono font-bold text-amber-700"><?= $r['departures_rooms'] ?></td>
                        <td class="py-2 px-2.5 text-right font-mono font-black text-blue-800 bg-blue-50/40"
                            title="Checked-In: <?= $r['checked_in_rooms'] ?> | Reserved: <?= $r['reserved_rooms'] ?>">
                            <?= $r['sold_rooms'] ?>
                        </td>
                        <td class="py-2 px-2.5 text-right font-mono text-slate-500 text-[11px]"><?= $r['fit_rooms'] ?> / <?= $r['group_rooms'] ?></td>
                        <td class="py-2 px-2.5 text-right font-mono font-black bg-emerald-50/40 <?= $r['available_rooms'] <= 2 ? 'text-rose-600' : 'text-emerald-700' ?>">
                            <?= $r['available_rooms'] ?>
                        </td>
                        <td class="py-2 px-2.5 text-right whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $occColor ?>"><?= $fmtNum($r['occ_pct'], 1) ?>%</span>
                        </td>
                        <td class="py-2 px-2.5 text-right font-mono text-slate-600"><?= $r['inhouse_pax'] ?></td>
                        <td class="py-2 px-3 text-right font-mono font-semibold text-slate-800 whitespace-nowrap"><?= $fmtRp($r['projected_revenue']) ?></td>
                        <td class="py-2 px-3 text-right font-mono text-indigo-700 whitespace-nowrap"><?= $fmtRp($r['adr']) ?></td>
                        <td class="py-2 px-3 text-right font-mono text-violet-700 whitespace-nowrap"><?= $fmtRp($r['revpar']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="bg-slate-100/90 border-t-2 border-slate-300 font-extrabold text-slate-900">
                        <td class="py-2.5 px-3 whitespace-nowrap">TOTAL / RATA-RATA (<?= $days ?> HARI)</td>
                        <td class="py-2.5 px-2.5 text-right font-mono">-</td>
                        <td class="py-2.5 px-2.5 text-right font-mono"><?= $summary['total_ooo'] + $summary['total_ooi'] ?></td>
                        <td class="py-2.5 px-2.5 text-right font-mono"><?= $fmtNum($summary['total_salable_nights']) ?></td>
                        <td class="py-2.5 px-2.5 text-right font-mono">-</td>
                        <td class="py-2.5 px-2.5 text-right font-mono text-sky-700"><?= $fmtNum($summary['total_arrivals']) ?></td>
                        <td class="py-2.5 px-2.5 text-right font-mono text-amber-700"><?= $fmtNum($summary['total_departures']) ?></td>
                        <td class="py-2.5 px-2.5 text-right font-mono text-blue-800"><?= $fmtNum($summary['total_sold_nights']) ?></td>
                        <td class="py-2.5 px-2.5 text-right font-mono">-</td>
                        <td class="py-2.5 px-2.5 text-right font-mono text-emerald-700"><?= $fmtNum($summary['total_room_nights_avail']) ?></td>
                        <td class="py-2.5 px-2.5 text-right font-mono"><?= $fmtNum($summary['avg_occ_pct'], 1) ?>%</td>
                        <td class="py-2.5 px-2.5 text-right font-mono">-</td>
                        <td class="py-2.5 px-3 text-right font-mono whitespace-nowrap"><?= $fmtRp($summary['total_revenue']) ?></td>
                        <td class="py-2.5 px-3 text-right font-mono text-indigo-700 whitespace-nowrap"><?= $fmtRp($summary['avg_adr']) ?></td>
                        <td class="py-2.5 px-3 text-right font-mono text-violet-700 whitespace-nowrap"><?= $fmtRp($summary['avg_revpar']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- Room Type Breakdown Table -->
    <?php if (! empty($room_types)): ?>
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-800">Forecast Ketersediaan per Tipe Kamar (Sold / Available)</h3>
            <a href="<?= base_url('front-office/room-inventory?start_date=' . esc($start_date)) ?>"
               class="text-xs font-bold text-blue-600 hover:underline">Buka Matriks Room Inventory &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 border-b border-slate-200 text-[11px]">
                        <th class="py-2 px-3 text-left font-bold whitespace-nowrap sticky left-0 bg-slate-50 z-10">Tipe Kamar (Total)</th>
                        <?php foreach ($forecast_rows as $r): ?>
                        <th class="py-2 px-2 text-center font-bold whitespace-nowrap <?= $r['is_today'] ? 'bg-blue-50 text-blue-700' : ($r['is_weekend'] ? 'text-rose-600' : '') ?>">
                            <div><?= esc($dayIdMap[$r['day_name']] ?? $r['day_name']) ?></div>
                            <div class="text-[10px] font-semibold"><?= date('d/m', strtotime($r['date'])) ?></div>
                        </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($room_types as $rt):
                        $rtId = (int) $rt['id'];
                        $totRt = $rooms_by_type[$rtId] ?? 0;
                    ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2 px-3 font-bold text-slate-800 whitespace-nowrap sticky left-0 bg-white z-10 border-r border-slate-100">
                            <?= esc($rt['name']) ?>
                            <span class="ml-1 text-[10px] font-semibold text-slate-400">(<?= $totRt ?>)</span>
                        </td>
                        <?php foreach ($forecast_rows as $r):
                            $bt = $r['by_type'][$rtId] ?? ['sold' => 0, 'available' => 0, 'salable' => 0];
                            $avail = (int) $bt['available'];
                            $sold  = (int) $bt['sold'];
                            $badgeCls = $avail <= 0 ? 'bg-rose-100 text-rose-700' : ($avail <= 2 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-700');
                        ?>
                        <td class="py-1.5 px-2 text-center whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg font-mono text-[11px] font-bold <?= $badgeCls ?>"
                                  title="Sold: <?= $sold ?> | Available: <?= $avail ?> | Salable: <?= $bt['salable'] ?>">
                                <?= $sold ?> / <?= $avail ?>
                            </span>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function fcExportCsv() {
    const table = document.getElementById('fc-main-table');
    if (!table) return;
    const rows = Array.from(table.querySelectorAll('tr'));
    const csv = rows.map(tr => {
        return Array.from(tr.querySelectorAll('th, td')).map(cell => {
            const txt = (cell.innerText || '').replace(/\s+/g, ' ').trim().replace(/"/g, '""');
            return '"' + txt + '"';
        }).join(',');
    }).join('\n');
    const blob = new Blob(["\uFEFF" + csv], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'forecast_<?= esc($start_date) ?>_<?= $days ?>d.csv';
    a.click();
}
</script>
<?= $this->endSection() ?>
