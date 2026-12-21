<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <span class="text-xs text-slate-500"><?= pms_t('Per Tanggal:', 'As Of:') ?> <strong><?= esc($today) ?></strong></span>
    <a href="<?= base_url('accounting/payment-voucher') ?>" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
        <i class="fa-solid fa-money-check-dollar mr-1"></i> <?= pms_t('Bayar Hutang', 'Pay Payables') ?>
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$sum = ['current' => 0, 'd30' => 0, 'd60' => 0, 'd90' => 0, 'd90p' => 0, 'total' => 0];
foreach ($buckets as $b) {
    foreach ($sum as $k => $_) $sum[$k] += (float) $b[$k];
}
?>
<div class="grid grid-cols-2 md:grid-cols-6 gap-3 mb-5">
    <div class="bg-white rounded-xl border border-slate-200 p-3.5">
        <p class="text-[11px] text-slate-500"><?= pms_t('Belum Jatuh Tempo', 'Current') ?></p>
        <p class="text-sm font-bold text-slate-800 mt-1">Rp <?= number_format($sum['current'], 0, ',', '.') ?></p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3.5">
        <p class="text-[11px] text-amber-600"><?= pms_t('1 - 30 Hari', '1 - 30 Days') ?></p>
        <p class="text-sm font-bold text-amber-700 mt-1">Rp <?= number_format($sum['d30'], 0, ',', '.') ?></p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3.5">
        <p class="text-[11px] text-orange-600"><?= pms_t('31 - 60 Hari', '31 - 60 Days') ?></p>
        <p class="text-sm font-bold text-orange-700 mt-1">Rp <?= number_format($sum['d60'], 0, ',', '.') ?></p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3.5">
        <p class="text-[11px] text-rose-600"><?= pms_t('61 - 90 Hari', '61 - 90 Days') ?></p>
        <p class="text-sm font-bold text-rose-700 mt-1">Rp <?= number_format($sum['d90'], 0, ',', '.') ?></p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-3.5">
        <p class="text-[11px] text-red-700"><?= pms_t('&gt; 90 Hari', '&gt; 90 Days') ?></p>
        <p class="text-sm font-bold text-red-700 mt-1">Rp <?= number_format($sum['d90p'], 0, ',', '.') ?></p>
    </div>
    <div class="bg-slate-900 rounded-xl p-3.5 text-white">
        <p class="text-[11px] text-slate-300"><?= pms_t('Total Hutang AP', 'Total Payables (AP)') ?></p>
        <p class="text-sm font-bold mt-1">Rp <?= number_format($sum['total'], 0, ',', '.') ?></p>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100">
        <h3 class="text-sm font-bold text-slate-800"><?= pms_t('Rincian Umur Hutang per Vendor', 'Payables Aging Breakdown by Vendor') ?></h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-2.5">Vendor / Supplier</th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Belum Jatuh Tempo', 'Current') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('1-30 Hari', '1-30 Days') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('31-60 Hari', '31-60 Days') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('61-90 Hari', '61-90 Days') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('&gt; 90 Hari', '&gt; 90 Days') ?></th>
                    <th class="px-4 py-2.5 text-right">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($buckets)): ?>
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Tidak ada hutang usaha terbuka.', 'No open accounts payable.') ?></td></tr>
                <?php else: foreach ($buckets as $b): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 font-semibold text-slate-800"><?= esc($b['name']) ?></td>
                        <td class="px-4 py-2.5 text-right"><?= number_format((float) $b['current'], 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-right"><?= number_format((float) $b['d30'], 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-right"><?= number_format((float) $b['d60'], 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-right text-rose-600"><?= number_format((float) $b['d90'], 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-right text-red-700 font-semibold"><?= number_format((float) $b['d90p'], 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-right font-bold text-slate-900">Rp <?= number_format((float) $b['total'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
