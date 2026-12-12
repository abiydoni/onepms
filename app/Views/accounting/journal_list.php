<?= $this->extend('layouts/main') ?>

<?php
$isId     = service('request')->getLocale() === 'id';
$filters  = $filters ?? [];
$counts   = $counts ?? ['all' => 0, 'room' => 0, 'fnb' => 0, 'other' => 0, 'payment' => 0];
$summary  = $summary ?? ['voucher_count' => 0, 'line_count' => 0, 'draft_vouchers' => 0, 'posted_vouchers' => 0, 'total_debit' => 0, 'total_credit' => 0, 'is_balanced' => true];
$activeCat = (string) ($filters['category'] ?? 'all');
$viewMode  = (string) ($filters['view'] ?? 'grouped');

$catMeta = [
    'room'    => ['label' => $isId ? 'Room' : 'Room',                   'badge' => 'bg-blue-50 text-blue-700 border-blue-200',       'icon' => 'cil-bed'],
    'fnb'     => ['label' => 'F&B',                                      'badge' => 'bg-amber-50 text-amber-800 border-amber-200',    'icon' => 'cil-restaurant'],
    'other'   => ['label' => $isId ? 'Other / Lainnya' : 'Other',       'badge' => 'bg-purple-50 text-purple-700 border-purple-200', 'icon' => 'cil-layers'],
    'payment' => ['label' => $isId ? 'Payment / Deposit' : 'Payment',   'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200','icon' => 'cil-wallet'],
];

$buildUrl = static function (array $override = []) use ($filters): string {
    $params = array_merge([
        'submitted' => '1',
        'date_from' => $filters['date_from'] ?? '',
        'date_to'   => $filters['date_to'] ?? '',
        'category'  => $filters['category'] ?? 'all',
        'status'    => $filters['status'] ?? 'ACTIVE',
        'coa_id'    => ! empty($filters['coa_id']) ? $filters['coa_id'] : '',
        'q'         => $filters['q'] ?? '',
        'view'      => $filters['view'] ?? 'grouped',
    ], $override);
    if (isset($override['preset'])) {
        unset($params['date_from'], $params['date_to']);
    }
    $clean = array_filter($params, static fn ($v) => $v !== '' && $v !== null);
    return base_url('accounting/journal-list') . (! empty($clean) ? '?' . http_build_query($clean) : '');
};
?>

<?= $this->section('title') ?><?= esc($title ?? 'Daftar Jurnal Transaksi') ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-2">
    <i class="cil-book text-pms-primary"></i>
    <span><?= esc($title ?? 'Daftar Jurnal Transaksi') ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2 print:hidden">
    <form method="post" action="<?= base_url('accounting/journal-list/sync') ?>" class="inline">
        <?= csrf_field() ?>
        <button type="submit"
                class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 inline-flex items-center gap-1.5"
                title="<?= $isId ? 'Pastikan seluruh transaksi folio & pembayaran sudah masuk jurnal sementara' : 'Backfill any unjournalized folio & payment rows' ?>">
            <i class="cil-sync"></i> <?= $isId ? 'Sinkronkan Jurnal' : 'Sync Journals' ?>
        </button>
    </form>
    <a href="<?= base_url('accounting/audit') ?>"
       class="bg-indigo-50 border border-indigo-200 text-indigo-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-indigo-100 inline-flex items-center gap-1.5">
        <i class="cil-moon"></i> <?= $isId ? 'Night Audit Running' : 'Night Audit Run' ?>
    </a>
    <button type="button" onclick="window.print()"
            class="bg-pms-primary text-white px-3.5 py-2 rounded-xl font-bold text-xs shadow-sm hover:opacity-90 inline-flex items-center gap-1.5">
        <i class="cil-print"></i> <?= $isId ? 'Cetak' : 'Print' ?>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2 print:hidden">
    <i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span>
</div>
<?php endif; ?>

<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2 print:hidden">
    <i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span>
</div>
<?php endif; ?>

<!-- KPI Summary Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-black uppercase text-slate-400 tracking-wider"><?= $isId ? 'Total Transaksi / Baris' : 'Vouchers / Lines' ?></div>
        <div class="mt-1 flex items-baseline gap-2">
            <span class="text-xl font-black text-slate-800 font-mono"><?= number_format((int) $summary['voucher_count']) ?></span>
            <span class="text-[11px] text-slate-500 font-semibold">(<?= number_format((int) $summary['line_count']) ?> <?= $isId ? 'baris' : 'lines' ?>)</span>
        </div>
        <div class="text-[10px] text-slate-400 mt-0.5">Business Date: <b class="text-slate-600"><?= esc($business_date ?? date('Y-m-d')) ?></b></div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-black uppercase text-slate-400 tracking-wider"><?= $isId ? 'Status Jurnal' : 'Journal Status' ?></div>
        <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
            <span class="px-2 py-0.5 rounded-full text-[10.5px] font-black bg-amber-50 text-amber-800 border border-amber-200">
                DRAFT: <?= (int) $summary['draft_vouchers'] ?>
            </span>
            <span class="px-2 py-0.5 rounded-full text-[10.5px] font-black bg-emerald-50 text-emerald-700 border border-emerald-200">
                POSTED: <?= (int) $summary['posted_vouchers'] ?>
            </span>
        </div>
        <div class="text-[10px] text-slate-400 mt-1">
            <?= $isId ? 'DRAFT dipecah & diposting saat Night Audit.' : 'DRAFT splits & posts on Night Audit.' ?>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-black uppercase text-slate-400 tracking-wider">Total Debit</div>
        <div class="mt-1 text-lg font-black text-slate-800 font-mono truncate">
            Rp <?= number_format((float) $summary['total_debit'], 0, ',', '.') ?>
        </div>
        <div class="text-[10px] text-slate-400 mt-0.5"><?= $isId ? 'Akumulasi sisi Debit' : 'Total Debit side' ?></div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="flex items-center justify-between gap-1">
            <span class="text-[10px] font-black uppercase text-slate-400 tracking-wider">Total Kredit</span>
            <?php if (! empty($summary['is_balanced'])): ?>
                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[9.5px] font-black border border-emerald-200">
                    <i class="cil-check"></i> <?= $isId ? 'Seimbang' : 'Balanced' ?>
                </span>
            <?php else: ?>
                <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 text-[9.5px] font-black border border-rose-200">
                    <i class="cil-warning"></i> <?= $isId ? 'Selisih' : 'Unbalanced' ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="mt-1 text-lg font-black text-pms-primary font-mono truncate">
            Rp <?= number_format((float) $summary['total_credit'], 0, ',', '.') ?>
        </div>
        <div class="text-[10px] text-slate-400 mt-0.5"><?= $isId ? 'Akumulasi sisi Kredit' : 'Total Credit side' ?></div>
    </div>
</div>

<!-- Category Tabs (All / Room / F&B / Other / Payment) -->
<div class="mb-3 flex flex-wrap items-center justify-between gap-2 print:hidden">
    <div class="flex flex-wrap items-center gap-1.5 text-xs">
        <?php
        $tabs = [
            'all'     => ['label' => $isId ? 'Semua Transaksi' : 'All Transactions', 'icon' => 'cil-list',       'count' => (int) $counts['all']],
            'room'    => ['label' => 'Room',                                          'icon' => 'cil-bed',        'count' => (int) $counts['room']],
            'fnb'     => ['label' => 'F&B',                                           'icon' => 'cil-restaurant', 'count' => (int) $counts['fnb']],
            'other'   => ['label' => $isId ? 'Other / Lainnya' : 'Other',             'icon' => 'cil-layers',     'count' => (int) $counts['other']],
            'payment' => ['label' => $isId ? 'Payment / Deposit' : 'Payment',         'icon' => 'cil-wallet',     'count' => (int) $counts['payment']],
        ];
        ?>
        <?php foreach ($tabs as $tk => $tb): ?>
            <?php $isAct = ($activeCat === $tk); ?>
            <a href="<?= $buildUrl(['category' => $tk]) ?>"
               class="px-3 py-1.5 rounded-xl font-bold inline-flex items-center gap-1.5 transition-colors <?= $isAct ? 'bg-pms-primary text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
                <i class="<?= $tb['icon'] ?>"></i>
                <span><?= esc($tb['label']) ?></span>
                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-black <?= $isAct ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' ?>">
                    <?= $tb['count'] ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- View Mode Switch -->
    <div class="inline-flex items-center rounded-xl bg-white border border-slate-200 p-0.5 text-[11px] font-bold">
        <a href="<?= $buildUrl(['view' => 'grouped']) ?>"
           class="px-2.5 py-1 rounded-lg inline-flex items-center gap-1 <?= $viewMode === 'grouped' ? 'bg-slate-800 text-white' : 'text-slate-600 hover:bg-slate-50' ?>">
            <i class="cil-view-module"></i> <?= $isId ? 'Per Voucher' : 'By Voucher' ?>
        </a>
        <a href="<?= $buildUrl(['view' => 'flat']) ?>"
           class="px-2.5 py-1 rounded-lg inline-flex items-center gap-1 <?= $viewMode === 'flat' ? 'bg-slate-800 text-white' : 'text-slate-600 hover:bg-slate-50' ?>">
            <i class="cil-spreadsheet"></i> <?= $isId ? 'Tabel Datar' : 'Flat Table' ?>
        </a>
    </div>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= base_url('accounting/journal-list') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3.5 mb-4 shadow-sm space-y-2.5 text-xs print:hidden">
    <input type="hidden" name="submitted" value="1">
    <input type="hidden" name="category" value="<?= esc($activeCat) ?>">
    <input type="hidden" name="view" value="<?= esc($viewMode) ?>">

    <div class="flex flex-wrap items-center gap-2">
        <!-- Quick Date Presets -->
        <div class="flex flex-wrap items-center gap-1">
            <?php
            $presets = [
                'today' => $isId ? 'Hari Ini' : 'Today',
                '7d'    => $isId ? '7 Hari' : '7 Days',
                'month' => $isId ? 'Bulan Ini' : 'This Month',
                'all'   => $isId ? 'Semua Tanggal' : 'All Dates',
            ];
            ?>
            <?php foreach ($presets as $pk => $pl): ?>
                <a href="<?= $buildUrl(['preset' => $pk]) ?>"
                   class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition-colors <?= ($filters['preset'] ?? '') === $pk ? 'bg-blue-50 text-pms-primary border border-blue-200' : 'bg-slate-50 text-slate-600 border border-slate-200 hover:bg-slate-100' ?>">
                    <?= esc($pl) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="flex items-center gap-1.5">
            <input type="date" name="date_from" value="<?= esc($filters['date_from'] ?? '') ?>"
                   class="px-2.5 py-1.5 border border-slate-200 rounded-xl bg-white text-xs">
            <span class="text-slate-400 font-bold">→</span>
            <input type="date" name="date_to" value="<?= esc($filters['date_to'] ?? '') ?>"
                   class="px-2.5 py-1.5 border border-slate-200 rounded-xl bg-white text-xs">
        </div>

        <select name="status" class="px-2.5 py-1.5 border border-slate-200 rounded-xl bg-white text-xs font-semibold">
            <?php $st = (string) ($filters['status'] ?? 'ACTIVE'); ?>
            <option value="ACTIVE" <?= $st === 'ACTIVE' ? 'selected' : '' ?>><?= $isId ? 'Aktif (Draft + Posted)' : 'Active (Draft + Posted)' ?></option>
            <option value="DRAFT"  <?= $st === 'DRAFT' ? 'selected' : '' ?>><?= $isId ? 'DRAFT (Jurnal Sementara)' : 'DRAFT (Temporary)' ?></option>
            <option value="POSTED" <?= $st === 'POSTED' ? 'selected' : '' ?>><?= $isId ? 'POSTED (Jurnal Resmi)' : 'POSTED (Official)' ?></option>
            <option value="VOIDED" <?= $st === 'VOIDED' ? 'selected' : '' ?>>VOIDED</option>
            <option value="ALL"    <?= $st === 'ALL' ? 'selected' : '' ?>><?= $isId ? 'Semua Status' : 'All Statuses' ?></option>
        </select>

        <select name="coa_id" class="px-2.5 py-1.5 border border-slate-200 rounded-xl bg-white text-xs max-w-[220px]">
            <option value=""><?= $isId ? 'Semua Akun COA' : 'All COA Accounts' ?></option>
            <?php foreach ($coas ?? [] as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= (int) ($filters['coa_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= esc($c['code'] . ' — ' . ($isId && ! empty($c['name_id']) ? $c['name_id'] : $c['name'])) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
               placeholder="<?= $isId ? 'Cari booking, kamar, COA, keterangan...' : 'Search booking, room, COA, description...' ?>"
               class="flex-1 min-w-[180px] px-3 py-1.5 border border-slate-200 rounded-xl bg-white text-xs">

        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-pms-primary text-white font-bold text-xs hover:opacity-90 inline-flex items-center gap-1">
            <i class="cil-search"></i> <?= $isId ? 'Filter' : 'Filter' ?>
        </button>
    </div>
</form>

<?php if (empty($vouchers)): ?>
<div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center text-slate-400 shadow-sm">
    <i class="cil-book text-4xl mb-2 block opacity-50"></i>
    <div class="font-bold text-slate-600 text-sm mb-1">
        <?= $isId ? 'Belum ada jurnal transaksi pada filter ini' : 'No transaction journals found for this filter' ?>
    </div>
    <p class="text-xs max-w-md mx-auto">
        <?= $isId
            ? 'Jurnal otomatis terbentuk ke Jurnal Sementara (DRAFT) setiap kali ada posting Room Charge, F&B, Extra Charge, Pembayaran, atau Check-Out, lalu otomatis dipecah & difinalisasi saat Night Audit Running.'
            : 'Journals are automatically generated as Temporary (DRAFT) whenever Room Charges, F&B, Extra Charges, Payments, or Check-Outs occur, then split & finalized during Night Audit.' ?>
    </p>
</div>

<?php elseif ($viewMode === 'grouped'): ?>
<!-- GROUPED BY VOUCHER / TRANSACTION VIEW -->
<div class="space-y-3">
    <?php foreach ($vouchers as $v): ?>
    <?php
        $cm       = $catMeta[$v['primary_category']] ?? $catMeta['other'];
        $stBadge  = match ($v['status']) {
            'POSTED' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            'VOIDED' => 'bg-slate-100 text-slate-500 border-slate-200 line-through',
            default  => 'bg-amber-50 text-amber-800 border-amber-200',
        };
        $stLabel  = match ($v['status']) {
            'POSTED' => $isId ? 'POSTED (Resmi)' : 'POSTED',
            'VOIDED' => 'VOIDED',
            default  => $isId ? 'DRAFT (Sementara)' : 'DRAFT',
        };
        $refLabel = $v['reference_type'] . ($v['reference_id'] > 0 ? ' #' . $v['reference_id'] : '');
    ?>
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <!-- Voucher Header -->
        <div class="px-4 py-2.5 bg-slate-50/90 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                <span class="px-2 py-0.5 rounded-lg border font-black text-[10px] inline-flex items-center gap-1 <?= $cm['badge'] ?>">
                    <i class="<?= $cm['icon'] ?>"></i> <?= esc($cm['label']) ?>
                </span>
                <span class="px-2 py-0.5 rounded-lg border font-bold text-[10px] <?= $stBadge ?>">
                    <?= esc($stLabel) ?>
                </span>
                <?php if (! empty($v['has_breakdown'])): ?>
                    <span class="px-2 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 font-bold text-[10px]">
                        <i class="cil-gift"></i> <?= $isId ? 'Split Breakdown' : 'Breakdown Split' ?>
                    </span>
                <?php endif; ?>
                <span class="font-mono font-bold text-slate-600 text-[11px]"><?= esc($v['audit_date']) ?></span>
                <span class="text-slate-300">•</span>
                <span class="font-mono text-[10.5px] text-slate-500"><?= esc($refLabel) ?></span>
                <?php if (! empty($v['booking_code'])): ?>
                    <span class="text-slate-300">•</span>
                    <?php if (! empty($v['reservation_id'])): ?>
                        <a href="<?= base_url('front-office/folio/' . (int) $v['reservation_id']) ?>"
                           class="font-mono font-black text-pms-primary hover:underline">
                            <?= esc($v['booking_code']) ?>
                        </a>
                    <?php else: ?>
                        <b class="font-mono text-slate-700"><?= esc($v['booking_code']) ?></b>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if (! empty($v['room_number'])): ?>
                    <span class="px-1.5 py-0.2 rounded bg-slate-800 text-white font-mono font-bold text-[10px]">RM <?= esc($v['room_number']) ?></span>
                <?php endif; ?>
                <?php if (! empty($v['group_name'])): ?>
                    <span class="text-[11px] font-semibold text-slate-600 truncate max-w-[200px]">(<?= esc($v['group_name']) ?>)</span>
                <?php endif; ?>
            </div>

            <div class="flex items-center gap-2 shrink-0 text-[11px]">
                <span class="text-slate-400">
                    <?= ! empty($v['created_at']) ? date('H:i', strtotime($v['created_at'])) : '' ?> • <?= esc($v['created_by_name']) ?>
                </span>
                <span class="px-2 py-0.5 rounded-lg font-mono font-black <?= $v['is_balanced'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' ?>">
                    Rp <?= number_format((float) max($v['total_debit'], $v['total_credit']), 0, ',', '.') ?>
                </span>
            </div>
        </div>

        <!-- Voucher Double-Entry Lines -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-100 text-[10px] font-bold uppercase text-slate-400">
                        <th class="px-4 py-1.5 w-24">COA</th>
                        <th class="px-3 py-1.5 w-56"><?= $isId ? 'Nama Akun (USALI)' : 'Account Name (USALI)' ?></th>
                        <th class="px-3 py-1.5"><?= $isId ? 'Keterangan Transaksi' : 'Description' ?></th>
                        <th class="px-3 py-1.5 text-right w-32">Debit</th>
                        <th class="px-4 py-1.5 text-right w-32">Kredit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100/80">
                    <?php foreach ($v['lines'] as $ln): ?>
                    <?php
                        $dr         = (float) ($ln['debit'] ?? 0);
                        $cr         = (float) ($ln['credit'] ?? 0);
                        $isCredit   = ($cr > 0 && $dr <= 0);
                        $isSplitRow = str_starts_with((string) ($ln['description'] ?? ''), 'Breakdown [');
                        $coaDisplay = ($isId && ! empty($ln['coa_name_id'])) ? $ln['coa_name_id'] : ($ln['coa_name'] ?? '-');
                    ?>
                    <tr class="<?= $isSplitRow ? 'bg-amber-50/40' : 'hover:bg-slate-50/60' ?>">
                        <td class="px-4 py-1.5 font-mono font-bold text-slate-700 whitespace-nowrap">
                            <?= esc($ln['coa_code'] ?? '-') ?>
                        </td>
                        <td class="px-3 py-1.5 <?= $isCredit ? 'pl-6 text-slate-700' : 'font-bold text-slate-800' ?>">
                            <?= esc($coaDisplay) ?>
                        </td>
                        <td class="px-3 py-1.5 text-slate-600 text-[11.5px]">
                            <?php if ($isSplitRow): ?>
                                <span class="inline-block px-1.5 py-0.2 mr-1 rounded bg-amber-100 text-amber-800 font-bold text-[9.5px]">SPLIT</span>
                            <?php endif; ?>
                            <?= esc($ln['description'] ?? '-') ?>
                        </td>
                        <td class="px-3 py-1.5 text-right font-mono <?= $dr > 0 ? 'font-bold text-slate-800' : 'text-slate-300' ?> whitespace-nowrap">
                            <?= $dr > 0 ? 'Rp ' . number_format($dr, 0, ',', '.') : '—' ?>
                        </td>
                        <td class="px-4 py-1.5 text-right font-mono <?= $cr > 0 ? 'font-bold text-pms-primary' : 'text-slate-300' ?> whitespace-nowrap">
                            <?= $cr > 0 ? 'Rp ' . number_format($cr, 0, ',', '.') : '—' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-slate-50/70 border-t border-slate-200/70 text-[11px] font-black">
                    <tr>
                        <td colspan="3" class="px-4 py-1.5 text-right text-slate-500">
                            <?= $isId ? 'Total Voucher' : 'Voucher Total' ?>
                        </td>
                        <td class="px-3 py-1.5 text-right font-mono text-slate-800 whitespace-nowrap">
                            Rp <?= number_format((float) $v['total_debit'], 0, ',', '.') ?>
                        </td>
                        <td class="px-4 py-1.5 text-right font-mono text-pms-primary whitespace-nowrap">
                            Rp <?= number_format((float) $v['total_credit'], 0, ',', '.') ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php else: ?>
<!-- FLAT LEDGER TABLE VIEW -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[10.5px] font-black text-slate-500 uppercase tracking-wider">
                    <th class="px-3 py-2.5 whitespace-nowrap"><?= $isId ? 'Tanggal' : 'Date' ?></th>
                    <th class="px-3 py-2.5 whitespace-nowrap"><?= $isId ? 'Ref / Booking' : 'Ref / Booking' ?></th>
                    <th class="px-3 py-2.5"><?= $isId ? 'Sumber' : 'Source' ?></th>
                    <th class="px-3 py-2.5">Status</th>
                    <th class="px-3 py-2.5">COA &amp; <?= $isId ? 'Akun' : 'Account' ?></th>
                    <th class="px-3 py-2.5"><?= $isId ? 'Keterangan' : 'Description' ?></th>
                    <th class="px-3 py-2.5 text-right">Debit</th>
                    <th class="px-3 py-2.5 text-right">Kredit</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($lines as $ln): ?>
                <?php
                    $dr          = (float) ($ln['debit'] ?? 0);
                    $cr          = (float) ($ln['credit'] ?? 0);
                    $isCredit    = ($cr > 0 && $dr <= 0);
                    $pairIdx     = (int) ($ln['_pair_idx'] ?? 1);
                    $isPairFirst = ! empty($ln['_pair_first']);
                    $pairBg      = ($pairIdx % 2 === 0) ? 'bg-slate-50/70' : 'bg-white';
                    $pairBorder  = ($isPairFirst && $pairIdx > 1) ? 'border-t-2 border-slate-300/90' : '';
                    $cm          = $catMeta[$ln['voucher_category'] ?? 'other'] ?? $catMeta['other'];
                    $stCls       = match ($ln['status'] ?? 'DRAFT') {
                        'POSTED' => 'bg-emerald-50 text-emerald-700',
                        'VOIDED' => 'bg-slate-100 text-slate-500 line-through',
                        default  => 'bg-amber-50 text-amber-800',
                    };
                    $coaDisplay = ($isId && ! empty($ln['coa_name_id'])) ? $ln['coa_name_id'] : ($ln['coa_name'] ?? '-');
                ?>
                <tr class="<?= $pairBg ?> <?= $pairBorder ?> hover:bg-blue-50/40 transition-colors">
                    <td class="px-3 py-2 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                        <?php if ($isPairFirst): ?>
                            <span class="font-bold text-slate-700"><?= esc($ln['audit_date']) ?></span>
                        <?php else: ?>
                            <span class="text-slate-300">↳</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-3 py-2 whitespace-nowrap">
                        <?php if ($isPairFirst): ?>
                            <div class="font-mono text-[10.5px] text-slate-500"><?= esc(($ln['reference_type'] ?? '') . (! empty($ln['reference_id']) ? ' #' . $ln['reference_id'] : '')) ?></div>
                            <?php if (! empty($ln['resolved_booking_code'])): ?>
                                <a href="<?= base_url('front-office/folio/' . (int) $ln['resolved_res_id']) ?>" class="font-mono font-bold text-[11px] text-pms-primary hover:underline">
                                    <?= esc($ln['resolved_booking_code']) ?>
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="font-mono text-[10px] text-slate-400"><?= esc(($ln['reference_type'] ?? '') . (! empty($ln['reference_id']) ? ' #' . $ln['reference_id'] : '')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-3 py-2 whitespace-nowrap">
                        <?php if ($isPairFirst): ?>
                            <span class="px-2 py-0.5 rounded border text-[10px] font-bold <?= $cm['badge'] ?>"><?= esc($cm['label']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-3 py-2 whitespace-nowrap">
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-black <?= $stCls ?>"><?= esc($ln['status'] ?? 'DRAFT') ?></span>
                    </td>
                    <td class="px-3 py-2 <?= $isCredit ? 'pl-8' : '' ?>">
                        <span class="font-mono font-bold <?= $isCredit ? 'text-slate-700' : 'text-slate-900' ?>"><?= esc($ln['coa_code'] ?? '-') ?></span>
                        <span class="<?= $isCredit ? 'text-slate-600' : 'font-bold text-slate-800' ?> ml-1"><?= esc($coaDisplay) ?></span>
                    </td>
                    <td class="px-3 py-2 text-slate-600 text-[11.5px]"><?= esc($ln['description'] ?? '-') ?></td>
                    <td class="px-3 py-2 text-right font-mono <?= $dr > 0 ? 'font-bold text-slate-800' : 'text-slate-300' ?> whitespace-nowrap">
                        <?= $dr > 0 ? 'Rp ' . number_format($dr, 0, ',', '.') : '—' ?>
                    </td>
                    <td class="px-3 py-2 text-right font-mono <?= $cr > 0 ? 'font-bold text-pms-primary' : 'text-slate-300' ?> whitespace-nowrap">
                        <?= $cr > 0 ? 'Rp ' . number_format($cr, 0, ',', '.') : '—' ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="bg-slate-50 border-t-2 border-slate-200 font-black text-xs">
                <tr>
                    <td colspan="6" class="px-3 py-2.5 text-right text-slate-600 uppercase">Total</td>
                    <td class="px-3 py-2.5 text-right font-mono text-slate-800 whitespace-nowrap">Rp <?= number_format((float) $summary['total_debit'], 0, ',', '.') ?></td>
                    <td class="px-3 py-2.5 text-right font-mono text-pms-primary whitespace-nowrap">Rp <?= number_format((float) $summary['total_credit'], 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>
