<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.blacklist_guests') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-ban mr-2 text-rose-500"></i> <?= ld('App.blacklist_guests') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('front-office/guest') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-address-book"></i> <?= ld('App.guest_directory') ?>
        </a>
        <a href="<?= base_url('setup/guest-types') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-star"></i> <?= ld('App.guest_type_short') ?>
        </a>
        <button type="button" onclick="pmsOpenModal('modal-add-blacklist')"
                class="bg-rose-600 text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-ban"></i> <?= ld('App.add_to_blacklist') ?>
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

<div class="mb-4 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl px-4 py-2.5 text-xs flex items-center gap-2">
    <i class="cil-warning text-base text-amber-600"></i>
    <span><?= ld('App.blacklist_warning_banner') ?></span>
</div>

<!-- Search Bar -->
<form method="get" action="<?= base_url('setup/guest-blacklist') ?>" class="mb-4 flex gap-2 items-center">
    <div class="relative flex-1 min-w-[220px]">
        <i class="cil-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" name="q" value="<?= esc($search ?? '') ?>"
               placeholder="<?= esc(ld('App.search_guest_placeholder')) ?>"
               class="w-full pl-8 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
    </div>
    <button type="submit" class="px-4 py-2 bg-pms-primary text-white text-xs font-bold rounded-xl hover:opacity-90">
        <?= ld('App.search') ?>
    </button>
    <?php if (! empty($search)): ?>
        <a href="<?= base_url('setup/guest-blacklist') ?>" class="px-3 py-2 bg-slate-100 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-200">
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
                    <th class="py-2.5 px-3"><?= ld('App.guest_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.contact_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.identity_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.blacklist_reason') ?></th>
                    <th class="py-2.5 px-3 w-36"><?= ld('App.blacklisted_date') ?></th>
                    <th class="py-2.5 px-3 text-right w-36"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($blacklisted)): ?>
                <tr>
                    <td colspan="7" class="text-center py-10 text-slate-400">
                        <i class="cil-check-circle text-3xl block mb-1 text-emerald-400"></i>
                        <?= ld('App.no_blacklisted_guests') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($blacklisted as $g): ?>
                <?php $fullName = trim(($g['title'] ? $g['title'] . '. ' : '') . $g['first_name'] . ' ' . ($g['last_name'] ?? '')); ?>
                <tr class="hover:bg-rose-50/40 transition-colors">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-rose-700"><?= esc($fullName) ?></div>
                        <div class="text-[10px] text-slate-400"><?= esc($g['nationality'] ?: '—') ?></div>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <div class="font-medium text-slate-700"><?= esc($g['phone'] ?: '—') ?></div>
                        <?php if (! empty($g['email'])): ?>
                            <div class="text-[10px] text-slate-400"><?= esc($g['email']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <?php if (! empty($g['id_number'])): ?>
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[9px] font-bold uppercase"><?= esc($g['id_type'] ?: 'ID') ?></span>
                            <span class="font-mono text-slate-700 ml-1"><?= esc($g['id_number']) ?></span>
                        <?php else: ?>
                            <span class="text-slate-400">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-slate-600 max-w-md">
                        <?= esc($g['blacklist_reason'] ?: '—') ?>
                    </td>
                    <td class="py-2.5 px-3 text-slate-500 text-[11px] whitespace-nowrap">
                        <?= ! empty($g['blacklisted_at']) ? date('d/m/Y H:i', strtotime($g['blacklisted_at'])) : '—' ?>
                    </td>
                    <td class="py-2.5 px-3 text-right">
                        <form method="post" action="<?= base_url('setup/guest-blacklist/remove/' . $g['id']) ?>" class="inline-block"
                              onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_unblacklist_guest'), 'js') ?>', html: '<b><?= esc($fullName, 'js') ?></b>', icon: 'question', confirmText: '<?= esc(ld('App.yes_unblacklist'), 'js') ?>', confirmColor: '#10b981' })">
                            <?= csrf_field() ?>
                            <button type="submit"
                                    class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-bold text-[11px] inline-flex items-center gap-1 transition-colors">
                                <i class="cil-check"></i> <?= ld('App.remove_blacklist') ?>
                            </button>
                        </form>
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
<!-- Modal: Add Guest to Blacklist -->
<div id="modal-add-blacklist" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-rose-50">
            <h3 class="font-bold text-rose-800 text-sm">
                <i class="cil-ban mr-1.5"></i><?= ld('App.add_to_blacklist') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-add-blacklist')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('setup/guest-blacklist/add') ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.guest_name') ?> <span class="text-rose-500">*</span></label>
                <select name="guest_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value=""><?= ld('App.select_guest_blacklist') ?></option>
                    <?php foreach ($candidates ?? [] as $c): ?>
                        <?php $cName = trim(($c['title'] ? $c['title'] . '. ' : '') . $c['first_name'] . ' ' . ($c['last_name'] ?? '')); ?>
                        <option value="<?= (int) $c['id'] ?>">
                            <?= esc($cName) ?><?= ! empty($c['phone']) ? ' (' . esc($c['phone']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.blacklist_reason') ?> <span class="text-rose-500">*</span></label>
                <textarea name="blacklist_reason" rows="3" required
                          class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-add-blacklist')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 text-white font-bold hover:opacity-90 flex items-center gap-1.5">
                    <i class="cil-ban"></i> <?= ld('App.yes_blacklist') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    var m = document.getElementById('modal-add-blacklist');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-add-blacklist'); };
})();
</script>
<?= $this->endSection() ?>
