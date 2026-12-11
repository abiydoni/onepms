<?= $this->extend('layouts/main') ?>

<?php
$dims = [
    'segment'     => ['label' => 'Segment',     'icon' => 'cil-chart-pie'],
    'company'     => ['label' => 'Company',     'icon' => 'cil-building'],
    'nationality' => ['label' => 'Nationality', 'icon' => 'cil-globe-alt'],
    'source'      => ['label' => 'Source',      'icon' => 'cil-share-alt'],
    'room_type'   => ['label' => 'Room Type',   'icon' => 'cil-bed'],
    'room'        => ['label' => 'Room',        'icon' => 'cil-door'],
    'rate'        => ['label' => 'Rate',        'icon' => 'cil-money'],
];

$metrics = [
    'room_nights'   => ['label' => 'Room Nights',       'mtd' => 'MTD Room Nights',          'ytd' => 'YTD No. of Nights',        'dec' => 0, 'default' => true],
    'avg_room_rate' => ['label' => 'Avg. Room Rate',    'mtd' => 'MTD Avg. Room Rate',       'ytd' => 'YTD Avg. Room Rate',       'dec' => 0, 'default' => false],
    'avg_room_rev'  => ['label' => 'Avg. Room Revenue', 'mtd' => 'MTD Average Room Revenue', 'ytd' => 'YTD Average Room Revenue', 'dec' => 0, 'default' => true],
    'pax'           => ['label' => 'No. of Pax',        'mtd' => 'MTD Pax',                  'ytd' => 'YTD Pax',                  'dec' => 0, 'default' => false],
    'child'         => ['label' => 'No. of Child',      'mtd' => 'MTD Child',                'ytd' => 'YTD Child',                'dec' => 0, 'default' => false],
    'los'           => ['label' => 'Length of Stay',    'mtd' => 'MTD LOS',                  'ytd' => 'YTD LOS',                  'dec' => 2, 'default' => false],
    'total_rev'     => ['label' => 'Total Revenue',     'mtd' => 'MTD Total Revenue',        'ytd' => 'YTD Total Revenue',        'dec' => 0, 'default' => false],
    'room_count'    => ['label' => 'No. of Room',       'mtd' => 'MTD Rooms',                'ytd' => 'YTD Rooms',                'dec' => 0, 'default' => false],
    'debit'         => ['label' => 'Debit',             'mtd' => 'MTD Debit',                'ytd' => 'YTD Debit',                'dec' => 0, 'default' => false],
    'credit'        => ['label' => 'Credit',            'mtd' => 'MTD Credit',               'ytd' => 'YTD Credit',               'dec' => 0, 'default' => false],
    'discount'      => ['label' => 'Rate Discount',     'mtd' => 'MTD Discount',             'ytd' => 'YTD Discount',             'dec' => 0, 'default' => false],
    'room_rev'      => ['label' => 'Room',              'mtd' => 'MTD Room',                 'ytd' => 'YTD Room',                 'dec' => 0, 'default' => true],
    'tax_service'   => ['label' => 'Tax & Service',     'mtd' => 'MTD Tax & Service',        'ytd' => 'YTD Tax & Service',        'dec' => 0, 'default' => false],
    'food'          => ['label' => 'Food',              'mtd' => 'MTD Food',                 'ytd' => 'YTD Food',                 'dec' => 0, 'default' => false],
    'beverage'      => ['label' => 'Beverage',          'mtd' => 'MTD Beverage',             'ytd' => 'YTD Beverage',             'dec' => 0, 'default' => false],
    'laundry'       => ['label' => 'Laundry',           'mtd' => 'MTD Laundry',              'ytd' => 'YTD Laundry',              'dec' => 0, 'default' => false],
];

$fmtSeg = static function ($val, int $dec = 0): string {
    $v = (float) $val;
    if (abs($v) < 0.005) {
        return '-';
    }
    $s = number_format(abs($v), $dec, '.', ',');
    return $v < 0 ? '(' . $s . ')' : $s;
};
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-chart-pie mr-2"></i><?= ld('App.rpt_segment_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-1.5 print:hidden">
        <a href="<?= base_url('reports/daily-flash') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50">
            <i class="cil-spreadsheet mr-1"></i> Daily Flash (DRR)
        </a>
        <a href="<?= base_url('dashboard/room-statistics') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50">
            <i class="cil-chart mr-1"></i> <?= ld('App.rpt_room_stat_short') ?>
        </a>
        <a href="<?= base_url('reports/manager-daily') ?>"
           class="bg-amber-50 border border-amber-200 text-amber-800 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-amber-100">
            <i class="cil-functions mr-1"></i> <?= ld('App.drr_setup_short') ?>
        </a>
        <button type="button" onclick="window.print()"
                class="bg-pms-primary text-white px-3.5 py-1.5 rounded-xl font-bold text-xs hover:opacity-90 flex items-center gap-1">
            <i class="cil-print"></i> Print
        </button>
    </div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
    .seg-grid th, .seg-grid td { font-size: 11.5px; border-right: 1px solid #e2e8f0; }
    .seg-grid th:last-child, .seg-grid td:last-child { border-right: none; }
    @media print {
        header, aside, footer, .print\:hidden { display: none !important; }
        body, html, #app-shell, #pms-main { height: auto !important; overflow: visible !important; }
    }
</style>

<div class="flex flex-col lg:flex-row gap-3">
    <!-- Left Vertical Dimension Menu (Matches Screenshot 5) -->
    <div class="lg:w-44 shrink-0 bg-white border border-slate-200 rounded-xl p-2 shadow-sm flex lg:flex-col gap-1 overflow-x-auto print:hidden">
        <div class="hidden lg:block px-2.5 py-1.5 text-[10px] font-black uppercase tracking-wider text-slate-400 border-b border-slate-100 mb-1">
            Statistic By
        </div>
        <?php foreach ($dims as $dKey => $dMeta):
            $isActive = ($dim === $dKey);
        ?>
            <a href="<?= base_url('reports/segment-production?dim=' . $dKey . '&month=' . $month . '&year=' . $year) ?>"
               class="flex items-center gap-2 px-3 py-2 rounded-lg text-xs font-bold whitespace-nowrap transition-colors <?= $isActive ? 'bg-blue-900 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                <i class="<?= $dMeta['icon'] ?> text-xs"></i>
                <span><?= esc($dMeta['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Main Right Workspace -->
    <div class="flex-1 min-w-0 space-y-2.5">
        <!-- Period & Action Toolbar -->
        <div class="bg-white border border-slate-200 rounded-xl px-3 py-2 flex flex-wrap items-center gap-2 text-xs shadow-sm print:hidden">
            <div class="relative w-44">
                <i class="cil-search absolute left-2.5 top-2 text-slate-400"></i>
                <input type="text" oninput="filterSegRows(this.value)" placeholder="Search..."
                       class="w-full pl-8 pr-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-slate-50 focus:bg-white focus:outline-none focus:border-pms-primary">
            </div>

            <form method="get" action="<?= base_url('reports/segment-production') ?>" class="flex items-center gap-1.5">
                <input type="hidden" name="dim" value="<?= esc($dim) ?>">
                <label class="font-bold text-slate-500 text-[11px] uppercase"><?= ld('App.period') ?>:</label>
                <select name="month" onchange="this.form.submit()" class="px-2 py-1.5 border border-slate-200 rounded-lg text-xs font-bold bg-white">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= sprintf('%02d — %s', $m, date('M', mktime(0, 0, 0, $m, 1))) ?></option>
                    <?php endfor; ?>
                </select>
                <input type="number" name="year" value="<?= $year ?>" min="2020" max="2040" onchange="this.form.submit()"
                       class="w-20 px-2 py-1.5 border border-slate-200 rounded-lg text-xs font-bold bg-white">
            </form>

            <div class="flex items-center gap-1 border-l border-slate-200 pl-2">
                <a href="<?= base_url("reports/segment-production?dim={$dim}&month={$prev_month}&year={$prev_year}") ?>"
                   class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold hover:bg-slate-200">&lsaquo; Prior</a>
                <a href="<?= base_url("reports/segment-production?dim={$dim}&month={$cur_month}&year={$cur_year}") ?>"
                   class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-700 font-bold hover:bg-blue-100">This Month</a>
                <a href="<?= base_url("reports/segment-production?dim={$dim}&month={$next_month}&year={$next_year}") ?>"
                   class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-bold hover:bg-slate-200">Next &rsaquo;</a>
            </div>

            <div class="flex items-center gap-1.5 ml-auto">
                <button type="button" onclick="copySegTable()"
                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-700 font-bold hover:bg-slate-50 flex items-center gap-1">
                    <i class="cil-copy"></i> Copy to Clipboard
                </button>
                <a href="<?= base_url("reports/segment-production?dim={$dim}&month={$month}&year={$year}") ?>"
                   class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 font-bold hover:bg-slate-50 flex items-center gap-1">
                    <i class="cil-reload"></i> Refresh
                </a>
            </div>
        </div>

        <!-- Metric Column Selector Checkboxes (Exact VHP Layout) -->
        <div class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 print:hidden">
            <div class="grid grid-cols-2 sm:grid-cols-4 xl:grid-cols-5 gap-x-4 gap-y-1.5 text-[11px] font-semibold text-slate-700">
                <?php foreach ($metrics as $mKey => $mMeta): ?>
                    <label class="inline-flex items-center gap-1.5 cursor-pointer hover:text-pms-primary">
                        <input type="checkbox" class="seg-metric-cb w-3.5 h-3.5 rounded accent-pms-primary"
                               value="<?= esc($mKey) ?>"
                               <?= ! empty($mMeta['default']) ? 'checked' : '' ?>
                               onchange="toggleSegMetricCol('<?= esc($mKey) ?>', this.checked)">
                        <span><?= esc($mMeta['label']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Statistic Table -->
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-x-auto">
            <table id="seg-table" class="seg-grid w-full text-left border-collapse">
                <thead class="sticky top-0 z-10">
                    <tr class="bg-slate-100 border-b-2 border-slate-300 text-[11px] font-extrabold text-slate-700">
                        <th class="py-2 px-3 w-20">Code</th>
                        <th class="py-2 px-3 min-w-[180px]">Name</th>
                        <th class="py-2 px-3 w-36">Group Name</th>
                        <?php foreach ($metrics as $mKey => $mMeta):
                            $hid = empty($mMeta['default']) ? 'hidden' : '';
                        ?>
                            <th class="py-2 px-2.5 text-right whitespace-nowrap seg-col-<?= esc($mKey) ?> <?= $hid ?>"><?= esc($mMeta['mtd']) ?></th>
                            <th class="py-2 px-2.5 text-right whitespace-nowrap seg-col-<?= esc($mKey) ?> <?= $hid ?>"><?= esc($mMeta['ytd']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <?php if (empty($rows)): ?>
                        <tr>
                            <td colspan="35" class="text-center py-10 text-slate-400">
                                <?= ld('App.no_data') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                        <tr class="seg-row hover:bg-blue-900 hover:text-white transition-colors group"
                            data-search="<?= esc(strtolower($row['code'] . ' ' . $row['name'] . ' ' . $row['group_name'])) ?>">
                            <td class="py-1.5 px-3 font-mono font-bold whitespace-nowrap"><?= esc($row['code']) ?></td>
                            <td class="py-1.5 px-3 font-medium whitespace-nowrap"><?= esc($row['name']) ?></td>
                            <td class="py-1.5 px-3 text-[11px] font-semibold text-slate-500 group-hover:text-blue-100 whitespace-nowrap"><?= esc($row['group_name']) ?></td>
                            <?php foreach ($metrics as $mKey => $mMeta):
                                $hid = empty($mMeta['default']) ? 'hidden' : '';
                                $dec = (int) $mMeta['dec'];
                            ?>
                                <td class="py-1.5 px-2.5 text-right font-mono whitespace-nowrap seg-col-<?= esc($mKey) ?> <?= $hid ?>">
                                    <?= $fmtSeg($row['mtd'][$mKey] ?? 0, $dec) ?>
                                </td>
                                <td class="py-1.5 px-2.5 text-right font-mono whitespace-nowrap seg-col-<?= esc($mKey) ?> <?= $hid ?>">
                                    <?= $fmtSeg($row['ytd'][$mKey] ?? 0, $dec) ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="bg-slate-100 border-t-2 border-slate-300 font-black text-slate-900 text-xs">
                        <td colspan="3" class="py-2 px-3">Grand Total</td>
                        <?php foreach ($metrics as $mKey => $mMeta):
                            $hid = empty($mMeta['default']) ? 'hidden' : '';
                            $dec = (int) $mMeta['dec'];
                        ?>
                            <td class="py-2 px-2.5 text-right font-mono whitespace-nowrap seg-col-<?= esc($mKey) ?> <?= $hid ?>">
                                <?= $fmtSeg($grand['mtd'][$mKey] ?? 0, $dec) ?>
                            </td>
                            <td class="py-2 px-2.5 text-right font-mono whitespace-nowrap seg-col-<?= esc($mKey) ?> <?= $hid ?>">
                                <?= $fmtSeg($grand['ytd'][$mKey] ?? 0, $dec) ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function toggleSegMetricCol(metricKey, show) {
    document.querySelectorAll('.seg-col-' + metricKey).forEach(function(el) {
        el.classList.toggle('hidden', !show);
    });
}

function filterSegRows(q) {
    var term = (q || '').trim().toLowerCase();
    document.querySelectorAll('#seg-table tr.seg-row').forEach(function(tr) {
        if (!term) {
            tr.classList.remove('hidden');
            return;
        }
        var hay = tr.getAttribute('data-search') || '';
        tr.classList.toggle('hidden', !hay.includes(term));
    });
}

function copySegTable() {
    var tbl = document.getElementById('seg-table');
    if (!tbl) return;
    var lines = [];
    tbl.querySelectorAll('tr').forEach(function(tr) {
        if (tr.classList.contains('hidden')) return;
        var cells = [];
        tr.querySelectorAll('th, td').forEach(function(td) {
            if (!td.classList.contains('hidden')) {
                cells.push(td.innerText.replace(/\s+/g, ' ').trim());
            }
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
