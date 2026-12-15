<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Jadwal Meeting &amp; Banquet<?= $this->endSection() ?>
<?= $this->section('header') ?>Jadwal Meeting &amp; Banquet<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h3 class="text-sm font-bold text-slate-800">Daftar Ruang Meeting &amp; Banquet (Venues)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama Venue</th>
                        <th class="px-4 py-3">Tipe &amp; Lokasi</th>
                        <th class="px-4 py-3 text-center">Kapasitas (Theater/Round)</th>
                        <th class="px-4 py-3 text-right">Half Day / Full Day</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($venues)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada data ruang meeting/banquet.</td></tr>
                    <?php else: foreach ($venues as $v): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-bold text-slate-700"><?= esc($v['code']) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($v['name']) ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($v['venue_type']) ?> &bull; <?= esc($v['floor_location'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-center"><?= (int) $v['cap_theater'] ?> / <?= (int) $v['cap_roundtable'] ?> pax</td>
                            <td class="px-4 py-3 text-right font-semibold">
                                Rp <?= number_format((float) $v['half_day_rate'], 0, ',', '.') ?> / Rp <?= number_format((float) $v['full_day_rate'], 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h3 class="text-sm font-bold text-slate-800">Reservasi Grup &amp; Corporate</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Nama Grup / Perusahaan</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Peserta</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($groupBookings)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada reservasi grup/banquet.</td></tr>
                    <?php else: foreach ($groupBookings as $g): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono font-semibold text-blue-600"><?= esc($g['booking_code']) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-800"><?= esc($g['group_name'] ?: ($g['company_name'] ?: '-')) ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($g['check_in_date']) ?> &rarr; <?= esc($g['check_out_date']) ?></td>
                            <td class="px-4 py-3"><?= (int) $g['adults'] ?> orang</td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-semibold"><?= esc($g['status']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
