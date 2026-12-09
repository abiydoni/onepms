<?= $this->extend('layouts/main') ?>

<?php
    $shiftColorMap = [
        'amber'   => 'bg-amber-50 text-amber-700 border-amber-200',
        'blue'    => 'bg-blue-50 text-blue-700 border-blue-200',
        'indigo'  => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'rose'    => 'bg-rose-50 text-rose-700 border-rose-200',
        'purple'  => 'bg-purple-50 text-purple-700 border-purple-200',
        'slate'   => 'bg-slate-100 text-slate-600 border-slate-200',
    ];
?>

<?= $this->section('title') ?><?= ld('App.shift_master') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-clock mr-2"></i> <?= ld('App.shift_master') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/departments') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-sitemap"></i> <?= ld('App.department_short') ?>
        </a>
        <button type="button" onclick="openShiftModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_shift') ?>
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
                    <th class="py-2.5 px-3"><?= ld('App.work_hours') ?></th>
                    <th class="py-2.5 px-3 text-center w-28"><?= ld('App.break_minutes') ?></th>
                    <th class="py-2.5 px-3 text-center w-24"><?= ld('App.net_hours') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.description') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($shifts)): ?>
                <tr>
                    <td colspan="8" class="text-center py-10 text-slate-400">
                        <i class="cil-clock text-3xl block mb-1"></i>
                        <?= ld('App.no_shifts') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($shifts as $s): ?>
                <?php $sc = $shiftColorMap[$s['color'] ?? 'blue'] ?? $shiftColorMap['blue']; ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400"><?= (int) $s['sort_order'] ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md border font-mono font-bold text-[10px] <?= $sc ?>"><?= esc($s['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($s['name']) ?></span>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="font-mono font-bold text-slate-700"><?= substr($s['start_time'], 0, 5) ?> — <?= substr($s['end_time'], 0, 5) ?></span>
                        <?php if (! empty($s['is_overnight'])): ?>
                            <span class="ml-1 px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[9px] font-bold"><?= ld('App.overnight_badge') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-center text-slate-600"><?= (int) $s['break_minutes'] ?> <?= ld('App.minutes_unit') ?></td>
                    <td class="py-2.5 px-3 text-center">
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[10px]">
                            <?= rtrim(rtrim(number_format((float) $s['net_hours'], 1), '0'), '.') ?> <?= ld('App.hours_unit') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3 text-slate-500 max-w-xs"><?= esc($s['description'] ?: '—') ?></td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $s['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $s['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $s['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openShiftModal(<?= htmlspecialchars(json_encode($s), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/shifts/toggle/' . $s['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_shift'), 'js') ?>', html: '<b><?= esc($s['name'], 'js') ?></b> &rarr; <b><?= esc($s['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $s['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $s['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($s['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $s['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/shifts/delete/' . $s['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_shift'), 'js') ?>', html: '<b><?= esc($s['code'] . ' — ' . $s['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Work Shift -->
<div id="modal-shift" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="sh-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-clock mr-1.5"></i><?= ld('App.add_shift') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-shift')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="sh-form" method="post" action="<?= base_url('setup/shifts/store') ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="sh-code" required maxlength="20" placeholder="MOR"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.shift_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="sh-name" required placeholder="Morning Shift"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.start_time') ?>*</label>
                    <input type="time" name="start_time" id="sh-start" required value="07:00"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.end_time') ?>*</label>
                    <input type="time" name="end_time" id="sh-end" required value="15:00"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.break_minutes') ?></label>
                    <input type="number" name="break_minutes" id="sh-break" min="0" value="60"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.badge_color') ?></label>
                    <select name="color" id="sh-color" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach (array_keys($shiftColorMap) as $c): ?>
                            <option value="<?= $c ?>"><?= ucfirst($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label>
                    <input type="number" name="sort_order" id="sh-sort" min="0" value="1" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="sh-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                <input type="checkbox" name="is_overnight" id="sh-overnight" value="1" class="w-4 h-4 rounded accent-indigo-600">
                <span><?= ld('App.overnight_shift') ?></span>
            </label>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="sh-desc" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-shift')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
function openShiftModal(s) {
    var form = document.getElementById('sh-form');
    if (!form) return;
    form.reset();

    if (s && s.id) {
        form.action = '<?= base_url('setup/shifts/update') ?>/' + s.id;
        document.getElementById('sh-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_shift'), 'js') ?>';
        document.getElementById('sh-code').value        = s.code || '';
        document.getElementById('sh-name').value        = s.name || '';
        document.getElementById('sh-start').value       = (s.start_time || '07:00').substring(0, 5);
        document.getElementById('sh-end').value         = (s.end_time || '15:00').substring(0, 5);
        document.getElementById('sh-break').value       = s.break_minutes || 0;
        document.getElementById('sh-color').value       = s.color || 'blue';
        document.getElementById('sh-sort').value        = s.sort_order || 0;
        document.getElementById('sh-active').value      = parseInt(s.is_active) === 1 ? '1' : '0';
        document.getElementById('sh-overnight').checked = parseInt(s.is_overnight || 0) === 1;
        document.getElementById('sh-desc').value        = s.description || '';
    } else {
        form.action = '<?= base_url('setup/shifts/store') ?>';
        document.getElementById('sh-modal-title').innerHTML = '<i class="cil-clock mr-1.5"></i><?= esc(ld('App.add_shift'), 'js') ?>';
        document.getElementById('sh-start').value       = '07:00';
        document.getElementById('sh-end').value         = '15:00';
        document.getElementById('sh-break').value       = 60;
        document.getElementById('sh-color').value       = 'blue';
        document.getElementById('sh-sort').value        = 1;
        document.getElementById('sh-active').value      = '1';
        document.getElementById('sh-overnight').checked = false;
    }

    pmsOpenModal('modal-shift');
}

(function() {
    var m = document.getElementById('modal-shift');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-shift'); };
})();
</script>
<?= $this->endSection() ?>
