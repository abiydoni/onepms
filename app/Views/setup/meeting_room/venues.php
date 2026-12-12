<?= $this->extend('layouts/main') ?>

<?php
    $vTypeMeta = [
        'ballroom'     => ['label' => ld('App.vtype_ballroom'),     'badge' => 'bg-rose-50 text-rose-700'],
        'meeting_room' => ['label' => ld('App.vtype_meeting_room'), 'badge' => 'bg-blue-50 text-blue-700'],
        'boardroom'    => ['label' => ld('App.vtype_boardroom'),    'badge' => 'bg-indigo-50 text-indigo-700'],
        'outdoor'      => ['label' => ld('App.vtype_outdoor'),      'badge' => 'bg-emerald-50 text-emerald-700'],
        'lounge'       => ['label' => ld('App.vtype_lounge'),       'badge' => 'bg-amber-50 text-amber-700'],
    ];
?>

<?= $this->section('title') ?><?= ld('App.venue_list') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-building mr-2"></i> <?= ld('App.venue_list') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/banquet-packages') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-gift"></i> <?= ld('App.banquet_packages_short') ?>
        </a>
        <button type="button" onclick="openVenueModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_venue') ?>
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

<!-- Filter Pills -->
<div class="mb-4 flex flex-wrap items-center gap-2">
    <a href="<?= base_url('setup/venues') ?>"
       class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors <?= ($active_type ?? '') === '' ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <?= ld('App.all_venue_types') ?>
    </a>
    <?php foreach ($vTypeMeta as $tk => $tm): ?>
    <a href="<?= base_url('setup/venues?type=' . $tk) ?>"
       class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors <?= ($active_type ?? '') === $tk ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <?= $tm['label'] ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-10 text-center"><?= ld('App.order_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.code_and_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.venue_type') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.floor_location') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.seating_capacity') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.venue_rates') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($venues)): ?>
                <tr>
                    <td colspan="8" class="text-center py-10 text-slate-400">
                        <i class="cil-building text-3xl block mb-1"></i>
                        <?= ld('App.no_venues') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($venues as $v): ?>
                <?php $tm = $vTypeMeta[$v['venue_type']] ?? ['label' => ucfirst($v['venue_type']), 'badge' => 'bg-slate-100 text-slate-600']; ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400"><?= (int) $v['sort_order'] ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($v['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($v['name']) ?></span>
                        </div>
                        <?php if (! empty($v['facilities'])): ?>
                            <div class="text-[10px] text-slate-400 mt-0.5 line-clamp-1 max-w-xs" title="<?= esc($v['facilities']) ?>"><?= esc($v['facilities']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold <?= $tm['badge'] ?>"><?= $tm['label'] ?></span>
                        <?php if (! empty($v['branch_code'])): ?>
                            <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($v['branch_code']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <div class="font-medium text-slate-700"><?= esc($v['floor_location'] ?: '—') ?></div>
                        <?php if (! empty($v['area_sqm'])): ?>
                            <div class="text-[10px] text-slate-400"><?= rtrim(rtrim(number_format((float) $v['area_sqm'], 2), '0'), '.') ?> m²</div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex flex-wrap gap-1 text-[10px]">
                            <?php if ((int) $v['cap_theater'] > 0): ?>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700"><b>T:</b> <?= (int) $v['cap_theater'] ?></span>
                            <?php endif; ?>
                            <?php if ((int) $v['cap_classroom'] > 0): ?>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700"><b>C:</b> <?= (int) $v['cap_classroom'] ?></span>
                            <?php endif; ?>
                            <?php if ((int) $v['cap_roundtable'] > 0): ?>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700"><b>R:</b> <?= (int) $v['cap_roundtable'] ?></span>
                            <?php endif; ?>
                            <?php if ((int) $v['cap_ushape'] > 0): ?>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700"><b>U:</b> <?= (int) $v['cap_ushape'] ?></span>
                            <?php endif; ?>
                            <?php if ((int) $v['cap_cocktail'] > 0): ?>
                                <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700"><b>Max:</b> <?= (int) $v['cap_cocktail'] ?></span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                        <div class="font-bold text-slate-800">FD: Rp <?= number_format((float) $v['full_day_rate'], 0, ',', '.') ?></div>
                        <div class="text-[10px] text-slate-400">HD: Rp <?= number_format((float) $v['half_day_rate'], 0, ',', '.') ?></div>
                        <div class="mt-0.5 flex flex-wrap justify-end gap-1">
                            <?php $vnBadge = \App\Models\TaxServiceModel::formatTaxBadge($v, ! empty($global_tax_inclusive)); ?>
                            <span class="px-1.5 py-0.5 rounded <?= esc($vnBadge['class']) ?> text-[9px] font-bold"><?= esc($vnBadge['label']) ?></span>
                            <?php if (! empty($v['coa_code'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[9px] font-bold" title="<?= esc($v['coa_name'] ?? '') ?>">COA <?= esc($v['coa_code']) ?></span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $v['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $v['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $v['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openVenueModal(<?= htmlspecialchars(json_encode($v), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/venues/toggle/' . $v['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_venue'), 'js') ?>', html: '<b><?= esc($v['name'], 'js') ?></b> &rarr; <b><?= esc($v['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $v['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $v['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($v['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $v['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/venues/delete/' . $v['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_venue'), 'js') ?>', html: '<b><?= esc($v['code'] . ' — ' . $v['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Venue -->
<div id="modal-venue" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="vn-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-building mr-1.5"></i><?= ld('App.add_venue') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-venue')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="vn-form" method="post" action="<?= base_url('setup/venues/store') ?>" class="p-5 overflow-y-auto space-y-4 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="vn-code" required placeholder="MTG-01"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.venue_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="vn-name" required placeholder="Melati Meeting Room"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.venue_type') ?></label>
                    <select name="venue_type" id="vn-type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($vTypeMeta as $tk => $tm): ?>
                            <option value="<?= $tk ?>"><?= $tm['label'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.floor_location') ?></label>
                    <input type="text" name="floor_location" id="vn-loc" placeholder="Lantai 2 — Main Wing"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.area_sqm') ?></label>
                    <input type="number" name="area_sqm" id="vn-area" min="0" step="0.5" placeholder="120"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <!-- Seating Capacity -->
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="font-bold text-slate-600 text-[11px] uppercase"><?= ld('App.seating_capacity') ?></div>
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 mb-1"><?= ld('App.cap_theater') ?></label>
                        <input type="number" name="cap_theater" id="vn-cap-t" min="0" value="0" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 mb-1"><?= ld('App.cap_classroom') ?></label>
                        <input type="number" name="cap_classroom" id="vn-cap-c" min="0" value="0" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 mb-1"><?= ld('App.cap_roundtable') ?></label>
                        <input type="number" name="cap_roundtable" id="vn-cap-r" min="0" value="0" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 mb-1"><?= ld('App.cap_ushape') ?></label>
                        <input type="number" name="cap_ushape" id="vn-cap-u" min="0" value="0" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-500 mb-1"><?= ld('App.cap_cocktail') ?></label>
                        <input type="number" name="cap_cocktail" id="vn-cap-k" min="0" value="0" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
                    </div>
                </div>
            </div>

            <!-- Rates -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.half_day_rate') ?></label>
                    <input type="number" name="half_day_rate" id="vn-hd" min="0" step="50000" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-bold text-slate-700">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.full_day_rate') ?></label>
                    <input type="number" name="full_day_rate" id="vn-fd" min="0" step="50000" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-bold text-pms-primary">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hourly_rate') ?></label>
                    <input type="number" name="hourly_rate" id="vn-hr" min="0" step="50000" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_taxable" id="vn-taxable" value="1" onchange="syncVenueTaxBoxes()" class="w-4 h-4 rounded accent-pms-primary">
                    <span><?= service('request')->getLocale() === 'id' ? 'Tax (Pajak)' : 'Tax (PB1)' ?></span>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_serviceable" id="vn-serviceable" value="1" onchange="syncVenueTaxBoxes()" class="w-4 h-4 rounded accent-indigo-600">
                    <span>Service Charge</span>
                </label>
                <label id="vn-inclusive-wrap" class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_tax_inclusive" id="vn-inclusive" value="1" class="w-4 h-4 rounded accent-emerald-600">
                    <span>Inclusive (Nett)</span>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.branch') ?></label>
                    <select name="branch_id" id="vn-branch" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.all_branches') ?></option>
                        <?php foreach ($branches ?? [] as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= esc($b['code'] . ' — ' . $b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label>
                    <input type="number" name="sort_order" id="vn-sort" min="0" value="1" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="vn-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_revenue_account') ?></label>
                <select name="coa_id" id="vn-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value=""><?= ld('App.coa_default_auto') ?></option>
                    <?php foreach ($coas ?? [] as $c): ?>
                        <option value="<?= (int) $c['id'] ?>">[<?= esc($c['code']) ?>] <?= esc($c['name']) ?> (<?= esc($c['category']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.venue_facilities') ?></label>
                <input type="text" name="facilities" id="vn-fac" placeholder="LCD Projector, Sound System, Wireless Mic, Flipchart, Wi-Fi"
                       class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="vn-desc" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-venue')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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

function syncVenueTaxBoxes() {
    var taxable = document.getElementById('vn-taxable');
    var service = document.getElementById('vn-serviceable');
    var incl    = document.getElementById('vn-inclusive');
    var wrap    = document.getElementById('vn-inclusive-wrap');
    if (!taxable || !service || !incl || !wrap) return;
    var hasAny = taxable.checked || service.checked;
    incl.disabled = !hasAny;
    wrap.classList.toggle('opacity-50', !hasAny);
}

function openVenueModal(v) {
    var form = document.getElementById('vn-form');
    if (!form) return;
    form.reset();

    if (v && v.id) {
        form.action = '<?= base_url('setup/venues/update') ?>/' + v.id;
        document.getElementById('vn-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_venue'), 'js') ?>';
        document.getElementById('vn-code').value   = v.code || '';
        document.getElementById('vn-name').value   = v.name || '';
        document.getElementById('vn-type').value   = v.venue_type || 'meeting_room';
        document.getElementById('vn-loc').value    = v.floor_location || '';
        document.getElementById('vn-area').value   = v.area_sqm || '';
        document.getElementById('vn-cap-t').value  = v.cap_theater || 0;
        document.getElementById('vn-cap-c').value  = v.cap_classroom || 0;
        document.getElementById('vn-cap-r').value  = v.cap_roundtable || 0;
        document.getElementById('vn-cap-u').value  = v.cap_ushape || 0;
        document.getElementById('vn-cap-k').value  = v.cap_cocktail || 0;
        document.getElementById('vn-hd').value        = parseFloat(v.half_day_rate || 0);
        document.getElementById('vn-fd').value        = parseFloat(v.full_day_rate || 0);
        document.getElementById('vn-hr').value        = parseFloat(v.hourly_rate || 0);
        var vTax = parseInt(v.is_taxable !== undefined && v.is_taxable !== null ? v.is_taxable : 1, 10) === 1;
        var vSvc = (v.is_serviceable !== undefined && v.is_serviceable !== null) ? parseInt(v.is_serviceable, 10) === 1 : vTax;
        document.getElementById('vn-taxable').checked     = vTax;
        document.getElementById('vn-serviceable').checked = vSvc;
        document.getElementById('vn-inclusive').checked   = parseInt(v.is_tax_inclusive || 0) === 1;
        document.getElementById('vn-branch').value = v.branch_id || '';
        document.getElementById('vn-coa').value    = v.coa_id || '';
        document.getElementById('vn-sort').value   = v.sort_order || 0;
        document.getElementById('vn-active').value = parseInt(v.is_active) === 1 ? '1' : '0';
        document.getElementById('vn-fac').value    = v.facilities || '';
        document.getElementById('vn-desc').value   = v.description || '';
    } else {
        form.action = '<?= base_url('setup/venues/store') ?>';
        document.getElementById('vn-modal-title').innerHTML = '<i class="cil-building mr-1.5"></i><?= esc(ld('App.add_venue'), 'js') ?>';
        document.getElementById('vn-type').value   = 'meeting_room';
        document.getElementById('vn-coa').value    = '';
        document.getElementById('vn-sort').value   = 1;
        document.getElementById('vn-active').value = '1';
        document.getElementById('vn-taxable').checked     = true;
        document.getElementById('vn-serviceable').checked = true;
        document.getElementById('vn-inclusive').checked   = pmsGlobalTaxIncl;
    }

    syncVenueTaxBoxes();
    pmsOpenModal('modal-venue');
}

(function() {
    var m = document.getElementById('modal-venue');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-venue'); };
})();
</script>
<?= $this->endSection() ?>
