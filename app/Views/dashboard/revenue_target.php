<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc(pms_t('Target Pendapatan', 'Revenue Target')) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc(pms_t('Target Pendapatan', 'Revenue Target')) ?> (<?= esc($monthPrefix) ?>)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$pct = $monthlyTarget > 0 ? min(100, round(($totalCollected / $monthlyTarget) * 100, 1)) : 0;
?>
<div class="space-y-6">
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-3">
            <div>
                <h2 class="text-sm font-bold text-slate-800"><?= esc(pms_t('Progres Pencapaian Target Bulanan', 'Monthly Target Achievement Progress')) ?></h2>
                <p class="text-xs text-slate-500"><?= esc(pms_t('Periode', 'Period')) ?> <?= esc($monthPrefix) ?> &bull; <?= esc(pms_t('Tanggal Bisnis:', 'Business Date:')) ?> <?= esc($businessDate) ?></p>
            </div>
            <div class="text-right">
                <div class="text-lg font-extrabold text-blue-600"><?= esc((string) $pct) ?>%</div>
                <div class="text-xs text-slate-500">Rp <?= number_format($totalCollected, 0, ',', '.') ?> / Rp <?= number_format($monthlyTarget, 0, ',', '.') ?></div>
            </div>
        </div>
        <div class="w-full h-3.5 bg-slate-100 rounded-full overflow-hidden">
            <div class="h-full bg-blue-600 rounded-full transition-all" style="width: <?= esc((string) $pct) ?>%"></div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase"><?= esc(pms_t('Total Pembayaran Masuk', 'Total Payments Collected')) ?></div>
            <div class="text-xl font-extrabold text-emerald-600 mt-1">Rp <?= number_format($totalCollected, 0, ',', '.') ?></div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase"><?= esc(pms_t('Estimasi Pendapatan Kamar', 'Estimated Room Revenue')) ?></div>
            <div class="text-xl font-extrabold text-slate-900 mt-1">Rp <?= number_format($roomRev, 0, ',', '.') ?></div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase"><?= esc(pms_t('Pendapatan F&B (Lunas)', 'F&B Revenue (Paid)')) ?></div>
            <div class="text-xl font-extrabold text-indigo-600 mt-1">Rp <?= number_format($fnbRev, 0, ',', '.') ?></div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-4"><?= esc(pms_t('Tren Pendapatan Harian', 'Daily Revenue Trend')) ?> (<?= esc($monthPrefix) ?>)</h3>
        <div class="h-64"><canvas id="targetDailyChart"></canvas></div>
    </div>
</div>

<script>
const rows = <?= json_encode($dailyRows) ?>;
new Chart(document.getElementById('targetDailyChart'), {
    type: 'line',
    data: {
        labels: rows.map(r => r.dt),
        datasets: [{
            label: '<?= esc(pms_t('Pembayaran Harian (Rp)', 'Daily Payments (IDR)'), 'js') ?>',
            data: rows.map(r => Number(r.total)),
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37, 99, 235, 0.1)',
            fill: true,
            tension: 0.3
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
});
</script>
<?= $this->endSection() ?>
