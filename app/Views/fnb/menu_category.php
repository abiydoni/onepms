<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-tags mr-2"></i><?= ld('App.fnb_category_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="openCreateCatModal()"
        class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= ld('App.fnb_add_category') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span>
</div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span>
</div>
<?php endif; ?>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3"><?= ld('App.code') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_category_name') ?></th>
                    <th class="py-2.5 px-3 w-28"><?= ld('App.type') ?></th>
                    <th class="py-2.5 px-3">Default Revenue COA</th>
                    <th class="py-2.5 px-3 text-center w-24">Menus</th>
                    <th class="py-2.5 px-3 text-center w-20">Sort</th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-28"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($categories)): ?>
                    <tr><td colspan="8" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($categories as $c): ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 font-mono font-bold text-slate-700"><?= esc($c['code']) ?></td>
                        <td class="py-2.5 px-3 font-bold text-slate-800"><?= esc($c['name']) ?></td>
                        <td class="py-2.5 px-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $c['item_type'] === 'food' ? 'bg-orange-100 text-orange-700' : ($c['item_type'] === 'beverage' ? 'bg-sky-100 text-sky-700' : 'bg-slate-100 text-slate-600') ?>">
                                <?= esc($c['item_type']) ?>
                            </span>
                        </td>
                        <td class="py-2.5 px-3 text-[11px] font-mono">
                            <?php if (! empty($c['coa_code'])): ?>
                                <a href="<?= base_url('accounting/coa-list?q=' . urlencode((string) $c['coa_code'])) ?>" class="text-pms-primary hover:underline font-bold"><?= esc($c['coa_code']) ?></a>
                                <span class="text-slate-500 font-sans ml-1"><?= esc($c['coa_name'] ?? '') ?></span>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 text-center">
                            <a href="<?= base_url('fnb/menu-list?category_id=' . (int) $c['id']) ?>" class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] hover:bg-slate-200">
                                <?= (int) $c['menu_count'] ?>
                            </a>
                        </td>
                        <td class="py-2.5 px-3 text-center font-mono text-slate-500"><?= (int) $c['sort_order'] ?></td>
                        <td class="py-2.5 px-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= (int) $c['is_active'] === 1 ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                                <?= (int) $c['is_active'] === 1 ? ld('App.active') : ld('App.inactive') ?>
                            </span>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <button type="button" onclick='openEditCatModal(<?= json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                    class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"><i class="cil-pencil"></i></button>
                            <form method="post" action="<?= base_url('fnb/menu-category/delete/' . (int) $c['id']) ?>" class="inline"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete'), 'js') ?>', icon: 'warning', confirmText: '<?= esc(ld('App.delete'), 'js') ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit" class="p-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50"><i class="cil-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Category Modal -->
<div id="modal-fnb-cat" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="modal-cat-title" class="font-black text-slate-800 text-sm"><?= ld('App.fnb_add_category') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-fnb-cat')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-fnb-cat" method="post" action="<?= base_url('fnb/menu-category/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-3 gap-3">
                <div id="field-cat-code">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> *</label>
                    <input type="text" name="code" id="cat-code" required class="w-full px-3 py-2 border border-slate-200 rounded-xl uppercase font-mono">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_category_name') ?> *</label>
                    <input type="text" name="name" id="cat-name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.type') ?></label>
                    <select name="item_type" id="cat-type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="food">Food</option>
                        <option value="beverage">Beverage</option>
                        <option value="other">Other F&amp;B</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Sort Order</label>
                    <input type="number" name="sort_order" id="cat-sort" value="1" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Default USALI Revenue COA</label>
                <select name="coa_id" id="cat-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="">— Auto —</option>
                    <?php foreach ($revenue_coas as $coa): ?>
                        <option value="<?= (int) $coa['id'] ?>"><?= esc($coa['code']) ?> — <?= esc($coa['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <label id="field-cat-active" class="hidden inline-flex items-center gap-2 font-semibold text-slate-600">
                <input type="checkbox" name="is_active" id="cat-active" value="1" checked> <?= ld('App.active') ?>
            </label>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-fnb-cat')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateCatModal() {
    document.getElementById('modal-cat-title').textContent = '<?= esc(ld('App.fnb_add_category'), 'js') ?>';
    document.getElementById('form-fnb-cat').action = '<?= base_url('fnb/menu-category/store') ?>';
    document.getElementById('field-cat-code').classList.remove('hidden');
    document.getElementById('cat-code').required = true;
    document.getElementById('field-cat-active').classList.add('hidden');
    document.getElementById('cat-code').value = '';
    document.getElementById('cat-name').value = '';
    document.getElementById('cat-type').value = 'food';
    document.getElementById('cat-sort').value = 1;
    document.getElementById('cat-coa').value = '';
    pmsOpenModal('modal-fnb-cat');
}
function openEditCatModal(c) {
    document.getElementById('modal-cat-title').textContent = '<?= esc(ld('App.edit'), 'js') ?> — ' + c.code;
    document.getElementById('form-fnb-cat').action = '<?= base_url('fnb/menu-category/update') ?>/' + c.id;
    document.getElementById('field-cat-code').classList.add('hidden');
    document.getElementById('cat-code').required = false;
    document.getElementById('field-cat-active').classList.remove('hidden');
    document.getElementById('cat-name').value = c.name || '';
    document.getElementById('cat-type').value = c.item_type || 'food';
    document.getElementById('cat-sort').value = c.sort_order || 0;
    document.getElementById('cat-coa').value = c.coa_id || '';
    document.getElementById('cat-active').checked = parseInt(c.is_active || 0, 10) === 1;
    pmsOpenModal('modal-fnb-cat');
}
</script>

<?= $this->endSection() ?>
