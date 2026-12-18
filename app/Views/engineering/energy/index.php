<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-bolt mr-2 text-amber-500"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <!-- KPI -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm"><div class="text-[11px] font-bold text-slate-500 uppercase">Total Pemakaian (60 Log Terakhir)</div><div class="text-xl font-extrabold text-blue-600 mt-1"><?= number_format($totalUsage, 2, ',', '.') ?> <?= esc($defaultUnit) ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm"><div class="text-[11px] font-bold text-slate-500 uppercase">Estimasi Total Biaya</div><div class="text-xl font-extrabold text-emerald-700 mt-1">Rp <?= number_format($totalCost, 0, ',', '.') ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm"><div class="text-[11px] font-bold text-slate-500 uppercase">Stand Meter Terakhir</div><div class="text-xl font-extrabold text-slate-900 mt-1 font-mono"><?= number_format($lastReading, 2, ',', '.') ?></div></div>
    </div>

    <!-- Form Input Meter -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Catat Stand Meter Baru</h3>
        <form method="post" action="<?= base_url($routeBase . '/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="meter_type" value="<?= esc($meterType) ?>">
            <input type="hidden" name="redirect_to" value="<?= esc($routeBase) ?>">
            <input type="date" name="log_date" value="<?= esc($businessDate) ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="meter_name" value="<?= esc($defaultMeter) ?>" required placeholder="Nama Meter" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" step="0.01" name="prev_reading" value="<?= esc((string) $lastReading) ?>" required placeholder="Stand Awal" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" step="0.01" name="curr_reading" required placeholder="Stand Akhir *" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="unit" value="<?= esc($defaultUnit) ?>" placeholder="Satuan" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" step="0.01" name="unit_rate" value="<?= esc((string) $defaultRate) ?>" placeholder="Tarif per Satuan (Rp)" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="notes" placeholder="Catatan (Opsional)" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Simpan Log</button>
        </form>
    </div>

    <!-- Chart -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Grafik Pemakaian (<?= esc($defaultUnit) ?>)</h3>
        <div class="h-56"><canvas id="energyUsageChart"></canvas></div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Meter</th>
                        <th class="px-4 py-3 text-right">Awal &rarr; Akhir</th>
                        <th class="px-4 py-3 text-right">Pemakaian</th>
                        <th class="px-4 py-3 text-right">Estimasi Biaya</th>
                        <th class="px-4 py-3">Pencatat</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada pencatatan meter.</td></tr>
                    <?php else: foreach ($logs as $l): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($l['log_date']) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($l['meter_name']) ?></td>
                            <td class="px-4 py-3 text-right font-mono text-[11px]"><?= number_format((float) $l['prev_reading'], 2) ?> &rarr; <?= number_format((float) $l['curr_reading'], 2) ?></td>
                            <td class="px-4 py-3 text-right font-bold text-blue-600"><?= number_format((float) $l['usage_amount'], 2) ?> <?= esc($l['unit']) ?></td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700">Rp <?= number_format((float) $l['total_cost'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($l['recorder_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url($routeBase . '/delete/' . $l['id']) ?>" class="inline" onsubmit="return confirm('Hapus catatan ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="redirect_to" value="<?= esc($routeBase) ?>">
                                    <button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-600"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
const eRows = <?= json_encode($chartRows) ?>;
new Chart(document.getElementById('energyUsageChart'), {
    type: 'bar',
    data: {
        labels: eRows.map(r => r.log_date),
        datasets: [{ label: 'Pemakaian (<?= esc($defaultUnit) ?>)', data: eRows.map(r => Number(r.usage_amount)), backgroundColor: '#f59e0b', borderRadius: 6 }]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
});
</script>
<?= $this->endSection() ?>
