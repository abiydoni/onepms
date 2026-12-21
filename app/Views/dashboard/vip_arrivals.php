<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc(pms_t('Kedatangan VIP', 'VIP Arrivals')) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc(pms_t('Kedatangan Tamu VIP & Member', 'VIP & Member Arrivals')) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
        <div>
            <h3 class="text-sm font-bold text-slate-800"><?= esc(pms_t('Daftar Tamu VIP, Member & Permintaan Khusus', 'VIP Guests, Members & Special Requests')) ?></h3>
            <p class="text-xs text-slate-500"><?= esc(pms_t('Tanggal Bisnis:', 'Business Date:')) ?> <?= esc($businessDate) ?></p>
        </div>
        <span class="px-3 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-semibold border border-amber-200">
            <i class="fa-solid fa-crown mr-1"></i> <?= count($vipReservations) ?> <?= esc(pms_t('Tamu', 'Guests')) ?>
        </span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3"><?= esc(pms_t('Kode Booking', 'Booking Code')) ?></th>
                    <th class="px-4 py-3"><?= esc(pms_t('Nama Tamu', 'Guest Name')) ?></th>
                    <th class="px-4 py-3"><?= esc(pms_t('Tipe / Level', 'Type / Level')) ?></th>
                    <th class="px-4 py-3">Check-In / Out</th>
                    <th class="px-4 py-3"><?= esc(pms_t('Permintaan Khusus', 'Special Requests')) ?></th>
                    <th class="px-4 py-3"><?= esc(pms_t('Status', 'Status')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($vipReservations)): ?>
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400"><?= esc(pms_t('Belum ada tamu VIP atau permintaan khusus yang aktif.', 'No active VIP guests or special requests yet.')) ?></td></tr>
                <?php else: foreach ($vipReservations as $v): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-semibold text-blue-600"><?= esc($v['booking_code']) ?></td>
                        <td class="px-4 py-3">
                            <div class="font-bold text-slate-900"><?= esc($v['guest_name'] ?: '-') ?></div>
                            <div class="text-[11px] text-slate-400"><?= esc($v['company_name'] ?: ($v['phone'] ?: '-')) ?></div>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold text-[10px]">
                                <?= esc($v['membership_level'] ?: ($v['guest_type'] ?: 'VIP')) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-slate-600"><?= esc($v['check_in_date']) ?> &rarr; <?= esc($v['check_out_date']) ?></td>
                        <td class="px-4 py-3 text-slate-700"><?= esc($v['special_requests'] ?: ($v['checkin_remark'] ?: '-')) ?></td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-semibold"><?= esc($v['status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
