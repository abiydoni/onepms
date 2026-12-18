<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-warehouse mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Tambah Gudang / Store</h3>
        <form method="post" action="<?= base_url('accounting/store-list/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 text-xs">
            <?= csrf_field() ?>
            <input type="text" name="code" placeholder="Kode (Auto)" class="px-3 py-2 rounded-lg border border-slate-300 uppercase">
            <input type="text" name="name" required placeholder="Nama Gudang *" class="lg:col-span-2 px-3 py-2 rounded-lg border border-slate-300">
            <select name="store_type" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="GENERAL">GENERAL</option><option value="FNB">FNB</option><option value="HOUSEKEEPING">HOUSEKEEPING</option><option value="ENGINEERING">ENGINEERING</option><option value="OFFICE">OFFICE</option>
            </select>
            <input type="text" name="pic_name" placeholder="PIC Gudang" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Simpan</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Nama Gudang</th><th class="px-4 py-3">Tipe</th><th class="px-4 py-3">PIC / Lokasi</th><th class="px-4 py-3 text-center">Jumlah Item</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($stores)): ?>
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada gudang terdaftar.</td></tr>
                <?php else: foreach ($stores as $s): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($s['code']) ?></td>
                        <td class="px-4 py-3 font-bold text-slate-900"><?= esc($s['name']) ?></td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-bold text-[10px]"><?= esc($s['store_type']) ?></span></td>
                        <td class="px-4 py-3 text-slate-600"><?= esc($s['pic_name'] ?: '-') ?> · <?= esc($s['location'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-center font-bold"><?= (int) $s['item_count'] ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
