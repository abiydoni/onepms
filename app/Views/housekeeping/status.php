<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-house mr-2"></i><?= ld('App.hk_status_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= base_url('engineering/wo-create?source=HOUSEKEEPING') ?>"
           class="bg-white border border-amber-300 text-amber-800 px-3 py-2 rounded-xl font-bold text-xs hover:bg-amber-50 flex items-center gap-1.5">
            <i class="fa-solid fa-wrench"></i> <?= esc(pms_t('Lapor Engineering (WO)', 'Report to Engineering (WO)')) ?>
        </a>
        <a href="<?= base_url('engineering/room-maintenance') ?>"
           class="bg-white border border-slate-200 text-slate-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="fa-solid fa-screwdriver-wrench"></i> <?= esc(pms_t('Perawatan Kamar', 'Room Maintenance')) ?>
        </a>
        <a href="<?= base_url('housekeeping/ooo-ooi') ?>"
           class="bg-white border border-rose-200 text-rose-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-rose-50 flex items-center gap-1.5">
            <i class="cil-ban"></i> <?= ld('App.hk_ooo_ooi_title') ?> (<?= (int) ($stats['ooo'] + $stats['ooi']) ?>)
        </a>
        <a href="<?= base_url('housekeeping/status?tab=' . esc($active_tab)) ?>"
           class="bg-amber-50 border border-amber-200 text-amber-800 px-3 py-2 rounded-xl font-bold text-xs hover:bg-amber-100 flex items-center gap-1.5">
            <i class="cil-reload"></i> <?= ld('App.hk_refresh_status') ?>
        </a>
    </div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<style>
    .table-hk th, .table-hk td {
        padding: 4px 6px;
        font-size: 11px;
        border: 1px solid #e2e8f0;
    }
    @media (max-width: 1440px) {
        .table-hk th, .table-hk td {
            padding: 3px 5px;
            font-size: 10.5px;
        }
    }
    .table-hk th {
        background-color: #f8fafc;
        color: #64748b;
        font-weight: 800;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .status-vd  { background-color: #2563eb; color: #ffffff; }
    .status-vc  { background-color: #0ea5e9; color: #ffffff; }
    .status-vr  { background-color: #10b981; color: #ffffff; }
    .status-od  { background-color: #1e3a8a; color: #ffffff; }
    .status-oc  { background-color: #38bdf8; color: #0f172a; }
    .status-or  { background-color: #f97316; color: #ffffff; }
    .status-ooo { background-color: #ef4444; color: #ffffff; }
    .status-ooi { background-color: #64748b; color: #ffffff; }
</style>

<?php if (session('success')): ?>
<div class="mb-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2 text-xs font-semibold flex items-center gap-2">
    <i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span>
</div>
<?php endif; ?>

<?php if (session('error')): ?>
<div class="mb-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2 text-xs font-semibold flex items-center gap-2">
    <i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span>
</div>
<?php endif; ?>

<!-- Sub-menu Navigation Tabs -->
<div class="flex flex-wrap items-center justify-between gap-2 mb-3">
    <div class="flex flex-wrap items-center gap-1.5">
        <?php
        $tabs = [
            'map'   => ['label' => ld('App.hk_tab_map'),   'count' => (int) $stats['total_rooms'], 'icon' => 'cil-grid'],
            'dirty' => ['label' => ld('App.hk_tab_dirty'), 'count' => (int) $stats['total_dirty'], 'icon' => 'cil-x-circle'],
            'clean' => ['label' => ld('App.hk_tab_clean'), 'count' => (int) ($stats['total_clean'] + $stats['total_clean_ready']), 'icon' => 'cil-check-circle'],
            'log'   => ['label' => ld('App.hk_tab_log'),   'count' => null, 'icon' => 'cil-history'],
        ];
        foreach ($tabs as $tKey => $tMeta):
            $isAct = ($active_tab === $tKey);
        ?>
            <a href="<?= base_url('housekeeping/status?tab=' . $tKey) ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold flex items-center gap-1.5 transition-colors <?= $isAct ? 'bg-pms-primary text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
                <i class="<?= $tMeta['icon'] ?>"></i>
                <span><?= esc($tMeta['label']) ?></span>
                <?php if ($tMeta['count'] !== null): ?>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black <?= $isAct ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' ?>">
                        <?= $tMeta['count'] ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Occupancy Quick Stat -->
    <div class="flex flex-wrap items-center gap-2 text-xs font-bold bg-white border border-slate-200 px-3 py-1.5 rounded-xl">
        <span class="text-slate-500"><?= ld('App.hk_occ_rate') ?>:</span>
        <span class="text-pms-primary font-black"><?= number_format((float) $stats['occupancy_pct'], 1) ?>%</span>
        <span class="text-slate-300">|</span>
        <span class="text-emerald-700">VR: <?= (int) $stats['vr'] ?></span>
        <span class="text-blue-700">VD: <?= (int) $stats['vd'] ?></span>
        <span class="text-orange-700">Occ: <?= (int) $stats['total_occupied'] ?></span>
    </div>
</div>

<!-- Filter & Status Chips -->
<form method="get" action="<?= base_url('housekeeping/status') ?>" class="mb-3 bg-slate-50 border border-slate-200 rounded-xl p-2.5 flex flex-wrap items-center gap-2 text-xs">
    <input type="hidden" name="tab" value="<?= esc($active_tab) ?>">

    <div class="relative flex-1 min-w-[180px] max-w-xs">
        <i class="cil-search absolute left-2.5 top-2 text-slate-400"></i>
        <input type="text" name="q" value="<?= esc($filters['q']) ?>" placeholder="<?= esc(ld('App.hk_search_placeholder')) ?>"
               class="w-full pl-8 pr-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs">
    </div>

    <?php if ($active_tab !== 'log'): ?>
        <select name="room_type_id" onchange="this.form.submit()" class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold">
            <option value=""><?= ld('App.all_room_types') ?></option>
            <?php foreach ($room_types as $rt): ?>
                <option value="<?= (int) $rt['id'] ?>" <?= (int) $filters['room_type_id'] === (int) $rt['id'] ? 'selected' : '' ?>>
                    <?= esc($rt['code'] . ' — ' . $rt['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="floor_wing_id" onchange="this.form.submit()" class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold">
            <option value=""><?= ld('App.all_sections') ?></option>
            <?php foreach ($floor_wings as $fw): ?>
                <option value="<?= (int) $fw['id'] ?>" <?= (int) $filters['floor_wing_id'] === (int) $fw['id'] ? 'selected' : '' ?>>
                    <?= esc($fw['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="status_code" onchange="this.form.submit()" class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold">
            <option value=""><?= ld('App.all_statuses') ?></option>
            <?php foreach ($statuses as $st): ?>
                <option value="<?= esc($st['code']) ?>" <?= strtoupper($filters['status_code']) === strtoupper($st['code']) ? 'selected' : '' ?>>
                    <?= esc($st['code'] . ' — ' . $st['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    <?php else: ?>
        <input type="date" name="date" value="<?= esc($filters['date']) ?>" onchange="this.form.submit()"
               class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold">
    <?php endif; ?>

    <button type="submit" class="px-3 py-1.5 bg-pms-primary text-white rounded-lg font-bold hover:opacity-90">
        <?= ld('App.filter') ?>
    </button>

    <?php if ($filters['q'] !== '' || $filters['room_type_id'] !== '' || $filters['floor_wing_id'] !== '' || $filters['status_code'] !== '' || $filters['date'] !== ''): ?>
        <a href="<?= base_url('housekeeping/status?tab=' . esc($active_tab)) ?>" class="px-3 py-1.5 bg-slate-200 text-slate-700 rounded-lg font-bold hover:bg-slate-300">
            <?= ld('App.reset') ?>
        </a>
    <?php endif; ?>

    <?php if ($active_tab === 'map'): ?>
    <div class="flex flex-wrap gap-1 ml-auto">
        <?php foreach (['VR' => 'status-vr', 'VC' => 'status-vc', 'VD' => 'status-vd', 'OR' => 'status-or', 'OC' => 'status-oc', 'OD' => 'status-od', 'OOO' => 'status-ooo', 'OOI' => 'status-ooi'] as $sc => $cls): ?>
            <a href="<?= base_url('housekeeping/status?tab=map&status_code=' . ($filters['status_code'] === $sc ? '' : $sc)) ?>"
               class="<?= $cls ?> px-2 py-0.5 rounded font-black text-[10px] <?= $filters['status_code'] === $sc ? 'ring-2 ring-slate-900' : 'opacity-90 hover:opacity-100' ?>">
                <?= $sc ?> (<?= (int) ($stats[strtolower($sc)] ?? 0) ?>)
            </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</form>

<?php if ($active_tab === 'log'): ?>
    <!-- LOG STATUS KAMAR -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                        <th class="py-2.5 px-3"><?= ld('App.time') ?></th>
                        <th class="py-2.5 px-3"><?= ld('App.room_short') ?></th>
                        <th class="py-2.5 px-3"><?= ld('App.room_type_short') ?></th>
                        <th class="py-2.5 px-3"><?= ld('App.hk_status_transition') ?></th>
                        <th class="py-2.5 px-3"><?= ld('App.source_label') ?></th>
                        <th class="py-2.5 px-3"><?= ld('App.notes') ?></th>
                        <th class="py-2.5 px-3"><?= ld('App.user_actor') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-10 text-slate-400">
                                <i class="cil-history text-3xl block mb-1"></i>
                                <?= ld('App.hk_no_status_logs') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $lg): ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2 px-3 font-mono text-[11px] text-slate-500 whitespace-nowrap">
                                <?= $lg['created_at'] ? date('d/m/Y H:i', strtotime($lg['created_at'])) : '—' ?>
                            </td>
                            <td class="py-2 px-3 font-black text-slate-800 whitespace-nowrap">
                                <?= esc($lg['room_number'] ?: '—') ?>
                            </td>
                            <td class="py-2 px-3 text-slate-600 whitespace-nowrap">
                                <?= esc($lg['room_type_name'] ?: ($lg['room_type_code'] ?: '—')) ?>
                            </td>
                            <td class="py-2 px-3 whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <?php if (! empty($lg['old_status_code'])): ?>
                                        <span class="px-2 py-0.5 rounded font-black text-[10px] status-<?= strtolower($lg['old_status_code']) ?>"><?= esc($lg['old_status_code']) ?></span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-400 text-[10px] font-bold">—</span>
                                    <?php endif; ?>
                                    <span class="text-slate-400">&rarr;</span>
                                    <span class="px-2 py-0.5 rounded font-black text-[10px] status-<?= strtolower($lg['new_status_code']) ?>"><?= esc($lg['new_status_code']) ?></span>
                                </div>
                            </td>
                            <td class="py-2 px-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px] font-bold">
                                    <?= esc($lg['source']) ?>
                                </span>
                            </td>
                            <td class="py-2 px-3 text-slate-600">
                                <?= esc($lg['notes'] ?: '—') ?>
                            </td>
                            <td class="py-2 px-3 text-slate-700 font-semibold whitespace-nowrap">
                                <?= esc($lg['changed_by_name'] ?: ($lg['changed_by_username'] ?: 'System')) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php else: ?>
    <!-- BULK ACTION FORM WRAPPER -->
    <form id="hk-bulk-form" method="post" action="<?= base_url('housekeeping/status/bulk-update') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="return_tab" value="<?= esc($active_tab) ?>">
        <input type="hidden" name="target_action" id="hk-bulk-target" value="">

        <div class="mb-2 flex flex-wrap items-center justify-between gap-2 bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
            <div class="flex items-center gap-2 text-slate-600 font-semibold">
                <label class="inline-flex items-center gap-1.5 cursor-pointer font-bold text-slate-700">
                    <input type="checkbox" id="hk-check-all" onchange="hkToggleAllRooms(this)" class="w-4 h-4 rounded accent-pms-primary">
                    <span><?= ld('App.select_all') ?></span>
                </label>
                <span id="hk-selected-count" class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold">0 <?= ld('App.selected_unit') ?></span>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" onclick="hkSubmitBulk('SMART_CLEAN', '<?= esc(ld('App.hk_bulk_confirm_clean'), 'js') ?>')"
                        class="px-3 py-1.5 rounded-lg bg-sky-600 text-white font-bold hover:bg-sky-700 flex items-center gap-1">
                    <i class="cil-check"></i> <?= ld('App.hk_mark_clean') ?>
                </button>
                <button type="button" onclick="hkSubmitBulk('SMART_READY', '<?= esc(ld('App.hk_bulk_confirm_ready'), 'js') ?>')"
                        class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white font-bold hover:bg-emerald-700 flex items-center gap-1">
                    <i class="cil-check-circle"></i> <?= ld('App.hk_mark_ready') ?>
                </button>
                <button type="button" onclick="hkSubmitBulk('SMART_DIRTY', '<?= esc(ld('App.hk_bulk_confirm_dirty'), 'js') ?>')"
                        class="px-3 py-1.5 rounded-lg bg-blue-600 text-white font-bold hover:bg-blue-700 flex items-center gap-1">
                    <i class="cil-x"></i> <?= ld('App.hk_mark_dirty') ?>
                </button>
            </div>
        </div>

        <!-- Room Status Grid -->
        <div class="bg-white border border-slate-200 shadow-sm overflow-x-auto rounded-xl">
            <table class="table-hk w-full text-left border-collapse">
                <thead>
                    <tr>
                        <th colspan="6" class="text-center bg-blue-50"><?= ld('App.hk_group_room') ?></th>
                        <th colspan="7" class="text-center bg-indigo-50"><?= ld('App.hk_group_guest') ?></th>
                        <th colspan="3" class="text-center bg-slate-50"><?= ld('App.hk_group_info') ?></th>
                    </tr>
                    <tr>
                        <th class="w-7 text-center">#</th>
                        <th><?= ld('App.room_short') ?></th>
                        <th class="w-14 text-center"><?= ld('App.status') ?></th>
                        <th class="w-8 text-center">H/K</th>
                        <th><?= ld('App.room_type_short') ?></th>
                        <th><?= ld('App.section_label') ?></th>

                        <th class="w-14 text-center">E/A</th>
                        <th class="w-12 text-center">E/D</th>
                        <th class="w-10 text-center">X-Bed</th>
                        <th class="min-w-[130px]"><?= ld('App.guest_name') ?></th>
                        <th class="w-10 text-center">Pax</th>
                        <th class="w-10 text-center">Child</th>
                        <th><?= ld('App.checkin_remark') ?></th>

                        <th><?= ld('App.hk_room_info') ?></th>
                        <th>Legend</th>
                        <th class="w-12 text-center"><?= ld('App.nights_col') ?></th>
                    </tr>
                </thead>
                <tbody class="text-slate-700 font-medium">
                    <?php if (empty($rooms)): ?>
                        <tr>
                            <td colspan="16" class="text-center py-10 text-slate-400">
                                <?= ld('App.no_data') ?>
                            </td>
                        </tr>
                    <?php else: ?>
                    <?php foreach ($rooms as $r): ?>
                    <tr class="hover:bg-slate-50">
                        <td class="text-center">
                            <input type="checkbox" name="room_ids[]" value="<?= (int) $r['id'] ?>" onchange="hkUpdateSelectedCount()"
                                   class="hk-room-cb w-3.5 h-3.5 rounded accent-pms-primary">
                        </td>
                        <td class="font-black text-slate-900 text-sm whitespace-nowrap">
                            <?= esc($r['room_number']) ?>
                            <?php if (! empty($r['open_tasks'])): ?>
                                <a href="<?= base_url('housekeeping/task-list?q=' . urlencode((string) $r['room_number'])) ?>"
                                   class="ml-1 px-1 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold hover:bg-amber-200" title="Open HK Tasks"><?= (int) $r['open_tasks'] ?>T</a>
                            <?php endif; ?>
                        </td>
                        <td class="p-0 text-center">
                            <button type="button"
                                    onclick="openStatusModal(<?= (int) $r['id'] ?>, '<?= esc($r['status_code'], 'js') ?>', '<?= esc($r['room_number'], 'js') ?>', <?= ! empty($r['is_occupied']) ? 'true' : 'false' ?>)"
                                    class="w-full h-full py-1.5 font-black tracking-widest status-<?= strtolower($r['status_code']) ?> hover:opacity-85 transition-opacity">
                                <?= esc($r['status_code']) ?>
                            </button>
                        </td>
                        <td class="text-center font-bold text-slate-500"><?= esc($r['hk']) ?></td>
                        <td class="text-slate-700 whitespace-nowrap"><?= esc($r['type_name'] ?? '—') ?></td>
                        <td class="text-slate-500 whitespace-nowrap"><?= esc($r['floor_wing_name'] ?: ($r['floor'] ?: '—')) ?></td>

                        <td class="text-center text-rose-700 font-bold <?= $r['ea'] ? 'bg-rose-50' : '' ?> whitespace-nowrap"><?= esc($r['ea']) ?></td>
                        <td class="text-center font-bold <?= $r['ed'] === 'TODAY' ? 'bg-cyan-100 text-cyan-900' : 'text-slate-500' ?> whitespace-nowrap"><?= esc($r['ed']) ?></td>
                        <td class="text-center font-bold"><?= esc((string) $r['xbed']) ?></td>
                        <td class="text-slate-800 whitespace-nowrap">
                            <?php if (! empty($r['reservation_id'])): ?>
                                <a href="<?= base_url('front-office/reservation/' . (int) $r['reservation_id']) ?>" class="font-bold text-slate-800 hover:text-pms-primary hover:underline">
                                    <?= esc($r['guest_name']) ?>
                                </a>
                            <?php else: ?>
                                <span class="italic text-slate-500"><?= esc($r['guest_name']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-center font-bold"><?= esc((string) $r['pax']) ?></td>
                        <td class="text-center"><?= esc((string) $r['child']) ?></td>
                        <td class="text-[11px] text-rose-700 max-w-xs truncate" title="<?= esc($r['remark']) ?>"><?= esc($r['remark']) ?></td>

                        <td class="text-[11px] text-slate-600 max-w-xs truncate" title="<?= esc($r['room_info']) ?>"><?= esc($r['room_info']) ?></td>
                        <td class="font-bold text-[10px] text-indigo-700 whitespace-nowrap"><?= esc($r['legend']) ?></td>
                        <td class="text-center font-bold"><?= esc((string) $r['nights']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>

    <!-- Live Summary Footer -->
    <div class="mt-3 bg-slate-50 border border-slate-200 rounded-xl p-3 text-[11px] font-bold text-slate-700 shadow-sm">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-x-6 gap-y-1.5">
            <div class="flex justify-between border-b border-slate-200/70 pb-1"><span><?= ld('App.hk_total_rooms') ?></span> <span class="font-black text-slate-900"><?= (int) $stats['total_rooms'] ?></span></div>
            <div class="flex justify-between border-b border-slate-200/70 pb-1"><span>Vacant Dirty (VD)</span> <span class="font-black text-blue-700"><?= (int) $stats['vd'] ?></span></div>
            <div class="flex justify-between border-b border-slate-200/70 pb-1"><span>Expected Arrival</span> <span class="font-black text-rose-600"><?= (int) $stats['expected_arrival'] ?></span></div>
            <div class="flex justify-between border-b border-slate-200/70 pb-1"><span>In House Pax</span> <span class="font-black text-slate-900"><?= (int) $stats['in_house_pax'] ?></span></div>
            <div class="flex justify-between border-b border-slate-200/70 pb-1"><span>Group In House</span> <span class="font-black"><?= (int) $stats['group_in_house'] ?></span></div>
            <div class="flex justify-between border-b border-slate-200/70 pb-1"><span>Compliment</span> <span class="font-black"><?= (int) $stats['compliment'] ?></span></div>

            <div class="flex justify-between"><span>Clean (VC+OC)</span> <span class="font-black text-sky-700"><?= (int) $stats['total_clean'] ?></span></div>
            <div class="flex justify-between"><span>Vacant Clean (VC)</span> <span class="font-black"><?= (int) $stats['vc'] ?></span></div>
            <div class="flex justify-between"><span>Expected Departure</span> <span class="font-black text-cyan-700"><?= (int) $stats['expected_departure'] ?></span></div>
            <div class="flex justify-between"><span>Check In Today Pax</span> <span class="font-black"><?= (int) $stats['check_in_pax'] ?></span></div>
            <div class="flex justify-between"><span>Occupied Dirty (OD)</span> <span class="font-black text-indigo-800"><?= (int) $stats['od'] ?></span></div>
            <div class="flex justify-between"><span>House Use</span> <span class="font-black"><?= (int) $stats['house_use'] ?></span></div>

            <div class="flex justify-between"><span>Clean Ready (VR+OR)</span> <span class="font-black text-emerald-700"><?= (int) $stats['total_clean_ready'] ?></span></div>
            <div class="flex justify-between"><span>Vacant Ready (VR)</span> <span class="font-black text-emerald-700"><?= (int) $stats['vr'] ?></span></div>
            <div class="flex justify-between"><span>Extra Bed</span> <span class="font-black"><?= (int) $stats['extra_bed'] ?></span></div>
            <div class="flex justify-between"><span>Check Out Today Pax</span> <span class="font-black"><?= (int) $stats['check_out_pax'] ?></span></div>
            <div class="flex justify-between"><span>Occupied Clean (OC)</span> <span class="font-black"><?= (int) $stats['oc'] ?></span></div>
            <div class="flex justify-between"><span>Out of Order (OOO)</span> <span class="font-black text-rose-600"><?= (int) $stats['ooo'] ?></span></div>

            <div class="flex justify-between"><span>Total Dirty</span> <span class="font-black text-blue-700"><?= (int) $stats['total_dirty'] ?></span></div>
            <div class="flex justify-between"><span>Total Vacant</span> <span class="font-black"><?= (int) $stats['total_vacant'] ?></span></div>
            <div class="flex justify-between"><span>Total Occupied</span> <span class="font-black text-orange-700"><?= (int) $stats['total_occupied'] ?></span></div>
            <div class="flex justify-between"><span>Occupied Ready (OR)</span> <span class="font-black"><?= (int) $stats['or'] ?></span></div>
            <div class="flex justify-between"><span>Out of Inventory (OOI)</span> <span class="font-black text-slate-600"><?= (int) $stats['ooi'] ?></span></div>
            <div class="flex justify-between"><span><?= ld('App.hk_occ_rate') ?></span> <span class="font-black text-pms-primary"><?= number_format((float) $stats['occupancy_pct'], 1) ?>%</span></div>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal: Change Room Status -->
<div id="modal-status" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm">
                <i class="cil-color-palette mr-1.5"></i><?= ld('App.hk_update_status_title') ?> <span id="modal-room-number" class="text-pms-primary font-black"></span>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-status')" class="text-slate-400 hover:text-slate-700 p-1"><i class="cil-x"></i></button>
        </div>
        <form id="form-status" onsubmit="submitStatusForm(event)" class="p-5 space-y-4 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="room_id" id="modal-room-id">

            <div id="modal-occ-warning" class="hidden px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold">
                <i class="cil-info mr-1"></i> <?= ld('App.hk_occupied_status_note') ?>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-2"><?= ld('App.hk_select_new_status') ?></label>
                <div class="grid grid-cols-2 gap-2">
                    <?php foreach ($statuses as $st): ?>
                        <?php $sc = strtoupper((string) $st['code']); ?>
                        <label data-status-code="<?= esc($sc) ?>"
                               class="hk-st-opt flex items-center gap-2 p-2 rounded-xl border border-slate-200 cursor-pointer hover:bg-slate-50 transition-colors">
                            <input type="radio" name="status_id" value="<?= (int) $st['id'] ?>" class="accent-pms-primary">
                            <span class="inline-block px-2 py-0.5 text-[10px] font-black rounded status-<?= strtolower($sc) ?>"><?= esc($sc) ?></span>
                            <span class="text-[11px] font-bold text-slate-600 truncate"><?= esc($st['name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <input type="text" name="notes" id="modal-status-notes" placeholder="<?= esc(ld('App.hk_status_notes_ph')) ?>"
                       class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-status')" class="px-4 py-2 rounded-xl font-bold bg-slate-100 text-slate-600 hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" id="btn-save-status" class="pms-gradient px-5 py-2 rounded-xl shadow font-bold text-white flex items-center gap-1.5">
                    <i class="cil-check"></i> <?= ld('App.save') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openStatusModal(roomId, currentCode, roomNumber, isOccupied) {
    document.getElementById('modal-room-id').value = roomId;
    document.getElementById('modal-room-number').textContent = '#' + roomNumber;
    document.getElementById('modal-status-notes').value = '';

    var warnEl = document.getElementById('modal-occ-warning');
    if (warnEl) warnEl.classList.toggle('hidden', !isOccupied);

    document.querySelectorAll('.hk-st-opt').forEach(function(lbl) {
        var code = (lbl.getAttribute('data-status-code') || '').toUpperCase();
        var inp  = lbl.querySelector('input[name="status_id"]');
        var occCodes = ['OD', 'OC', 'OR'];
        var allowed = isOccupied ? occCodes.includes(code) : !occCodes.includes(code);

        lbl.classList.toggle('opacity-40', !allowed);
        lbl.classList.toggle('pointer-events-none', !allowed);
        if (inp) {
            inp.disabled = !allowed;
            inp.checked  = (code === currentCode.toUpperCase());
        }
    });

    pmsOpenModal('modal-status');
}

async function submitStatusForm(e) {
    e.preventDefault();
    var form = e.target;
    var btn  = document.getElementById('btn-save-status');
    btn.disabled = true;

    try {
        var response = await fetch('<?= base_url('housekeeping/status/update-ajax') ?>', {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        var result = await response.json();
        if (result.status === 'success') {
            pmsCloseModal('modal-status');
            window.location.reload();
        } else {
            Swal.fire({ icon: 'error', title: 'Error', text: result.message || '<?= esc(ld('App.save_error'), 'js') ?>' });
        }
    } catch (err) {
        Swal.fire({ icon: 'error', title: 'Error', text: '<?= esc(ld('App.server_connect_error'), 'js') ?>' });
    } finally {
        btn.disabled = false;
    }
}

function hkToggleAllRooms(master) {
    document.querySelectorAll('.hk-room-cb').forEach(function(cb) {
        cb.checked = master.checked;
    });
    hkUpdateSelectedCount();
}

function hkUpdateSelectedCount() {
    var cnt = document.querySelectorAll('.hk-room-cb:checked').length;
    var el  = document.getElementById('hk-selected-count');
    if (el) el.textContent = cnt + ' <?= esc(ld('App.selected_unit'), 'js') ?>';
}

function hkSubmitBulk(targetAction, confirmMsg) {
    var cnt = document.querySelectorAll('.hk-room-cb:checked').length;
    if (cnt === 0) {
        Swal.fire({ icon: 'warning', title: '<?= esc(ld('App.attention'), 'js') ?>', text: '<?= esc(ld('App.err_hk_select_rooms'), 'js') ?>' });
        return;
    }
    Swal.fire({
        title: confirmMsg,
        html: '<b>' + cnt + '</b> <?= esc(ld('App.rooms_unit'), 'js') ?>',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: '<?= esc(ld('App.yes_proceed'), 'js') ?>',
        cancelButtonText: '<?= esc(ld('App.cancel'), 'js') ?>'
    }).then(function(res) {
        if (res.isConfirmed) {
            document.getElementById('hk-bulk-target').value = targetAction;
            document.getElementById('hk-bulk-form').submit();
        }
    });
}
</script>
<?= $this->endSection() ?>
