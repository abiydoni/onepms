<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-task mr-2"></i><?= ld('App.hk_assign_task_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('housekeeping/status?tab=map') ?>"
       class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-house"></i> <?= ld('App.hk_tab_map') ?>
    </a>
    <a href="<?= base_url('housekeeping/task-list') ?>"
       class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-list"></i> <?= ld('App.hk_task_list_title') ?>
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

<div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <!-- Left: Room Selection & Bulk Assign (8 cols) -->
    <div class="lg:col-span-8 space-y-4">
        <form method="get" action="<?= base_url('housekeeping/assign-task') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 flex flex-wrap items-center gap-2">
            <?php
                $groups = [
                    'dirty'    => ld('App.hk_filter_dirty_rooms'),
                    'occupied' => ld('App.hk_filter_occupied_rooms'),
                    'vacant'   => ld('App.hk_filter_vacant_rooms'),
                    'all'      => ld('App.all'),
                ];
            ?>
            <?php foreach ($groups as $gk => $gl): ?>
                <a href="<?= base_url('housekeeping/assign-task?status_group=' . $gk . ($floor_wing_id !== '' ? '&floor_wing_id=' . urlencode($floor_wing_id) : '')) ?>"
                   class="px-3 py-1.5 rounded-xl text-xs font-bold <?= $status_group === $gk ? 'bg-pms-primary text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    <?= esc($gl) ?>
                </a>
            <?php endforeach; ?>

            <select name="floor_wing_id" onchange="this.form.submit()" class="ml-auto px-3 py-1.5 rounded-xl border border-slate-200 text-xs bg-white">
                <option value=""><?= ld('App.all') ?> <?= ld('App.floor') ?></option>
                <?php foreach ($floors as $fl): ?>
                    <option value="<?= (int) $fl['id'] ?>" <?= (string) $floor_wing_id === (string) $fl['id'] ? 'selected' : '' ?>><?= esc($fl['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="status_group" value="<?= esc($status_group) ?>">
        </form>

        <!-- Bulk Assign Form -->
        <form method="post" action="<?= base_url('housekeeping/assign-task/bulk') ?>" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <?= csrf_field() ?>
            <div class="p-3.5 bg-slate-50 border-b border-slate-200 grid grid-cols-1 md:grid-cols-4 gap-2 text-xs">
                <select name="assigned_to" required class="px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
                    <option value="">— <?= ld('App.hk_select_attendant') ?> —</option>
                    <?php foreach ($staff as $u): ?>
                        <option value="<?= (int) $u['id'] ?>">
                            <?= esc($u['full_name']) ?><?= ! empty($u['role_names']) ? ' [' . esc($u['role_names']) . ']' : '' ?> (<?= (int) $u['pending_cnt'] + (int) $u['progress_cnt'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <select name="task_type" class="px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <?php foreach ($task_options as $opt): ?>
                        <option value="<?= esc($opt['code']) ?>"><?= esc($opt['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="priority" class="px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <?php foreach ($priorities as $pr): ?>
                        <option value="<?= $pr ?>" <?= $pr === 'Normal' ? 'selected' : '' ?>><?= $pr ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="pms-gradient px-4 py-2 rounded-xl font-bold flex items-center justify-center gap-1.5">
                    <i class="cil-task"></i> <?= ld('App.hk_assign_selected') ?>
                </button>
                <div class="md:col-span-4">
                    <input type="text" name="notes" placeholder="<?= esc(ld('App.hk_assign_notes_ph')) ?>"
                           class="w-full px-3 py-1.5 border border-slate-200 rounded-xl text-xs">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50/70 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                            <th class="py-2.5 px-3 w-10">
                                <input type="checkbox" id="chk-all-rooms" onchange="document.querySelectorAll('.chk-room').forEach(c => c.checked = this.checked)">
                            </th>
                            <th class="py-2.5 px-3"><?= ld('App.room_short') ?></th>
                            <th class="py-2.5 px-3"><?= ld('App.floor') ?></th>
                            <th class="py-2.5 px-3 w-20"><?= ld('App.status') ?></th>
                            <th class="py-2.5 px-3">Front Office</th>
                            <th class="py-2.5 px-3"><?= ld('App.hk_active_tasks') ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <?php if (empty($rooms)): ?>
                            <tr><td colspan="6" class="text-center py-8 text-slate-400"><?= ld('App.hk_no_rooms_match') ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($rooms as $r): ?>
                            <?php
                                $rTasks = $open_by_room[(int) $r['id']] ?? [];
                                $fo     = $r['fo_info'] ?? null;
                            ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-2.5 px-3">
                                    <input type="checkbox" name="room_ids[]" value="<?= (int) $r['id'] ?>" class="chk-room rounded">
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="font-black text-slate-800">#<?= esc($r['room_number']) ?></span>
                                    <span class="text-[11px] text-slate-400 ml-1"><?= esc($r['room_type_name'] ?? '') ?></span>
                                </td>
                                <td class="py-2.5 px-3 text-slate-500 whitespace-nowrap"><?= esc($r['floor_wing_name'] ?? '—') ?></td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-black text-white" style="background-color: <?= esc($r['status_hex'] ?? '#64748b') ?>">
                                        <?= esc($r['status_code'] ?? '—') ?>
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 whitespace-nowrap">
                                    <?php if ($fo): ?>
                                        <?php
                                            $foCls = $fo['fo_badge'] === 'DUE_OUT' ? 'bg-rose-100 text-rose-700' : ($fo['fo_badge'] === 'EA_TODAY' ? 'bg-purple-100 text-purple-700' : 'bg-sky-100 text-sky-700');
                                            $foLbl = $fo['fo_badge'] === 'DUE_OUT' ? 'DUE OUT' : ($fo['fo_badge'] === 'EA_TODAY' ? 'EA TODAY' : 'IN-HOUSE');
                                        ?>
                                        <span class="px-1.5 py-0.5 rounded text-[9.5px] font-black <?= $foCls ?>"><?= $foLbl ?></span>
                                        <a href="<?= base_url('front-office/reservation/' . (int) $fo['reservation_id']) ?>" class="ml-1 text-[10.5px] font-semibold text-slate-700 hover:text-pms-primary hover:underline">
                                            <?= esc($fo['guest_name'] ?: $fo['booking_code']) ?>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-[10px] text-slate-400">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2.5 px-3">
                                    <?php if (empty($rTasks)): ?>
                                        <span class="text-[11px] text-slate-400">—</span>
                                    <?php else: ?>
                                        <div class="flex flex-wrap gap-1">
                                            <?php foreach ($rTasks as $ot): ?>
                                                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 text-[10px] font-bold">
                                                    <?= esc($ot['task_type']) ?><?= ! empty($ot['attendant_name']) ? ' • ' . esc($ot['attendant_name']) : '' ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </form>
    </div>

    <!-- Right: Attendant Workload Board (4 cols) -->
    <div class="lg:col-span-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-black text-slate-700 text-xs uppercase tracking-wider"><i class="cil-people mr-1.5"></i><?= ld('App.hk_attendant_workload') ?></h3>
                <span class="text-[10px] font-bold text-slate-400 font-mono"><?= date('d/m/Y', strtotime($business_date ?? date('Y-m-d'))) ?></span>
            </div>
            <div class="divide-y divide-slate-100 max-h-[540px] overflow-y-auto">
                <?php foreach ($staff as $st): ?>
                <div class="px-4 py-2.5 flex items-center justify-between text-xs hover:bg-slate-50/70">
                    <div class="min-w-0 pr-2">
                        <div class="font-bold text-slate-800 truncate"><?= esc($st['full_name']) ?></div>
                        <div class="text-[10px] text-slate-400 truncate">
                            <?= esc($st['role_names'] ?: $st['username']) ?><?= ! empty($st['shift']) ? ' • ' . esc($st['shift']) : '' ?>
                        </div>
                    </div>
                    <div class="flex items-center gap-1 text-[10px] font-bold flex-shrink-0">
                        <a href="<?= base_url('housekeeping/task-list?assigned_to=' . (int) $st['id'] . '&status=Pending') ?>" class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 hover:bg-amber-100" title="Pending"><?= (int) $st['pending_cnt'] ?> P</a>
                        <a href="<?= base_url('housekeeping/task-list?assigned_to=' . (int) $st['id'] . '&status=In+Progress') ?>" class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 hover:bg-blue-100" title="In Progress"><?= (int) $st['progress_cnt'] ?> IP</a>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700" title="Completed Today"><?= (int) $st['done_cnt'] ?> OK</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
