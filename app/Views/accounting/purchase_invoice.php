<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('accounting/vendor-list') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
        <i class="fa-solid fa-truck-field mr-1"></i> Vendor
    </a>
    <a href="<?= base_url('accounting/payment-voucher') ?>" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
        <i class="fa-solid fa-money-check-dollar mr-1"></i> Bayar Hutang (PV)
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <!-- Input AP Bill -->
    <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h3 class="text-sm font-bold text-slate-800 mb-1 flex items-center gap-2">
            <i class="fa-solid fa-file-invoice-dollar text-rose-600"></i> Catat Tagihan Vendor (AP)
        </h3>
        <p class="text-[11px] text-slate-400 mb-3">Otomatis memposting Jurnal Akrual (Dr Beban/Aset, Cr Hutang Usaha).</p>
        <form action="<?= base_url('accounting/purchase-invoice/store') ?>" method="post" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">No. Tagihan / Invoice Supplier</label>
                <input type="text" name="bill_no" placeholder="Kosongkan untuk auto BILL-..." class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Vendor / Supplier *</label>
                <select name="vendor_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">-- Pilih Vendor --</option>
                    <?php foreach ($vendors as $v): ?>
                        <option value="<?= (int) $v['id'] ?>"><?= esc($v['vendor_code'] . ' - ' . $v['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Akun Beban / Aset (COA Debit)</label>
                <select name="expense_coa_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">-- Default Beban Operasional --</option>
                    <?php foreach ($coas as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= esc($c['code'] . ' - ' . $c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Tgl Invoice</label>
                    <input type="date" name="bill_date" value="<?= esc($businessDate) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Jatuh Tempo</label>
                    <input type="date" name="due_date" value="<?= esc(date('Y-m-d', strtotime($businessDate . ' +30 days'))) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Nominal Tagihan (Rp) *</label>
                <input type="number" name="total_amount" required min="1" step="0.01" placeholder="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Keterangan</label>
                <textarea name="description" rows="2" placeholder="Pembelian bahan kitchen / sparepart AC..." class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">
                <i class="fa-solid fa-save mr-1"></i> Simpan & Post Jurnal AP
            </button>
        </form>
    </div>

    <!-- Daftar AP Invoices -->
    <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">Daftar Tagihan Pembelian (Accounts Payable)</h3>
            <a href="<?= base_url('accounting/ap-aging') ?>" class="text-xs font-semibold text-indigo-600 hover:underline">AP Aging &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">No. Bill</th>
                        <th class="px-4 py-2.5">Vendor & COA</th>
                        <th class="px-4 py-2.5">Tgl / Tempo</th>
                        <th class="px-4 py-2.5 text-right">Total</th>
                        <th class="px-4 py-2.5 text-right">Terbayar</th>
                        <th class="px-4 py-2.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($bills)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada tagihan AP tercatat.</td></tr>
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
                                <div class="text-[11px] text-rose-500">JT: <?= esc($b['due_date']) ?></div>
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
</div>
<?= $this->endSection() ?>
