<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc(pms_t('Grafik Harian', 'Daily Charts')) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc(pms_t('Grafik Harian (14 Hari Terakhir)', 'Daily Charts (Last 14 Days)')) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-4"><i class="fa-solid fa-money-bill-trend-up text-emerald-600 mr-2"></i><?= esc(pms_t('Pendapatan Harian', 'Daily Revenue')) ?></h3>
        <div class="h-72"><canvas id="dailyRevChart"></canvas></div>
    </div>
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-4"><i class="fa-solid fa-calendar-day text-blue-600 mr-2"></i><?= esc(pms_t('Jumlah Check-In / Reservasi Harian', 'Daily Check-Ins / Reservations')) ?></h3>
        <div class="h-72"><canvas id="dailyCiChart"></canvas></div>
    </div>
</div>

<script>
const payRows = <?= json_encode($dailyPayments) ?>;
const ciRows  = <?= json_encode($dailyCheckins) ?>;

new Chart(document.getElementById('dailyRevChart'), {
    type: 'bar',
    data: {
        labels: payRows.map(r => r.dt),
        datasets: [{ label: '<?= esc(pms_t('Pendapatan (Rp)', 'Revenue (IDR)'), 'js') ?>', data: payRows.map(r => Number(r.total)), backgroundColor: '#10b981', borderRadius: 6 }]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
});

new Chart(document.getElementById('dailyCiChart'), {
    type: 'line',
    data: {
        labels: ciRows.map(r => r.dt),
        datasets: [{ label: '<?= esc(pms_t('Reservasi', 'Reservations'), 'js') ?>', data: ciRows.map(r => Number(r.total)), borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,0.1)', fill: true, tension: 0.3 }]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
<?= $this->endSection() ?>
