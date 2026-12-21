<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-clipboard-list mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800"><?= pms_t('Input Stock Opname Fisik', 'Physical Stock Opname Entry') ?></div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-2.5"><?= pms_t('Barang', 'Item') ?></th><th class="px-4 py-2.5"><?= pms_t('Gudang', 'Store') ?></th><th class="px-4 py-2.5 text-center"><?= pms_t('Stok Sistem', 'System Stock') ?></th><th class="px-4 py-2.5 text-right"><?= pms_t('Stok Fisik Aktual', 'Actual Physical Stock') ?></th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($items)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada item di Master Barang.', 'No items in Item Master yet.') ?></td></tr>
                <?php else: foreach ($items as $i): ?>
                    <tr>
                        <td class="px-4 py-3 font-bold text-slate-900"><?= esc($i['name']) ?> <span class="font-mono text-slate-400 text-[11px]">(<?= esc($i['item_code']) ?>)</span></td>
                        <td class="px-4 py-3 text-slate-600"><?= esc($i['store_name'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-center font-bold"><?= number_format((float) $i['current_stock'], 2) ?> <?= esc($i['unit']) ?></td>
                        <td class="px-4 py-3 text-right">
                            <form method="post" action="<?= base_url('accounting/stock-opname/store') ?>" class="inline-flex items-center gap-1.5">
                                <?= csrf_field() ?>
                                <input type="hidden" name="item_id" value="<?= (int) $i['id'] ?>">
                                <input type="number" step="0.01" min="0" name="actual_stock" value="<?= esc($i['current_stock']) ?>" class="w-24 px-2 py-1 rounded border border-slate-300 text-right">
                                <input type="text" name="notes" placeholder="<?= esc(pms_t('Catatan', 'Notes')) ?>" class="w-32 px-2 py-1 rounded border border-slate-300">
                                <button type="submit" class="px-2.5 py-1 rounded bg-blue-600 text-white font-semibold"><?= pms_t('Sesuaikan', 'Adjust') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
