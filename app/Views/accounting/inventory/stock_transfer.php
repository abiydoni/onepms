<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-right-left mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="post" action="<?= base_url('accounting/stock-transfer/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="item_id" required class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Barang * --</option>
                <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>"><?= esc($i['name']) ?></option><?php endforeach; ?>
            </select>
            <select name="from_store_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Dari Gudang --</option>
                <?php foreach ($stores as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?>
            </select>
            <select name="to_store_id" required class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Ke Gudang Tujuan * --</option>
                <?php foreach ($stores as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?>
            </select>
            <input type="number" step="0.01" min="0.01" name="qty" value="1" required placeholder="Qty" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><i class="fa-solid fa-right-left mr-1"></i>Transfer</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Barang</th><th class="px-4 py-3">Dari &rarr; Ke Gudang</th><th class="px-4 py-3 text-right">Qty</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($transfers)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada riwayat transfer stok.</td></tr>
                <?php else: foreach ($transfers as $t): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono text-[11px]"><?= esc($t['movement_date']) ?></td>
                        <td class="px-4 py-3 font-bold"><?= esc($t['item_name']) ?></td>
                        <td class="px-4 py-3"><?= esc($t['from_store'] ?: '-') ?> &rarr; <strong><?= esc($t['to_store'] ?: '-') ?></strong></td>
                        <td class="px-4 py-3 text-right font-bold"><?= number_format((float) $t['qty'], 2) ?> <?= esc($t['unit']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
