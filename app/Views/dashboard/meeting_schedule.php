<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Jadwal Meeting &amp; Banquet<?= $this->endSection() ?>
<?= $this->section('header') ?>Jadwal Meeting &amp; Banquet<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <!-- Live Banquet & Meeting Bookings from Sales Module -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-sm font-bold text-slate-800"><i class="fa-solid fa-champagne-glasses text-blue-600 mr-2"></i>Jadwal Event Banquet &amp; Meeting (Sales)</h3>
            <div class="flex items-center gap-2 text-xs">
                <a href="<?= base_url('sales/function-calendar') ?>" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">Kalender Function</a>
                <a href="<?= base_url('sales/banquet-booking') ?>" class="px-2.5 py-1 rounded-lg bg-blue-600 text-white font-semibold">+ Booking Event</a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Kode &amp; Event</th>
                        <th class="px-4 py-3">Venue</th>
                        <th class="px-4 py-3">Tanggal &amp; Jam</th>
                        <th class="px-4 py-3 text-center">Pax</th>
                        <th class="px-4 py-3 text-center">BEO &amp; Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($banquetBookings)): ?>
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400">Belum ada jadwal booking banquet/meeting.</td></tr>
                    <?php else: foreach ($banquetBookings as $bk): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><div class="font-bold text-slate-900"><?= esc($bk['event_name']) ?></div><div class="text-[11px] font-mono text-blue-600"><?= esc($bk['booking_no']) ?></div></td>
                            <td class="px-4 py-3 font-semibold text-slate-700"><?= esc($bk['venue_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($bk['event_date']) ?> (<?= esc(substr((string) $bk['start_time'], 0, 5)) ?>-<?= esc(substr((string) $bk['end_time'], 0, 5)) ?>)</td>
                            <td class="px-4 py-3 text-center font-bold"><?= (int) $bk['guaranteed_pax'] ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold"><?= esc($bk['status']) ?></span>
                                <?php if (! empty($bk['beo_id'])): ?>
                                    <a href="<?= base_url('sales/beo-list/print/' . $bk['beo_id']) ?>" target="_blank" class="ml-1 px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-mono text-[10px] font-bold"><?= esc($bk['beo_no']) ?></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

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
