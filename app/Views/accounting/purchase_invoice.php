<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('accounting/vendor-list') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="fa-solid fa-truck-field mr-1"></i> Vendor
    </a>
    <a href="<?= base_url('accounting/payment-voucher') ?>" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
        <i class="fa-solid fa-money-check-dollar mr-1"></i> <?= pms_t('Bayar Hutang (PV)', 'Pay Payable (PV)') ?>
    </a>
    <button type="button" onclick="pmsOpenModal('modal-add-ap-bill')" class="px-3.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold shadow-sm transition-colors flex items-center gap-1.5">
        <i class="fa-solid fa-plus"></i> <?= pms_t('Catat Tagihan AP', 'Record AP Bill') ?>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
        <h3 class="text-sm font-bold text-slate-800"><?= pms_t('Daftar Tagihan Pembelian (Accounts Payable)', 'Purchase Invoices List (Accounts Payable)') ?></h3>
        <a href="<?= base_url('accounting/ap-aging') ?>" class="text-xs font-semibold text-indigo-600 hover:underline">AP Aging &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-2.5"><?= pms_t('No. Bill', 'Bill No.') ?></th>
                    <th class="px-4 py-2.5">Vendor & COA</th>
                    <th class="px-4 py-2.5"><?= pms_t('Tgl / Tempo', 'Date / Due') ?></th>
                    <th class="px-4 py-2.5 text-right">Total</th>
                    <th class="px-4 py-2.5 text-right"><?= pms_t('Terbayar', 'Paid') ?></th>
                    <th class="px-4 py-2.5 text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($bills)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada tagihan AP tercatat.', 'No AP bills recorded yet.') ?></td></tr>
                <?php else: foreach ($bills as $b):
                    $badge = match ($b['status']) {
                        'PAID'    => 'bg-emerald-100 text-emerald-700',
                        'PARTIAL' => 'bg-amber-100 text-amber-700',
                        default   => 'bg-rose-100 text-rose-700',
                    };
                ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5">
                            <div class="font-mono font-bold text-slate-800"><?= esc($b['bill_no']) ?></div>
                            <?php if (!empty($b['po_no'])): ?>
                                <div class="text-[10px] text-indigo-600">PO: <?= esc($b['po_no']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-2.5">
                            <div class="font-semibold text-slate-800"><?= esc($b['vendor_name'] ?: '-') ?></div>
                            <div class="text-[11px] text-slate-400"><?= esc(($b['coa_code'] ? $b['coa_code'] . ' ' . $b['coa_name'] : $b['description'])) ?></div>
                        </td>
                        <td class="px-4 py-2.5">
                            <div><?= esc($b['bill_date']) ?></div>
                            <div class="text-[11px] text-rose-500"><?= pms_t('JT', 'Due') ?>: <?= esc($b['due_date']) ?></div>
                        </td>
                        <td class="px-4 py-2.5 text-right font-semibold">Rp <?= number_format((float) $b['total_amount'], 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-right text-emerald-600">Rp <?= number_format((float) $b['paid_amount'], 0, ',', '.') ?></td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $badge ?>"><?= esc($b['status']) ?></span>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-add-ap-bill" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-add-ap-bill')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-file-invoice-dollar text-rose-600"></i> <?= pms_t('Catat Tagihan Vendor (AP)', 'Record Vendor Bill (AP)') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-ap-bill')" class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 transition-colors" aria-label="Close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form action="<?= base_url('accounting/purchase-invoice/store') ?>" method="post" class="p-5 overflow-y-auto space-y-3 text-xs">
            <?= csrf_field() ?>
            <p class="text-[11px] text-slate-500 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2"><?= pms_t('Otomatis memposting Jurnal Akrual (Dr Beban/Aset, Cr Hutang Usaha).', 'Automatically posts Accrual Journal (Dr Expense/Asset, Cr Accounts Payable).') ?></p>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('No. Tagihan / Invoice Supplier', 'Supplier Bill / Invoice No.') ?></label>
                <input type="text" name="bill_no" placeholder="<?= esc(pms_t('Kosongkan untuk auto BILL-...', 'Leave blank for auto BILL-...')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Vendor / Supplier *</label>
                <select name="vendor_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value=""><?= pms_t('-- Pilih Vendor --', '-- Select Vendor --') ?></option>
                    <?php foreach ($vendors as $v): ?>
                        <option value="<?= (int) $v['id'] ?>"><?= esc($v['vendor_code'] . ' - ' . $v['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Akun Beban / Aset (COA Debit)', 'Expense / Asset Account (Debit COA)') ?></label>
                <select name="expense_coa_id" class="w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
                    <option value=""><?= pms_t('-- Default Beban Operasional --', '-- Default Operating Expense --') ?></option>
                    <?php foreach ($coas as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= esc($c['code'] . ' - ' . $c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Tgl Invoice', 'Invoice Date') ?></label>
                    <input type="date" name="bill_date" value="<?= esc($businessDate) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Jatuh Tempo', 'Due Date') ?></label>
                    <input type="date" name="due_date" value="<?= esc(date('Y-m-d', strtotime($businessDate . ' +30 days'))) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Nominal Tagihan (Rp) *', 'Bill Amount (Rp) *') ?></label>
                <input type="number" name="total_amount" required min="1" step="0.01" placeholder="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1"><?= pms_t('Keterangan', 'Description') ?></label>
                <textarea name="description" rows="2" placeholder="<?= esc(pms_t('Pembelian bahan kitchen / sparepart AC...', 'Kitchen supplies / AC spare parts purchase...')) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-ap-bill')" class="px-4 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold transition-colors">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold transition-colors">
                    <i class="fa-solid fa-save mr-1"></i> <?= pms_t('Simpan & Post Jurnal AP', 'Save & Post AP Journal') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
