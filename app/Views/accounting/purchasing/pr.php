<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-file-pen mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Buat Permintaan Pembelian (PR)</h3>
        <form method="post" action="<?= base_url('accounting/purchase-request/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="department_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Departemen --</option>
                <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= esc($d['name']) ?></option><?php endforeach; ?>
            </select>
            <select name="item_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Master Barang (Opsional) --</option>
                <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>"><?= esc($i['name']) ?></option><?php endforeach; ?>
            </select>
            <input type="text" name="item_name" placeholder="Atau Nama Barang Manual" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" step="0.01" min="0.01" name="qty" value="1" placeholder="Qty" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" name="est_unit_cost" value="0" placeholder="Est. Harga Satuan" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Buat PR</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3">No. PR &amp; Tanggal</th><th class="px-4 py-3">Departemen</th><th class="px-4 py-3">Barang</th><th class="px-4 py-3 text-center">Qty</th><th class="px-4 py-3 text-right">Estimasi Total</th><th class="px-4 py-3 text-center">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($prs)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada Purchase Request.</td></tr>
                <?php else: foreach ($prs as $p): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($p['pr_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($p['pr_date']) ?></div></td>
                        <td class="px-4 py-3"><?= esc($p['dept_name'] ?: '-') ?></td>
                        <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($p['item_name']) ?></td>
                        <td class="px-4 py-3 text-center font-bold"><?= number_format((float) $p['qty'], 2) ?> <?= esc($p['unit']) ?></td>
                        <td class="px-4 py-3 text-right font-bold">Rp <?= number_format((float) $p['est_total'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $p['status'] === 'CONVERTED_PO' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>"><?= esc($p['status']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
