<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc(pms_t('Performa Departemen', 'Department Performance')) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc(pms_t('Performa Departemen', 'Department Performance')) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$foPct    = $metrics['fo']['total'] > 0 ? round(($metrics['fo']['done'] / $metrics['fo']['total']) * 100, 1) : 0;
$hkPct    = $metrics['hk']['total'] > 0 ? round(($metrics['hk']['done'] / $metrics['hk']['total']) * 100, 1) : 0;
$fnbPct   = $metrics['fnb']['total'] > 0 ? round(($metrics['fnb']['done'] / $metrics['fnb']['total']) * 100, 1) : 0;
$salesPct = ($metrics['sales']['total'] ?? 0) > 0 ? round(($metrics['sales']['done'] / $metrics['sales']['total']) * 100, 1) : 0;
$engPct   = ($metrics['eng']['total'] ?? 0) > 0 ? round(($metrics['eng']['done'] / $metrics['eng']['total']) * 100, 1) : 0;
$hrdPct   = ($metrics['hrd']['total'] ?? 0) > 0 ? round(($metrics['hrd']['done'] / $metrics['hrd']['total']) * 100, 1) : 0;
$acctPct  = ($metrics['acct']['total'] ?? 0) > 0 ? round(($metrics['acct']['done'] / $metrics['acct']['total']) * 100, 1) : 0;
?>
<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-600 uppercase">Front Office</span>
                <span class="text-sm font-extrabold text-blue-600"><?= esc((string) $foPct) ?>%</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-2">
                <div class="h-full bg-blue-600 rounded-full" style="width: <?= esc((string) $foPct) ?>%"></div>
            </div>
            <p class="text-xs text-slate-500"><?= (int) $metrics['fo']['done'] ?> / <?= (int) $metrics['fo']['total'] ?> <?= esc(pms_t('reservasi terealisasi', 'realized reservations')) ?></p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-600 uppercase">Housekeeping</span>
                <span class="text-sm font-extrabold text-emerald-600"><?= esc((string) $hkPct) ?>%</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-2">
                <div class="h-full bg-emerald-600 rounded-full" style="width: <?= esc((string) $hkPct) ?>%"></div>
            </div>
            <p class="text-xs text-slate-500"><?= (int) $metrics['hk']['done'] ?> / <?= (int) $metrics['hk']['total'] ?> <?= esc(pms_t('task HK selesai', 'HK tasks completed')) ?></p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-600 uppercase">Food &amp; Beverage</span>
                <span class="text-sm font-extrabold text-amber-600"><?= esc((string) $fnbPct) ?>%</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-2">
                <div class="h-full bg-amber-500 rounded-full" style="width: <?= esc((string) $fnbPct) ?>%"></div>
            </div>
            <p class="text-xs text-slate-500"><?= (int) $metrics['fnb']['done'] ?> / <?= (int) $metrics['fnb']['total'] ?> <?= esc(pms_t('order F&B lunas', 'paid F&B orders')) ?></p>
        </div>

        <a href="<?= base_url('sales/lead-list') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm hover:border-indigo-400 transition">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-600 uppercase">Sales &amp; Marketing</span>
                <span class="text-sm font-extrabold text-indigo-600"><?= esc((string) $salesPct) ?>%</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-2">
                <div class="h-full bg-indigo-600 rounded-full" style="width: <?= esc((string) $salesPct) ?>%"></div>
            </div>
            <p class="text-xs text-slate-500"><?= (int) ($metrics['sales']['done'] ?? 0) ?> / <?= (int) ($metrics['sales']['total'] ?? 0) ?> <?= esc(pms_t('prospek Won', 'leads won')) ?></p>
        </a>

        <a href="<?= base_url('engineering/wo-list') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm hover:border-rose-400 transition">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-600 uppercase">Engineering</span>
                <span class="text-sm font-extrabold text-rose-600"><?= esc((string) $engPct) ?>%</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-2">
                <div class="h-full bg-rose-600 rounded-full" style="width: <?= esc((string) $engPct) ?>%"></div>
            </div>
            <p class="text-xs text-slate-500"><?= (int) ($metrics['eng']['done'] ?? 0) ?> / <?= (int) ($metrics['eng']['total'] ?? 0) ?> <?= esc(pms_t('Work Order selesai', 'Work Orders completed')) ?></p>
        </a>

        <a href="<?= base_url('hrd/employee-list') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm hover:border-teal-400 transition">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-600 uppercase">HRD</span>
                <span class="text-sm font-extrabold text-teal-600"><?= esc((string) $hrdPct) ?>%</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-2">
                <div class="h-full bg-teal-600 rounded-full" style="width: <?= esc((string) $hrdPct) ?>%"></div>
            </div>
            <p class="text-xs text-slate-500"><?= (int) ($metrics['hrd']['done'] ?? 0) ?> / <?= (int) ($metrics['hrd']['total'] ?? 0) ?> <?= esc(pms_t('hadir hari ini', 'present today')) ?></p>
        </a>

        <a href="<?= base_url('accounting/journal-list') ?>" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm hover:border-purple-400 transition">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-600 uppercase">Accounting</span>
                <span class="text-sm font-extrabold text-purple-600"><?= esc((string) $acctPct) ?>%</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-2">
                <div class="h-full bg-purple-600 rounded-full" style="width: <?= esc((string) $acctPct) ?>%"></div>
            </div>
            <p class="text-xs text-slate-500"><?= (int) ($metrics['acct']['done'] ?? 0) ?> / <?= (int) ($metrics['acct']['total'] ?? 0) ?> <?= esc(pms_t('jurnal posted', 'posted journals')) ?></p>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800"><?= esc(pms_t('Daftar Departemen Aktif', 'Active Departments List')) ?></h3>
            <div class="flex items-center gap-3 text-xs">
                <a href="<?= base_url('hrd/departments') ?>" class="text-teal-600 font-semibold hover:underline"><?= esc(pms_t('Kelola Jabatan HRD', 'Manage HRD Positions')) ?> &rarr;</a>
                <a href="<?= base_url('accounting/daily-revenue') ?>" class="text-purple-600 font-semibold hover:underline"><?= esc(pms_t('Revenue Harian', 'Daily Revenue')) ?> &rarr;</a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Kode', 'Code')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Nama Departemen', 'Department Name')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Pimpinan', 'Department Head')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Cost Center', 'Cost Center')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($departments)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada departemen aktif.', 'No active departments yet.')) ?></td></tr>
                    <?php else: foreach ($departments as $d): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-bold text-slate-700"><?= esc($d['code']) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($d['name']) ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($d['head_title'] ?: '-') ?></td>
                            <td class="px-4 py-3 font-mono text-slate-500"><?= esc($d['cost_center_code'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
