<?= $this->extend('layouts/main') ?>

<?php
    $seasonMeta = [
        'regular'     => ['label' => ld('App.season_regular'),     'badge' => 'bg-slate-100 text-slate-700'],
        'weekend'     => ['label' => ld('App.season_weekend'),     'badge' => 'bg-sky-50 text-sky-700'],
        'high_season' => ['label' => ld('App.season_high_season'), 'badge' => 'bg-amber-50 text-amber-700'],
        'peak_season' => ['label' => ld('App.season_peak_season'), 'badge' => 'bg-rose-50 text-rose-700'],
        'corporate'   => ['label' => ld('App.season_corporate'),   'badge' => 'bg-blue-50 text-blue-700'],
        'promo'       => ['label' => ld('App.season_promo'),       'badge' => 'bg-emerald-50 text-emerald-700'],
    ];
?>

<?= $this->section('title') ?><?= ld('App.room_rate_master') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-money mr-2"></i> <?= ld('App.room_rate_master') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/extra-charge') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.extra_charge_short') ?>
        </a>
        <a href="<?= base_url('setup/room/rates') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-layers"></i> <?= ld('App.rate_plan_col') ?>
        </a>
        <button type="button" onclick="openRoomRateModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_room_rate') ?>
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

<?php if (! empty($global_tax_inclusive)): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex flex-wrap items-center justify-between gap-2">
    <span class="flex items-center gap-2"><i class="cil-check-circle text-base"></i> <?= ld('App.global_tax_banner_active') ?></span>
    <a href="<?= base_url('setup/tax-service') ?>" class="underline font-bold hover:text-emerald-950"><?= ld('App.tax_service_setup') ?> &rarr;</a>
</div>
<?php endif; ?>

<!-- Filter Bar -->
<form method="get" action="<?= base_url('setup/room-rate') ?>" class="mb-4 flex flex-wrap gap-2 items-center">
    <select name="room_type_id" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_room_types') ?></option>
        <?php foreach ($room_types ?? [] as $rt): ?>
            <option value="<?= (int) $rt['id'] ?>" <?= (int) ($filters['room_type_id'] ?? 0) === (int) $rt['id'] ? 'selected' : '' ?>>
                <?= esc($rt['code'] . ' — ' . $rt['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="rate_plan_id" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_rate_plans') ?></option>
        <?php foreach ($rate_plans ?? [] as $rp): ?>
            <option value="<?= (int) $rp['id'] ?>" <?= (int) ($filters['rate_plan_id'] ?? 0) === (int) $rp['id'] ? 'selected' : '' ?>>
                <?= esc($rp['code'] . ' — ' . $rp['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="season_type" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_seasons') ?></option>
        <?php foreach ($seasonMeta as $sk => $sm): ?>
            <option value="<?= $sk ?>" <?= ($filters['season_type'] ?? '') === $sk ? 'selected' : '' ?>><?= $sm['label'] ?></option>
        <?php endforeach; ?>
    </select>
    <?php if (! empty(array_filter($filters ?? []))): ?>
        <a href="<?= base_url('setup/room-rate') ?>" class="px-3 py-2 bg-slate-100 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-200">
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
                    <th class="py-2.5 px-3"><?= ld('App.code_and_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.room_type_short') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.season_type') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.weekday_rate') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.weekend_rate') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.extra_bed') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.validity_period') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($rates)): ?>
                <tr>
                    <td colspan="9" class="text-center py-10 text-slate-400">
                        <i class="cil-money text-3xl block mb-1"></i>
                        <?= ld('App.no_room_rates') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($rates as $r): ?>
                <?php $sm = $seasonMeta[$r['season_type']] ?? ['label' => ucfirst($r['season_type']), 'badge' => 'bg-slate-100 text-slate-600']; ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($r['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($r['name']) ?></span>
                        </div>
                        <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[10px]">
                            <?php if (! empty($r['rp_code'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold"><?= esc($r['rp_code']) ?> — <?= esc($r['rp_name']) ?></span>
                            <?php endif; ?>
                            <span class="px-1.5 py-0.5 rounded <?= (! empty($r['is_tax_inclusive']) || ! empty($global_tax_inclusive)) ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?> font-bold">
                                <?= ! empty($r['is_tax_inclusive']) ? ld('App.nett_badge') : (! empty($global_tax_inclusive) ? ld('App.global_nett_short') : ld('App.plus_tax_badge')) ?>
                            </span>
                            <?php if (! empty($r['coa_code'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono font-bold" title="<?= esc($r['coa_name'] ?? '') ?>">COA <?= esc($r['coa_code']) ?></span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="font-bold text-slate-700"><?= esc($r['rt_name'] ?? '—') ?></span>
                        <?php if (! empty($r['rt_code'])): ?>
                            <div class="text-[10px] font-mono text-slate-400"><?= esc($r['rt_code']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold <?= $sm['badge'] ?>"><?= $sm['label'] ?></span>
                    </td>
                    <td class="py-2.5 px-3 text-right font-bold text-slate-800 whitespace-nowrap">
                        Rp <?= number_format((float) $r['weekday_rate'], 0, ',', '.') ?>
                    </td>
                    <td class="py-2.5 px-3 text-right font-bold text-pms-primary whitespace-nowrap">
                        Rp <?= number_format((float) $r['weekend_rate'], 0, ',', '.') ?>
                    </td>
                    <td class="py-2.5 px-3 text-right text-slate-600 whitespace-nowrap">
                        Rp <?= number_format((float) $r['extra_bed_rate'], 0, ',', '.') ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap text-[11px] text-slate-500">
                        <?php if (! empty($r['valid_from']) || ! empty($r['valid_to'])): ?>
                            <?= $r['valid_from'] ? date('d/m/y', strtotime($r['valid_from'])) : '…' ?>
                            —
                            <?= $r['valid_to'] ? date('d/m/y', strtotime($r['valid_to'])) : '…' ?>
                        <?php else: ?>
                            <span class="text-slate-400"><?= ld('App.always_valid') ?></span>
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
                            <button type="button" onclick='openRoomRateModal(<?= htmlspecialchars(json_encode($r), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/room-rate/toggle/' . $r['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_room_rate'), 'js') ?>', html: '<b><?= esc($r['name'], 'js') ?></b> &rarr; <b><?= esc($r['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $r['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $r['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($r['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $r['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/room-rate/delete/' . $r['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_room_rate'), 'js') ?>', html: '<b><?= esc($r['code'] . ' — ' . $r['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Room Rate -->
<div id="modal-room-rate" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="rr-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-money mr-1.5"></i><?= ld('App.add_room_rate') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-room-rate')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="rr-form" method="post" action="<?= base_url('setup/room-rate/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="rr-code" required maxlength="30" placeholder="DLX-HS"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.rate_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="rr-name" required placeholder="Deluxe Room — High Season"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_type_short') ?> <span class="text-rose-500">*</span></label>
                    <select name="room_type_id" id="rr-rt" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.select_room_type') ?></option>
                        <?php foreach ($room_types ?? [] as $rt): ?>
                            <option value="<?= (int) $rt['id'] ?>"><?= esc($rt['code'] . ' — ' . $rt['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.rate_plan_col') ?></label>
                    <select name="rate_plan_id" id="rr-rp" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.select_rate_plan') ?></option>
                        <?php foreach ($rate_plans ?? [] as $rp): ?>
                            <option value="<?= (int) $rp['id'] ?>"><?= esc($rp['code'] . ' — ' . $rp['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.season_type') ?></label>
                    <select name="season_type" id="rr-season" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($seasonMeta as $sk => $sm): ?>
                            <option value="<?= $sk ?>"><?= $sm['label'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.weekday_rate') ?> (Rp)*</label>
                    <input type="number" name="weekday_rate" id="rr-wd" required min="0" step="5000" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-bold text-slate-800">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.weekend_rate') ?> (Rp)*</label>
                    <input type="number" name="weekend_rate" id="rr-we" required min="0" step="5000" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-bold text-pms-primary">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.extra_bed_rate') ?> (Rp)</label>
                    <input type="number" name="extra_bed_rate" id="rr-eb" min="0" step="5000" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.valid_from') ?></label>
                    <input type="date" name="valid_from" id="rr-from" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.valid_to') ?></label>
                    <input type="date" name="valid_to" id="rr-to" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="rr-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                <input type="checkbox" name="is_tax_inclusive" id="rr-nett" value="1" class="w-4 h-4 rounded accent-emerald-600">
                <span><?= ld('App.tax_inclusive_nett') ?></span>
            </label>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_revenue_account') ?></label>
                <select name="coa_id" id="rr-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value=""><?= ld('App.coa_default_auto') ?></option>
                    <?php foreach ($coas ?? [] as $c): ?>
                        <option value="<?= (int) $c['id'] ?>">[<?= esc($c['code']) ?>] <?= esc($c['name']) ?> (<?= esc($c['category']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <textarea name="notes" id="rr-notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-room-rate')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
var pmsGlobalTaxIncl = <?= ! empty($global_tax_inclusive) ? 'true' : 'false' ?>;

function openRoomRateModal(r) {
    var form = document.getElementById('rr-form');
    if (!form) return;
    form.reset();

    if (r && r.id) {
        form.action = '<?= base_url('setup/room-rate/update') ?>/' + r.id;
        document.getElementById('rr-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_room_rate'), 'js') ?>';
        document.getElementById('rr-code').value   = r.code || '';
        document.getElementById('rr-name').value   = r.name || '';
        document.getElementById('rr-rt').value     = r.room_type_id || '';
        document.getElementById('rr-rp').value     = r.rate_plan_id || '';
        document.getElementById('rr-season').value = r.season_type || 'regular';
        document.getElementById('rr-wd').value     = parseFloat(r.weekday_rate || 0);
        document.getElementById('rr-we').value     = parseFloat(r.weekend_rate || 0);
        document.getElementById('rr-eb').value     = parseFloat(r.extra_bed_rate || 0);
        document.getElementById('rr-from').value   = r.valid_from || '';
        document.getElementById('rr-to').value     = r.valid_to || '';
        document.getElementById('rr-active').value = parseInt(r.is_active) === 1 ? '1' : '0';
        document.getElementById('rr-nett').checked = parseInt(r.is_tax_inclusive || 0) === 1;
        document.getElementById('rr-coa').value    = r.coa_id || '';
        document.getElementById('rr-notes').value  = r.notes || '';
    } else {
        form.action = '<?= base_url('setup/room-rate/store') ?>';
        document.getElementById('rr-modal-title').innerHTML = '<i class="cil-money mr-1.5"></i><?= esc(ld('App.add_room_rate'), 'js') ?>';
        document.getElementById('rr-season').value = 'regular';
        document.getElementById('rr-active').value = '1';
        document.getElementById('rr-nett').checked = pmsGlobalTaxIncl;
        document.getElementById('rr-coa').value    = '';
    }

    pmsOpenModal('modal-room-rate');
}

(function() {
    var m = document.getElementById('modal-room-rate');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-room-rate'); };
})();
</script>
<?= $this->endSection() ?>
