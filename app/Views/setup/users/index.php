<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.user_list') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-people mr-2"></i> <?= ld('App.user_list') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/users/permissions') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3.5 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-shield-alt"></i> <?= ld('App.manage_roles_access') ?>
        </a>
        <button onclick="openUserModal()"
            class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
            <i class="cil-user-plus"></i> <?= ld('App.add_user') ?>
        </button>
    </div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 flex items-center gap-2 text-xs font-semibold">
    <i class="cil-check-circle text-base"></i>
    <span><?= esc(session('success')) ?></span>
    <button onclick="this.parentElement.remove()" class="ml-auto text-emerald-500 hover:text-emerald-700"><i class="cil-x"></i></button>
</div>
<?php endif; ?>

<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 flex items-center gap-2 text-xs font-semibold">
    <i class="cil-warning text-base"></i>
    <span><?= esc(session('error')) ?></span>
    <button onclick="this.parentElement.remove()" class="ml-auto text-rose-500 hover:text-rose-700"><i class="cil-x"></i></button>
</div>
<?php endif; ?>

<!-- Filter Bar -->
<form method="get" class="mb-4 flex flex-wrap gap-2 items-center">
    <div class="relative flex-1 min-w-[220px]">
        <i class="cil-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" name="q" value="<?= esc($search ?? '') ?>"
               placeholder="<?= esc(ld('App.search_user')) ?>"
               class="w-full pl-8 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30 focus:border-pms-primary">
    </div>
    <select name="role_id" onchange="this.form.submit()"
            class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30">
        <option value=""><?= ld('App.all_roles') ?></option>
        <?php foreach ($roles ?? [] as $r): ?>
            <option value="<?= $r['id'] ?>" <?= ((int) ($roleFilter ?? 0) === (int) $r['id']) ? 'selected' : '' ?>>
                <?= esc($r['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (! empty($can_access_all_branches)): ?>
    <select name="branch_id" onchange="this.form.submit()"
            class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30">
        <option value=""><?= ld('App.all_branches') ?></option>
        <?php foreach ($branches ?? [] as $b): ?>
            <option value="<?= $b['id'] ?>" <?= ((int) ($branchFilter ?? 0) === (int) $b['id']) ? 'selected' : '' ?>>
                <?= esc($b['code'] . ' — ' . $b['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php elseif (! empty($scoped_branch)): ?>
    <div class="px-3 py-2 text-xs bg-slate-100 border border-slate-200 rounded-xl text-slate-700 font-bold flex items-center gap-1.5"
         title="<?= esc(pms_t('Properti terkunci sesuai akun yang login', 'Property locked to your logged-in account')) ?>">
        <i class="cil-lock-locked text-slate-400"></i>
        <span><?= esc(($scoped_branch['code'] ?? '') . ' — ' . ($scoped_branch['name'] ?? '')) ?></span>
    </div>
    <?php endif; ?>
    <button type="submit" class="px-4 py-2 bg-pms-primary text-white text-xs font-bold rounded-xl hover:opacity-90">
        <?= ld('App.search') ?>
    </button>
    <?php if (! empty($search) || ! empty($roleFilter) || (! empty($can_access_all_branches) && ! empty($branchFilter))): ?>
        <a href="<?= base_url('setup/users/list') ?>" class="px-3 py-2 bg-slate-100 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-200">
            <?= ld('App.reset') ?>
        </a>
    <?php endif; ?>
</form>

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-10">#</th>
                    <th class="py-2.5 px-3"><?= ld('App.user') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.email') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.role') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.branch') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.shift') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.last_login') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($users)): ?>
                <tr>
                    <td colspan="9" class="text-center py-10 text-slate-400">
                        <i class="cil-people text-3xl block mb-1"></i>
                        <?= ld('App.no_user_found') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php
                    $no        = ($pager->getCurrentPage() - 1) * 15 + 1;
                    $shiftMap  = ['morning' => ld('App.shift_morning'), 'afternoon' => ld('App.shift_afternoon'), 'night' => ld('App.shift_night')];
                    $currentId = (int) session('pms_user_id');
                ?>
                <?php foreach ($users as $user): ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800 leading-tight">
                            <?= esc($user['full_name']) ?>
                            <?php if ((int) $user['id'] === $currentId): ?>
                                <span class="ml-1 text-[10px] font-semibold px-1.5 py-0.5 rounded bg-blue-50 text-blue-600"><?= ld('App.you') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-[11px] text-slate-400">@<?= esc($user['username']) ?></div>
                    </td>
                    <td class="py-2.5 px-3 text-slate-600"><?= esc($user['email']) ?></td>
                    <td class="py-2.5 px-3">
                        <?php if (empty($user['roles'])): ?>
                            <span class="text-[11px] text-slate-400 italic"><?= ld('App.no_role_assigned') ?></span>
                        <?php else: ?>
                            <div class="flex flex-wrap gap-1">
                                <?php foreach ($user['roles'] as $r): ?>
                                    <?php
                                        $rLvl = (int) ($r['role_level'] ?? \App\Models\PmsRoleModel::resolveRoleLevel($r));
                                        $rCls = ! empty($r['is_superadmin']) || $rLvl >= 100
                                            ? 'bg-rose-50 text-rose-700 border border-rose-200'
                                            : ($rLvl >= 80
                                                ? 'bg-indigo-50 text-indigo-700 border border-indigo-200'
                                                : ($rLvl >= 50
                                                    ? 'bg-amber-50 text-amber-700 border border-amber-200'
                                                    : 'bg-blue-50 text-blue-700 border border-blue-200'));
                                    ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold <?= $rCls ?>">
                                        <?= esc($r['name']) ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if (! empty($user['branch_name'])): ?>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-bold">
                                <?= esc($user['branch_code']) ?>
                            </span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 text-[10px] font-bold"><?= ld('App.all_branches') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-slate-600"><?= $shiftMap[$user['shift']] ?? ucfirst($user['shift']) ?></td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $user['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $user['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $user['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3 text-slate-400 text-[11px] whitespace-nowrap">
                        <?= $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : '—' ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php
                            $isSelfUser      = ((int) $user['id'] === $currentId);
                            $isSuperAdminRow = false;
                            foreach ($user['roles'] ?? [] as $rr) {
                                if (! empty($rr['is_superadmin']) || (int) ($rr['role_level'] ?? 0) >= \App\Models\PmsRoleModel::LEVEL_SUPERADMIN) {
                                    $isSuperAdminRow = true;
                                    break;
                                }
                            }
                            $isLockedRow = $isSelfUser || $isSuperAdminRow;
                        ?>
                        <div class="flex items-center justify-end gap-1">
                            <?php if ($isLockedRow): ?>
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500 text-[10px] font-bold"
                                      title="<?= esc(pms_t('Super Administrator & akun yang sedang aktif login tidak dapat diubah.', 'Super Administrator & active logged-in user cannot be modified.')) ?>">
                                    <i class="cil-lock-locked"></i> <?= esc(pms_t('Terkunci', 'Protected')) ?>
                                </span>
                            <?php else: ?>
                                <button type="button" onclick="openUserModal(<?= (int) $user['id'] ?>)"
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit_user_role')) ?>">
                                    <i class="cil-pencil"></i>
                                </button>
                                <form method="post" action="<?= base_url('setup/users/list/toggle/' . $user['id']) ?>"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc($user['is_active'] ? ld('App.confirm_deactivate_user') : ld('App.confirm_activate_user'), 'js') ?>', html: '<b><?= esc($user['full_name'], 'js') ?></b> &rarr; <b><?= esc($user['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $user['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                    <?= csrf_field() ?>
                                    <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 transition-colors <?= $user['is_active'] ? 'text-slate-600 hover:bg-amber-100 hover:text-amber-700' : 'text-slate-600 hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($user['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                        <i class="cil-<?= $user['is_active'] ? 'ban' : 'check' ?>"></i>
                                    </button>
                                </form>
                                <form method="post" action="<?= base_url('setup/users/list/delete/' . $user['id']) ?>"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_user'), 'js') ?>', html: '<b><?= esc($user['full_name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
                                    <?= csrf_field() ?>
                                    <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-100 hover:text-rose-700 transition-colors"
                                        title="<?= esc(ld('App.delete_user')) ?>">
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

    <?php if (isset($pager) && $pager->getPageCount() > 1): ?>
    <div class="px-4 py-3 border-t border-slate-100 flex items-center justify-between text-xs">
        <p class="text-slate-400"><?= ld('App.page') ?> <?= $pager->getCurrentPage() ?> <?= ld('App.of') ?> <?= $pager->getPageCount() ?></p>
        <div class="flex gap-1">
            <?php if ($pager->hasPreviousPage()): ?>
            <a href="<?= $pager->getPreviousPageURI() ?>" class="px-3 py-1 rounded-lg bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">
                <i class="cil-arrow-left"></i>
            </a>
            <?php endif; ?>
            <?php if ($pager->hasNextPage()): ?>
            <a href="<?= $pager->getNextPageURI() ?>" class="px-3 py-1 rounded-lg bg-pms-primary text-white font-bold hover:opacity-90">
                <i class="cil-arrow-right"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openUserModal(id = null) {
    const url   = id ? `<?= base_url('setup/users/list/edit') ?>/${id}` : `<?= base_url('setup/users/list/create') ?>`;
    const title = id ? '<?= esc(ld('App.edit_user_role'), 'js') ?>' : '<?= esc(ld('App.add_new_user'), 'js') ?>';

    Swal.fire({
        title: title,
        html: '<div class="py-8 text-center"><i class="cil-reload animate-spin text-2xl text-pms-primary"></i></div>',
        showConfirmButton: false,
        showCloseButton: true,
        width: '560px',
        padding: '1.25rem',
        customClass: {
            popup: 'rounded-2xl border-none',
            title: 'text-base font-bold text-slate-800 pt-2'
        },
        didOpen: () => {
            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(res => res.text())
                .then(html => {
                    Swal.getHtmlContainer().innerHTML = html;
                    const form = document.getElementById('user-form');
                    if (!form) return;

                    form.onsubmit = async (e) => {
                        e.preventDefault();
                        const errBox = document.getElementById('modal-error-box');
                        if (errBox) {
                            errBox.classList.add('hidden');
                            errBox.innerHTML = '';
                        }

                        const submitBtn = form.querySelector('button[type="submit"]');
                        if (submitBtn) submitBtn.disabled = true;

                        try {
                            const res = await fetch(form.action, {
                                method: 'POST',
                                body: new FormData(form),
                                headers: { 'X-Requested-With': 'XMLHttpRequest' }
                            });

                            const contentType = res.headers.get('content-type') || '';
                            if (contentType.includes('application/json')) {
                                const data = await res.json();
                                if (res.ok && data.status === 'ok') {
                                    Swal.close();
                                    window.location.href = data.redirect || window.location.href;
                                    return;
                                }

                                const messages = data.errors
                                    ? Object.values(data.errors)
                                    : [data.message || '<?= esc(ld('App.save_error'), 'js') ?>'];

                                if (errBox) {
                                    errBox.innerHTML = '<ul class="list-disc list-inside space-y-0.5">' +
                                        messages.map(m => `<li>${m}</li>`).join('') + '</ul>';
                                    errBox.classList.remove('hidden');
                                }
                            } else {
                                Swal.close();
                                window.location.reload();
                            }
                        } catch (err) {
                            if (errBox) {
                                errBox.textContent = '<?= esc(ld('App.server_connect_error'), 'js') ?>';
                                errBox.classList.remove('hidden');
                            }
                        } finally {
                            if (submitBtn) submitBtn.disabled = false;
                        }
                    };
                });
        }
    });
}

function confirmDelete(form, name) {
    return pmsConfirmSubmit(form, {
        title: '<?= esc(ld('App.confirm_delete_user'), 'js') ?>',
        html: `<b>${name}</b>`,
        confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>',
        danger: true
    });
}
</script>
<?= $this->endSection() ?>
