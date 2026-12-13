<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-check-circle mr-2"></i><?= ld('App.hk_inspection_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('housekeeping/status?tab=log') ?>"
       class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-history"></i> <?= ld('App.hk_tab_log') ?>
    </a>
    <button type="button" onclick="pmsOpenModal('modal-hk-criteria')"
            class="bg-white border border-slate-200 text-slate-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-settings"></i> <?= ld('App.hk_manage_criteria') ?>
    </button>
    <button type="button" onclick="openInspectionModal(0, '', '', 0, 0)"
            class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
        <i class="cil-plus"></i> <?= ld('App.hk_new_inspection') ?>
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
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_awaiting_inspection') ?></div>
        <div class="text-2xl font-black text-amber-600 mt-1"><?= (int) ($kpi['awaiting'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_pass_today') ?></div>
        <div class="text-2xl font-black text-emerald-600 mt-1"><?= (int) ($kpi['pass_today'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_fail_today') ?></div>
        <div class="text-2xl font-black text-rose-600 mt-1"><?= (int) ($kpi['fail_today'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_avg_score') ?></div>
        <div class="text-2xl font-black text-pms-primary mt-1"><?= number_format((float) ($kpi['avg_score'] ?? 0), 1) ?>%</div>
    </div>
</div>

<!-- Rooms Awaiting Inspection (VC / OC) -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm mb-4 overflow-hidden">
    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
        <h3 class="font-black text-slate-700 text-xs uppercase tracking-wider">
            <i class="cil-house mr-1.5"></i><?= ld('App.hk_rooms_ready_inspect') ?> (VC / OC)
        </h3>
        <span class="text-[11px] text-slate-400"><?= count($awaiting_rooms) ?> <?= ld('App.room_short') ?></span>
    </div>
    <div class="p-4">
        <?php if (empty($awaiting_rooms)): ?>
            <div class="text-center py-6 text-xs text-slate-400"><?= ld('App.hk_no_awaiting_rooms') ?></div>
        <?php else: ?>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 lg:grid-cols-6 gap-2.5">
                <?php foreach ($awaiting_rooms as $ar): ?>
                <?php $lt = $last_task_by_room[(int) $ar['id']] ?? null; ?>
                <div class="border border-slate-200 rounded-xl p-3 flex flex-col justify-between hover:border-pms-primary transition-colors">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="font-black text-slate-800 text-sm">#<?= esc($ar['room_number']) ?></span>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-black text-white" style="background-color: <?= esc($ar['status_hex'] ?? '#0ea5e9') ?>">
                                <?= esc($ar['status_code']) ?>
                            </span>
                        </div>
                        <div class="text-[10px] text-slate-400 mt-0.5 truncate"><?= esc($ar['room_type_name'] ?? '') ?></div>
                        <?php if ($lt): ?>
                            <div class="text-[10px] text-slate-500 mt-1 truncate"><i class="cil-user"></i> <?= esc($lt['attendant_name'] ?: '—') ?></div>
                        <?php endif; ?>
                    </div>
                    <button type="button"
                            onclick="openInspectionModal(<?= (int) $ar['id'] ?>, '<?= esc($ar['room_number'], 'js') ?>', '<?= esc($ar['status_code'], 'js') ?>', <?= (int) ($lt['id'] ?? 0) ?>, <?= (int) ($lt['assigned_to'] ?? 0) ?>)"
                            class="mt-2.5 w-full py-1.5 rounded-lg bg-pms-primary text-white text-[11px] font-bold hover:opacity-90">
                        <i class="cil-check-circle mr-1"></i><?= ld('App.hk_inspect_btn') ?>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Inspection History Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-black text-slate-700 text-xs uppercase tracking-wider"><i class="cil-history mr-1.5"></i><?= ld('App.hk_inspection_history') ?></h3>
        <form method="get" action="<?= base_url('housekeeping/room-inspection') ?>" class="flex items-center gap-2 text-xs">
            <select name="result" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white">
                <option value=""><?= ld('App.all') ?></option>
                <option value="Pass" <?= $result_filter === 'Pass' ? 'selected' : '' ?>>Pass</option>
                <option value="Fail" <?= $result_filter === 'Fail' ? 'selected' : '' ?>>Fail</option>
            </select>
            <input type="date" name="date" value="<?= esc($date_filter) ?>" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white">
            <button type="submit" class="px-3 py-1 rounded-lg bg-slate-700 text-white font-bold"><?= ld('App.filter') ?></button>
        </form>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50/60 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3"><?= ld('App.date') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.room_short') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_attendant') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_inspector') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.hk_score') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.hk_result') ?></th>
                    <th class="py-2.5 px-3 w-28"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.notes') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($inspections)): ?>
                    <tr><td colspan="8" class="text-center py-10 text-slate-400"><?= ld('App.hk_no_inspections') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($inspections as $ins): ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 font-mono text-[11px] whitespace-nowrap"><?= date('d/m/Y', strtotime($ins['inspection_date'])) ?></td>
                        <td class="py-2.5 px-3 font-black whitespace-nowrap">
                            <a href="<?= base_url('housekeeping/status?tab=map&q=' . urlencode((string) ($ins['room_number'] ?? ''))) ?>" class="text-slate-800 hover:text-pms-primary hover:underline">
                                #<?= esc($ins['room_number'] ?: '—') ?>
                            </a>
                        </td>
                        <td class="py-2.5 px-3 text-slate-600"><?= esc($ins['attendant_name'] ?: '—') ?></td>
                        <td class="py-2.5 px-3 text-slate-600"><?= esc($ins['inspector_name'] ?: '—') ?></td>
                        <td class="py-2.5 px-3 font-black <?= (int) $ins['score'] >= 80 ? 'text-emerald-600' : 'text-rose-600' ?>"><?= (int) $ins['score'] ?>/100</td>
                        <td class="py-2.5 px-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $ins['result'] === 'Pass' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                                <?= esc($ins['result']) ?>
                            </span>
                            <?php if ($ins['result'] === 'Fail'): ?>
                                <a href="<?= base_url('housekeeping/task-list?q=' . urlencode((string) ($ins['room_number'] ?? ''))) ?>" class="block text-[9.5px] text-rose-600 hover:underline mt-0.5">
                                    View Rework &rarr;
                                </a>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 font-mono text-[11px] whitespace-nowrap">
                            <?= esc($ins['room_status_before'] ?: '—') ?> &rarr; <span class="font-bold"><?= esc($ins['room_status_after'] ?: '—') ?></span>
                        </td>
                        <td class="py-2.5 px-3 text-[11px] text-slate-600"><?= esc($ins['notes'] ?: '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Inspection Checklist Modal (100% DB-driven from pms_hk_inspection_criteria) -->
<div id="modal-hk-inspect" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="inspect-modal-title" class="font-black text-slate-800 text-sm"><?= ld('App.hk_new_inspection') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-hk-inspect')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('housekeeping/room-inspection/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="task_id" id="ins-task-id" value="">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_short') ?> *</label>
                    <select name="room_id" id="ins-room-id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— <?= ld('App.select') ?> —</option>
                        <?php foreach ($all_rooms as $r): ?>
                            <option value="<?= (int) $r['id'] ?>">#<?= esc($r['room_number']) ?> (<?= esc($r['status_code'] ?? '') ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_attendant') ?></label>
                    <select name="attendant_id" id="ins-attendant-id" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— <?= ld('App.select') ?> —</option>
                        <?php foreach ($staff as $u): ?>
                            <option value="<?= (int) $u['id'] ?>"><?= esc($u['full_name']) ?><?= ! empty($u['role_names']) ? ' — ' . esc($u['role_names']) : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="bg-slate-50 rounded-xl p-3 space-y-2 border border-slate-200">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-700"><?= ld('App.hk_inspection_checklist') ?></span>
                    <span id="ins-score-badge" class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-black">100 / 100 (Pass)</span>
                </div>
                <?php foreach ($criteria as $cr): ?>
                <label class="flex items-center justify-between bg-white px-3 py-2 rounded-lg border border-slate-200 cursor-pointer">
                    <span class="flex items-center gap-2 font-semibold text-slate-700">
                        <input type="checkbox" name="criteria_ids[]" value="<?= (int) $cr['id'] ?>" data-weight="<?= (int) $cr['weight'] ?>" checked onchange="recalcInspectScore()" class="ins-chk rounded">
                        <?= esc($cr['label']) ?>
                    </span>
                    <span class="text-[10px] font-bold text-slate-400"><?= (int) $cr['weight'] ?> pts</span>
                </label>
                <?php endforeach; ?>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_result') ?></label>
                    <select name="result" id="ins-result" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-bold">
                        <option value="Pass">Pass &rarr; VR (<?= esc($status_map['VR'] ?? 'Vacant Ready') ?>) / OR (<?= esc($status_map['OR'] ?? 'Occupied Ready') ?>)</option>
                        <option value="Fail">Fail &rarr; VD (<?= esc($status_map['VD'] ?? 'Vacant Dirty') ?>) / OD (+ Rework Task)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                    <input type="text" name="notes" placeholder="<?= esc(ld('App.hk_inspect_notes_ph')) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-hk-inspect')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.hk_submit_inspection') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Manage Inspection Criteria Modal (CRUD pms_hk_inspection_criteria) -->
<div id="modal-hk-criteria" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.hk_manage_criteria') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-hk-criteria')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <div class="p-5 space-y-4 text-xs">
            <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
                <?php foreach ($criteria as $cr): ?>
                <div class="px-3 py-2 flex items-center justify-between bg-white">
                    <div>
                        <div class="font-bold text-slate-800"><?= esc($cr['name_id']) ?></div>
                        <div class="text-[10px] text-slate-400"><?= esc($cr['name_en']) ?> • <b><?= (int) $cr['weight'] ?> pts</b></div>
                    </div>
                    <form method="post" action="<?= base_url('housekeeping/room-inspection/criteria/delete/' . (int) $cr['id']) ?>"
                          onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete'), 'js') ?>', icon: 'warning', confirmText: '<?= esc(ld('App.delete'), 'js') ?>' })">
                        <?= csrf_field() ?>
                        <button type="submit" class="p-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50"><i class="cil-trash"></i></button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>

            <form method="post" action="<?= base_url('housekeeping/room-inspection/criteria/store') ?>" class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 space-y-2.5">
                <?= csrf_field() ?>
                <div class="font-bold text-slate-700"><?= ld('App.hk_add_criteria') ?></div>
                <div class="grid grid-cols-2 gap-2">
                    <input type="text" name="name_id" required placeholder="Nama Kriteria (ID)" class="px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <input type="text" name="name_en" placeholder="Criteria Name (EN)" class="px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
                <div class="flex items-center gap-2">
                    <input type="number" name="weight" value="15" min="1" max="100" required class="w-28 px-3 py-2 border border-slate-200 rounded-xl bg-white" placeholder="Bobot">
                    <button type="submit" class="pms-gradient px-4 py-2 rounded-xl font-bold"><?= ld('App.add') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openInspectionModal(roomId, roomNumber, statusCode, taskId, attendantId) {
    document.getElementById('inspect-modal-title').textContent = roomNumber
        ? ('<?= esc(ld('App.hk_inspect_btn'), 'js') ?> #' + roomNumber + ' (' + statusCode + ')')
        : '<?= esc(ld('App.hk_new_inspection'), 'js') ?>';
    document.getElementById('ins-room-id').value = roomId || '';
    document.getElementById('ins-task-id').value = taskId || '';
    document.getElementById('ins-attendant-id').value = attendantId || '';
    document.querySelectorAll('.ins-chk').forEach(c => c.checked = true);
    recalcInspectScore();
    pmsOpenModal('modal-hk-inspect');
}
function recalcInspectScore() {
    let totalW = 0, earned = 0;
    document.querySelectorAll('.ins-chk').forEach(c => {
        const w = parseInt(c.dataset.weight || '0', 10);
        totalW += w;
        if (c.checked) earned += w;
    });
    const score = totalW > 0 ? Math.round((earned / totalW) * 100) : 100;
    const pass = score >= 80;
    const badge = document.getElementById('ins-score-badge');
    badge.textContent = score + ' / 100 (' + (pass ? 'Pass' : 'Fail') + ')';
    badge.className = 'px-2.5 py-0.5 rounded-full font-black ' + (pass ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700');
    document.getElementById('ins-result').value = pass ? 'Pass' : 'Fail';
}
</script>

<?= $this->endSection() ?>
