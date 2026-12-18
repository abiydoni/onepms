<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-truck-ramp-box mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Terima Barang dari PO yang Disetujui</h3>
        <form method="post" action="<?= base_url('accounting/receiving/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="po_id" required class="lg:col-span-2 px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih PO Approved * --</option>
                <?php foreach ($approvedPos as $po): ?>
                    <option value="<?= (int) $po['id'] ?>">[<?= esc($po['po_no']) ?>] <?= esc($po['vendor_name']) ?> — <?= esc($po['description']) ?> (Qty: <?= esc($po['qty']) ?>)</option>
                <?php endforeach; ?>
            </select>
            <select name="store_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Gudang Penerima --</option>
                <?php foreach ($stores as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?>
            </select>
            <input type="text" name="delivery_note" placeholder="No. Surat Jalan" class="px-3 py-2 rounded-lg border border-slate-300">
            <div class="flex items-center gap-2">
                <label class="inline-flex items-center gap-1 text-[11px] font-semibold"><input type="checkbox" name="auto_ap" value="1" checked>+ AP Bill</label>
                <button type="submit" class="flex-1 px-3 py-2 rounded-lg bg-emerald-600 text-white font-semibold">Terima</button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3">No. Receiving</th><th class="px-4 py-3">PO / Vendor</th><th class="px-4 py-3">Gudang / SJ</th><th class="px-4 py-3 text-center">Qty</th><th class="px-4 py-3 text-right">Total Nilai</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($receivings)): ?>
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada penerimaan barang.</td></tr>
                <?php else: foreach ($receivings as $r): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-emerald-700"><?= esc($r['rcv_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($r['rcv_date']) ?></div></td>
                        <td class="px-4 py-3 font-semibold"><?= esc($r['po_no'] ?: '-') ?> · <?= esc($r['vendor_name'] ?: '-') ?></td>
                        <td class="px-4 py-3"><?= esc($r['store_name'] ?: '-') ?> · SJ: <?= esc($r['delivery_note'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-center font-bold"><?= number_format((float) $r['qty_received'], 2) ?></td>
                        <td class="px-4 py-3 text-right font-bold">Rp <?= number_format((float) $r['total_amount'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
