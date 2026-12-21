<?= $this->extend('layouts/main') ?>

<?php
$fmtRp = static fn(float $v): string => 'Rp ' . number_format($v, 0, ',', '.');
$dayIdMap = [
    'Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam',
    'Fri' => 'Jum', 'Sat' => 'Sab', 'Sun' => 'Min',
];
?>

<?= $this->section('title') ?>Room Inventory<?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-grid mr-2 text-blue-600"></i>Room Inventory &amp; Availability Matrix<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-1.5 print:hidden">
    <a href="<?= base_url('front-office/reservation?tab=new') ?>"
       class="bg-blue-600 text-white px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-blue-700 inline-flex items-center gap-1.5 shadow-sm">
        <i class="fa-solid fa-plus"></i> New Reservation
    </a>
    <a href="<?= base_url('reports/seven-days-forecast?start_date=' . esc($start_date)) ?>"
       class="bg-white border border-slate-200 text-slate-700 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50 inline-flex items-center gap-1.5">
        <i class="cil-chart-line text-indigo-600"></i> 7 Days Forecast
    </a>
    <a href="<?= base_url('front-office/reservation?tab=list') ?>"
       class="bg-white border border-slate-200 text-slate-700 px-3 py-1.5 rounded-xl font-bold text-xs hover:bg-slate-50 inline-flex items-center gap-1.5">
        <i class="cil-list"></i> Reservation List
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">

    <!-- Filter & Date Navigation -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-3.5 flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div class="flex flex-wrap items-center gap-2">
            <a href="<?= base_url('front-office/room-inventory?start_date=' . esc($prev_start) . '&days=' . $days . '&room_type_id=' . $filter_type_id) ?>"
               class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold">
                <i class="fa-solid fa-chevron-left mr-1"></i> Prev
            </a>
            <form method="get" action="<?= base_url('front-office/room-inventory') ?>" class="flex flex-wrap items-center gap-2">
                <input type="date" name="start_date" value="<?= esc($start_date) ?>"
                       class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                <select name="days" onchange="this.form.submit()"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="7" <?= $days === 7 ? 'selected' : '' ?>>7 Hari</option>
                    <option value="14" <?= $days === 14 ? 'selected' : '' ?>>14 Hari</option>
                    <option value="30" <?= $days === 30 ? 'selected' : '' ?>>30 Hari</option>
                </select>
                <select name="room_type_id" onchange="this.form.submit()"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-semibold text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="0">-- Semua Tipe Kamar --</option>
                    <?php foreach ($all_room_types as $rt): ?>
                    <option value="<?= (int) $rt['id'] ?>" <?= $filter_type_id === (int) $rt['id'] ? 'selected' : '' ?>>
                        <?= esc($rt['name']) ?> (<?= esc($rt['code']) ?>)
                    </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="px-3 py-1.5 rounded-xl bg-blue-600 text-white text-xs font-bold hover:bg-blue-700">
                    Tampilkan
                </button>
            </form>
            <a href="<?= base_url('front-office/room-inventory?start_date=' . esc($next_start) . '&days=' . $days . '&room_type_id=' . $filter_type_id) ?>"
               class="px-2.5 py-1.5 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs font-bold">
                Next <i class="fa-solid fa-chevron-right ml-1"></i>
            </a>
            <a href="<?= base_url('front-office/room-inventory?start_date=' . esc($today_date) . '&days=' . $days . '&room_type_id=' . $filter_type_id) ?>"
               class="px-2.5 py-1.5 rounded-xl bg-sky-50 border border-sky-200 text-sky-700 hover:bg-sky-100 text-xs font-bold">
                Today (<?= date('d M', strtotime($today_date)) ?>)
            </a>
        </div>
        <div class="text-xs text-slate-500 font-medium">
            <span class="font-bold text-slate-800"><?= date('d M Y', strtotime($start_date)) ?></span>
            &ndash;
            <span class="font-bold text-slate-800"><?= date('d M Y', strtotime($end_date)) ?></span>
        </div>
    </div>

    <!-- Summary Cards for Start Date -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Physical Rooms</div>
            <div class="mt-1 text-xl font-black text-slate-800"><?= (int) ($today_summary['total'] ?? 0) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500"><?= count($room_types) ?> tipe kamar tampil</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Salable (<?= date('d/m', strtotime($start_date)) ?>)</div>
            <div class="mt-1 text-xl font-black text-indigo-600"><?= (int) ($today_summary['salable'] ?? 0) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500">OOO: <?= (int) ($today_summary['ooo'] ?? 0) ?> &bull; OOI: <?= (int) ($today_summary['ooi'] ?? 0) ?></div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Sold / Reserved</div>
            <div class="mt-1 text-xl font-black text-blue-600"><?= (int) ($today_summary['sold'] ?? 0) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500">Occupancy <?= number_format((float) ($today_summary['occ_pct'] ?? 0), 1) ?>%</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Available to Sell</div>
            <div class="mt-1 text-xl font-black text-emerald-600"><?= (int) ($today_summary['available'] ?? 0) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500">Kamar siap dijual</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Blocked (OOO / OOI)</div>
            <div class="mt-1 text-xl font-black text-rose-600"><?= (int) (($today_summary['ooo'] ?? 0) + ($today_summary['ooi'] ?? 0)) ?></div>
            <div class="mt-0.5 text-[11px] text-slate-500">Maintenance / Internal</div>
        </div>
    </div>

    <!-- View Mode Switcher -->
    <div class="flex items-center justify-between flex-wrap gap-2">
        <div class="inline-flex rounded-xl bg-slate-100 p-1 border border-slate-200/70">
            <button type="button" id="btn-tab-matrix" onclick="riSwitchTab('matrix')"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-bold bg-white text-blue-700 shadow-sm">
                <i class="cil-grid mr-1"></i> Matriks per Tipe Kamar
            </button>
            <button type="button" id="btn-tab-tape" onclick="riSwitchTab('tape')"
                    class="px-3.5 py-1.5 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900">
                <i class="fa-solid fa-table-cells mr-1"></i> Tape Chart per Nomor Kamar
            </button>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-slate-600">
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-emerald-100 border border-emerald-300"></span> Tersedia (&gt;2)</span>
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-amber-100 border border-amber-300"></span> Terbatas (1-2)</span>
            <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-rose-100 border border-rose-300"></span> Penuh / 0</span>
            <span class="text-slate-400">Klik sel matriks untuk melihat detail kamar &amp; tamu</span>
        </div>
    </div>

    <!-- TAB 1: Room Type Availability Matrix -->
    <div id="ri-panel-matrix" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <th class="py-2.5 px-3 text-left font-bold whitespace-nowrap sticky left-0 bg-slate-50 z-10 border-r border-slate-200 min-w-[180px]">
                            Tipe Kamar
                        </th>
                        <th class="py-2.5 px-2.5 text-center font-bold whitespace-nowrap border-r border-slate-200">Total</th>
                        <?php foreach ($dates as $d):
                            $isToday = ($d === $today_date);
                            $isWknd  = in_array((int) date('N', strtotime($d)), [6, 7], true);
                            $dCode   = date('D', strtotime($d));
                        ?>
                        <th class="py-2 px-2 text-center font-bold whitespace-nowrap min-w-[68px] <?= $isToday ? 'bg-blue-50 text-blue-700' : ($isWknd ? 'bg-rose-50/50 text-rose-700' : '') ?>">
                            <div class="text-[10px] uppercase"><?= esc($dayIdMap[$dCode] ?? $dCode) ?></div>
                            <div class="text-xs font-extrabold"><?= date('d/m', strtotime($d)) ?></div>
                        </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($room_types as $rt):
                        $rtId = (int) $rt['id'];
                        $totRt = count($rooms_by_type[$rtId] ?? []);
                    ?>
                    <tr class="hover:bg-slate-50/60">
                        <td class="py-2.5 px-3 sticky left-0 bg-white z-10 border-r border-slate-200">
                            <div class="font-extrabold text-slate-800 whitespace-nowrap"><?= esc($rt['name']) ?></div>
                            <div class="text-[10px] text-slate-400 font-semibold"><?= esc($rt['code']) ?> &bull; <?= $fmtRp((float) $rt['base_price']) ?></div>
                        </td>
                        <td class="py-2.5 px-2.5 text-center font-mono font-bold text-slate-700 border-r border-slate-200"><?= $totRt ?></td>
                        <?php foreach ($dates as $d):
                            $c = $matrix[$rtId][$d] ?? ['available' => 0, 'sold' => 0, 'ooo' => 0, 'ooi' => 0, 'salable' => 0];
                            $avail = (int) $c['available'];
                            $sold  = (int) $c['sold'];
                            $blk   = (int) ($c['ooo'] + $c['ooi']);
                            $cellCls = $avail <= 0
                                ? 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100'
                                : ($avail <= 2
                                    ? 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100'
                                    : 'bg-emerald-50/70 text-emerald-800 border-emerald-200/70 hover:bg-emerald-100');
                        ?>
                        <td class="p-1 text-center align-middle">
                            <button type="button"
                                    onclick="riOpenCellDetail('<?= $rtId ?>|<?= esc($d) ?>')"
                                    class="w-full rounded-xl border px-1.5 py-1.5 transition-colors cursor-pointer <?= $cellCls ?>"
                                    title="Available: <?= $avail ?> | Sold: <?= $sold ?> | Blocked: <?= $blk ?>">
                                <div class="text-sm font-black leading-none"><?= $avail ?></div>
                                <div class="text-[9px] font-semibold opacity-80 mt-0.5 whitespace-nowrap">
                                    S:<?= $sold ?><?= $blk > 0 ? ' B:' . $blk : '' ?>
                                </div>
                            </button>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="border-t-2 border-slate-300 bg-slate-50 font-bold text-slate-800">
                    <tr>
                        <td class="py-2 px-3 sticky left-0 bg-slate-50 z-10 border-r border-slate-200">Total Salable</td>
                        <td class="py-2 px-2.5 text-center font-mono border-r border-slate-200">-</td>
                        <?php foreach ($dates as $d): ?>
                        <td class="py-2 px-2 text-center font-mono"><?= (int) ($daily_totals[$d]['salable'] ?? 0) ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="py-2 px-3 sticky left-0 bg-slate-50 z-10 border-r border-slate-200 text-blue-700">Total Sold / Reserved</td>
                        <td class="py-2 px-2.5 text-center font-mono border-r border-slate-200">-</td>
                        <?php foreach ($dates as $d): ?>
                        <td class="py-2 px-2 text-center font-mono text-blue-700"><?= (int) ($daily_totals[$d]['sold'] ?? 0) ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr class="bg-emerald-50/50">
                        <td class="py-2 px-3 sticky left-0 bg-emerald-50 z-10 border-r border-slate-200 text-emerald-800 font-black">Total Available</td>
                        <td class="py-2 px-2.5 text-center font-mono border-r border-slate-200">-</td>
                        <?php foreach ($dates as $d):
                            $totAv = (int) ($daily_totals[$d]['available'] ?? 0);
                        ?>
                        <td class="py-2 px-2 text-center font-mono font-black <?= $totAv <= 0 ? 'text-rose-600' : 'text-emerald-700' ?>">
                            <?= $totAv ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td class="py-2 px-3 sticky left-0 bg-slate-50 z-10 border-r border-slate-200">Occupancy %</td>
                        <td class="py-2 px-2.5 text-center font-mono border-r border-slate-200">-</td>
                        <?php foreach ($dates as $d): ?>
                        <td class="py-2 px-2 text-center font-mono text-[11px]"><?= number_format((float) ($daily_totals[$d]['occ_pct'] ?? 0), 0) ?>%</td>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <!-- TAB 2: Room-by-Room Tape Chart -->
    <div id="ri-panel-tape" class="hidden bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-4 py-2.5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px]">
            <span class="font-bold text-slate-700">Status Hunian per Nomor Kamar</span>
            <div class="flex items-center gap-3 font-semibold">
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-blue-600"></span> In-House</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-sky-400"></span> Reserved</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-rose-500"></span> OOO / OOI</span>
                <span class="inline-flex items-center gap-1"><span class="w-3 h-3 rounded bg-emerald-50 border border-emerald-200"></span> Kosong (Available)</span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-600 border-b border-slate-200">
                        <th class="py-2 px-3 text-left font-bold whitespace-nowrap sticky left-0 bg-slate-50 z-10 border-r border-slate-200 min-w-[160px]">Kamar</th>
                        <?php foreach ($dates as $d):
                            $isToday = ($d === $today_date);
                            $isWknd  = in_array((int) date('N', strtotime($d)), [6, 7], true);
                            $dCode   = date('D', strtotime($d));
                        ?>
                        <th class="py-2 px-1.5 text-center font-bold whitespace-nowrap min-w-[64px] <?= $isToday ? 'bg-blue-50 text-blue-700' : ($isWknd ? 'bg-rose-50/50 text-rose-700' : '') ?>">
                            <div class="text-[10px]"><?= esc($dayIdMap[$dCode] ?? $dCode) ?></div>
                            <div><?= date('d/m', strtotime($d)) ?></div>
                        </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($room_types as $rt):
                        $rtId = (int) $rt['id'];
                        $rtRooms = $rooms_by_type[$rtId] ?? [];
                    ?>
                    <tr class="bg-slate-100/80">
                        <td colspan="<?= count($dates) + 1 ?>" class="py-1.5 px-3 font-extrabold text-slate-700 text-[11px] uppercase tracking-wider">
                            <?= esc($rt['name']) ?> (<?= count($rtRooms) ?> Kamar)
                        </td>
                    </tr>
                    <?php foreach ($rtRooms as $rm):
                        $rmId = (int) $rm['id'];
                    ?>
                    <tr class="hover:bg-slate-50/60">
                        <td class="py-1.5 px-3 sticky left-0 bg-white z-10 border-r border-slate-200 whitespace-nowrap">
                            <span class="font-extrabold text-slate-800">RM <?= esc($rm['room_number']) ?></span>
                            <span class="ml-1.5 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9px] font-bold"><?= esc($rm['hk_code'] ?? '-') ?></span>
                        </td>
                        <?php foreach ($dates as $d):
                            $occ = $room_occ_map[$rmId][$d] ?? null;
                            if ($occ):
                                if ($occ['type'] === 'INHOUSE') {
                                    $cls = 'bg-blue-600 text-white';
                                    $lbl = 'IN';
                                    $tip = 'In-House: ' . $occ['guest_name'] . ' (' . $occ['booking_code'] . ')';
                                } elseif ($occ['type'] === 'RESERVED') {
                                    $cls = 'bg-sky-400 text-white';
                                    $lbl = 'RES';
                                    $tip = 'Reserved: ' . $occ['guest_name'] . ' (' . $occ['booking_code'] . ')';
                                } else {
                                    $cls = 'bg-rose-500 text-white';
                                    $lbl = $occ['type'];
                                    $tip = $occ['type'] . ': ' . ($occ['reason'] ?: 'Blocked');
                                }
                        ?>
                        <td class="p-0.5 text-center">
                            <div class="rounded-lg py-1 px-1 text-[10px] font-black truncate <?= $cls ?>" title="<?= esc($tip) ?>">
                                <?= esc($lbl) ?>
                            </div>
                        </td>
                        <?php else: ?>
                        <td class="p-0.5 text-center">
                            <a href="<?= base_url('front-office/reservation?tab=new&check_in=' . esc($d) . '&room_type_id=' . $rtId) ?>"
                               class="block rounded-lg py-1 px-1 text-[10px] font-semibold bg-emerald-50/60 text-emerald-700 hover:bg-emerald-100 border border-emerald-200/50"
                               title="Kosong — klik untuk buat reservasi <?= esc($rt['name']) ?> tgl <?= esc($d) ?>">
                                &bull;
                            </a>
                        </td>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div id="ri-detail-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h4 id="ri-modal-title" class="text-sm font-extrabold text-slate-800">Detail Room Inventory</h4>
                <p id="ri-modal-sub" class="text-xs text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" onclick="riCloseModal()" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-500 flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div id="ri-modal-body" class="p-5 overflow-y-auto space-y-4 text-xs"></div>
        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50 flex items-center justify-between">
            <a id="ri-modal-book-link" href="<?= base_url('front-office/reservation?tab=new') ?>"
               class="px-3.5 py-1.5 rounded-xl bg-blue-600 text-white font-bold text-xs hover:bg-blue-700 inline-flex items-center gap-1.5">
                <i class="fa-solid fa-plus"></i> Buat Reservasi Tipe Ini
            </a>
            <button type="button" onclick="riCloseModal()" class="px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 text-slate-700 font-bold text-xs hover:bg-slate-100">
                Tutup
            </button>
        </div>
    </div>
</div>

<script>
const riCellDetails = <?= json_encode($cell_details, JSON_UNESCAPED_UNICODE) ?>;

function riSwitchTab(tab) {
    const matrix = document.getElementById('ri-panel-matrix');
    const tape   = document.getElementById('ri-panel-tape');
    const btnM   = document.getElementById('btn-tab-matrix');
    const btnT   = document.getElementById('btn-tab-tape');
    if (tab === 'tape') {
        matrix.classList.add('hidden');
        tape.classList.remove('hidden');
        btnT.className = 'px-3.5 py-1.5 rounded-lg text-xs font-bold bg-white text-blue-700 shadow-sm';
        btnM.className = 'px-3.5 py-1.5 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900';
    } else {
        tape.classList.add('hidden');
        matrix.classList.remove('hidden');
        btnM.className = 'px-3.5 py-1.5 rounded-lg text-xs font-bold bg-white text-blue-700 shadow-sm';
        btnT.className = 'px-3.5 py-1.5 rounded-lg text-xs font-bold text-slate-600 hover:text-slate-900';
    }
}

function riEsc(str) {
    return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function riOpenCellDetail(key) {
    const d = riCellDetails[key];
    if (!d) return;
    const rtId = key.split('|')[0];
    document.getElementById('ri-modal-title').textContent = d.room_type + ' — ' + d.date;
    document.getElementById('ri-modal-sub').textContent =
        'Total: ' + d.total + ' | Salable: ' + d.salable + ' | Sold: ' + d.sold + ' | Available: ' + d.available;
    document.getElementById('ri-modal-book-link').href =
        '<?= base_url('front-office/reservation?tab=new') ?>&room_type_id=' + encodeURIComponent(rtId) + '&check_in=' + encodeURIComponent(d.date);

    let html = '';
    if (d.occupied && d.occupied.length > 0) {
        html += '<div><h5 class="font-extrabold text-slate-700 mb-2">Reservasi / Tamu In-House (' + d.occupied.length + ')</h5>';
        html += '<div class="border border-slate-200 rounded-xl overflow-hidden"><table class="w-full text-xs"><thead class="bg-slate-50 text-slate-500"><tr>' +
            '<th class="py-1.5 px-2.5 text-left">Booking</th><th class="py-1.5 px-2.5 text-left">Kamar</th><th class="py-1.5 px-2.5 text-left">Tamu</th><th class="py-1.5 px-2.5 text-left">Stay</th><th class="py-1.5 px-2.5 text-left">Status</th>' +
            '</tr></thead><tbody class="divide-y divide-slate-100">';
        d.occupied.forEach(o => {
            html += '<tr><td class="py-1.5 px-2.5 font-mono font-bold text-blue-700">' + riEsc(o.booking_code) + '</td>' +
                '<td class="py-1.5 px-2.5 font-bold">' + riEsc(o.room_number) + '</td>' +
                '<td class="py-1.5 px-2.5">' + riEsc(o.guest_name) + '</td>' +
                '<td class="py-1.5 px-2.5 text-slate-500">' + riEsc(o.check_in) + ' &rarr; ' + riEsc(o.check_out) + '</td>' +
                '<td class="py-1.5 px-2.5"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ' +
                (o.status === 'Checked-In' ? 'bg-blue-100 text-blue-700' : 'bg-sky-100 text-sky-700') + '">' + riEsc(o.status) + '</span></td></tr>';
        });
        html += '</tbody></table></div></div>';
    } else {
        html += '<div class="p-3 rounded-xl bg-emerald-50 text-emerald-700 font-semibold">Belum ada reservasi / hunian pada tanggal ini.</div>';
    }

    if (d.blocked && d.blocked.length > 0) {
        html += '<div><h5 class="font-extrabold text-rose-700 mb-2">Kamar Diblokir OOO / OOI (' + d.blocked.length + ')</h5><div class="space-y-1.5">';
        d.blocked.forEach(b => {
            html += '<div class="px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 flex items-center justify-between">' +
                '<span class="font-bold text-rose-800">RM ' + riEsc(b.room_number) + ' (' + riEsc(b.block_type) + ')</span>' +
                '<span class="text-rose-600">' + riEsc(b.reason || '-') + '</span></div>';
        });
        html += '</div></div>';
    }

    document.getElementById('ri-modal-body').innerHTML = html;
    document.getElementById('ri-detail-modal').classList.remove('hidden');
}

function riCloseModal() {
    document.getElementById('ri-detail-modal').classList.add('hidden');
}
</script>
<?= $this->endSection() ?>
