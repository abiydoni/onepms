<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.room_type_list') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-bed mr-2"></i> <?= ld('App.room_type_list') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/bed-type') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-bed"></i> <?= ld('App.bed_type_short') ?>
        </a>
        <a href="<?= base_url('setup/features') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-star"></i> <?= ld('App.room_features_short') ?>
        </a>
        <button type="button" onclick="openRoomTypeModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_room_type') ?>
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

<!-- Search Bar -->
<div class="mb-4 flex flex-wrap gap-2 items-center">
    <div class="relative flex-1 min-w-[220px]">
        <i class="cil-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" id="rt-search" oninput="filterRoomTypes()"
               placeholder="<?= esc(ld('App.search_room_type_placeholder')) ?>"
               class="w-full pl-8 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30 focus:border-pms-primary">
    </div>
</div>

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse" id="room-types-table">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-12 text-center"><?= ld('App.order_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.code_and_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.bed_and_size') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.capacity') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.room_features') ?></th>
                    <th class="py-2.5 px-3 text-center w-20"><?= ld('App.rooms_col') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($room_types)): ?>
                <tr>
                    <td colspan="8" class="text-center py-10 text-slate-400">
                        <i class="cil-bed text-3xl block mb-1"></i>
                        <?= ld('App.no_room_types') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($room_types as $rt): ?>
                <?php
                    $bedLabel = $rt['bed_type_name'] ?: ($rt['bed_type'] ?: '—');
                    $searchHay = strtolower($rt['code'] . ' ' . $rt['name'] . ' ' . $bedLabel . ' ' . ($rt['description'] ?? ''));
                ?>
                <tr class="hover:bg-slate-50/70 transition-colors rt-row" data-search="<?= esc($searchHay) ?>">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400"><?= (int) $rt['sort_order'] ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($rt['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($rt['name']) ?></span>
                        </div>
                        <?php if (! empty($rt['description'])): ?>
                            <div class="text-[11px] text-slate-400 mt-0.5 line-clamp-1 max-w-xs"><?= esc($rt['description']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <div class="font-semibold text-slate-700"><?= esc($bedLabel) ?></div>
                        <?php if (! empty($rt['room_size_sqm'])): ?>
                            <div class="text-[10px] text-slate-400"><?= rtrim(rtrim(number_format((float) $rt['room_size_sqm'], 2), '0'), '.') ?> m²</div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <div class="text-slate-700 font-semibold">
                            <?= (int) $rt['capacity_adults'] ?> <?= ld('App.adults') ?>
                            <?php if ((int) $rt['capacity_children'] > 0): ?>
                                · <?= (int) $rt['capacity_children'] ?> <?= ld('App.children') ?>
                            <?php endif; ?>
                        </div>
                        <?php if (! empty($rt['extra_bed_allowed'])): ?>
                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[9px] font-bold">
                                +<?= (int) $rt['max_extra_beds'] ?> <?= ld('App.extra_bed') ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 max-w-xs">
                        <?php if (empty($rt['features'])): ?>
                            <span class="text-[11px] text-slate-400 italic">—</span>
                        <?php else: ?>
                            <div class="flex flex-wrap gap-1">
                                <?php foreach (array_slice($rt['features'], 0, 5) as $f): ?>
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-medium" title="<?= esc($f['name']) ?>">
                                        <i class="<?= esc($f['icon']) ?> text-[10px]"></i><?= esc($f['code']) ?>
                                    </span>
                                <?php endforeach; ?>
                                <?php if (count($rt['features']) > 5): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-600 text-[10px] font-bold">
                                        +<?= count($rt['features']) - 5 ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-center">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[10px]">
                            <?= (int) $rt['room_count'] ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $rt['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $rt['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $rt['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openRoomTypeModal(<?= htmlspecialchars(json_encode($rt), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/type-list/toggle/' . $rt['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_room_type'), 'js') ?>', html: '<b><?= esc($rt['name'], 'js') ?></b> &rarr; <b><?= esc($rt['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $rt['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $rt['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($rt['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $rt['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/type-list/delete/' . $rt['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_room_type'), 'js') ?>', html: '<b><?= esc($rt['code'] . ' — ' . $rt['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Create / Edit Room Type -->
<div id="modal-room-type" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="rt-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-bed mr-1.5"></i><?= ld('App.add_room_type') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-room-type')" class="text-slate-400 hover:text-slate-700">
                <i class="cil-x"></i>
            </button>
        </div>
        <form id="rt-form" method="post" action="<?= base_url('setup/type-list/store') ?>" class="p-5 overflow-y-auto space-y-4 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="rt-code" required placeholder="DLX"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase focus:outline-none focus:border-pms-primary">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_type_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="rt-name" required placeholder="Deluxe Room"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.bed_type_short') ?></label>
                    <select name="bed_type_id" id="rt-bed" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-pms-primary">
                        <option value=""><?= ld('App.select_bed_type') ?></option>
                        <?php foreach ($bed_types ?? [] as $bt): ?>
                            <option value="<?= (int) $bt['id'] ?>"><?= esc($bt['name']) ?><?= ! empty($bt['size_label']) ? ' (' . esc($bt['size_label']) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_size_sqm') ?></label>
                    <input type="number" name="room_size_sqm" id="rt-sqm" min="0" step="0.5" placeholder="28"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
                </div>
            </div>

            <div class="px-3 py-2 rounded-xl bg-blue-50/70 border border-blue-200/80 text-blue-800 text-[11px] flex items-center gap-2">
                <i class="cil-info text-blue-600"></i>
                <span><?= ld('App.rate_managed_in_master_hint') ?></span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.capacity_adults') ?></label>
                    <input type="number" name="capacity_adults" id="rt-adults" min="1" value="2"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.capacity_children') ?></label>
                    <input type="number" name="capacity_children" id="rt-children" min="0" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label>
                    <input type="number" name="sort_order" id="rt-sort" min="0" value="1"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="rt-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white focus:outline-none focus:border-pms-primary">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <!-- Extra Bed Option -->
            <div class="flex flex-wrap items-center gap-4 p-3 rounded-xl bg-slate-50 border border-slate-200">
                <label class="flex items-center gap-2 cursor-pointer font-bold text-slate-700">
                    <input type="checkbox" name="extra_bed_allowed" id="rt-extra-allowed" value="1" onchange="toggleExtraBedInput()"
                           class="w-4 h-4 rounded accent-pms-primary">
                    <span><?= ld('App.allow_extra_bed') ?></span>
                </label>
                <div id="rt-extra-max-wrap" class="hidden items-center gap-2">
                    <label class="text-slate-600 font-semibold"><?= ld('App.max_extra_beds') ?>:</label>
                    <input type="number" name="max_extra_beds" id="rt-extra-max" min="1" max="5" value="1"
                           class="w-16 px-2.5 py-1 border border-slate-200 rounded-lg bg-white text-center font-bold">
                </div>
            </div>

            <!-- Features Checklist -->
            <?php if (! empty($features)): ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1.5"><?= ld('App.room_features') ?></label>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-1.5 max-h-40 overflow-y-auto p-2.5 border border-slate-200 rounded-xl bg-slate-50/50">
                    <?php foreach ($features as $f): ?>
                    <label class="flex items-center gap-2 px-2 py-1.5 rounded-lg bg-white border border-slate-200/70 hover:border-pms-primary/50 cursor-pointer">
                        <input type="checkbox" name="feature_ids[]" value="<?= (int) $f['id'] ?>"
                               class="rt-feat-cb w-3.5 h-3.5 rounded accent-pms-primary">
                        <i class="<?= esc($f['icon']) ?> text-slate-500"></i>
                        <span class="truncate font-medium text-slate-700"><?= esc($f['name']) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="rt-desc" rows="2"
                          class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-room-type')"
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
function filterRoomTypes() {
    var q = (document.getElementById('rt-search')?.value || '').trim().toLowerCase();
    document.querySelectorAll('#room-types-table tr.rt-row').forEach(function(tr) {
        tr.classList.toggle('hidden', q !== '' && !(tr.dataset.search || '').includes(q));
    });
}

function toggleExtraBedInput() {
    var checked = document.getElementById('rt-extra-allowed')?.checked;
    var wrap    = document.getElementById('rt-extra-max-wrap');
    if (!wrap) return;
    wrap.classList.toggle('hidden', !checked);
    wrap.classList.toggle('flex', !!checked);
}

function openRoomTypeModal(rt) {
    var form = document.getElementById('rt-form');
    if (!form) return;
    form.reset();

    document.querySelectorAll('.rt-feat-cb').forEach(function(cb) { cb.checked = false; });

    if (rt && rt.id) {
        form.action = '<?= base_url('setup/type-list/update') ?>/' + rt.id;
        document.getElementById('rt-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_room_type'), 'js') ?>';
        document.getElementById('rt-code').value            = rt.code || '';
        document.getElementById('rt-name').value            = rt.name || '';
        document.getElementById('rt-bed').value             = rt.bed_type_id || '';
        document.getElementById('rt-sqm').value             = rt.room_size_sqm || '';
        document.getElementById('rt-adults').value          = rt.capacity_adults || 2;
        document.getElementById('rt-children').value        = rt.capacity_children || 0;
        document.getElementById('rt-sort').value            = rt.sort_order || 0;
        document.getElementById('rt-active').value          = parseInt(rt.is_active) === 1 ? '1' : '0';
        document.getElementById('rt-extra-allowed').checked = parseInt(rt.extra_bed_allowed) === 1;
        document.getElementById('rt-extra-max').value       = rt.max_extra_beds || 1;
        document.getElementById('rt-desc').value            = rt.description || '';

        var fIds = (rt.feature_ids || []).map(Number);
        document.querySelectorAll('.rt-feat-cb').forEach(function(cb) {
            cb.checked = fIds.includes(Number(cb.value));
        });
    } else {
        form.action = '<?= base_url('setup/type-list/store') ?>';
        document.getElementById('rt-modal-title').innerHTML = '<i class="cil-bed mr-1.5"></i><?= esc(ld('App.add_room_type'), 'js') ?>';
        document.getElementById('rt-adults').value          = 2;
        document.getElementById('rt-children').value        = 0;
        document.getElementById('rt-sort').value            = 1;
        document.getElementById('rt-active').value          = '1';
        document.getElementById('rt-extra-allowed').checked = false;
        document.getElementById('rt-extra-max').value       = 1;
    }

    toggleExtraBedInput();
    pmsOpenModal('modal-room-type');
}

(function() {
    var m = document.getElementById('modal-room-type');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-room-type'); };
})();
</script>
<?= $this->endSection() ?>
