<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Ringkasan KPI<?= $this->endSection() ?>
<?= $this->section('header') ?>Ringkasan KPI (Key Performance Indicators)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3 bg-white p-4 rounded-2xl border border-slate-200 shadow-sm">
        <div>
            <h2 class="text-sm font-bold text-slate-800">Ringkasan Performa Hotel</h2>
            <p class="text-xs text-slate-500">Business Date Aktif: <span class="font-mono font-semibold text-blue-600"><?= esc($businessDate) ?></span></p>
        </div>
        <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold border border-blue-200">
            <i class="fa-solid fa-chart-line mr-1"></i> Live Metrics
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">Occupancy Rate</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1"><?= esc((string) $occRate) ?>%</div>
            <div class="text-xs text-slate-500 mt-1"><?= (int) $occupiedRooms ?> / <?= (int) $totalRooms ?> kamar terisi</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">ADR (Average Daily Rate)</div>
            <div class="text-2xl font-extrabold text-indigo-600 mt-1">Rp <?= number_format($adr, 0, ',', '.') ?></div>
            <div class="text-xs text-slate-500 mt-1">Rata-rata pendapatan per kamar terisi</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">RevPAR</div>
            <div class="text-2xl font-extrabold text-emerald-600 mt-1">Rp <?= number_format($revpar, 0, ',', '.') ?></div>
            <div class="text-xs text-slate-500 mt-1">Revenue Per Available Room</div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div class="text-xs font-semibold text-slate-500 uppercase">Pendapatan Bulan Ini</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">Rp <?= number_format($monthRevenue, 0, ',', '.') ?></div>
            <div class="text-xs text-slate-500 mt-1">Total pembayaran tercatat</div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs text-slate-500 font-medium">Tamu In-House</div>
                <div class="text-xl font-bold text-slate-900 mt-1"><?= (int) $inHouse ?></div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center"><i class="fa-solid fa-bed"></i></div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs text-slate-500 font-medium">Expected Arrivals (Hari Ini)</div>
                <div class="text-xl font-bold text-emerald-600 mt-1"><?= (int) $todayArrivals ?></div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-plane-arrival"></i></div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <div class="text-xs text-slate-500 font-medium">Expected Departures (Hari Ini)</div>
                <div class="text-xl font-bold text-amber-600 mt-1"><?= (int) $todayDepartures ?></div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-plane-departure"></i></div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
