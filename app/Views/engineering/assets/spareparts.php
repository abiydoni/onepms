<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-gears mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h3 class="text-xs font-bold text-slate-800 uppercase">Tambah Item Sparepart Baru</h3>
            <div class="flex items-center gap-2 text-xs">
                <a href="<?= base_url('accounting/purchase-request') ?>" class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold"><i class="fa-solid fa-cart-plus mr-1"></i>Buat PR Pembelian</a>
                <a href="<?= base_url('accounting/vendor-list') ?>" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold"><i class="fa-solid fa-truck-field mr-1"></i>Daftar Vendor</a>
            </div>
        </div>
        <form method="post" action="<?= base_url('engineering/sparepart-stock/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <?= csrf_field() ?>
            <input type="text" name="name" required placeholder="Nama Sparepart (mis. Lampu LED 12W)" class="sm:col-span-2 px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="category" placeholder="Kategori (Electrical/Plumbing)" value="Electrical" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="unit" value="pcs" placeholder="Satuan" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" step="0.01" name="current_stock" value="10" placeholder="Stok Awal" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" step="0.01" name="min_stock" value="5" placeholder="Min. Stok" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" name="unit_cost" value="0" placeholder="Harga Satuan (Rp)" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Simpan Sparepart</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Kode &amp; Sparepart</th>
                        <th class="px-4 py-3 text-center">Stok / Min</th>
                        <th class="px-4 py-3 text-right">Harga Satuan</th>
                        <th class="px-4 py-3 text-right">Mutasi Stok (IN / OUT ke Work Order)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($parts)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada data sparepart.</td></tr>
                    <?php else: foreach ($parts as $p):
                        $low = (float) $p['current_stock'] <= (float) $p['min_stock'];
                    ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($p['name']) ?></div>
                                <div class="text-[11px] font-mono text-slate-400"><?= esc($p['part_code']) ?> &bull; <?= esc($p['category']) ?></div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full font-bold <?= $low ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' ?>">
                                    <?= number_format((float) $p['current_stock'], 0) ?> <?= esc($p['unit']) ?>
                                </span>
                                <div class="text-[10px] text-slate-400 mt-0.5">Min: <?= number_format((float) $p['min_stock'], 0) ?></div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">Rp <?= number_format((float) $p['unit_cost'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url('engineering/sparepart-stock/update/' . $p['id']) ?>" class="inline-flex flex-wrap items-center justify-end gap-1">
                                    <?= csrf_field() ?>
                                    <select name="movement_type" class="px-2 py-1 rounded border border-slate-300 text-[11px] bg-white">
                                        <option value="OUT">OUT (Pakai)</option>
                                        <option value="IN">IN (Masuk)</option>
                                    </select>
                                    <input type="number" step="1" min="1" name="qty" value="1" class="w-14 px-2 py-1 rounded border border-slate-300 text-center">
                                    <select name="wo_id" class="px-2 py-1 rounded border border-slate-300 text-[11px] bg-white max-w-[150px]">
                                        <option value="">-- WO (Opsional) --</option>
                                        <?php foreach ($openWos as $wo): ?><option value="<?= (int) $wo['id'] ?>"><?= esc($wo['wo_no']) ?></option><?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-white font-semibold">Proses</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Riwayat Mutasi -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800">Riwayat Mutasi Sparepart Terbaru</div>
        <div class="divide-y divide-slate-100 text-xs">
            <?php if (empty($movements)): ?>
                <div class="p-6 text-center text-slate-400">Belum ada mutasi stok.</div>
            <?php else: foreach ($movements as $m): ?>
                <div class="px-4 py-2.5 flex items-center justify-between">
                    <div>
                        <span class="px-1.5 py-0.5 rounded font-bold text-[10px] mr-1.5 <?= $m['movement_type'] === 'IN' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>"><?= esc($m['movement_type']) ?></span>
                        <strong><?= esc($m['part_name']) ?></strong> (<?= number_format((float) $m['qty'], 0) ?> <?= esc($m['unit']) ?>)
                        <?php if ($m['wo_no']): ?><span class="ml-1.5 font-mono text-blue-600 font-bold">WO: <?= esc($m['wo_no']) ?></span><?php endif; ?>
                    </div>
                    <span class="text-[11px] text-slate-400 font-mono"><?= esc($m['created_at']) ?></span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
