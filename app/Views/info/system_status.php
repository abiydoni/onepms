<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-check-circle mr-2 text-emerald-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('setup/system?tab=logs') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="cil-bug mr-1"></i> <?= esc(pms_t('Log Error', 'Error Logs')) ?>
    </a>
    <a href="<?= base_url('setup/system?tab=backup') ?>" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
        <i class="cil-storage mr-1"></i> <?= esc(pms_t('Backup & Migrate', 'Backup & Migrate')) ?>
    </a>
    <button type="button" onclick="window.pmsRefreshCurrentPage ? window.pmsRefreshCurrentPage() : window.location.reload()"
            class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
        <i class="cil-reload mr-1"></i> <?= esc(pms_t('Perbarui Status', 'Refresh Status')) ?>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$migOk      = empty($migPending);
$allDirsOk  = ! in_array(false, array_column($dirChecks, 'writable'), true);
$allExtsOk  = ! in_array(false, array_column($extChecks, 'loaded'), true);
$overallOk  = $migOk && $allDirsOk && $allExtsOk;
?>
<div class="space-y-5 text-xs">
    <!-- Overall Health Banner -->
    <div class="rounded-2xl border <?= $overallOk ? 'bg-emerald-50 border-emerald-200 text-emerald-900' : 'bg-amber-50 border-amber-200 text-amber-900' ?> p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl <?= $overallOk ? 'bg-emerald-600' : 'bg-amber-500' ?> text-white flex items-center justify-center text-lg shrink-0">
                <i class="<?= $overallOk ? 'cil-check-alt' : 'cil-warning' ?>"></i>
            </div>
            <div>
                <div class="text-sm font-black">
                    <?= esc($overallOk
                        ? pms_t('Semua Layanan Sistem Berjalan Normal (Healthy)', 'All System Services Operational (Healthy)')
                        : pms_t('Perhatian: Ada Komponen yang Perlu Diperiksa', 'Attention: Some Components Need Review')) ?>
                </div>
                <div class="text-[11px] opacity-80">
                    OnePMS v<?= esc($appVersion) ?> &bull; <?= esc(strtoupper($envName)) ?> &bull;
                    <?= esc(pms_t('Waktu Server:', 'Server Time:')) ?> <span class="font-mono"><?= esc($serverDate) ?></span>
                </div>
            </div>
        </div>
        <span class="px-3 py-1 rounded-full font-mono font-bold text-[11px] bg-white border border-slate-200 text-slate-700">
            DB Ping: <?= esc((string) $dbLatencyMs) ?> ms
        </span>
    </div>

    <!-- Top 4 Diagnostics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-[11px] font-bold text-slate-400 uppercase"><?= esc(pms_t('Database Aktif', 'Active Database')) ?></div>
            <div class="text-base font-black text-slate-800 font-mono mt-1 truncate"><?= esc($dbName) ?></div>
            <div class="text-[11px] text-slate-500 mt-1"><?= (int) $tableCount ?> <?= esc(pms_t('tabel', 'tables')) ?> &bull; <?= number_format($dbSizeMb, 2) ?> MB</div>
            <div class="text-[10px] text-emerald-600 font-semibold mt-0.5"><?= esc($dbVersion) ?></div>
        </div>

        <div class="bg-white rounded-xl border <?= $migOk ? 'border-slate-200' : 'border-amber-300 bg-amber-50/30' ?> p-4 shadow-sm">
            <div class="text-[11px] font-bold text-slate-400 uppercase"><?= esc(pms_t('Status Migrasi', 'Migration Status')) ?></div>
            <div class="text-base font-black <?= $migOk ? 'text-emerald-700' : 'text-amber-700' ?> mt-1">
                <?= $migOk ? pms_t('Up-to-Date', 'Up-to-Date') : (count($migPending) . ' ' . pms_t('Pending', 'Pending')) ?>
            </div>
            <div class="text-[11px] text-slate-500 mt-1"><?= (int) $migApplied ?> / <?= (int) $migTotal ?> <?= esc(pms_t('migrasi diterapkan', 'migrations applied')) ?></div>
            <?php if (! $migOk): ?>
                <a href="<?= base_url('setup/system?tab=backup') ?>" class="text-[10px] font-bold text-indigo-600 hover:underline mt-0.5 inline-block">
                    <?= esc(pms_t('Jalankan Migrate →', 'Run Migrate →')) ?>
                </a>
            <?php endif; ?>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-[11px] font-bold text-slate-400 uppercase"><?= esc(pms_t('Tanggal Bisnis & Night Audit', 'Business Date & Night Audit')) ?></div>
            <div class="text-base font-black text-indigo-700 font-mono mt-1"><?= esc($businessDate) ?></div>
            <div class="text-[11px] text-slate-500 mt-1">
                <?= esc(pms_t('Audit terakhir:', 'Last audit:')) ?>
                <strong><?= esc($lastAudit['business_date'] ?? pms_t('Belum pernah', 'Never')) ?></strong>
            </div>
            <div class="text-[10px] <?= $preAuditBackup ? 'text-emerald-600' : 'text-amber-600' ?> font-semibold mt-0.5">
                <?= $preAuditBackup ? esc(pms_t('Backup pra-audit hari ini siap', 'Today pre-audit backup ready')) : esc(pms_t('Belum ada backup pra-audit hari ini', 'No pre-audit backup for today yet')) ?>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-[11px] font-bold text-slate-400 uppercase"><?= esc(pms_t('Snapshot Backup', 'Backup Snapshots')) ?></div>
            <div class="text-base font-black text-slate-800 mt-1"><?= (int) $backupCount ?> <?= esc(pms_t('File SQL', 'SQL Files')) ?></div>
            <div class="text-[11px] text-slate-500 mt-1 truncate">
                <?= $latestBackup ? esc($latestBackup['filename'] . ' (' . $latestBackup['size_kb'] . ' KB)') : esc(pms_t('Belum ada file backup', 'No backup files yet')) ?>
            </div>
            <?php if ($latestBackup): ?>
                <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($latestBackup['created_at']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Detail Panels -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Writable Folders -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                <i class="fa-solid fa-folder-open text-indigo-600"></i>
                <?= esc(pms_t('Izin Folder Penyimpanan', 'Storage Directory Permissions')) ?>
            </h3>
            <div class="divide-y divide-slate-100">
                <?php foreach ($dirChecks as $dc): ?>
                    <div class="py-2 flex items-center justify-between">
                        <span class="font-mono text-slate-700"><?= esc($dc['name']) ?></span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $dc['writable'] ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                            <?= $dc['writable'] ? 'WRITABLE' : ($dc['exists'] ? 'READ-ONLY' : 'MISSING') ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- PHP Extensions & Limits -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                <i class="fa-brands fa-php text-indigo-600"></i>
                <?= esc(pms_t('Ekstensi & Konfigurasi PHP', 'PHP Extensions & Limits')) ?>
            </h3>
            <div class="flex flex-wrap gap-1.5 mb-3">
                <?php foreach ($extChecks as $ex): ?>
                    <span class="px-2 py-1 rounded-lg font-mono text-[10px] font-bold <?= $ex['loaded'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
                        <i class="fa-solid <?= $ex['loaded'] ? 'fa-check' : 'fa-xmark' ?> mr-1"></i><?= esc($ex['name']) ?>
                    </span>
                <?php endforeach; ?>
            </div>
            <dl class="divide-y divide-slate-100 text-[11px]">
                <?php foreach ($phpLimits as $k => $v): ?>
                    <div class="py-1.5 flex justify-between">
                        <dt class="text-slate-500 font-mono"><?= esc($k) ?></dt>
                        <dd class="font-mono font-bold text-slate-800"><?= esc((string) $v) ?></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </div>

        <!-- Zero-Trust Security Overview -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-shield-halved text-emerald-600"></i>
                    <?= esc(pms_t('Keamanan Zero-Trust', 'Zero-Trust Security')) ?>
                </h3>
                <a href="<?= base_url('setup/security') ?>" class="text-[11px] font-semibold text-indigo-600 hover:underline"><?= esc(pms_t('Atur →', 'Configure →')) ?></a>
            </div>
            <?php
            $secItems = [
                [pms_t('Approval Perangkat (Device Trust)', 'Device Approval Protection'), ! empty($security['enforce_device_approval'])],
                [pms_t('IP Whitelist Filter', 'IP Whitelist Enforcement'), ! empty($security['enforce_ip_whitelist'])],
                [pms_t('Single Active Session', 'Single Active Session'), ! empty($security['single_session_per_user'])],
                [pms_t('Proteksi Brute-Force Login', 'Brute-Force Lockout'), (int) ($security['max_login_attempts'] ?? 0) > 0],
            ];
            ?>
            <div class="divide-y divide-slate-100">
                <?php foreach ($secItems as [$lbl, $on]): ?>
                    <div class="py-2 flex items-center justify-between">
                        <span class="text-slate-700"><?= esc($lbl) ?></span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $on ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <?= $on ? pms_t('AKTIF', 'ENABLED') : pms_t('NONAKTIF', 'OFF') ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
