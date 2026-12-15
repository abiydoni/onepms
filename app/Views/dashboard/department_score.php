<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Performa Departemen<?= $this->endSection() ?>
<?= $this->section('header') ?>Performa Departemen<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$foPct  = $metrics['fo']['total'] > 0 ? round(($metrics['fo']['done'] / $metrics['fo']['total']) * 100, 1) : 0;
$hkPct  = $metrics['hk']['total'] > 0 ? round(($metrics['hk']['done'] / $metrics['hk']['total']) * 100, 1) : 0;
$fnbPct = $metrics['fnb']['total'] > 0 ? round(($metrics['fnb']['done'] / $metrics['fnb']['total']) * 100, 1) : 0;
?>
<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-600 uppercase">Front Office</span>
                <span class="text-sm font-extrabold text-blue-600"><?= esc((string) $foPct) ?>%</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-2">
                <div class="h-full bg-blue-600 rounded-full" style="width: <?= esc((string) $foPct) ?>%"></div>
            </div>
            <p class="text-xs text-slate-500"><?= (int) $metrics['fo']['done'] ?> / <?= (int) $metrics['fo']['total'] ?> reservasi terealisasi (Check-In/Out)</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-600 uppercase">Housekeeping</span>
                <span class="text-sm font-extrabold text-emerald-600"><?= esc((string) $hkPct) ?>%</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-2">
                <div class="h-full bg-emerald-600 rounded-full" style="width: <?= esc((string) $hkPct) ?>%"></div>
            </div>
            <p class="text-xs text-slate-500"><?= (int) $metrics['hk']['done'] ?> / <?= (int) $metrics['hk']['total'] ?> task housekeeping selesai</p>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold text-slate-600 uppercase">Food &amp; Beverage</span>
                <span class="text-sm font-extrabold text-amber-600"><?= esc((string) $fnbPct) ?>%</span>
            </div>
            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-2">
                <div class="h-full bg-amber-500 rounded-full" style="width: <?= esc((string) $fnbPct) ?>%"></div>
            </div>
            <p class="text-xs text-slate-500"><?= (int) $metrics['fnb']['done'] ?> / <?= (int) $metrics['fnb']['total'] ?> order F&amp;B lunas</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h3 class="text-sm font-bold text-slate-800">Daftar Departemen Aktif</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama Departemen</th>
                        <th class="px-4 py-3">Pimpinan</th>
                        <th class="px-4 py-3">Cost Center</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($departments as $d): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-bold text-slate-700"><?= esc($d['code']) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($d['name']) ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($d['head_title'] ?: '-') ?></td>
                            <td class="px-4 py-3 font-mono text-slate-500"><?= esc($d['cost_center_code'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
