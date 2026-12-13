<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-building mr-2"></i><?= ld('App.fnb_outlet_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="openCreateOutletModal()"
        class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= ld('App.fnb_add_outlet') ?>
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
                    <th class="py-2.5 px-3"><?= ld('App.fnb_outlet_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.type') ?> / <?= ld('App.branch') ?></th>
                    <th class="py-2.5 px-3">USALI Revenue &amp; Cash COA</th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_hours') ?></th>
                    <th class="py-2.5 px-3 text-center">Tables / Menus</th>
                    <th class="py-2.5 px-3 w-20"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-28"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($outlets)): ?>
                    <tr><td colspan="8" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($outlets as $o): ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 font-mono font-bold text-slate-700 whitespace-nowrap"><?= esc($o['code']) ?></td>
                        <td class="py-2.5 px-3">
                            <div class="font-bold text-slate-800"><?= esc($o['name']) ?></div>
                            <?php if (! empty($o['description'])): ?>
                                <div class="text-[10px] text-slate-400"><?= esc($o['description']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 text-[10px] font-bold uppercase"><?= esc(str_replace('_', ' ', $o['outlet_type'])) ?></span>
                            <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($o['branch_name'] ?: '—') ?></div>
                        </td>
                        <td class="py-2.5 px-3 text-[11px] font-mono">
                            <div>Food: <a href="<?= base_url('accounting/coa-list?q=' . urlencode((string) ($o['food_coa_code'] ?? ''))) ?>" class="text-pms-primary hover:underline font-bold"><?= esc($o['food_coa_code'] ?: '—') ?></a></div>
                            <div>Bev: <a href="<?= base_url('accounting/coa-list?q=' . urlencode((string) ($o['bev_coa_code'] ?? ''))) ?>" class="text-emerald-700 hover:underline font-bold"><?= esc($o['bev_coa_code'] ?: '—') ?></a> • Cash: <b><?= esc($o['cash_coa_code'] ?: '—') ?></b></div>
                        </td>
                        <td class="py-2.5 px-3 font-mono text-[11px] text-slate-600 whitespace-nowrap">
                            <?= ! empty($o['open_time']) ? substr((string) $o['open_time'], 0, 5) : '—' ?> – <?= ! empty($o['close_time']) ? substr((string) $o['close_time'], 0, 5) : '—' ?>
                        </td>
                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                            <a href="<?= base_url('fnb/pos-table?outlet_id=' . (int) $o['id']) ?>" class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] hover:bg-slate-200"><?= (int) $o['table_count'] ?> Tbl</a>
                            <a href="<?= base_url('fnb/menu-list?outlet_id=' . (int) $o['id']) ?>" class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px] hover:bg-indigo-100 ml-1"><?= (int) $o['menu_count'] ?> Mnu</a>
                        </td>
                        <td class="py-2.5 px-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= (int) $o['is_active'] === 1 ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                                <?= (int) $o['is_active'] === 1 ? ld('App.active') : ld('App.inactive') ?>
                            </span>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <button type="button" onclick='openEditOutletModal(<?= json_encode($o, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                    class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"><i class="cil-pencil"></i></button>
                            <form method="post" action="<?= base_url('fnb/outlet-list/delete/' . (int) $o['id']) ?>" class="inline"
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

<!-- Create / Edit Outlet Modal -->
<div id="modal-fnb-outlet" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="modal-outlet-title" class="font-black text-slate-800 text-sm"><?= ld('App.fnb_add_outlet') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-fnb-outlet')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-fnb-outlet" method="post" action="<?= base_url('fnb/outlet-list/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-3 gap-3">
                <div id="field-out-code">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> *</label>
                    <input type="text" name="code" id="out-code" required class="w-full px-3 py-2 border border-slate-200 rounded-xl uppercase font-mono">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_outlet_name') ?> *</label>
                    <input type="text" name="name" id="out-name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.type') ?></label>
                    <select name="outlet_type" id="out-type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="restaurant">Restaurant</option>
                        <option value="lounge">Lounge</option>
                        <option value="bar">Bar</option>
                        <option value="room_service">Room Service</option>
                        <option value="banquet">Banquet</option>
                        <option value="pool_bar">Pool Bar</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.branch') ?></label>
                    <select name="branch_id" id="out-branch" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— <?= ld('App.select') ?> —</option>
                        <?php foreach ($branches as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= esc($b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Food COA</label>
                    <select name="food_coa_id" id="out-fcoa" class="w-full px-2.5 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— Auto —</option>
                        <?php foreach ($revenue_coas as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= esc($c['code']) ?> — <?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Beverage COA</label>
                    <select name="bev_coa_id" id="out-bcoa" class="w-full px-2.5 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— Auto —</option>
                        <?php foreach ($revenue_coas as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= esc($c['code']) ?> — <?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Cash Outlet COA</label>
                    <select name="cash_coa_id" id="out-ccoa" class="w-full px-2.5 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— Auto (11011) —</option>
                        <?php foreach ($cash_coas as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= esc($c['code']) ?> — <?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_open_time') ?></label>
                    <input type="time" name="open_time" id="out-open" value="06:00" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_close_time') ?></label>
                    <input type="time" name="close_time" id="out-close" value="23:00" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <input type="text" name="description" id="out-desc" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <label id="field-out-active" class="hidden inline-flex items-center gap-2 font-semibold text-slate-600">
                <input type="checkbox" name="is_active" id="out-active" value="1" checked> <?= ld('App.active') ?>
            </label>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-fnb-outlet')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateOutletModal() {
    document.getElementById('modal-outlet-title').textContent = '<?= esc(ld('App.fnb_add_outlet'), 'js') ?>';
    document.getElementById('form-fnb-outlet').action = '<?= base_url('fnb/outlet-list/store') ?>';
    document.getElementById('field-out-code').classList.remove('hidden');
    document.getElementById('out-code').required = true;
    document.getElementById('field-out-active').classList.add('hidden');
    document.getElementById('out-code').value = '';
    document.getElementById('out-name').value = '';
    document.getElementById('out-type').value = 'restaurant';
    document.getElementById('out-fcoa').value = '';
    document.getElementById('out-bcoa').value = '';
    document.getElementById('out-ccoa').value = '';
    document.getElementById('out-desc').value = '';
    pmsOpenModal('modal-fnb-outlet');
}
function openEditOutletModal(o) {
    document.getElementById('modal-outlet-title').textContent = '<?= esc(ld('App.edit'), 'js') ?> — ' + o.code;
    document.getElementById('form-fnb-outlet').action = '<?= base_url('fnb/outlet-list/update') ?>/' + o.id;
    document.getElementById('field-out-code').classList.add('hidden');
    document.getElementById('out-code').required = false;
    document.getElementById('field-out-active').classList.remove('hidden');
    document.getElementById('out-name').value = o.name || '';
    document.getElementById('out-type').value = o.outlet_type || 'restaurant';
    document.getElementById('out-branch').value = o.branch_id || '';
    document.getElementById('out-fcoa').value = o.food_coa_id || '';
    document.getElementById('out-bcoa').value = o.bev_coa_id || '';
    document.getElementById('out-ccoa').value = o.cash_coa_id || '';
    document.getElementById('out-open').value = o.open_time ? o.open_time.substring(0,5) : '';
    document.getElementById('out-close').value = o.close_time ? o.close_time.substring(0,5) : '';
    document.getElementById('out-desc').value = o.description || '';
    document.getElementById('out-active').checked = parseInt(o.is_active || 0, 10) === 1;
    pmsOpenModal('modal-fnb-outlet');
}
</script>

<?= $this->endSection() ?>
