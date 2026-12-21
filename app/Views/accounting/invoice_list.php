<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-file-invoice mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-add-ar-invoice')" class="px-3.5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
    <i class="fa-solid fa-plus"></i> <?= pms_t('Terbitkan Invoice AR', 'Issue AR Invoice') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3"><?= pms_t('No. Invoice', 'Invoice No.') ?></th><th class="px-4 py-3"><?= pms_t('Perusahaan / Ref', 'Company / Ref') ?></th><th class="px-4 py-3"><?= pms_t('Jatuh Tempo', 'Due Date') ?></th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3 text-right"><?= pms_t('Terbayar', 'Paid') ?></th><th class="px-4 py-3 text-center">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($invoices)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada Invoice AR.', 'No AR invoices yet.') ?></td></tr>
                <?php else: foreach ($invoices as $inv): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($inv['invoice_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($inv['invoice_date']) ?></div></td>
                        <td class="px-4 py-3"><div class="font-bold text-slate-900"><?= esc($inv['company_name'] ?: '-') ?></div><div class="text-[11px] text-slate-500"><?= esc($inv['description']) ?> <?= $inv['banquet_no'] ? '· ' . esc($inv['banquet_no']) : '' ?></div></td>
                        <td class="px-4 py-3 font-mono text-[11px]"><?= esc($inv['due_date']) ?></td>
                        <td class="px-4 py-3 text-right font-bold">Rp <?= number_format((float) $inv['total_amount'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right text-emerald-700 font-semibold">Rp <?= number_format((float) $inv['paid_amount'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $inv['status'] === 'PAID' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>"><?= esc($inv['status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-ar-invoice" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-ar-invoice')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-file-invoice text-blue-600"></i> <?= pms_t('Terbitkan Invoice Piutang / City Ledger (AR)', 'Issue Receivable / City Ledger Invoice (AR)') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-ar-invoice')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('accounting/invoice-list/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Perusahaan / TA (FO) *', 'Company / TA (FO) *') ?></label>
                <select name="fo_company_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= pms_t('-- Perusahaan / TA (FO) * --', '-- Company / TA (FO) * --') ?></option>
                    <?php foreach ($companies as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?> (<?= esc($c['segment']) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Kaitkan Banquet (Opsional)', 'Link Banquet (Optional)') ?></label>
                <select name="banquet_booking_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= pms_t('-- Kaitkan Banquet (Opsional) --', '-- Link Banquet (Optional) --') ?></option>
                    <?php foreach ($banquets as $b): ?><option value="<?= (int) $b['id'] ?>">[<?= esc($b['booking_no']) ?>] <?= esc($b['event_name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Keterangan Tagihan *', 'Invoice Description *') ?></label>
                <input type="text" name="description" required placeholder="<?= esc(pms_t('Keterangan Tagihan *', 'Invoice Description *')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Nominal (Rp) *', 'Amount (Rp) *') ?></label>
                    <input type="number" name="total_amount" min="1" required placeholder="<?= esc(pms_t('Nominal (Rp) *', 'Amount (Rp) *')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 font-semibold">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Jatuh Tempo', 'Due Date') ?></label>
                    <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime($businessDate . ' +30 days')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
                </div>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-ar-invoice')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-plus mr-1"></i><?= pms_t('Terbitkan', 'Issue') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
