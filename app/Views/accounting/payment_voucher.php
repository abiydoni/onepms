<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= base_url('accounting/purchase-invoice') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
    <i class="fa-solid fa-arrow-left mr-1"></i> Daftar Invoice AP
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <!-- Form Payment Voucher -->
    <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h3 class="text-sm font-bold text-slate-800 mb-1 flex items-center gap-2">
            <i class="fa-solid fa-money-check-dollar text-emerald-600"></i> Buat Voucher Pembayaran (PV)
        </h3>
        <p class="text-[11px] text-slate-400 mb-3">Otomatis mengurangi saldo AP dan memposting Jurnal (Dr Hutang Usaha, Cr Kas/Bank).</p>
        <form action="<?= base_url('accounting/payment-voucher/store') ?>" method="post" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Pilih Tagihan Belum Lunas *</label>
                <select name="ap_invoice_id" id="pvBillSelect" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">-- Pilih Tagihan AP --</option>
                    <?php foreach ($openBills as $b):
                        $sisa = max(0, (float) $b['total_amount'] - (float) $b['paid_amount']);
                    ?>
                        <option value="<?= (int) $b['id'] ?>" data-sisa="<?= $sisa ?>">
                            <?= esc($b['bill_no'] . ' - ' . $b['vendor_name']) ?> (Sisa: Rp <?= number_format($sisa, 0, ',', '.') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Tgl Pembayaran</label>
                    <input type="date" name="payment_date" value="<?= esc($businessDate) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Nominal Bayar (Rp) *</label>
                    <input type="number" name="amount" id="pvAmount" required min="1" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Rekening Bank / Kas</label>
                <select name="bank_account_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">-- Kas Operasional --</option>
                    <?php foreach ($banks as $bk): ?>
                        <option value="<?= (int) $bk['id'] ?>"><?= esc($bk['bank_name'] . ' (' . ($bk['account_number'] ?? '-') . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">No. Referensi Transfer / Giro</label>
                <input type="text" name="reference_no" placeholder="TRF-xxxx / BG-xxxx" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Catatan</label>
                <input type="text" name="notes" placeholder="Pelunasan tahap 1 / lunas" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">
                <i class="fa-solid fa-check mr-1"></i> Proses Pembayaran & Post Jurnal
            </button>
        </form>
    </div>

    <!-- Riwayat Payment Voucher -->
    <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">Riwayat Voucher Pembayaran Hutang</h3>
            <a href="<?= base_url('accounting/journal-list') ?>" class="text-xs font-semibold text-indigo-600 hover:underline">Lihat Jurnal &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">No. Voucher</th>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">Bill & Vendor</th>
                        <th class="px-4 py-2.5">Bank / Ref</th>
                        <th class="px-4 py-2.5 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($vouchers)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada voucher pembayaran dicatat.</td></tr>
                    <?php else: foreach ($vouchers as $v): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono font-bold text-emerald-700"><?= esc($v['voucher_no']) ?></td>
                            <td class="px-4 py-2.5"><?= esc($v['payment_date']) ?></td>
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-800"><?= esc($v['vendor_name'] ?: '-') ?></div>
                                <div class="text-[11px] text-slate-400">Bill: <?= esc($v['bill_no'] ?: '-') ?></div>
                            </td>
                            <td class="px-4 py-2.5">
                                <div><?= esc($v['bank_name'] ?: 'Kas Operasional') ?></div>
                                <div class="text-[11px] text-slate-400"><?= esc($v['reference_no'] ?: ($v['notes'] ?: '-')) ?></div>
                            </td>
                            <td class="px-4 py-2.5 text-right font-bold text-slate-800">Rp <?= number_format((float) $v['amount'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
document.getElementById('pvBillSelect')?.addEventListener('change', function () {
    const opt = this.options[this.selectedIndex];
    const sisa = opt?.getAttribute('data-sisa');
    if (sisa) document.getElementById('pvAmount').value = sisa;
});
</script>
<?= $this->endSection() ?>
