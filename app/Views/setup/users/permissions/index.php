<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.role_list') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-shield-alt mr-2"></i> <?= ld('App.role_list') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/users/list') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3.5 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-people"></i> <?= ld('App.user_list') ?>
        </a>
        <button onclick="openModal('modal-create')"
                class="bg-pms-primary px-4 py-2 rounded-xl shadow-sm font-bold text-xs text-white hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_role') ?>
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

<?php if (session('errors')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs">
    <ul class="list-disc list-inside space-y-0.5">
        <?php foreach (session('errors') as $err): ?>
            <li><?= esc($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<!-- Filter Bar -->
<div class="mb-4 flex flex-wrap gap-2 items-center">
    <div class="relative flex-1 min-w-[220px]">
        <i class="cil-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" id="role-search" oninput="filterRoles()"
               placeholder="<?= esc(ld('App.search_role_placeholder')) ?>"
               class="w-full pl-8 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30 focus:border-pms-primary">
    </div>
    <select id="dept-filter" data-pms-search="1" onchange="filterRoles()"
            class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
        <option value=""><?= ld('App.all_departments') ?></option>
        <option value="executive">Executive</option>
        <option value="it">IT</option>
        <option value="front office">Front Office (FO)</option>
        <option value="housekeeping">Housekeeping (HK)</option>
        <option value="f&b">Food &amp; Beverage (F&amp;B / Kitchen)</option>
        <option value="sales">Sales &amp; Marketing</option>
        <option value="engineering">Engineering</option>
        <option value="hrd">HRD</option>
        <option value="accounting">Accounting &amp; Finance</option>
    </select>
</div>

<!-- Clean Row Table: Roles -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse" id="roles-table">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-10">#</th>
                    <th class="py-2.5 px-3"><?= ld('App.position_role') ?></th>
                    <th class="py-2.5 px-3 w-32"><?= ld('App.department') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.description') ?></th>
                    <th class="py-2.5 px-3 text-center w-20"><?= ld('App.user_count') ?></th>
                    <th class="py-2.5 px-3 text-center w-28"><?= ld('App.access_rights') ?></th>
                    <th class="py-2.5 px-3 w-28"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-44"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($roles)): ?>
                <tr>
                    <td colspan="8" class="text-center py-10 text-slate-400"><?= ld('App.no_role_yet') ?></td>
                </tr>
                <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($roles as $role): ?>
                <?php
                    $rawDesc = (string) ($role['description'] ?? '');
                    $dept    = ld('App.general_dept');
                    $desc    = $rawDesc;
                    if (preg_match('/^\[([^\]]+)\]\s*(.*)$/', $rawDesc, $m)) {
                        $dept = $m[1];
                        $desc = $m[2];
                    }
                    $deptBadge = match (strtolower($dept)) {
                        'executive'    => 'bg-rose-50 text-rose-700',
                        'it'           => 'bg-indigo-50 text-indigo-700',
                        'front office' => 'bg-blue-50 text-blue-700',
                        'housekeeping' => 'bg-amber-50 text-amber-700',
                        'f&b'          => 'bg-orange-50 text-orange-700',
                        'sales'        => 'bg-purple-50 text-purple-700',
                        'engineering'  => 'bg-cyan-50 text-cyan-700',
                        'hrd'          => 'bg-pink-50 text-pink-700',
                        'accounting'   => 'bg-emerald-50 text-emerald-700',
                        default        => 'bg-slate-100 text-slate-600',
                    };
                ?>
                <tr class="hover:bg-slate-50/70 transition-colors role-row"
                    data-dept="<?= strtolower(esc($dept)) ?>"
                    data-search="<?= strtolower(esc($role['name'] . ' ' . $role['role_key'] . ' ' . $dept . ' ' . $desc)) ?>">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800"><?= esc($role['name']) ?></div>
                        <code class="text-[10px] text-slate-400"><?= esc($role['role_key']) ?></code>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold <?= $deptBadge ?>">
                            <?= esc($dept) ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3 text-slate-500 max-w-md">
                        <?= esc($desc ?: '—') ?>
                    </td>
                    <td class="py-2.5 px-3 text-center">
                        <a href="<?= base_url('setup/users/list?role_id=' . $role['id']) ?>"
                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[11px] hover:bg-blue-50 hover:text-blue-700"
                           title="Lihat daftar user dengan role ini">
                            <i class="cil-user text-[10px]"></i> <?= (int) ($role['user_count'] ?? 0) ?>
                        </a>
                    </td>
                    <td class="py-2.5 px-3 text-center">
                        <?php if (! empty($role['is_superadmin'])): ?>
                            <span class="px-2 py-0.5 rounded-md bg-rose-50 text-rose-700 font-bold text-[10px]"><?= ld('App.full_access') ?></span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-bold text-[10px]">
                                <?= (int) ($role['perm_count'] ?? 0) ?> <?= ld('App.menus_label') ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if (! empty($role['is_superadmin'])): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700">
                                <i class="cil-star text-[10px]"></i> <?= ld('App.superadmin') ?>
                            </span>
                        <?php elseif (! empty($role['is_active'])): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> <?= ld('App.active') ?>
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500">
                                <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> <?= ld('App.inactive') ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <a href="<?= base_url('setup/users/permissions/show/' . $role['id']) ?>"
                               class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-[11px] inline-flex items-center gap-1 transition-colors">
                                <i class="cil-lock-locked"></i> <?= ld('App.configure_access') ?>
                            </a>
                            <button type="button" onclick="openEditRole(<?= htmlspecialchars(json_encode($role), ENT_QUOTES, 'UTF-8') ?>)"
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-amber-100 hover:text-amber-700 transition-colors"
                                    title="<?= esc(ld('App.edit_role')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <?php if (empty($role['is_superadmin']) && \App\Models\PmsRoleModel::resolveRoleLevel($role) < \App\Models\PmsRoleModel::LEVEL_ADMIN_PROPERTY): ?>
                            <form method="post" action="<?= base_url('setup/users/permissions/delete-role/' . $role['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_role'), 'js') ?>', html: '<b><?= esc($role['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-100 hover:text-rose-700 transition-colors"
                                        title="<?= esc(ld('App.delete_role')) ?>">
                                    <i class="cil-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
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
<!-- Modal: Create Role -->
<div id="modal-create" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm"><i class="cil-plus mr-1.5"></i><?= ld('App.add_role') ?></h3>
            <button type="button" onclick="closeModal('modal-create')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('setup/users/permissions/store-role') ?>" class="p-5 space-y-3.5">
            <?= csrf_field() ?>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.role_name') ?> <span class="text-rose-500">*</span></label>
                <input type="text" name="name" id="create-name" required placeholder="Front Office Supervisor"
                       oninput="syncRoleKey(this.value)"
                       class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.role_key') ?> <span class="text-rose-500">*</span></label>
                <input type="text" name="role_key" id="create-key" required placeholder="front_office_supervisor"
                       class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30 font-mono">
                <p class="text-[10px] text-slate-400 mt-1"><?= ld('App.role_key_rules') ?></p>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" rows="2" placeholder="<?= esc(ld('App.description')) ?>..."
                          class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30 resize-none"></textarea>
            </div>
            <?php if (! empty($is_superadmin)): ?>
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" name="is_superadmin" value="1" class="w-4 h-4 rounded accent-rose-600">
                <span class="text-xs font-bold text-rose-600"><?= ld('App.superadmin_full_desc') ?></span>
            </label>
            <?php endif; ?>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeModal('modal-create')"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-pms-primary hover:opacity-90"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Role -->
<div id="modal-edit" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm"><i class="cil-pencil mr-1.5"></i><?= ld('App.edit_role') ?></h3>
            <button type="button" onclick="closeModal('modal-edit')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="form-edit" method="post" class="p-5 space-y-3.5">
            <?= csrf_field() ?>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.role_name') ?> <span class="text-rose-500">*</span></label>
                <input type="text" name="name" id="edit-name" required
                       class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.role_key') ?> <span class="text-rose-500">*</span></label>
                <input type="text" name="role_key" id="edit-key" required
                       class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30 font-mono">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="edit-desc" rows="2"
                          class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30 resize-none"></textarea>
            </div>
            <div class="flex items-center gap-5">
                <?php if (! empty($is_superadmin)): ?>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_superadmin" value="1" id="edit-super" class="w-4 h-4 rounded accent-rose-600">
                    <span class="text-xs font-bold text-rose-600"><?= ld('App.superadmin') ?></span>
                </label>
                <?php endif; ?>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" id="edit-active" class="w-4 h-4 rounded accent-emerald-600">
                    <span class="text-xs font-bold text-emerald-700"><?= ld('App.active') ?></span>
                </label>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeModal('modal-edit')"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-pms-primary hover:opacity-90"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function filterRoles() {
    const q    = (document.getElementById('role-search')?.value || '').trim().toLowerCase();
    const dept = (document.getElementById('dept-filter')?.value || '').trim().toLowerCase();

    document.querySelectorAll('#roles-table tr.role-row').forEach(tr => {
        const matchText = !q || (tr.dataset.search || '').includes(q);
        const matchDept = !dept || (tr.dataset.dept || '') === dept;
        tr.classList.toggle('hidden', !(matchText && matchDept));
    });
}

function syncRoleKey(name) {
    const keyInput = document.getElementById('create-key');
    if (keyInput && !keyInput.dataset.manual) {
        keyInput.value = name.toLowerCase().trim().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '');
    }
}
document.getElementById('create-key')?.addEventListener('input', function() {
    this.dataset.manual = this.value !== '' ? '1' : '';
});

function openModal(id) {
    pmsOpenModal(id);
}
function closeModal(id) {
    pmsCloseModal(id);
}
function openEditRole(role) {
    document.getElementById('form-edit').action    = `<?= base_url('setup/users/permissions/update-role') ?>/${role.id}`;
    document.getElementById('edit-name').value     = role.name;
    document.getElementById('edit-key').value      = role.role_key;
    document.getElementById('edit-desc').value     = role.description ?? '';
    const editSuperEl = document.getElementById('edit-super');
    if (editSuperEl) editSuperEl.checked = parseInt(role.is_superadmin) === 1;
    document.getElementById('edit-active').checked = parseInt(role.is_active) === 1;
    openModal('modal-edit');
}
function confirmDeleteRole(form, name) {
    return pmsConfirmSubmit(form, {
        title: '<?= esc(ld('App.confirm_delete_role'), 'js') ?>',
        html: `<b>${name}</b>`,
        confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>',
        danger: true
    });
}
document.querySelectorAll('[id^="modal-"]').forEach(m => {
    m.addEventListener('click', e => { if (e.target === m) closeModal(m.id); });
});
</script>
<?= $this->endSection() ?>
