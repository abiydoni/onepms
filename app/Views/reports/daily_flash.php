<?= $this->extend('layouts/main') ?>

<?php
$fmtDrr = static function (float $val): string {
    $val = round($val, 2);
    if (abs($val) < 0.005) {
        return '0';
    }
    $abs = number_format(abs($val), 2, '.', ',');
    return $val < 0 ? '(' . $abs . ')' : $abs;
};

$hlBgMap = [
    'slate'  => 'bg-slate-50/90',
    'blue'   => 'bg-blue-50/60 border-t border-slate-300',
    'indigo' => 'bg-indigo-50/70 border-t-2 border-slate-300',
    'yellow' => 'bg-yellow-200/90',
];
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-spreadsheet mr-2"></i><?= ld('App.rpt_drr_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-1.5 print:hidden">
        <a href="<?= base_url('reports/manager-daily') ?>"
           class="bg-amber-50 border border-amber-200 text-amber-800 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-amber-100 flex items-center gap-1">
            <i class="cil-functions"></i> <?= ld('App.drr_setup_short') ?>
        </a>
        <a href="<?= base_url('dashboard/room-statistics?date=' . esc($date)) ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50">
            <i class="cil-chart mr-1"></i> <?= ld('App.rpt_room_stat_short') ?>
        </a>
        <a href="<?= base_url('reports/segment-production') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50">
            <i class="cil-chart-pie mr-1"></i> <?= ld('App.rpt_segment_short') ?>
        </a>
        <button type="button" onclick="copyReportTable('drr-table')"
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
        .rpt-grid { font-size: 10px !important; }
    }
</style>

<!-- VHP-Style Date & Action Toolbar -->
<div class="mb-3 bg-white border border-slate-200 rounded-xl px-3 py-2 flex flex-wrap items-center gap-2 text-xs shadow-sm print:hidden">
    <div class="relative w-48">
        <i class="cil-search absolute left-2.5 top-2 text-slate-400"></i>
        <input type="text" id="drr-search" oninput="filterDrrRows(this.value)" placeholder="Search transaction..."
               class="w-full pl-8 pr-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-slate-50 focus:bg-white focus:outline-none focus:border-pms-primary">
    </div>

    <form method="get" action="<?= base_url('reports/daily-flash') ?>" class="flex items-center gap-1.5">
        <input type="hidden" name="mode" value="<?= esc($drr_mode ?? 'posted') ?>">
        <label class="font-bold text-slate-500 text-[11px] uppercase"><?= ld('App.date') ?>:</label>
        <input type="date" name="date" value="<?= esc($date) ?>" onchange="this.form.submit()"
               class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs font-bold text-slate-800 bg-white">
        <span class="hidden sm:inline text-[11px] font-bold text-pms-primary px-2 py-1 rounded-lg bg-blue-50">
            <?= date('D, d M Y', strtotime($date)) ?>
        </span>
    </form>

    <div class="flex items-center gap-1 border-l border-slate-200 pl-2">
        <a href="<?= base_url('reports/daily-flash?date=' . esc($prev_date) . '&mode=' . esc($drr_mode ?? 'posted')) ?>"
           class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold hover:bg-slate-200">&lsaquo; Prior</a>
        <a href="<?= base_url('reports/daily-flash?date=' . esc($today_date) . '&mode=' . esc($drr_mode ?? 'posted')) ?>"
           class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 font-bold hover:bg-blue-100"><?= ld('App.today') ?></a>
        <a href="<?= base_url('reports/daily-flash?date=' . esc($next_date) . '&mode=' . esc($drr_mode ?? 'posted')) ?>"
           class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold hover:bg-slate-200">Next &rsaquo;</a>
    </div>

    <!-- Revenue Recognition Mode Toggle: Posted (Official) vs Live (+ Draft Temporary Journals) -->
    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5">
        <a href="<?= base_url('reports/daily-flash?date=' . esc($date) . '&mode=posted') ?>"
           class="px-2.5 py-1 rounded-md text-[11px] font-bold transition-colors <?= ($drr_mode ?? 'posted') === 'posted' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
            <?= esc(ld('App.drr_mode_posted')) ?>
        </a>
        <a href="<?= base_url('reports/daily-flash?date=' . esc($date) . '&mode=live') ?>"
           class="px-2.5 py-1 rounded-md text-[11px] font-bold transition-colors <?= ($drr_mode ?? 'posted') === 'live' ? 'bg-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
            <?= esc(ld('App.drr_mode_live')) ?>
            <?php if (! empty($draft_journal_count)): ?>
                <span class="ml-1 px-1.5 py-0.2 rounded-full text-[9.5px] <?= ($drr_mode ?? 'posted') === 'live' ? 'bg-white/25 text-white' : 'bg-amber-100 text-amber-800' ?>"><?= (int) $draft_journal_count ?></span>
            <?php endif; ?>
        </a>
    </div>

    <div class="flex items-center gap-1.5 ml-auto">
        <a href="<?= base_url('reports/daily-flash?date=' . esc($date) . '&mode=' . esc($drr_mode ?? 'posted')) ?>"
           class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 flex items-center gap-1">
            <i class="cil-reload"></i> Refresh
        </a>
        <?php if (! empty($is_superadmin) || ! empty($authorized_routes['accounting/audit'])): ?>
        <a href="<?= base_url('accounting/audit') ?>"
           class="px-2.5 py-1.5 rounded-lg border border-amber-200 bg-amber-50 text-amber-800 font-bold hover:bg-amber-100 flex items-center gap-1">
            <i class="cil-lightbulb"></i> G/L
        </a>
        <?php endif; ?>
    </div>
</div>

<?php if (! empty($draft_journal_count)): ?>
<div class="mb-3 px-3.5 py-2 rounded-xl border text-xs flex flex-wrap items-center justify-between gap-2 print:hidden <?= ($drr_mode ?? 'posted') === 'live' ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-blue-50 border-blue-200 text-blue-900' ?>">
    <span class="font-semibold">
        <i class="cil-info mr-1"></i>
        <?= ($drr_mode ?? 'posted') === 'live'
            ? esc(str_replace('{count}', (string) $draft_journal_count, ld('App.drr_draft_banner_live')))
            : esc(str_replace('{count}', (string) $draft_journal_count, ld('App.drr_draft_banner_posted'))) ?>
    </span>
    <?php if (! empty($is_superadmin) || ! empty($authorized_routes['accounting/audit'])): ?>
        <a href="<?= base_url('accounting/audit') ?>" class="font-extrabold underline whitespace-nowrap">
            <?= esc(ld('App.na_run_title')) ?> &rarr;
        </a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Print Title Header -->
<div class="hidden print:block mb-3 border-b border-slate-400 pb-2">
    <h1 class="text-base font-black text-slate-900"><?= esc(ld('App.rpt_drr_title')) ?></h1>
    <p class="text-xs text-slate-600">Date: <?= date('D, d M Y', strtotime($date)) ?></p>
</div>

<!-- Dynamic DRR Table Driven by pms_drr_items -->
<div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-x-auto">
    <table id="drr-table" class="rpt-grid w-full text-left border-collapse min-w-[960px]">
        <thead class="sticky top-0 z-10">
            <tr class="bg-slate-100 border-b border-slate-300 text-[11px] font-extrabold text-slate-700">
                <th class="py-1.5 px-3 w-72">Transaction</th>
                <th colspan="3" class="py-1.5 px-2 text-center bg-blue-50/70 text-blue-900">Actual</th>
                <th colspan="2" class="py-1.5 px-2 text-center bg-slate-100">Budget</th>
                <th colspan="2" class="py-1.5 px-2 text-center bg-slate-50">Forecast</th>
            </tr>
            <tr class="bg-slate-50 border-b-2 border-slate-300 text-[10.5px] font-bold text-slate-600">
                <th class="py-1.5 px-3">Description</th>
                <th class="py-1.5 px-2.5 text-right w-28">Today</th>
                <th class="py-1.5 px-2.5 text-right w-32">MTD</th>
                <th class="py-1.5 px-2.5 text-right w-36">YTD</th>
                <th class="py-1.5 px-2.5 text-right w-28">MTD</th>
                <th class="py-1.5 px-2.5 text-right w-32">YTD</th>
                <th class="py-1.5 px-2.5 text-right w-24">MTD</th>
                <th class="py-1.5 px-2.5 text-right w-24">YTD</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($drr_rows as $row):
                $indent = (int) ($row['indent_level'] ?? 0);
                $pad    = $indent === 2 ? 'pl-10' : ($indent === 1 ? 'pl-6' : 'pl-3');
                $hl     = (string) ($row['highlight_color'] ?? '');
                $bgCls  = $hlBgMap[$hl] ?? '';
                $isYel  = ($hl === 'yellow');
                $fwCls  = ! empty($row['is_bold']) ? 'font-bold text-slate-900' : 'text-slate-700';
                $c      = $row['calc'] ?? [];
                $tip    = ! empty($row['formula']) ? ('Formula: = ' . $row['formula']) : (! empty($row['source_codes']) ? ($row['source_type'] . ': ' . $row['source_codes']) : '');
            ?>
                <?php if ($row['row_type'] === 'HEADER'): ?>
                    <tr class="border-b border-slate-200 <?= $bgCls ?: 'bg-white' ?>">
                        <td colspan="8" class="py-1.5 <?= $pad ?> font-extrabold text-slate-800 text-[11px] tracking-tight">
                            <?= esc($row['name']) ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <tr class="drr-row border-b border-slate-200/80 hover:bg-blue-50/40 <?= $bgCls ?> <?= $fwCls ?>"
                        data-label="<?= esc(strtolower($row['name'] . ' ' . $row['code'])) ?>"
                        title="<?= esc($tip) ?>">
                        <td class="py-1 pr-3 <?= $pad ?> whitespace-nowrap">
                            <?= esc($row['name']) ?>
                        </td>
                        <td class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= $isYel ? 'bg-yellow-300 font-black text-slate-900' : (((float) ($c['today'] ?? 0)) < 0 ? 'text-rose-700' : '') ?>">
                            <?= $fmtDrr((float) ($c['today'] ?? 0)) ?>
                        </td>
                        <td class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= ((float) ($c['mtd'] ?? 0)) < 0 ? 'text-rose-700' : '' ?>">
                            <?= $fmtDrr((float) ($c['mtd'] ?? 0)) ?>
                        </td>
                        <td class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= ((float) ($c['ytd'] ?? 0)) < 0 ? 'text-rose-700' : '' ?>">
                            <?= $fmtDrr((float) ($c['ytd'] ?? 0)) ?>
                        </td>
                        <td class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= abs((float) ($c['budget_mtd'] ?? 0)) < 0.005 ? 'text-slate-400' : 'text-slate-700' ?>">
                            <?= $fmtDrr((float) ($c['budget_mtd'] ?? 0)) ?>
                        </td>
                        <td class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= abs((float) ($c['budget_ytd'] ?? 0)) < 0.005 ? 'text-slate-400' : 'text-slate-700' ?>">
                            <?= $fmtDrr((float) ($c['budget_ytd'] ?? 0)) ?>
                        </td>
                        <td class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= abs((float) ($c['forecast_mtd'] ?? 0)) < 0.005 ? 'text-slate-400' : 'text-slate-700' ?>">
                            <?= $fmtDrr((float) ($c['forecast_mtd'] ?? 0)) ?>
                        </td>
                        <td class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= abs((float) ($c['forecast_ytd'] ?? 0)) < 0.005 ? 'text-slate-400' : 'text-slate-700' ?>">
                            <?= $fmtDrr((float) ($c['forecast_ytd'] ?? 0)) ?>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function filterDrrRows(q) {
    var term = (q || '').trim().toLowerCase();
    document.querySelectorAll('#drr-table tr.drr-row').forEach(function(tr) {
        if (!term) {
            tr.classList.remove('hidden');
            return;
        }
        var lbl = tr.getAttribute('data-label') || '';
        tr.classList.toggle('hidden', !lbl.includes(term));
    });
}

function copyReportTable(tableId) {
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
