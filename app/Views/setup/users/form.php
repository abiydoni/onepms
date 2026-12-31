<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= $user ? ld('App.edit_user') : ld('App.add_user') ?><?= $this->endSection() ?>
<?= $this->section('header') ?>
    <i class="cil-<?= $user ? 'pencil' : 'user-plus' ?> mr-2"></i>
    <?= $user ? ld('App.edit_user') . ': ' . esc($user['full_name']) : ld('App.add_new_user') ?>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <a href="<?= base_url('setup/users/list') ?>"
       class="bg-white px-4 py-2 rounded-xl shadow-sm border border-slate-200 font-bold text-xs text-slate-600 hover:bg-slate-50 flex items-center gap-2">
        <i class="cil-arrow-left"></i> <?= ld('App.back') ?>
    </a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('errors')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-3 text-xs">
    <p class="font-bold mb-1"><i class="cil-warning mr-1"></i><?= ld('App.has_errors') ?></p>
    <ul class="list-disc list-inside space-y-0.5">
        <?php foreach (session('errors') as $err): ?>
            <li><?= esc($err) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-3 text-xs font-semibold">
    <i class="cil-warning mr-1"></i><?= esc(session('error')) ?>
</div>
<?php endif; ?>

<div class="max-w-2xl bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <form method="post"
          action="<?= $user ? base_url('setup/users/list/update/' . $user['id']) : base_url('setup/users/list/store') ?>"
          class="p-6 space-y-4">
        <?= csrf_field() ?>
        <input type="hidden" name="roles_submitted" value="1">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.full_name') ?> <span class="text-rose-500">*</span></label>
                <input type="text" name="full_name" required
                       value="<?= esc(old('full_name', $user['full_name'] ?? '')) ?>"
                       class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.username') ?> <span class="text-rose-500">*</span></label>
                <input type="text" name="username" required
                       value="<?= esc(old('username', $user['username'] ?? '')) ?>"
                       class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.email') ?> <span class="text-rose-500">*</span></label>
                <input type="email" name="email" required
                       value="<?= esc(old('email', $user['email'] ?? '')) ?>"
                       class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.work_shift') ?></label>
                <select name="shift" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl bg-white">
                    <?php foreach (['morning' => ld('App.shift_morning'), 'afternoon' => ld('App.shift_afternoon'), 'night' => ld('App.shift_night')] as $val => $label): ?>
                        <option value="<?= $val ?>" <?= old('shift', $user['shift'] ?? 'morning') === $val ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                <select name="is_active" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl bg-white">
                    <option value="1" <?= (int) old('is_active', $user['is_active'] ?? 1) === 1 ? 'selected' : '' ?>><?= ld('App.active') ?></option>
                    <option value="0" <?= (int) old('is_active', $user['is_active'] ?? 1) === 0 ? 'selected' : '' ?>><?= ld('App.inactive') ?></option>
                </select>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-600 mb-1"><?= ld('App.branch_property') ?></label>
                <?php if (! empty($can_access_all_branches)): ?>
                    <select name="branch_id" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.all_branches_ho') ?></option>
                        <?php foreach ($branches ?? [] as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" <?= (int) old('branch_id', $user['branch_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>>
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

            <div class="sm:col-span-2">
                <label class="block text-xs font-bold text-slate-600 mb-1">
                    <?= ld('App.password') ?> <?= $user ? '<span class="text-slate-400 font-normal">' . esc(ld('App.password_leave_blank')) . '</span>' : '<span class="text-rose-500">*</span>' ?>
                </label>
                <input type="password" name="password" <?= $user ? '' : 'required' ?>
                       placeholder="<?= esc(ld('App.password_min_6')) ?>"
                       class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-pms-primary/30">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1.5"><?= ld('App.user_roles_label') ?></label>
            <div class="border border-slate-200 rounded-xl divide-y divide-slate-100">
                <?php foreach ($roles ?? [] as $r): ?>
                <?php $checked = in_array((int) $r['id'], $userRoleIds ?? [], true); ?>
                <label class="flex items-center justify-between px-3 py-2 hover:bg-slate-50 cursor-pointer text-xs">
                    <span class="flex items-center gap-2">
                        <input type="checkbox" name="role_ids[]" value="<?= (int) $r['id'] ?>"
                               class="w-3.5 h-3.5 rounded accent-pms-primary" <?= $checked ? 'checked' : '' ?>>
                        <span class="font-semibold text-slate-700"><?= esc($r['name']) ?></span>
                    </span>
                    <code class="text-[10px] text-slate-400"><?= esc($r['role_key']) ?></code>
                </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
            <a href="<?= base_url('setup/users/list') ?>" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200"><?= ld('App.cancel') ?></a>
            <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold text-white bg-pms-primary hover:opacity-90 flex items-center gap-1.5">
                <i class="cil-check"></i> <?= $user ? ld('App.save_changes') : ld('App.add_user') ?>
            </button>
        </div>
    </form>
</div>

<?= $this->endSection() ?>
