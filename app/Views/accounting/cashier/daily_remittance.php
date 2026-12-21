<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <form method="get" class="flex items-center gap-2">
        <input type="date" name="date" value="<?= esc($date) ?>" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
        <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold"><?= pms_t('Tampilkan', 'Show') ?></button>
    </form>
    <button type="button" onclick="pmsOpenModal('modal-add-remittance')" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
        <i class="fa-solid fa-plus"></i> <?= pms_t('Verifikasi Setoran', 'Verify Remittance') ?>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-5">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500"><?= pms_t('Penerimaan FO', 'FO Collections') ?> (<?= esc($date) ?>)</p>
            <p class="text-xl font-bold text-indigo-600 mt-1">Rp <?= number_format((float) $foCollected, 0, ',', '.') ?></p>
            <a href="<?= base_url('front-office/payments') ?>" class="text-[11px] text-slate-400 hover:text-indigo-600"><?= pms_t('Sumber: Front Office Payments', 'Source: Front Office Payments') ?> &rarr;</a>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500"><?= pms_t('Kas Tunai F&B Shift Closing', 'F&B Shift Closing Cash') ?> (<?= esc($date) ?>)</p>
            <p class="text-xl font-bold text-emerald-600 mt-1">Rp <?= number_format((float) $fnbCollected, 0, ',', '.') ?></p>
            <a href="<?= base_url('fnb/cashier/shift-closing') ?>" class="text-[11px] text-slate-400 hover:text-emerald-600"><?= pms_t('Sumber: F&B Shift Closing', 'Source: F&B Shift Closing') ?> &rarr;</a>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-4">
            <p class="text-xs text-slate-500"><?= pms_t('Total Sistem Harus Disetor', 'Total Expected Remittance') ?></p>
            <p class="text-xl font-bold text-slate-800 mt-1">Rp <?= number_format((float) $foCollected + (float) $fnbCollected, 0, ',', '.') ?></p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-800"><?= pms_t('Log Setoran Kasir (General Cashier)', 'Cashier Remittance Log (General Cashier)') ?></h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5"><?= pms_t('No. Remit', 'Remit No.') ?></th>
                        <th class="px-4 py-2.5"><?= pms_t('Tanggal', 'Date') ?></th>
                        <th class="px-4 py-2.5"><?= pms_t('Desk / Kasir', 'Desk / Cashier') ?></th>
                        <th class="px-4 py-2.5 text-right"><?= pms_t('Sistem', 'System') ?></th>
                        <th class="px-4 py-2.5 text-right"><?= pms_t('Fisik', 'Actual') ?></th>
                        <th class="px-4 py-2.5 text-right"><?= pms_t('Selisih', 'Variance') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($remittances)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada setoran kasir dicatat.', 'No cashier remittances recorded yet.') ?></td></tr>
                    <?php else: foreach ($remittances as $r):
                        $var = (float) $r['variance'];
                    ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono font-bold text-indigo-700"><?= esc($r['remit_no']) ?></td>
                            <td class="px-4 py-2.5"><?= esc($r['remit_date']) ?></td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]"><?= esc($r['source_desk']) ?></span>
                                <span class="ml-1 text-slate-700"><?= esc($r['cashier_name']) ?></span>
                            </td>
                            <td class="px-4 py-2.5 text-right">Rp <?= number_format((float) $r['expected_amount'], 0, ',', '.') ?></td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rp <?= number_format((float) $r['actual_amount'], 0, ',', '.') ?></td>
                            <td class="px-4 py-2.5 text-right font-bold <?= abs($var) < 0.01 ? 'text-emerald-600' : 'text-rose-600' ?>">
                                <?= ($var > 0 ? '+' : '') . number_format($var, 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-remittance" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-remittance')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-vault text-indigo-600"></i> <?= pms_t('Verifikasi Setoran Kasir', 'Verify Cashier Remittance') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-remittance')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form action="<?= base_url('accounting/daily-remittance/store') ?>" method="post" class="p-5 overflow-y-auto space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Tanggal Setor', 'Remittance Date') ?></label>
                    <input type="date" name="remit_date" value="<?= esc($date) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Sumber Kasir', 'Cashier Source') ?></label>
                    <select name="source_desk" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                        <option value="FRONT_OFFICE">Front Office</option>
                        <option value="FNB_POS"><?= pms_t('F&B / Restoran', 'F&B / Restaurant') ?></option>
                        <option value="BANQUET">Banquet / Sales</option>
                        <option value="OTHER"><?= pms_t('Lainnya', 'Other') ?></option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Nama Kasir Penyetor', 'Remitting Cashier Name') ?></label>
                <input type="text" name="cashier_name" required placeholder="<?= esc(pms_t('Nama kasir shift', 'Shift cashier name')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Nominal Sistem (Rp)', 'System Amount (Rp)') ?></label>
                    <input type="number" name="expected_amount" value="<?= (float) $foCollected ?>" step="0.01" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Nominal Fisik (Rp)', 'Actual Cash (Rp)') ?></label>
                    <input type="number" name="actual_amount" value="<?= (float) $foCollected ?>" step="0.01" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Catatan Selisih / Amplop', 'Variance / Envelope Notes') ?></label>
                <input type="text" name="notes" placeholder="<?= esc(pms_t('Shift pagi / amplop #01', 'Morning shift / envelope #01')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-remittance')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-check-double mr-1"></i> <?= pms_t('Verifikasi & Simpan Setoran', 'Verify & Save Remittance') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
