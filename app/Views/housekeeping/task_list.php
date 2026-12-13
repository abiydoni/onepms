<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-list mr-2"></i><?= ld('App.hk_task_list_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('housekeeping/status?tab=map') ?>"
       class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-house"></i> <?= ld('App.hk_tab_map') ?>
    </a>
    <a href="<?= base_url('housekeeping/assign-task') ?>"
       class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-task"></i> <?= ld('App.hk_assign_task_title') ?>
    </a>
    <button type="button" onclick="openCreateTaskModal()"
            class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
        <i class="cil-plus"></i> <?= ld('App.hk_add_task') ?>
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

<!-- KPI Strip -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_kpi_pending') ?></div>
        <div class="text-2xl font-black text-amber-600 mt-1"><?= (int) ($kpi['pending'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_kpi_in_progress') ?></div>
        <div class="text-2xl font-black text-blue-600 mt-1"><?= (int) ($kpi['in_progress'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_kpi_completed_today') ?></div>
        <div class="text-2xl font-black text-emerald-600 mt-1"><?= (int) ($kpi['completed_today'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_kpi_urgent_open') ?></div>
        <div class="text-2xl font-black text-rose-600 mt-1"><?= (int) ($kpi['urgent_open'] ?? 0) ?></div>
    </div>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= base_url('housekeeping/task-list') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 mb-4 flex flex-wrap items-center gap-2">
    <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="<?= esc(ld('App.search_placeholder')) ?>"
           class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs w-44 focus:outline-none focus:border-pms-primary">
    <select name="status" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.status') ?></option>
        <?php foreach (['Pending', 'In Progress', 'Completed'] as $st): ?>
            <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
    </select>
    <select name="priority" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.hk_priority') ?></option>
        <?php foreach ($priorities as $pr): ?>
            <option value="<?= $pr ?>" <?= ($filters['priority'] ?? '') === $pr ? 'selected' : '' ?>><?= $pr ?></option>
        <?php endforeach; ?>
    </select>
    <select name="assigned_to" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.hk_attendant') ?></option>
        <option value="unassigned" <?= ($filters['assigned_to'] ?? '') === 'unassigned' ? 'selected' : '' ?>>— <?= ld('App.hk_unassigned') ?> —</option>
        <?php foreach ($staff as $u): ?>
            <option value="<?= (int) $u['id'] ?>" <?= (string) ($filters['assigned_to'] ?? '') === (string) $u['id'] ? 'selected' : '' ?>>
                <?= esc($u['full_name']) ?><?= ! empty($u['role_names']) ? ' (' . esc($u['role_names']) . ')' : '' ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="task_type" class="px-3 py-1.5 rounded-xl border border-slate-200 text-xs bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.hk_task_type') ?></option>
        <?php foreach ($task_options as $opt): ?>
            <option value="<?= esc($opt['code']) ?>" <?= ($filters['task_type'] ?? '') === $opt['code'] ? 'selected' : '' ?>><?= esc($opt['label']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-pms-primary text-white text-xs font-bold hover:opacity-90">
        <i class="cil-filter mr-1"></i><?= ld('App.filter') ?>
    </button>
    <a href="<?= base_url('housekeeping/task-list') ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-500 text-xs font-semibold hover:bg-slate-50">
        <?= ld('App.reset') ?>
    </a>
</form>

<!-- Tasks Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3"><?= ld('App.room_short') ?></th>
                    <th class="py-2.5 px-3">Front Office</th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_task_type') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.hk_priority') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_attendant') ?></th>
                    <th class="py-2.5 px-3 w-28"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_timeline') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.notes') ?></th>
                    <th class="py-2.5 px-3 text-right w-48"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($tasks)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-10 text-slate-400">
                            <i class="cil-task text-3xl block mb-1"></i>
                            <?= ld('App.hk_no_tasks') ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php
                        $taskLabelMap = [];
                        foreach ($task_options as $opt) {
                            $taskLabelMap[$opt['code']] = $opt['label'];
                        }
                    ?>
                    <?php foreach ($tasks as $t): ?>
                    <?php
                        $prioCls = match ($t['priority'] ?? 'Normal') {
                            'Urgent' => 'bg-rose-100 text-rose-700',
                            'High'   => 'bg-orange-100 text-orange-700',
                            'Low'    => 'bg-slate-100 text-slate-600',
                            default  => 'bg-blue-50 text-blue-700',
                        };
                        $statCls = match ($t['status'] ?? 'Pending') {
                            'Completed'   => 'bg-emerald-50 text-emerald-700',
                            'In Progress' => 'bg-blue-50 text-blue-700',
                            default       => 'bg-amber-50 text-amber-700',
                        };
                        $fo = $t['fo_info'] ?? null;
                    ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <div class="flex items-center gap-1.5">
                                <a href="<?= base_url('housekeeping/status?tab=map&q=' . urlencode((string) ($t['room_number'] ?? ''))) ?>"
                                   class="font-black text-slate-800 hover:text-pms-primary hover:underline">#<?= esc($t['room_number'] ?: '—') ?></a>
                                <?php if (! empty($t['room_status_code'])): ?>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-black text-white" style="background-color: <?= esc($t['room_status_hex'] ?? '#64748b') ?>" title="<?= esc($t['room_status_name'] ?? '') ?>">
                                        <?= esc($t['room_status_code']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="text-[10px] text-slate-400"><?= esc($t['room_type_name'] ?: ($t['room_type_code'] ?: '')) ?></div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <?php if ($fo): ?>
                                <?php
                                    $foCls = match ($fo['fo_badge']) {
                                        'DUE_OUT'  => 'bg-rose-100 text-rose-700',
                                        'EA_TODAY' => 'bg-purple-100 text-purple-700',
                                        default    => 'bg-sky-100 text-sky-700',
                                    };
                                    $foLbl = match ($fo['fo_badge']) {
                                        'DUE_OUT'  => 'DUE OUT',
                                        'EA_TODAY' => 'EA TODAY',
                                        default    => 'IN-HOUSE',
                                    };
                                ?>
                                <span class="px-1.5 py-0.5 rounded text-[9.5px] font-black <?= $foCls ?>"><?= $foLbl ?></span>
                                <a href="<?= base_url('front-office/reservation/' . (int) $fo['reservation_id']) ?>"
                                   class="block text-[10.5px] font-bold text-slate-700 hover:text-pms-primary hover:underline mt-0.5">
                                    <?= esc($fo['guest_name'] ?: $fo['booking_code']) ?>
                                </a>
                            <?php else: ?>
                                <span class="text-[10px] text-slate-400">Vacant</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 font-bold text-slate-800 whitespace-nowrap">
                            <?= esc($taskLabelMap[$t['task_type']] ?? $t['task_type']) ?>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $prioCls ?>"><?= esc($t['priority'] ?: 'Normal') ?></span>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <?php if (! empty($t['attendant_name'])): ?>
                                <span class="font-semibold text-slate-700"><?= esc($t['attendant_name']) ?></span>
                            <?php else: ?>
                                <span class="text-slate-400 italic"><?= ld('App.hk_unassigned') ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $statCls ?>"><?= esc($t['status']) ?></span>
                        </td>
                        <td class="py-2.5 px-3 text-[11px] text-slate-500 whitespace-nowrap font-mono">
                            <?php if (! empty($t['started_at'])): ?>
                                <div>Start: <?= date('d/m H:i', strtotime($t['started_at'])) ?></div>
                            <?php endif; ?>
                            <?php if (! empty($t['completed_at'])): ?>
                                <div class="text-emerald-600">Done: <?= date('d/m H:i', strtotime($t['completed_at'])) ?></div>
                            <?php elseif (empty($t['started_at']) && ! empty($t['created_at'])): ?>
                                <div>Cr: <?= date('d/m H:i', strtotime($t['created_at'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 text-[11px] text-slate-600 max-w-xs truncate" title="<?= esc($t['notes'] ?? '') ?>">
                            <?= esc($t['notes'] ?: '—') ?>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <?php if ($t['status'] === 'Pending'): ?>
                                    <form method="post" action="<?= base_url('housekeeping/task-list/start/' . (int) $t['id']) ?>" class="inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-blue-600 text-white text-[10px] font-bold hover:bg-blue-700" title="<?= esc(ld('App.hk_start_task')) ?>">
                                            <i class="cil-media-play"></i> <?= ld('App.hk_start') ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($t['status'] !== 'Completed'): ?>
                                    <form method="post" action="<?= base_url('housekeeping/task-list/complete/' . (int) $t['id']) ?>" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="auto_clean" value="1">
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-emerald-600 text-white text-[10px] font-bold hover:bg-emerald-700" title="<?= esc(ld('App.hk_complete_task')) ?>">
                                            <i class="cil-check"></i> <?= ld('App.hk_done') ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <button type="button" onclick='openEditTaskModal(<?= json_encode($t, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="p-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50" title="<?= esc(ld('App.edit')) ?>">
                                    <i class="cil-pencil"></i>
                                </button>
                                <form method="post" action="<?= base_url('housekeeping/task-list/delete/' . (int) $t['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete'), 'js') ?>', icon: 'warning', confirmText: '<?= esc(ld('App.delete'), 'js') ?>' })">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="p-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50" title="<?= esc(ld('App.delete')) ?>">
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

<!-- Create / Edit Task Modal -->
<div id="modal-hk-task" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="modal-task-title" class="font-black text-slate-800 text-sm"><?= ld('App.hk_add_task') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-hk-task')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-hk-task" method="post" action="<?= base_url('housekeeping/task-list/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div id="field-task-room">
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_short') ?> *</label>
                <select name="room_id" id="task-room-id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="">— <?= ld('App.select') ?> —</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= (int) $r['id'] ?>">#<?= esc($r['room_number']) ?> — <?= esc($r['room_type_name'] ?? '') ?> (<?= esc($r['status_code'] ?? '') ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_task_type') ?> *</label>
                    <select name="task_type" id="task-type" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($task_options as $opt): ?>
                            <option value="<?= esc($opt['code']) ?>"><?= esc($opt['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_priority') ?></label>
                    <select name="priority" id="task-priority" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($priorities as $pr): ?>
                            <option value="<?= $pr ?>" <?= $pr === 'Normal' ? 'selected' : '' ?>><?= $pr ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_attendant') ?></label>
                    <select name="assigned_to" id="task-assigned" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— <?= ld('App.hk_unassigned') ?> —</option>
                        <?php foreach ($staff as $u): ?>
                            <option value="<?= (int) $u['id'] ?>"><?= esc($u['full_name']) ?><?= ! empty($u['role_names']) ? ' — ' . esc($u['role_names']) : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="field-task-status" class="hidden">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="status" id="task-status" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="Pending">Pending</option>
                        <option value="In Progress">In Progress</option>
                        <option value="Completed">Completed</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <textarea name="notes" id="task-notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-hk-task')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function openCreateTaskModal() {
    document.getElementById('modal-task-title').textContent = '<?= esc(ld('App.hk_add_task'), 'js') ?>';
    document.getElementById('form-hk-task').action = '<?= base_url('housekeeping/task-list/store') ?>';
    document.getElementById('field-task-room').classList.remove('hidden');
    document.getElementById('task-room-id').required = true;
    document.getElementById('field-task-status').classList.add('hidden');
    document.getElementById('task-room-id').value = '';
    const tt = document.getElementById('task-type');
    if (tt.options.length > 0) tt.selectedIndex = 0;
    document.getElementById('task-priority').value = 'Normal';
    document.getElementById('task-assigned').value = '';
    document.getElementById('task-notes').value = '';
    pmsOpenModal('modal-hk-task');
}
function openEditTaskModal(t) {
    document.getElementById('modal-task-title').textContent = '<?= esc(ld('App.edit'), 'js') ?> #' + (t.room_number || '');
    document.getElementById('form-hk-task').action = '<?= base_url('housekeeping/task-list/update') ?>/' + t.id;
    document.getElementById('field-task-room').classList.add('hidden');
    document.getElementById('task-room-id').required = false;
    document.getElementById('field-task-status').classList.remove('hidden');
    document.getElementById('task-type').value = t.task_type || '';
    document.getElementById('task-priority').value = t.priority || 'Normal';
    document.getElementById('task-assigned').value = t.assigned_to || '';
    document.getElementById('task-status').value = t.status || 'Pending';
    document.getElementById('task-notes').value = t.notes || '';
    pmsOpenModal('modal-hk-task');
}
</script>

<?= $this->endSection() ?>
