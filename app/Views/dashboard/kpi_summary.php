<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc(pms_t('Ringkasan KPI', 'KPI Summary')) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc(pms_t('Ringkasan KPI (Key Performance Indicators)', 'KPI Summary (Key Performance Indicators)')) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <h2 class="text-sm font-bold text-slate-800"><?= esc(pms_t('Ringkasan Performa Hotel', 'Hotel Performance Summary')) ?></h2>
            <p class="text-xs text-slate-500"><?= esc(pms_t('Tanggal Bisnis Aktif:', 'Active Business Date:')) ?> <span class="font-mono font-semibold text-blue-600"><?= esc($businessDate) ?></span></p>
        </div>
        <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold border border-blue-200">
            <i class="fa-solid fa-chart-line mr-1"></i> <?= esc(pms_t('Metrik Langsung', 'Live Metrics')) ?>
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase"><?= esc(pms_t('Tingkat Hunian', 'Occupancy Rate')) ?></div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1"><?= esc((string) $occRate) ?>%</div>
            <div class="text-xs text-slate-500 mt-1"><?= (int) $occupiedRooms ?> / <?= (int) $totalRooms ?> <?= esc(pms_t('kamar terisi', 'rooms occupied')) ?></div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">ADR (Average Daily Rate)</div>
            <div class="text-2xl font-extrabold text-indigo-600 mt-1">Rp <?= number_format($adr, 0, ',', '.') ?></div>
            <div class="text-xs text-slate-500 mt-1"><?= esc(pms_t('Rata-rata pendapatan per kamar terisi', 'Average revenue per occupied room')) ?></div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">RevPAR</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">Rp <?= number_format($revpar, 0, ',', '.') ?></div>
            <div class="text-xs text-slate-500 mt-1"><?= esc(pms_t('Pendapatan per Kamar Tersedia', 'Revenue Per Available Room')) ?></div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase"><?= esc(pms_t('Pendapatan Bulan Ini', 'Revenue This Month')) ?></div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">Rp <?= number_format($monthRevenue, 0, ',', '.') ?></div>
            <div class="text-xs text-slate-500 mt-1"><?= esc(pms_t('Total pembayaran tercatat', 'Total recorded payments')) ?></div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs text-slate-500 font-medium"><?= esc(pms_t('Tamu In-House', 'In-House Guests')) ?></div>
                <div class="text-xl font-bold text-slate-900 mt-1"><?= (int) $inHouse ?></div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center"><i class="fa-solid fa-bed"></i></div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs text-slate-500 font-medium"><?= esc(pms_t('Perkiraan Kedatangan (Hari Ini)', 'Expected Arrivals (Today)')) ?></div>
                <div class="text-xl font-bold text-emerald-600 mt-1"><?= (int) $todayArrivals ?></div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-plane-arrival"></i></div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs text-slate-500 font-medium"><?= esc(pms_t('Perkiraan Keberangkatan (Hari Ini)', 'Expected Departures (Today)')) ?></div>
                <div class="text-xl font-bold text-amber-600 mt-1"><?= (int) $todayDepartures ?></div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-plane-departure"></i></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
