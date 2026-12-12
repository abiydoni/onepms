<?= $this->extend('layouts/main') ?>

<?php
    $locale    = service('request')->getLocale();
    $nameField = $locale === 'id' ? 'name_id' : 'name_en';
    $cols      = [
        'can_view'   => ['label' => ld('App.perm_view'),   'short' => 'V'],
        'can_create' => ['label' => ld('App.perm_create'), 'short' => 'C'],
        'can_edit'   => ['label' => ld('App.perm_edit'),   'short' => 'E'],
        'can_delete' => ['label' => ld('App.perm_delete'), 'short' => 'D'],
        'can_export' => ['label' => ld('App.perm_export'), 'short' => 'X'],
    ];
?>

<?= $this->section('title') ?><?= ld('App.access_rights') ?> — <?= esc($role['name']) ?><?= $this->endSection() ?>
<?= $this->section('header') ?>
    <i class="cil-lock-locked mr-2"></i> <?= ld('App.access_rights') ?>: <span class="text-pms-primary"><?= esc($role['name']) ?></span>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <?php if (! empty($allRoles)): ?>
        <select data-pms-search="1" onchange="if (this.value) window.location.href = this.value"
                class="bg-white px-3 py-2 rounded-xl shadow-sm border border-slate-200 font-bold text-xs text-slate-700 focus:outline-none focus:border-pms-primary"
                title="<?= esc(ld('App.switch_role')) ?>">
            <?php foreach ($allRoles as $r): ?>
                <option value="<?= base_url('setup/users/permissions/show/' . $r['id']) ?>"
                        <?= (int) $r['id'] === (int) $role['id'] ? 'selected' : '' ?>>
                    <?= ld('App.switch_role_prefix') ?>: <?= esc($r['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php endif; ?>
        <a href="<?= base_url('setup/users/permissions') ?>"
           class="bg-white px-3.5 py-2 rounded-xl shadow-sm border border-slate-200 font-bold text-xs text-slate-600 hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-arrow-left"></i> <?= ld('App.back_to_role_list') ?>
        </a>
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

<?php if (! empty($role['is_superadmin'])): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-3 flex items-center gap-3 text-xs">
    <i class="cil-star text-xl text-rose-500"></i>
    <div>
        <p class="font-bold"><?= ld('App.role_superadmin') ?></p>
        <p class="text-rose-700/80"><?= ld('App.superadmin_notice') ?></p>
    </div>
</div>
<?php endif; ?>

<form method="post" action="<?= base_url('setup/users/permissions/sync') ?>" id="perm-form">
    <?= csrf_field() ?>
    <input type="hidden" name="role_id" value="<?= (int) $role['id'] ?>">

    <!-- Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm px-4 py-3 mb-4 flex flex-wrap items-center gap-2">
        <div class="relative flex-1 min-w-[200px]">
            <i class="cil-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text" id="perm-search" oninput="filterPermRows(this.value)"
                   placeholder="<?= esc(ld('App.search_menu_placeholder')) ?>"
                   class="w-full pl-8 pr-3 py-1.5 text-xs border border-slate-200 rounded-lg focus:outline-none focus:border-pms-primary">
        </div>
        <?php if (! empty($hasPreset)): ?>
        <button type="button" onclick="applyRoleDefault()"
                class="px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 hover:bg-amber-100 text-xs font-bold flex items-center gap-1"
                title="<?= esc(ld('App.apply_role_default')) ?>">
            <i class="cil-reload"></i> <?= ld('App.apply_role_default') ?>
        </button>
        <?php endif; ?>
        <button type="button" onclick="setAllPerms('all')"
                class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-bold">
            <?= ld('App.select_all') ?>
        </button>
        <button type="button" onclick="setAllPerms('view')"
                class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-bold">
            <?= ld('App.view_only') ?>
        </button>
        <button type="button" onclick="setAllPerms('none')"
                class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 text-xs font-bold">
            <?= ld('App.clear_all') ?>
        </button>
        <button type="submit"
                class="px-4 py-1.5 rounded-lg bg-pms-primary text-white text-xs font-bold hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-check"></i> <?= ld('App.save_permissions') ?>
        </button>
    </div>

    <!-- Single Clean Row Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="perm-table">
                <thead class="sticky top-0 z-10">
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-2.5 px-4"><?= ld('App.module_sub_menu_col') ?></th>
                        <?php foreach ($cols as $colKey => $meta): ?>
                        <th class="py-2.5 px-2 text-center w-20"><?= $meta['label'] ?></th>
                        <?php endforeach; ?>
                        <th class="py-2.5 px-3 text-center w-20"><?= ld('App.perm_all') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <?php foreach ($tree as $module): ?>
                    <?php
                        $modId  = (int) $module['id'];
                        $mKey   = "mod_{$modId}_sub_0_item_0";
                        $mPerm  = $permMap[$mKey] ?? [];
                    ?>
                    <!-- Module Row -->
                    <tr class="bg-slate-800 text-white perm-row" data-level="module" data-mod="<?= $modId ?>" data-search="<?= strtolower(esc($module['name_id'] . ' ' . $module['name_en'])) ?>">
                        <td class="py-2 px-4 font-bold">
                            <span class="inline-flex items-center gap-1.5">
                                <?= pms_render_icon($module['icon'], 'w-4 h-4', '') ?>
                                <?= esc($module[$nameField] ?: $module['name_en']) ?>
                            </span>
                            <span class="ml-1.5 text-[10px] font-normal text-slate-300">(<?= ld('App.module_tag') ?>)</span>
                        </td>
                        <?php foreach ($cols as $colKey => $meta): ?>
                        <td class="py-2 px-2 text-center">
                            <input type="checkbox"
                                   name="perms[mod_<?= $modId ?>][<?= $colKey ?>]"
                                   value="1"
                                   data-level="module" data-mod="<?= $modId ?>" data-col="<?= $colKey ?>"
                                   onchange="cascadeFromModule(<?= $modId ?>, '<?= $colKey ?>', this.checked)"
                                   class="w-3.5 h-3.5 rounded accent-white cursor-pointer"
                                   <?= ! empty($mPerm[$colKey]) ? 'checked' : '' ?>>
                        </td>
                        <?php endforeach; ?>
                        <td class="py-2 px-3 text-center">
                            <input type="checkbox"
                                   data-mod-all="<?= $modId ?>"
                                   onchange="toggleModuleAll(<?= $modId ?>, this.checked)"
                                   class="w-3.5 h-3.5 rounded accent-white cursor-pointer"
                                   title="Pilih semua izin dalam modul ini">
                        </td>
                    </tr>

                    <?php foreach ($module['sub_menus'] as $sub): ?>
                    <?php
                        $subId = (int) $sub['id'];
                        $sKey  = "mod_0_sub_{$subId}_item_0";
                        $sPerm = $permMap[$sKey] ?? [];
                    ?>
                    <!-- Sub-Menu Row -->
                    <tr class="bg-slate-50/90 perm-row" data-level="sub" data-mod="<?= $modId ?>" data-sub="<?= $subId ?>" data-search="<?= strtolower(esc($module['name_id'] . ' ' . $sub['name_id'] . ' ' . $sub['name_en'])) ?>">
                        <td class="py-2 pl-8 pr-4 font-semibold text-slate-700">
                            <span class="inline-flex items-center gap-1.5">
                                <?= pms_render_icon($sub['icon'], 'w-4 h-4', 'text-blue-500') ?>
                                <?= esc($sub[$nameField] ?: $sub['name_en']) ?>
                            </span>
                        </td>
                        <?php foreach ($cols as $colKey => $meta): ?>
                        <td class="py-2 px-2 text-center">
                            <input type="checkbox"
                                   name="perms[sub_<?= $subId ?>][<?= $colKey ?>]"
                                   value="1"
                                   data-level="sub" data-mod="<?= $modId ?>" data-sub="<?= $subId ?>" data-col="<?= $colKey ?>"
                                   onchange="cascadeFromSub(<?= $subId ?>, '<?= $colKey ?>', this.checked)"
                                   class="w-3.5 h-3.5 rounded accent-blue-600 cursor-pointer"
                                   <?= ! empty($sPerm[$colKey]) ? 'checked' : '' ?>>
                        </td>
                        <?php endforeach; ?>
                        <td class="py-2 px-3 text-center">
                            <input type="checkbox"
                                   data-sub-all="<?= $subId ?>"
                                   onchange="toggleSubAll(<?= $subId ?>, this.checked)"
                                   class="w-3.5 h-3.5 rounded accent-blue-600 cursor-pointer"
                                   title="Pilih semua izin dalam sub-menu ini">
                        </td>
                    </tr>

                    <?php foreach ($sub['items'] as $item): ?>
                    <?php
                        $itemId  = (int) $item['id'];
                        $iKey    = "mod_0_sub_0_item_{$itemId}";
                        $iPerm   = $permMap[$iKey] ?? [];
                        $allCols = ! empty($iPerm['can_view']) && ! empty($iPerm['can_create']) && ! empty($iPerm['can_edit']) && ! empty($iPerm['can_delete']) && ! empty($iPerm['can_export']);
                    ?>
                    <!-- Menu Item Row -->
                    <tr class="hover:bg-blue-50/40 transition-colors perm-row" data-level="item" data-mod="<?= $modId ?>" data-sub="<?= $subId ?>" data-item="<?= $itemId ?>" data-search="<?= strtolower(esc($module['name_id'] . ' ' . $sub['name_id'] . ' ' . $item['name_id'] . ' ' . $item['name_en'] . ' ' . ($item['route'] ?? ''))) ?>">
                        <td class="py-2 pl-14 pr-4 text-slate-600">
                            <span class="font-medium text-slate-700"><?= esc($item[$nameField] ?: $item['name_en']) ?></span>
                            <?php if (! empty($item['route'])): ?>
                                <code class="ml-2 text-[10px] text-slate-400 font-mono"><?= esc($item['route']) ?></code>
                            <?php endif; ?>
                        </td>
                        <?php foreach ($cols as $colKey => $meta): ?>
                        <td class="py-2 px-2 text-center">
                            <input type="checkbox"
                                   name="perms[item_<?= $itemId ?>][<?= $colKey ?>]"
                                   value="1"
                                   data-level="item" data-mod="<?= $modId ?>" data-sub="<?= $subId ?>" data-item="<?= $itemId ?>" data-col="<?= $colKey ?>"
                                   onchange="onItemCheck(<?= $itemId ?>, '<?= $colKey ?>', this.checked)"
                                   class="w-3.5 h-3.5 rounded accent-pms-primary cursor-pointer perm-item-box"
                                   <?= ! empty($iPerm[$colKey]) ? 'checked' : '' ?>>
                        </td>
                        <?php endforeach; ?>
                        <td class="py-2 px-3 text-center">
                            <input type="checkbox"
                                   data-row-all="<?= $itemId ?>"
                                   onchange="toggleItemRow(<?= $itemId ?>, this.checked)"
                                   class="w-3.5 h-3.5 rounded accent-slate-600 cursor-pointer"
                                   <?= $allCols ? 'checked' : '' ?>>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Bottom Save Bar -->
    <div class="sticky bottom-0 mt-4 bg-white border border-slate-200 rounded-2xl px-4 py-3 flex flex-wrap items-center justify-between gap-2 shadow-md">
        <p class="text-[11px] text-slate-500">
            <i class="cil-info mr-1 text-blue-500"></i>
            <?= ld('App.perm_hint') ?>
        </p>
        <button type="submit" class="px-6 py-2 bg-pms-primary text-white text-xs font-bold rounded-xl hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-check"></i> <?= ld('App.save_permissions') ?>
        </button>
    </div>
</form>

<form id="apply-default-form" method="post" action="<?= base_url('setup/users/permissions/apply-default/' . $role['id']) ?>" class="hidden">
    <?= csrf_field() ?>
</form>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function applyRoleDefault() {
    Swal.fire({
        title: '<?= esc(ld('App.apply_role_default_q'), 'js') ?>',
        html: '<b><?= esc($role['name'], 'js') ?></b>',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3b82f6',
        cancelButtonColor: '#64748b',
        confirmButtonText: '<?= esc(ld('App.yes_apply'), 'js') ?>',
        cancelButtonText: '<?= esc(ld('App.cancel'), 'js') ?>',
        customClass: {
            popup: 'rounded-2xl',
            confirmButton: 'rounded-xl px-5 py-2 font-bold text-xs',
            cancelButton: 'rounded-xl px-5 py-2 font-bold text-xs'
        }
    }).then(r => {
        if (r.isConfirmed) {
            document.getElementById('apply-default-form').submit();
        }
    });
}

function cascadeFromModule(modId, col, checked) {
    document.querySelectorAll(`input[data-mod="${modId}"][data-col="${col}"]`).forEach(cb => {
        cb.checked = checked;
        if (checked && col !== 'can_view') {
            const viewCb = cb.closest('tr')?.querySelector('input[data-col="can_view"]');
            if (viewCb) viewCb.checked = true;
        }
    });
    refreshRowAllCheckboxes();
}

function toggleModuleAll(modId, checked) {
    document.querySelectorAll(`tr[data-mod="${modId}"] input[type="checkbox"]`).forEach(cb => {
        cb.checked = checked;
    });
    refreshRowAllCheckboxes();
}

function cascadeFromSub(subId, col, checked) {
    document.querySelectorAll(`input[data-sub="${subId}"][data-col="${col}"]`).forEach(cb => {
        cb.checked = checked;
        if (checked && col !== 'can_view') {
            const viewCb = cb.closest('tr')?.querySelector('input[data-col="can_view"]');
            if (viewCb) viewCb.checked = true;
        }
    });
    const subRow = document.querySelector(`tr[data-level="sub"][data-sub="${subId}"]`);
    if (subRow && subRow.dataset.mod) {
        syncModuleColumnFromSubs(subRow.dataset.mod, col);
        if (checked && col !== 'can_view') syncModuleColumnFromSubs(subRow.dataset.mod, 'can_view');
    }
    refreshRowAllCheckboxes();
}

function toggleSubAll(subId, checked) {
    document.querySelectorAll(`tr[data-sub="${subId}"] input[type="checkbox"]`).forEach(cb => {
        cb.checked = checked;
    });
    const subRow = document.querySelector(`tr[data-level="sub"][data-sub="${subId}"]`);
    if (subRow && subRow.dataset.mod) {
        ['can_view', 'can_create', 'can_edit', 'can_delete', 'can_export'].forEach(c => syncModuleColumnFromSubs(subRow.dataset.mod, c));
    }
    refreshRowAllCheckboxes();
}

function toggleItemRow(itemId, checked) {
    const boxes = [...document.querySelectorAll(`input[data-item="${itemId}"]`)];
    boxes.forEach(cb => {
        cb.checked = checked;
    });
    if (boxes[0]) {
        const subId = boxes[0].dataset.sub;
        const modId = boxes[0].dataset.mod;
        ['can_view', 'can_create', 'can_edit', 'can_delete', 'can_export'].forEach(c => {
            syncSubColumnFromItems(subId, c);
            syncModuleColumnFromSubs(modId, c);
        });
    }
    refreshRowAllCheckboxes();
}

function onItemCheck(itemId, col, checked) {
    if (checked && col !== 'can_view') {
        const viewCb = document.querySelector(`input[data-item="${itemId}"][data-col="can_view"]`);
        if (viewCb) viewCb.checked = true;
    }
    const targetCb = document.querySelector(`input[data-item="${itemId}"][data-col="${col}"]`);
    if (targetCb) {
        syncSubColumnFromItems(targetCb.dataset.sub, col);
        syncModuleColumnFromSubs(targetCb.dataset.mod, col);
        if (checked && col !== 'can_view') {
            syncSubColumnFromItems(targetCb.dataset.sub, 'can_view');
            syncModuleColumnFromSubs(targetCb.dataset.mod, 'can_view');
        }
    }
    refreshRowAllCheckboxes();
}

function syncSubColumnFromItems(subId, col) {
    const itemBoxes = [...document.querySelectorAll(`input[data-level="item"][data-sub="${subId}"][data-col="${col}"]`)];
    const subCb = document.querySelector(`input[data-level="sub"][data-sub="${subId}"][data-col="${col}"]`);
    if (subCb && itemBoxes.length > 0) {
        subCb.checked = itemBoxes.every(b => b.checked);
    }
}

function syncModuleColumnFromSubs(modId, col) {
    const subBoxes = [...document.querySelectorAll(`input[data-level="sub"][data-mod="${modId}"][data-col="${col}"]`)];
    const modCb = document.querySelector(`input[data-level="module"][data-mod="${modId}"][data-col="${col}"]`);
    if (modCb && subBoxes.length > 0) {
        modCb.checked = subBoxes.every(b => b.checked);
    }
}

function refreshRowAllCheckboxes() {
    document.querySelectorAll('input[data-row-all]').forEach(rowAll => {
        const itemId = rowAll.dataset.rowAll;
        const boxes = [...document.querySelectorAll(`input[data-item="${itemId}"]`)];
        rowAll.checked = boxes.length > 0 && boxes.every(b => b.checked);
    });
    document.querySelectorAll('input[data-sub-all]').forEach(subAll => {
        const subId = subAll.dataset.subAll;
        const boxes = [...document.querySelectorAll(`tr[data-sub="${subId}"] input[data-col]`)];
        subAll.checked = boxes.length > 0 && boxes.every(b => b.checked);
    });
    document.querySelectorAll('input[data-mod-all]').forEach(modAll => {
        const modId = modAll.dataset.modAll;
        const boxes = [...document.querySelectorAll(`tr[data-mod="${modId}"] input[data-col]`)];
        modAll.checked = boxes.length > 0 && boxes.every(b => b.checked);
    });
}

refreshRowAllCheckboxes();

function setAllPerms(mode) {
    document.querySelectorAll('#perm-table input[type="checkbox"]').forEach(cb => {
        if (mode === 'all') {
            cb.checked = true;
        } else if (mode === 'none') {
            cb.checked = false;
        } else if (mode === 'view') {
            cb.checked = cb.dataset.col === 'can_view';
        }
    });
    refreshRowAllCheckboxes();
}

function filterPermRows(q) {
    const term = q.trim().toLowerCase();
    document.querySelectorAll('#perm-table tr.perm-row').forEach(tr => {
        if (!term) {
            tr.classList.remove('hidden');
            return;
        }
        const hay = tr.dataset.search || '';
        tr.classList.toggle('hidden', !hay.includes(term));
    });
}
</script>
<?= $this->endSection() ?>
