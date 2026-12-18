<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-clock-rotate-left mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <form method="get" action="<?= base_url('engineering/wo-history') ?>" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="month" name="month" value="<?= esc($filters['month']) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300">
            <select name="category" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
                <option value="">Semua Kategori</option>
                <?php foreach (['ELECTRICAL', 'PLUMBING', 'HVAC', 'CARPENTRY', 'PAINTING', 'IT_AV', 'APPLIANCE', 'EVENT_SETUP', 'OTHER'] as $c): ?>
                    <option value="<?= esc($c) ?>" <?= $filters['category'] === $c ? 'selected' : '' ?>><?= esc($c) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-800 text-white font-semibold">Filter</button>
        </form>
        <div class="text-xs font-bold text-slate-700">
            Total Biaya Perbaikan: <span class="text-emerald-700 text-sm">Rp <?= number_format($totalCost, 0, ',', '.') ?></span>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">No. WO &amp; Pekerjaan</th>
                        <th class="px-4 py-3">Lokasi / Aset</th>
                        <th class="px-4 py-3">Teknisi</th>
                        <th class="px-4 py-3">Selesai Pada</th>
                        <th class="px-4 py-3 text-right">Biaya Aktual</th>
                        <th class="px-4 py-3 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($history)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada riwayat perbaikan selesai.</td></tr>
                    <?php else: foreach ($history as $h): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($h['title']) ?></div>
                                <div class="text-[11px] font-mono text-slate-400"><?= esc($h['wo_no']) ?> &bull; <?= esc($h['category']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                <?= $h['room_number'] ? 'Kamar ' . esc($h['room_number']) : ($h['venue_name'] ? esc($h['venue_name']) : esc($h['location_detail'] ?: '-')) ?>
                                <?= $h['asset_name'] ? ' · ' . esc($h['asset_name']) : '' ?>
                            </td>
                            <td class="px-4 py-3"><?= esc($h['technician_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500"><?= esc($h['completed_at'] ?: $h['updated_at']) ?></td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900">Rp <?= number_format((float) $h['actual_cost'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $h['status'] === 'COMPLETED' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>"><?= esc($h['status']) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
