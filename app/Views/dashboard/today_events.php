<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Agenda Hari Ini<?= $this->endSection() ?>
<?= $this->section('header') ?>Agenda Hari Ini (<?= esc($businessDate) ?>)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Kedatangan Hari Ini -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800"><i class="fa-solid fa-plane-arrival text-emerald-600 mr-2"></i>Kedatangan Hari Ini (<?= count($arrivals) ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">Kode</th>
                        <th class="px-4 py-2.5">Tamu</th>
                        <th class="px-4 py-2.5">Pax</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($arrivals)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Tidak ada jadwal kedatangan pada <?= esc($businessDate) ?>.</td></tr>
                    <?php else: foreach ($arrivals as $a): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono font-semibold text-blue-600"><?= esc($a['booking_code']) ?></td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800"><?= esc($a['guest_name'] ?: '-') ?></div>
                                <div class="text-[11px] text-slate-400"><?= esc($a['phone'] ?: '-') ?></div>
                            </td>
                            <td class="px-4 py-3"><?= (int) $a['adults'] ?>D / <?= (int) $a['children'] ?>A</td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-semibold"><?= esc($a['status']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Keberangkatan Hari Ini -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800"><i class="fa-solid fa-plane-departure text-amber-600 mr-2"></i>Keberangkatan Hari Ini (<?= count($departures) ?>)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">Kode</th>
                        <th class="px-4 py-2.5">Tamu</th>
                        <th class="px-4 py-2.5 text-right">Saldo</th>
                        <th class="px-4 py-2.5">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($departures)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Tidak ada jadwal check-out pada <?= esc($businessDate) ?>.</td></tr>
                    <?php else: foreach ($departures as $d): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono font-semibold text-blue-600"><?= esc($d['booking_code']) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-800"><?= esc($d['guest_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-right font-semibold">Rp <?= number_format((float) $d['balance_amount'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-semibold"><?= esc($d['status']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
