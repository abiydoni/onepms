<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-hourglass-half mr-2 text-amber-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex justify-between items-center">
            <span class="font-bold text-xs text-slate-800"><?= pms_t('Invoice AR City Ledger Belum Lunas', 'Unpaid City Ledger AR Invoices') ?> (<?= count($invoices) ?>)</span>
            <a href="<?= base_url('accounting/ar-payment') ?>" class="px-3 py-1 rounded bg-emerald-600 text-white text-xs font-semibold"><?= pms_t('Input Pembayaran AR', 'Record AR Payment') ?></a>
        </div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-2.5">Invoice</th><th class="px-4 py-2.5"><?= pms_t('Perusahaan', 'Company') ?></th><th class="px-4 py-2.5"><?= pms_t('Jatuh Tempo', 'Due Date') ?></th><th class="px-4 py-2.5 text-right"><?= pms_t('Sisa Tagihan', 'Remaining Balance') ?></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400"><?= pms_t('Semua invoice AR sudah lunas.', 'All AR invoices are paid.') ?></td></tr>
                <?php else: foreach ($invoices as $inv): ?>
                    <tr>
                        <td class="px-4 py-2.5 font-mono font-bold text-blue-600"><?= esc($inv['invoice_no']) ?></td>
                        <td class="px-4 py-2.5 font-semibold"><?= esc($inv['company_name'] ?: '-') ?></td>
                        <td class="px-4 py-2.5 font-mono text-[11px] <?= $inv['due_date'] < $businessDate ? 'text-rose-600 font-bold' : '' ?>"><?= esc($inv['due_date']) ?></td>
                        <td class="px-4 py-2.5 text-right font-extrabold text-rose-700">Rp <?= number_format((float) $inv['total_amount'] - (float) $inv['paid_amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800"><?= pms_t('Saldo Reservasi Front Office Belum Lunas', 'Unpaid Front Office Reservation Balances') ?> (<?= count($foUnpaid) ?>)</div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-2.5"><?= pms_t('Kode Booking', 'Booking Code') ?></th><th class="px-4 py-2.5"><?= pms_t('Perusahaan', 'Company') ?></th><th class="px-4 py-2.5">Check-Out</th><th class="px-4 py-2.5 text-right"><?= pms_t('Sisa Saldo', 'Balance Due') ?></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($foUnpaid)): ?>
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400"><?= pms_t('Tidak ada saldo FO tertunggak.', 'No outstanding FO balances.') ?></td></tr>
                <?php else: foreach ($foUnpaid as $f): ?>
                    <tr>
                        <td class="px-4 py-2.5 font-mono font-bold text-blue-600"><?= esc($f['booking_code']) ?></td>
                        <td class="px-4 py-2.5"><?= esc($f['company_name'] ?: pms_t('Individu', 'Individual')) ?></td>
                        <td class="px-4 py-2.5 font-mono text-[11px]"><?= esc($f['check_out_date']) ?></td>
                        <td class="px-4 py-2.5 text-right font-bold text-amber-700">Rp <?= number_format((float) $f['balance_amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
