<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-table-list mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between text-xs">
        <form method="get" action="<?= base_url('accounting/stock-card') ?>" class="flex items-center gap-2">
            <select name="item_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-semibold">
                <option value="0"><?= pms_t('Semua Barang', 'All Items') ?></option>
                <?php foreach ($items as $i): ?><option value="<?= (int) $i['id'] ?>" <?= (int) $i['id'] === $itemId ? 'selected' : '' ?>>[<?= esc($i['item_code']) ?>] <?= esc($i['name']) ?></option><?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3"><?= pms_t('Tanggal', 'Date') ?></th><th class="px-4 py-3">Ref</th><th class="px-4 py-3"><?= pms_t('Barang', 'Item') ?></th><th class="px-4 py-3 text-center"><?= pms_t('Tipe', 'Type') ?></th><th class="px-4 py-3 text-right">Qty</th><th class="px-4 py-3 text-right"><?= pms_t('Saldo Akhir', 'Ending Stock') ?></th><th class="px-4 py-3"><?= pms_t('Catatan', 'Notes') ?></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($movements)): ?>
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada pergerakan stok.', 'No stock movements yet.') ?></td></tr>
                <?php else: foreach ($movements as $m): ?>
                    <tr>
                        <td class="px-4 py-2.5 font-mono text-[11px]"><?= esc($m['movement_date']) ?></td>
                        <td class="px-4 py-2.5 font-mono font-bold text-blue-600"><?= esc($m['reference_no'] ?: '-') ?></td>
                        <td class="px-4 py-2.5 font-semibold"><?= esc($m['item_name']) ?></td>
                        <td class="px-4 py-2.5 text-center"><span class="px-2 py-0.5 rounded font-bold text-[10px] <?= $m['movement_type'] === 'IN' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>"><?= esc($m['movement_type']) ?></span></td>
                        <td class="px-4 py-2.5 text-right font-bold"><?= number_format((float) $m['qty'], 2) ?> <?= esc($m['unit']) ?></td>
                        <td class="px-4 py-2.5 text-right font-mono font-bold"><?= number_format((float) $m['stock_after'], 2) ?></td>
                        <td class="px-4 py-2.5 text-slate-500"><?= esc($m['notes'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
