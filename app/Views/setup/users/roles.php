<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.user_roles') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-user-follow mr-2"></i> <?= ld('App.user_roles') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/users/list') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3.5 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-people"></i> <?= ld('App.user_list') ?>
        </a>
        <a href="<?= base_url('setup/users/permissions') ?>"
           class="bg-pms-primary text-white px-3.5 py-2 rounded-xl font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-shield-alt"></i> <?= ld('App.role_list') ?>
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

<!-- Clean Row Table: User -> Roles + Inline Quick Assign -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-10">#</th>
                    <th class="py-2.5 px-3"><?= ld('App.user') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.active_roles') ?></th>
                    <th class="py-2.5 px-3 w-64 text-right"><?= ld('App.add_role_action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($users)): ?>
                <tr>
                    <td colspan="5" class="text-center py-10 text-slate-400"><?= ld('App.no_user_found') ?></td>
                </tr>
                <?php else: ?>
                <?php $no = 1; $currentId = (int) session('pms_user_id'); ?>
                <?php foreach ($users as $u): ?>
                <?php
                    $ownedRoleIds       = array_map('intval', array_column($u['roles'] ?? [], 'id'));
                    $isSelf             = ((int) $u['id'] === $currentId);
                    $isTargetSuperAdmin = false;
                    foreach ($u['roles'] ?? [] as $rr) {
                        if (! empty($rr['is_superadmin']) || (int) ($rr['role_level'] ?? 0) >= \App\Models\PmsRoleModel::LEVEL_SUPERADMIN) {
                            $isTargetSuperAdmin = true;
                            break;
                        }
                    }
                    $isProtected = $isSelf || $isTargetSuperAdmin;
                ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800 flex items-center gap-1.5">
                            <span><?= esc($u['full_name']) ?></span>
                            <?php if ($isSelf): ?>
                                <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded bg-blue-50 text-blue-600"><?= ld('App.you') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-[11px] text-slate-400">@<?= esc($u['username']) ?> · <?= esc($u['email']) ?></div>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $u['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <?= $u['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if (empty($u['roles'])): ?>
                            <span class="text-[11px] text-slate-400 italic"><?= ld('App.no_role_assigned') ?></span>
                        <?php else: ?>
                            <div class="flex flex-wrap gap-1.5">
                                <?php foreach ($u['roles'] as $r): ?>
                                <?php
                                    $rLvl = (int) ($r['role_level'] ?? \App\Models\PmsRoleModel::resolveRoleLevel($r));
                                    $rCls = ! empty($r['is_superadmin']) || $rLvl >= 100
                                        ? 'bg-rose-50 text-rose-700 border-rose-200'
                                        : ($rLvl >= 80
                                            ? 'bg-indigo-50 text-indigo-700 border-indigo-200'
                                            : ($rLvl >= 50
                                                ? 'bg-amber-50 text-amber-700 border-amber-200'
                                                : 'bg-blue-50 text-blue-700 border-blue-200'));
                                ?>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold border <?= $rCls ?>">
                                    <span><?= esc($r['name']) ?></span>
                                    <?php if (! empty($r['assigned_at'])): ?>
                                        <span class="text-[9px] opacity-60"><?= date('d/m/y', strtotime($r['assigned_at'])) ?></span>
                                    <?php endif; ?>
                                    <?php if ($isProtected): ?>
                                        <i class="cil-lock-locked text-[10px] opacity-60" title="<?= esc(pms_t('Terkunci — tidak dapat dicabut', 'Locked — cannot be revoked')) ?>"></i>
                                    <?php else: ?>
                                        <form method="post" action="<?= base_url('setup/users/roles/revoke') ?>" class="inline-flex"
                                              onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_revoke_role'), 'js') ?>', html: '<b><?= esc($r['name'], 'js') ?></b> &larr; <b><?= esc($u['full_name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_revoke'), 'js') ?>', danger: true })">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="pivot_id" value="<?= (int) ($r['pivot_id'] ?? 0) ?>">
                                            <button type="submit" class="hover:text-rose-600 transition-colors leading-none" title="<?= esc(ld('App.revoke_role')) ?>">
                                                <i class="cil-x"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if ($isProtected): ?>
                            <div class="flex items-center justify-end">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500 text-[11px] font-bold"
                                      title="<?= esc(pms_t('Super Administrator & akun yang sedang aktif login tidak dapat diubah.', 'Super Administrator & active logged-in user cannot be modified.')) ?>">
                                    <i class="cil-lock-locked text-[11px]"></i>
                                    <?= esc(pms_t('Terkunci', 'Protected')) ?>
                                </span>
                            </div>
                        <?php else: ?>
                            <form method="post" action="<?= base_url('setup/users/roles/assign') ?>" class="flex items-center justify-end gap-1.5">
                                <?= csrf_field() ?>
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <select name="role_id" required class="px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-pms-primary max-w-[160px]">
                                    <option value=""><?= ld('App.choose_role') ?></option>
                                    <?php foreach ($roles as $r): ?>
                                        <?php if (! in_array((int) $r['id'], $ownedRoleIds, true)): ?>
                                            <option value="<?= (int) $r['id'] ?>"><?= esc($r['name']) ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="px-2.5 py-1.5 bg-pms-primary text-white text-xs font-bold rounded-lg hover:opacity-90">
                                    <?= ld('App.assign_btn') ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
