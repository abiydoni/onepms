<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-boxes-stacked mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Tambah Master Barang</h3>
        <form method="post" action="<?= base_url('accounting/item-master/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <?= csrf_field() ?>
            <input type="text" name="name" required placeholder="Nama Barang *" class="sm:col-span-2 px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="category" value="Supplies" placeholder="Kategori" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="unit" value="pcs" placeholder="Satuan" class="px-3 py-2 rounded-lg border border-slate-300">
            <select name="store_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Gudang Default --</option>
                <?php foreach ($stores as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?>
            </select>
            <input type="number" step="0.01" name="current_stock" value="0" placeholder="Stok Awal" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" name="unit_cost" value="0" placeholder="Harga Satuan (Rp)" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Simpan Barang</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3">Kode &amp; Nama Barang</th><th class="px-4 py-3">Gudang / Kategori</th><th class="px-4 py-3 text-center">Stok</th><th class="px-4 py-3 text-right">Harga Satuan</th><th class="px-4 py-3 text-right">Nilai Stok</th><th class="px-4 py-3 text-right">Kartu Stok</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada master barang.</td></tr>
                <?php else: foreach ($items as $i): ?>
                    <tr>
                        <td class="px-4 py-3"><div class="font-bold text-slate-900"><?= esc($i['name']) ?></div><div class="text-[11px] font-mono text-blue-600"><?= esc($i['item_code']) ?></div></td>
                        <td class="px-4 py-3"><?= esc($i['store_name'] ?: '-') ?> · <span class="text-slate-400"><?= esc($i['category']) ?></span></td>
                        <td class="px-4 py-3 text-center font-bold <?= (float) $i['current_stock'] <= (float) $i['min_stock'] ? 'text-rose-600' : 'text-emerald-700' ?>"><?= number_format((float) $i['current_stock'], 2) ?> <?= esc($i['unit']) ?></td>
                        <td class="px-4 py-3 text-right">Rp <?= number_format((float) $i['unit_cost'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right font-bold">Rp <?= number_format((float) $i['current_stock'] * (float) $i['unit_cost'], 0, ',', '.') ?></td>
                        <td class="px-4 py-3 text-right"><a href="<?= base_url('accounting/stock-card?item_id=' . $i['id']) ?>" class="px-2 py-1 rounded bg-slate-100 text-slate-700 font-semibold">Kartu Stok</a></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
