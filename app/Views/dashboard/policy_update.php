<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Update Kebijakan<?= $this->endSection() ?>
<?= $this->section('header') ?>Kebijakan &amp; Aturan Operasional Properti<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-4"><i class="fa-solid fa-sliders text-blue-600 mr-2"></i>Kebijakan Check-In, Audit &amp; Deposit</h3>
        <dl class="divide-y divide-slate-100 text-xs">
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500">Business Date Aktif</dt><dd class="font-mono font-bold text-blue-600"><?= esc($setting['business_date'] ?? $businessDate) ?></dd></div>
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500">Jam Check-In / Check-Out</dt><dd class="font-semibold"><?= esc(substr((string) ($setting['check_in_time'] ?? '14:00'), 0, 5)) ?> / <?= esc(substr((string) ($setting['check_out_time'] ?? '12:00'), 0, 5)) ?></dd></div>
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500">Grace Period Late Checkout</dt><dd class="font-semibold"><?= (int) ($setting['late_checkout_grace_mins'] ?? 60) ?> menit</dd></div>
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500">Jam Night Audit</dt><dd class="font-semibold"><?= esc(substr((string) ($setting['night_audit_time'] ?? '02:00'), 0, 5)) ?> (<?= !empty($setting['auto_night_audit']) ? 'Auto' : 'Manual' ?>)</dd></div>
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500">Wajib Deposit</dt><dd class="font-semibold"><?= !empty($setting['require_deposit']) ? 'Ya (' . esc((string) ($setting['min_deposit_percent'] ?? 0)) . '%)' : 'Tidak Wajib' ?></dd></div>
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500">Izinkan Overbooking</dt><dd class="font-semibold"><?= !empty($setting['allow_overbooking']) ? 'Ya' : 'Tidak' ?></dd></div>
            <div class="py-2.5 flex justify-between"><dt class="text-slate-500">Auto Dirty saat Check-Out</dt><dd class="font-semibold"><?= !empty($setting['auto_dirty_on_checkout']) ? 'Aktif' : 'Nonaktif' ?></dd></div>
        </dl>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <h3 class="text-sm font-bold text-slate-800 mb-4"><i class="fa-solid fa-percent text-emerald-600 mr-2"></i>Pajak &amp; Service Charge Aktif</h3>
        <div class="divide-y divide-slate-100 text-xs">
            <?php if (empty($taxes)): ?>
                <p class="py-6 text-center text-slate-400">Belum ada aturan pajak/service aktif.</p>
            <?php else: foreach ($taxes as $t): ?>
                <div class="py-3 flex items-center justify-between">
                    <div>
                        <div class="font-semibold text-slate-800"><?= esc($t['name'] ?? ($t['code'] ?? 'Tax')) ?></div>
                        <div class="text-[11px] text-slate-400"><?= esc($t['code'] ?? '') ?></div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold"><?= esc((string) ($t['rate'] ?? ($t['percentage'] ?? 0))) ?>%</span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
