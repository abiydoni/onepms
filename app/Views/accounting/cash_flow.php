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
        <p class="text-xs text-slate-500"><?= pms_t('Arus Kas Masuk (Cash Inflow)', 'Cash Inflow') ?></p>
        <p class="text-xl font-bold text-emerald-600 mt-1">Rp <?= number_format((float) $inflow, 0, ',', '.') ?></p>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500"><?= pms_t('Arus Kas Keluar (Cash Outflow)', 'Cash Outflow') ?></p>
        <p class="text-xl font-bold text-rose-600 mt-1">Rp <?= number_format((float) $outflow, 0, ',', '.') ?></p>
    </div>
    <div class="bg-slate-900 rounded-xl p-4 text-white">
        <p class="text-xs text-slate-300"><?= pms_t('Arus Kas Bersih (Net Cash Flow)', 'Net Cash Flow') ?></p>
        <p class="text-xl font-bold mt-1 <?= (float) $netCash >= 0 ? 'text-emerald-400' : 'text-rose-400' ?>">
            Rp <?= number_format((float) $netCash, 0, ',', '.') ?>
        </p>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800"><?= pms_t('Rincian Mutasi Akun Kas & Bank', 'Cash & Bank Account Movements') ?> (<?= esc($from) ?> <?= pms_t('s/d', 'to') ?> <?= esc($to) ?>)</h3>
        <a href="<?= base_url('accounting/bank-reconciliation') ?>" class="text-xs font-semibold text-indigo-600 hover:underline"><?= pms_t('Rekonsiliasi Bank', 'Bank Reconciliation') ?> &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-2.5"><?= pms_t('Tanggal', 'Date') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Akun Kas/Bank', 'Cash/Bank Account') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Sumber', 'Source') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Keterangan', 'Description') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Kas Masuk (Dr)', 'Cash In (Dr)') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Kas Keluar (Cr)', 'Cash Out (Cr)') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($rows)): ?>
                    <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400"><?= pms_t('Belum ada mutasi kas/bank pada periode ini.', 'No cash/bank movements for this period.') ?></td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 whitespace-nowrap"><?= esc($r['audit_date']) ?></td>
                        <td class="px-4 py-2.5 font-semibold text-slate-800"><?= esc($r['coa_code'] . ' - ' . $r['coa_name']) ?></td>
                        <td class="px-4 py-2.5"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[10px]"><?= esc($r['reference_type'] ?: 'MANUAL') ?></span></td>
                        <td class="px-4 py-2.5 text-slate-600"><?= esc($r['description']) ?></td>
                        <td class="px-4 py-2.5 text-right font-semibold text-emerald-600"><?= (float) $r['debit'] > 0 ? number_format((float) $r['debit'], 0, ',', '.') : '-' ?></td>
                        <td class="px-4 py-2.5 text-right font-semibold text-rose-600"><?= (float) $r['credit'] > 0 ? number_format((float) $r['credit'], 0, ',', '.') : '-' ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
