<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Grafik Harian<?= $this->endSection() ?>
<?= $this->section('header') ?>Grafik Harian (14 Hari Terakhir)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-4"><i class="fa-solid fa-money-bill-trend-up text-emerald-600 mr-2"></i>Pendapatan Harian</h3>
        <div class="h-72"><canvas id="dailyRevChart"></canvas></div>
    </div>
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-4"><i class="fa-solid fa-calendar-day text-blue-600 mr-2"></i>Jumlah Check-In / Reservasi Harian</h3>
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
        datasets: [{ label: 'Pendapatan (Rp)', data: payRows.map(r => Number(r.total)), backgroundColor: '#10b981', borderRadius: 6 }]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
});

new Chart(document.getElementById('dailyCiChart'), {
    type: 'line',
    data: {
        labels: ciRows.map(r => r.dt),
        datasets: [{ label: 'Reservasi', data: ciRows.map(r => Number(r.total)), borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,0.1)', fill: true, tension: 0.3 }]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
<?= $this->endSection() ?>
