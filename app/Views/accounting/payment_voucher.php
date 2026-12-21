<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('accounting/purchase-invoice') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="fa-solid fa-arrow-left mr-1"></i> <?= pms_t('Daftar Invoice AP', 'AP Invoice List') ?>
    </a>
    <button type="button" onclick="pmsOpenModal('modal-add-pv')" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
        <i class="fa-solid fa-plus"></i> <?= pms_t('Buat Payment Voucher', 'Create Payment Voucher') ?>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800"><?= pms_t('Riwayat Voucher Pembayaran Hutang', 'AP Payment Voucher History') ?></h3>
        <a href="<?= base_url('accounting/journal-list') ?>" class="text-xs font-semibold text-indigo-600 hover:underline"><?= pms_t('Lihat Jurnal', 'View Journal') ?> &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-2.5"><?= pms_t('No. Voucher', 'Voucher No.') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Tanggal', 'Date') ?></th>
                    <th class="px-4 py-2.5">Bill & Vendor</th>
                    <th class="px-4 py-2.5">Bank / Ref</th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Nominal', 'Amount') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($vouchers)): ?>
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada voucher pembayaran dicatat.', 'No payment vouchers recorded yet.') ?></td></tr>
                <?php else: foreach ($vouchers as $v): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 font-mono font-bold text-emerald-700"><?= esc($v['voucher_no']) ?></td>
                        <td class="px-4 py-2.5"><?= esc($v['payment_date']) ?></td>
                        <td class="px-4 py-2.5">
                            <div class="font-semibold text-slate-800"><?= esc($v['vendor_name'] ?: '-') ?></div>
                            <div class="text-[11px] text-slate-400">Bill: <?= esc($v['bill_no'] ?: '-') ?></div>
                        </td>
                        <td class="px-4 py-2.5">
                            <div><?= esc($v['bank_name'] ?: pms_t('Kas Operasional', 'Operating Cash')) ?></div>
                            <div class="text-[11px] text-slate-400"><?= esc($v['reference_no'] ?: ($v['notes'] ?: '-')) ?></div>
                        </td>
                        <td class="px-4 py-2.5 text-right font-bold text-slate-800">Rp <?= number_format((float) $v['amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-pv" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-pv')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-money-check-dollar text-emerald-600"></i> <?= pms_t('Buat Voucher Pembayaran (PV)', 'Create Payment Voucher (PV)') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-pv')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form action="<?= base_url('accounting/payment-voucher/store') ?>" method="post" class="p-5 overflow-y-auto space-y-3 text-xs">
            <?= csrf_field() ?>
            <p class="text-[11px] text-slate-500 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2"><?= pms_t('Otomatis mengurangi saldo AP dan memposting Jurnal (Dr Hutang Usaha, Cr Kas/Bank).', 'Automatically reduces AP balance and posts Journal (Dr Accounts Payable, Cr Cash/Bank).') ?></p>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Pilih Tagihan Belum Lunas *', 'Select Unpaid Bill *') ?></label>
                <select name="ap_invoice_id" id="pvBillSelect" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value=""><?= pms_t('-- Pilih Tagihan AP --', '-- Select AP Bill --') ?></option>
                    <?php foreach ($openBills as $b):
                        $sisa = max(0, (float) $b['total_amount'] - (float) $b['paid_amount']);
                    ?>
                        <option value="<?= (int) $b['id'] ?>" data-sisa="<?= $sisa ?>">
                            <?= esc($b['bill_no'] . ' - ' . $b['vendor_name']) ?> (<?= pms_t('Sisa', 'Bal') ?>: Rp <?= number_format($sisa, 0, ',', '.') ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Tgl Pembayaran', 'Payment Date') ?></label>
                    <input type="date" name="payment_date" value="<?= esc($businessDate) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Nominal Bayar (Rp) *', 'Payment Amount (Rp) *') ?></label>
                    <input type="number" name="amount" id="pvAmount" required min="1" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Rekening Bank / Kas', 'Bank / Cash Account') ?></label>
                <select name="bank_account_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value=""><?= pms_t('-- Kas Operasional --', '-- Operating Cash --') ?></option>
                    <?php foreach ($banks as $bk): ?>
                        <option value="<?= (int) $bk['id'] ?>"><?= esc($bk['bank_name'] . ' (' . ($bk['account_number'] ?? '-') . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('No. Referensi Transfer / Giro', 'Transfer / Giro Reference No.') ?></label>
                <input type="text" name="reference_no" placeholder="TRF-xxxx / BG-xxxx" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Catatan', 'Notes') ?></label>
                <input type="text" name="notes" placeholder="<?= esc(pms_t('Pelunasan tahap 1 / lunas', 'Installment 1 / full settlement')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-pv')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-check mr-1"></i> <?= pms_t('Proses Pembayaran & Post Jurnal', 'Process Payment & Post Journal') ?>
                </button>
            </div>
        </form>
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
