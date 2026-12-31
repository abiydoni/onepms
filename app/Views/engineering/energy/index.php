<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?>
<?php
    $hdrIcon = $meterType === 'WATER' ? 'fa-droplet text-sky-500' : ($meterType === 'GAS_FUEL' ? 'fa-fire-flame-curved text-orange-500' : 'fa-bolt text-amber-500');
?>
<i class="fa-solid <?= $hdrIcon ?> mr-2"></i><?= esc($title) ?>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('engineering/utility-setup') ?>" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs inline-flex items-center gap-1.5 transition-colors">
        <i class="fa-solid fa-sliders text-indigo-600"></i><?= esc(pms_t('Setup Tarif Utilitas', 'Utility Price Setup')) ?>
    </a>
    <button type="button" onclick="openEnergyModal()" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition-colors">
        <i class="fa-solid fa-plus"></i><?= esc(pms_t('Catat Stand Meter', 'Record Meter Reading')) ?>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $cfg = $utilityConfig ?? []; ?>
<div class="space-y-4">
    <!-- Active City Utility Tariff Strip -->
    <div class="bg-white border border-slate-200 text-slate-700 rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-0.5 rounded-md bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold text-[10.5px]">
                <i class="fa-solid fa-city mr-1"></i><?= esc($cfg['city_name'] ?? 'Jakarta') ?>
            </span>
            <?php if ($meterType === 'ELECTRICITY'): ?>
                <span class="text-slate-600">CT: <strong class="text-amber-700 font-mono">×<?= number_format((float) ($cfg['ct_multiplier'] ?? 800), 0, ',', '.') ?></strong></span>
                <span class="text-slate-300">·</span>
                <span class="text-slate-600">LWBP: <strong class="text-emerald-700 font-mono">Rp <?= number_format((float) ($cfg['lwbp_price'] ?? 1035.78), 2, ',', '.') ?>/kWh</strong></span>
                <span class="text-slate-300">·</span>
                <span class="text-slate-600">WBP: <strong class="text-rose-600 font-mono">Rp <?= number_format((float) ($cfg['wbp_price'] ?? 1553.67), 2, ',', '.') ?>/kWh</strong></span>
            <?php elseif ($meterType === 'WATER'): ?>
                <span class="text-slate-600"><?= esc(pms_t('Tarif PDAM Aktif:', 'Active PDAM Rate:')) ?> <strong class="text-sky-700 font-mono">Rp <?= number_format((float) ($cfg['pdam_water_price'] ?? 12500), 0, ',', '.') ?> / m³</strong></span>
            <?php else: ?>
                <span class="text-slate-600">Gas Kitchen: <strong class="text-orange-600 font-mono">Rp <?= number_format((float) ($cfg['gas_kitchen_price'] ?? 14000), 0, ',', '.') ?> / <?= esc($cfg['gas_kitchen_unit'] ?? 'unit') ?></strong></span>
                <span class="text-slate-300">·</span>
                <span class="text-slate-600">Solar Fuel: <strong class="text-emerald-700 font-mono">Rp <?= number_format((float) ($cfg['solar_fuel_price'] ?? 20400), 0, ',', '.') ?> / Liter</strong></span>
            <?php endif; ?>
        </div>
        <a href="<?= base_url('engineering/utility-setup') ?>" class="text-[11px] font-bold text-indigo-600 hover:text-indigo-800 inline-flex items-center gap-1">
            <i class="fa-solid fa-pen-to-square"></i><?= esc(pms_t('Ubah Tarif Kota', 'Edit City Rates')) ?>
        </a>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 md:grid-cols-<?= $meterType === 'WATER' ? '3' : '4' ?> gap-3">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase"><?= esc(pms_t('Total Pemakaian (60 Log)', 'Total Usage (60 Logs)')) ?></div>
            <div class="text-xl font-extrabold text-blue-600 mt-1"><?= number_format($totalUsage, 2, ',', '.') ?> <?= esc($defaultUnit) ?></div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase"><?= esc(pms_t('Estimasi Total Biaya', 'Estimated Total Cost')) ?></div>
            <div class="text-xl font-extrabold text-emerald-700 mt-1">Rp <?= number_format($totalCost, 0, ',', '.') ?></div>
        </div>
        <?php if ($meterType === 'ELECTRICITY'): ?>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase">LWBP vs WBP</div>
            <div class="text-xs font-bold text-slate-800 mt-1.5 space-y-0.5 font-mono">
                <div class="text-emerald-700">LWBP: Rp <?= number_format((float) ($breakdown['lwbp_cost'] ?? 0), 0, ',', '.') ?></div>
                <div class="text-rose-600">WBP: Rp <?= number_format((float) ($breakdown['wbp_cost'] ?? 0), 0, ',', '.') ?></div>
            </div>
        </div>
        <?php elseif ($meterType === 'GAS_FUEL'): ?>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase">Gas Kitchen vs Solar</div>
            <div class="text-xs font-bold text-slate-800 mt-1.5 space-y-0.5 font-mono">
                <div class="text-orange-600">Gas: Rp <?= number_format((float) ($breakdown['gas_cost'] ?? 0), 0, ',', '.') ?></div>
                <div class="text-emerald-700">Solar: Rp <?= number_format((float) ($breakdown['solar_cost'] ?? 0), 0, ',', '.') ?></div>
            </div>
        </div>
        <?php endif; ?>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
            <div class="text-[11px] font-bold text-slate-500 uppercase"><?= esc(pms_t('Stand Meter Terakhir', 'Last Meter Reading')) ?></div>
            <div class="text-xl font-extrabold text-slate-900 mt-1 font-mono"><?= number_format($lastReading, 2, ',', '.') ?></div>
        </div>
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
                        <th class="px-4 py-3"><?= esc(pms_t('Meter & Jenis Tarif', 'Meter & Tariff Type')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Awal', 'Prev')) ?> &rarr; <?= esc(pms_t('Akhir', 'Curr')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Pemakaian', 'Usage')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Tarif', 'Rate')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Estimasi Biaya', 'Estimated Cost')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Pencatat', 'Recorded By')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Aksi', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="8" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada pencatatan meter.', 'No meter readings recorded yet.')) ?></td></tr>
                    <?php else: foreach ($logs as $l): ?>
                        <?php
                            $st = strtoupper((string) ($l['sub_type'] ?? ''));
                            $ct = (float) ($l['ct_multiplier'] ?? 1);
                            $badgeMap = [
                                'LWBP'        => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'LWBP'],
                                'WBP'         => ['bg-rose-50 text-rose-700 border-rose-200', 'WBP'],
                                'FLAT'        => ['bg-slate-100 text-slate-600 border-slate-200', 'FLAT'],
                                'PDAM'        => ['bg-sky-50 text-sky-700 border-sky-200', 'PDAM'],
                                'GAS_KITCHEN' => ['bg-orange-50 text-orange-700 border-orange-200', 'GAS KITCHEN'],
                                'SOLAR_FUEL'  => ['bg-emerald-50 text-emerald-700 border-emerald-200', 'SOLAR FUEL'],
                            ];
                            $bMeta = $badgeMap[$st] ?? null;
                        ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($l['log_date']) ?></td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900 flex flex-wrap items-center gap-1.5">
                                    <span><?= esc($l['meter_name']) ?></span>
                                    <?php if ($bMeta): ?>
                                        <span class="px-1.5 py-0.5 rounded border text-[9.5px] font-extrabold <?= $bMeta[0] ?>"><?= esc($bMeta[1]) ?></span>
                                    <?php endif; ?>
                                    <?php if ($meterType === 'ELECTRICITY' && $ct > 1): ?>
                                        <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 font-mono text-[9.5px] font-bold">×<?= number_format($ct, 0) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (! empty($l['notes'])): ?>
                                    <div class="text-[10.5px] text-slate-400 mt-0.5"><?= esc($l['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-[11px]"><?= number_format((float) $l['prev_reading'], 2) ?> &rarr; <?= number_format((float) $l['curr_reading'], 2) ?></td>
                            <td class="px-4 py-3 text-right font-bold text-blue-600"><?= number_format((float) $l['usage_amount'], 2, ',', '.') ?> <?= esc($l['unit']) ?></td>
                            <td class="px-4 py-3 text-right font-mono text-[11px] text-slate-500">Rp <?= number_format((float) $l['unit_rate'], 2, ',', '.') ?></td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700">Rp <?= number_format((float) $l['total_cost'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($l['recorder_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url($routeBase . '/delete/' . $l['id']) ?>" class="inline" onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hapus Catatan Meter?', 'Delete Meter Record?'), 'js') ?>', text: '<?= esc(pms_t('Hapus catatan ini?', 'Delete this record?'), 'js') ?>', danger: true })">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="redirect_to" value="<?= esc($routeBase) ?>">
                                    <button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-600 hover:bg-rose-100"><i class="fa-solid fa-trash"></i></button>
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
        labels: eRows.map(r => r.log_date + (r.sub_type ? ' (' + r.sub_type + ')' : '')),
        datasets: [{ label: <?= json_encode(pms_t('Pemakaian', 'Usage') . ' (' . $defaultUnit . ')') ?>, data: eRows.map(r => Number(r.usage_amount)), backgroundColor: '<?= $meterType === 'WATER' ? '#0ea5e9' : ($meterType === 'GAS_FUEL' ? '#f97316' : '#f59e0b') ?>', borderRadius: 6 }]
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
                <i class="fa-solid <?= $hdrIcon ?>"></i><?= esc(pms_t('Catat Stand Meter Baru', 'Record New Meter Reading')) ?>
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
                    <input type="text" name="meter_name" id="m_meter_name" value="<?= esc($defaultMeter) ?>" required class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>

            <?php if ($meterType === 'ELECTRICITY'): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Jenis Tarif PLN', 'PLN Tariff Period')) ?> *</label>
                    <select name="sub_type" id="m_sub_type" onchange="applySubTypePreset()" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-semibold">
                        <option value="LWBP">LWBP — Off-Peak (Rp <?= number_format((float) ($cfg['lwbp_price'] ?? 1035.78), 2, ',', '.') ?>/kWh)</option>
                        <option value="WBP">WBP — Peak (Rp <?= number_format((float) ($cfg['wbp_price'] ?? 1553.67), 2, ',', '.') ?>/kWh)</option>
                        <option value="FLAT"><?= esc(pms_t('Sub-Meter Langsung (CT = 1)', 'Direct Sub-Meter (CT = 1)')) ?></option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">CT Multiplier</label>
                    <input type="number" step="0.01" min="1" name="ct_multiplier" id="m_ct" value="<?= esc((string) ($cfg['ct_multiplier'] ?? 800)) ?>" oninput="updateMeterPreview()" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono">
                </div>
            </div>
            <?php elseif ($meterType === 'GAS_FUEL'): ?>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Kategori Gas / BBM', 'Gas / Fuel Category')) ?> *</label>
                <select name="sub_type" id="m_sub_type" onchange="applySubTypePreset()" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white font-semibold">
                    <option value="GAS_KITCHEN">Gas Kitchen / LPG (Rp <?= number_format((float) ($cfg['gas_kitchen_price'] ?? 14000), 0, ',', '.') ?> / <?= esc($cfg['gas_kitchen_unit'] ?? 'unit') ?>)</option>
                    <option value="SOLAR_FUEL">Solar Fuel / Genset (Rp <?= number_format((float) ($cfg['solar_fuel_price'] ?? 20400), 0, ',', '.') ?> / Liter)</option>
                </select>
            </div>
            <?php else: ?>
            <input type="hidden" name="sub_type" value="PDAM">
            <?php endif; ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Stand Awal', 'Previous Reading')) ?> *</label>
                    <input type="number" step="0.01" name="prev_reading" id="m_prev" value="<?= esc((string) $lastReading) ?>" oninput="updateMeterPreview()" required class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Stand Akhir *', 'Current Reading *')) ?></label>
                    <input type="number" step="0.01" name="curr_reading" id="m_curr" oninput="updateMeterPreview()" required class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Satuan', 'Unit')) ?></label>
                    <input type="text" name="unit" id="m_unit" value="<?= esc($defaultUnit) ?>" oninput="updateMeterPreview()" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= esc(pms_t('Tarif per Satuan (Rp)', 'Rate per Unit (Rp)')) ?></label>
                    <input type="number" step="0.01" name="unit_rate" id="m_rate" value="<?= esc((string) $defaultRate) ?>" oninput="updateMeterPreview()" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-mono">
                </div>
            </div>

            <!-- Live Calculation Preview Box -->
            <div class="rounded-xl bg-indigo-50/80 border border-indigo-200 px-3.5 py-2.5 flex items-center justify-between">
                <div>
                    <div class="text-[10px] font-bold uppercase text-indigo-500"><?= esc(pms_t('Perhitungan Otomatis', 'Auto Calculation')) ?></div>
                    <div id="m_preview_formula" class="text-[11px] font-mono text-indigo-900 font-semibold mt-0.5">—</div>
                </div>
                <div class="text-right">
                    <div class="text-[10px] font-bold uppercase text-emerald-600"><?= esc(pms_t('Estimasi Biaya', 'Est. Cost')) ?></div>
                    <div id="m_preview_cost" class="text-sm font-extrabold text-emerald-700 font-mono">Rp 0</div>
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

<script>
const UTIL_CFG = {
    meterType: <?= json_encode($meterType) ?>,
    ct: <?= json_encode((float) ($cfg['ct_multiplier'] ?? 800)) ?>,
    lwbp: <?= json_encode((float) ($cfg['lwbp_price'] ?? 1035.78)) ?>,
    wbp: <?= json_encode((float) ($cfg['wbp_price'] ?? 1553.67)) ?>,
    pdam: <?= json_encode((float) ($cfg['pdam_water_price'] ?? 12500)) ?>,
    gasPrice: <?= json_encode((float) ($cfg['gas_kitchen_price'] ?? 14000)) ?>,
    gasUnit: <?= json_encode((string) ($cfg['gas_kitchen_unit'] ?: 'unit')) ?>,
    solarPrice: <?= json_encode((float) ($cfg['solar_fuel_price'] ?? 20400)) ?>
};

function openEnergyModal() {
    applySubTypePreset();
    pmsOpenModal('modal-record-meter');
}

function applySubTypePreset() {
    const subEl  = document.getElementById('m_sub_type');
    const rateEl = document.getElementById('m_rate');
    const unitEl = document.getElementById('m_unit');
    const ctEl   = document.getElementById('m_ct');
    const nameEl = document.getElementById('m_meter_name');

    if (UTIL_CFG.meterType === 'ELECTRICITY' && subEl) {
        const v = subEl.value;
        if (v === 'WBP') {
            if (rateEl) rateEl.value = UTIL_CFG.wbp;
            if (ctEl)   ctEl.value   = UTIL_CFG.ct;
            if (nameEl && nameEl.value.includes('LWBP')) nameEl.value = 'Main PLN (WBP)';
        } else if (v === 'FLAT') {
            if (rateEl) rateEl.value = UTIL_CFG.lwbp;
            if (ctEl)   ctEl.value   = 1;
        } else {
            if (rateEl) rateEl.value = UTIL_CFG.lwbp;
            if (ctEl)   ctEl.value   = UTIL_CFG.ct;
        }
    } else if (UTIL_CFG.meterType === 'GAS_FUEL' && subEl) {
        if (subEl.value === 'SOLAR_FUEL') {
            if (rateEl) rateEl.value = UTIL_CFG.solarPrice;
            if (unitEl) unitEl.value = 'Liter';
            if (nameEl) nameEl.value = 'Solar Genset';
        } else {
            if (rateEl) rateEl.value = UTIL_CFG.gasPrice;
            if (unitEl) unitEl.value = UTIL_CFG.gasUnit;
            if (nameEl) nameEl.value = 'Gas Kitchen (LPG)';
        }
    }
    updateMeterPreview();
}

function updateMeterPreview() {
    const prev = parseFloat(document.getElementById('m_prev')?.value) || 0;
    const curr = parseFloat(document.getElementById('m_curr')?.value) || 0;
    const ct   = UTIL_CFG.meterType === 'ELECTRICITY' ? Math.max(1, parseFloat(document.getElementById('m_ct')?.value) || 1) : 1;
    const rate = Math.max(0, parseFloat(document.getElementById('m_rate')?.value) || 0);
    const unit = document.getElementById('m_unit')?.value || 'unit';

    const diff  = Math.max(0, curr - prev);
    const usage = diff * ct;
    const cost  = usage * rate;

    const fEl = document.getElementById('m_preview_formula');
    const cEl = document.getElementById('m_preview_cost');
    if (fEl) {
        fEl.textContent = ct > 1
            ? `${diff.toFixed(2)} × CT ${ct} = ${usage.toLocaleString('id-ID', { maximumFractionDigits: 2 })} ${unit}`
            : `${usage.toLocaleString('id-ID', { maximumFractionDigits: 2 })} ${unit} × Rp ${rate.toLocaleString('id-ID', { maximumFractionDigits: 2 })}`;
    }
    if (cEl) {
        cEl.textContent = 'Rp ' + Math.round(cost).toLocaleString('id-ID');
    }
}
</script>
<?= $this->endSection() ?>
