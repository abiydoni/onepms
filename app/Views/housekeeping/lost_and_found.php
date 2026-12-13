<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-briefcase mr-2"></i><?= ld('App.hk_lost_found_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-lf-create')"
        class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= ld('App.hk_lf_add_btn') ?>
</button>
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

<!-- KPI Strip -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_lf_stored') ?></div>
        <div class="text-2xl font-black text-amber-600 mt-1"><?= (int) ($kpi['stored'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_lf_claimed_lbl') ?></div>
        <div class="text-2xl font-black text-emerald-600 mt-1"><?= (int) ($kpi['claimed'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_lf_lost_open') ?></div>
        <div class="text-2xl font-black text-rose-600 mt-1"><?= (int) ($kpi['lost_open'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_lf_disposed_lbl') ?></div>
        <div class="text-2xl font-black text-slate-500 mt-1"><?= (int) ($kpi['disposed'] ?? 0) ?></div>
    </div>
</div>

<!-- Filters -->
<form method="get" action="<?= base_url('housekeeping/lost-and-found') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 mb-4 flex flex-wrap items-center gap-2 text-xs">
    <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="<?= esc(ld('App.search_placeholder')) ?>"
           class="px-3 py-1.5 rounded-xl border border-slate-200 w-52">
    <select name="report_type" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.type') ?></option>
        <option value="Found" <?= ($filters['report_type'] ?? '') === 'Found' ? 'selected' : '' ?>>Found</option>
        <option value="Lost" <?= ($filters['report_type'] ?? '') === 'Lost' ? 'selected' : '' ?>>Lost</option>
    </select>
    <select name="status" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.status') ?></option>
        <?php foreach (['Stored', 'Claimed', 'Returned', 'Disposed'] as $st): ?>
            <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-pms-primary text-white font-bold"><?= ld('App.filter') ?></button>
    <a href="<?= base_url('housekeeping/lost-and-found') ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-500 font-semibold"><?= ld('App.reset') ?></a>
</form>

<!-- Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3"><?= ld('App.hk_report_no') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_item_detail') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_location_room') ?> &amp; Front Office</th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_found_info') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_storage') ?></th>
                    <th class="py-2.5 px-3 w-28"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-40"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($items)): ?>
                    <tr><td colspan="7" class="text-center py-10 text-slate-400"><?= ld('App.hk_no_lost_found') ?></td></tr>
                <?php else: ?>
                    <?php
                        $catLabelMap = [];
                        foreach ($categories as $c) {
                            $catLabelMap[$c['code']] = $c['label'];
                        }
                    ?>
                    <?php foreach ($items as $it): ?>
                    <?php
                        $stCls = match ($it['status']) {
                            'Claimed', 'Returned' => 'bg-emerald-100 text-emerald-700',
                            'Disposed'            => 'bg-slate-100 text-slate-500',
                            default               => 'bg-amber-100 text-amber-700',
                        };
                    ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <div class="font-mono font-bold text-slate-800"><?= esc($it['report_no']) ?></div>
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-black <?= $it['report_type'] === 'Found' ? 'bg-blue-100 text-blue-700' : 'bg-rose-100 text-rose-700' ?>">
                                <?= esc($it['report_type']) ?>
                            </span>
                        </td>
                        <td class="py-2.5 px-3">
                            <div class="font-bold text-slate-800"><?= esc($it['item_name']) ?></div>
                            <div class="text-[10px] text-slate-400"><?= esc($catLabelMap[$it['category']] ?? $it['category']) ?><?= ! empty($it['description']) ? ' • ' . esc($it['description']) : '' ?></div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <?php if (! empty($it['room_number'])): ?>
                                <span class="font-black text-slate-800">#<?= esc($it['room_number']) ?></span>
                            <?php endif; ?>
                            <div class="text-[11px] text-slate-600"><?= esc($it['location_found'] ?: '—') ?></div>
                            <?php if (! empty($it['reservation_id'])): ?>
                                <a href="<?= base_url('front-office/reservation/' . (int) $it['reservation_id']) ?>" class="text-[10px] font-bold text-pms-primary hover:underline">
                                    <?= esc($it['booking_code'] ?: ('RES #' . $it['reservation_id'])) ?><?= ! empty($it['guest_name']) ? ' • ' . esc($it['guest_name']) : '' ?>
                                </a>
                            <?php elseif (! empty($it['guest_name'])): ?>
                                <div class="text-[10px] text-slate-400"><?= esc($it['guest_name']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap text-[11px]">
                            <div class="font-mono text-slate-700"><?= date('d/m/Y', strtotime($it['found_date'])) ?></div>
                            <div class="text-slate-400"><?= esc($it['found_by'] ?: '—') ?></div>
                        </td>
                        <td class="py-2.5 px-3 text-[11px] text-slate-600"><?= esc($it['storage_location'] ?: '—') ?></td>
                        <td class="py-2.5 px-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $stCls ?>"><?= esc($it['status']) ?></span>
                            <?php if (! empty($it['claimed_by'])): ?>
                                <div class="text-[10px] text-emerald-700 mt-0.5"><?= esc($it['claimed_by']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <?php if ($it['status'] === 'Stored'): ?>
                                    <button type="button" onclick="openClaimModal(<?= (int) $it['id'] ?>, '<?= esc($it['item_name'], 'js') ?>', '<?= esc($it['report_no'], 'js') ?>')"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[10px] font-bold hover:bg-emerald-700">
                                        <?= ld('App.hk_lf_handover_btn') ?>
                                    </button>
                                    <form method="post" action="<?= base_url('housekeeping/lost-and-found/dispose/' . (int) $it['id']) ?>" class="inline"
                                          onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.hk_lf_confirm_dispose'), 'js') ?>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_proceed'), 'js') ?>' })">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="px-2 py-1 rounded-lg border border-slate-200 text-slate-500 text-[10px] font-bold hover:bg-slate-50">
                                            Dispose
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= base_url('housekeeping/lost-and-found/delete/' . (int) $it['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete'), 'js') ?>', icon: 'warning', confirmText: '<?= esc(ld('App.delete'), 'js') ?>' })">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="p-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50"><i class="cil-trash"></i></button>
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

<!-- Register Lost & Found Modal (Connected to DB Reservations, Rooms, Floors & Master Categories) -->
<div id="modal-lf-create" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.hk_lf_add_btn') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-lf-create')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('housekeeping/lost-and-found/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.type') ?></label>
                    <select name="report_type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="Found">Found</option>
                        <option value="Lost">Lost</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.date') ?></label>
                    <input type="date" name="found_date" value="<?= esc($business_date ?? date('Y-m-d')) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_link_reservation') ?></label>
                <select name="reservation_id" id="lf-res-id" onchange="syncLfReservation(this)" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="">— <?= ld('App.hk_no_reservation_link') ?> —</option>
                    <?php foreach ($recent_reservations as $rr): ?>
                        <?php $gName = trim((string) ($rr['guest_names'] ?: trim(($rr['first_name'] ?? '') . ' ' . ($rr['last_name'] ?? '')))); ?>
                        <option value="<?= (int) $rr['reservation_id'] ?>"
                                data-room-id="<?= (int) ($rr['room_id'] ?? 0) ?>"
                                data-room-no="<?= esc($rr['room_number'] ?? '') ?>"
                                data-guest="<?= esc($gName) ?>">
                            [<?= esc($rr['res_status']) ?>] <?= esc($rr['booking_code']) ?> — <?= esc($gName) ?><?= ! empty($rr['room_number']) ? ' (#' . esc($rr['room_number']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_item_name') ?> *</label>
                    <input type="text" name="item_name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.category') ?></label>
                    <select name="category" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= esc($cat['code']) ?>"><?= esc($cat['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_short') ?></label>
                    <select name="room_id" id="lf-room-id" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— Public Area / Non-Room —</option>
                        <?php foreach ($rooms as $r): ?>
                            <option value="<?= (int) $r['id'] ?>">#<?= esc($r['room_number']) ?> — <?= esc($r['floor_wing_name'] ?? '') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_location_room') ?></label>
                    <input type="text" name="location_found" id="lf-loc" list="lf-floor-list" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                    <datalist id="lf-floor-list">
                        <?php foreach ($floors as $fl): ?>
                            <option value="<?= esc($fl['name']) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.guest_name') ?></label>
                    <input type="text" name="guest_name" id="lf-guest-name" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_found_by') ?></label>
                    <input type="text" name="found_by" value="<?= esc(session('pms_user_name') ?: session('full_name') ?: '') ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_storage') ?></label>
                <input type="text" name="storage_location" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-lf-create')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Claim / Handover Modal -->
<div id="modal-lf-claim" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="lf-claim-title" class="font-black text-slate-800 text-sm"><?= ld('App.hk_lf_handover_btn') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-lf-claim')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-lf-claim" method="post" action="" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_claimed_by') ?> *</label>
                <input type="text" name="claimed_by" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_claimed_id_no') ?></label>
                <input type="text" name="claimed_id_no" placeholder="KTP / Passport" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <textarea name="handover_notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></textarea>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-lf-claim')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700"><?= ld('App.hk_lf_confirm_handover') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function syncLfReservation(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    if (opt.dataset.roomId) document.getElementById('lf-room-id').value = opt.dataset.roomId;
    if (opt.dataset.roomNo) document.getElementById('lf-loc').value = 'Room #' + opt.dataset.roomNo;
    if (opt.dataset.guest)  document.getElementById('lf-guest-name').value = opt.dataset.guest;
}
function openClaimModal(id, itemName, reportNo) {
    document.getElementById('lf-claim-title').textContent = '<?= esc(ld('App.hk_lf_handover_btn'), 'js') ?> — ' + reportNo + ' (' + itemName + ')';
    document.getElementById('form-lf-claim').action = '<?= base_url('housekeeping/lost-and-found/claim') ?>/' + id;
    pmsOpenModal('modal-lf-claim');
}
</script>

<?= $this->endSection() ?>
