<?= $this->extend('layouts/main') ?>

<?php
$fmtNum = static function ($val, int $dec = 0): string {
    $v = (float) $val;
    if (abs($v) < 0.0001) {
        return $dec > 0 ? number_format(0, $dec, '.', ',') : '0';
    }
    $s = number_format(abs($v), $dec, '.', ',');
    return $v < 0 ? '(' . $s . ')' : $s;
};

$renderStatRow = static function (string $label, string $key, array $t, array $m, array $y, array $lm, array $ly, int $dec = 0, bool $bold = false, int $indent = 0, string $bg = '') use ($fmtNum): string {
    $tVal  = (float) ($t[$key] ?? 0);
    $mVal  = (float) ($m[$key] ?? 0);
    $yVal  = (float) ($y[$key] ?? 0);
    $lmVal = (float) ($lm[$key] ?? 0);
    $lyVal = (float) ($ly[$key] ?? 0);

    // Budget/Forecast default 0 -> Variance = Actual - Budget
    $mBud  = 0.0;
    $mVar  = $mVal - $mBud;
    $yBud  = 0.0;
    $yVar  = $yVal - $yBud;

    $pad   = $indent === 1 ? 'pl-7' : 'pl-3';
    $fw    = $bold ? 'font-bold text-slate-900' : 'text-slate-700';

    return '<tr class="rs-row border-b border-slate-200/80 hover:bg-blue-50/40 ' . $bg . ' ' . $fw . '" data-label="' . esc(strtolower($label)) . '">'
        . '<td class="py-1.5 pr-3 ' . $pad . ' whitespace-nowrap">' . esc($label) . '</td>'
        . '<td class="py-1.5 px-2.5 text-right font-mono whitespace-nowrap bg-blue-50/30">' . $fmtNum($tVal, $dec) . '</td>'
        . '<td class="py-1.5 px-2.5 text-right font-mono whitespace-nowrap">' . $fmtNum($mVal, $dec) . '</td>'
        . '<td class="py-1.5 px-2.5 text-right font-mono text-slate-400 whitespace-nowrap">' . $fmtNum($mBud, $dec) . '</td>'
        . '<td class="py-1.5 px-2.5 text-right font-mono whitespace-nowrap ' . ($mVar < 0 ? 'text-rose-700' : '') . '">' . $fmtNum($mVar, $dec) . '</td>'
        . '<td class="py-1.5 px-2.5 text-right font-mono text-slate-400 whitespace-nowrap">' . $fmtNum(0, $dec) . '</td>'
        . '<td class="py-1.5 px-2.5 text-right font-mono whitespace-nowrap">' . $fmtNum($yVal, $dec) . '</td>'
        . '<td class="py-1.5 px-2.5 text-right font-mono text-slate-400 whitespace-nowrap">' . $fmtNum($yBud, $dec) . '</td>'
        . '<td class="py-1.5 px-2.5 text-right font-mono whitespace-nowrap ' . ($yVar < 0 ? 'text-rose-700' : '') . '">' . $fmtNum($yVar, $dec) . '</td>'
        . '<td class="py-1.5 px-2.5 text-right font-mono text-slate-400 whitespace-nowrap">' . $fmtNum(0, $dec) . '</td>'
        . '<td class="py-1.5 px-2.5 text-right font-mono text-slate-600 whitespace-nowrap bg-slate-50/60">' . $fmtNum($lmVal, $dec) . '</td>'
        . '<td class="py-1.5 px-2.5 text-right font-mono text-slate-600 whitespace-nowrap bg-slate-50/60">' . $fmtNum($lyVal, $dec) . '</td>'
        . '</tr>';
};
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-chart mr-2"></i><?= ld('App.rpt_room_stat_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-1.5 print:hidden">
        <a href="<?= base_url('reports/daily-flash?date=' . esc($date) . '&mode=' . esc($stat_mode ?? 'posted')) ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50">
            <i class="cil-spreadsheet mr-1"></i> Daily Flash (DRR)
        </a>
        <a href="<?= base_url('reports/manager-daily') ?>"
           class="bg-amber-50 border border-amber-200 text-amber-800 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-amber-100">
            <i class="cil-functions mr-1"></i> <?= ld('App.drr_setup_short') ?>
        </a>
        <a href="<?= base_url('reports/segment-production') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50">
            <i class="cil-chart-pie mr-1"></i> <?= ld('App.rpt_segment_short') ?>
        </a>
        <button type="button" onclick="copyStatTable('room-stat-table')"
                class="bg-white border border-slate-200 text-slate-700 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1">
            <i class="cil-copy"></i> Copy
        </button>
        <button type="button" onclick="window.print()"
                class="bg-pms-primary text-white px-3.5 py-1.5 rounded-xl font-bold text-xs hover:opacity-90 flex items-center gap-1">
            <i class="cil-print"></i> Print
        </button>
    </div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
    .rpt-grid th, .rpt-grid td { font-size: 11.5px; border-right: 1px solid #e2e8f0; }
    .rpt-grid th:last-child, .rpt-grid td:last-child { border-right: none; }
    @media print {
        header, aside, footer, .print\:hidden { display: none !important; }
        body, html, #app-shell, #pms-main { height: auto !important; overflow: visible !important; }
        .rpt-grid { font-size: 9.5px !important; }
    }
</style>

<!-- Toolbar -->
<div class="mb-3 bg-white border border-slate-200 rounded-xl px-3 py-2 flex flex-wrap items-center gap-2 text-xs shadow-sm print:hidden">
    <div class="relative w-48">
        <i class="cil-search absolute left-2.5 top-2 text-slate-400"></i>
        <input type="text" oninput="filterRsRows(this.value)" placeholder="Search metric..."
               class="w-full pl-8 pr-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-slate-50 focus:bg-white focus:outline-none focus:border-pms-primary">
    </div>

    <form method="get" action="<?= base_url('reports/room-statistics') ?>" class="flex items-center gap-1.5">
        <input type="hidden" name="mode" value="<?= esc($stat_mode ?? 'posted') ?>">
        <label class="font-bold text-slate-500 text-[11px] uppercase"><?= ld('App.date') ?>:</label>
        <input type="date" name="date" value="<?= esc($date) ?>" max="<?= esc($max_allowed_date ?? $date) ?>" onchange="this.form.submit()"
               class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs font-bold text-slate-800 bg-white">
        <span class="hidden sm:inline text-[11px] font-bold text-pms-primary px-2 py-1 rounded-lg bg-blue-50">
            <?= date('D, d M Y', strtotime($date)) ?>
        </span>
    </form>

    <div class="flex items-center gap-1 border-l border-slate-200 pl-2">
        <a href="<?= base_url('reports/room-statistics?date=' . esc($prev_date) . '&mode=' . esc($stat_mode ?? 'posted')) ?>"
           class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold hover:bg-slate-200">&lsaquo; Prior</a>
        <?php $rsTodayTarget = $report_today_date ?? $today_date; ?>
        <a href="<?= base_url('reports/room-statistics?date=' . esc($rsTodayTarget) . '&mode=' . esc($stat_mode ?? 'posted')) ?>"
           class="px-2.5 py-1.5 rounded-lg <?= $date === $rsTodayTarget ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' ?> font-bold"
           title="<?= date('d M Y', strtotime($rsTodayTarget)) ?>"><?= ld('App.today') ?></a>
        <?php if (! empty($can_next)): ?>
            <a href="<?= base_url('reports/room-statistics?date=' . esc($next_date) . '&mode=' . esc($stat_mode ?? 'posted')) ?>"
               class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold hover:bg-slate-200">Next &rsaquo;</a>
        <?php else: ?>
            <span class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-300 font-bold cursor-not-allowed"
                  title="<?= service('request')->getLocale() === 'id' ? 'Tanggal bisnis aktif belum ditutup Night Audit' : 'Active business date has not been closed by Night Audit' ?>">Next &rsaquo;</span>
        <?php endif; ?>
    </div>

    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5">
        <a href="<?= base_url('reports/room-statistics?mode=posted') ?>"
           class="px-2.5 py-1 rounded-md text-[11px] font-bold transition-colors <?= ($stat_mode ?? 'posted') === 'posted' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
            <?= esc(ld('App.drr_mode_posted')) ?>
        </a>
        <a href="<?= base_url('reports/room-statistics?date=' . esc($today_date) . '&mode=live') ?>"
           class="px-2.5 py-1 rounded-md text-[11px] font-bold transition-colors <?= ($stat_mode ?? 'posted') === 'live' ? 'bg-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
            <?= esc(ld('App.drr_mode_live')) ?>
        </a>
    </div>

    <div class="ml-auto flex items-center gap-2">
        <a href="<?= base_url('reports/room-statistics?date=' . esc($date) . '&mode=' . esc($stat_mode ?? 'posted')) ?>"
           class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 flex items-center gap-1">
            <i class="cil-reload"></i> Refresh
        </a>
    </div>
</div>

<?php $rsIsId = service('request')->getLocale() === 'id'; ?>
<?php if (($stat_mode ?? 'posted') === 'posted'): ?>
<div class="mb-3 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 text-xs flex flex-wrap items-center justify-between gap-2 print:hidden">
    <span>
        <i class="cil-info text-pms-primary mr-1"></i>
        <?= $rsIsId
            ? 'Mode <strong>Official</strong> hanya menampilkan tanggal yang sudah ditutup Night Audit (maks. <strong>' . date('d M Y', strtotime($max_allowed_date ?? $date)) . '</strong>; Biz Date aktif <strong>' . date('d M Y', strtotime($today_date)) . '</strong> belum ditutup).'
            : '<strong>Official</strong> mode only shows closed Night Audit dates (max <strong>' . date('d M Y', strtotime($max_allowed_date ?? $date)) . '</strong>; active Biz Date <strong>' . date('d M Y', strtotime($today_date)) . '</strong> is still open).' ?>
    </span>
    <a href="<?= base_url('reports/room-statistics?date=' . esc($today_date) . '&mode=live') ?>"
       class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 hover:bg-amber-100 font-bold text-[11px]">
        <?= $rsIsId ? 'Preview Live (' . date('d M', strtotime($today_date)) . ') →' : 'Live Preview (' . date('d M', strtotime($today_date)) . ') →' ?>
    </a>
</div>
<?php endif; ?>

<!-- Room Statistic Report Table -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-x-auto">
    <table id="room-stat-table" class="rpt-grid w-full text-left border-collapse min-w-[1120px]">
        <thead class="sticky top-0 z-10">
            <tr class="bg-slate-100 border-b border-slate-300 text-[11px] font-extrabold text-slate-700">
                <th class="py-1.5 px-3 w-64">Description</th>
                <th class="py-1.5 px-2 text-center bg-blue-50 text-blue-900 whitespace-nowrap">Today (<?= date('d M', strtotime($date)) ?>)</th>
                <th colspan="4" class="py-1.5 px-2 text-center bg-indigo-50/70 text-indigo-900">
                    Month To Date <span class="font-normal text-[10px] text-indigo-700">(<?= (int) ($mtd_stats['counted_days'] ?? 0) ?> <?= $rsIsId ? 'hari' : 'days' ?>)</span>
                </th>
                <th colspan="4" class="py-1.5 px-2 text-center bg-emerald-50/70 text-emerald-900">
                    Year To Date <span class="font-normal text-[10px] text-emerald-700">(<?= (int) ($ytd_stats['counted_days'] ?? 0) ?> <?= $rsIsId ? 'hari' : 'days' ?>)</span>
                </th>
                <th class="py-1.5 px-2 text-center bg-slate-100">Last Month</th>
                <th class="py-1.5 px-2 text-center bg-slate-100">Last Year</th>
            </tr>
            <tr class="bg-slate-50 border-b-2 border-slate-300 text-[10.5px] font-bold text-slate-600">
                <th class="py-1.5 px-3">Text</th>
                <th class="py-1.5 px-2.5 text-right bg-blue-50/40">Actual</th>
                <th class="py-1.5 px-2.5 text-right">Actual</th>
                <th class="py-1.5 px-2.5 text-right">Budget</th>
                <th class="py-1.5 px-2.5 text-right">Variance</th>
                <th class="py-1.5 px-2.5 text-right">Forecast</th>
                <th class="py-1.5 px-2.5 text-right">Actual</th>
                <th class="py-1.5 px-2.5 text-right">Budget</th>
                <th class="py-1.5 px-2.5 text-right">Variance</th>
                <th class="py-1.5 px-2.5 text-right">Forecast</th>
                <th class="py-1.5 px-2.5 text-right whitespace-nowrap"><?= esc($lm_label) ?></th>
                <th class="py-1.5 px-2.5 text-right whitespace-nowrap"><?= esc($ly_label) ?></th>
            </tr>
        </thead>
        <tbody>
            <?= $renderStatRow('Total Room Inventory', 'total_inventory', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, true, 0, 'bg-slate-50/80') ?>

            <?= $renderStatRow('Room Not Available for Sale', 'not_available', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, true, 0) ?>
            <?= $renderStatRow('Room Out of Inventory', 'ooi', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>
            <?= $renderStatRow('Room for Permanent House', 'house_use', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>

            <?= $renderStatRow('Room Available', 'room_available', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, true, 0, 'bg-blue-50/40') ?>
            <?= $renderStatRow('Room Sold', 'room_sold', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>
            <?= $renderStatRow('Occupancy %', 'occupancy_pct', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 2, false, 1) ?>
            <?= $renderStatRow('Complimentary Room Occupied', 'comp_occupied', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>
            <?= $renderStatRow('Room Occupied', 'room_occupied', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>

            <?= $renderStatRow('Vacant Room', 'vacant_room', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, true, 0, 'bg-slate-50/60') ?>
            <?= $renderStatRow('Room Out Of Order', 'ooo', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>
            <?= $renderStatRow('Room Unoccupied', 'unoccupied', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>

            <?= $renderStatRow('Total Guest', 'total_guest', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, true, 0) ?>

            <?= $renderStatRow('Cancellation', 'cancellation_tot', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, true, 0, 'bg-slate-50/60') ?>
            <?= $renderStatRow('No Show', 'no_show', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>
            <?= $renderStatRow('Cancelled Reservation', 'cancelled_res', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>
            <?= $renderStatRow('Cancelled Night', 'cancelled_nights', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>

            <?= $renderStatRow('Arrival', 'arrival_tot', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, true, 0, 'bg-slate-50/60') ?>
            <?= $renderStatRow('Reservation', 'arrival_res', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>
            <?= $renderStatRow('Walkin', 'arrival_walkin', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>

            <?= $renderStatRow('Today Departure', 'departure_tot', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, true, 0, 'bg-slate-50/60') ?>
            <?= $renderStatRow('Early Check Out', 'early_co', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>
            <?= $renderStatRow('Departure', 'departure', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 1) ?>

            <?= $renderStatRow('Day Use', 'day_use', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 0, false, 0) ?>
            <?= $renderStatRow('Average Length Of Stay', 'alos', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 2, true, 0) ?>
            <?= $renderStatRow('Total Room Revenue', 'room_revenue', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 2, true, 0, 'bg-blue-50/60 border-t-2 border-slate-300') ?>
            <?= $renderStatRow('Revenue per Available Rooms (RevPAR)', 'revpar', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 2, true, 0, 'bg-emerald-50/40') ?>
            <?= $renderStatRow('Average Daily Rate (ADR)', 'adr', $today_stats, $mtd_stats, $ytd_stats, $lm_stats, $ly_stats, 2, true, 0, 'bg-amber-50/40') ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function filterRsRows(q) {
    var term = (q || '').trim().toLowerCase();
    document.querySelectorAll('#room-stat-table tr.rs-row').forEach(function(tr) {
        if (!term) {
            tr.classList.remove('hidden');
            return;
        }
        var lbl = tr.getAttribute('data-label') || '';
        tr.classList.toggle('hidden', !lbl.includes(term));
    });
}

function copyStatTable(tableId) {
    var tbl = document.getElementById(tableId);
    if (!tbl) return;
    var lines = [];
    tbl.querySelectorAll('tr').forEach(function(tr) {
        if (tr.classList.contains('hidden')) return;
        var cells = [];
        tr.querySelectorAll('th, td').forEach(function(td) {
            cells.push(td.innerText.replace(/\s+/g, ' ').trim());
        });
        lines.push(cells.join('\t'));
    });
    navigator.clipboard.writeText(lines.join('\n')).then(function() {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: '<?= esc(ld('App.rpt_copied_ok'), 'js') ?>', showConfirmButton: false, timer: 1800 });
        }
    });
}
</script>
<?= $this->endSection() ?>
