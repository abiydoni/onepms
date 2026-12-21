<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc(pms_t('Update Kebijakan', 'Policy Updates')) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc(pms_t('Kebijakan & Aturan Operasional Properti', 'Property Policies & Operational Rules')) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-4"><i class="fa-solid fa-sliders text-blue-600 mr-2"></i><?= esc(pms_t('Kebijakan Check-In, Audit & Deposit', 'Check-In, Audit & Deposit Policies')) ?></h3>
        <dl class="divide-y divide-slate-100 text-xs">
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500"><?= esc(pms_t('Tanggal Bisnis Aktif', 'Active Business Date')) ?></dt><dd class="font-mono font-bold text-blue-600"><?= esc($setting['business_date'] ?? $businessDate) ?></dd></div>
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500"><?= esc(pms_t('Jam Check-In / Check-Out', 'Check-In / Check-Out Time')) ?></dt><dd class="font-semibold"><?= esc(substr((string) ($setting['check_in_time'] ?? '14:00'), 0, 5)) ?> / <?= esc(substr((string) ($setting['check_out_time'] ?? '12:00'), 0, 5)) ?></dd></div>
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500"><?= esc(pms_t('Toleransi Late Checkout', 'Late Checkout Grace Period')) ?></dt><dd class="font-semibold"><?= (int) ($setting['late_checkout_grace_mins'] ?? 60) ?> <?= esc(pms_t('menit', 'minutes')) ?></dd></div>
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500"><?= esc(pms_t('Jam Night Audit', 'Night Audit Time')) ?></dt><dd class="font-semibold"><?= esc(substr((string) ($setting['night_audit_time'] ?? '02:00'), 0, 5)) ?> (<?= !empty($setting['auto_night_audit']) ? esc(pms_t('Otomatis', 'Auto')) : esc(pms_t('Manual', 'Manual')) ?>)</dd></div>
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500"><?= esc(pms_t('Wajib Deposit', 'Deposit Required')) ?></dt><dd class="font-semibold"><?= !empty($setting['require_deposit']) ? esc(pms_t('Ya', 'Yes')) . ' (' . esc((string) ($setting['min_deposit_percent'] ?? 0)) . '%)' : esc(pms_t('Tidak Wajib', 'Not Required')) ?></dd></div>
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500"><?= esc(pms_t('Izinkan Overbooking', 'Allow Overbooking')) ?></dt><dd class="font-semibold"><?= !empty($setting['allow_overbooking']) ? esc(pms_t('Ya', 'Yes')) : esc(pms_t('Tidak', 'No')) ?></dd></div>
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500"><?= esc(pms_t('Auto Dirty saat Check-Out', 'Auto Dirty on Check-Out')) ?></dt><dd class="font-semibold"><?= !empty($setting['auto_dirty_on_checkout']) ? esc(pms_t('Aktif', 'Enabled')) : esc(pms_t('Nonaktif', 'Disabled')) ?></dd></div>
        </dl>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-4"><i class="fa-solid fa-percent text-emerald-600 mr-2"></i><?= esc(pms_t('Pajak & Service Charge Aktif', 'Active Taxes & Service Charges')) ?></h3>
        <div class="divide-y divide-slate-100 text-xs">
            <?php if (empty($taxes)): ?>
                <p class="py-6 text-center text-slate-400"><?= esc(pms_t('Belum ada aturan pajak/service aktif.', 'No active tax/service charge rules yet.')) ?></p>
            <?php else: foreach ($taxes as $t): ?>
                <div class="py-3 flex items-center justify-between">
                    <div>
                        <div class="font-semibold text-slate-800"><?= esc($t['name'] ?? ($t['code'] ?? pms_t('Pajak', 'Tax'))) ?></div>
                        <div class="text-[11px] text-slate-400"><?= esc($t['code'] ?? '') ?></div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold"><?= esc((string) ($t['rate'] ?? ($t['percentage'] ?? 0))) ?>%</span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
