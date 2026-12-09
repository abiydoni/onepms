<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.floor_wing_setup') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-layers mr-2"></i> <?= ld('App.floor_wing_setup') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/room-master') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-door"></i> <?= ld('App.room_master_list') ?>
        </a>
        <a href="<?= base_url('setup/room-statuses') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-tags"></i> <?= ld('App.room_status_short') ?>
        </a>
        <button type="button" onclick="openFloorModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_floor_wing') ?>
        </button>
    </div>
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

<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-12 text-center"><?= ld('App.order_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.code_and_name') ?></th>
                    <th class="py-2.5 px-3 w-28"><?= ld('App.floor_number') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.wing_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.branch') ?></th>
                    <th class="py-2.5 px-3 text-center w-24"><?= ld('App.rooms_col') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($floors)): ?>
                <tr>
                    <td colspan="8" class="text-center py-10 text-slate-400">
                        <i class="cil-layers text-3xl block mb-1"></i>
                        <?= ld('App.no_floors_wings') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($floors as $fl): ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400"><?= (int) $fl['sort_order'] ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($fl['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($fl['name']) ?></span>
                        </div>
                        <?php if (! empty($fl['description'])): ?>
                            <div class="text-[11px] text-slate-400 mt-0.5"><?= esc($fl['description']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 font-mono font-bold text-slate-700"><?= esc($fl['floor_number']) ?></td>
                    <td class="py-2.5 px-3 text-slate-600"><?= esc($fl['wing_name'] ?: '—') ?></td>
                    <td class="py-2.5 px-3">
                        <?php if (! empty($fl['branch_code'])): ?>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-bold"><?= esc($fl['branch_code']) ?></span>
                        <?php else: ?>
                            <span class="text-slate-400 text-[11px]"><?= ld('App.all_branches') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-center">
                        <span class="px-2 py-0.5 rounded-md <?= (int) $fl['room_count'] > 0 ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-400' ?> font-bold text-[10px]">
                            <?= (int) $fl['room_count'] ?> <?= ld('App.rooms_unit') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $fl['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $fl['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $fl['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openFloorModal(<?= htmlspecialchars(json_encode($fl), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/floors-wings/toggle/' . $fl['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_floor'), 'js') ?>', html: '<b><?= esc($fl['name'], 'js') ?></b> &rarr; <b><?= esc($fl['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $fl['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $fl['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($fl['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $fl['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/floors-wings/delete/' . $fl['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_floor'), 'js') ?>', html: '<b><?= esc($fl['code'] . ' — ' . $fl['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-100 hover:text-rose-700 transition-colors"
                                        title="<?= esc(ld('App.delete')) ?>">
                                    <i class="cil-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal: Add / Edit Floor & Wing -->
<div id="modal-floor" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="fl-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-layers mr-1.5"></i><?= ld('App.add_floor_wing') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-floor')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="fl-form" method="post" action="<?= base_url('setup/floors-wings/store') ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="fl-code" required placeholder="FL-4"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.floor_number') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="floor_number" id="fl-num" required placeholder="4"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.wing_name') ?></label>
                    <input type="text" name="wing_name" id="fl-wing" placeholder="Main Wing / Tower B"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.branch') ?></label>
                    <select name="branch_id" id="fl-branch" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.all_branches') ?></option>
                        <?php foreach ($branches ?? [] as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= esc($b['code'] . ' — ' . $b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.floor_display_name') ?> <span class="text-rose-500">*</span></label>
                <input type="text" name="name" id="fl-name" required placeholder="Lantai 4 — Main Wing"
                       class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label>
                    <input type="number" name="sort_order" id="fl-sort" min="0" value="1"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="fl-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="fl-desc" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-floor')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90 flex items-center gap-1.5">
                    <i class="cil-check"></i> <?= ld('App.save') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openFloorModal(fl) {
    var form = document.getElementById('fl-form');
    if (!form) return;
    form.reset();

    if (fl && fl.id) {
        form.action = '<?= base_url('setup/floors-wings/update') ?>/' + fl.id;
        document.getElementById('fl-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_floor_wing'), 'js') ?>';
        document.getElementById('fl-code').value   = fl.code || '';
        document.getElementById('fl-num').value    = fl.floor_number || '';
        document.getElementById('fl-wing').value   = fl.wing_name || '';
        document.getElementById('fl-branch').value = fl.branch_id || '';
        document.getElementById('fl-name').value   = fl.name || '';
        document.getElementById('fl-sort').value   = fl.sort_order || 0;
        document.getElementById('fl-active').value = parseInt(fl.is_active) === 1 ? '1' : '0';
        document.getElementById('fl-desc').value   = fl.description || '';
    } else {
        form.action = '<?= base_url('setup/floors-wings/store') ?>';
        document.getElementById('fl-modal-title').innerHTML = '<i class="cil-layers mr-1.5"></i><?= esc(ld('App.add_floor_wing'), 'js') ?>';
        document.getElementById('fl-sort').value   = 1;
        document.getElementById('fl-active').value = '1';
    }

    pmsOpenModal('modal-floor');
}

(function() {
    var m = document.getElementById('modal-floor');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-floor'); };
})();
</script>
<?= $this->endSection() ?>
