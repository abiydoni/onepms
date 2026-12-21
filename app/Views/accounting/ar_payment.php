<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-money-bill-transfer mr-2 text-emerald-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-add-ar-payment')" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= pms_t('Terima Pembayaran AR', 'Receive AR Payment') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3"><?= pms_t('No. Kuitansi', 'Receipt No.') ?></th><th class="px-4 py-3"><?= pms_t('Invoice / Perusahaan', 'Invoice / Company') ?></th><th class="px-4 py-3"><?= pms_t('Bank / Ref', 'Bank / Ref') ?></th><th class="px-4 py-3 text-right"><?= pms_t('Nominal', 'Amount') ?></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($payments)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada pembayaran AR.', 'No AR payments recorded yet.') ?></td></tr>
                <?php else: foreach ($payments as $p): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-bold text-emerald-700"><?= esc($p['receipt_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($p['payment_date']) ?></div></td>
                        <td class="px-4 py-3 font-semibold"><?= esc($p['invoice_no']) ?> · <?= esc($p['company_name'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-slate-600"><?= esc($p['bank_name'] ?: pms_t('Tunai', 'Cash')) ?> <?= $p['reference_no'] ? '· ' . esc($p['reference_no']) : '' ?></td>
                        <td class="px-4 py-3 text-right font-extrabold text-emerald-700">Rp <?= number_format((float) $p['amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-ar-payment" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-ar-payment')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-money-bill-transfer text-emerald-600"></i> <?= pms_t('Terima Pembayaran Piutang (Auto-Posting Jurnal)', 'Receive AR Payment (Auto-Post Journal)') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-ar-payment')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('accounting/ar-payment/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Pilih Invoice AR Belum Lunas *', 'Select Unpaid AR Invoice *') ?></label>
                <select name="ar_invoice_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= pms_t('-- Pilih Invoice AR Belum Lunas * --', '-- Select Unpaid AR Invoice * --') ?></option>
                    <?php foreach ($openInvoices as $inv): ?>
                        <option value="<?= (int) $inv['id'] ?>">[<?= esc($inv['invoice_no']) ?>] <?= esc($inv['company_name']) ?> (<?= pms_t('Sisa', 'Bal') ?>: Rp <?= number_format((float) $inv['total_amount'] - (float) $inv['paid_amount'], 0, ',', '.') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Nominal Bayar *', 'Payment Amount *') ?></label>
                    <input type="number" name="amount" min="1" required placeholder="<?= esc(pms_t('Nominal Bayar *', 'Payment Amount *')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-semibold">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Kas / Bank', 'Cash / Bank') ?></label>
                    <select name="bank_account_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= pms_t('-- Kas / Bank --', '-- Cash / Bank --') ?></option>
                        <?php foreach ($banks as $b): ?><option value="<?= (int) $b['id'] ?>"><?= esc($b['bank_name']) ?> (<?= esc($b['account_number']) ?>)</option><?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('No. Bukti Transfer', 'Transfer Ref No.') ?></label>
                <input type="text" name="reference_no" placeholder="<?= esc(pms_t('No. Bukti Transfer', 'Transfer Ref No.')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-ar-payment')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-check mr-1"></i><?= pms_t('Terima', 'Receive') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
