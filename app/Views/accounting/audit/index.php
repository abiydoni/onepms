<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-2">
    <i class="cil-media-play text-pms-primary"></i>
    <span><?= esc(ld('App.na_run_title')) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('accounting/journal-list?status=DRAFT') ?>"
       class="px-3.5 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 hover:bg-amber-100 text-xs font-bold inline-flex items-center gap-1.5">
        <i class="cil-book"></i> <?= service('request')->getLocale() === 'id' ? 'Jurnal Sementara' : 'Draft Journals' ?>
    </a>
    <a href="<?= base_url('front-office/audit-checklist') ?>"
       class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold">
        <?= esc(ld('App.na_checklist_title')) ?>
    </a>
    <a href="<?= base_url('front-office/night-audit-report') ?>"
       class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-bold">
        <?= esc(ld('App.na_report_title')) ?>
    </a>
    <a href="<?= base_url('setup/system?tab=backup') ?>"
       class="px-3.5 py-2 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 hover:bg-emerald-100 text-xs font-bold inline-flex items-center gap-1.5">
        <i class="cil-cloud-download"></i> <?= service('request')->getLocale() === 'id' ? 'Kelola Backup' : 'Manage Backups' ?>
    </a>
    <?php if (! empty($is_superadmin)): ?>
        <button type="button" onclick="pmsOpenModal('modal-sandbox-reset')"
                class="px-3.5 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 text-xs font-bold inline-flex items-center gap-1.5">
            <i class="cil-reload"></i> <?= service('request')->getLocale() === 'id' ? 'Reset Uji Coba & Backdate' : 'Testing Reset & Backdate' ?>
        </button>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isId          = service('request')->getLocale() === 'id';
$preAudit      = $preAudit ?? [];
$txSummary     = $preAudit['tx_summary'] ?? [
    'room' => ['count' => 0, 'amount' => 0],
    'fnb' => ['count' => 0, 'amount' => 0],
    'other' => ['count' => 0, 'amount' => 0],
    'payment' => ['count' => 0, 'amount' => 0],
];
$missingJr     = $preAudit['missing_journals'] ?? ['missing_folios' => 0, 'missing_payments' => 0, 'total' => 0];
$draftBal      = $preAudit['draft_balance'] ?? ['balanced' => true, 'diff' => 0];
$futureCi      = $preAudit['future_checked_in'] ?? [];
$hardBlockers   = $hardBlockers ?? [];
$softWarnings   = $softWarnings ?? [];
$preAuditBackup = $preAuditBackup ?? null;
$hasBackup      = ! empty($preAuditBackup);
$hasHardBlock   = ! empty($hardBlockers);
$hasSoftWarn    = ! empty($softWarnings);

$naStepDefs = [
    1 => [
        'title' => $isId ? 'Verifikasi Tanggal Bisnis & Anti Double-Run' : 'Verify Business Date & Anti Double-Run',
        'desc'  => $isId ? 'Memastikan tanggal bisnis aktif valid dan belum pernah ditutup Night Audit.' : 'Ensure active business date is valid and not already audited.',
    ],
    2 => [
        'title' => $isId ? 'Cek Pending Arrivals & Tamu Due-Out / Overdue' : 'Check Pending Arrivals & Due-Out / Overdue Guests',
        'desc'  => $isId ? 'Memeriksa reservasi kedatangan & keberangkatan yang tertunda pada tanggal bisnis.' : 'Check unresolved arrivals and due-out departures on business date.',
    ],
    3 => [
        'title' => $isId ? 'Validasi Kamar In-House & Tarif Malam Ini' : 'Validate In-House Rooms & Nightly Rates',
        'desc'  => $isId ? 'Memastikan seluruh kamar In-House sudah terpasang nomor kamar & siap di-charge.' : 'Verify physical room assignments and eligible nightly room charges.',
    ],
    4 => [
        'title' => $isId ? 'Audit Transaksi Harian (Room, F&B, Other, Payment)' : 'Audit Daily Transactions (Room, F&B, Other, Payment)',
        'desc'  => $isId ? 'Memeriksa kelengkapan folio & pembayaran serta antrian auto-sweep jurnal.' : 'Verify all folio charges & payments and missing-journal sweep queue.',
    ],
    5 => [
        'title' => $isId ? 'Verifikasi Keseimbangan Jurnal Sementara (Trial Balance)' : 'Verify Temporary Journal Trial Balance',
        'desc'  => $isId ? 'Memastikan Total Debit = Total Kredit untuk seluruh jurnal DRAFT sebelum tutup buku.' : 'Ensure Total Debit equals Total Credit across all DRAFT vouchers.',
    ],
    6 => [
        'title' => $isId ? 'Verifikasi Backup Database Pra-Running System (Wajib)' : 'Verify Pre-Running System Database Backup (Mandatory)',
        'desc'  => $isId ? 'Memastikan file backup SQL untuk tanggal bisnis ini sudah tersimpan aman sebelum perubahan data.' : 'Ensure a full SQL backup snapshot exists for this business date before modifying data.',
    ],
    7 => [
        'title' => $isId ? 'Posting Room Charge, Ekstrak Tax/Service & Pecah Breakdown USALI' : 'Post Room Charges, Extract Tax/Service & Split USALI Breakdowns',
        'desc'  => $isId ? 'Memposting room charge, auto-sweep, ekstrak PB1/Service Nett, pecah paket, dan finalisasi GL POSTED.' : 'Post charges, sweep missing items, extract Nett tax/service, split packages & post GL.',
    ],
    8 => [
        'title' => $isId ? 'Transisi Status Housekeeping (OC / OR → OD) & Log Audit' : 'Housekeeping Transition (OC / OR → OD) & Audit Log Snapshot',
        'desc'  => $isId ? 'Mengubah kamar terisi menjadi Occupied Dirty (OD) & menyimpan snapshot occupancy.' : 'Update occupied rooms to Occupied Dirty (OD) and record occupancy snapshot.',
    ],
    9 => [
        'title' => $isId ? 'Penggantian Tanggal Bisnis (+1 Hari) & Sinkronisasi Sistem' : 'Roll Business Date Forward (+1 Day) & Sync System',
        'desc'  => $isId ? 'Memajukan tanggal bisnis hotel ke hari berikutnya dan memperbarui status bar.' : 'Advance hotel business date to the next day and refresh status bar.',
    ],
];
?>
<style>
@keyframes na-stripe-move {
    0%   { background-position: 0 0; }
    100% { background-position: 36px 0; }
}
.na-bar-animated {
    background-image: linear-gradient(
        -45deg,
        rgba(255, 255, 255, 0.22) 25%,
        transparent 25%,
        transparent 50%,
        rgba(255, 255, 255, 0.22) 50%,
        rgba(255, 255, 255, 0.22) 75%,
        transparent 75%,
        transparent
    );
    background-size: 36px 36px;
    animation: na-stripe-move 0.9s linear infinite;
}
</style>

<!-- Daily Transaction Verification Strip (Room / F&B / Other / Payment + Balance Status) -->
<div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-5 text-xs">
    <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
        <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider flex items-center justify-between">
            <span><?= $isId ? 'Transaksi Room' : 'Room Charges' ?></span>
            <i class="cil-bed text-pms-primary"></i>
        </div>
        <div class="text-sm font-black font-mono text-slate-900 mt-1">
            Rp <?= number_format((float) $txSummary['room']['amount'] + (float) $estRevenue, 0, ',', '.') ?>
        </div>
        <div class="text-[10px] text-slate-500 mt-0.5">
            <?= (int) $txSummary['room']['count'] ?> <?= $isId ? 'di folio' : 'in folio' ?> • <?= (int) $unpostedCount ?> <?= $isId ? 'akan diposting' : 'to post' ?>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
        <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider flex items-center justify-between">
            <span><?= $isId ? 'Transaksi F&B' : 'F&B Revenue' ?></span>
            <i class="cil-restaurant text-amber-600"></i>
        </div>
        <div class="text-sm font-black font-mono text-slate-900 mt-1">
            Rp <?= number_format((float) $txSummary['fnb']['amount'], 0, ',', '.') ?>
        </div>
        <div class="text-[10px] text-slate-500 mt-0.5"><?= (int) $txSummary['fnb']['count'] ?> <?= $isId ? 'transaksi aktif' : 'active items' ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
        <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider flex items-center justify-between">
            <span><?= $isId ? 'Transaksi Lainnya' : 'Other Charges' ?></span>
            <i class="cil-tags text-indigo-600"></i>
        </div>
        <div class="text-sm font-black font-mono text-slate-900 mt-1">
            Rp <?= number_format((float) $txSummary['other']['amount'], 0, ',', '.') ?>
        </div>
        <div class="text-[10px] text-slate-500 mt-0.5"><?= (int) $txSummary['other']['count'] ?> <?= $isId ? 'transaksi aktif' : 'active items' ?></div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
        <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider flex items-center justify-between">
            <span><?= $isId ? 'Pembayaran / Deposit' : 'Payments' ?></span>
            <i class="cil-wallet text-emerald-600"></i>
        </div>
        <div class="text-sm font-black font-mono text-emerald-700 mt-1">
            Rp <?= number_format((float) $txSummary['payment']['amount'], 0, ',', '.') ?>
        </div>
        <div class="text-[10px] text-slate-500 mt-0.5"><?= (int) $txSummary['payment']['count'] ?> <?= $isId ? 'pembayaran' : 'payments' ?></div>
    </div>
    <div class="bg-white rounded-xl border <?= ! empty($draftBal['balanced']) ? 'border-emerald-200 bg-emerald-50/40' : 'border-rose-300 bg-rose-50/60' ?> p-3.5 shadow-sm col-span-2 md:col-span-1">
        <div class="text-[10px] font-black text-slate-500 uppercase tracking-wider flex items-center justify-between">
            <span><?= $isId ? 'Cek Keseimbangan' : 'Trial Balance' ?></span>
            <i class="<?= ! empty($draftBal['balanced']) ? 'cil-check-circle text-emerald-600' : 'cil-warning text-rose-600' ?>"></i>
        </div>
        <div class="text-sm font-black mt-1 <?= ! empty($draftBal['balanced']) ? 'text-emerald-700' : 'text-rose-700' ?>">
            <?= ! empty($draftBal['balanced']) ? ($isId ? 'BALANCE (OK)' : 'BALANCED') : ($isId ? 'TIDAK BALANCE' : 'UNBALANCED') ?>
        </div>
        <div class="text-[10px] text-slate-500 mt-0.5">
            <?php if ((int) $missingJr['total'] > 0): ?>
                <span class="text-amber-700 font-bold"><?= (int) $missingJr['total'] ?> <?= $isId ? 'tx akan di-auto-sweep' : 'tx will auto-sweep' ?></span>
            <?php else: ?>
                <?= $isId ? 'Semua folio terjurnal' : 'All folios journalized' ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($hasHardBlock || $hasSoftWarn || ! empty($futureCi)): ?>
<div class="mb-5 space-y-2.5 text-xs">
    <?php if ($hasHardBlock): ?>
        <div class="bg-rose-50 border border-rose-200 rounded-2xl p-4 text-rose-900">
            <div class="font-black flex items-center gap-1.5 mb-1.5">
                <i class="cil-ban text-rose-600"></i>
                <?= $isId ? 'Night Audit Diblokir — Wajib Diselesaikan Terlebih Dahulu:' : 'Night Audit Blocked — Must Resolve First:' ?>
            </div>
            <ul class="list-disc pl-5 space-y-1 text-[11px]">
                <?php foreach ($hardBlockers as $hb): ?>
                    <li><?= esc($hb) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($hasSoftWarn): ?>
        <?php
        $warnArrs = $preAudit['pending_arrivals'] ?? [];
        $warnDues = $preAudit['due_outs'] ?? [];
        ?>
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-amber-900 space-y-2.5">
            <div class="font-black flex items-center justify-between gap-2">
                <span class="flex items-center gap-1.5">
                    <i class="cil-warning text-amber-600"></i>
                    <?= $isId ? 'Peringatan Tanggal Check-In & Check-Out (Pre-Audit):' : 'Check-In & Check-Out Date Warnings (Pre-Audit):' ?>
                </span>
                <a href="<?= base_url('front-office/audit-checklist') ?>" class="text-[11px] font-bold text-amber-800 underline hover:text-amber-950">
                    <?= $isId ? 'Lihat Detail Checklist →' : 'Inspect Checklist →' ?>
                </a>
            </div>
            <ul class="list-disc pl-5 space-y-1 text-[11px]">
                <?php foreach ($softWarnings as $sw): ?>
                    <li><?= esc($sw) ?></li>
                <?php endforeach; ?>
            </ul>

            <?php if (! empty($warnArrs) || ! empty($warnDues)): ?>
                <div class="bg-white/90 rounded-xl border border-amber-200 overflow-x-auto">
                    <table class="w-full text-left border-collapse text-[11px]">
                        <thead class="bg-amber-100/60 border-b border-amber-200 text-[10px] font-black text-amber-900 uppercase">
                            <tr>
                                <th class="px-3 py-1.5"><?= $isId ? 'Jenis' : 'Type' ?></th>
                                <th class="px-3 py-1.5"><?= esc(ld('App.booking_code')) ?> / <?= esc(ld('App.guest_name')) ?></th>
                                <th class="px-3 py-1.5 text-center"><?= esc(ld('App.room_short')) ?></th>
                                <th class="px-3 py-1.5 text-center">Check-In</th>
                                <th class="px-3 py-1.5 text-center">Check-Out</th>
                                <th class="px-3 py-1.5 text-right"><?= esc(ld('App.actions')) ?></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-amber-100">
                            <?php foreach ($warnArrs as $pa): ?>
                                <?php $paName = ! empty($pa['group_name']) ? $pa['group_name'] : trim(($pa['first_name'] ?? '') . ' ' . ($pa['last_name'] ?? '')); ?>
                                <tr>
                                    <td class="px-3 py-1.5 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-black text-[9.5px] uppercase"><?= $isId ? 'Belum Check-In' : 'Pending CI' ?></span>
                                    </td>
                                    <td class="px-3 py-1.5">
                                        <span class="font-mono font-bold text-pms-primary"><?= esc($pa['booking_code']) ?></span>
                                        <span class="text-slate-700 font-semibold ml-1"><?= esc($paName) ?></span>
                                    </td>
                                    <td class="px-3 py-1.5 text-center font-mono font-bold text-slate-700"><?= esc($pa['room_numbers'] ?: '—') ?></td>
                                    <td class="px-3 py-1.5 text-center font-mono font-bold text-rose-700 whitespace-nowrap"><?= date('d M Y', strtotime($pa['check_in_date'])) ?></td>
                                    <td class="px-3 py-1.5 text-center font-mono text-slate-600 whitespace-nowrap"><?= date('d M Y', strtotime($pa['check_out_date'])) ?></td>
                                    <td class="px-3 py-1.5 text-right whitespace-nowrap">
                                        <a href="<?= base_url('front-office/check-in?tab=arrival&q=' . urlencode($pa['booking_code'])) ?>"
                                           class="px-2 py-0.5 rounded bg-emerald-600 text-white font-bold text-[10px] hover:bg-emerald-700">Check-In / No-Show</a>
                                        <a href="<?= base_url('front-office/reservation/' . $pa['id']) ?>"
                                           class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] hover:bg-slate-200 ml-1">Detail</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php foreach ($warnDues as $do): ?>
                                <?php $doName = ! empty($do['group_name']) ? $do['group_name'] : trim(($do['first_name'] ?? '') . ' ' . ($do['last_name'] ?? '')); ?>
                                <tr>
                                    <td class="px-3 py-1.5 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-black text-[9.5px] uppercase"><?= $isId ? 'Jatuh Tempo CO' : 'Due-Out' ?></span>
                                    </td>
                                    <td class="px-3 py-1.5">
                                        <span class="font-mono font-bold text-rose-700"><?= esc($do['booking_code']) ?></span>
                                        <span class="text-slate-700 font-semibold ml-1"><?= esc($doName) ?></span>
                                    </td>
                                    <td class="px-3 py-1.5 text-center font-mono font-bold text-slate-800"><?= esc($do['room_numbers'] ?: '—') ?></td>
                                    <td class="px-3 py-1.5 text-center font-mono text-slate-600 whitespace-nowrap"><?= date('d M Y', strtotime($do['check_in_date'])) ?></td>
                                    <td class="px-3 py-1.5 text-center font-mono font-bold text-rose-700 whitespace-nowrap"><?= date('d M Y', strtotime($do['check_out_date'])) ?></td>
                                    <td class="px-3 py-1.5 text-right whitespace-nowrap">
                                        <a href="<?= base_url('front-office/folio/' . $do['id']) ?>"
                                           class="px-2 py-0.5 rounded bg-rose-600 text-white font-bold text-[10px] hover:bg-rose-700">Folio / CO</a>
                                        <a href="<?= base_url('front-office/reservation/' . $do['id']) ?>"
                                           class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] hover:bg-slate-200 ml-1"><?= $isId ? 'Extend / Detail' : 'Extend / Detail' ?></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (! empty($futureCi)): ?>
        <div class="bg-sky-50 border border-sky-200 rounded-2xl px-4 py-3 text-sky-900 text-[11px] flex items-start gap-2">
            <i class="cil-info text-sky-600 mt-0.5"></i>
            <div>
                <strong><?= count($futureCi) ?> <?= $isId ? 'reservasi Checked-In bertanggal Check-In masa depan' : 'future-dated Checked-In reservation(s)' ?></strong>
                (<?= esc(implode(', ', array_map(static fn ($f) => $f['booking_code'] . ' (' . $f['check_in_date'] . ')', $futureCi))) ?>)
                <?= $isId
                    ? "tidak akan di-charge pada tanggal bisnis {$auditDate} dan baru ditagih mulai tanggal Check-In masing-masing."
                    : "will not be charged on business date {$auditDate} and will start billing on their check-in date." ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <!-- Left Column: Audit Execution Control -->
    <div class="lg:col-span-1">
        <form id="form-run-night-audit" method="post" action="<?= base_url('accounting/audit/run') ?>" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 space-y-4 text-xs">
            <?= csrf_field() ?>
            <h3 class="font-black text-slate-800 text-sm border-b border-slate-100 pb-2.5 flex items-center gap-2">
                <i class="cil-clock text-pms-primary"></i> <?= esc(ld('App.na_run_title')) ?>
            </h3>

            <div class="space-y-2.5">
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <span class="text-slate-500"><?= esc(ld('App.na_business_date')) ?></span>
                    <strong class="font-mono text-slate-900"><?= date('d M Y', strtotime($auditDate)) ?></strong>
                </div>
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <span class="text-slate-500"><?= esc(ld('App.na_next_business_date')) ?></span>
                    <strong class="font-mono text-emerald-700"><?= date('d M Y', strtotime($nextDate)) ?></strong>
                </div>
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <span class="text-slate-500"><?= esc(ld('App.na_inhouse_rooms')) ?></span>
                    <strong class="text-slate-900"><?= count($postingItems) ?></strong>
                </div>
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <span class="text-slate-500"><?= esc(ld('App.na_unposted_rooms')) ?></span>
                    <strong class="text-amber-700"><?= (int) $unpostedCount ?></strong>
                </div>
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <span class="text-slate-500"><?= esc(ld('App.na_pending_amount')) ?></span>
                    <strong class="font-mono text-pms-primary">Rp <?= number_format((float) $estRevenue, 0, ',', '.') ?></strong>
                </div>
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <span class="text-slate-500"><?= esc(ld('App.na_draft_journals_pending')) ?></span>
                    <strong class="font-mono text-amber-700"><?= (int) ($draftCount ?? 0) ?> <?= esc(ld('App.je_lines_unit')) ?></strong>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-slate-500"><?= $isId ? 'Folio/Payment Belum Terjurnal' : 'Unjournalized Folios/Payments' ?></span>
                    <strong class="font-mono <?= (int) $missingJr['total'] > 0 ? 'text-amber-700' : 'text-emerald-700' ?>">
                        <?= (int) $missingJr['total'] ?>
                    </strong>
                </div>
            </div>

            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px] leading-relaxed">
                <i class="cil-info mr-1"></i> <?= esc(ld('App.na_draft_finalize_hint')) ?>
            </div>

            <!-- Tahap 1 Wajib: Backup Data Sebelum Running System -->
            <div id="na-backup-box" class="p-3.5 rounded-xl border <?= $hasBackup ? 'bg-emerald-50/70 border-emerald-300' : 'bg-rose-50/80 border-rose-300' ?> space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-black text-[11px] uppercase tracking-wide flex items-center gap-1.5 <?= $hasBackup ? 'text-emerald-800' : 'text-rose-800' ?>" id="na-backup-title">
                        <i class="<?= $hasBackup ? 'cil-shield-alt text-emerald-600' : 'cil-warning text-rose-600' ?>" id="na-backup-icon"></i>
                        <?= $isId ? 'Backup Data Pra-Running (Wajib)' : 'Pre-Audit Backup (Mandatory)' ?>
                    </span>
                    <span id="na-backup-pill" class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $hasBackup ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' ?>">
                        <?= $hasBackup ? ($isId ? 'SIAP' : 'READY') : ($isId ? 'BELUM BACKUP' : 'REQUIRED') ?>
                    </span>
                </div>

                <div id="na-backup-meta" class="text-[11px] <?= $hasBackup ? 'text-emerald-900' : 'text-rose-900' ?> leading-snug">
                    <?php if ($hasBackup): ?>
                        <div class="font-mono font-bold break-all"><?= esc($preAuditBackup['filename']) ?></div>
                        <div class="text-[10px] text-emerald-700 mt-0.5">
                            <?= esc($preAuditBackup['size_kb']) ?> KB &bull; <?= esc($preAuditBackup['created_at']) ?>
                            &bull; <a href="<?= base_url('accounting/audit/backup-download?file=' . urlencode($preAuditBackup['filename'])) ?>" class="underline font-bold hover:text-emerald-950"><?= $isId ? 'Unduh SQL' : 'Download SQL' ?></a>
                        </div>
                    <?php else: ?>
                        <?= $isId
                            ? 'Sebelum menjalankan Running System (Night Audit), Anda <strong>wajib membuat Backup Database</strong> terlebih dahulu sebagai titik pemulihan data.'
                            : 'Before executing Running System (Night Audit), you <strong>must create a Database Backup</strong> first as a recovery point.' ?>
                    <?php endif; ?>
                </div>

                <?php if (! $hasHardBlock): ?>
                <button type="button" id="btn-pre-audit-backup" onclick="naRunBackupNow()"
                        class="w-full py-2.5 rounded-xl <?= $hasBackup ? 'bg-white border border-emerald-300 text-emerald-800 hover:bg-emerald-100' : 'bg-emerald-600 hover:bg-emerald-700 text-white shadow' ?> font-black text-xs flex items-center justify-center gap-1.5 transition-all">
                    <i class="cil-cloud-download"></i>
                    <span id="btn-pre-audit-backup-label">
                        <?= $hasBackup
                            ? ($isId ? 'Buat Backup Ulang (Terbaru)' : 'Create Fresh Backup')
                            : ($isId ? '1. Backup Data Sekarang (Wajib)' : '1. Backup Database Now (Required)') ?>
                    </span>
                </button>
                <?php endif; ?>
            </div>

            <?php if ($hasSoftWarn && ! $hasHardBlock): ?>
                <label class="flex items-start gap-2 p-3 rounded-xl bg-amber-50/70 border border-amber-300 cursor-pointer text-[11px] text-amber-950 font-semibold">
                    <input type="checkbox" name="confirm_warnings" value="1" id="chk-confirm-warnings" class="mt-0.5 rounded border-amber-400 text-pms-primary focus:ring-pms-primary">
                    <span><?= $isId
                        ? 'Saya sudah memeriksa Pending Arrival / Due-Out di atas dan tetap ingin menjalankan Night Audit & ganti tanggal bisnis.'
                        : 'I have reviewed the Pending Arrivals / Due-Outs above and confirm running Night Audit & rolling business date.' ?></span>
                </label>
            <?php endif; ?>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.na_notes_optional')) ?></label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"></textarea>
            </div>

            <?php if ($hasHardBlock): ?>
                <button type="button" disabled
                        class="w-full py-3 rounded-xl bg-slate-200 text-slate-500 font-black text-xs cursor-not-allowed flex items-center justify-center gap-2">
                    <i class="cil-lock-locked"></i> <?= esc(ld('App.na_run_btn')) ?>
                </button>
            <?php else: ?>
                <div class="space-y-2">
                    <button type="button" id="btn-run-night-audit"
                            <?= ! $hasBackup ? 'disabled' : '' ?>
                            onclick="naSubmitRunAudit(this.form)"
                            class="w-full py-3 rounded-xl <?= $hasBackup ? 'pms-gradient text-white shadow-lg hover:opacity-95' : 'bg-slate-200 text-slate-500 cursor-not-allowed' ?> font-black text-xs flex items-center justify-center gap-2 transition-all">
                        <i class="<?= $hasBackup ? 'cil-media-play' : 'cil-lock-locked' ?>" id="btn-run-night-audit-icon"></i>
                        <span id="btn-run-night-audit-label"><?= $hasBackup ? ('2. ' . esc(ld('App.na_run_btn'))) : ($isId ? 'Backup Data Dulu untuk Running System' : 'Backup Data First to Run Audit') ?></span>
                    </button>
                    <button type="button" id="btn-precheck-only"
                            onclick="naRunPreCheckOnly()"
                            class="w-full py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px] flex items-center justify-center gap-1.5 transition-colors">
                        <i class="cil-task"></i> <?= $isId ? 'Uji Pengecekan Otomatis (Langkah 1–6)' : 'Dry-Run Automated Checks (Steps 1–6)' ?>
                    </button>
                </div>
            <?php endif; ?>
        </form>
    </div>

    <!-- Right 2 Columns: Automated Step-by-Step Night Audit Sequence & Status Bar -->
    <div id="na-sequence-card" class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
        <!-- Header + Status Bar -->
        <div class="px-5 py-4 bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                <div>
                    <div class="text-[10px] font-bold uppercase tracking-widest text-sky-300 flex items-center gap-1.5">
                        <i class="cil-list-numbered"></i>
                        <?= $isId ? 'Alur Pengecekan & Eksekusi Otomatis' : 'Automated Verification & Execution Pipeline' ?>
                    </div>
                    <h3 class="text-sm font-black text-white mt-0.5">
                        <?= $isId ? 'Proses Night Audit' : 'Night Audit Process' ?> — <?= date('d M Y', strtotime($auditDate)) ?>
                    </h3>
                </div>
                <div class="flex items-center gap-2.5">
                    <span id="na-timer" class="font-mono text-[11px] px-2 py-1 rounded-lg bg-white/10 text-slate-200">00:00</span>
                    <span id="na-status-pill" class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-slate-700 text-slate-200">
                        <?= $isId ? 'Siap Dijalankan' : 'Ready' ?>
                    </span>
                </div>
            </div>

            <!-- Sleek Status Bar + Percentage -->
            <div class="space-y-1.5">
                <div class="flex items-end justify-between gap-2">
                    <span id="na-progress-text" class="text-[11px] text-slate-300 font-medium truncate">
                        <?= $isId ? 'Klik "Jalankan Night Audit" atau "Uji Pengecekan" untuk memulai pemeriksaan otomatis.' : 'Click "Run Night Audit" or "Dry-Run Checks" to begin automated verification.' ?>
                    </span>
                    <span id="na-progress-pct" class="text-xl font-black font-mono text-white leading-none">0%</span>
                </div>
                <div class="w-full h-3.5 bg-white/15 rounded-full overflow-hidden p-0.5 shadow-inner">
                    <div id="na-progress-bar"
                         class="h-full rounded-full bg-gradient-to-r from-sky-400 via-blue-500 to-emerald-400 transition-all duration-500 ease-out"
                         style="width: 0%"></div>
                </div>
                <div class="flex items-center justify-between text-[10px] text-slate-400 font-mono">
                    <span id="na-step-counter">0 / 9 <?= $isId ? 'langkah selesai' : 'steps completed' ?></span>
                    <span><?= date('d M Y', strtotime($auditDate)) ?> &rarr; <?= date('d M Y', strtotime($nextDate)) ?></span>
                </div>
            </div>
        </div>

        <!-- Ordered 8-Step Checklist Rows -->
        <div id="na-steps-list" class="divide-y divide-slate-100 text-xs">
            <?php foreach ($naStepDefs as $num => $def): ?>
                <div id="na-step-row-<?= $num ?>" data-step="<?= $num ?>"
                     class="na-step-row px-4 py-2.5 flex items-center gap-3 transition-all duration-300 bg-white">
                    <!-- Step Number / Spinner / Checkmark Icon -->
                    <div id="na-step-icon-<?= $num ?>"
                         class="w-7 h-7 rounded-full flex-shrink-0 flex items-center justify-center font-black text-[11px] bg-slate-100 text-slate-500 border border-slate-200 transition-all duration-300">
                        <?= $num ?>
                    </div>

                    <!-- Step Title & Live Detail -->
                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-slate-800 leading-tight flex items-center gap-1.5">
                            <span class="text-slate-400 font-mono text-[10px]">#<?= $num ?></span>
                            <span class="truncate"><?= esc($def['title']) ?></span>
                        </div>
                        <div id="na-step-detail-<?= $num ?>" class="text-[11px] text-slate-500 leading-snug mt-0.5">
                            <?= esc($def['desc']) ?>
                        </div>
                    </div>

                    <!-- Live Result Badge & Step Duration -->
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <span id="na-step-badge-<?= $num ?>"
                              class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 whitespace-nowrap">
                            <?= $isId ? 'Menunggu' : 'Pending' ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Inline Completion Action Bar (shown upon 100% completion) -->
        <div id="na-complete-bar" class="hidden px-4 py-3 bg-emerald-50 border-t border-emerald-200 flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 text-emerald-900 font-bold">
                <i class="cil-check-circle text-emerald-600 text-base"></i>
                <span id="na-complete-msg"></span>
            </div>
            <div class="flex items-center gap-2">
                <a id="na-btn-open-drr" href="<?= base_url('reports/daily-flash?date=' . esc($auditDate) . '&mode=posted') ?>"
                   class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold text-[11px] hover:bg-emerald-700 inline-flex items-center gap-1 shadow-sm">
                    <i class="cil-spreadsheet"></i> <?= $isId ? 'Buka DRR' : 'Open DRR' ?>
                </a>
                <a id="na-btn-open-report" href="<?= base_url('front-office/night-audit-report?audit_date=' . esc($auditDate)) ?>"
                   class="px-3 py-1.5 rounded-lg bg-white border border-emerald-300 text-emerald-800 font-bold text-[11px] hover:bg-emerald-100 inline-flex items-center gap-1">
                    <i class="cil-description"></i> <?= $isId ? 'Laporan Audit' : 'Audit Report' ?>
                </a>
                <button type="button" onclick="window.location.reload()"
                        class="px-3 py-1.5 rounded-lg bg-slate-800 text-white font-bold text-[11px] hover:bg-slate-900 inline-flex items-center gap-1">
                    <i class="cil-reload"></i> <?= $isId ? 'Muat Ulang' : 'Reload' ?>
                </button>
            </div>
        </div>
    </div>

    <!-- In-House Rooms Preview Row Table -->
    <div class="lg:col-span-3 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden h-fit">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-black text-slate-800 uppercase tracking-wider">
            <?= esc(ld('App.na_inhouse_rooms')) ?> (<?= esc($auditDate) ?>)
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5"><?= esc(ld('App.room_short')) ?></th>
                        <th class="px-4 py-2.5"><?= esc(ld('App.booking_code')) ?> / <?= esc(ld('App.guest_name')) ?></th>
                        <th class="px-4 py-2.5 text-center">Check-In / Check-Out</th>
                        <th class="px-4 py-2.5"><?= esc(ld('App.select_room_rate')) ?></th>
                        <th class="px-4 py-2.5 text-right"><?= esc(ld('App.grand_total')) ?></th>
                        <th class="px-4 py-2.5 text-center"><?= esc(ld('App.status')) ?></th>
                        <th class="px-4 py-2.5 text-right"><?= esc(ld('App.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($postingItems)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-slate-400"><?= esc(ld('App.ci_empty_inhouse')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($postingItems as $it): ?>
                            <?php
                            $ciStr    = ! empty($it['check_in_date']) ? date('d M y', strtotime($it['check_in_date'])) : '-';
                            $coStr    = ! empty($it['check_out_date']) ? date('d M y', strtotime($it['check_out_date'])) : '-';
                            $isDueOut = ! empty($it['is_due_out']);
                            ?>
                            <tr class="<?= $isDueOut ? 'bg-rose-50/40 hover:bg-rose-50/70' : 'hover:bg-slate-50/70' ?>">
                                <td class="px-4 py-2.5 font-black text-slate-800 whitespace-nowrap"><?= esc($it['room_number'] ?: '-') ?></td>
                                <td class="px-4 py-2.5">
                                    <div class="font-mono font-bold text-pms-primary flex items-center gap-1.5">
                                        <a href="<?= base_url('front-office/reservation/' . $it['reservation_id']) ?>" class="hover:underline"><?= esc($it['booking_code']) ?></a>
                                        <?php if ($isDueOut): ?>
                                            <span class="px-1.5 py-0.2 rounded bg-rose-100 text-rose-700 text-[9px] font-black uppercase">Due-Out</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-slate-700 font-semibold"><?= esc($it['guest_name']) ?></div>
                                </td>
                                <td class="px-4 py-2.5 text-center font-mono text-[11px] whitespace-nowrap">
                                    <div class="text-slate-600">CI: <strong class="text-slate-800"><?= esc($ciStr) ?></strong></div>
                                    <div class="<?= $isDueOut ? 'text-rose-700 font-black' : 'text-slate-500' ?>">
                                        CO: <strong><?= esc($coStr) ?></strong>
                                    </div>
                                </td>
                                <td class="px-4 py-2.5 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                                    <?= esc($it['room_rate_code']) ?> (<?= $it['is_tax_inclusive'] ? 'Nett' : '++' ?>)
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-800 whitespace-nowrap">
                                    Rp <?= number_format((float) $it['line_total'], 0, ',', '.') ?>
                                </td>
                                <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $it['is_posted'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>">
                                        <?= esc($it['is_posted'] ? ld('App.na_posted_badge') : ld('App.na_unposted_badge')) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <a href="<?= base_url('front-office/folio/' . $it['reservation_id']) ?>"
                                       class="px-2 py-1 rounded bg-slate-100 hover:bg-pms-primary hover:text-white text-slate-700 text-[10px] font-bold transition-colors">Folio</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pending Temporary Journals (Jurnal Sementara — DRAFT) Preview -->
    <div class="lg:col-span-3 bg-white rounded-2xl shadow-sm border border-amber-200 overflow-hidden">
        <div class="px-4 py-3 bg-amber-50/70 border-b border-amber-200 flex flex-wrap justify-between items-center gap-2 text-xs">
            <span class="font-black text-amber-900 uppercase tracking-wider flex items-center gap-1.5">
                <i class="cil-clock"></i> <?= esc(ld('App.je_draft_preview_title')) ?> (<?= (int) ($draftCount ?? 0) ?>)
            </span>
            <span class="font-mono font-bold text-amber-900">
                DR: Rp <?= number_format((float) ($draftDebit ?? 0), 0, ',', '.') ?> | CR: Rp <?= number_format((float) ($draftCredit ?? 0), 0, ',', '.') ?>
            </span>
        </div>
        <div class="overflow-x-auto max-h-80">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase sticky top-0">
                    <tr>
                        <th class="px-4 py-2"><?= esc(ld('App.date')) ?></th>
                        <th class="px-4 py-2">COA</th>
                        <th class="px-4 py-2">Ref</th>
                        <th class="px-4 py-2"><?= esc(ld('App.folio_description')) ?></th>
                        <th class="px-4 py-2 text-center"><?= esc(ld('App.status')) ?></th>
                        <th class="px-4 py-2 text-right"><?= esc(ld('App.folio_debit')) ?></th>
                        <th class="px-4 py-2 text-right"><?= esc(ld('App.folio_credit')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($draftJournals)): ?>
                        <tr>
                            <td colspan="7" class="px-4 py-6 text-center text-slate-400"><?= esc(ld('App.je_no_drafts')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($draftJournals as $dj):
                            $dr          = (float) ($dj['debit'] ?? 0);
                            $cr          = (float) ($dj['credit'] ?? 0);
                            $isCredit    = ($cr > 0 && $dr <= 0);
                            $pairIdx     = (int) ($dj['_pair_idx'] ?? 1);
                            $isPairFirst = ! empty($dj['_pair_first']);
                            $pairBg      = ($pairIdx % 2 === 0) ? 'bg-amber-50/40' : 'bg-white';
                            $pairBorder  = ($isPairFirst && $pairIdx > 1) ? 'border-t-2 border-amber-200' : '';
                        ?>
                            <tr class="<?= $pairBg ?> <?= $pairBorder ?> hover:bg-amber-50/60">
                                <td class="px-4 py-2 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                    <?= $isPairFirst ? esc($dj['audit_date']) : '<span class="text-slate-300">↳</span>' ?>
                                </td>
                                <td class="px-4 py-2 whitespace-nowrap <?= $isCredit ? 'pl-9' : '' ?>">
                                    <?php if ($isCredit): ?><span class="text-slate-300 mr-1">↳</span><?php endif; ?>
                                    <span class="font-mono font-bold <?= $isCredit ? 'text-slate-700' : 'text-slate-900' ?>"><?= esc($dj['coa_code'] ?? '-') ?></span>
                                    <span class="<?= $isCredit ? 'text-slate-500' : 'font-bold text-slate-800' ?> ml-1"><?= esc(\App\Models\COAModel::localizedName($dj, 'coa_')) ?></span>
                                </td>
                                <td class="px-4 py-2 font-mono text-[11px] <?= $isPairFirst ? 'text-slate-700 font-bold' : 'text-slate-400' ?> whitespace-nowrap">
                                    <?= esc(($dj['reference_type'] ?? '') . ' #' . ($dj['reference_id'] ?? '')) ?>
                                </td>
                                <td class="px-4 py-2 text-slate-700"><?= esc($dj['description']) ?></td>
                                <td class="px-4 py-2 text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800"><?= esc(ld('App.je_status_draft')) ?></span>
                                </td>
                                <td class="px-4 py-2 text-right font-mono font-bold text-slate-800 whitespace-nowrap">
                                    <?= $dr > 0 ? 'Rp ' . number_format($dr, 0, ',', '.') : '' ?>
                                </td>
                                <td class="px-4 py-2 text-right font-mono font-bold text-emerald-700 whitespace-nowrap">
                                    <?= $cr > 0 ? 'Rp ' . number_format($cr, 0, ',', '.') : '' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function() {
    const isId          = <?= $isId ? 'true' : 'false' ?>;
    const checkStepUrl  = '<?= base_url('accounting/audit/check-step') ?>';
    const backupUrl     = '<?= base_url('accounting/audit/backup') ?>';
    const runAuditUrl   = '<?= base_url('accounting/audit/run') ?>';
    const runBtnText    = '2. <?= esc(ld('App.na_run_btn'), 'js') ?>';
    const totalSteps    = 9;
    let hasPreBackup    = <?= $hasBackup ? 'true' : 'false' ?>;
    let naRunning       = false;
    let timerHandle     = null;
    let startTimeMs     = 0;

    const sleep = (ms) => new Promise(resolve => setTimeout(resolve, ms));

    const fmtRp = (n) => 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');

    function startTimer() {
        stopTimer();
        startTimeMs = Date.now();
        const el = document.getElementById('na-timer');
        if (el) el.textContent = '00:00';
        timerHandle = setInterval(() => {
            const sec = Math.floor((Date.now() - startTimeMs) / 1000);
            const mm  = String(Math.floor(sec / 60)).padStart(2, '0');
            const ss  = String(sec % 60).padStart(2, '0');
            if (el) el.textContent = mm + ':' + ss;
        }, 250);
    }

    function stopTimer() {
        if (timerHandle) {
            clearInterval(timerHandle);
            timerHandle = null;
        }
    }

    function setProgress(pct, text, completedCount, mode = 'running') {
        const clamped = Math.max(0, Math.min(100, Math.round(pct)));
        const bar     = document.getElementById('na-progress-bar');
        const pctEl   = document.getElementById('na-progress-pct');
        const txtEl   = document.getElementById('na-progress-text');
        const cntEl   = document.getElementById('na-step-counter');
        const pill    = document.getElementById('na-status-pill');

        if (pctEl) pctEl.textContent = clamped + '%';
        if (txtEl && text !== null) txtEl.textContent = text;
        if (cntEl) cntEl.textContent = completedCount + ' / ' + totalSteps + (isId ? ' langkah selesai' : ' steps completed');

        if (bar) {
            bar.style.width = clamped + '%';
            bar.classList.remove('na-bar-animated', 'from-sky-400', 'via-blue-500', 'to-emerald-400', 'from-emerald-400', 'to-emerald-500', 'from-rose-500', 'to-rose-600', 'from-amber-400', 'to-amber-500');
            if (mode === 'running') {
                bar.classList.add('from-sky-400', 'via-blue-500', 'to-emerald-400', 'na-bar-animated');
            } else if (mode === 'success') {
                bar.classList.add('from-emerald-400', 'to-emerald-500');
            } else if (mode === 'warning') {
                bar.classList.add('from-amber-400', 'to-amber-500');
            } else if (mode === 'error') {
                bar.classList.add('from-rose-500', 'to-rose-600');
            } else {
                bar.classList.add('from-sky-400', 'via-blue-500', 'to-emerald-400');
            }
        }

        if (pill) {
            pill.className = 'px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider ';
            if (mode === 'running') {
                pill.className += 'bg-sky-500/20 text-sky-200 border border-sky-400/40';
                pill.textContent = isId ? 'Memproses...' : 'Running...';
            } else if (mode === 'success') {
                pill.className += 'bg-emerald-500 text-white shadow-sm';
                pill.textContent = isId ? 'Selesai 100%' : 'Completed 100%';
            } else if (mode === 'warning') {
                pill.className += 'bg-amber-500 text-white';
                pill.textContent = isId ? 'Perlu Konfirmasi' : 'Action Needed';
            } else if (mode === 'error') {
                pill.className += 'bg-rose-600 text-white';
                pill.textContent = isId ? 'Terhenti / Error' : 'Blocked / Error';
            } else {
                pill.className += 'bg-slate-700 text-slate-200';
                pill.textContent = isId ? 'Siap Dijalankan' : 'Ready';
            }
        }
    }

    function setStepState(num, state, badgeText, detailText) {
        const row    = document.getElementById('na-step-row-' + num);
        const icon   = document.getElementById('na-step-icon-' + num);
        const badge  = document.getElementById('na-step-badge-' + num);
        const detail = document.getElementById('na-step-detail-' + num);
        if (!row || !icon || !badge) return;

        row.className = 'na-step-row px-4 py-2.5 flex items-center gap-3 transition-all duration-300 ';
        if (state === 'running') {
            row.className += 'bg-sky-50/90 ring-1 ring-inset ring-sky-200';
            icon.className = 'w-7 h-7 rounded-full flex-shrink-0 flex items-center justify-center bg-pms-primary text-white shadow-sm';
            icon.innerHTML = '<span class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin inline-block"></span>';
            badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-700 whitespace-nowrap';
            badge.textContent = badgeText || (isId ? 'Memeriksa...' : 'Checking...');
            row.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        } else if (state === 'done') {
            row.className += 'bg-emerald-50/40';
            icon.className = 'w-7 h-7 rounded-full flex-shrink-0 flex items-center justify-center bg-emerald-600 text-white font-black text-xs shadow-sm';
            icon.innerHTML = '<i class="cil-check-alt"></i>';
            badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 whitespace-nowrap';
            badge.textContent = badgeText || (isId ? 'Selesai' : 'Done');
        } else if (state === 'warning') {
            row.className += 'bg-amber-50/80 ring-1 ring-inset ring-amber-200';
            icon.className = 'w-7 h-7 rounded-full flex-shrink-0 flex items-center justify-center bg-amber-500 text-white font-black text-xs';
            icon.innerHTML = '<i class="cil-warning"></i>';
            badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 whitespace-nowrap';
            badge.textContent = badgeText || (isId ? 'Peringatan' : 'Warning');
        } else if (state === 'error') {
            row.className += 'bg-rose-50/80 ring-1 ring-inset ring-rose-200';
            icon.className = 'w-7 h-7 rounded-full flex-shrink-0 flex items-center justify-center bg-rose-600 text-white font-black text-xs';
            icon.innerHTML = '<i class="cil-x"></i>';
            badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 whitespace-nowrap';
            badge.textContent = badgeText || (isId ? 'Gagal' : 'Failed');
        } else {
            row.className += 'bg-white';
            icon.className = 'w-7 h-7 rounded-full flex-shrink-0 flex items-center justify-center font-black text-[11px] bg-slate-100 text-slate-500 border border-slate-200';
            icon.textContent = String(num);
            badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 whitespace-nowrap';
            badge.textContent = badgeText || (isId ? 'Menunggu' : 'Pending');
        }

        if (detail && detailText) {
            detail.textContent = detailText;
        }
    }

    function resetAllSteps() {
        const compBar = document.getElementById('na-complete-bar');
        if (compBar) compBar.classList.add('hidden');
        for (let i = 1; i <= totalSteps; i++) {
            setStepState(i, 'pending', isId ? 'Menunggu' : 'Pending', null);
        }
    }

    function updateCsrfToken(newHash) {
        if (!newHash) return;
        document.querySelectorAll('input[name="<?= csrf_token() ?>"]').forEach(el => {
            el.value = newHash;
        });
    }

    function unlockRunButton() {
        const btn = document.getElementById('btn-run-night-audit');
        const ico = document.getElementById('btn-run-night-audit-icon');
        const lbl = document.getElementById('btn-run-night-audit-label');
        if (btn) {
            btn.disabled = false;
            btn.className = 'w-full py-3 rounded-xl pms-gradient text-white shadow-lg hover:opacity-95 font-black text-xs flex items-center justify-center gap-2 transition-all';
        }
        if (ico) ico.className = 'cil-media-play';
        if (lbl) lbl.textContent = runBtnText;
    }

    function setButtonsDisabled(disabled) {
        ['btn-run-night-audit', 'btn-precheck-only', 'btn-pre-audit-backup'].forEach(id => {
            const b = document.getElementById(id);
            if (!b) return;
            if (id === 'btn-run-night-audit' && !disabled && !hasPreBackup) {
                b.disabled = true;
                return;
            }
            b.disabled = disabled;
            b.classList.toggle('opacity-60', disabled);
            b.classList.toggle('cursor-not-allowed', disabled);
        });
    }

    window.naRunBackupNow = async function() {
        if (naRunning) return;
        naRunning = true;
        setButtonsDisabled(true);

        const lbl = document.getElementById('btn-pre-audit-backup-label');
        const prevLabel = lbl ? lbl.textContent : '';
        if (lbl) lbl.textContent = isId ? 'Sedang mem-backup database...' : 'Backing up database...';

        setStepState(6, 'running', isId ? 'Mem-backup...' : 'Backing up...', isId ? 'Membuat snapshot SQL seluruh tabel database...' : 'Creating full SQL backup snapshot...');

        try {
            const form = document.getElementById('form-run-night-audit');
            const fd   = new FormData();
            const csrf = form ? form.querySelector('input[name="<?= csrf_token() ?>"]') : null;
            if (csrf) fd.append(csrf.name, csrf.value);

            const res = await fetch(backupUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd,
            });
            const dat = await res.json();
            if (dat.csrf_hash) updateCsrfToken(dat.csrf_hash);

            if (dat.status !== 'success' || !dat.backup) {
                setStepState(6, 'error', isId ? 'Gagal' : 'Failed', dat.message || 'Backup error');
                pmsAlert(isId ? 'Backup Gagal' : 'Backup Failed', dat.message || 'Error', 'error');
                if (lbl) lbl.textContent = prevLabel;
                return;
            }

            const bk = dat.backup;
            hasPreBackup = true;

            const box   = document.getElementById('na-backup-box');
            const title = document.getElementById('na-backup-title');
            const icon  = document.getElementById('na-backup-icon');
            const pill  = document.getElementById('na-backup-pill');
            const meta  = document.getElementById('na-backup-meta');
            const bBtn  = document.getElementById('btn-pre-audit-backup');

            if (box) box.className = 'p-3.5 rounded-xl border bg-emerald-50/70 border-emerald-300 space-y-2.5';
            if (title) title.className = 'font-black text-[11px] uppercase tracking-wide flex items-center gap-1.5 text-emerald-800';
            if (icon) icon.className = 'cil-shield-alt text-emerald-600';
            if (pill) {
                pill.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-600 text-white';
                pill.textContent = isId ? 'SIAP' : 'READY';
            }
            if (meta) {
                meta.className = 'text-[11px] text-emerald-900 leading-snug';
                meta.innerHTML = `<div class="font-mono font-bold break-all">${bk.filename}</div>
                    <div class="text-[10px] text-emerald-700 mt-0.5">${bk.size_kb} KB &bull; ${bk.created_at} &bull; <a href="${bk.download_url}" class="underline font-bold hover:text-emerald-950">${isId ? 'Unduh SQL' : 'Download SQL'}</a></div>`;
            }
            if (bBtn) bBtn.className = 'w-full py-2.5 rounded-xl bg-white border border-emerald-300 text-emerald-800 hover:bg-emerald-100 font-black text-xs flex items-center justify-center gap-1.5 transition-all';
            if (lbl) lbl.textContent = isId ? 'Buat Backup Ulang (Terbaru)' : 'Create Fresh Backup';

            unlockRunButton();
            setStepState(6, 'done', `Backup OK (${bk.size_kb} KB)`, isId
                ? `Backup tersimpan: ${bk.filename} (${bk.size_kb} KB, ${bk.tables} tabel). Siap menjalankan Running System.`
                : `Backup saved: ${bk.filename} (${bk.size_kb} KB, ${bk.tables} tables). Ready to run audit.`);

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: isId ? 'Backup Database Berhasil!' : 'Database Backup Completed!',
                    text: bk.filename + ' (' + bk.size_kb + ' KB)',
                    showConfirmButton: false,
                    timer: 3000,
                });
            }
        } catch (err) {
            setStepState(6, 'error', 'Error', err.message || 'Network error');
            pmsAlert('Error', err.message || 'Network error', 'error');
            if (lbl) lbl.textContent = prevLabel;
        } finally {
            naRunning = false;
            setButtonsDisabled(false);
        }
    };

    async function runPreAuditChecks(confirmWarnings) {
        const stepLabels = {
            1: isId ? 'Langkah 1/9: Memeriksa tanggal bisnis & proteksi double-run...' : 'Step 1/9: Checking business date & double-run lock...',
            2: isId ? 'Langkah 2/9: Memeriksa Pending Arrivals & Due-Outs...' : 'Step 2/9: Checking Pending Arrivals & Due-Outs...',
            3: isId ? 'Langkah 3/9: Memvalidasi kamar In-House & tarif malam ini...' : 'Step 3/9: Validating In-House rooms & nightly rates...',
            4: isId ? 'Langkah 4/9: Mengaudit seluruh transaksi Room, F&B, Other & Payment...' : 'Step 4/9: Auditing Room, F&B, Other & Payment transactions...',
            5: isId ? 'Langkah 5/9: Memverifikasi keseimbangan Jurnal Sementara (DR = CR)...' : 'Step 5/9: Verifying DRAFT journal trial balance (DR = CR)...',
            6: isId ? 'Langkah 6/9: Memverifikasi file Backup Database Pra-Running System...' : 'Step 6/9: Verifying Pre-Running System Database Backup...',
        };

        for (let step = 1; step <= 6; step++) {
            setStepState(step, 'running', isId ? 'Memeriksa...' : 'Checking...', null);
            setProgress(((step - 0.5) / totalSteps) * 100, stepLabels[step], step - 1, 'running');

            const t0  = Date.now();
            const url = checkStepUrl + '?step=' + step + '&confirm_warnings=' + (confirmWarnings ? '1' : '0');
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const dat = await res.json();

            // Smooth pacing so user can clearly follow each numbered step completing
            const elapsed = Date.now() - t0;
            if (elapsed < 380) await sleep(380 - elapsed);

            if (dat.status === 'pass') {
                setStepState(step, 'done', dat.badge || (isId ? 'OK' : 'OK'), dat.detail || null);
                setProgress((step / totalSteps) * 100, dat.detail || stepLabels[step], step, 'running');
            } else if (dat.status === 'warning') {
                setStepState(step, 'warning', dat.badge || (isId ? 'Peringatan' : 'Warning'), dat.detail || null);
                setProgress((step / totalSteps) * 100, dat.detail || '', step - 1, 'warning');
                return { ok: false, kind: 'warning', step, detail: dat.detail };
            } else {
                setStepState(step, 'error', dat.badge || (isId ? 'Gagal' : 'Failed'), dat.detail || dat.message || 'Error');
                setProgress(((step - 1) / totalSteps) * 100, dat.detail || dat.message || 'Error', step - 1, 'error');
                return { ok: false, kind: 'error', step, detail: dat.detail || dat.message };
            }
        }
        return { ok: true };
    }

    window.naRunPreCheckOnly = async function() {
        if (naRunning) return;
        naRunning = true;
        setButtonsDisabled(true);
        resetAllSteps();
        startTimer();

        const chk = document.getElementById('chk-confirm-warnings');
        const confirmWarn = !!(chk && chk.checked);

        try {
            const checkRes = await runPreAuditChecks(confirmWarn);
            stopTimer();
            if (checkRes.ok) {
                setProgress(67, isId ? 'Seluruh 6 pengecekan pra-audit (termasuk Backup Data) LULUS. Siap menjalankan Night Audit.' : 'All 6 pre-audit checks (including Data Backup) PASSED. Ready to execute Night Audit.', 6, 'idle');
                const pill = document.getElementById('na-status-pill');
                if (pill) {
                    pill.className = 'px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-500 text-white';
                    pill.textContent = isId ? 'Pra-Audit OK (6/6)' : 'Pre-Check OK (6/6)';
                }
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: isId ? '6/6 Pengecekan Pra-Audit & Backup Lulus!' : '6/6 Pre-Audit & Backup Checks Passed!',
                        showConfirmButton: false,
                        timer: 2600,
                    });
                }
            } else if (checkRes.kind === 'warning') {
                pmsAlert(isId ? 'Peringatan Pre-Audit' : 'Pre-Audit Warning', checkRes.detail, 'warning');
            } else {
                pmsAlert(isId ? 'Pengecekan Gagal di Langkah #' + checkRes.step : 'Check Failed at Step #' + checkRes.step, checkRes.detail, 'error');
            }
        } catch (err) {
            stopTimer();
            setProgress(0, err.message || 'Network error', 0, 'error');
            pmsAlert('Error', err.message || 'Network error', 'error');
        } finally {
            naRunning = false;
            setButtonsDisabled(false);
        }
    };

    window.naSubmitRunAudit = function(form) {
        if (naRunning) return;
        if (!hasPreBackup) {
            pmsAlert(
                isId ? 'Backup Data Wajib Dilakukan' : 'Database Backup Required',
                isId ? 'Anda harus menekan tombol "Backup Data Sekarang" terlebih dahulu sebelum menjalankan Running System (Night Audit).' : 'Please click "Backup Database Now" first before executing Running System (Night Audit).',
                'warning'
            );
            return;
        }
        const chk = document.getElementById('chk-confirm-warnings');
        if (chk && !chk.checked) {
            pmsAlert(
                isId ? 'Konfirmasi Diperlukan' : 'Confirmation Required',
                isId ? 'Harap centang kotak konfirmasi peringatan Pre-Audit terlebih dahulu atau selesaikan Pending Arrival / Due-Out.' : 'Please check the Pre-Audit warning confirmation box first or resolve Pending Arrivals / Due-Outs.',
                'warning'
            );
            chk.focus();
            return;
        }

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: '<?= esc(ld('App.na_run_confirm_title'), 'js') ?>',
                text: '<?= esc(ld('App.na_run_confirm_text'), 'js') ?>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#2563eb',
                cancelButtonColor: '#64748b',
                confirmButtonText: '<?= esc(ld('App.na_yes_run'), 'js') ?>',
                cancelButtonText: '<?= esc(ld('App.cancel'), 'js') ?>',
            }).then((result) => {
                if (result.isConfirmed) {
                    executeFullNightAudit(form);
                }
            });
        } else if (window.confirm('<?= esc(ld('App.na_run_confirm_title'), 'js') ?>')) {
            executeFullNightAudit(form);
        }
    };

    async function executeFullNightAudit(form) {
        naRunning = true;
        setButtonsDisabled(true);
        resetAllSteps();
        startTimer();

        const card = document.getElementById('na-sequence-card');
        if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });

        const chk = document.getElementById('chk-confirm-warnings');
        const confirmWarn = !!(chk && chk.checked);

        try {
            // Steps 1..5: Real sequential pre-audit checks
            const preRes = await runPreAuditChecks(confirmWarn);
            if (!preRes.ok) {
                stopTimer();
                if (preRes.kind === 'warning') {
                    pmsAlert(isId ? 'Perlu Konfirmasi (Langkah #' + preRes.step + ')' : 'Confirmation Needed (Step #' + preRes.step + ')', preRes.detail, 'warning');
                } else {
                    pmsAlert(isId ? 'Night Audit Terhenti di Langkah #' + preRes.step : 'Night Audit Stopped at Step #' + preRes.step, preRes.detail, 'error');
                }
                naRunning = false;
                setButtonsDisabled(false);
                return;
            }

            // Step 7: Execute atomic server-side Night Audit commit (Room Charges + Sweep + Tax/Service Extract + Breakdown Split + GL POSTED + HK OD + Date Rollover)
            setStepState(7, 'running', isId ? 'Memposting GL...' : 'Posting GL...', null);
            setProgress(72, isId ? 'Langkah 7/9: Posting Room Charge, ekstrak Tax/Service, pecah Breakdown USALI & finalisasi GL...' : 'Step 7/9: Posting room charges, extracting Tax/Service, splitting breakdowns & finalizing GL...', 6, 'running');

            const fd  = new FormData(form);
            const t7  = Date.now();
            const res = await fetch(runAuditUrl, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: fd,
            });
            const dat = await res.json();
            if (dat.csrf_hash) updateCsrfToken(dat.csrf_hash);
            if (Date.now() - t7 < 450) await sleep(450 - (Date.now() - t7));

            if (dat.status !== 'success') {
                stopTimer();
                setStepState(7, 'error', isId ? 'Dibatalkan' : 'Aborted', dat.message || 'Error');
                setProgress(67, dat.message || 'Night Audit failed', 6, 'error');
                pmsAlert(isId ? 'Night Audit Dibatalkan' : 'Night Audit Aborted', dat.message || 'Error', 'error');
                naRunning = false;
                setButtonsDisabled(false);
                return;
            }

            const s = dat.summary || {};

            // Step 7 Done
            setStepState(
                7,
                'done',
                (s.posted_count || 0) + (isId ? ' Baris GL' : ' GL Lines'),
                isId
                    ? `${s.rooms_charged || 0} kamar diposting • ${s.swept_journals || 0} jurnal sweep • ${s.tax_extracted_count || 0} ekstrak Tax/Svc • ${s.split_count || 0} pecah paket → ${s.posted_count || 0} baris POSTED (${fmtRp(s.total_debit)}).`
                    : `${s.rooms_charged || 0} room(s) charged • ${s.swept_journals || 0} swept • ${s.tax_extracted_count || 0} tax extracted • ${s.split_count || 0} splits → ${s.posted_count || 0} POSTED (${fmtRp(s.total_debit)}).`
            );
            setProgress(80, isId ? 'Langkah 8/9: Memperbarui status Housekeeping (OC/OR → OD) & menyimpan Log Audit...' : 'Step 8/9: Updating Housekeeping statuses (OC/OR → OD) & saving Audit Log...', 7, 'running');

            // Step 8 Animate & Complete
            setStepState(8, 'running', isId ? 'Update HK...' : 'Updating HK...', null);
            await sleep(480);
            setStepState(
                8,
                'done',
                (s.hk_updated_rooms || 0) + ' → OD • ' + Number(s.occupancy_rate || 0).toFixed(1) + '%',
                isId
                    ? `${s.hk_updated_rooms || 0} kamar diperbarui ke Occupied Dirty (OD). Snapshot occupancy: ${s.occupied_rooms || 0}/${s.total_rooms || 0} (${Number(s.occupancy_rate || 0).toFixed(2)}%).`
                    : `${s.hk_updated_rooms || 0} room(s) updated to Occupied Dirty (OD). Occupancy snapshot: ${s.occupied_rooms || 0}/${s.total_rooms || 0} (${Number(s.occupancy_rate || 0).toFixed(2)}%).`
            );
            setProgress(91, isId ? 'Langkah 9/9: Memajukan Tanggal Bisnis Hotel (+1 hari) & sinkronisasi status bar...' : 'Step 9/9: Rolling Business Date forward (+1 day) & syncing status bar...', 8, 'running');

            // Step 9 Animate & Complete + Live Footer Update
            setStepState(9, 'running', isId ? 'Ganti Tanggal...' : 'Rolling Date...', null);
            await sleep(480);
            if (s.next_date_footer) {
                const footBdate = document.getElementById('pms-footer-bdate');
                if (footBdate) footBdate.textContent = s.next_date_footer;
            }
            setStepState(
                9,
                'done',
                (s.next_date_label || s.next_date || ''),
                isId
                    ? `Tanggal bisnis hotel berhasil berganti dari ${s.audit_date_label} menjadi ${s.next_date_label}.`
                    : `Hotel business date rolled forward from ${s.audit_date_label} to ${s.next_date_label}.`
            );

            stopTimer();
            setProgress(100, isId ? 'Seluruh 9 langkah Night Audit selesai dengan sukses!' : 'All 9 Night Audit steps completed successfully!', 9, 'success');

            // Reveal completion bar with live links
            const compBar = document.getElementById('na-complete-bar');
            const compMsg = document.getElementById('na-complete-msg');
            const drrBtn  = document.getElementById('na-btn-open-drr');
            const rptBtn  = document.getElementById('na-btn-open-report');
            if (compMsg) compMsg.textContent = dat.message || (isId ? 'Night Audit berhasil diselesaikan!' : 'Night Audit completed!');
            if (drrBtn && s.drr_url) drrBtn.href = s.drr_url;
            if (rptBtn && s.report_url) rptBtn.href = s.report_url;
            if (compBar) compBar.classList.remove('hidden');

            // Celebration Success Notification
            if (typeof Swal !== 'undefined') {
                const htmlSummary = `
                    <div class="text-left text-xs space-y-1.5 bg-slate-50 border border-slate-200 rounded-xl p-3 mt-2">
                        <div class="flex justify-between"><span class="text-slate-500">${isId ? 'Tanggal Bisnis Baru' : 'New Business Date'}</span><strong class="font-mono text-emerald-700">${s.audit_date_label || ''} → ${s.next_date_label || ''}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">${isId ? 'Backup Pra-Audit' : 'Pre-Audit Backup'}</span><strong class="font-mono text-sky-700">${s.backup_file || '-'}</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">${isId ? 'Kamar Diposting' : 'Rooms Charged'}</span><strong class="font-mono">${s.rooms_charged || 0} (${fmtRp(s.room_revenue)})</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">${isId ? 'Jurnal Final (POSTED)' : 'Finalized GL Lines'}</span><strong class="font-mono">${s.posted_count || 0} (${fmtRp(s.total_debit)})</strong></div>
                        <div class="flex justify-between"><span class="text-slate-500">${isId ? 'Housekeeping → OD' : 'Housekeeping → OD'}</span><strong class="font-mono">${s.hk_updated_rooms || 0} ${isId ? 'kamar' : 'rooms'} • Occ ${Number(s.occupancy_rate || 0).toFixed(1)}%</strong></div>
                    </div>
                `;
                Swal.fire({
                    icon: 'success',
                    title: isId ? 'Night Audit Selesai 100%!' : 'Night Audit Completed 100%!',
                    html: `<p class="text-xs text-slate-600">${dat.message || ''}</p>${htmlSummary}`,
                    showCancelButton: true,
                    showDenyButton: true,
                    confirmButtonColor: '#059669',
                    denyButtonColor: '#2563eb',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: isId ? 'Buka DRR' : 'Open DRR',
                    denyButtonText: isId ? 'Laporan Audit' : 'Audit Report',
                    cancelButtonText: isId ? 'Tetap di Sini' : 'Stay Here',
                }).then((r) => {
                    if (r.isConfirmed && s.drr_url) {
                        window.location.href = s.drr_url;
                    } else if (r.isDenied && s.report_url) {
                        window.location.href = s.report_url;
                    }
                });
            }
        } catch (err) {
            stopTimer();
            setProgress(0, err.message || 'Network error', 0, 'error');
            pmsAlert('Error', err.message || 'Network error', 'error');
            naRunning = false;
            setButtonsDisabled(false);
        }
    }
})();
</script>
<?= $this->endSection() ?>

<?php if (! empty($is_superadmin)): ?>
<?= $this->section('extra_content') ?>
<!-- Sandbox Reset & Backdate Modal (Testing Utility) -->
<div id="modal-sandbox-reset" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5"
     onclick="if(event.target === this) pmsCloseModal('modal-sandbox-reset')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden text-xs">
        <div class="px-5 py-3.5 bg-gradient-to-r from-rose-700 to-rose-600 text-white flex items-center justify-between">
            <div>
                <div class="text-[10px] font-bold uppercase tracking-widest text-rose-200">
                    <?= $isId ? 'Utilitas Uji Coba (SuperAdmin)' : 'Testing Sandbox Utility (SuperAdmin)' ?>
                </div>
                <h3 class="text-sm font-black mt-0.5 flex items-center gap-1.5">
                    <i class="cil-trash"></i>
                    <?= $isId ? 'Bersihkan Transaksi, Jurnal & Backdate Tanggal' : 'Clear Transactions, Journals & Backdate' ?>
                </h3>
            </div>
            <button type="button" onclick="pmsCloseModal('modal-sandbox-reset')"
                    class="w-7 h-7 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center">
                <i class="cil-x"></i>
            </button>
        </div>

        <form method="post" action="<?= base_url('accounting/audit/reset-sandbox') ?>"
              onsubmit="return (function(f){ const c=(f.querySelector('input[name=confirm_text]')?.value||'').trim().toUpperCase(); if(c!=='RESET'){ pmsAlert('<?= $isId ? 'Konfirmasi Gagal' : 'Confirmation Required' ?>','<?= $isId ? 'Harap ketik kata RESET terlebih dahulu pada kotak konfirmasi.' : 'Please type RESET in the confirmation box first.' ?>','warning'); return false; } const m=f.querySelector('input[name=reset_mode]:checked')?.value||'full'; const msg=m==='wipe_non_seeded'?'<?= $isId ? 'SEMUA isi tabel non-seed akan dikosongkan dan tanggal bisnis di-backdate. Tabel Seeds & Perangkat Terdaftar tetap aman. Lanjutkan?' : 'ALL non-seeded tables will be emptied and business date backdated. Seeded tables & Registered Devices stay safe. Continue?' ?>':'<?= $isId ? 'Data transaksi terpilih akan dihapus dan tanggal bisnis di-backdate. Yakin melanjutkan?' : 'Selected transactional data will be cleared and business date backdated. Continue?' ?>'; return pmsConfirmSubmit(f,{title:'<?= $isId ? 'Konfirmasi Reset & Backdate' : 'Confirm Reset & Backdate' ?>',text:msg,danger:true,confirmText:'<?= $isId ? 'Ya, Jalankan Reset' : 'Yes, Execute Reset' ?>'}); })(this)"
              class="p-5 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="return_url" value="accounting/audit">

            <!-- Backdate Date Picker + Presets -->
            <div>
                <label class="block font-black text-slate-700 mb-1.5">
                    <i class="cil-calendar text-pms-primary mr-1"></i>
                    <?= $isId ? 'Pilih Tanggal Bisnis (Backdate)' : 'Select Business Date (Backdate)' ?> *
                </label>
                <div class="flex flex-wrap items-center gap-2">
                    <input type="date" name="backdate_date" id="sb-backdate-input" required
                           value="<?= esc($auditDate) ?>"
                           class="flex-1 min-w-[160px] px-3 py-2 border border-slate-300 rounded-xl font-mono font-bold text-slate-900 text-xs focus:border-pms-primary focus:outline-none">
                    <button type="button" onclick="document.getElementById('sb-backdate-input').value='<?= date('Y-m-01') ?>'"
                            class="px-2.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px]">
                        <?= $isId ? 'Awal Bulan' : 'Month Start' ?>
                    </button>
                    <button type="button" onclick="document.getElementById('sb-backdate-input').value='<?= date('Y-m-d', strtotime('-1 day')) ?>'"
                            class="px-2.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px]">
                        <?= $isId ? 'Kemarin' : 'Yesterday' ?>
                    </button>
                    <button type="button" onclick="document.getElementById('sb-backdate-input').value='<?= date('Y-m-d') ?>'"
                            class="px-2.5 py-2 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px]">
                        <?= $isId ? 'Hari Ini' : 'Today' ?>
                    </button>
                </div>
            </div>

            <!-- Reset Scope Selection -->
            <div class="space-y-2">
                <label class="block font-black text-slate-700"><?= $isId ? 'Cakupan Pembersihan' : 'Cleanup Scope' ?></label>

                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-rose-200 bg-rose-50/40 cursor-pointer hover:bg-rose-50/80">
                    <input type="radio" name="reset_mode" value="full" checked
                           onchange="document.getElementById('sb-revert-wrap').classList.add('hidden')"
                           class="mt-0.5 text-rose-600 focus:ring-rose-500">
                    <div>
                        <div class="font-bold text-slate-900"><?= $isId ? 'Bersihkan SEMUA Transaksi, Jurnal, Night Audit & Reservasi' : 'Clear ALL Transactions, Journals, Night Audit & Reservations' ?></div>
                        <div class="text-[11px] text-slate-600 mt-0.5">
                            <?= $isId
                                ? 'Menghapus Jurnal, Folio, Payment, Log Night Audit, Reservasi, Room Block, HK Task & mengembalikan semua kamar ke VR.'
                                : 'Clears Journals, Folios, Payments, Audit Logs, Reservations, Room Blocks, HK Tasks & resets all rooms to VR.' ?>
                        </div>
                    </div>
                </label>

                <label class="flex items-start gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50/60 cursor-pointer hover:bg-slate-100/70">
                    <input type="radio" name="reset_mode" value="tx_only"
                           onchange="document.getElementById('sb-revert-wrap').classList.remove('hidden')"
                           class="mt-0.5 text-pms-primary focus:ring-pms-primary">
                    <div>
                        <div class="font-bold text-slate-900"><?= $isId ? 'Hanya Bersihkan Jurnal, Folio, Payment & Night Audit (Pertahankan Reservasi)' : 'Clear Journals, Folios, Payments & Audit Logs Only (Keep Reservations)' ?></div>
                        <div class="text-[11px] text-slate-600 mt-0.5">
                            <?= $isId
                                ? 'Cocok untuk mengulang simulasi posting & Night Audit tanpa perlu input ulang reservasi yang sudah dibuat.'
                                : 'Useful to re-test posting & Night Audit without re-entering existing reservations.' ?>
                        </div>
                    </div>
                </label>

                <label id="sb-revert-wrap" class="hidden flex items-center gap-2 pl-7 pt-1 text-[11px] font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="revert_reservations" value="1" class="rounded border-slate-300 text-pms-primary">
                    <span><?= $isId ? 'Kembalikan status reservasi Checked-In/Checked-Out ke Reserved & kamar ke VR' : 'Also revert Checked-In/Checked-Out reservations to Reserved & rooms to VR' ?></span>
                </label>

                <label class="flex items-start gap-2.5 p-3 rounded-xl border-2 border-red-300 bg-red-50/50 cursor-pointer hover:bg-red-50">
                    <input type="radio" name="reset_mode" value="wipe_non_seeded"
                           onchange="document.getElementById('sb-revert-wrap').classList.add('hidden')"
                           class="mt-0.5 text-red-700 focus:ring-red-600">
                    <div>
                        <div class="font-black text-red-800"><?= $isId ? 'Hapus SEMUA Isi Tabel Kecuali Data Seeds (Reset Penuh Semua Modul)' : 'Wipe ALL Tables Except Seeded Data (Full Modules Reset)' ?></div>
                        <div class="text-[11px] text-red-700 mt-0.5">
                            <?= $isId
                                ? 'Mengosongkan seluruh tabel transaksi & operasional (FO, F&B, HK, Sales, Engineering, HRD, Accounting, Guest, Logs) & reset kamar ke VR, sambil mempertahankan semua tabel bawaan Seeds.'
                                : 'Empties all transactional & module tables (FO, F&B, HK, Sales, Engineering, HRD, Accounting, Guests, Logs) & resets rooms to VR while keeping all Seeded tables.' ?>
                        </div>
                    </div>
                </label>
            </div>

            <!-- Master Data Safe Notice -->
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-[11px] leading-relaxed">
                <i class="cil-shield-alt text-emerald-600 mr-1"></i>
                <strong><?= $isId ? 'Data Master 100% Aman:' : 'Master Data 100% Preserved:' ?></strong>
                <?= $isId
                    ? 'COA, Room Rate, Breakdown Paket, Tipe & Nomor Kamar, Pajak/Service, DRR Setup, Tamu, Company, dan User tidak akan terhapus.'
                    : 'COA, Room Rates, Package Breakdowns, Rooms, Tax/Service, DRR Setup, Guests, Companies, and Users will remain untouched.' ?>
            </div>

            <!-- Confirmation Keyword -->
            <div>
                <label class="block font-black text-rose-700 mb-1">
                    <?= $isId ? 'Ketik kata "RESET" untuk konfirmasi:' : 'Type "RESET" to confirm:' ?> *
                </label>
                <input type="text" name="confirm_text" required autocomplete="off" placeholder="RESET"
                       class="w-full px-3 py-2 border-2 border-rose-200 rounded-xl font-mono font-black tracking-widest uppercase text-rose-700 focus:border-rose-500 focus:outline-none">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-sandbox-reset')"
                        class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs">
                    <?= esc(ld('App.cancel')) ?>
                </button>
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black text-xs shadow inline-flex items-center gap-1.5">
                    <i class="cil-trash"></i> <?= $isId ? 'Jalankan Reset & Backdate' : 'Execute Reset & Backdate' ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
<?php endif; ?>
