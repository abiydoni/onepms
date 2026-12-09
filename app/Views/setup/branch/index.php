<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.branch_list') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-building mr-2"></i> <?= ld('App.branch_list') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/property-settings') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3.5 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-settings"></i> <?= ld('App.property_settings') ?>
        </a>
        <button type="button" onclick="openBranchModal()"
                class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_branch') ?>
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

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-10">#</th>
                    <th class="py-2.5 px-3"><?= ld('App.code_and_branch') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.type_and_company') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.location_and_manager') ?></th>
                    <th class="py-2.5 px-3 text-center"><?= ld('App.rooms_col') ?></th>
                    <th class="py-2.5 px-3 text-center"><?= ld('App.user_count') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-40"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($branches)): ?>
                <tr>
                    <td colspan="8" class="text-center py-10 text-slate-400"><?= ld('App.no_branches') ?></td>
                </tr>
                <?php else: ?>
                <?php
                    $no         = 1;
                    $typeColors = [
                        'HEAD_OFFICE' => 'bg-indigo-50 text-indigo-700',
                        'HOTEL'       => 'bg-blue-50 text-blue-700',
                        'RESORT'      => 'bg-emerald-50 text-emerald-700',
                        'VILLA'       => 'bg-amber-50 text-amber-700',
                        'BOUTIQUE'    => 'bg-purple-50 text-purple-700',
                    ];
                ?>
                <?php foreach ($branches as $b): ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800 flex items-center gap-1.5">
                            <?= esc($b['name']) ?>
                            <?php if (! empty($b['is_main'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[9px] font-bold"><?= ld('App.main_badge') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-[11px] text-slate-400">
                            <code><?= esc($b['code']) ?></code>
                            <?php if (! empty($b['phone'])): ?> · <?= esc($b['phone']) ?><?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold <?= $typeColors[$b['branch_type']] ?? 'bg-slate-100 text-slate-600' ?>">
                            <?= esc(str_replace('_', ' ', $b['branch_type'])) ?>
                        </span>
                        <div class="text-[11px] text-slate-400 mt-0.5"><?= esc($b['company_name'] ?: '—') ?></div>
                    </td>
                    <td class="py-2.5 px-3 text-slate-600">
                        <div><?= esc(implode(', ', array_filter([$b['city'] ?? '', $b['province'] ?? ''])) ?: '—') ?></div>
                        <div class="text-[11px] text-slate-400">
                            <?= ! empty($b['manager_name']) ? 'GM/Mgr: ' . esc($b['manager_name']) : '—' ?> · <?= esc($b['timezone']) ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 text-center font-bold text-slate-700">
                        <?= (int) ($b['total_rooms'] ?? 0) ?>
                    </td>
                    <td class="py-2.5 px-3 text-center">
                        <a href="<?= base_url('setup/users/list?branch_id=' . $b['id']) ?>"
                           class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[11px] hover:bg-blue-50 hover:text-blue-700"
                           title="Lihat user di cabang ini">
                            <i class="cil-user text-[10px]"></i> <?= (int) ($b['user_count'] ?? 0) ?>
                        </a>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= ! empty($b['is_active']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= ! empty($b['is_active']) ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= ! empty($b['is_active']) ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <?php if (empty($b['is_main'])): ?>
                            <form method="post" action="<?= base_url('setup/branch-list/set-main/' . $b['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: 'Jadikan Cabang Utama?', html: 'Cabang <b><?= esc($b['name'], 'js') ?></b> akan dijadikan cabang utama.', icon: 'question', confirmText: 'Ya, Jadikan Utama' })">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700" title="Jadikan Cabang Utama">
                                    <i class="cil-star"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            <button type="button" onclick='openBranchModal(<?= htmlspecialchars(json_encode($b), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-amber-100 hover:text-amber-700" title="Edit Cabang">
                                <i class="cil-pencil"></i>
                            </button>
                            <?php if (empty($b['is_main'])): ?>
                            <form method="post" action="<?= base_url('setup/branch-list/toggle/' . $b['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= ! empty($b['is_active']) ? 'Nonaktifkan' : 'Aktifkan' ?> Cabang?', html: 'Status cabang <b><?= esc($b['name'], 'js') ?></b> akan diubah menjadi <b><?= ! empty($b['is_active']) ? 'Nonaktif' : 'Aktif' ?></b>.', icon: 'warning', confirmText: 'Ya, Ubah Status', confirmColor: '<?= ! empty($b['is_active']) ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 <?= ! empty($b['is_active']) ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= ! empty($b['is_active']) ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                    <i class="cil-<?= ! empty($b['is_active']) ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/branch-list/delete/' . $b['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: 'Hapus Cabang?', html: 'Cabang <b><?= esc($b['name'], 'js') ?></b> akan dihapus.', confirmText: 'Ya, Hapus', danger: true })">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-100 hover:text-rose-700" title="Hapus Cabang">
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
<!-- Modal Create / Edit Branch -->
<div id="branch-modal" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="branch-modal-title" class="font-bold text-slate-800 text-sm">Tambah Cabang / Properti</h3>
            <button type="button" onclick="pmsCloseModal('branch-modal')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="branch-form" method="post" class="p-5 space-y-3.5 overflow-y-auto text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.branch_code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="b-code" required placeholder="BDG-01"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl uppercase font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.branch_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="b-name" required placeholder="OnePMS Hotel Bandung"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.property_type') ?></label>
                    <select name="branch_type" id="b-type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="HOTEL">Hotel</option>
                        <option value="RESORT">Resort</option>
                        <option value="VILLA">Villa</option>
                        <option value="BOUTIQUE">Boutique Hotel</option>
                        <option value="HEAD_OFFICE">Head Office</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.parent_company') ?></label>
                    <select name="company_id" id="b-company" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.select_company') ?></option>
                        <?php foreach ($companies ?? [] as $comp): ?>
                            <option value="<?= (int) $comp['id'] ?>"><?= esc($comp['code'] . ' — ' . $comp['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.phone') ?></label>
                    <input type="text" name="phone" id="b-phone" placeholder="(022) 555-0188"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.branch_email') ?></label>
                    <input type="email" name="email" id="b-email" placeholder="bandung@hotel.com"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.manager_name') ?></label>
                    <input type="text" name="manager_name" id="b-mgr"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div class="sm:col-span-3">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.address') ?></label>
                    <textarea name="address" id="b-address" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.city') ?></label>
                    <input type="text" name="city" id="b-city" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.province') ?></label>
                    <input type="text" name="province" id="b-province" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1"><?= ld('App.timezone') ?></label>
                        <select name="timezone" id="b-tz" class="w-full px-2 py-2 border border-slate-200 rounded-xl bg-white">
                            <option value="Asia/Jakarta">WIB</option>
                            <option value="Asia/Makassar">WITA</option>
                            <option value="Asia/Jayapura">WIT</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1"><?= ld('App.total_rooms') ?></label>
                        <input type="number" min="0" name="total_rooms" id="b-rooms" value="0" class="w-full px-2 py-2 border border-slate-200 rounded-xl">
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-5 pt-1">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_main" value="1" id="b-main" class="w-4 h-4 rounded accent-blue-600">
                    <span class="font-bold text-blue-700"><?= ld('App.set_as_main') ?></span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer" id="b-wrap-active">
                    <input type="checkbox" name="is_active" value="1" id="b-active" checked class="w-4 h-4 rounded accent-emerald-600">
                    <span class="font-bold text-emerald-700"><?= ld('App.active') ?></span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('branch-modal')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openBranchModal(data = null) {
    const form  = document.getElementById('branch-form');
    const title = document.getElementById('branch-modal-title');
    form.reset();

    if (data) {
        title.textContent = '<?= esc(ld('App.edit_branch_title'), 'js') ?>';
        form.action = `<?= base_url('setup/branch-list/update') ?>/${data.id}`;
        document.getElementById('b-code').value     = data.code || '';
        document.getElementById('b-name').value     = data.name || '';
        document.getElementById('b-type').value     = data.branch_type || 'HOTEL';
        document.getElementById('b-company').value  = data.company_id || '';
        document.getElementById('b-phone').value    = data.phone || '';
        document.getElementById('b-email').value    = data.email || '';
        document.getElementById('b-mgr').value      = data.manager_name || '';
        document.getElementById('b-address').value  = data.address || '';
        document.getElementById('b-city').value     = data.city || '';
        document.getElementById('b-province').value = data.province || '';
        document.getElementById('b-tz').value       = data.timezone || 'Asia/Jakarta';
        document.getElementById('b-rooms').value    = data.total_rooms ?? 0;
        document.getElementById('b-main').checked   = parseInt(data.is_main) === 1;
        document.getElementById('b-active').checked = parseInt(data.is_active) === 1;
        document.getElementById('b-wrap-active').classList.remove('hidden');
    } else {
        title.textContent = '<?= esc(ld('App.add_branch_title'), 'js') ?>';
        form.action = `<?= base_url('setup/branch-list/store') ?>`;
        document.getElementById('b-rooms').value    = 0;
        document.getElementById('b-active').checked = true;
        document.getElementById('b-wrap-active').classList.add('hidden');
    }

    pmsOpenModal('branch-modal');
}

document.getElementById('branch-modal')?.addEventListener('click', e => {
    if (e.target.id === 'branch-modal') pmsCloseModal('branch-modal');
});
</script>
<?= $this->endSection() ?>
