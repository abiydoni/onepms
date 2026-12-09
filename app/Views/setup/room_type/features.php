<?= $this->extend('layouts/main') ?>

<?php
    $catMeta = [
        'amenity'  => ['label' => ld('App.cat_amenity'),  'badge' => 'bg-blue-50 text-blue-700'],
        'facility' => ['label' => ld('App.cat_facility'), 'badge' => 'bg-emerald-50 text-emerald-700'],
        'view'     => ['label' => ld('App.cat_view'),     'badge' => 'bg-amber-50 text-amber-700'],
        'policy'   => ['label' => ld('App.cat_policy'),   'badge' => 'bg-purple-50 text-purple-700'],
    ];
    $iconPresets = [
        'cil-wifi-signal-4', 'cil-tv', 'cil-sun', 'cil-coffee', 'cil-fridge',
        'cil-lock-locked', 'cil-bath', 'cil-home', 'cil-building', 'cil-star',
        'cil-ban', 'cil-door', 'cil-bed', 'cil-check-circle', 'cil-bell',
    ];
?>

<?= $this->section('title') ?><?= ld('App.room_features_master') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-star mr-2"></i> <?= ld('App.room_features_master') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/type-list') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-list"></i> <?= ld('App.room_type_short') ?>
        </a>
        <a href="<?= base_url('setup/bed-type') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-bed"></i> <?= ld('App.bed_type_short') ?>
        </a>
        <button type="button" onclick="openFeatureModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_feature') ?>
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

<!-- Category Filter Bar -->
<div class="mb-4 flex flex-wrap items-center gap-2">
    <a href="<?= base_url('setup/features') ?>"
       class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors <?= ($active_category ?? '') === '' ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <?= ld('App.all_categories') ?>
    </a>
    <?php foreach ($catMeta as $catKey => $meta): ?>
    <a href="<?= base_url('setup/features?category=' . $catKey) ?>"
       class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors <?= ($active_category ?? '') === $catKey ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <?= $meta['label'] ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-12 text-center"><?= ld('App.order_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.code_and_name') ?></th>
                    <th class="py-2.5 px-3 w-32"><?= ld('App.category') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.description') ?></th>
                    <th class="py-2.5 px-3 text-center w-28"><?= ld('App.used_by_types') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($features)): ?>
                <tr>
                    <td colspan="7" class="text-center py-10 text-slate-400">
                        <i class="cil-star text-3xl block mb-1"></i>
                        <?= ld('App.no_features') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($features as $f): ?>
                <?php $cm = $catMeta[$f['category']] ?? ['label' => ucfirst($f['category']), 'badge' => 'bg-slate-100 text-slate-600']; ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400"><?= (int) $f['sort_order'] ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-2">
                            <span class="w-7 h-7 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0">
                                <i class="<?= esc($f['icon'] ?: 'cil-check-circle') ?>"></i>
                            </span>
                            <div>
                                <div class="font-bold text-slate-800"><?= esc($f['name']) ?></div>
                                <code class="text-[10px] text-slate-400"><?= esc($f['code']) ?></code>
                            </div>
                        </div>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold <?= $cm['badge'] ?>">
                            <?= $cm['label'] ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3 text-slate-500 max-w-md">
                        <?= esc($f['description'] ?: '—') ?>
                    </td>
                    <td class="py-2.5 px-3 text-center">
                        <span class="px-2 py-0.5 rounded-md <?= (int) $f['usage_count'] > 0 ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-400' ?> font-bold text-[10px]">
                            <?= (int) $f['usage_count'] ?> <?= ld('App.types_unit') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $f['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $f['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $f['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openFeatureModal(<?= htmlspecialchars(json_encode($f), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/features/toggle/' . $f['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_feature'), 'js') ?>', html: '<b><?= esc($f['name'], 'js') ?></b> &rarr; <b><?= esc($f['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $f['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $f['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($f['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $f['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/features/delete/' . $f['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_feature'), 'js') ?>', html: '<b><?= esc($f['code'] . ' — ' . $f['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Create / Edit Room Feature -->
<div id="modal-feature" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="ft-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-star mr-1.5"></i><?= ld('App.add_feature') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-feature')" class="text-slate-400 hover:text-slate-700">
                <i class="cil-x"></i>
            </button>
        </div>
        <form id="ft-form" method="post" action="<?= base_url('setup/features/store') ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="ft-code" required placeholder="WIFI"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase focus:outline-none focus:border-pms-primary">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.feature_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="ft-name" required placeholder="High-Speed Wi-Fi"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.category') ?></label>
                    <select name="category" id="ft-cat" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-pms-primary">
                        <?php foreach ($catMeta as $catKey => $meta): ?>
                            <option value="<?= $catKey ?>"><?= $meta['label'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label>
                    <input type="number" name="sort_order" id="ft-sort" min="0" value="1"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.feature_icon') ?></label>
                <div class="flex items-center gap-2">
                    <div id="ft-icon-preview" class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-base flex-shrink-0">
                        <i class="cil-check-circle"></i>
                    </div>
                    <input type="text" name="icon" id="ft-icon" value="cil-check-circle" oninput="updateFeatureIconPreview(this.value)"
                           class="flex-1 px-3 py-2 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-pms-primary">
                </div>
                <div class="flex flex-wrap gap-1 mt-2">
                    <?php foreach ($iconPresets as $ic): ?>
                    <button type="button" onclick="pickFeatureIcon('<?= $ic ?>')"
                            class="w-7 h-7 rounded-lg bg-slate-50 border border-slate-200 text-slate-600 hover:bg-blue-50 hover:text-blue-700 hover:border-blue-300 flex items-center justify-center"
                            title="<?= $ic ?>">
                        <i class="<?= $ic ?>"></i>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="ft-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-pms-primary">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                    <textarea name="description" id="ft-desc" rows="2"
                              class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary resize-none"></textarea>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-feature')"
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
function updateFeatureIconPreview(val) {
    var box = document.getElementById('ft-icon-preview');
    if (box) box.innerHTML = '<i class="' + (val || 'cil-check-circle') + '"></i>';
}

function pickFeatureIcon(ic) {
    var inp = document.getElementById('ft-icon');
    if (inp) inp.value = ic;
    updateFeatureIconPreview(ic);
}

function openFeatureModal(f) {
    var form = document.getElementById('ft-form');
    if (!form) return;
    form.reset();

    if (f && f.id) {
        form.action = '<?= base_url('setup/features/update') ?>/' + f.id;
        document.getElementById('ft-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_feature'), 'js') ?>';
        document.getElementById('ft-code').value   = f.code || '';
        document.getElementById('ft-name').value   = f.name || '';
        document.getElementById('ft-cat').value    = f.category || 'amenity';
        document.getElementById('ft-sort').value   = f.sort_order || 0;
        document.getElementById('ft-icon').value   = f.icon || 'cil-check-circle';
        document.getElementById('ft-active').value = parseInt(f.is_active) === 1 ? '1' : '0';
        document.getElementById('ft-desc').value   = f.description || '';
        updateFeatureIconPreview(f.icon || 'cil-check-circle');
    } else {
        form.action = '<?= base_url('setup/features/store') ?>';
        document.getElementById('ft-modal-title').innerHTML = '<i class="cil-star mr-1.5"></i><?= esc(ld('App.add_feature'), 'js') ?>';
        document.getElementById('ft-cat').value    = 'amenity';
        document.getElementById('ft-sort').value   = 1;
        document.getElementById('ft-icon').value   = 'cil-check-circle';
        document.getElementById('ft-active').value = '1';
        updateFeatureIconPreview('cil-check-circle');
    }

    pmsOpenModal('modal-feature');
}

(function() {
    var m = document.getElementById('modal-feature');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-feature'); };
})();
</script>
<?= $this->endSection() ?>
