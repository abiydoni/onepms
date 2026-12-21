<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<form method="get" class="flex items-center gap-2">
    <input type="date" name="from" value="<?= esc($from) ?>" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
    <span class="text-xs text-slate-400"><?= pms_t('s/d', 'to') ?></span>
    <input type="date" name="to" value="<?= esc($to) ?>" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
    <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold">Filter</button>
    <button type="button" onclick="window.print()" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold" title="<?= esc(pms_t('Cetak', 'Print')) ?>"><i class="fa-solid fa-print"></i></button>
</form>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500"><?= pms_t('Total Pendapatan (Revenue)', 'Total Revenue') ?></p>
        <p class="text-xl font-bold text-emerald-600 mt-1">Rp <?= number_format((float) $totRev, 0, ',', '.') ?></p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500"><?= pms_t('Total Beban (Expenses)', 'Total Expenses') ?></p>
        <p class="text-xl font-bold text-rose-600 mt-1">Rp <?= number_format((float) $totExp, 0, ',', '.') ?></p>
    </div>
    <div class="bg-slate-900 rounded-xl p-4 text-white">
        <p class="text-xs text-slate-300"><?= pms_t('Laba / (Rugi) Bersih', 'Net Income / (Loss)') ?></p>
        <p class="text-xl font-bold mt-1 <?= (float) $netIncome >= 0 ? 'text-emerald-400' : 'text-rose-400' ?>">
            Rp <?= number_format((float) $netIncome, 0, ',', '.') ?>
        </p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <!-- Pendapatan -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 bg-emerald-50 border-b border-emerald-100">
            <h3 class="text-sm font-bold text-emerald-800"><?= pms_t('PENDAPATAN (REVENUE)', 'REVENUE') ?></h3>
        </div>
        <table class="w-full text-xs">
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($revenues)): ?>
                    <tr><td colspan="2" class="px-4 py-6 text-center text-slate-400"><?= pms_t('Belum ada pendapatan terjurnal.', 'No journalized revenue yet.') ?></td></tr>
                <?php else: foreach ($revenues as $r): ?>
                    <tr>
                        <td class="px-4 py-2.5"><span class="font-mono text-slate-500 mr-2"><?= esc($r['code']) ?></span><?= esc($r['name']) ?></td>
                        <td class="px-4 py-2.5 text-right font-semibold text-slate-800">Rp <?= number_format((float) $r['amt'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
            <tfoot class="bg-slate-50 font-bold border-t border-slate-200">
                <tr>
                    <td class="px-4 py-2.5"><?= pms_t('TOTAL PENDAPATAN', 'TOTAL REVENUE') ?></td>
                    <td class="px-4 py-2.5 text-right text-emerald-700">Rp <?= number_format((float) $totRev, 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <!-- Beban -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3 bg-rose-50 border-b border-rose-100">
            <h3 class="text-sm font-bold text-rose-800"><?= pms_t('BEBAN OPERASIONAL (EXPENSES)', 'OPERATING EXPENSES') ?></h3>
        </div>
        <table class="w-full text-xs">
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($expenses)): ?>
                    <tr><td colspan="2" class="px-4 py-6 text-center text-slate-400"><?= pms_t('Belum ada beban terjurnal.', 'No journalized expenses yet.') ?></td></tr>
                <?php else: foreach ($expenses as $e): ?>
                    <tr>
                        <td class="px-4 py-2.5"><span class="font-mono text-slate-500 mr-2"><?= esc($e['code']) ?></span><?= esc($e['name']) ?></td>
                        <td class="px-4 py-2.5 text-right font-semibold text-slate-800">Rp <?= number_format((float) $e['amt'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
            <tfoot class="bg-slate-50 font-bold border-t border-slate-200">
                <tr>
                    <td class="px-4 py-2.5"><?= pms_t('TOTAL BEBAN', 'TOTAL EXPENSES') ?></td>
                    <td class="px-4 py-2.5 text-right text-rose-700">Rp <?= number_format((float) $totExp, 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
