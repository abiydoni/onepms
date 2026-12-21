<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<form method="get" class="flex items-center gap-2">
    <input type="date" name="date" value="<?= esc($date) ?>" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold">Filter</button>
    <a href="<?= base_url('accounting/income-audit') ?>" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold">Income Audit</a>
</form>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500"><?= pms_t('Tagihan Kamar & Folio', 'Room & Folio Charges') ?></p>
        <p class="text-xl font-bold text-indigo-600 mt-1">Rp <?= number_format((float) $folioTotal, 0, ',', '.') ?></p>
        <a href="<?= base_url('front-office/billing') ?>" class="text-[11px] text-slate-400 hover:text-indigo-600">Front Office Billing &rarr;</a>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500"><?= pms_t('F&B POS Lunas', 'F&B POS Paid') ?></p>
        <p class="text-xl font-bold text-emerald-600 mt-1">Rp <?= number_format((float) $fnbTotal, 0, ',', '.') ?></p>
        <a href="<?= base_url('fnb/pos/orders') ?>" class="text-[11px] text-slate-400 hover:text-emerald-600"><?= pms_t('Pesanan F&B', 'F&B Orders') ?> &rarr;</a>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500"><?= pms_t('Penjualan Banquet / Event', 'Banquet / Event Sales') ?></p>
        <p class="text-xl font-bold text-amber-600 mt-1">Rp <?= number_format((float) $bnqTotal, 0, ',', '.') ?></p>
        <a href="<?= base_url('sales/banquet-booking') ?>" class="text-[11px] text-slate-400 hover:text-amber-600">Banquet Booking &rarr;</a>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500"><?= pms_t('Total Pembayaran Diterima', 'Total Payments Received') ?></p>
        <p class="text-xl font-bold text-slate-800 mt-1">Rp <?= number_format((float) $payTotal, 0, ',', '.') ?></p>
        <a href="<?= base_url('accounting/daily-remittance?date=' . urlencode($date)) ?>" class="text-[11px] text-slate-400 hover:text-slate-700"><?= pms_t('Setoran Kasir', 'Daily Remittance') ?> &rarr;</a>
    </div>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800"><?= pms_t('Rincian Pendapatan Terjurnal per Akun COA', 'Journalized Revenue Breakdown by COA Account') ?> (<?= esc($date) ?>)</h3>
        <a href="<?= base_url('accounting/income-statement?from=' . urlencode($date) . '&to=' . urlencode($date)) ?>" class="text-xs font-semibold text-indigo-600 hover:underline"><?= pms_t('Laporan Laba Rugi', 'Income Statement') ?> &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-2.5"><?= pms_t('Kode COA', 'COA Code') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Nama Akun Pendapatan', 'Revenue Account Name') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Pendapatan Bersih (Cr - Dr)', 'Net Revenue (Cr - Dr)') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php $totCoa = 0; ?>
                <?php if (empty($byCoa)): ?>
                    <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada jurnal pendapatan pada tanggal', 'No revenue journals recorded on') ?> <?= esc($date) ?>.</td></tr>
                <?php else: foreach ($byCoa as $c): $totCoa += (float) $c['net_rev']; ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 font-mono font-bold text-indigo-700"><?= esc($c['code']) ?></td>
                        <td class="px-4 py-2.5 font-medium text-slate-800"><?= esc($c['name']) ?></td>
                        <td class="px-4 py-2.5 text-right font-bold text-emerald-700">Rp <?= number_format((float) $c['net_rev'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
            <tfoot class="bg-slate-50 font-bold border-t border-slate-200">
                <tr>
                    <td colspan="2" class="px-4 py-2.5 text-right"><?= pms_t('TOTAL PENDAPATAN TERJURNAL', 'TOTAL JOURNALIZED REVENUE') ?></td>
                    <td class="px-4 py-2.5 text-right text-slate-900">Rp <?= number_format($totCoa, 0, ',', '.') ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
