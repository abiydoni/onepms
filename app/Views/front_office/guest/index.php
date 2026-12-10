<?= $this->extend('layouts/main') ?>

<?php
    $gtColorMap = [
        'slate'   => 'bg-slate-100 text-slate-700',
        'blue'    => 'bg-blue-50 text-blue-700',
        'cyan'    => 'bg-cyan-50 text-cyan-700',
        'emerald' => 'bg-emerald-50 text-emerald-700',
        'indigo'  => 'bg-indigo-50 text-indigo-700',
        'amber'   => 'bg-amber-50 text-amber-700',
        'orange'  => 'bg-orange-50 text-orange-700',
        'rose'    => 'bg-rose-50 text-rose-700',
        'purple'  => 'bg-purple-50 text-purple-700',
    ];
?>

<?= $this->section('title') ?><?= ld('App.guest_directory') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-address-book mr-2"></i> <?= ld('App.guest_directory') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= base_url('setup/guest-types') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-star"></i> <?= ld('App.guest_type_short') ?>
        </a>
        <a href="<?= base_url('setup/guest-blacklist') ?>"
           class="bg-white border border-slate-200 text-rose-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-rose-50 flex items-center gap-1.5">
            <i class="cil-ban"></i> <?= ld('App.blacklist_short') ?>
        </a>
        <button type="button" onclick="openGuestModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-user-plus"></i> <?= ld('App.add_guest') ?>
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

<!-- Filter Bar -->
<form method="get" action="<?= base_url('front-office/guest') ?>" class="mb-4 flex flex-wrap gap-2 items-center">
    <div class="relative flex-1 min-w-[220px]">
        <i class="cil-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
               placeholder="<?= esc(ld('App.search_guest_placeholder')) ?>"
               class="w-full pl-8 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
    </div>
    <select name="guest_type_id" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_guest_types') ?></option>
        <?php foreach ($guest_types ?? [] as $gt): ?>
            <option value="<?= (int) $gt['id'] ?>" <?= (int) ($filters['guest_type_id'] ?? 0) === (int) $gt['id'] ? 'selected' : '' ?>>
                <?= esc($gt['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="status" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_guest_statuses') ?></option>
        <option value="normal" <?= ($filters['status'] ?? '') === 'normal' ? 'selected' : '' ?>><?= ld('App.filter_normal') ?></option>
        <option value="vip" <?= ($filters['status'] ?? '') === 'vip' ? 'selected' : '' ?>><?= ld('App.filter_vip') ?></option>
        <option value="member" <?= ($filters['status'] ?? '') === 'member' ? 'selected' : '' ?>><?= ld('App.filter_member') ?></option>
        <option value="blacklisted" <?= ($filters['status'] ?? '') === 'blacklisted' ? 'selected' : '' ?>><?= ld('App.filter_blacklisted') ?></option>
    </select>
    <button type="submit" class="px-4 py-2 bg-pms-primary text-white text-xs font-bold rounded-xl hover:opacity-90">
        <?= ld('App.search') ?>
    </button>
    <?php if (! empty(array_filter($filters ?? []))): ?>
        <a href="<?= base_url('front-office/guest') ?>" class="px-3 py-2 bg-slate-100 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-200">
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
                    <th class="py-2.5 px-3"><?= ld('App.guest_type_col') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($guests)): ?>
                <tr>
                    <td colspan="7" class="text-center py-10 text-slate-400">
                        <i class="cil-address-book text-3xl block mb-1"></i>
                        <?= ld('App.no_guests') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($guests as $g): ?>
                <?php
                    $fullName = trim(($g['title'] ? $g['title'] . '. ' : '') . $g['first_name'] . ' ' . ($g['last_name'] ?? ''));
                    $gtLabel  = $g['gt_name'] ?: ($g['guest_type'] ?: 'Regular');
                    $gtBadge  = $gtColorMap[$g['gt_color'] ?? 'slate'] ?? $gtColorMap['slate'];
                    $isBl     = ! empty($g['is_blacklisted']);
                ?>
                <tr class="hover:bg-slate-50/70 transition-colors <?= $isBl ? 'bg-rose-50/30' : '' ?>">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800 flex items-center gap-1.5">
                            <span><?= esc($fullName) ?></span>
                            <?php if ((int) ($g['vip_level'] ?? 0) > 0): ?>
                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold">VIP <?= (int) $g['vip_level'] ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-[10px] text-slate-400">
                            <?= esc($g['nationality'] ?: '—') ?><?= ! empty($g['city']) ? ' · ' . esc($g['city']) : '' ?>
                        </div>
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
                    <td class="py-2.5 px-3">
                        <div class="flex flex-wrap items-center gap-1">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold <?= $gtBadge ?>"><?= esc($gtLabel) ?></span>
                            <?php if (! empty($g['is_member'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[9px] font-bold">
                                    <?= ld('App.member_badge') ?><?= ! empty($g['member_code']) ? ': ' . esc($g['member_code']) : '' ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if ($isBl): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700" title="<?= esc($g['blacklist_reason'] ?? '') ?>">
                                <i class="cil-ban text-[10px]"></i> <?= ld('App.blacklist_badge') ?>
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> <?= ld('App.normal_badge') ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openGuestModal(<?= htmlspecialchars(json_encode($g), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('front-office/guest/toggle-blacklist/' . $g['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc($isBl ? ld('App.confirm_unblacklist_guest') : ld('App.confirm_blacklist_guest'), 'js') ?>', html: '<b><?= esc($fullName, 'js') ?></b>', icon: 'warning', confirmText: '<?= esc($isBl ? ld('App.yes_unblacklist') : ld('App.yes_blacklist'), 'js') ?>', confirmColor: '<?= $isBl ? '#10b981' : '#ef4444' ?>', danger: <?= $isBl ? 'false' : 'true' ?> })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $isBl ? 'hover:bg-emerald-100 hover:text-emerald-700' : 'hover:bg-amber-100 hover:text-amber-700' ?>"
                                        title="<?= esc($isBl ? ld('App.remove_blacklist') : ld('App.add_to_blacklist')) ?>">
                                    <i class="cil-<?= $isBl ? 'check' : 'ban' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('front-office/guest/delete/' . $g['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_guest'), 'js') ?>', html: '<b><?= esc($fullName, 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Guest -->
<div id="modal-guest" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="gs-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-user-plus mr-1.5"></i><?= ld('App.add_guest') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-guest')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="gs-form" method="post" action="<?= base_url('front-office/guest/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.guest_title') ?></label>
                    <select name="title" id="gs-title" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="Mr">Mr.</option>
                        <option value="Mrs">Mrs.</option>
                        <option value="Ms">Ms.</option>
                        <option value="Dr">Dr.</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.first_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="first_name" id="gs-first" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.last_name') ?></label>
                    <input type="text" name="last_name" id="gs-last" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.phone') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="phone" id="gs-phone" required placeholder="0812xxxxxxxx" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.email') ?></label>
                    <input type="email" name="email" id="gs-email" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.guest_type_short') ?></label>
                    <select name="guest_type_id" id="gs-type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($guest_types ?? [] as $gt): ?>
                            <option value="<?= (int) $gt['id'] ?>"><?= esc($gt['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.id_type') ?></label>
                    <select name="id_type" id="gs-id-type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="KTP">KTP</option>
                        <option value="Passport">Passport</option>
                        <option value="SIM">SIM</option>
                        <option value="KITAS">KITAS</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.id_number') ?></label>
                    <input type="text" name="id_number" id="gs-id-num" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.gender') ?></label>
                    <select name="gender" id="gs-gender" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="M"><?= ld('App.gender_m') ?></option>
                        <option value="F"><?= ld('App.gender_f') ?></option>
                        <option value="O"><?= ld('App.gender_o') ?></option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.dob') ?></label>
                    <input type="date" name="dob" id="gs-dob" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.nationality') ?></label>
                    <input type="text" name="nationality" id="gs-nat" value="Indonesia" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.city') ?></label>
                    <input type="text" name="city" id="gs-city" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.country') ?></label>
                    <input type="text" name="country" id="gs-country" value="Indonesia" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.company_name') ?></label>
                    <input type="text" name="company_name" id="gs-company" placeholder="PT / Instansi / Travel" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <!-- Membership -->
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <label class="flex items-center gap-2 cursor-pointer font-bold text-slate-700">
                    <input type="checkbox" name="is_member" id="gs-is-member" value="1" onchange="toggleMemberFields()" class="w-4 h-4 rounded accent-pms-primary">
                    <span><?= ld('App.is_member_label') ?></span>
                </label>
                <div id="gs-member-fields" class="hidden grid-cols-2 gap-3 pt-1">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 mb-1"><?= ld('App.member_code') ?></label>
                        <input type="text" name="member_code" id="gs-member-code" placeholder="MEM-001" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 mb-1"><?= ld('App.membership_level') ?></label>
                        <input type="text" name="membership_level" id="gs-member-lvl" placeholder="Silver / Gold / Platinum" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
                    </div>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.address') ?></label>
                <textarea name="address" id="gs-addr" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <textarea name="notes" id="gs-notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-guest')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
function toggleMemberFields() {
    var checked = document.getElementById('gs-is-member')?.checked;
    var wrap    = document.getElementById('gs-member-fields');
    if (!wrap) return;
    wrap.classList.toggle('hidden', !checked);
    wrap.classList.toggle('grid', !!checked);
}

function openGuestModal(g) {
    var form = document.getElementById('gs-form');
    if (!form) return;
    form.reset();

    if (g && g.id) {
        form.action = '<?= base_url('front-office/guest/update') ?>/' + g.id;
        document.getElementById('gs-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_guest'), 'js') ?>';
        document.getElementById('gs-title').value       = g.title || 'Mr';
        document.getElementById('gs-first').value       = g.first_name || '';
        document.getElementById('gs-last').value        = g.last_name || '';
        document.getElementById('gs-phone').value       = g.phone || '';
        document.getElementById('gs-email').value       = g.email || '';
        document.getElementById('gs-type').value        = g.guest_type_id || '';
        document.getElementById('gs-id-type').value     = g.id_type || 'KTP';
        document.getElementById('gs-id-num').value      = g.id_number || '';
        document.getElementById('gs-gender').value      = g.gender || 'M';
        document.getElementById('gs-dob').value         = g.dob || '';
        document.getElementById('gs-nat').value         = g.nationality || 'Indonesia';
        document.getElementById('gs-city').value        = g.city || '';
        document.getElementById('gs-country').value     = g.country || 'Indonesia';
        document.getElementById('gs-company').value     = g.company_name || '';
        document.getElementById('gs-is-member').checked = parseInt(g.is_member || 0) === 1;
        document.getElementById('gs-member-code').value = g.member_code || '';
        document.getElementById('gs-member-lvl').value  = g.membership_level || '';
        document.getElementById('gs-addr').value        = g.address || '';
        document.getElementById('gs-notes').value       = g.notes || '';
    } else {
        form.action = '<?= base_url('front-office/guest/store') ?>';
        document.getElementById('gs-modal-title').innerHTML = '<i class="cil-user-plus mr-1.5"></i><?= esc(ld('App.add_guest'), 'js') ?>';
        document.getElementById('gs-nat').value         = 'Indonesia';
        document.getElementById('gs-country').value     = 'Indonesia';
        document.getElementById('gs-is-member').checked = false;
    }

    toggleMemberFields();
    pmsOpenModal('modal-guest');
}

(function() {
    var m = document.getElementById('modal-guest');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-guest'); };
})();
</script>
<?= $this->endSection() ?>
