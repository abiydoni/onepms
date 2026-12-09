<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.bed_type_master') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-bed mr-2"></i> <?= ld('App.bed_type_master') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/type-list') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-list"></i> <?= ld('App.room_type_short') ?>
        </a>
        <a href="<?= base_url('setup/features') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-star"></i> <?= ld('App.room_features_short') ?>
        </a>
        <button type="button" onclick="openBedTypeModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_bed_type') ?>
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

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-12 text-center"><?= ld('App.order_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.code_and_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.bed_size_label') ?></th>
                    <th class="py-2.5 px-3 text-center w-28"><?= ld('App.max_guests') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.description') ?></th>
                    <th class="py-2.5 px-3 text-center w-28"><?= ld('App.used_by_types') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($bed_types)): ?>
                <tr>
                    <td colspan="8" class="text-center py-10 text-slate-400">
                        <i class="cil-bed text-3xl block mb-1"></i>
                        <?= ld('App.no_bed_types') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($bed_types as $bt): ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400"><?= (int) $bt['sort_order'] ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-mono font-bold text-[10px]"><?= esc($bt['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($bt['name']) ?></span>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 text-slate-600 font-medium whitespace-nowrap">
                        <?= esc($bt['size_label'] ?: '—') ?>
                    </td>
                    <td class="py-2.5 px-3 text-center">
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[10px]">
                            <?= (int) $bt['max_guests'] ?> <?= ld('App.guests_unit') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3 text-slate-500 max-w-xs">
                        <?= esc($bt['description'] ?: '—') ?>
                    </td>
                    <td class="py-2.5 px-3 text-center">
                        <span class="px-2 py-0.5 rounded-md <?= (int) $bt['usage_count'] > 0 ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-400' ?> font-bold text-[10px]">
                            <?= (int) $bt['usage_count'] ?> <?= ld('App.types_unit') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $bt['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $bt['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $bt['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openBedTypeModal(<?= htmlspecialchars(json_encode($bt), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/bed-type/toggle/' . $bt['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_bed_type'), 'js') ?>', html: '<b><?= esc($bt['name'], 'js') ?></b> &rarr; <b><?= esc($bt['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $bt['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $bt['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($bt['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $bt['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/bed-type/delete/' . $bt['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_bed_type'), 'js') ?>', html: '<b><?= esc($bt['code'] . ' — ' . $bt['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Create / Edit Bed Type -->
<div id="modal-bed-type" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="bt-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-bed mr-1.5"></i><?= ld('App.add_bed_type') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-bed-type')" class="text-slate-400 hover:text-slate-700">
                <i class="cil-x"></i>
            </button>
        </div>
        <form id="bt-form" method="post" action="<?= base_url('setup/bed-type/store') ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="bt-code" required placeholder="KNG"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase focus:outline-none focus:border-pms-primary">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.bed_type_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="bt-name" required placeholder="King Bed"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.bed_size_label') ?></label>
                    <input type="text" name="size_label" id="bt-size" placeholder="200 x 200 cm"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.max_guests') ?></label>
                    <input type="number" name="max_guests" id="bt-guests" min="1" max="10" value="2"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label>
                    <input type="number" name="sort_order" id="bt-sort" min="0" value="1"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="bt-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-pms-primary">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="bt-desc" rows="2"
                          class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-bed-type')"
                        class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">
                    <?= ld('App.cancel') ?>
                </button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90 flex items-center gap-1.5">
                    <i class="cil-check"></i> <?= ld('App.save') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openBedTypeModal(bt) {
    var form = document.getElementById('bt-form');
    if (!form) return;
    form.reset();

    if (bt && bt.id) {
        form.action = '<?= base_url('setup/bed-type/update') ?>/' + bt.id;
        document.getElementById('bt-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_bed_type'), 'js') ?>';
        document.getElementById('bt-code').value   = bt.code || '';
        document.getElementById('bt-name').value   = bt.name || '';
        document.getElementById('bt-size').value   = bt.size_label || '';
        document.getElementById('bt-guests').value = bt.max_guests || 2;
        document.getElementById('bt-sort').value   = bt.sort_order || 0;
        document.getElementById('bt-active').value = parseInt(bt.is_active) === 1 ? '1' : '0';
        document.getElementById('bt-desc').value   = bt.description || '';
    } else {
        form.action = '<?= base_url('setup/bed-type/store') ?>';
        document.getElementById('bt-modal-title').innerHTML = '<i class="cil-bed mr-1.5"></i><?= esc(ld('App.add_bed_type'), 'js') ?>';
        document.getElementById('bt-guests').value = 2;
        document.getElementById('bt-sort').value   = 1;
        document.getElementById('bt-active').value = '1';
    }

    pmsOpenModal('modal-bed-type');
}

(function() {
    var m = document.getElementById('modal-bed-type');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-bed-type'); };
})();
</script>
<?= $this->endSection() ?>
