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
        <a href="<?= base_url('reports/room-statistics?date=' . esc($date) . '&mode=' . esc($drr_mode ?? 'posted')) ?>"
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
        <input type="date" name="date" value="<?= esc($date) ?>" max="<?= esc($max_allowed_date ?? $date) ?>" onchange="this.form.submit()"
               class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs font-bold text-slate-800 bg-white">
        <span class="hidden sm:inline text-[11px] font-bold text-pms-primary px-2 py-1 rounded-lg bg-blue-50">
            <?= date('D, d M Y', strtotime($date)) ?>
        </span>
    </form>

    <div class="flex items-center gap-1 border-l border-slate-200 pl-2">
        <a href="<?= base_url('reports/daily-flash?date=' . esc($prev_date) . '&mode=' . esc($drr_mode ?? 'posted')) ?>"
           class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold hover:bg-slate-200">&lsaquo; Prior</a>
        <?php $drrTodayTarget = $report_today_date ?? $today_date; ?>
        <a href="<?= base_url('reports/daily-flash?date=' . esc($drrTodayTarget) . '&mode=' . esc($drr_mode ?? 'posted')) ?>"
           class="px-2.5 py-1.5 rounded-lg <?= $date === $drrTodayTarget ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700 hover:bg-blue-100' ?> font-bold"
           title="<?= date('d M Y', strtotime($drrTodayTarget)) ?>"><?= ld('App.today') ?></a>
        <?php if (! empty($can_next)): ?>
            <a href="<?= base_url('reports/daily-flash?date=' . esc($next_date) . '&mode=' . esc($drr_mode ?? 'posted')) ?>"
               class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold hover:bg-slate-200">Next &rsaquo;</a>
        <?php else: ?>
            <span class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-300 font-bold cursor-not-allowed"
                  title="<?= service('request')->getLocale() === 'id' ? 'Tanggal bisnis aktif belum ditutup Night Audit' : 'Active business date has not been closed by Night Audit' ?>">Next &rsaquo;</span>
        <?php endif; ?>
    </div>

    <!-- Revenue Recognition Mode Toggle: Posted (Official) vs Live (+ Draft Temporary Journals) -->
    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5">
        <a href="<?= base_url('reports/daily-flash?mode=posted') ?>"
           class="px-2.5 py-1 rounded-md text-[11px] font-bold transition-colors <?= ($drr_mode ?? 'posted') === 'posted' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
            <?= esc(ld('App.drr_mode_posted')) ?>
        </a>
        <a href="<?= base_url('reports/daily-flash?date=' . esc($today_date) . '&mode=live') ?>"
           class="px-2.5 py-1 rounded-md text-[11px] font-bold transition-colors <?= ($drr_mode ?? 'posted') === 'live' ? 'bg-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' ?>">
            <?= esc(ld('App.drr_mode_live')) ?>
            <?php if (! empty($draft_journal_count)): ?>
                <span class="ml-1 px-1.5 py-0.2 rounded-full text-[9.5px] <?= ($drr_mode ?? 'posted') === 'live' ? 'bg-white/25 text-white' : 'bg-amber-100 text-amber-800' ?>"><?= (int) $draft_journal_count ?></span>
            <?php endif; ?>
        </a>
    </div>

    <span class="hidden lg:inline-flex items-center gap-1 text-[10.5px] text-slate-400 font-medium px-2">
        <i class="cil-cursor"></i>
        <?= service('request')->getLocale() === 'id' ? 'Klik 2× pada baris untuk detail transaksi' : 'Double-click any row for transaction details' ?>
    </span>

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

<?php
$isIdLoc = service('request')->getLocale() === 'id';
?>
<?php if (($drr_mode ?? 'posted') === 'posted'): ?>
<div class="mb-3 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 text-xs flex flex-wrap items-center justify-between gap-2 print:hidden">
    <span>
        <i class="cil-info text-pms-primary mr-1"></i>
        <?= $isIdLoc
            ? 'Mode <strong>Official</strong> hanya menampilkan tanggal yang sudah ditutup Night Audit (maks. <strong>' . date('d M Y', strtotime($max_allowed_date ?? $date)) . '</strong>; Biz Date aktif <strong>' . date('d M Y', strtotime($today_date)) . '</strong> belum ditutup).'
            : '<strong>Official</strong> mode only shows closed Night Audit dates (max <strong>' . date('d M Y', strtotime($max_allowed_date ?? $date)) . '</strong>; active Biz Date <strong>' . date('d M Y', strtotime($today_date)) . '</strong> is still open).' ?>
    </span>
    <a href="<?= base_url('reports/daily-flash?date=' . esc($today_date) . '&mode=live') ?>"
       class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 hover:bg-amber-100 font-bold text-[11px]">
        <?= $isIdLoc ? 'Preview Live (' . date('d M', strtotime($today_date)) . ') →' : 'Live Preview (' . date('d M', strtotime($today_date)) . ') →' ?>
    </a>
</div>
<?php endif; ?>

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
                    <tr class="drr-row border-b border-slate-200/80 hover:bg-blue-50/50 cursor-pointer select-none transition-colors <?= $bgCls ?> <?= $fwCls ?>"
                        data-code="<?= esc($row['code']) ?>"
                        data-name="<?= esc($row['name']) ?>"
                        data-label="<?= esc(strtolower($row['name'] . ' ' . $row['code'])) ?>"
                        ondblclick="openDrrDetailModal(this, event)"
                        title="<?= esc(($tip !== '' ? $tip . ' — ' : '') . ($isIdLoc ? 'Klik 2× untuk detail transaksi' : 'Double-click for transaction details')) ?>">
                        <td class="py-1 pr-3 <?= $pad ?> whitespace-nowrap" data-scope="today">
                            <?= esc($row['name']) ?>
                        </td>
                        <td data-scope="today" class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= $isYel ? 'bg-yellow-300 font-black text-slate-900' : (((float) ($c['today'] ?? 0)) < 0 ? 'text-rose-700' : '') ?>">
                            <?= $fmtDrr((float) ($c['today'] ?? 0)) ?>
                        </td>
                        <td data-scope="mtd" class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= ((float) ($c['mtd'] ?? 0)) < 0 ? 'text-rose-700' : '' ?>">
                            <?= $fmtDrr((float) ($c['mtd'] ?? 0)) ?>
                        </td>
                        <td data-scope="ytd" class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= ((float) ($c['ytd'] ?? 0)) < 0 ? 'text-rose-700' : '' ?>">
                            <?= $fmtDrr((float) ($c['ytd'] ?? 0)) ?>
                        </td>
                        <td data-scope="mtd" class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= abs((float) ($c['budget_mtd'] ?? 0)) < 0.005 ? 'text-slate-400' : 'text-slate-700' ?>">
                            <?= $fmtDrr((float) ($c['budget_mtd'] ?? 0)) ?>
                        </td>
                        <td data-scope="ytd" class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= abs((float) ($c['budget_ytd'] ?? 0)) < 0.005 ? 'text-slate-400' : 'text-slate-700' ?>">
                            <?= $fmtDrr((float) ($c['budget_ytd'] ?? 0)) ?>
                        </td>
                        <td data-scope="mtd" class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= abs((float) ($c['forecast_mtd'] ?? 0)) < 0.005 ? 'text-slate-400' : 'text-slate-700' ?>">
                            <?= $fmtDrr((float) ($c['forecast_mtd'] ?? 0)) ?>
                        </td>
                        <td data-scope="ytd" class="py-1 px-2.5 text-right font-mono whitespace-nowrap <?= abs((float) ($c['forecast_ytd'] ?? 0)) < 0.005 ? 'text-slate-400' : 'text-slate-700' ?>">
                            <?= $fmtDrr((float) ($c['forecast_ytd'] ?? 0)) ?>
                        </td>
                    </tr>
                <?php endif; ?>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- DRR Transaction Drill-Down Detail Modal -->
<div id="modal-drr-detail" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
     onclick="if(event.target === this) pmsCloseModal('modal-drr-detail')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-5xl max-h-[88vh] flex flex-col overflow-hidden text-xs">
        <!-- Modal Header -->
        <div class="px-5 py-3.5 bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white flex items-start justify-between gap-3">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-[10px] font-bold uppercase tracking-wider text-sky-300">
                    <i class="cil-spreadsheet"></i>
                    <span><?= $isIdLoc ? 'Detail Transaksi DRR' : 'DRR Transaction Details' ?></span>
                    <span id="drr-det-code" class="px-1.5 py-0.5 rounded bg-white/10 font-mono text-white"></span>
                    <span id="drr-det-mode" class="px-1.5 py-0.5 rounded font-black"></span>
                </div>
                <h3 id="drr-det-title" class="text-sm font-black text-white mt-0.5 truncate">—</h3>
                <div id="drr-det-meta" class="text-[11px] text-slate-300 mt-0.5"></div>
            </div>
            <button type="button" onclick="pmsCloseModal('modal-drr-detail')"
                    class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center flex-shrink-0">
                <i class="cil-x"></i>
            </button>
        </div>

        <!-- Scope Tabs + Search + Summary Chips -->
        <div class="px-5 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white p-0.5">
                <button type="button" id="drr-tab-today" onclick="switchDrrDetailScope('today')"
                        class="drr-det-tab px-3 py-1 rounded-md text-[11px] font-bold transition-colors">Today</button>
                <button type="button" id="drr-tab-mtd" onclick="switchDrrDetailScope('mtd')"
                        class="drr-det-tab px-3 py-1 rounded-md text-[11px] font-bold transition-colors">MTD</button>
                <button type="button" id="drr-tab-ytd" onclick="switchDrrDetailScope('ytd')"
                        class="drr-det-tab px-3 py-1 rounded-md text-[11px] font-bold transition-colors">YTD</button>
            </div>

            <div class="relative flex-1 min-w-[180px] max-w-xs">
                <i class="cil-search absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" id="drr-det-search" oninput="filterDrrDetailRows(this.value)"
                       placeholder="<?= $isIdLoc ? 'Cari tamu, kamar, booking, deskripsi...' : 'Search guest, room, booking, description...' ?>"
                       class="w-full pl-8 pr-2.5 py-1.5 border border-slate-200 rounded-lg text-[11px] bg-white focus:outline-none focus:border-pms-primary">
            </div>

            <div id="drr-det-period" class="font-mono font-bold text-[11px] text-slate-600"></div>
        </div>

        <!-- Summary Breakdown Chips (when multiple COAs/types) -->
        <div id="drr-det-chips" class="hidden px-5 py-2 bg-blue-50/40 border-b border-slate-200 flex flex-wrap items-center gap-1.5 text-[10.5px]"></div>

        <!-- Transaction Table Body -->
        <div class="flex-1 overflow-y-auto overflow-x-auto">
            <table class="w-full text-left border-collapse text-[11.5px]">
                <thead class="bg-slate-100/90 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase sticky top-0 z-10">
                    <tr>
                        <th class="px-3.5 py-2 whitespace-nowrap"><?= esc(ld('App.date')) ?></th>
                        <th class="px-3.5 py-2 whitespace-nowrap"><?= esc(ld('App.booking_code')) ?> / <?= esc(ld('App.room_short')) ?></th>
                        <th class="px-3.5 py-2"><?= esc(ld('App.guest_name')) ?></th>
                        <th class="px-3.5 py-2 whitespace-nowrap">COA / Ref</th>
                        <th class="px-3.5 py-2"><?= esc(ld('App.folio_description')) ?></th>
                        <th class="px-3.5 py-2 text-center whitespace-nowrap"><?= esc(ld('App.status')) ?></th>
                        <th class="px-3.5 py-2 text-right whitespace-nowrap"><?= $isIdLoc ? 'Nominal' : 'Amount' ?></th>
                    </tr>
                </thead>
                <tbody id="drr-det-tbody" class="divide-y divide-slate-100"></tbody>
            </table>
        </div>

        <!-- Modal Footer -->
        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div class="text-[11px] text-slate-600">
                <strong id="drr-det-count" class="text-slate-900">0</strong> <?= $isIdLoc ? 'transaksi ditampilkan' : 'transaction(s) shown' ?>
            </div>
            <div class="flex items-center gap-3">
                <div class="text-xs font-bold text-slate-600">
                    Total:
                    <span id="drr-det-total" class="ml-1 font-mono font-black text-sm text-pms-primary">Rp 0</span>
                </div>
                <button type="button" onclick="pmsCloseModal('modal-drr-detail')"
                        class="px-4 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs">
                    <?= $isIdLoc ? 'Tutup' : 'Close' ?>
                </button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    const drrDetailUrl = '<?= base_url('reports/daily-flash/detail') ?>';
    const drrDate      = '<?= esc($date, 'js') ?>';
    const drrMode      = '<?= esc($drr_mode ?? 'posted', 'js') ?>';
    const folioBaseUrl = '<?= base_url('front-office/folio') ?>';
    const isId         = <?= $isIdLoc ? 'true' : 'false' ?>;

    let currentCode  = '';
    let currentScope = 'today';

    function escHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    function fmtAmt(val) {
        const v = Number(val || 0);
        if (Math.abs(v) < 0.005) return '0';
        const s = Math.abs(v).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        return v < 0 ? '(' + s + ')' : s;
    }

    function updateScopeTabs(scope) {
        ['today', 'mtd', 'ytd'].forEach(sc => {
            const btn = document.getElementById('drr-tab-' + sc);
            if (!btn) return;
            if (sc === scope) {
                btn.className = 'drr-det-tab px-3 py-1 rounded-md text-[11px] font-bold bg-pms-primary text-white shadow-sm';
            } else {
                btn.className = 'drr-det-tab px-3 py-1 rounded-md text-[11px] font-bold text-slate-600 hover:text-slate-900';
            }
        });
    }

    async function loadDrrDetail(code, scope) {
        currentCode  = code;
        currentScope = scope;
        updateScopeTabs(scope);

        const tbody   = document.getElementById('drr-det-tbody');
        const chipsEl = document.getElementById('drr-det-chips');
        const search  = document.getElementById('drr-det-search');
        if (search) search.value = '';
        if (chipsEl) { chipsEl.innerHTML = ''; chipsEl.classList.add('hidden'); }
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-10 text-center text-slate-400">'
                + '<span class="inline-block w-4 h-4 border-2 border-slate-300 border-t-pms-primary rounded-full animate-spin mr-2 align-middle"></span>'
                + (isId ? 'Memuat detail transaksi...' : 'Loading transaction details...')
                + '</td></tr>';
        }

        try {
            const url = drrDetailUrl + '?code=' + encodeURIComponent(code)
                + '&date=' + encodeURIComponent(drrDate)
                + '&scope=' + encodeURIComponent(scope)
                + '&mode=' + encodeURIComponent(drrMode);
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const dat = await res.json();

            if (dat.status !== 'success') {
                tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-8 text-center text-rose-600 font-bold">' + escHtml(dat.message || 'Failed to load') + '</td></tr>';
                return;
            }

            const item = dat.item || {};
            document.getElementById('drr-det-code').textContent   = item.code || '';
            document.getElementById('drr-det-title').textContent  = item.name || '';
            document.getElementById('drr-det-period').textContent = dat.period_label || '';

            const modeBadge = document.getElementById('drr-det-mode');
            if (modeBadge) {
                modeBadge.textContent = drrMode === 'live' ? 'LIVE' : 'OFFICIAL (POSTED)';
                modeBadge.className   = 'px-1.5 py-0.5 rounded font-black text-[9.5px] '
                    + (drrMode === 'live' ? 'bg-amber-500 text-white' : 'bg-emerald-500 text-white');
            }

            const metaParts = [];
            if (item.source_type && item.source_type !== 'NONE') {
                metaParts.push(item.source_type + (item.source_codes ? ': ' + item.source_codes : ''));
            }
            if (item.formula) {
                metaParts.push('Formula: = ' + item.formula);
            }
            document.getElementById('drr-det-meta').textContent = metaParts.join(' • ');

            // Summary chips when multiple COAs contribute (e.g. Subtotals / Totals)
            const groups = dat.summary_groups || [];
            if (chipsEl && groups.length > 1) {
                chipsEl.innerHTML = groups.map(g =>
                    '<span class="px-2 py-0.5 rounded-full bg-white border border-blue-200 text-slate-700 font-semibold">'
                    + '<span class="font-mono font-bold text-pms-primary">' + escHtml(g.code) + '</span> '
                    + escHtml(g.name) + ': <strong class="font-mono">' + fmtAmt(g.amount) + '</strong>'
                    + '</span>'
                ).join('');
                chipsEl.classList.remove('hidden');
            }

            const txs = dat.transactions || [];
            document.getElementById('drr-det-count').textContent = String(txs.length);
            document.getElementById('drr-det-total').textContent = 'Rp ' + fmtAmt(dat.total_amount || 0);

            if (!txs.length) {
                tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-10 text-center text-slate-400">'
                    + (isId ? 'Tidak ada detail transaksi untuk baris dan periode ini.' : 'No transactions found for this line and period.')
                    + '</td></tr>';
                return;
            }

            tbody.innerHTML = txs.map(t => {
                const st = (t.status || '').toUpperCase();
                const stCls = st === 'POSTED'
                    ? 'bg-emerald-100 text-emerald-700'
                    : (st === 'DRAFT' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700');
                const bkHtml = t.booking_code
                    ? (t.reservation_id
                        ? '<a href="' + folioBaseUrl + '/' + Number(t.reservation_id) + '" class="font-mono font-bold text-pms-primary hover:underline">' + escHtml(t.booking_code) + '</a>'
                        : '<span class="font-mono font-bold text-slate-700">' + escHtml(t.booking_code) + '</span>')
                    : '<span class="text-slate-400">—</span>';
                const rmHtml = t.room_number ? '<div class="text-[10px] font-bold text-slate-500">RM ' + escHtml(t.room_number) + '</div>' : '';
                const amtNum = Number(t.amount || 0);
                const searchKey = (t.tx_date + ' ' + t.booking_code + ' ' + t.room_number + ' ' + t.guest_name + ' ' + t.coa_code + ' ' + t.coa_name + ' ' + t.description + ' ' + t.ref_label).toLowerCase();

                return '<tr class="drr-det-row hover:bg-blue-50/40" data-search="' + escHtml(searchKey) + '">'
                    + '<td class="px-3.5 py-2 font-mono text-[11px] text-slate-600 whitespace-nowrap">' + escHtml(t.tx_date) + '</td>'
                    + '<td class="px-3.5 py-2 whitespace-nowrap">' + bkHtml + rmHtml + '</td>'
                    + '<td class="px-3.5 py-2 font-semibold text-slate-800 max-w-[160px] truncate" title="' + escHtml(t.guest_name) + '">' + escHtml(t.guest_name || '—') + '</td>'
                    + '<td class="px-3.5 py-2 whitespace-nowrap">'
                        + '<div class="font-mono font-bold text-slate-800">' + escHtml(t.coa_code || '—') + '</div>'
                        + '<div class="text-[10px] font-mono text-slate-400">' + escHtml(t.ref_label || '') + '</div>'
                    + '</td>'
                    + '<td class="px-3.5 py-2 text-slate-700 max-w-[260px]">' + escHtml(t.description || '—') + '</td>'
                    + '<td class="px-3.5 py-2 text-center whitespace-nowrap"><span class="px-2 py-0.5 rounded-full text-[9.5px] font-black ' + stCls + '">' + escHtml(st || 'OK') + '</span></td>'
                    + '<td class="px-3.5 py-2 text-right font-mono font-bold whitespace-nowrap ' + (amtNum < 0 ? 'text-rose-700' : 'text-slate-900') + '">' + fmtAmt(amtNum) + '</td>'
                    + '</tr>';
            }).join('');
        } catch (err) {
            tbody.innerHTML = '<tr><td colspan="7" class="px-4 py-8 text-center text-rose-600">' + escHtml(err.message || 'Network error') + '</td></tr>';
        }
    }

    window.openDrrDetailModal = function(tr, ev) {
        const code = tr.getAttribute('data-code') || '';
        const name = tr.getAttribute('data-name') || '';
        if (!code) return;

        // Detect clicked column scope (Today / MTD / YTD)
        const td = ev && ev.target ? ev.target.closest('td[data-scope]') : null;
        const scope = td ? (td.getAttribute('data-scope') || 'today') : 'today';

        document.getElementById('drr-det-code').textContent  = code;
        document.getElementById('drr-det-title').textContent = name;
        if (typeof pmsOpenModal === 'function') {
            pmsOpenModal('modal-drr-detail');
        } else {
            document.getElementById('modal-drr-detail').classList.remove('hidden');
        }
        loadDrrDetail(code, scope);
    };

    window.switchDrrDetailScope = function(scope) {
        if (currentCode) loadDrrDetail(currentCode, scope);
    };

    window.filterDrrDetailRows = function(q) {
        const term = (q || '').trim().toLowerCase();
        let shown = 0;
        document.querySelectorAll('#drr-det-tbody tr.drr-det-row').forEach(tr => {
            const hay = tr.getAttribute('data-search') || '';
            const ok  = !term || hay.includes(term);
            tr.classList.toggle('hidden', !ok);
            if (ok) shown++;
        });
        const cntEl = document.getElementById('drr-det-count');
        if (cntEl) cntEl.textContent = String(shown);
    };
})();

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
