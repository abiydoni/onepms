<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <span class="px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">
        <?= pms_t('Saldo Kas Kecil:', 'Petty Cash Balance:') ?> Rp <?= number_format((float) $balance, 0, ',', '.') ?>
    </span>
    <button type="button" onclick="pmsOpenModal('modal-add-petty-cash')" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
        <i class="fa-solid fa-plus"></i> <?= pms_t('Input Transaksi', 'Record Transaction') ?>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800"><?= pms_t('Buku Mutasi Kas Kecil', 'Petty Cash Ledger') ?></h3>
        <a href="<?= base_url('accounting/journal-list') ?>" class="text-xs font-semibold text-indigo-600 hover:underline"><?= pms_t('Lihat Jurnal', 'View Journal') ?> &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-2.5">Voucher</th>
                    <th class="px-4 py-2.5"><?= pms_t('Tanggal', 'Date') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Keterangan & COA', 'Description & COA') ?></th>
                    <th class="px-4 py-2.5"><?= pms_t('Penerima', 'Recipient') ?></th>
                    <th class="px-4 py-2.5 text-center"><?= pms_t('Tipe', 'Type') ?></th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Nominal', 'Amount') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($rows)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada transaksi kas kecil.', 'No petty cash transactions yet.') ?></td></tr>
                <?php else: foreach ($rows as $r):
                    $isTopup = $r['trx_type'] === 'TOPUP';
                ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 font-mono font-bold text-slate-800"><?= esc($r['voucher_no']) ?></td>
                        <td class="px-4 py-2.5"><?= esc($r['trx_date']) ?></td>
                        <td class="px-4 py-2.5">
                            <div class="font-medium text-slate-800"><?= esc($r['description']) ?></div>
                            <?php if (!empty($r['coa_code'])): ?>
                                <div class="text-[11px] text-slate-400"><?= esc($r['coa_code'] . ' - ' . $r['coa_name']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-2.5"><?= esc($r['recipient'] ?: '-') ?></td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $isTopup ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                                <?= esc($r['trx_type']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-2.5 text-right font-bold <?= $isTopup ? 'text-emerald-600' : 'text-rose-600' ?>">
                            <?= $isTopup ? '+' : '-' ?> Rp <?= number_format((float) $r['amount'], 0, ',', '.') ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-petty-cash" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-petty-cash')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-wallet text-indigo-600"></i> <?= pms_t('Input Transaksi Kas Kecil', 'Record Petty Cash Transaction') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-petty-cash')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form action="<?= base_url('accounting/petty-cash/store') ?>" method="post" class="p-5 overflow-y-auto space-y-3 text-xs">
            <?= csrf_field() ?>
            <p class="text-[11px] text-slate-500 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2"><?= pms_t('Pengeluaran (EXPENSE) otomatis memposting Jurnal (Dr Beban, Cr Kas).', 'Expenses (EXPENSE) automatically post a Journal Entry (Dr Expense, Cr Cash).') ?></p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Tanggal', 'Date') ?></label>
                    <input type="date" name="trx_date" value="<?= esc($businessDate) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Jenis Transaksi', 'Transaction Type') ?></label>
                    <select name="trx_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value="EXPENSE"><?= pms_t('Pengeluaran (Expense)', 'Expense') ?></option>
                        <option value="TOPUP"><?= pms_t('Pengisian Dana (Top Up)', 'Fund Replenishment (Top Up)') ?></option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Akun Beban (COA)', 'Expense Account (COA)') ?></label>
                <select name="coa_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value=""><?= pms_t('-- Default Beban Operasional --', '-- Default Operating Expense --') ?></option>
                    <?php foreach ($coas as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= esc($c['code'] . ' - ' . $c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Nominal (Rp) *', 'Amount (Rp) *') ?></label>
                    <input type="number" name="amount" required min="1" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Penerima / Pemohon', 'Recipient / Requester') ?></label>
                    <input type="text" name="recipient" placeholder="<?= esc(pms_t('Nama staff / kurir', 'Staff / courier name')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Keterangan *', 'Description *') ?></label>
                <textarea name="description" required rows="2" placeholder="<?= esc(pms_t('Pembelian ATK, galon, parkir kurir...', 'Office stationery, drinking water, courier parking...')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-petty-cash')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-plus mr-1"></i> <?= pms_t('Simpan Transaksi', 'Save Transaction') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
