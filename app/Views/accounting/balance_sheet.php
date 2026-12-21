<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<form method="get" class="flex items-center gap-2">
    <span class="text-xs text-slate-500"><?= pms_t('Per Tanggal:', 'As Of:') ?></span>
    <input type="date" name="as_of" value="<?= esc($asOf) ?>" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
    <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold"><?= pms_t('Tampilkan', 'Show') ?></button>
    <button type="button" onclick="window.print()" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold" title="<?= esc(pms_t('Cetak', 'Print')) ?>"><i class="fa-solid fa-print"></i></button>
</form>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $totalLiabEq = (float) $totL + (float) $totE + (float) $curInc; ?>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500"><?= pms_t('Total Aset (Aktiva)', 'Total Assets') ?></p>
        <p class="text-xl font-bold text-indigo-600 mt-1">Rp <?= number_format((float) $totA, 0, ',', '.') ?></p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500"><?= pms_t('Total Kewajiban (Liabilities)', 'Total Liabilities') ?></p>
        <p class="text-xl font-bold text-rose-600 mt-1">Rp <?= number_format((float) $totL, 0, ',', '.') ?></p>
    </div>
    <div class="bg-slate-900 rounded-xl p-4 text-white">
        <p class="text-xs text-slate-300"><?= pms_t('Total Pasiva (Kewajiban + Ekuitas + Laba Berjalan)', 'Total Liabilities + Equity + Current Earnings') ?></p>
        <p class="text-xl font-bold mt-1">Rp <?= number_format($totalLiabEq, 0, ',', '.') ?></p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <!-- ASET -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 bg-indigo-50 border-b border-indigo-100">
            <h3 class="text-sm font-bold text-indigo-800"><?= pms_t('ASET / AKTIVA', 'ASSETS') ?></h3>
        </div>
        <table class="w-full text-xs">
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($assets)): ?>
                    <tr><td colspan="2" class="px-4 py-6 text-center text-slate-400"><?= pms_t('Belum ada saldo aset.', 'No asset balances yet.') ?></td></tr>
                <?php else: foreach ($assets as $a): ?>
                    <tr>
                        <td class="px-4 py-2.5"><span class="font-mono text-slate-500 mr-2"><?= esc($a['code']) ?></span><?= esc($a['name']) ?></td>
                        <td class="px-4 py-2.5 text-right font-semibold">Rp <?= number_format((float) $a['amt'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
            <tfoot class="bg-slate-50 font-bold border-t border-slate-200">
                <tr>
                    <td class="px-4 py-3"><?= pms_t('TOTAL ASET', 'TOTAL ASSETS') ?></td>
                    <td class="px-4 py-3 text-right text-indigo-700">Rp <?= number_format((float) $totA, 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- KEWAJIBAN & EKUITAS -->
    <div class="space-y-5">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 bg-rose-50 border-b border-rose-100">
                <h3 class="text-sm font-bold text-rose-800"><?= pms_t('KEWAJIBAN (LIABILITIES)', 'LIABILITIES') ?></h3>
            </div>
            <table class="w-full text-xs">
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($liab)): ?>
                        <tr><td colspan="2" class="px-4 py-5 text-center text-slate-400"><?= pms_t('Belum ada saldo kewajiban.', 'No liability balances yet.') ?></td></tr>
                    <?php else: foreach ($liab as $l): ?>
                        <tr>
                            <td class="px-4 py-2.5"><span class="font-mono text-slate-500 mr-2"><?= esc($l['code']) ?></span><?= esc($l['name']) ?></td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rp <?= number_format((float) $l['amt'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
                <tfoot class="bg-slate-50 font-bold border-t border-slate-200">
                    <tr>
                        <td class="px-4 py-2.5"><?= pms_t('TOTAL KEWAJIBAN', 'TOTAL LIABILITIES') ?></td>
                        <td class="px-4 py-2.5 text-right text-rose-700">Rp <?= number_format((float) $totL, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3 bg-emerald-50 border-b border-emerald-100">
                <h3 class="text-sm font-bold text-emerald-800"><?= pms_t('EKUITAS (EQUITY)', 'EQUITY') ?></h3>
            </div>
            <table class="w-full text-xs">
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($equity as $eq): ?>
                        <tr>
                            <td class="px-4 py-2.5"><span class="font-mono text-slate-500 mr-2"><?= esc($eq['code']) ?></span><?= esc($eq['name']) ?></td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rp <?= number_format((float) $eq['amt'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr class="bg-emerald-50/40">
                        <td class="px-4 py-2.5 italic font-medium text-slate-700"><?= pms_t('Laba / (Rugi) Periode Berjalan', 'Current Period Earnings / (Loss)') ?></td>
                        <td class="px-4 py-2.5 text-right font-bold <?= (float) $curInc >= 0 ? 'text-emerald-700' : 'text-rose-600' ?>">Rp <?= number_format((float) $curInc, 0, ',', '.') ?></td>
                    </tr>
                </tbody>
                <tfoot class="bg-slate-50 font-bold border-t border-slate-200">
                    <tr>
                        <td class="px-4 py-3"><?= pms_t('TOTAL KEWAJIBAN + EKUITAS', 'TOTAL LIABILITIES + EQUITY') ?></td>
                        <td class="px-4 py-3 text-right text-slate-900">Rp <?= number_format($totalLiabEq, 0, ',', '.') ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
