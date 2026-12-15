<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Event Global<?= $this->endSection() ?>
<?= $this->section('header') ?>Event Global &amp; Jadwal Tamu Aktif<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
        <div>
            <h3 class="text-sm font-bold text-slate-800">Reservasi Aktif &amp; Event Mendatang</h3>
            <p class="text-xs text-slate-500">Business Date: <?= esc($businessDate) ?></p>
        </div>
        <span class="px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold"><?= count($upcomingGroup) ?> Reservasi</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3">Kode</th>
                    <th class="px-4 py-3">Grup / Perusahaan</th>
                    <th class="px-4 py-3">Check-In &rarr; Check-Out</th>
                    <th class="px-4 py-3">Pax</th>
                    <th class="px-4 py-3">Catatan</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($upcomingGroup)): ?>
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada event atau reservasi aktif.</td></tr>
                <?php else: foreach ($upcomingGroup as $g): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-semibold text-blue-600"><?= esc($g['booking_code']) ?></td>
                        <td class="px-4 py-3 font-semibold text-slate-800"><?= esc($g['group_name'] ?: ($g['company_name'] ?: 'Individual')) ?></td>
                        <td class="px-4 py-3 text-slate-600"><?= esc($g['check_in_date']) ?> &rarr; <?= esc($g['check_out_date']) ?></td>
                        <td class="px-4 py-3"><?= (int) $g['adults'] ?></td>
                        <td class="px-4 py-3 text-slate-500"><?= esc($g['special_requests'] ?: '-') ?></td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-semibold"><?= esc($g['status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
