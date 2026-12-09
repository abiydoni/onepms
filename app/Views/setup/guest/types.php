<?= $this->extend('layouts/main') ?>

<?php
    $badgeColors = [
        'slate'   => 'bg-slate-100 text-slate-700 border-slate-200',
        'blue'    => 'bg-blue-50 text-blue-700 border-blue-200',
        'cyan'    => 'bg-cyan-50 text-cyan-700 border-cyan-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'indigo'  => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'amber'   => 'bg-amber-50 text-amber-700 border-amber-200',
        'orange'  => 'bg-orange-50 text-orange-700 border-orange-200',
        'rose'    => 'bg-rose-50 text-rose-700 border-rose-200',
        'purple'  => 'bg-purple-50 text-purple-700 border-purple-200',
    ];
?>

<?= $this->section('title') ?><?= ld('App.guest_type_vip') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-star mr-2"></i> <?= ld('App.guest_type_vip') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('front-office/guest') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-address-book"></i> <?= ld('App.guest_directory') ?>
        </a>
        <a href="<?= base_url('setup/guest-blacklist') ?>"
           class="bg-white border border-slate-200 text-rose-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-rose-50 flex items-center gap-1.5">
            <i class="cil-ban"></i> <?= ld('App.blacklist_short') ?>
        </a>
        <button type="button" onclick="openGuestTypeModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_guest_type') ?>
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
                    <th class="py-2.5 px-3 w-10 text-center"><?= ld('App.order_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.code_and_name') ?></th>
                    <th class="py-2.5 px-3 w-28"><?= ld('App.vip_level') ?></th>
                    <th class="py-2.5 px-3 text-center w-24"><?= ld('App.discount_percent') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.amenities_note') ?></th>
                    <th class="py-2.5 px-3 text-center w-24"><?= ld('App.guests_count_col') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($guest_types)): ?>
                <tr>
                    <td colspan="8" class="text-center py-10 text-slate-400">
                        <i class="cil-star text-3xl block mb-1"></i>
                        <?= ld('App.no_guest_types') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($guest_types as $gt): ?>
                <?php $bc = $badgeColors[$gt['badge_color'] ?? 'slate'] ?? $badgeColors['slate']; ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400"><?= (int) $gt['sort_order'] ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md border font-mono font-bold text-[10px] <?= $bc ?>"><?= esc($gt['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($gt['name']) ?></span>
                        </div>
                        <?php if (! empty($gt['description'])): ?>
                            <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($gt['description']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <?php if ((int) $gt['vip_level'] > 0): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 font-bold text-[10px]">
                                <i class="cil-star text-[10px]"></i> VIP <?= (int) $gt['vip_level'] ?>
                            </span>
                        <?php else: ?>
                            <span class="text-slate-400 text-[11px]"><?= ld('App.vip_none') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-center font-bold text-slate-700">
                        <?= rtrim(rtrim(number_format((float) $gt['discount_percent'], 2), '0'), '.') ?>%
                    </td>
                    <td class="py-2.5 px-3 text-slate-600 max-w-xs">
                        <?= esc($gt['amenities_note'] ?: '—') ?>
                    </td>
                    <td class="py-2.5 px-3 text-center">
                        <span class="px-2 py-0.5 rounded-md <?= (int) $gt['guest_count'] > 0 ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-400' ?> font-bold text-[10px]">
                            <?= (int) $gt['guest_count'] ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $gt['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $gt['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $gt['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openGuestTypeModal(<?= htmlspecialchars(json_encode($gt), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/guest-types/toggle/' . $gt['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_guest_type'), 'js') ?>', html: '<b><?= esc($gt['name'], 'js') ?></b> &rarr; <b><?= esc($gt['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $gt['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $gt['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($gt['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $gt['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/guest-types/delete/' . $gt['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_guest_type'), 'js') ?>', html: '<b><?= esc($gt['code'] . ' — ' . $gt['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Guest Type -->
<div id="modal-guest-type" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="gt-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-star mr-1.5"></i><?= ld('App.add_guest_type') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-guest-type')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="gt-form" method="post" action="<?= base_url('setup/guest-types/store') ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="gt-code" required maxlength="30" placeholder="VIP1"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.guest_type_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="gt-name" required placeholder="VIP 1 (Gold)"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.vip_level') ?></label>
                    <select name="vip_level" id="gt-vip" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="0"><?= ld('App.vip_none') ?></option>
                        <option value="1">VIP 1</option>
                        <option value="2">VIP 2</option>
                        <option value="3">VIP 3 (VVIP)</option>
                        <option value="4">VIP 4</option>
                        <option value="5">VIP 5</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.discount_percent') ?></label>
                    <input type="number" name="discount_percent" id="gt-disc" min="0" max="100" step="0.5" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.badge_color') ?></label>
                    <select name="badge_color" id="gt-color" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach (array_keys($badgeColors) as $c): ?>
                            <option value="<?= $c ?>"><?= ucfirst($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label>
                    <input type="number" name="sort_order" id="gt-sort" min="0" value="1" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="gt-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.amenities_note') ?></label>
                <input type="text" name="amenities_note" id="gt-amen" placeholder="Welcome Fruit Basket, Express CI/CO..."
                       class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="gt-desc" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-guest-type')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
function openGuestTypeModal(gt) {
    var form = document.getElementById('gt-form');
    if (!form) return;
    form.reset();

    if (gt && gt.id) {
        form.action = '<?= base_url('setup/guest-types/update') ?>/' + gt.id;
        document.getElementById('gt-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_guest_type'), 'js') ?>';
        document.getElementById('gt-code').value   = gt.code || '';
        document.getElementById('gt-name').value   = gt.name || '';
        document.getElementById('gt-vip').value    = gt.vip_level || 0;
        document.getElementById('gt-disc').value   = parseFloat(gt.discount_percent || 0);
        document.getElementById('gt-color').value  = gt.badge_color || 'slate';
        document.getElementById('gt-sort').value   = gt.sort_order || 0;
        document.getElementById('gt-active').value = parseInt(gt.is_active) === 1 ? '1' : '0';
        document.getElementById('gt-amen').value   = gt.amenities_note || '';
        document.getElementById('gt-desc').value   = gt.description || '';
    } else {
        form.action = '<?= base_url('setup/guest-types/store') ?>';
        document.getElementById('gt-modal-title').innerHTML = '<i class="cil-star mr-1.5"></i><?= esc(ld('App.add_guest_type'), 'js') ?>';
        document.getElementById('gt-vip').value    = 0;
        document.getElementById('gt-disc').value   = 0;
        document.getElementById('gt-color').value  = 'slate';
        document.getElementById('gt-sort').value   = 1;
        document.getElementById('gt-active').value = '1';
    }

    pmsOpenModal('modal-guest-type');
}

(function() {
    var m = document.getElementById('modal-guest-type');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-guest-type'); };
})();
</script>
<?= $this->endSection() ?>
