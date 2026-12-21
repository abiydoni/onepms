<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= base_url('front-office/rebates') ?>" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">
    <i class="fa-solid fa-up-right-from-square mr-1"></i> <?= pms_t('Kelola di Front Office Rebates', 'Manage in Front Office Rebates') ?>
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500"><?= pms_t('Total Permintaan Rebate/Allowance', 'Total Rebate/Allowance Requests') ?></p>
        <p class="text-2xl font-bold text-slate-800 mt-1"><?= count($rebates) ?></p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500"><?= pms_t('Akumulasi Nominal Rebate', 'Total Rebate Amount') ?></p>
        <p class="text-2xl font-bold text-rose-600 mt-1">Rp <?= number_format((float) $totalRebate, 0, ',', '.') ?></p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500"><?= pms_t('Integrasi Sumber', 'Source Integration') ?></p>
        <p class="text-sm font-semibold text-indigo-600 mt-2"><?= pms_t('Sinkron langsung dari', 'Synced directly from') ?> <code>pms_folio_rebate_requests</code> (Front Office)</p>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100">
        <h3 class="text-sm font-bold text-slate-800"><?= pms_t('Audit Trail Rebate & Allowance', 'Rebate & Allowance Audit Trail') ?></h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-2.5"><?= pms_t('Tanggal', 'Date') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Booking / Kamar', 'Booking / Room') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Alasan Rebate', 'Rebate Reason') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Pemohon', 'Requester') ?></th>
                    <th class="px-4 py-2.5 text-center">Status</th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Nominal Rebate', 'Rebate Amount') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($rebates)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada data rebate atau allowance.', 'No rebate or allowance records yet.') ?></td></tr>
                <?php else: foreach ($rebates as $r):
                    $st = strtoupper((string) ($r['status'] ?? 'PENDING'));
                    $cls = match ($st) {
                        'APPROVED' => 'bg-emerald-100 text-emerald-700',
                        'REJECTED' => 'bg-rose-100 text-rose-700',
                        default    => 'bg-amber-100 text-amber-700',
                    };
                ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5"><?= esc(substr((string) ($r['created_at'] ?? ''), 0, 16)) ?></td>
                        <td class="px-4 py-2.5">
                            <div class="font-mono font-semibold text-indigo-700"><?= esc($r['booking_code'] ?: ('#' . ($r['reservation_id'] ?? '-'))) ?></div>
                            <div class="text-[11px] text-slate-400"><?= pms_t('Kamar', 'Room') ?> <?= esc($r['room_number'] ?: '-') ?></div>
                        </td>
                        <td class="px-4 py-2.5 text-slate-700"><?= esc($r['reason'] ?? ($r['notes'] ?? '-')) ?></td>
                        <td class="px-4 py-2.5"><?= esc($r['requester_name'] ?: '-') ?></td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $cls ?>"><?= esc($st) ?></span>
                        </td>
                        <td class="px-4 py-2.5 text-right font-bold text-rose-600">Rp <?= number_format((float) ($r['rebate_amount'] ?? 0), 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
