<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-dolly mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Buat Permintaan Barang (Store Requisition)</h3>
        <form method="post" action="<?= base_url('accounting/requisition/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="department_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Departemen --</option>
                <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"><?= esc($d['name']) ?></option><?php endforeach; ?>
            </select>
            <select name="store_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Gudang --</option>
                <?php foreach ($stores as $s): ?><option value="<?= (int) $s['id'] ?>"><?= esc($s['name']) ?></option><?php endforeach; ?>
            </select>
            <select name="item_id" required class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Barang * --</option>
                <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>">[<?= esc($i['item_code']) ?>] <?= esc($i['name']) ?> (stok: <?= esc($i['current_stock']) ?>)</option><?php endforeach; ?>
            </select>
            <input type="number" step="0.01" min="0.01" name="qty" value="1" required placeholder="Qty" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Ajukan</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3">No. Req &amp; Tanggal</th><th class="px-4 py-3">Departemen / Gudang</th><th class="px-4 py-3">Barang</th><th class="px-4 py-3 text-center">Qty</th><th class="px-4 py-3 text-center">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($reqs)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada permintaan barang gudang.</td></tr>
                <?php else: foreach ($reqs as $r): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($r['req_no']) ?><div class="text-[10px] text-slate-400 font-normal"><?= esc($r['req_date']) ?></div></td>
                        <td class="px-4 py-3"><?= esc($r['dept_name'] ?: '-') ?><div class="text-[10px] text-slate-400"><?= esc($r['store_name'] ?: '-') ?></div></td>
                        <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($r['item_name']) ?></td>
                        <td class="px-4 py-3 text-center font-bold"><?= number_format((float) $r['qty'], 2) ?> <?= esc($r['unit']) ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $r['status'] === 'ISSUED' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>"><?= esc($r['status']) ?></span></td>
                        <td class="px-4 py-3 text-right">
                            <?php if ($r['status'] === 'PENDING'): ?>
                                <form method="post" action="<?= base_url('accounting/requisition/update/' . $r['id']) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="status" value="ISSUED"><button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white font-semibold">Keluarkan Stok</button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
