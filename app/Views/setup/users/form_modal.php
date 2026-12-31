<form id="user-form" action="<?= $user ? base_url('setup/users/list/update/' . $user['id']) : base_url('setup/users/list/store') ?>" method="POST" class="text-left space-y-3.5 mt-2">
    <?= csrf_field() ?>
    <input type="hidden" name="roles_submitted" value="1">

    <!-- Error Container -->
    <div id="modal-error-box" class="hidden bg-rose-50 border border-rose-200 text-rose-700 rounded-xl px-3 py-2 text-xs"></div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <!-- Nama Lengkap -->
        <div class="sm:col-span-2">
            <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.full_name') ?> <span class="text-rose-500">*</span></label>
            <input type="text" name="full_name" value="<?= esc($user['full_name'] ?? '') ?>"
                   class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:border-pms-primary focus:ring-2 focus:ring-pms-primary/20 outline-none text-xs"
                   placeholder="Siti Receptionist" required>
        </div>

        <!-- Username -->
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.username') ?> <span class="text-rose-500">*</span></label>
            <input type="text" name="username" value="<?= esc($user['username'] ?? '') ?>"
                   class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:border-pms-primary focus:ring-2 focus:ring-pms-primary/20 outline-none text-xs"
                   placeholder="siti_fo" required>
        </div>

        <!-- Email -->
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.email') ?> <span class="text-rose-500">*</span></label>
            <input type="email" name="email" value="<?= esc($user['email'] ?? '') ?>"
                   class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:border-pms-primary focus:ring-2 focus:ring-pms-primary/20 outline-none text-xs"
                   placeholder="siti@onepms.com" required>
        </div>

        <!-- Shift -->
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.work_shift') ?></label>
            <select name="shift" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:border-pms-primary outline-none text-xs bg-white">
                <option value="morning" <?= ($user['shift'] ?? 'morning') === 'morning' ? 'selected' : '' ?>><?= ld('App.shift_morning') ?></option>
                <option value="afternoon" <?= ($user['shift'] ?? '') === 'afternoon' ? 'selected' : '' ?>><?= ld('App.shift_afternoon') ?></option>
                <option value="night" <?= ($user['shift'] ?? '') === 'night' ? 'selected' : '' ?>><?= ld('App.shift_night') ?></option>
            </select>
        </div>

        <!-- Status -->
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
            <select name="is_active" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:border-pms-primary outline-none text-xs bg-white">
                <option value="1" <?= (int) ($user['is_active'] ?? 1) === 1 ? 'selected' : '' ?>><?= ld('App.active') ?></option>
                <option value="0" <?= (int) ($user['is_active'] ?? 1) === 0 ? 'selected' : '' ?>><?= ld('App.inactive') ?></option>
            </select>
        </div>

        <!-- Cabang / Properti -->
        <div class="sm:col-span-2">
            <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.branch_property') ?></label>
            <?php if (! empty($can_access_all_branches)): ?>
                <select name="branch_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:border-pms-primary outline-none text-xs bg-white">
                    <option value=""><?= ld('App.all_branches_ho') ?></option>
                    <?php foreach ($branches ?? [] as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" <?= (int) ($user['branch_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>>
                            <?= esc($b['code'] . ' — ' . $b['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <?php
                    $lockedBranch = $scoped_branch ?? ($branches[0] ?? null);
                    $lockedId     = $lockedBranch ? (int) $lockedBranch['id'] : (int) ($user['branch_id'] ?? 0);
                    $lockedLabel  = $lockedBranch
                        ? (($lockedBranch['code'] ?? '') . ' — ' . ($lockedBranch['name'] ?? ''))
                        : pms_t('Properti Aktif', 'Active Property');
                ?>
                <input type="hidden" name="branch_id" value="<?= $lockedId ?: '' ?>">
                <div class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-100 text-slate-700 text-xs font-semibold flex items-center justify-between">
                    <span><?= esc($lockedLabel) ?></span>
                    <span class="text-[10px] font-bold text-slate-400 flex items-center gap-1">
                        <i class="cil-lock-locked"></i> <?= esc(pms_t('Terkunci', 'Locked')) ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Password -->
        <div class="sm:col-span-2">
            <label class="block text-xs font-bold text-slate-600 mb-1">
                <?= ld('App.password') ?> <?= $user ? '<span class="font-normal text-slate-400">' . esc(ld('App.password_leave_blank')) . '</span>' : '<span class="text-rose-500">*</span>' ?>
            </label>
            <input type="password" name="password"
                   class="w-full px-3 py-2 rounded-xl border border-slate-200 focus:border-pms-primary focus:ring-2 focus:ring-pms-primary/20 outline-none text-xs"
                   placeholder="<?= $user ? '••••••••' : esc(ld('App.password_min_6')) ?>"
                   <?= $user ? '' : 'required' ?>>
        </div>
    </div>

    <!-- Role Assignment Langsung -->
    <div>
        <label class="block text-xs font-bold text-slate-600 mb-1.5"><?= ld('App.user_roles_label') ?></label>
        <div class="max-h-36 overflow-y-auto border border-slate-200 rounded-xl divide-y divide-slate-100 bg-slate-50/40">
            <?php foreach ($roles ?? [] as $r): ?>
            <?php $checked = in_array((int) $r['id'], $userRoleIds ?? [], true); ?>
            <label class="flex items-center justify-between px-3 py-1.5 hover:bg-white cursor-pointer text-xs">
                <span class="flex items-center gap-2">
                    <input type="checkbox" name="role_ids[]" value="<?= (int) $r['id'] ?>"
                           class="w-3.5 h-3.5 rounded accent-pms-primary" <?= $checked ? 'checked' : '' ?>>
                    <span class="font-semibold text-slate-700"><?= esc($r['name']) ?></span>
                </span>
                <?php $rLvl = \App\Models\PmsRoleModel::resolveRoleLevel($r); ?>
                <?php if (! empty($r['is_superadmin']) || $rLvl >= 100): ?>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-rose-50 text-rose-600">SUPERADMIN</span>
                <?php elseif ($rLvl >= 80): ?>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-600">ADMIN ONEPMS</span>
                <?php elseif ($rLvl >= 50): ?>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-50 text-amber-700">ADMIN PROPERTY</span>
                <?php else: ?>
                    <code class="text-[10px] text-slate-400"><?= esc($r['role_key']) ?></code>
                <?php endif; ?>
            </label>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
        <button type="button" onclick="Swal.close()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200 text-xs">
            <?= ld('App.cancel') ?>
        </button>
        <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90 text-xs flex items-center gap-1.5">
            <i class="cil-check"></i> <?= $user ? ld('App.save_changes') : ld('App.add_user') ?>
        </button>
    </div>
</form>
