<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-info mr-2 text-indigo-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('info/system-status') ?>" class="px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 hover:bg-emerald-100 text-emerald-700 text-xs font-semibold">
        <i class="cil-check-circle mr-1"></i> <?= esc(pms_t('Status Sistem', 'System Status')) ?>
    </a>
    <a href="<?= base_url('info/user-guide') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="cil-book mr-1"></i> <?= esc(pms_t('Panduan Pengguna', 'User Guide')) ?>
    </a>
    <?php if (! empty($is_superadmin)): ?>
        <a href="<?= base_url('info/license') ?>" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
            <i class="fa-solid fa-pen mr-1"></i> <?= esc(pms_t('Kelola Info & Lisensi', 'Manage App & License')) ?>
        </a>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$hotelName  = $company['name'] ?? get_master_setting('app_short_name');
$legalName  = $company['legal_name'] ?? get_master_setting('app_name');
$nameCol    = pms_is_id() ? 'name_id' : 'name_en';
$appName    = $license['app_name'] ?? 'OnePMS — One Property Management System';
$appVersion = $license['app_version'] ?? '1.0.0';
$relDate    = $license['release_date'] ?? '-';
$appDesc    = pms_is_id() ? ($license['app_description_id'] ?? '') : ($license['app_description_en'] ?? ($license['app_description_id'] ?? ''));
?>
<div class="space-y-5">
    <!-- Hero Brand Banner -->
    <div class="rounded-2xl bg-gradient-to-br from-slate-900 via-blue-900 to-indigo-800 text-white p-6 shadow-md relative overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-4 relative z-10">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-white/10 border border-white/20 p-2 flex items-center justify-center shrink-0">
                    <img src="<?= base_url('favicon.svg?v=2') ?>" alt="OnePMS" class="w-12 h-12">
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="text-xl font-black tracking-tight"><?= esc($appName) ?></h3>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-400 text-slate-900 text-[11px] font-black">v<?= esc($appVersion) ?></span>
                    </div>
                    <?php if ($appDesc !== ''): ?>
                        <p class="text-xs text-blue-100 mt-1 max-w-2xl"><?= esc($appDesc) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="text-right text-xs">
                <div class="text-blue-200"><?= esc(pms_t('Tanggal Rilis', 'Release Date')) ?></div>
                <div class="font-mono font-bold text-sm"><?= esc($relDate) ?></div>
                <div class="text-[11px] text-emerald-300 mt-1">
                    <i class="fa-solid fa-circle text-[8px] mr-1"></i>
                    <?= esc(pms_t('Biz Date Aktif:', 'Active Biz Date:')) ?> <?= esc($businessDate) ?>
                </div>
            </div>
        </div>
    </div>

    <!-- System Summary Cards -->
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] text-slate-500"><?= esc(pms_t('Modul Aktif', 'Active Modules')) ?></p>
            <p class="text-2xl font-black text-indigo-700 mt-1"><?= (int) $stats['modules'] ?></p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] text-slate-500"><?= esc(pms_t('Total Menu / Halaman', 'Total Menu Pages')) ?></p>
            <p class="text-2xl font-black text-slate-800 mt-1"><?= (int) $stats['pages'] ?></p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] text-slate-500"><?= esc(pms_t('Tabel Database', 'Database Tables')) ?></p>
            <p class="text-2xl font-black text-slate-800 mt-1"><?= (int) $stats['tables'] ?></p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] text-slate-500"><?= esc(pms_t('Kamar Aktif', 'Active Rooms')) ?></p>
            <p class="text-2xl font-black text-emerald-600 mt-1"><?= (int) $stats['rooms'] ?></p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] text-slate-500"><?= esc(pms_t('Pengguna Aktif', 'Active Users')) ?></p>
            <p class="text-2xl font-black text-blue-600 mt-1"><?= (int) $stats['users'] ?></p>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <p class="text-[11px] text-slate-500"><?= esc(pms_t('Cabang / Properti', 'Branches / Properties')) ?></p>
            <p class="text-2xl font-black text-purple-600 mt-1"><?= (int) $stats['branches'] ?></p>
        </div>
    </div>

    <!-- Property & Tech Stack -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 text-xs">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                <i class="fa-solid fa-hotel text-indigo-600"></i>
                <?= esc(pms_t('Properti Terdaftar', 'Registered Property')) ?>
            </h3>
            <dl class="divide-y divide-slate-100">
                <div class="py-2 flex justify-between gap-2">
                    <dt class="text-slate-500"><?= esc(pms_t('Nama Properti', 'Property Name')) ?></dt>
                    <dd class="font-bold text-slate-800 text-right"><?= esc($hotelName) ?></dd>
                </div>
                <div class="py-2 flex justify-between gap-2">
                    <dt class="text-slate-500"><?= esc(pms_t('Badan Hukum', 'Legal Entity')) ?></dt>
                    <dd class="font-semibold text-slate-700 text-right"><?= esc($legalName ?: '-') ?></dd>
                </div>
                <div class="py-2 flex justify-between gap-2">
                    <dt class="text-slate-500"><?= esc(pms_t('Alamat', 'Address')) ?></dt>
                    <dd class="text-slate-700 text-right"><?= esc(trim(($company['address'] ?? '') . ' ' . ($company['city'] ?? '')) ?: '-') ?></dd>
                </div>
                <div class="py-2 flex justify-between gap-2">
                    <dt class="text-slate-500"><?= esc(pms_t('Mata Uang & Zona Waktu', 'Currency & Timezone')) ?></dt>
                    <dd class="font-mono text-slate-700 text-right"><?= esc(($setting['currency_code'] ?? 'IDR') . ' • ' . ($setting['timezone'] ?? date_default_timezone_get())) ?></dd>
                </div>
            </dl>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
                <i class="fa-solid fa-microchip text-emerald-600"></i>
                <?= esc(pms_t('Arsitektur & Teknologi', 'Architecture & Tech Stack')) ?>
            </h3>
            <dl class="divide-y divide-slate-100">
                <div class="py-2 flex justify-between gap-2">
                    <dt class="text-slate-500">Framework</dt>
                    <dd class="font-mono font-bold text-slate-800">CodeIgniter <?= esc($ciVersion) ?></dd>
                </div>
                <div class="py-2 flex justify-between gap-2">
                    <dt class="text-slate-500">PHP Runtime</dt>
                    <dd class="font-mono font-bold text-slate-800">PHP <?= esc($phpVersion) ?></dd>
                </div>
                <div class="py-2 flex justify-between gap-2">
                    <dt class="text-slate-500">Database Engine</dt>
                    <dd class="font-mono font-bold text-slate-800"><?= esc($dbVersion) ?></dd>
                </div>
                <div class="py-2 flex justify-between gap-2">
                    <dt class="text-slate-500"><?= esc(pms_t('Edisi Lisensi', 'License Edition')) ?></dt>
                    <dd class="font-semibold text-indigo-700"><?= esc($license['license_edition'] ?? '-') ?></dd>
                </div>
            </dl>
        </div>
    </div>

    <!-- Modules Grid -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-bold text-slate-800"><?= esc(pms_t('Modul Terintegrasi OnePMS', 'Integrated OnePMS Modules')) ?></h3>
            <div class="flex items-center gap-3 text-xs">
                <a href="<?= base_url('info/changelog') ?>" class="text-indigo-600 font-semibold hover:underline"><?= esc(pms_t('Catatan Rilis', 'Release Notes')) ?> &rarr;</a>
                <a href="<?= base_url('info/license') ?>" class="text-indigo-600 font-semibold hover:underline"><?= esc(pms_t('Detail Lisensi', 'License Details')) ?> &rarr;</a>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 text-xs">
            <?php foreach ($modules as $m): ?>
                <div class="p-3 rounded-xl border border-slate-200 bg-slate-50/70 flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center shrink-0">
                        <?= pms_render_icon($m['icon'], 'w-4 h-4', 'text-sm') ?>
                    </div>
                    <div class="min-w-0">
                        <div class="font-bold text-slate-800 truncate"><?= esc($m[$nameCol] ?? $m['name_en']) ?></div>
                        <div class="text-[10px] text-slate-500"><?= (int) $m['page_count'] ?> <?= esc(pms_t('halaman', 'pages')) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
