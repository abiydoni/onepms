<?= $this->extend('layouts/main') ?>

<?php
    $colorMap = [
        'blue'    => 'bg-blue-50 text-blue-700 border-blue-200',
        'sky'     => 'bg-sky-50 text-sky-700 border-sky-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'orange'  => 'bg-orange-50 text-orange-700 border-orange-200',
        'amber'   => 'bg-amber-50 text-amber-700 border-amber-200',
        'indigo'  => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'cyan'    => 'bg-cyan-50 text-cyan-700 border-cyan-200',
        'red'     => 'bg-rose-50 text-rose-700 border-rose-200',
        'purple'  => 'bg-purple-50 text-purple-700 border-purple-200',
        'slate'   => 'bg-slate-100 text-slate-600 border-slate-200',
    ];
?>

<?= $this->section('title') ?><?= ld('App.room_status_master') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-tags mr-2"></i> <?= ld('App.room_status_master') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/room-master') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-door"></i> <?= ld('App.room_master_list') ?>
        </a>
        <a href="<?= base_url('setup/floors-wings') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-layers"></i> <?= ld('App.floor_wing_short') ?>
        </a>
        <button type="button" onclick="openStatusModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_room_status') ?>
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
                    <th class="py-2.5 px-3 w-28"><?= ld('App.sellable_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.description') ?></th>
                    <th class="py-2.5 px-3 text-center w-24"><?= ld('App.rooms_col') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($statuses)): ?>
                <tr>
                    <td colspan="7" class="text-center py-10 text-slate-400">
                        <i class="cil-tags text-3xl block mb-1"></i>
                        <?= ld('App.no_room_statuses') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($statuses as $st): ?>
                <?php $cClass = $colorMap[$st['color'] ?? 'slate'] ?? 'bg-slate-100 text-slate-600 border-slate-200'; ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400"><?= (int) ($st['sort_order'] ?? 0) ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-md border font-mono font-bold text-[10px] <?= $cClass ?>">
                                <?= esc($st['code']) ?>
                            </span>
                            <span class="font-bold text-slate-800"><?= esc($st['name']) ?></span>
                        </div>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if (! empty($st['is_sellable'])): ?>
                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold"><?= ld('App.sellable_yes') ?></span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[10px] font-bold"><?= ld('App.sellable_no') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-slate-500 max-w-md"><?= esc($st['description'] ?: '—') ?></td>
                    <td class="py-2.5 px-3 text-center">
                        <span class="px-2 py-0.5 rounded-md <?= (int) $st['room_count'] > 0 ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-400' ?> font-bold text-[10px]">
                            <?= (int) $st['room_count'] ?> <?= ld('App.rooms_unit') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php $isAct = (int) ($st['is_active'] ?? 1) === 1; ?>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $isAct ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $isAct ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $isAct ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openStatusModal(<?= htmlspecialchars(json_encode($st), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/room-statuses/toggle/' . $st['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_room_status'), 'js') ?>', html: '<b><?= esc($st['code'] . ' — ' . $st['name'], 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $isAct ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $isAct ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($isAct ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $isAct ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/room-statuses/delete/' . $st['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_room_status'), 'js') ?>', html: '<b><?= esc($st['code'] . ' — ' . $st['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Room Status -->
<div id="modal-status" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="st-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-tags mr-1.5"></i><?= ld('App.add_room_status') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-status')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="st-form" method="post" action="<?= base_url('setup/room-statuses/store') ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status_code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="st-code" required maxlength="10" placeholder="VR"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="st-name" required placeholder="Vacant Ready"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.badge_color') ?></label>
                    <select name="color" id="st-color" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach (array_keys($colorMap) as $c): ?>
                            <option value="<?= $c ?>"><?= ucfirst($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label>
                    <input type="number" name="sort_order" id="st-sort" min="0" value="1"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="st-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                <input type="checkbox" name="is_sellable" id="st-sellable" value="1" class="w-4 h-4 rounded accent-emerald-600">
                <span><?= ld('App.is_sellable_desc') ?></span>
            </label>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="st-desc" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-status')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
function openStatusModal(st) {
    var form = document.getElementById('st-form');
    if (!form) return;
    form.reset();

    if (st && st.id) {
        form.action = '<?= base_url('setup/room-statuses/update') ?>/' + st.id;
        document.getElementById('st-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_room_status'), 'js') ?>';
        document.getElementById('st-code').value       = st.code || '';
        document.getElementById('st-name').value       = st.name || '';
        document.getElementById('st-color').value      = st.color || 'blue';
        document.getElementById('st-sort').value       = st.sort_order || 0;
        document.getElementById('st-active').value     = parseInt(st.is_active ?? 1) === 1 ? '1' : '0';
        document.getElementById('st-sellable').checked = parseInt(st.is_sellable || 0) === 1;
        document.getElementById('st-desc').value       = st.description || '';
    } else {
        form.action = '<?= base_url('setup/room-statuses/store') ?>';
        document.getElementById('st-modal-title').innerHTML = '<i class="cil-tags mr-1.5"></i><?= esc(ld('App.add_room_status'), 'js') ?>';
        document.getElementById('st-color').value      = 'blue';
        document.getElementById('st-sort').value       = 1;
        document.getElementById('st-active').value     = '1';
        document.getElementById('st-sellable').checked = false;
    }

    pmsOpenModal('modal-status');
}

(function() {
    var m = document.getElementById('modal-status');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-status'); };
})();
</script>
<?= $this->endSection() ?>
