<?= $this->extend('layouts/main') ?>

<?php
$fmtRp  = static fn(float $v): string => 'Rp ' . number_format($v, 0, ',', '.');
$fmtNum = static fn($v, int $d = 1): string => number_format((float) $v, $d, ',', '.');

$idxBadge = static function (float $idx): string {
    if ($idx <= 0) {
        return 'bg-slate-100 text-slate-500';
    }
    if ($idx >= 105) {
        return 'bg-emerald-100 text-emerald-700';
    }
    if ($idx >= 95) {
        return 'bg-blue-100 text-blue-700';
    }
    return 'bg-rose-100 text-rose-700';
};
?>

<?= $this->section('title') ?>Competitor Analysis<?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-balance-scale mr-2 text-blue-600"></i>Competitor Analysis (CompSet)<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-1.5 print:hidden">
    <button type="button" onclick="caOpenCompModal()"
            class="bg-blue-600 text-white px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-blue-700 inline-flex items-center gap-1.5 shadow-sm">
        <i class="fa-solid fa-plus"></i> Tambah Kompetitor
    </button>
    <a href="<?= base_url('reports/seven-days-forecast?start_date=' . esc($survey_date)) ?>"
       class="bg-white border border-slate-200 text-slate-700 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50 inline-flex items-center gap-1.5">
        <i class="cil-chart-line text-indigo-600"></i> 7 Days Forecast
    </a>
    <a href="<?= base_url('front-office/room-inventory?start_date=' . esc($survey_date)) ?>"
       class="bg-white border border-slate-200 text-slate-700 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50 inline-flex items-center gap-1.5">
        <i class="cil-grid text-emerald-600"></i> Room Inventory
    </a>
    <button type="button" onclick="caExportCsv()"
            class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-emerald-100 inline-flex items-center gap-1.5">
        <i class="fa-solid fa-file-csv"></i> Export CSV
    </button>
    <button type="button" onclick="window.print()"
            class="bg-slate-800 text-white px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-900 inline-flex items-center gap-1.5">
        <i class="cil-print"></i> Print
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">

    <?php if (session()->getFlashdata('success')): ?>
    <div class="px-4 py-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
        <i class="fa-solid fa-circle-check text-emerald-600"></i> <?= esc(session()->getFlashdata('success')) ?>
    </div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('error')): ?>
    <div class="px-4 py-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center gap-2">
        <i class="fa-solid fa-circle-exclamation text-rose-600"></i> <?= esc(session()->getFlashdata('error')) ?>
    </div>
    <?php endif; ?>

    <!-- Date Bar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-3.5 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= base_url('reports/competitor-analysis?date=' . esc($prev_date)) ?>"
               class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold">
                <i class="fa-solid fa-chevron-left mr-1"></i> Prev
            </a>
            <form method="get" action="<?= base_url('reports/competitor-analysis') ?>" class="flex items-center gap-2">
                <input type="date" name="date" value="<?= esc($survey_date) ?>" onchange="this.form.submit()"
                       class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700">
                    Tampilkan
                </button>
            </form>
            <a href="<?= base_url('reports/competitor-analysis?date=' . esc($next_date)) ?>"
               class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold">
                Next <i class="fa-solid fa-chevron-right ml-1"></i>
            </a>
            <a href="<?= base_url('reports/competitor-analysis?date=' . esc($today_date)) ?>"
               class="px-2.5 py-1.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-700 hover:bg-sky-100 text-xs font-bold">
                Today (<?= date('d M', strtotime($today_date)) ?>)
            </a>
        </div>
        <div class="text-xs text-slate-500 font-medium">
            Tanggal Survei: <span class="font-bold text-slate-800"><?= date('d M Y', strtotime($survey_date)) ?></span>
            <span class="ml-2 px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold text-[11px]">
                <?= count($competitors) ?> Hotel Kompetitor
            </span>
        </div>
    </div>

    <!-- CompSet Benchmark KPI Cards (MPI / ARI / RGI) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Occupancy vs CompSet</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $idxBadge($compset_avg['mpi']) ?>">
                    MPI: <?= $fmtNum($compset_avg['mpi'], 1) ?>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-2xl font-black text-blue-600"><?= $fmtNum($our_metrics['occ_pct'], 1) ?>%</span>
                <span class="text-xs text-slate-400 font-semibold">vs <?= $fmtNum($compset_avg['occ_pct'], 1) ?>%</span>
            </div>
            <div class="mt-1 text-[11px] text-slate-500">Market Penetration Index (100 = Fair Share)</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">ADR vs CompSet</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $idxBadge($compset_avg['ari']) ?>">
                    ARI: <?= $fmtNum($compset_avg['ari'], 1) ?>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl font-black text-indigo-600"><?= $fmtRp($our_metrics['adr']) ?></span>
            </div>
            <div class="mt-1 text-[11px] text-slate-500">CompSet Avg: <?= $fmtRp($compset_avg['adr']) ?></div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">RevPAR vs CompSet</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $idxBadge($compset_avg['rgi']) ?>">
                    RGI: <?= $fmtNum($compset_avg['rgi'], 1) ?>
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-2">
                <span class="text-xl font-black text-violet-600"><?= $fmtRp($our_metrics['revpar']) ?></span>
            </div>
            <div class="mt-1 text-[11px] text-slate-500">CompSet Avg: <?= $fmtRp($compset_avg['revpar']) ?></div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Our BAR Rate vs CompSet</span>
                <?php
                $barDiff = $compset_avg['bar_rate'] > 0 ? ($our_metrics['bar_rate'] - $compset_avg['bar_rate']) : 0;
                ?>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $barDiff > 0 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' ?>">
                    <?= $compset_avg['bar_rate'] > 0 ? ($barDiff >= 0 ? 'Lebih Tinggi' : 'Lebih Kompetitif') : 'Belum Ada Data' ?>
                </span>
            </div>
            <div class="mt-2 text-xl font-black text-slate-800"><?= $fmtRp($our_metrics['bar_rate']) ?></div>
            <div class="mt-1 text-[11px] text-slate-500">CompSet BAR Avg: <?= $fmtRp($compset_avg['bar_rate']) ?></div>
        </div>
    </div>

    <!-- Visual Comparison Chart (BAR & Occupancy) -->
    <?php
    $maxBarRate = max(1, (float) $our_metrics['bar_rate']);
    foreach ($comp_rows as $cr) {
        if ($cr['published_rate'] > $maxBarRate) {
            $maxBarRate = (float) $cr['published_rate'];
        }
    }
    ?>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
            <h3 class="text-sm font-extrabold text-slate-800 mb-3 flex items-center gap-2">
                <i class="fa-solid fa-tags text-blue-600"></i> Perbandingan Published / BAR Rate
            </h3>
            <div class="space-y-2.5 text-xs">
                <div>
                    <div class="flex justify-between font-bold text-blue-700 mb-1">
                        <span><?= esc($hotel_name) ?> (Kita)</span>
                        <span class="font-mono"><?= $fmtRp($our_metrics['bar_rate']) ?></span>
                    </div>
                    <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full bg-blue-600 rounded-full" style="width: <?= min(100, round(($our_metrics['bar_rate'] / $maxBarRate) * 100, 1)) ?>%"></div>
                    </div>
                </div>
                <?php foreach ($comp_rows as $cr): $c = $cr['competitor']; ?>
                <div>
                    <div class="flex justify-between font-semibold text-slate-700 mb-1">
                        <span><?= esc($c['name']) ?> <span class="text-[10px] text-amber-500"><?= str_repeat('★', (int) $c['star_rating']) ?></span></span>
                        <span class="font-mono"><?= $cr['published_rate'] > 0 ? $fmtRp($cr['published_rate']) : '<span class="text-slate-400">Belum diinput</span>' ?></span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full bg-indigo-400 rounded-full" style="width: <?= min(100, round(($cr['published_rate'] / $maxBarRate) * 100, 1)) ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4">
            <h3 class="text-sm font-extrabold text-slate-800 mb-3 flex items-center gap-2">
                <i class="fa-solid fa-bed text-emerald-600"></i> Perbandingan Occupancy (%)
            </h3>
            <div class="space-y-2.5 text-xs">
                <div>
                    <div class="flex justify-between font-bold text-emerald-700 mb-1">
                        <span><?= esc($hotel_name) ?> (Kita)</span>
                        <span class="font-mono"><?= $fmtNum($our_metrics['occ_pct'], 1) ?>% (<?= $our_metrics['sold'] ?>/<?= $our_metrics['salable'] ?>)</span>
                    </div>
                    <div class="w-full h-3 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full bg-emerald-600 rounded-full" style="width: <?= min(100, $our_metrics['occ_pct']) ?>%"></div>
                    </div>
                </div>
                <?php foreach ($comp_rows as $cr): $c = $cr['competitor']; ?>
                <div>
                    <div class="flex justify-between font-semibold text-slate-700 mb-1">
                        <span><?= esc($c['name']) ?></span>
                        <span class="font-mono"><?= $cr['has_rate'] ? $fmtNum($cr['occ_pct'], 1) . '%' : '<span class="text-slate-400">-</span>' ?></span>
                    </div>
                    <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                        <div class="h-full bg-sky-400 rounded-full" style="width: <?= min(100, $cr['occ_pct']) ?>%"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Main CompSet Comparison Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-sm font-extrabold text-slate-800">Tabel Analisa Kompetitor — <?= date('d M Y', strtotime($survey_date)) ?></h3>
            <span class="text-[11px] text-slate-500">Klik tombol <b>Input Rate</b> pada baris kompetitor untuk mengisi/memperbarui survei harian</span>
        </div>
        <div class="overflow-x-auto">
            <table id="ca-main-table" class="w-full text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 border-b border-slate-200 text-[11px] uppercase tracking-wider">
                        <th class="py-2.5 px-3 text-left font-bold">Hotel</th>
                        <th class="py-2.5 px-2 text-center font-bold">Bintang</th>
                        <th class="py-2.5 px-2 text-right font-bold">Kamar</th>
                        <th class="py-2.5 px-2 text-right font-bold">Occ %</th>
                        <th class="py-2.5 px-3 text-right font-bold">BAR / Published</th>
                        <th class="py-2.5 px-3 text-right font-bold">OTA Rate</th>
                        <th class="py-2.5 px-3 text-right font-bold">Corp Rate</th>
                        <th class="py-2.5 px-3 text-right font-bold">ADR</th>
                        <th class="py-2.5 px-3 text-right font-bold">RevPAR</th>
                        <th class="py-2.5 px-3 text-right font-bold">Selisih vs Kita</th>
                        <th class="py-2.5 px-2 text-left font-bold">Sumber</th>
                        <th class="py-2.5 px-3 text-right font-bold print:hidden">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <!-- Our Hotel Row -->
                    <tr class="bg-blue-50/70 font-bold text-slate-900">
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="px-1.5 py-0.5 rounded bg-blue-600 text-white text-[9px] font-black uppercase mr-1.5">KITA</span>
                            <?= esc($hotel_name) ?>
                        </td>
                        <td class="py-2.5 px-2 text-center text-amber-500">-</td>
                        <td class="py-2.5 px-2 text-right font-mono"><?= $our_metrics['salable'] ?></td>
                        <td class="py-2.5 px-2 text-right font-mono text-blue-700"><?= $fmtNum($our_metrics['occ_pct'], 1) ?>%</td>
                        <td class="py-2.5 px-3 text-right font-mono"><?= $fmtRp($our_metrics['bar_rate']) ?></td>
                        <td class="py-2.5 px-3 text-right font-mono text-slate-400">-</td>
                        <td class="py-2.5 px-3 text-right font-mono text-slate-400">-</td>
                        <td class="py-2.5 px-3 text-right font-mono text-indigo-700"><?= $fmtRp($our_metrics['adr']) ?></td>
                        <td class="py-2.5 px-3 text-right font-mono text-violet-700"><?= $fmtRp($our_metrics['revpar']) ?></td>
                        <td class="py-2.5 px-3 text-right font-mono text-slate-400">Baseline</td>
                        <td class="py-2.5 px-2 text-left text-[11px] text-blue-700">Live PMS</td>
                        <td class="py-2.5 px-3 text-right print:hidden">-</td>
                    </tr>

                    <?php if (empty($comp_rows)): ?>
                    <tr>
                        <td colspan="12" class="py-8 text-center text-slate-400">
                            Belum ada hotel kompetitor. Klik <b>+ Tambah Kompetitor</b> di kanan atas untuk memulai.
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($comp_rows as $cr):
                        $c = $cr['competitor'];
                        $gap = (float) $cr['rate_gap'];
                        $cJson = htmlspecialchars(json_encode([
                            'id' => (int) $c['id'],
                            'name' => $c['name'],
                            'star_rating' => (int) $c['star_rating'],
                            'total_rooms' => (int) $c['total_rooms'],
                            'distance_km' => (float) $c['distance_km'],
                            'location' => $c['location'] ?? '',
                            'category' => $c['category'] ?? 'Direct',
                            'notes' => $c['notes'] ?? '',
                            'is_active' => (int) $c['is_active'],
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                        $rJson = htmlspecialchars(json_encode([
                            'competitor_id' => (int) $c['id'],
                            'name' => $c['name'],
                            'occ_pct' => $cr['occ_pct'],
                            'published_rate' => $cr['published_rate'],
                            'ota_rate' => $cr['ota_rate'],
                            'corp_rate' => $cr['corp_rate'],
                            'adr' => $cr['adr'],
                            'source' => $cr['source'] === '-' ? 'OTA Check' : $cr['source'],
                            'notes' => $cr['notes'],
                        ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <div class="font-bold text-slate-800"><?= esc($c['name']) ?></div>
                            <div class="text-[10px] text-slate-400">
                                <?= esc($c['category']) ?> &bull; <?= number_format((float) $c['distance_km'], 1) ?> km
                                <?= ! empty($c['location']) ? ' &bull; ' . esc($c['location']) : '' ?>
                            </div>
                        </td>
                        <td class="py-2.5 px-2 text-center text-amber-500 whitespace-nowrap"><?= str_repeat('★', (int) $c['star_rating']) ?></td>
                        <td class="py-2.5 px-2 text-right font-mono text-slate-600"><?= (int) $c['total_rooms'] ?></td>
                        <td class="py-2.5 px-2 text-right font-mono font-bold"><?= $cr['has_rate'] ? $fmtNum($cr['occ_pct'], 1) . '%' : '-' ?></td>
                        <td class="py-2.5 px-3 text-right font-mono font-bold text-slate-800"><?= $cr['published_rate'] > 0 ? $fmtRp($cr['published_rate']) : '-' ?></td>
                        <td class="py-2.5 px-3 text-right font-mono text-slate-600"><?= $cr['ota_rate'] > 0 ? $fmtRp($cr['ota_rate']) : '-' ?></td>
                        <td class="py-2.5 px-3 text-right font-mono text-slate-600"><?= $cr['corp_rate'] > 0 ? $fmtRp($cr['corp_rate']) : '-' ?></td>
                        <td class="py-2.5 px-3 text-right font-mono text-indigo-700"><?= $cr['adr'] > 0 ? $fmtRp($cr['adr']) : '-' ?></td>
                        <td class="py-2.5 px-3 text-right font-mono text-violet-700"><?= $cr['revpar'] > 0 ? $fmtRp($cr['revpar']) : '-' ?></td>
                        <td class="py-2.5 px-3 text-right font-mono font-bold <?= $gap > 0 ? 'text-amber-600' : ($gap < 0 ? 'text-emerald-600' : 'text-slate-400') ?>">
                            <?php if ($cr['published_rate'] > 0): ?>
                                <?= $gap >= 0 ? '+' : '-' ?><?= $fmtRp(abs($gap)) ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-2 text-left text-[11px] text-slate-500 whitespace-nowrap"><?= esc($cr['source']) ?></td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap print:hidden">
                            <div class="inline-flex items-center gap-1">
                                <button type="button" onclick='caOpenRateModal(<?= $rJson ?>)'
                                        class="px-2 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-[11px]">
                                    <i class="fa-solid fa-pen-to-square"></i> Input Rate
                                </button>
                                <button type="button" onclick='caOpenCompModal(<?= $cJson ?>)'
                                        class="p-1.5 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200" title="Edit Hotel">
                                    <i class="fa-solid fa-gear text-[11px]"></i>
                                </button>
                                <form method="post" action="<?= base_url('reports/competitor-analysis/delete-competitor/' . (int) $c['id']) ?>"
                                      onsubmit="return confirm('Hapus kompetitor <?= esc($c['name'], 'js') ?>?')" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="p-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100" title="Hapus">
                                        <i class="fa-solid fa-trash text-[11px]"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="bg-slate-100 border-t-2 border-slate-300 font-extrabold text-slate-800">
                        <td class="py-2.5 px-3" colspan="3">RATA-RATA COMPSET</td>
                        <td class="py-2.5 px-2 text-right font-mono"><?= $fmtNum($compset_avg['occ_pct'], 1) ?>%</td>
                        <td class="py-2.5 px-3 text-right font-mono"><?= $fmtRp($compset_avg['bar_rate']) ?></td>
                        <td class="py-2.5 px-3 text-right" colspan="2">-</td>
                        <td class="py-2.5 px-3 text-right font-mono text-indigo-700"><?= $fmtRp($compset_avg['adr']) ?></td>
                        <td class="py-2.5 px-3 text-right font-mono text-violet-700"><?= $fmtRp($compset_avg['revpar']) ?></td>
                        <td class="py-2.5 px-3 text-right" colspan="3"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- 7-Day CompSet Rate Trend -->
    <?php if (! empty($competitors)): ?>
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-800">Tren BAR Rate Kompetitor 7 Hari (<?= date('d M', strtotime($survey_date)) ?> &ndash; <?= date('d M', strtotime(end($trend_dates))) ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 border-b border-slate-200 text-[11px]">
                        <th class="py-2 px-3 text-left font-bold">Hotel Kompetitor</th>
                        <?php foreach ($trend_dates as $td): ?>
                        <th class="py-2 px-2.5 text-right font-bold whitespace-nowrap <?= $td === $survey_date ? 'bg-blue-50 text-blue-700' : '' ?>">
                            <?= date('d/m', strtotime($td)) ?>
                        </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr class="bg-blue-50/40 font-bold text-blue-800">
                        <td class="py-2 px-3"><?= esc($hotel_name) ?> (BAR Avg)</td>
                        <?php foreach ($trend_dates as $td): ?>
                        <td class="py-2 px-2.5 text-right font-mono"><?= $fmtRp($our_metrics['bar_rate']) ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <?php foreach ($competitors as $c): $cId = (int) $c['id']; ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2 px-3 font-semibold text-slate-800"><?= esc($c['name']) ?></td>
                        <?php foreach ($trend_dates as $td):
                            $tr = $trend_rates[$cId][$td] ?? null;
                            $pub = $tr ? (float) $tr['published_rate'] : 0;
                        ?>
                        <td class="py-2 px-2.5 text-right font-mono <?= $td === $survey_date ? 'bg-blue-50/30 font-bold' : '' ?>">
                            <?= $pub > 0 ? $fmtRp($pub) : '<span class="text-slate-300">-</span>' ?>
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

<!-- Modal: Add / Edit Competitor -->
<div id="ca-comp-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h4 id="ca-comp-modal-title" class="text-sm font-extrabold text-slate-800">Tambah Hotel Kompetitor</h4>
            <button type="button" onclick="caCloseCompModal()" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-500 flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('reports/competitor-analysis/save-competitor') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="ca-comp-id" value="0">
            <input type="hidden" name="survey_date" value="<?= esc($survey_date) ?>">
            <div>
                <label class="block font-bold text-slate-600 mb-1">Nama Hotel Kompetitor *</label>
                <input type="text" name="name" id="ca-comp-name" required placeholder="Contoh: Hotel Santika Premiere"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:ring-2 focus:ring-blue-500 focus:outline-none">
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Bintang</label>
                    <select name="star_rating" id="ca-comp-star" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        <option value="5">5 Bintang</option>
                        <option value="4">4 Bintang</option>
                        <option value="3" selected>3 Bintang</option>
                        <option value="2">2 Bintang</option>
                        <option value="1">1 Bintang</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Jumlah Kamar</label>
                    <input type="number" name="total_rooms" id="ca-comp-rooms" value="80" min="1"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Jarak (km)</label>
                    <input type="number" step="0.1" name="distance_km" id="ca-comp-dist" value="1.0" min="0"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Kategori</label>
                    <select name="category" id="ca-comp-cat" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        <option value="Direct">Direct Competitor</option>
                        <option value="Secondary">Secondary Competitor</option>
                        <option value="Luxury">Luxury Benchmark</option>
                        <option value="Budget">Budget Benchmark</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Lokasi / Area</label>
                    <input type="text" name="location" id="ca-comp-loc" placeholder="Area pusat kota"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Catatan</label>
                <input type="text" name="notes" id="ca-comp-notes" placeholder="Catatan segmen / fasilitas unggulan"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="caCloseCompModal()" class="px-4 py-2 rounded-xl border border-slate-200 font-bold text-slate-600 hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white font-bold hover:bg-blue-700">Simpan Kompetitor</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Input Daily Rate & Occupancy -->
<div id="ca-rate-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h4 id="ca-rate-modal-title" class="text-sm font-extrabold text-slate-800">Input Rate &amp; Okupansi</h4>
                <p class="text-[11px] text-slate-500">Tanggal Survei: <?= date('d M Y', strtotime($survey_date)) ?></p>
            </div>
            <button type="button" onclick="caCloseRateModal()" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-500 flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('reports/competitor-analysis/save-rate') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="competitor_id" id="ca-rate-comp-id">
            <input type="hidden" name="survey_date" value="<?= esc($survey_date) ?>">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Occupancy (%)</label>
                    <input type="number" step="0.1" min="0" max="100" name="occ_pct" id="ca-rate-occ"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Sumber Data</label>
                    <select name="source" id="ca-rate-source" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-white">
                        <option value="Traveloka">Traveloka</option>
                        <option value="Booking.com">Booking.com</option>
                        <option value="Agoda">Agoda</option>
                        <option value="OTA Check">OTA Check</option>
                        <option value="Direct Call">Direct Call</option>
                        <option value="STR / Market Share">STR / Market Share</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">BAR / Published Rate (Rp)</label>
                    <input type="number" min="0" step="1000" name="published_rate" id="ca-rate-pub" required
                           class="w-full px-3 py-2 rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">OTA Lowest Rate (Rp)</label>
                    <input type="number" min="0" step="1000" name="ota_rate" id="ca-rate-ota"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Corporate Rate (Rp)</label>
                    <input type="number" min="0" step="1000" name="corp_rate" id="ca-rate-corp"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Estimasi ADR (Rp, opsional)</label>
                    <input type="number" min="0" step="1000" name="adr" id="ca-rate-adr" placeholder="Otomatis ikut BAR jika 0"
                           class="w-full px-3 py-2 rounded-xl border border-slate-200">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Catatan Survei</label>
                <input type="text" name="notes" id="ca-rate-notes" placeholder="Contoh: Promo weekend / include breakfast"
                       class="w-full px-3 py-2 rounded-xl border border-slate-200">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="caCloseRateModal()" class="px-4 py-2 rounded-xl border border-slate-200 font-bold text-slate-600 hover:bg-slate-50">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-blue-600 text-white font-bold hover:bg-blue-700">Simpan Data Rate</button>
            </div>
        </form>
    </div>
</div>

<script>
function caOpenCompModal(data = null) {
    document.getElementById('ca-comp-modal-title').textContent = data ? 'Edit Hotel Kompetitor' : 'Tambah Hotel Kompetitor';
    document.getElementById('ca-comp-id').value    = data ? data.id : 0;
    document.getElementById('ca-comp-name').value  = data ? data.name : '';
    document.getElementById('ca-comp-star').value  = data ? data.star_rating : 3;
    document.getElementById('ca-comp-rooms').value = data ? data.total_rooms : 80;
    document.getElementById('ca-comp-dist').value  = data ? data.distance_km : 1.0;
    document.getElementById('ca-comp-cat').value   = data ? data.category : 'Direct';
    document.getElementById('ca-comp-loc').value   = data ? data.location : '';
    document.getElementById('ca-comp-notes').value = data ? data.notes : '';
    document.getElementById('ca-comp-modal').classList.remove('hidden');
}
function caCloseCompModal() {
    document.getElementById('ca-comp-modal').classList.add('hidden');
}

function caOpenRateModal(data) {
    document.getElementById('ca-rate-modal-title').textContent = 'Input Rate & Okupansi — ' + data.name;
    document.getElementById('ca-rate-comp-id').value = data.competitor_id;
    document.getElementById('ca-rate-occ').value     = data.occ_pct || 0;
    document.getElementById('ca-rate-pub').value     = data.published_rate || 0;
    document.getElementById('ca-rate-ota').value     = data.ota_rate || 0;
    document.getElementById('ca-rate-corp').value    = data.corp_rate || 0;
    document.getElementById('ca-rate-adr').value     = data.adr || 0;
    document.getElementById('ca-rate-source').value  = data.source || 'OTA Check';
    document.getElementById('ca-rate-notes').value   = data.notes || '';
    document.getElementById('ca-rate-modal').classList.remove('hidden');
}
function caCloseRateModal() {
    document.getElementById('ca-rate-modal').classList.add('hidden');
}

function caExportCsv() {
    const table = document.getElementById('ca-main-table');
    if (!table) return;
    const csv = Array.from(table.querySelectorAll('tr')).map(tr => {
        return Array.from(tr.querySelectorAll('th, td')).slice(0, -1).map(cell => {
            const txt = (cell.innerText || '').replace(/\s+/g, ' ').trim().replace(/"/g, '""');
            return '"' + txt + '"';
        }).join(',');
    }).join('\n');
    const blob = new Blob(["\uFEFF" + csv], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'competitor_analysis_<?= esc($survey_date) ?>.csv';
    a.click();
}
</script>
<?= $this->endSection() ?>
