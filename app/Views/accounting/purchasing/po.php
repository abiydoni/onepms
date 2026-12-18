<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-cart-shopping mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Buat Pesanan Pembelian (PO)</h3>
        <form method="post" action="<?= base_url('accounting/purchase-order/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="vendor_id" required class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Vendor * --</option>
                <?php foreach ($vendors as $v): ?><option value="<?= (int) $v['id'] ?>"><?= esc($v['name']) ?></option><?php endforeach; ?>
            </select>
            <select name="pr_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Dari PR (Opsional) --</option>
                <?php foreach ($openPrs as $pr): ?><option value="<?= (int) $pr['id'] ?>">[<?= esc($pr['pr_no']) ?>] <?= esc($pr['item_name']) ?></option><?php endforeach; ?>
            </select>
            <input type="text" name="description" placeholder="Deskripsi Barang *" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" step="0.01" min="0.01" name="qty" value="1" placeholder="Qty" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" name="unit_price" value="0" placeholder="Harga Satuan (Rp)" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Buat PO</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3">No. PO &amp; Tanggal</th><th class="px-4 py-3">Vendor / Ref PR</th><th class="px-4 py-3">Deskripsi</th><th class="px-4 py-3 text-center">Qty</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3 text-center">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($pos)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada Purchase Order.</td></tr>
                <?php else: foreach ($pos as $po): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($po['po_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($po['po_date']) ?></div></td>
                        <td class="px-4 py-3 font-semibold"><?= esc($po['vendor_name'] ?: '-') ?><div class="text-[10px] text-slate-400"><?= $po['pr_no'] ? 'PR: ' . esc($po['pr_no']) : 'Direct PO' ?></div></td>
                        <td class="px-4 py-3"><?= esc($po['description']) ?></td>
                        <td class="px-4 py-3 text-center font-bold"><?= number_format((float) $po['qty'], 2) ?></td>
                        <td class="px-4 py-3 text-right font-bold">Rp <?= number_format((float) $po['total_amount'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $po['status'] === 'RECEIVED' ? 'bg-emerald-100 text-emerald-700' : ($po['status'] === 'APPROVED' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-800') ?>"><?= esc($po['status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
