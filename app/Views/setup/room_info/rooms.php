<?= $this->extend('layouts/main') ?>

<?php
    $statusBadgeMap = [
        'blue'    => 'bg-blue-50 text-blue-700 border-blue-200',
        'sky'     => 'bg-sky-50 text-sky-700 border-sky-200',
        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'green'   => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'orange'  => 'bg-orange-50 text-orange-700 border-orange-200',
        'amber'   => 'bg-amber-50 text-amber-700 border-amber-200',
        'indigo'  => 'bg-indigo-50 text-indigo-700 border-indigo-200',
        'cyan'    => 'bg-cyan-50 text-cyan-700 border-cyan-200',
        'red'     => 'bg-rose-50 text-rose-700 border-rose-200',
        'rose'    => 'bg-rose-50 text-rose-700 border-rose-200',
        'purple'  => 'bg-purple-50 text-purple-700 border-purple-200',
        'slate'   => 'bg-slate-100 text-slate-600 border-slate-200',
    ];
?>

<?= $this->section('title') ?><?= ld('App.room_master_list') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-door mr-2"></i> <?= ld('App.room_master_list') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= base_url('setup/floors-wings') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-layers"></i> <?= ld('App.floor_wing_short') ?>
        </a>
        <a href="<?= base_url('setup/room-statuses') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-tags"></i> <?= ld('App.room_status_short') ?>
        </a>
        <button type="button" onclick="pmsOpenModal('modal-bulk-room')"
                class="bg-indigo-50 border border-indigo-200 text-indigo-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-indigo-100 flex items-center gap-1.5">
            <i class="cil-clone"></i> <?= ld('App.bulk_generate_rooms') ?>
        </button>
        <button type="button" onclick="openRoomModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_room') ?>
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
<form method="get" action="<?= base_url('setup/room-master') ?>" class="mb-4 flex flex-wrap gap-2 items-center">
    <div class="relative flex-1 min-w-[200px]">
        <i class="cil-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
               placeholder="<?= esc(ld('App.search_room_placeholder')) ?>"
               class="w-full pl-8 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
    </div>
    <select name="room_type_id" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_room_types') ?></option>
        <?php foreach ($room_types ?? [] as $rt): ?>
            <option value="<?= (int) $rt['id'] ?>" <?= (int) ($filters['room_type_id'] ?? 0) === (int) $rt['id'] ? 'selected' : '' ?>>
                <?= esc($rt['code'] . ' — ' . $rt['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="floor_wing_id" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_floors') ?></option>
        <?php foreach ($floors ?? [] as $fl): ?>
            <option value="<?= (int) $fl['id'] ?>" <?= (int) ($filters['floor_wing_id'] ?? 0) === (int) $fl['id'] ? 'selected' : '' ?>>
                <?= esc($fl['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="status_id" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_statuses') ?></option>
        <?php foreach ($statuses ?? [] as $st): ?>
            <option value="<?= (int) $st['id'] ?>" <?= (int) ($filters['status_id'] ?? 0) === (int) $st['id'] ? 'selected' : '' ?>>
                <?= esc($st['code'] . ' — ' . $st['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="px-4 py-2 bg-pms-primary text-white text-xs font-bold rounded-xl hover:opacity-90">
        <?= ld('App.search') ?>
    </button>
    <?php if (! empty(array_filter($filters ?? []))): ?>
        <a href="<?= base_url('setup/room-master') ?>" class="px-3 py-2 bg-slate-100 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-200">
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
                    <th class="py-2.5 px-3"><?= ld('App.room_number') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.room_type_short') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.floor_wing') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.room_status') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.smoking_policy') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.view_type') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($rooms)): ?>
                <tr>
                    <td colspan="9" class="text-center py-10 text-slate-400">
                        <i class="cil-door text-3xl block mb-1"></i>
                        <?= ld('App.no_rooms') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($rooms as $r): ?>
                <?php $sClass = $statusBadgeMap[$r['status_color'] ?? 'slate'] ?? 'bg-slate-100 text-slate-600 border-slate-200'; ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-slate-800 text-white font-mono font-bold text-[11px]"><?= esc($r['room_number']) ?></span>
                            <?php if (! empty($r['connecting_room'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[9px] font-bold" title="<?= esc(ld('App.connecting_room')) ?>">
                                    <i class="cil-link"></i> <?= esc($r['connecting_room']) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <?php if (! empty($r['branch_code'])): ?>
                            <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($r['branch_code']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800"><?= esc($r['type_name'] ?? '—') ?></div>
                        <?php if (! empty($r['type_code'])): ?>
                            <div class="text-[10px] text-slate-400 font-mono"><?= esc($r['type_code']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if (! empty($r['floor_wing_name'])): ?>
                            <div class="font-semibold text-slate-700"><?= esc($r['floor_wing_name']) ?></div>
                        <?php elseif (! empty($r['floor'])): ?>
                            <div class="font-semibold text-slate-700">Lantai <?= esc($r['floor']) ?></div>
                        <?php else: ?>
                            <span class="text-slate-400">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border text-[10px] font-bold <?= $sClass ?>">
                            <?= esc($r['status_code'] ?? '') ?> — <?= esc($r['status_name'] ?? '—') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if (! empty($r['is_smoking'])): ?>
                            <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 text-[10px] font-bold"><?= ld('App.smoking_room') ?></span>
                        <?php else: ?>
                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-bold"><?= ld('App.non_smoking_room') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-slate-600">
                        <div><?= esc($r['view_type'] ?: '—') ?></div>
                        <?php if (! empty($r['notes'])): ?>
                            <div class="text-[10px] text-slate-400 truncate max-w-[140px]" title="<?= esc($r['notes']) ?>"><?= esc($r['notes']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $r['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $r['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $r['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openRoomModal(<?= htmlspecialchars(json_encode($r), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/room-master/toggle/' . $r['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_room'), 'js') ?>', html: '<b><?= esc($r['room_number'], 'js') ?></b> &rarr; <b><?= esc($r['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $r['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $r['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($r['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $r['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/room-master/delete/' . $r['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_room'), 'js') ?>', html: '<b><?= esc($r['room_number'] . ' (' . ($r['type_name'] ?? '') . ')', 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Room -->
<div id="modal-room" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="rm-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-door mr-1.5"></i><?= ld('App.add_room') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-room')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="rm-form" method="post" action="<?= base_url('setup/room-master/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_number') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="room_number" id="rm-number" required placeholder="302"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono font-bold uppercase focus:outline-none focus:border-pms-primary">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_type_short') ?> <span class="text-rose-500">*</span></label>
                    <select name="room_type_id" id="rm-type" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.select_room_type') ?></option>
                        <?php foreach ($room_types ?? [] as $rt): ?>
                            <option value="<?= (int) $rt['id'] ?>"><?= esc($rt['code'] . ' — ' . $rt['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.floor_wing') ?></label>
                    <select name="floor_wing_id" id="rm-floor" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.select_floor_wing') ?></option>
                        <?php foreach ($floors ?? [] as $fl): ?>
                            <option value="<?= (int) $fl['id'] ?>"><?= esc($fl['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_status') ?> <span class="text-rose-500">*</span></label>
                    <select name="status_id" id="rm-status" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.select_status') ?></option>
                        <?php foreach ($statuses ?? [] as $st): ?>
                            <option value="<?= (int) $st['id'] ?>"><?= esc($st['code'] . ' — ' . $st['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.view_type') ?></label>
                    <input type="text" name="view_type" id="rm-view" placeholder="City View / Pool View"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.connecting_room') ?></label>
                    <input type="text" name="connecting_room" id="rm-conn" placeholder="e.g. 303"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono focus:outline-none focus:border-pms-primary">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.branch') ?></label>
                    <select name="branch_id" id="rm-branch" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.all_branches') ?></option>
                        <?php foreach ($branches ?? [] as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= esc($b['code'] . ' — ' . $b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.smoking_policy') ?></label>
                    <select name="is_smoking" id="rm-smoking" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="0"><?= ld('App.non_smoking_room') ?></option>
                        <option value="1"><?= ld('App.smoking_room') ?></option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="rm-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <textarea name="notes" id="rm-notes" rows="2"
                          class="w-full px-3 py-2 border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-room')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90 flex items-center gap-1.5">
                    <i class="cil-check"></i> <?= ld('App.save') ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Bulk Generate Rooms -->
<div id="modal-bulk-room" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm">
                <i class="cil-clone mr-1.5 text-indigo-600"></i><?= ld('App.bulk_generate_title') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-bulk-room')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('setup/room-master/bulk-generate') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div class="p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-800 text-[11px]">
                <i class="cil-info mr-1"></i><?= ld('App.bulk_preview_hint') ?>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_prefix') ?></label>
                    <input type="text" name="prefix" placeholder="3" value="3"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.start_number') ?>*</label>
                    <input type="number" name="start_num" required min="1" value="1"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.end_number') ?>*</label>
                    <input type="number" name="end_num" required min="1" value="10"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.digit_padding') ?></label>
                    <input type="number" name="pad_length" min="0" max="4" value="2"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_type_short') ?>*</label>
                    <select name="room_type_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.select_room_type') ?></option>
                        <?php foreach ($room_types ?? [] as $rt): ?>
                            <option value="<?= (int) $rt['id'] ?>"><?= esc($rt['code'] . ' — ' . $rt['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_status') ?>*</label>
                    <select name="status_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($statuses ?? [] as $st): ?>
                            <option value="<?= (int) $st['id'] ?>" <?= $st['code'] === 'VR' ? 'selected' : '' ?>><?= esc($st['code'] . ' — ' . $st['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.floor_wing') ?></label>
                    <select name="floor_wing_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.select_floor_wing') ?></option>
                        <?php foreach ($floors ?? [] as $fl): ?>
                            <option value="<?= (int) $fl['id'] ?>"><?= esc($fl['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.branch') ?></label>
                    <select name="branch_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.all_branches') ?></option>
                        <?php foreach ($branches ?? [] as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= esc($b['code'] . ' — ' . $b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.smoking_policy') ?></label>
                    <select name="is_smoking" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="0"><?= ld('App.non_smoking_room') ?></option>
                        <option value="1"><?= ld('App.smoking_room') ?></option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-bulk-room')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 text-white font-bold hover:opacity-90 flex items-center gap-1.5">
                    <i class="cil-clone"></i> <?= ld('App.generate_now') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openRoomModal(r) {
    var form = document.getElementById('rm-form');
    if (!form) return;
    form.reset();

    if (r && r.id) {
        form.action = '<?= base_url('setup/room-master/update') ?>/' + r.id;
        document.getElementById('rm-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_room'), 'js') ?>';
        document.getElementById('rm-number').value  = r.room_number || '';
        document.getElementById('rm-type').value    = r.room_type_id || '';
        document.getElementById('rm-floor').value   = r.floor_wing_id || '';
        document.getElementById('rm-status').value  = r.status_id || '';
        document.getElementById('rm-view').value    = r.view_type || '';
        document.getElementById('rm-conn').value    = r.connecting_room || '';
        document.getElementById('rm-branch').value  = r.branch_id || '';
        document.getElementById('rm-smoking').value = parseInt(r.is_smoking) === 1 ? '1' : '0';
        document.getElementById('rm-active').value  = parseInt(r.is_active) === 1 ? '1' : '0';
        document.getElementById('rm-notes').value   = r.notes || '';
    } else {
        form.action = '<?= base_url('setup/room-master/store') ?>';
        document.getElementById('rm-modal-title').innerHTML = '<i class="cil-door mr-1.5"></i><?= esc(ld('App.add_room'), 'js') ?>';
        document.getElementById('rm-smoking').value = '0';
        document.getElementById('rm-active').value  = '1';
    }

    pmsOpenModal('modal-room');
}

(function() {
    ['modal-room', 'modal-bulk-room'].forEach(function(id) {
        var m = document.getElementById(id);
        if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal(id); };
    });
})();
</script>
<?= $this->endSection() ?>
