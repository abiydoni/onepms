<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.department_master') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-sitemap mr-2"></i> <?= ld('App.department_master') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/shifts') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-clock"></i> <?= ld('App.shift_short') ?>
        </a>
        <a href="<?= base_url('hrd/departments') ?>"
           class="bg-white border border-slate-200 text-teal-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-teal-50 flex items-center gap-1.5">
            <i class="fa-solid fa-id-badge"></i> <?= esc(pms_t('Jabatan HRD', 'HRD Positions')) ?>
        </a>
        <a href="<?= base_url('hrd/employee-list') ?>"
           class="bg-white border border-slate-200 text-indigo-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-indigo-50 flex items-center gap-1.5">
            <i class="fa-solid fa-users"></i> <?= esc(pms_t('Karyawan', 'Employees')) ?>
        </a>
        <button type="button" onclick="openDeptModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_department') ?>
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
                    <th class="py-2.5 px-3"><?= ld('App.head_title') ?></th>
                    <th class="py-2.5 px-3 w-28"><?= ld('App.cost_center') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.description') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($departments)): ?>
                <tr>
                    <td colspan="7" class="text-center py-10 text-slate-400">
                        <i class="cil-sitemap text-3xl block mb-1"></i>
                        <?= ld('App.no_departments') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($departments as $d): ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400"><?= (int) $d['sort_order'] ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($d['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($d['name']) ?></span>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 text-slate-700 font-medium"><?= esc($d['head_title'] ?: '—') ?></td>
                    <td class="py-2.5 px-3">
                        <?php if (! empty($d['cost_center_code'])): ?>
                            <code class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-bold"><?= esc($d['cost_center_code']) ?></code>
                        <?php else: ?>
                            <span class="text-slate-400">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-slate-500 max-w-md"><?= esc($d['description'] ?: '—') ?></td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $d['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $d['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $d['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openDeptModal(<?= htmlspecialchars(json_encode($d), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/departments/toggle/' . $d['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_department'), 'js') ?>', html: '<b><?= esc($d['name'], 'js') ?></b> &rarr; <b><?= esc($d['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $d['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $d['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($d['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $d['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/departments/delete/' . $d['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_department'), 'js') ?>', html: '<b><?= esc($d['code'] . ' — ' . $d['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Department -->
<div id="modal-dept" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="dp-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-sitemap mr-1.5"></i><?= ld('App.add_department') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-dept')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="dp-form" method="post" action="<?= base_url('setup/departments/store') ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="dp-code" required maxlength="20" placeholder="FO"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.department_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="dp-name" required placeholder="Front Office"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.head_title') ?></label>
                    <input type="text" name="head_title" id="dp-hod" placeholder="Front Office Manager"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.cost_center') ?></label>
                    <input type="text" name="cost_center_code" id="dp-cc" placeholder="CC-FO"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label>
                    <input type="number" name="sort_order" id="dp-sort" min="0" value="1" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="dp-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="dp-desc" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-dept')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
function openDeptModal(d) {
    var form = document.getElementById('dp-form');
    if (!form) return;
    form.reset();

    if (d && d.id) {
        form.action = '<?= base_url('setup/departments/update') ?>/' + d.id;
        document.getElementById('dp-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_department'), 'js') ?>';
        document.getElementById('dp-code').value   = d.code || '';
        document.getElementById('dp-name').value   = d.name || '';
        document.getElementById('dp-hod').value    = d.head_title || '';
        document.getElementById('dp-cc').value     = d.cost_center_code || '';
        document.getElementById('dp-sort').value   = d.sort_order || 0;
        document.getElementById('dp-active').value = parseInt(d.is_active) === 1 ? '1' : '0';
        document.getElementById('dp-desc').value   = d.description || '';
    } else {
        form.action = '<?= base_url('setup/departments/store') ?>';
        document.getElementById('dp-modal-title').innerHTML = '<i class="cil-sitemap mr-1.5"></i><?= esc(ld('App.add_department'), 'js') ?>';
        document.getElementById('dp-sort').value   = 1;
        document.getElementById('dp-active').value = '1';
    }

    pmsOpenModal('modal-dept');
}

(function() {
    var m = document.getElementById('modal-dept');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-dept'); };
})();
</script>
<?= $this->endSection() ?>
