<?= $this->extend('super_admin/layout') ?>

<?= $this->section('content') ?>
<?php $nameCol = (service('request')->getLocale() === 'en') ? 'name_en' : 'name_id'; ?>
<!-- Info Banner: Scope Separation -->
<div class="mb-5 px-4 py-3.5 rounded-2xl bg-indigo-50 border border-indigo-200/80 flex items-start gap-3 text-xs text-indigo-900">
    <div class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center flex-shrink-0 mt-0.5">
        <i class="fa-solid fa-layer-group text-xs"></i>
    </div>
    <div>
        <div class="font-extrabold text-indigo-950"><?= esc(lang('SuperAdmin.entitlement_title')) ?></div>
        <p class="text-[11.5px] text-indigo-800/90 mt-0.5 leading-relaxed">
            <?= esc(lang('SuperAdmin.entitlement_desc')) ?>
        </p>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
    <!-- Left Panel: Property Selector -->
    <div class="xl:col-span-4 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden self-start">
        <div class="px-5 py-4 border-b border-slate-100">
            <h2 class="text-sm font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.select_property')) ?></h2>
            <p class="text-[11px] text-slate-500"><?= esc(lang('SuperAdmin.select_property_sub')) ?></p>
        </div>

        <div class="divide-y divide-slate-100 max-h-[620px] overflow-y-auto sa-scrollbar">
            <?php foreach ($tenants as $t): ?>
                <?php
                    $isSel    = (int) $t['id'] === (int) $selected_tenant_id;
                    $isCustom = ($t['feature_access_mode'] ?? 'ALL') === 'CUSTOM';
                ?>
                <a href="<?= base_url('access?tenant_id=' . $t['id']) ?>"
                   class="block px-5 py-3.5 transition-colors hover:bg-slate-50 <?= $isSel ? 'bg-indigo-50/80 border-l-4 border-indigo-600' : '' ?>">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-xs font-extrabold <?= $isSel ? 'text-indigo-900' : 'text-slate-900' ?> truncate"><?= esc($t['name']) ?></div>
                            <div class="text-[10.5px] text-slate-500 font-mono mt-0.5"><?= esc($t['property_code']) ?> · <?= esc($t['plan_code'] ?? 'PRO') ?></div>
                        </div>
                        <?php if ($isCustom): ?>
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-amber-100 text-amber-800 whitespace-nowrap">
                                <?= (int) $t['enabled_count'] ?>/<?= (int) $total_items ?>
                            </span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-emerald-100 text-emerald-800 whitespace-nowrap">
                                <?= esc(lang('SuperAdmin.all_badge')) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="mt-1.5 flex items-center justify-between text-[10px] text-slate-400">
                        <span>Admin PIC: <?= esc($t['pic_name'] ?: '-') ?></span>
                        <span class="font-semibold <?= ! empty($t['is_active']) ? 'text-emerald-600' : 'text-rose-500' ?>">
                            <?= ! empty($t['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                        </span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Right Panel: Granular Module & Page Entitlements -->
    <div class="xl:col-span-8">
        <?php if (! $selected_tenant): ?>
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-xs text-slate-400">
                Belum ada properti terdaftar.
            </div>
        <?php else: ?>
            <?php $curMode = $selected_tenant['feature_access_mode'] ?? 'ALL'; ?>
            <form method="post" action="<?= base_url('access/save') ?>" id="tenantAccessForm">
                <?= csrf_field() ?>
                <input type="hidden" name="tenant_id" value="<?= (int) $selected_tenant['id'] ?>">

                <!-- Header & Mode Switcher -->
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 mb-4">
                    <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-slate-100">
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="text-base font-extrabold text-slate-900"><?= esc($selected_tenant['name']) ?></h2>
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[10px] font-mono font-bold"><?= esc($selected_tenant['property_code']) ?></span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                Paket: <strong><?= esc($selected_tenant['plan_name'] ?? 'Pro') ?></strong> ·
                                Admin Properti: <strong><?= esc($selected_tenant['pic_name'] ?: '-') ?></strong> (<?= esc($selected_tenant['email'] ?: '-') ?>)
                            </p>
                        </div>

                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-sm flex items-center gap-2">
                            <i class="fa-solid fa-floppy-disk"></i>
                            <span><?= esc(lang('SuperAdmin.save_property_access')) ?></span>
                        </button>
                    </div>

                    <!-- Mode Radio Cards -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-4 text-xs">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all <?= $curMode === 'ALL' ? 'border-emerald-500 bg-emerald-50/50' : 'border-slate-200 hover:bg-slate-50' ?>" onclick="setAccessMode('ALL')">
                            <input type="radio" name="feature_access_mode" value="ALL" <?= $curMode === 'ALL' ? 'checked' : '' ?> class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                            <div>
                                <div class="font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.full_access_title')) ?></div>
                                <div class="text-[11px] text-slate-500 mt-0.5"><?= esc(lang('SuperAdmin.full_access_desc', ['count' => $total_items])) ?></div>
                            </div>
                        </label>

                        <label class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition-all <?= $curMode === 'CUSTOM' ? 'border-indigo-500 bg-indigo-50/50' : 'border-slate-200 hover:bg-slate-50' ?>" onclick="setAccessMode('CUSTOM')">
                            <input type="radio" name="feature_access_mode" value="CUSTOM" <?= $curMode === 'CUSTOM' ? 'checked' : '' ?> class="mt-0.5 text-indigo-600 focus:ring-indigo-500">
                            <div>
                                <div class="font-extrabold text-slate-900"><?= esc(lang('SuperAdmin.custom_access_title')) ?></div>
                                <div class="text-[11px] text-slate-500 mt-0.5"><?= esc(lang('SuperAdmin.custom_access_desc')) ?></div>
                            </div>
                        </label>
                    </div>

                    <!-- Quick Presets (shown when CUSTOM) -->
                    <div id="customToolbar" class="mt-4 pt-3.5 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 <?= $curMode === 'ALL' ? 'opacity-50 pointer-events-none' : '' ?>">
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                            <span class="font-bold text-slate-500 mr-1"><?= esc(lang('SuperAdmin.quick_presets')) ?></span>
                            <button type="button" onclick="applyPreset('fo_lite')" class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold">
                                <?= esc(lang('SuperAdmin.preset_fo_lite')) ?>
                            </button>
                            <button type="button" onclick="applyPreset('basic')" class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold">
                                <?= esc(lang('SuperAdmin.preset_basic')) ?>
                            </button>
                            <button type="button" onclick="applyPreset('all')" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold">
                                <?= esc(lang('SuperAdmin.preset_all')) ?>
                            </button>
                            <button type="button" onclick="applyPreset('none')" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold">
                                <?= esc(lang('SuperAdmin.preset_none')) ?>
                            </button>
                        </div>
                        <div class="text-xs font-bold text-slate-700">
                            <?= esc(lang('SuperAdmin.selected_label')) ?>: <span id="selectedCountBadge" class="text-indigo-600"><?= count($enabled_item_map) ?></span> / <?= (int) $total_items ?> <?= esc(lang('SuperAdmin.features')) ?>
                        </div>
                    </div>
                </div>

                <!-- Module & Page Checklist Accordion -->
                <div id="featureTreeWrap" class="space-y-3 <?= $curMode === 'ALL' ? 'opacity-55 pointer-events-none' : '' ?>">
                    <?php foreach ($feature_tree as $mod): ?>
                        <?php
                            $modKey = $mod['module_key'];
                            $modId  = (int) $mod['id'];
                            $allChecked = $mod['total_items'] > 0 && $mod['enabled_items'] === $mod['total_items'];
                        ?>
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden module-card" data-module-key="<?= esc($modKey) ?>">
                            <!-- Module Header -->
                            <div class="px-5 py-3.5 bg-slate-50/80 border-b border-slate-100 flex items-center justify-between gap-3">
                                <label class="flex items-center gap-3 cursor-pointer">
                                    <input type="checkbox"
                                           class="w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 module-master-cb"
                                           data-mod-id="<?= $modId ?>"
                                           <?= $allChecked ? 'checked' : '' ?>
                                           onchange="toggleModule(<?= $modId ?>, this.checked)">
                                    <div>
                                        <span class="text-xs font-extrabold text-slate-900"><?= esc($mod[$nameCol] ?: $mod['name_id']) ?></span>
                                        <span class="ml-1.5 text-[10px] font-mono text-slate-400"><?= esc($modKey) ?></span>
                                    </div>
                                </label>

                                <div class="flex items-center gap-2">
                                    <span class="mod-counter px-2 py-0.5 rounded-full text-[10px] font-bold bg-white border border-slate-200 text-slate-700" data-mod-id="<?= $modId ?>">
                                        <?= (int) $mod['enabled_items'] ?> / <?= (int) $mod['total_items'] ?> fitur
                                    </span>
                                    <button type="button" onclick="toggleCollapse('mod-body-<?= $modId ?>', this)"
                                            class="w-7 h-7 rounded-lg hover:bg-slate-200/70 text-slate-500 flex items-center justify-center">
                                        <i class="fa-solid fa-chevron-down text-[11px] transition-transform"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Sub-Menus & Menu Items -->
                            <div id="mod-body-<?= $modId ?>" class="p-4 grid grid-cols-1 md:grid-cols-2 gap-4 <?= in_array($modKey, ['front_office', 'dashboard'], true) ? '' : 'hidden' ?>">
                                <?php foreach ($mod['sub_menus'] as $sub): ?>
                                    <div class="rounded-xl border border-slate-100 bg-slate-50/50 p-3">
                                        <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-200/60">
                                            <span class="text-[11px] font-extrabold text-slate-700"><?= esc($sub[$nameCol] ?: $sub['name_id']) ?></span>
                                            <button type="button" onclick="toggleSubMenu(<?= (int) $sub['id'] ?>)"
                                                    class="text-[10px] font-bold text-indigo-600 hover:underline"><?= esc(lang('SuperAdmin.toggle_group')) ?></button>
                                        </div>
                                        <div class="space-y-1.5">
                                            <?php foreach ($sub['items'] as $it): ?>
                                                <?php $isChecked = isset($enabledItemMap[(int) $it['id']]); ?>
                                                <label class="flex items-start gap-2.5 text-[11.5px] text-slate-700 hover:text-slate-900 cursor-pointer py-0.5">
                                                    <input type="checkbox"
                                                           name="menu_items[]"
                                                           value="<?= (int) $it['id'] ?>"
                                                           data-mod-id="<?= $modId ?>"
                                                           data-mod-key="<?= esc($modKey) ?>"
                                                           data-sub-id="<?= (int) $sub['id'] ?>"
                                                           data-route="<?= esc($it['route'] ?? '') ?>"
                                                           class="mt-0.5 w-3.5 h-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 item-cb"
                                                           <?= $isChecked ? 'checked' : '' ?>
                                                           onchange="refreshCounters()">
                                                    <span class="leading-tight">
                                                        <span class="font-semibold"><?= esc($it[$nameCol] ?: $it['name_id']) ?></span>
                                                        <?php if (! empty($it['route'])): ?>
                                                            <span class="block text-[9.5px] font-mono text-slate-400"><?= esc($it['route']) ?></span>
                                                        <?php endif; ?>
                                                    </span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    function setAccessMode(mode) {
        const toolbar = document.getElementById('customToolbar');
        const tree    = document.getElementById('featureTreeWrap');
        if (mode === 'CUSTOM') {
            toolbar.classList.remove('opacity-50', 'pointer-events-none');
            tree.classList.remove('opacity-55', 'pointer-events-none');
        } else {
            toolbar.classList.add('opacity-50', 'pointer-events-none');
            tree.classList.add('opacity-55', 'pointer-events-none');
        }
    }

    function toggleCollapse(id, btn) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.toggle('hidden');
        const icon = btn.querySelector('i');
        if (icon) icon.classList.toggle('rotate-180');
    }

    function toggleModule(modId, checked) {
        document.querySelectorAll(`.item-cb[data-mod-id="${modId}"]`).forEach(cb => cb.checked = checked);
        refreshCounters();
    }

    function toggleSubMenu(subId) {
        const cbs = Array.from(document.querySelectorAll(`.item-cb[data-sub-id="${subId}"]`));
        const allChecked = cbs.every(cb => cb.checked);
        cbs.forEach(cb => cb.checked = !allChecked);
        refreshCounters();
    }

    function applyPreset(preset) {
        // Ensure CUSTOM mode radio is selected
        const customRadio = document.querySelector('input[name="feature_access_mode"][value="CUSTOM"]');
        if (customRadio) {
            customRadio.checked = true;
            setAccessMode('CUSTOM');
        }

        document.querySelectorAll('.item-cb').forEach(cb => {
            const modKey = cb.dataset.modKey || '';
            const route  = (cb.dataset.route || '').toLowerCase();

            if (preset === 'all') {
                cb.checked = true;
            } else if (preset === 'none') {
                cb.checked = false;
            } else if (preset === 'fo_lite') {
                // Contoh: hanya sebagian fungsi Front Office (Reservasi, Check-In, Tamu) + Setup User
                cb.checked = (
                    (modKey === 'front_office' && (route.includes('reservation') || route.includes('check-in') || route.includes('guest')))
                    || (modKey === 'setup' && route.includes('setup/users'))
                );
            } else if (preset === 'basic') {
                cb.checked = ['dashboard', 'front_office', 'housekeeping'].includes(modKey)
                    || (modKey === 'setup' && (route.includes('setup/users') || route.includes('room') || route.includes('hotel-profile')));
            }
        });

        refreshCounters();
    }

    function refreshCounters() {
        let totalSelected = 0;
        const modTotals = {};
        const modChecked = {};

        document.querySelectorAll('.item-cb').forEach(cb => {
            const mId = cb.dataset.modId;
            modTotals[mId] = (modTotals[mId] || 0) + 1;
            if (cb.checked) {
                totalSelected++;
                modChecked[mId] = (modChecked[mId] || 0) + 1;
            }
        });

        const badge = document.getElementById('selectedCountBadge');
        if (badge) badge.textContent = totalSelected;

        Object.keys(modTotals).forEach(mId => {
            const c = modChecked[mId] || 0;
            const t = modTotals[mId] || 0;
            const counterEl = document.querySelector(`.mod-counter[data-mod-id="${mId}"]`);
            if (counterEl) counterEl.textContent = `${c} / ${t} fitur`;
            const masterCb = document.querySelector(`.module-master-cb[data-mod-id="${mId}"]`);
            if (masterCb) {
                masterCb.checked = (c === t && t > 0);
                masterCb.indeterminate = (c > 0 && c < t);
            }
        });
    }
</script>
<?= $this->endSection() ?>
