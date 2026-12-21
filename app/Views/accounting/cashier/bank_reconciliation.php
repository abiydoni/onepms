<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('accounting/cash-flow') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="fa-solid fa-water mr-1"></i> <?= pms_t('Arus Kas', 'Cash Flow') ?>
    </a>
    <button type="button" onclick="pmsOpenModal('modal-add-bank-recon')" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
        <i class="fa-solid fa-plus"></i> <?= pms_t('Input Rekonsiliasi', 'Record Reconciliation') ?>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100">
        <h3 class="text-sm font-bold text-slate-800"><?= pms_t('Riwayat Rekonsiliasi Bank', 'Bank Reconciliation History') ?></h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-2.5"><?= pms_t('Tgl Koran', 'Stmt Date') ?></th>
                    <th class="px-4 py-2.5">Bank</th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Saldo Buku', 'Book Balance') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Saldo Bank', 'Bank Balance') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Selisih', 'Difference') ?></th>
                    <th class="px-4 py-2.5 text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($recons)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada riwayat rekonsiliasi bank.', 'No bank reconciliation history yet.') ?></td></tr>
                <?php else: foreach ($recons as $r):
                    $matched = $r['status'] === 'MATCHED';
                ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5"><?= esc($r['statement_date']) ?></td>
                        <td class="px-4 py-2.5">
                            <div class="font-semibold text-slate-800"><?= esc($r['bank_name'] ?: '-') ?></div>
                            <div class="text-[11px] text-slate-400"><?= esc($r['account_number'] ?: '') ?></div>
                        </td>
                        <td class="px-4 py-2.5 text-right">Rp <?= number_format((float) $r['book_balance'], 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-right font-semibold">Rp <?= number_format((float) $r['statement_balance'], 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-right font-bold <?= $matched ? 'text-emerald-600' : 'text-rose-600' ?>">
                            Rp <?= number_format((float) $r['difference'], 0, ',', '.') ?>
                        </td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $matched ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>">
                                <?= esc($r['status']) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-bank-recon" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-bank-recon')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-building-columns text-indigo-600"></i> <?= pms_t('Input Rekonsiliasi Bank', 'Record Bank Reconciliation') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-bank-recon')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form action="<?= base_url('accounting/bank-reconciliation/store') ?>" method="post" class="p-5 overflow-y-auto space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Rekening Bank *', 'Bank Account *') ?></label>
                    <select name="bank_account_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value=""><?= pms_t('-- Pilih Rekening Bank --', '-- Select Bank Account --') ?></option>
                        <?php foreach ($banks as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= esc($b['bank_name'] . ' - ' . ($b['account_number'] ?? '-')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Tanggal Rekening Koran', 'Bank Statement Date') ?></label>
                    <input type="date" name="statement_date" value="<?= esc($businessDate) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Saldo Buku (PMS / GL) (Rp)', 'Book Balance (PMS / GL) (Rp)') ?></label>
                    <input type="number" name="book_balance" required step="0.01" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Saldo Rekening Koran Bank (Rp)', 'Bank Statement Balance (Rp)') ?></label>
                    <input type="number" name="statement_balance" required step="0.01" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Catatan (Biaya Admin / Deposit in Transit)', 'Notes (Bank Fee / Deposit in Transit)') ?></label>
                <textarea name="notes" rows="2" placeholder="<?= esc(pms_t('Selisih biaya admin bank atau EDC settlement H+1...', 'Bank admin fee variance or T+1 EDC settlement...')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-bank-recon')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-scale-balanced mr-1"></i> <?= pms_t('Simpan Rekonsiliasi', 'Save Reconciliation') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
