<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-bolt mr-2 text-amber-500"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-record-meter')" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
    <i class="fa-solid fa-plus"></i><?= esc(pms_t('Catat Stand Meter', 'Record Meter Reading')) ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <!-- KPI -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm"><div class="text-[11px] font-bold text-slate-500 uppercase"><?= esc(pms_t('Total Pemakaian (60 Log Terakhir)', 'Total Usage (Last 60 Logs)')) ?></div><div class="text-xl font-extrabold text-blue-600 mt-1"><?= number_format($totalUsage, 2, ',', '.') ?> <?= esc($defaultUnit) ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm"><div class="text-[11px] font-bold text-slate-500 uppercase"><?= esc(pms_t('Estimasi Total Biaya', 'Estimated Total Cost')) ?></div><div class="text-xl font-extrabold text-emerald-700 mt-1">Rp <?= number_format($totalCost, 0, ',', '.') ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm"><div class="text-[11px] font-bold text-slate-500 uppercase"><?= esc(pms_t('Stand Meter Terakhir', 'Last Meter Reading')) ?></div><div class="text-xl font-extrabold text-slate-900 mt-1 font-mono"><?= number_format($lastReading, 2, ',', '.') ?></div></div>
    </div>

    <!-- Chart -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3"><?= esc(pms_t('Grafik Pemakaian', 'Usage Chart')) ?> (<?= esc($defaultUnit) ?>)</h3>
        <div class="h-56"><canvas id="energyUsageChart"></canvas></div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Tanggal', 'Date')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Meter', 'Meter')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Awal', 'Prev')) ?> &rarr; <?= esc(pms_t('Akhir', 'Curr')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Pemakaian', 'Usage')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Estimasi Biaya', 'Estimated Cost')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Pencatat', 'Recorded By')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Aksi', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada pencatatan meter.', 'No meter readings recorded yet.')) ?></td></tr>
                    <?php else: foreach ($logs as $l): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($l['log_date']) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($l['meter_name']) ?></td>
                            <td class="px-4 py-3 text-right font-mono text-[11px]"><?= number_format((float) $l['prev_reading'], 2) ?> &rarr; <?= number_format((float) $l['curr_reading'], 2) ?></td>
                            <td class="px-4 py-3 text-right font-bold text-blue-600"><?= number_format((float) $l['usage_amount'], 2) ?> <?= esc($l['unit']) ?></td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700">Rp <?= number_format((float) $l['total_cost'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($l['recorder_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url($routeBase . '/delete/' . $l['id']) ?>" class="inline" onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus Catatan Meter?', 'Delete Meter Record?'), 'js') ?>', text: '<?= esc(pms_t('Hapus catatan ini?', 'Delete this record?'), 'js') ?>', danger: true })">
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
        datasets: [{ label: <?= json_encode(pms_t('Pemakaian', 'Usage') . ' (' . $defaultUnit . ')') ?>, data: eRows.map(r => Number(r.usage_amount)), backgroundColor: '#f59e0b', borderRadius: 6 }]
    },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
});
</script>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-record-meter" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-record-meter')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-bolt text-amber-500"></i><?= esc(pms_t('Catat Stand Meter Baru', 'Record New Meter Reading')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-record-meter')" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/70 inline-flex items-center justify-center transition-colors">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url($routeBase . '/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="meter_type" value="<?= esc($meterType) ?>">
            <input type="hidden" name="redirect_to" value="<?= esc($routeBase) ?>">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tanggal', 'Date')) ?></label>
                    <input type="date" name="log_date" value="<?= esc($businessDate) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Nama Meter', 'Meter Name')) ?> *</label>
                    <input type="text" name="meter_name" value="<?= esc($defaultMeter) ?>" required placeholder="<?= esc(pms_t('Nama Meter', 'Meter Name')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Stand Awal', 'Previous Reading')) ?> *</label>
                    <input type="number" step="0.01" name="prev_reading" value="<?= esc((string) $lastReading) ?>" required placeholder="<?= esc(pms_t('Stand Awal', 'Previous Reading')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Stand Akhir *', 'Current Reading *')) ?></label>
                    <input type="number" step="0.01" name="curr_reading" required placeholder="<?= esc(pms_t('Stand Akhir *', 'Current Reading *')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Satuan', 'Unit')) ?></label>
                    <input type="text" name="unit" value="<?= esc($defaultUnit) ?>" placeholder="<?= esc(pms_t('Satuan', 'Unit')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tarif per Satuan (Rp)', 'Rate per Unit (Rp)')) ?></label>
                    <input type="number" step="0.01" name="unit_rate" value="<?= esc((string) $defaultRate) ?>" placeholder="<?= esc(pms_t('Tarif per Satuan (Rp)', 'Rate per Unit (Rp)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Catatan (Opsional)', 'Notes (Optional)')) ?></label>
                <input type="text" name="notes" placeholder="<?= esc(pms_t('Catatan (Opsional)', 'Notes (Optional)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-record-meter')" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Simpan Log', 'Save Log')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
