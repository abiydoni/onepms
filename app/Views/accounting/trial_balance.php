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
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800"><?= pms_t('Neraca Saldo Periode', 'Trial Balance Period') ?> <?= esc($from) ?> <?= pms_t('s/d', 'to') ?> <?= esc($to) ?></h3>
        <div class="flex gap-3 text-xs">
            <a href="<?= base_url('accounting/income-statement?from=' . urlencode($from) . '&to=' . urlencode($to)) ?>" class="text-indigo-600 font-semibold hover:underline"><?= pms_t('Laba Rugi', 'Income Statement') ?></a>
            <a href="<?= base_url('accounting/balance-sheet?as_of=' . urlencode($to)) ?>" class="text-indigo-600 font-semibold hover:underline"><?= pms_t('Neraca', 'Balance Sheet') ?></a>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-2.5"><?= pms_t('Kode', 'Code') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Nama Akun', 'Account Name') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Kategori', 'Category') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Mutasi Debit', 'Debit Movement') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Mutasi Kredit', 'Credit Movement') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Saldo Debit', 'Debit Balance') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Saldo Kredit', 'Credit Balance') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php
                $sumDr = 0; $sumCr = 0; $endDr = 0; $endCr = 0;
                if (empty($rows)): ?>
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400"><?= pms_t('Belum ada transaksi jurnal pada periode ini.', 'No journal transactions for this period.') ?></td></tr>
                <?php else: foreach ($rows as $r):
                    $dr = (float) $r['total_debit'];
                    $cr = (float) $r['total_credit'];
                    $sumDr += $dr; $sumCr += $cr;
                    $net = $dr - $cr;
                    $sDr = $net > 0 ? $net : 0;
                    $sCr = $net < 0 ? abs($net) : 0;
                    $endDr += $sDr; $endCr += $sCr;
                ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 font-mono font-bold text-indigo-700">
                            <a href="<?= base_url('accounting/general-ledger?coa_id=' . (int) $r['id'] . '&from=' . urlencode($from) . '&to=' . urlencode($to)) ?>" class="hover:underline"><?= esc($r['code']) ?></a>
                        </td>
                        <td class="px-4 py-2.5 font-medium text-slate-800"><?= esc($r['name']) ?></td>
                        <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold"><?= esc($r['category']) ?></span></td>
                        <td class="px-4 py-2.5 text-right"><?= number_format($dr, 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-right"><?= number_format($cr, 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-right font-semibold text-slate-800"><?= $sDr > 0 ? number_format($sDr, 0, ',', '.') : '-' ?></td>
                        <td class="px-4 py-2.5 text-right font-semibold text-slate-800"><?= $sCr > 0 ? number_format($sCr, 0, ',', '.') : '-' ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
            <tfoot class="bg-slate-900 text-white font-bold">
                <tr>
                    <td colspan="3" class="px-4 py-3 text-right"><?= pms_t('TOTAL NERACA SALDO', 'TOTAL TRIAL BALANCE') ?></td>
                    <td class="px-4 py-3 text-right"><?= number_format($sumDr, 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right"><?= number_format($sumCr, 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right"><?= number_format($endDr, 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right"><?= number_format($endCr, 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
