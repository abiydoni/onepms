<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-sliders mr-2 text-indigo-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('engineering/electricity-log') ?>" class="px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold text-xs inline-flex items-center gap-1.5 border border-amber-200 transition-colors">
        <i class="fa-solid fa-bolt"></i><?= esc(pms_t('Log Listrik', 'Electricity')) ?>
    </a>
    <a href="<?= base_url('engineering/water-log') ?>" class="px-3 py-2 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 font-bold text-xs inline-flex items-center gap-1.5 border border-sky-200 transition-colors">
        <i class="fa-solid fa-droplet"></i><?= esc(pms_t('Log Air PDAM', 'Water PDAM')) ?>
    </a>
    <a href="<?= base_url('engineering/gas-fuel-log') ?>" class="px-3 py-2 rounded-xl bg-orange-50 hover:bg-orange-100 text-orange-700 font-bold text-xs inline-flex items-center gap-1.5 border border-orange-200 transition-colors">
        <i class="fa-solid fa-fire-flame-curved"></i><?= esc(pms_t('Log Gas & Solar', 'Gas & Solar')) ?>
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-5">
    <!-- Property / City Selector Bar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 text-xs">
            <div class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                <i class="fa-solid fa-city text-sm"></i>
            </div>
            <div>
                <div class="font-extrabold text-slate-900">
                    <?= esc(pms_t('Tarif Standar Utilitas Per Kota / Properti', 'Standard City / Property Utility Tariffs')) ?>
                </div>
                <div class="text-[11px] text-slate-500">
                    <?= esc(pms_t(
                        'Tarif yang disimpan di sini otomatis digunakan untuk menghitung biaya Listrik (CT × LWBP/WBP), Air PDAM, Gas Kitchen, dan BBM Solar di seluruh menu Engineering.',
                        'Rates saved here automatically calculate Electricity (CT × LWBP/WBP), PDAM Water, Gas Kitchen, and Solar Fuel costs across all Engineering pages.'
                    )) ?>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <?php if (! empty($can_access_all_branches) && count($branches ?? []) > 1): ?>
                <form method="get" action="<?= base_url('engineering/utility-setup') ?>" class="flex items-center gap-2">
                    <select name="branch_id" onchange="this.form.submit()" class="px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 bg-slate-50 text-slate-700 focus:outline-none focus:border-indigo-500">
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" <?= (int) $branchId === (int) $b['id'] ? 'selected' : '' ?>>
                                <?= esc($b['code'] . ' — ' . $b['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            <?php elseif (! empty($selectedBranch)): ?>
                <span class="px-3 py-1.5 rounded-xl bg-slate-100 border border-slate-200 text-xs font-bold text-slate-700 inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-building text-indigo-500"></i>
                    <?= esc(($selectedBranch['code'] ?? '') . ' — ' . ($selectedBranch['name'] ?? '')) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Card: Utility Price Configurations (Standard Light Theme) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/60 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
                    <i class="fa-solid fa-bolt text-amber-500"></i>
                    <span><?= esc(pms_t('Konfigurasi Tarif Utilitas (Utility Price Configurations)', 'Utility Price Configurations')) ?></span>
                </h2>
                <p class="text-[11px] text-slate-500 mt-0.5">
                    <?= esc(pms_t('Sesuaikan faktor kali CT dan tarif standar PLN, PDAM, Gas Dapur & Solar sesuai kota properti Anda.', 'Adjust CT multiplier and standard PLN, PDAM, Gas Kitchen & Solar rates for your property city.')) ?>
                </p>
            </div>
            <?php if (! empty($config['updated_at'])): ?>
                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-[10.5px] font-mono text-slate-500">
                    <?= esc(pms_t('Terakhir diperbarui:', 'Last updated:')) ?> <?= esc(date('d M Y H:i', strtotime((string) $config['updated_at']))) ?>
                </span>
            <?php endif; ?>
        </div>

        <form method="post" action="<?= base_url('engineering/utility-setup/save') ?>" class="p-6 space-y-5 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="branch_id" value="<?= (int) ($branchId ?: 0) ?>">

            <!-- Row 1: Electricity (CT Multiplier, LWBP Price, WBP Price) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-slate-700 font-semibold mb-1.5">
                        CT Multiplier (Electricity) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="1" name="ct_multiplier" id="cfg_ct" required
                           value="<?= esc((string) $config['ct_multiplier']) ?>" oninput="updateUtilitySimulator()"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-900 font-mono text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    <p class="text-[10.5px] text-slate-400 mt-1"><?= esc(pms_t('Faktor kali CT meter PLN (isi 1 jika tanpa CT).', 'PLN CT ratio factor (set 1 if direct meter).')) ?></p>
                </div>

                <div>
                    <label class="block text-slate-700 font-semibold mb-1.5">
                        LWBP Price (IDR / kWh) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="lwbp_price" id="cfg_lwbp" required
                           value="<?= esc((string) $config['lwbp_price']) ?>" oninput="updateUtilitySimulator()"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-900 font-mono text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    <p class="text-[10.5px] text-slate-400 mt-1"><?= esc(pms_t('Luar Waktu Beban Puncak (22:00 – 17:00).', 'Off-Peak electricity tariff (22:00 – 17:00).')) ?></p>
                </div>

                <div>
                    <label class="block text-slate-700 font-semibold mb-1.5">
                        WBP Price (IDR / kWh) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="wbp_price" id="cfg_wbp" required
                           value="<?= esc((string) $config['wbp_price']) ?>" oninput="updateUtilitySimulator()"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-900 font-mono text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                    <p class="text-[10.5px] text-slate-400 mt-1"><?= esc(pms_t('Waktu Beban Puncak (17:00 – 22:00).', 'Peak-hour electricity tariff (17:00 – 22:00).')) ?></p>
                </div>
            </div>

            <!-- Row 2: PDAM Water, Gas Kitchen, Solar Fuel -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-slate-700 font-semibold mb-1.5">
                        PDAM Water Price (IDR / m³) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="pdam_water_price" id="cfg_pdam" required
                           value="<?= esc((string) $config['pdam_water_price']) ?>" oninput="updateUtilitySimulator()"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-900 font-mono text-sm focus:outline-none focus:border-sky-500 focus:ring-2 focus:ring-sky-100">
                    <p class="text-[10.5px] text-slate-400 mt-1"><?= esc(pms_t('Tarif standar air PDAM kota setempat per m³.', 'Standard municipal PDAM water rate per m³.')) ?></p>
                </div>

                <div>
                    <label class="block text-slate-700 font-semibold mb-1.5">
                        Gas Kitchen Price (IDR / <?= esc($config['gas_kitchen_unit'] ?: 'unit') ?>) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="gas_kitchen_price" id="cfg_gas" required
                           value="<?= esc((string) $config['gas_kitchen_price']) ?>" oninput="updateUtilitySimulator()"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-900 font-mono text-sm focus:outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-100">
                    <p class="text-[10.5px] text-slate-400 mt-1"><?= esc(pms_t('Harga standar gas LPG / pipa dapur per unit/kg.', 'Standard kitchen LPG / gas rate per unit/kg.')) ?></p>
                </div>

                <div>
                    <label class="block text-slate-700 font-semibold mb-1.5">
                        Solar Fuel Price (IDR / Liter) <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="solar_fuel_price" id="cfg_solar" required
                           value="<?= esc((string) $config['solar_fuel_price']) ?>" oninput="updateUtilitySimulator()"
                           class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-900 font-mono text-sm focus:outline-none focus:border-emerald-500 focus:ring-2 focus:ring-emerald-100">
                    <p class="text-[10.5px] text-slate-400 mt-1"><?= esc(pms_t('Harga BBM Solar industri/Dexlite untuk genset.', 'Diesel/Solar fuel price per Liter for genset.')) ?></p>
                </div>
            </div>

            <!-- Row 3: City Label, Gas Unit & Notes -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-4 border-t border-slate-100">
                <div>
                    <label class="block text-slate-700 font-semibold mb-1.5"><?= esc(pms_t('Kota / Wilayah Tarif', 'City / Tariff Region')) ?></label>
                    <input type="text" name="city_name" value="<?= esc($config['city_name'] ?? 'Jakarta') ?>"
                           placeholder="Jakarta / Surabaya / Bali / Bandung"
                           class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 text-xs focus:bg-white focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-1.5"><?= esc(pms_t('Satuan Gas Kitchen', 'Gas Kitchen Unit')) ?></label>
                    <input type="text" name="gas_kitchen_unit" value="<?= esc($config['gas_kitchen_unit'] ?: 'unit') ?>"
                           placeholder="unit / kg / m³"
                           class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 text-xs focus:bg-white focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                </div>
                <div>
                    <label class="block text-slate-700 font-semibold mb-1.5"><?= esc(pms_t('Catatan Tarif (Opsional)', 'Tariff Notes (Optional)')) ?></label>
                    <input type="text" name="notes" value="<?= esc($config['notes'] ?? '') ?>"
                           placeholder="<?= esc(pms_t('Misal: Golongan B3/TM PLN 2026', 'e.g. PLN B3/TM Commercial 2026')) ?>"
                           class="w-full px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-300 text-slate-900 text-xs focus:bg-white focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-100">
                <span class="text-[11px] text-slate-500">
                    <i class="fa-solid fa-circle-info text-indigo-500 mr-1"></i>
                    <?= esc(pms_t('Rumus Listrik: (Stand Akhir − Stand Awal) × CT Multiplier × Tarif LWBP/WBP', 'Electricity Formula: (Curr − Prev) × CT Multiplier × LWBP/WBP Price')) ?>
                </span>
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-sm inline-flex items-center gap-2 transition-colors">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span><?= esc(pms_t('Simpan Konfigurasi Tarif', 'Save Utility Configurations')) ?></span>
                </button>
            </div>
        </form>
    </div>

    <!-- Bottom Grid: Live MTD Engineering Utility Cost Summary + Live Tariff Simulator -->
    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
        <!-- MTD Utility Cost Breakdown (Linked to Electricity, Water & Gas/Fuel Logs) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-900">
                            <i class="fa-solid fa-chart-pie text-indigo-600 mr-1.5"></i>
                            <?= esc(pms_t('Ringkasan Biaya Utilitas Bulan Ini (MTD)', 'Month-to-Date Utility Cost Summary')) ?>
                        </h3>
                        <p class="text-[11px] text-slate-500 font-mono mt-0.5"><?= esc($monthStart) ?> &rarr; <?= esc($businessDate) ?> (<?= (int) $mtdSummary['log_count'] ?> log)</p>
                    </div>
                    <div class="text-right">
                        <div class="text-[10px] font-bold uppercase text-slate-400"><?= esc(pms_t('Total Estimasi', 'Grand Total')) ?></div>
                        <div class="text-base font-extrabold text-emerald-700">Rp <?= number_format((float) $mtdSummary['total_cost'], 0, ',', '.') ?></div>
                    </div>
                </div>

                <div class="divide-y divide-slate-100 text-xs">
                    <a href="<?= base_url('engineering/electricity-log') ?>" class="px-5 py-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-bolt"></i></span>
                            <div>
                                <div class="font-bold text-slate-800"><?= esc(pms_t('Listrik PLN — LWBP (Off-Peak)', 'Electricity PLN — LWBP (Off-Peak)')) ?></div>
                                <div class="text-[10.5px] text-slate-400"><?= number_format((float) $mtdSummary['lwbp_usage'], 2, ',', '.') ?> kWh</div>
                            </div>
                        </div>
                        <div class="font-extrabold text-slate-900">Rp <?= number_format((float) $mtdSummary['lwbp_cost'], 0, ',', '.') ?></div>
                    </a>

                    <a href="<?= base_url('engineering/electricity-log') ?>" class="px-5 py-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center"><i class="fa-solid fa-bolt"></i></span>
                            <div>
                                <div class="font-bold text-slate-800"><?= esc(pms_t('Listrik PLN — WBP (Peak)', 'Electricity PLN — WBP (Peak)')) ?></div>
                                <div class="text-[10.5px] text-slate-400"><?= number_format((float) $mtdSummary['wbp_usage'], 2, ',', '.') ?> kWh</div>
                            </div>
                        </div>
                        <div class="font-extrabold text-slate-900">Rp <?= number_format((float) $mtdSummary['wbp_cost'], 0, ',', '.') ?></div>
                    </a>

                    <a href="<?= base_url('engineering/water-log') ?>" class="px-5 py-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center"><i class="fa-solid fa-droplet"></i></span>
                            <div>
                                <div class="font-bold text-slate-800"><?= esc(pms_t('Air PDAM', 'PDAM Water')) ?></div>
                                <div class="text-[10.5px] text-slate-400"><?= number_format((float) $mtdSummary['water_usage'], 2, ',', '.') ?> m³</div>
                            </div>
                        </div>
                        <div class="font-extrabold text-slate-900">Rp <?= number_format((float) $mtdSummary['water_cost'], 0, ',', '.') ?></div>
                    </a>

                    <a href="<?= base_url('engineering/gas-fuel-log') ?>" class="px-5 py-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-orange-50 text-orange-600 flex items-center justify-center"><i class="fa-solid fa-fire-flame-curved"></i></span>
                            <div>
                                <div class="font-bold text-slate-800"><?= esc(pms_t('Gas Kitchen (LPG)', 'Gas Kitchen (LPG)')) ?></div>
                                <div class="text-[10.5px] text-slate-400"><?= number_format((float) $mtdSummary['gas_usage'], 2, ',', '.') ?> <?= esc($config['gas_kitchen_unit'] ?: 'unit') ?></div>
                            </div>
                        </div>
                        <div class="font-extrabold text-slate-900">Rp <?= number_format((float) $mtdSummary['gas_cost'], 0, ',', '.') ?></div>
                    </a>

                    <a href="<?= base_url('engineering/gas-fuel-log') ?>" class="px-5 py-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-gas-pump"></i></span>
                            <div>
                                <div class="font-bold text-slate-800"><?= esc(pms_t('BBM Solar Genset', 'Solar Fuel (Genset)')) ?></div>
                                <div class="text-[10.5px] text-slate-400"><?= number_format((float) $mtdSummary['solar_usage'], 2, ',', '.') ?> Liter</div>
                            </div>
                        </div>
                        <div class="font-extrabold text-slate-900">Rp <?= number_format((float) $mtdSummary['solar_cost'], 0, ',', '.') ?></div>
                    </a>
                </div>
            </div>

            <!-- Recalculate Existing Logs Footer -->
            <form method="post" action="<?= base_url('engineering/utility-setup/recalculate') ?>"
                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(pms_t('Hitung Ulang Biaya Log Meter?', 'Recalculate Meter Log Costs?'), 'js') ?>', text: '<?= esc(pms_t('Semua log energi pada rentang tanggal ini akan dihitung ulang memakai tarif utilitas terbaru.', 'All energy logs in this date range will be recalculated using the latest saved utility tariffs.'), 'js') ?>', icon: 'question', confirmColor: '#4f46e5', confirmText: '<?= esc(pms_t('Ya, Hitung Ulang', 'Yes, Recalculate'), 'js') ?>' })"
                  class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                <?= csrf_field() ?>
                <input type="hidden" name="branch_id" value="<?= (int) ($branchId ?: 0) ?>">
                <div class="flex items-center gap-1.5">
                    <input type="date" name="from_date" value="<?= esc($monthStart) ?>" class="px-2 py-1 rounded-lg border border-slate-200 bg-white text-[11px] font-mono">
                    <span class="text-slate-400">&rarr;</span>
                    <input type="date" name="to_date" value="<?= esc($businessDate) ?>" class="px-2 py-1 rounded-lg border border-slate-200 bg-white text-[11px] font-mono">
                </div>
                <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white font-bold text-[11px] inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-calculator"></i>
                    <span><?= esc(pms_t('Hitung Ulang Log Periode Ini', 'Recalculate Period Logs')) ?></span>
                </button>
            </form>
        </div>

        <!-- Live Utility Tariff Simulator -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5">
            <h3 class="text-sm font-extrabold text-slate-900 mb-1">
                <i class="fa-solid fa-calculator text-emerald-600 mr-1.5"></i>
                <?= esc(pms_t('Simulasi Hitung Tarif Standar Harian', 'Daily Standard Tariff Simulator')) ?>
            </h3>
            <p class="text-[11px] text-slate-500 mb-4">
                <?= esc(pms_t('Uji simulasi pemakaian harian berdasarkan angka tarif yang Anda isi di atas.', 'Test daily cost estimation live using the tariff values entered above.')) ?>
            </p>

            <div class="space-y-3 text-xs">
                <div class="grid grid-cols-3 gap-2 items-center p-2.5 rounded-xl bg-amber-50/60 border border-amber-100">
                    <div class="font-bold text-slate-700"><?= esc(pms_t('Δ Meter LWBP', 'LWBP Meter Δ')) ?></div>
                    <input type="number" step="0.1" id="sim_lwbp" value="2.5" oninput="updateUtilitySimulator()" class="px-2.5 py-1.5 rounded-lg border border-amber-200 bg-white font-mono text-right">
                    <div id="sim_lwbp_out" class="text-right font-extrabold text-amber-800 font-mono">Rp 0</div>
                </div>
                <div class="grid grid-cols-3 gap-2 items-center p-2.5 rounded-xl bg-rose-50/60 border border-rose-100">
                    <div class="font-bold text-slate-700"><?= esc(pms_t('Δ Meter WBP', 'WBP Meter Δ')) ?></div>
                    <input type="number" step="0.1" id="sim_wbp" value="0.8" oninput="updateUtilitySimulator()" class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-white font-mono text-right">
                    <div id="sim_wbp_out" class="text-right font-extrabold text-rose-800 font-mono">Rp 0</div>
                </div>
                <div class="grid grid-cols-3 gap-2 items-center p-2.5 rounded-xl bg-sky-50/60 border border-sky-100">
                    <div class="font-bold text-slate-700"><?= esc(pms_t('Air PDAM (m³)', 'PDAM Water (m³)')) ?></div>
                    <input type="number" step="0.1" id="sim_pdam" value="45" oninput="updateUtilitySimulator()" class="px-2.5 py-1.5 rounded-lg border border-sky-200 bg-white font-mono text-right">
                    <div id="sim_pdam_out" class="text-right font-extrabold text-sky-800 font-mono">Rp 0</div>
                </div>
                <div class="grid grid-cols-3 gap-2 items-center p-2.5 rounded-xl bg-orange-50/60 border border-orange-100">
                    <div class="font-bold text-slate-700"><?= esc(pms_t('Gas Kitchen', 'Gas Kitchen')) ?></div>
                    <input type="number" step="0.1" id="sim_gas" value="25" oninput="updateUtilitySimulator()" class="px-2.5 py-1.5 rounded-lg border border-orange-200 bg-white font-mono text-right">
                    <div id="sim_gas_out" class="text-right font-extrabold text-orange-800 font-mono">Rp 0</div>
                </div>
                <div class="grid grid-cols-3 gap-2 items-center p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-100">
                    <div class="font-bold text-slate-700"><?= esc(pms_t('Solar Genset (L)', 'Solar Fuel (L)')) ?></div>
                    <input type="number" step="0.1" id="sim_solar" value="10" oninput="updateUtilitySimulator()" class="px-2.5 py-1.5 rounded-lg border border-emerald-200 bg-white font-mono text-right">
                    <div id="sim_solar_out" class="text-right font-extrabold text-emerald-800 font-mono">Rp 0</div>
                </div>

                <div class="pt-3 border-t border-slate-200 flex items-center justify-between px-2">
                    <span class="font-extrabold text-slate-700 uppercase text-[11px]"><?= esc(pms_t('Total Estimasi Simulasi Harian', 'Total Daily Simulated Cost')) ?></span>
                    <span id="sim_total_out" class="text-lg font-extrabold text-indigo-700 font-mono">Rp 0</span>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function fmtRp(n) {
    return 'Rp ' + Math.round(Number(n) || 0).toLocaleString('id-ID');
}
function updateUtilitySimulator() {
    const ct    = Math.max(1, parseFloat(document.getElementById('cfg_ct')?.value) || 1);
    const lwbp  = Math.max(0, parseFloat(document.getElementById('cfg_lwbp')?.value) || 0);
    const wbp   = Math.max(0, parseFloat(document.getElementById('cfg_wbp')?.value) || 0);
    const pdam  = Math.max(0, parseFloat(document.getElementById('cfg_pdam')?.value) || 0);
    const gas   = Math.max(0, parseFloat(document.getElementById('cfg_gas')?.value) || 0);
    const solar = Math.max(0, parseFloat(document.getElementById('cfg_solar')?.value) || 0);

    const cLwbp  = (parseFloat(document.getElementById('sim_lwbp')?.value) || 0) * ct * lwbp;
    const cWbp   = (parseFloat(document.getElementById('sim_wbp')?.value) || 0) * ct * wbp;
    const cPdam  = (parseFloat(document.getElementById('sim_pdam')?.value) || 0) * pdam;
    const cGas   = (parseFloat(document.getElementById('sim_gas')?.value) || 0) * gas;
    const cSolar = (parseFloat(document.getElementById('sim_solar')?.value) || 0) * solar;

    document.getElementById('sim_lwbp_out').textContent  = fmtRp(cLwbp);
    document.getElementById('sim_wbp_out').textContent   = fmtRp(cWbp);
    document.getElementById('sim_pdam_out').textContent  = fmtRp(cPdam);
    document.getElementById('sim_gas_out').textContent   = fmtRp(cGas);
    document.getElementById('sim_solar_out').textContent = fmtRp(cSolar);
    document.getElementById('sim_total_out').textContent = fmtRp(cLwbp + cWbp + cPdam + cGas + cSolar);
}
updateUtilitySimulator();
</script>
<?= $this->endSection() ?>
