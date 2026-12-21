<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc(pms_t('Tren Bulanan', 'Monthly Trends')) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc(pms_t('Tren Bulanan (12 Bulan Terakhir)', 'Monthly Trends (Last 12 Months)')) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 mb-4"><i class="fa-solid fa-chart-line text-indigo-600 mr-2"></i><?= esc(pms_t('Tren Pendapatan Bulanan', 'Monthly Revenue Trend')) ?></h3>
            <div class="h-72"><canvas id="monthlyRevChart"></canvas></div>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 mb-4"><i class="fa-solid fa-chart-column text-sky-600 mr-2"></i><?= esc(pms_t('Tren Volume Reservasi Bulanan', 'Monthly Reservation Volume Trend')) ?></h3>
            <div class="h-72"><canvas id="monthlyResChart"></canvas></div>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h3 class="text-sm font-bold text-slate-800"><?= esc(pms_t('Ringkasan Bulanan', 'Monthly Summary')) ?></h3>
        </div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3"><?= esc(pms_t('Bulan', 'Month')) ?></th>
                    <th class="px-4 py-3 text-center"><?= esc(pms_t('Jumlah Reservasi', 'Reservations')) ?></th>
                    <th class="px-4 py-3 text-right"><?= esc(pms_t('Nilai Reservasi', 'Reservation Value')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($monthlyRes)): ?>
                    <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada data reservasi bulanan.', 'No monthly reservation data yet.')) ?></td></tr>
                <?php else: foreach ($monthlyRes as $m): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-bold text-slate-800"><?= esc($m['ym']) ?></td>
                        <td class="px-4 py-3 text-center font-semibold"><?= (int) $m['total_res'] ?></td>
                        <td class="px-4 py-3 text-right font-bold text-slate-900">Rp <?= number_format((float) $m['total_amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
const mRev = <?= json_encode($monthlyRevenue) ?>;
const mRes = <?= json_encode($monthlyRes) ?>;

new Chart(document.getElementById('monthlyRevChart'), {
    type: 'line',
    data: {
        labels: mRev.map(r => r.ym),
        datasets: [{ label: '<?= esc(pms_t('Pendapatan (Rp)', 'Revenue (IDR)'), 'js') ?>', data: mRev.map(r => Number(r.total)), borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,0.1)', fill: true, tension: 0.3 }]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
});

new Chart(document.getElementById('monthlyResChart'), {
    type: 'bar',
    data: {
        labels: mRes.map(r => r.ym),
        datasets: [{ label: '<?= esc(pms_t('Jumlah Reservasi', 'Reservations'), 'js') ?>', data: mRes.map(r => Number(r.total_res)), backgroundColor: '#0ea5e9', borderRadius: 6 }]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
</script>
<?= $this->endSection() ?>
