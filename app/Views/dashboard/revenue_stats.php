<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc(pms_t('Statistik Pendapatan', 'Revenue Statistics')) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc(pms_t('Statistik Pendapatan', 'Revenue Statistics')) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase"><?= esc(pms_t('Pendapatan Hari Ini', "Today's Revenue")) ?> (<?= esc($businessDate) ?>)</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">Rp <?= number_format($todayRevenue, 0, ',', '.') ?></div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase"><?= esc(pms_t('Pendapatan Bulan Ini', 'Revenue This Month')) ?></div>
            <div class="text-2xl font-extrabold text-blue-600 mt-1">Rp <?= number_format($monthRevenue, 0, ',', '.') ?></div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase"><?= esc(pms_t('Total Pendapatan Tercatat', 'Total Recorded Revenue')) ?></div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">Rp <?= number_format($totalRevenue, 0, ',', '.') ?></div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <h3 class="text-sm font-bold text-slate-800 mb-4"><?= esc(pms_t('Komposisi Metode Pembayaran', 'Payment Method Breakdown')) ?></h3>
            <div class="h-64"><canvas id="revMethodChart"></canvas></div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h3 class="text-sm font-bold text-slate-800"><?= esc(pms_t('Rincian per Metode Pembayaran', 'Breakdown by Payment Method')) ?></h3>
            </div>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200">
                    <tr><th class="px-4 py-3"><?= esc(pms_t('Metode', 'Method')) ?></th><th class="px-4 py-3 text-center"><?= esc(pms_t('Transaksi', 'Transactions')) ?></th><th class="px-4 py-3 text-right"><?= esc(pms_t('Total', 'Total')) ?></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($byMethod)): ?>
                        <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada pembayaran.', 'No payments recorded yet.')) ?></td></tr>
                    <?php else: foreach ($byMethod as $m): ?>
                        <tr>
                            <td class="px-4 py-3 font-semibold text-slate-800"><?= esc($m['method_name']) ?></td>
                            <td class="px-4 py-3 text-center"><?= (int) $m['trx_count'] ?></td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900">Rp <?= number_format((float) $m['total_amount'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const methodRows = <?= json_encode($byMethod) ?>;
new Chart(document.getElementById('revMethodChart'), {
    type: 'doughnut',
    data: {
        labels: methodRows.map(r => r.method_name),
        datasets: [{
            data: methodRows.map(r => Number(r.total_amount)),
            backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#6366f1', '#ec4899']
        }]
    },
    options: { responsive: true, maintainAspectRatio: false }
});
</script>
<?= $this->endSection() ?>
