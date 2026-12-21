<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc(pms_t('Jadwal Meeting & Banquet', 'Meeting & Banquet Schedule')) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc(pms_t('Jadwal Meeting & Banquet', 'Meeting & Banquet Schedule')) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <!-- Live Banquet & Meeting Bookings from Sales Module -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-sm font-bold text-slate-800"><i class="fa-solid fa-champagne-glasses text-blue-600 mr-2"></i><?= esc(pms_t('Jadwal Event Banquet & Meeting (Sales)', 'Banquet & Meeting Event Schedule (Sales)')) ?></h3>
            <div class="flex items-center gap-2 text-xs">
                <a href="<?= base_url('sales/function-calendar') ?>" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold"><?= esc(pms_t('Kalender Function', 'Function Calendar')) ?></a>
                <a href="<?= base_url('sales/banquet-booking') ?>" class="px-2.5 py-1 rounded-lg bg-blue-600 text-white font-semibold"><?= esc(pms_t('+ Booking Event', '+ Book Event')) ?></a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Kode & Event', 'Code & Event')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Venue', 'Venue')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Tanggal & Jam', 'Date & Time')) ?></th>
                        <th class="px-4 py-3 text-center">Pax</th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('BEO & Status', 'BEO & Status')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($banquetBookings)): ?>
                        <tr><td colspan="5" class="px-4 py-6 text-center text-slate-400"><?= esc(pms_t('Belum ada jadwal booking banquet/meeting.', 'No banquet/meeting bookings scheduled yet.')) ?></td></tr>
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
            <h3 class="text-sm font-bold text-slate-800"><?= esc(pms_t('Daftar Ruang Meeting & Banquet (Venues)', 'Meeting & Banquet Venues List')) ?></h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Kode', 'Code')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Nama Venue', 'Venue Name')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Tipe & Lokasi', 'Type & Location')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Kapasitas (Theater/Round)', 'Capacity (Theater/Round)')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Half Day / Full Day', 'Half Day / Full Day')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($venues)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada data ruang meeting/banquet.', 'No meeting/banquet venue data yet.')) ?></td></tr>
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
            <h3 class="text-sm font-bold text-slate-800"><?= esc(pms_t('Reservasi Grup & Corporate', 'Group & Corporate Reservations')) ?></h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Kode', 'Code')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Nama Grup / Perusahaan', 'Group / Company Name')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Tanggal', 'Dates')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Peserta', 'Attendees')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Status', 'Status')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($groupBookings)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada reservasi grup/banquet.', 'No group/banquet reservations yet.')) ?></td></tr>
                    <?php else: foreach ($groupBookings as $g): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono font-semibold text-blue-600"><?= esc($g['booking_code']) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-800"><?= esc($g['group_name'] ?: ($g['company_name'] ?: '-')) ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($g['check_in_date']) ?> &rarr; <?= esc($g['check_out_date']) ?></td>
                            <td class="px-4 py-3"><?= (int) $g['adults'] ?> <?= esc(pms_t('orang', 'pax')) ?></td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-semibold"><?= esc($g['status']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
