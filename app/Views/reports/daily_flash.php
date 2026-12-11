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

$renderRow = static function (string $label, array $v, string $rowClass = '', int $indent = 0, bool $bold = false, bool $highlight = false) use ($fmtDrr): string {
    $pad   = $indent === 1 ? 'pl-6' : ($indent === 2 ? 'pl-10' : 'pl-3');
    $fw    = $bold ? 'font-bold text-slate-900' : 'text-slate-700';
    $bg    = $highlight ? 'bg-yellow-200/90' : $rowClass;
    $tCls  = $v['today'] < 0 ? 'text-rose-700' : '';
    $mCls  = $v['mtd'] < 0 ? 'text-rose-700' : '';
    $yCls  = $v['ytd'] < 0 ? 'text-rose-700' : '';

    return '<tr class="drr-row border-b border-slate-200/80 hover:bg-blue-50/40 ' . $bg . ' ' . $fw . '" data-label="' . esc(strtolower($label)) . '">'
        . '<td class="py-1 pr-3 ' . $pad . ' whitespace-nowrap">' . esc($label) . '</td>'
        . '<td class="py-1 px-2.5 text-right font-mono whitespace-nowrap ' . ($highlight ? 'bg-yellow-300 font-black text-slate-900 ' : $tCls) . '">' . $fmtDrr((float) $v['today']) . '</td>'
        . '<td class="py-1 px-2.5 text-right font-mono whitespace-nowrap ' . $mCls . '">' . $fmtDrr((float) $v['mtd']) . '</td>'
        . '<td class="py-1 px-2.5 text-right font-mono whitespace-nowrap ' . $yCls . '">' . $fmtDrr((float) $v['ytd']) . '</td>'
        . '<td class="py-1 px-2.5 text-right font-mono text-slate-400 whitespace-nowrap">0</td>'
        . '<td class="py-1 px-2.5 text-right font-mono text-slate-400 whitespace-nowrap">0</td>'
        . '<td class="py-1 px-2.5 text-right font-mono text-slate-400 whitespace-nowrap">0</td>'
        . '<td class="py-1 px-2.5 text-right font-mono text-slate-400 whitespace-nowrap">0</td>'
        . '</tr>';
};

$renderHeader = static function (string $label, int $indent = 0, string $bg = 'bg-slate-50/80'): string {
    $pad = $indent === 1 ? 'pl-6' : 'pl-3';
    return '<tr class="border-b border-slate-200 ' . $bg . '">'
        . '<td colspan="8" class="py-1.5 ' . $pad . ' font-extrabold text-slate-800 text-[11px] tracking-tight">' . esc($label) . '</td>'
        . '</tr>';
};
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-spreadsheet mr-2"></i><?= ld('App.rpt_drr_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-1.5 print:hidden">
        <a href="<?= base_url('reports/manager-daily?date=' . esc($date)) ?>"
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
        <label class="font-bold text-slate-500 text-[11px] uppercase"><?= ld('App.date') ?>:</label>
        <input type="date" name="date" value="<?= esc($date) ?>" onchange="this.form.submit()"
               class="px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs font-bold text-slate-800 bg-white">
        <span class="hidden sm:inline text-[11px] font-bold text-pms-primary px-2 py-1 rounded-lg bg-blue-50">
            <?= date('D, d M Y', strtotime($date)) ?>
        </span>
    </form>

    <div class="flex items-center gap-1 border-l border-slate-200 pl-2">
        <a href="<?= base_url('reports/daily-flash?date=' . esc($prev_date)) ?>"
           class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold hover:bg-slate-200">&lsaquo; Prior</a>
        <a href="<?= base_url('reports/daily-flash?date=' . esc($today_date)) ?>"
           class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 font-bold hover:bg-blue-100"><?= ld('App.today') ?></a>
        <a href="<?= base_url('reports/daily-flash?date=' . esc($next_date)) ?>"
           class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold hover:bg-slate-200">Next &rsaquo;</a>
    </div>

    <div class="flex items-center gap-1.5 ml-auto">
        <a href="<?= base_url('reports/daily-flash?date=' . esc($date)) ?>"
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

<!-- Print Title Header -->
<div class="hidden print:block mb-3 border-b border-slate-400 pb-2">
    <h1 class="text-base font-black text-slate-900"><?= esc(ld('App.rpt_drr_title')) ?></h1>
    <p class="text-xs text-slate-600">Date: <?= date('D, d M Y', strtotime($date)) ?></p>
</div>

<!-- DRR Table -->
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
            <!-- REVENUE -->
            <?= $renderHeader('Revenue', 0, 'bg-slate-100') ?>
            <?= $renderHeader('Room Revenue', 0, 'bg-white') ?>
            <?= $renderRow('Transient Room Revenue', $rev['room_transient'], '', 1) ?>
            <?= $renderRow('Group Room Revenue', $rev['room_group'], '', 1) ?>
            <?= $renderRow('Contract Room', $rev['room_contract'], '', 1) ?>
            <?= $renderRow('Other Room Revenue', $rev['room_other'], '', 1) ?>
            <?= $renderRow('Room Share', $rev['room_share'], '', 1) ?>
            <?= $renderRow('Total Room Revenue', $totals['room'], 'bg-slate-50/90', 0, true) ?>

            <?= $renderHeader('Food Revenue', 0, 'bg-white') ?>
            <?= $renderRow('Restaurant', $rev['food_restaurant'], '', 1) ?>
            <?= $renderRow('Lounge', $rev['food_lounge'], '', 1) ?>
            <?= $renderRow('Room Service', $rev['food_rs'], '', 1) ?>
            <?= $renderRow('Banquet', $rev['food_banquet'], '', 1) ?>
            <?= $renderRow('Minibar Food', $rev['food_minibar'], '', 1) ?>
            <?= $renderRow('Total Food Revenue', $totals['food'], 'bg-slate-50/90', 0, true) ?>

            <?= $renderHeader('Beverage Revenue', 0, 'bg-white') ?>
            <?= $renderRow('Restaurant', $rev['bev_restaurant'], '', 1) ?>
            <?= $renderRow('Lounge', $rev['bev_lounge'], '', 1) ?>
            <?= $renderRow('Room Service', $rev['bev_rs'], '', 1) ?>
            <?= $renderRow('Banquet', $rev['bev_banquet'], '', 1) ?>
            <?= $renderRow('Minibar Beverage', $rev['bev_minibar'], '', 1) ?>
            <?= $renderRow('Total Beverage Revenue', $totals['beverage'], 'bg-slate-50/90', 0, true) ?>

            <?= $renderHeader('F & B Other Revenue', 0, 'bg-white') ?>
            <?= $renderRow('Audiovisual', $rev['fb_av'], '', 1) ?>
            <?= $renderRow('Function Room Charge', $rev['fb_function'], '', 1) ?>
            <?= $renderRow('Cover Charge', $rev['fb_cover'], '', 1) ?>
            <?= $renderRow('F&B Misc Other', $rev['fb_misc'], '', 1) ?>
            <?= $renderRow('Total Miscellaneous FB', $totals['fb_misc'], 'bg-slate-50/90', 0, true) ?>
            <?= $renderRow('Total F & B Revenue', $totals['fb'], 'bg-blue-50/40', 0, true) ?>

            <?= $renderHeader('Other Operated Department', 0, 'bg-white') ?>
            <?= $renderHeader('MOD - Laundry', 1, 'bg-white') ?>
            <?= $renderRow('In House Laundry', $rev['ood_laundry_in'], '', 2) ?>
            <?= $renderRow('Outside Laundry', $rev['ood_laundry_out'], '', 2) ?>
            <?= $renderRow('MOD - Tobacco', $rev['ood_tobacco'], '', 1) ?>
            <?= $renderRow('MOD - Drugstore', $rev['ood_drugstore'], '', 1) ?>
            <?= $renderRow('Total OOD', $totals['ood'], 'bg-slate-50/90', 0, true) ?>

            <?= $renderHeader('Miscellaneous Income', 0, 'bg-white') ?>
            <?= $renderRow('Spa & Massage', $rev['misc_spa'], '', 1) ?>
            <?= $renderRow('Business Center', $rev['misc_bc'], '', 1) ?>
            <?= $renderRow('Space Rental & Concessions', $rev['misc_rental'], '', 1) ?>
            <?= $renderRow('Telephone / Internet', $rev['misc_tel'], '', 1) ?>
            <?= $renderRow('Miscellaneous Revenue', $rev['misc_other'], '', 1) ?>
            <?= $renderRow('Total Miscellaneous Income', $totals['misc'], 'bg-slate-50/90', 0, true) ?>

            <?= $renderRow('Total Hotel Revenue', $totals['hotel_rev'], 'bg-blue-50/70 border-t-2 border-slate-300', 0, true) ?>

            <!-- LIABILITIES & PAYABLE SHARE -->
            <?= $renderHeader('Liabilities & Payable Share', 0, 'bg-slate-100') ?>
            <?= $renderRow('Rooms Service Charge', $liab['svc_room'], '', 1) ?>
            <?= $renderRow('FB Service Charge', $liab['svc_fb'], '', 1) ?>
            <?= $renderRow('MOD Service Charge', $liab['svc_ood'], '', 1) ?>
            <?= $renderRow('Miscellaneous Service Charge', $liab['svc_misc'], '', 1) ?>
            <?= $renderRow('Service Collection', $totals['service'], 'bg-slate-50/90', 0, true) ?>

            <?= $renderRow('Room Tax', $liab['tax_room'], '', 1) ?>
            <?= $renderRow('FB Tax', $liab['tax_fb'], '', 1) ?>
            <?= $renderRow('MOD Tax', $liab['tax_ood'], '', 1) ?>
            <?= $renderRow('Miscellaneous Tax', $liab['tax_misc'], '', 1) ?>
            <?= $renderRow('Tax Collection', $totals['tax'], 'bg-slate-50/90', 0, true) ?>
            <?= $renderRow('Total Liabilities', $totals['liabilities'], 'bg-slate-100/80', 0, true) ?>
            <?= $renderRow('Total Revenue & Liabilities', $totals['rev_liab'], 'bg-indigo-50/70 border-t-2 border-slate-300', 0, true) ?>

            <!-- CREDIT / SETTLEMENTS -->
            <?= $renderHeader('Credit', 0, 'bg-slate-100') ?>
            <?= $renderHeader('Cash Payment', 0, 'bg-white') ?>
            <?= $renderRow('Cash FO', $cash_credits['cash_fo'], '', 1) ?>
            <?= $renderRow('Cash Outlet', $cash_credits['cash_outlet'], '', 1) ?>
            <?= $renderRow('Advance Payment', $cash_credits['advance_pay'], '', 1) ?>
            <?= $renderRow('Paid Out / Refund Deposit', $cash_credits['paid_out'], '', 1) ?>
            <?= $renderRow('Total Cash Payment', $totals['cash'], 'bg-slate-50/90', 0, true) ?>

            <?= $renderHeader('Credit Card / City Ledger', 0, 'bg-white') ?>
            <?php foreach ($non_cash_map as $nc): ?>
                <?= $renderRow($nc['name'], $nc['values'], '', 1) ?>
            <?php endforeach; ?>
            <?php if (abs($non_cash_disc['today']) > 0 || abs($non_cash_disc['mtd']) > 0 || abs($non_cash_disc['ytd']) > 0): ?>
                <?= $renderRow('Discount / Rebate Credit', $non_cash_disc, '', 1) ?>
            <?php endif; ?>
            <?= $renderRow('Total Credit Card / City Ledger', $totals['non_cash'], 'bg-slate-50/90', 0, true) ?>
            <?= $renderRow('Total Cash & Credit Card', $totals['all_credits'], 'bg-slate-100/90', 0, true) ?>

            <!-- RECONCILIATION BALANCE -->
            <?= $renderRow('Net Today', $totals['net_today'], 'bg-blue-50/40 border-t-2 border-slate-300', 0, true) ?>
            <?= $renderRow('Yesterday Balance', $totals['yesterday_bal'], 'bg-white', 0, true) ?>
            <?= $renderRow('Net Today', $totals['net_today'], 'bg-white', 0, false) ?>
            <?= $renderRow('Today Balance', $totals['today_bal'], '', 0, true, true) ?>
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
