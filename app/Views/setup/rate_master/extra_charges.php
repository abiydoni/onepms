<?= $this->extend('layouts/main') ?>

<?php
    $ecCatMeta = [
        'room'      => ['label' => ld('App.ecat_room'),      'badge' => 'bg-blue-50 text-blue-700'],
        'fnb'       => ['label' => ld('App.ecat_fnb'),       'badge' => 'bg-orange-50 text-orange-700'],
        'transport' => ['label' => ld('App.ecat_transport'), 'badge' => 'bg-indigo-50 text-indigo-700'],
        'laundry'   => ['label' => ld('App.ecat_laundry'),   'badge' => 'bg-cyan-50 text-cyan-700'],
        'facility'  => ['label' => ld('App.ecat_facility'),  'badge' => 'bg-emerald-50 text-emerald-700'],
        'other'     => ['label' => ld('App.ecat_other'),     'badge' => 'bg-slate-100 text-slate-600'],
    ];
    $unitLabels = [
        'per_night' => ld('App.unit_per_night'),
        'per_stay'  => ld('App.unit_per_stay'),
        'per_pax'   => ld('App.unit_per_pax'),
        'per_hour'  => ld('App.unit_per_hour'),
        'per_item'  => ld('App.unit_per_item'),
    ];
?>

<?= $this->section('title') ?><?= ld('App.extra_charge_master') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-library-add mr-2"></i> <?= ld('App.extra_charge_master') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/room-rate') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-money"></i> <?= ld('App.room_rate_short') ?>
        </a>
        <button type="button" onclick="openExtraChargeModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_extra_charge') ?>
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

<!-- Category Filter Pills -->
<div class="mb-4 flex flex-wrap items-center gap-2">
    <a href="<?= base_url('setup/extra-charge') ?>"
       class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors <?= ($active_category ?? '') === '' ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <?= ld('App.all_categories') ?>
    </a>
    <?php foreach ($ecCatMeta as $ck => $cm): ?>
    <a href="<?= base_url('setup/extra-charge?category=' . $ck) ?>"
       class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors <?= ($active_category ?? '') === $ck ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <?= $cm['label'] ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-12 text-center"><?= ld('App.order_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.code_and_name') ?></th>
                    <th class="py-2.5 px-3 w-28"><?= ld('App.category') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.charge_price') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.charge_unit') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.tax_service_short') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($charges)): ?>
                <tr>
                    <td colspan="8" class="text-center py-10 text-slate-400">
                        <i class="cil-library-add text-3xl block mb-1"></i>
                        <?= ld('App.no_extra_charges') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($charges as $ec): ?>
                <?php $cm = $ecCatMeta[$ec['category']] ?? ['label' => ucfirst($ec['category']), 'badge' => 'bg-slate-100 text-slate-600']; ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400"><?= (int) $ec['sort_order'] ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-mono font-bold text-[10px]"><?= esc($ec['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($ec['name']) ?></span>
                        </div>
                        <?php if (! empty($ec['description'])): ?>
                            <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($ec['description']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold <?= $cm['badge'] ?>"><?= $cm['label'] ?></span>
                    </td>
                    <td class="py-2.5 px-3 text-right font-bold text-slate-800 whitespace-nowrap">
                        Rp <?= number_format((float) $ec['price'], 0, ',', '.') ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap text-slate-600">
                        <?= $unitLabels[$ec['charge_unit']] ?? $ec['charge_unit'] ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <?php $ecBadge = \App\Models\TaxServiceModel::formatTaxBadge($ec, ! empty($global_tax_inclusive)); ?>
                        <span class="px-2 py-0.5 rounded-md <?= esc($ecBadge['class']) ?> text-[10px] font-bold">
                            <?= esc($ecBadge['label']) ?>
                        </span>
                        <?php if (! empty($ec['coa_code'])): ?>
                            <div class="text-[10px] font-mono text-indigo-700 font-bold mt-0.5" title="<?= esc($ec['coa_name'] ?? '') ?>">
                                COA <?= esc($ec['coa_code']) ?><?= ! empty($ec['tx_code']) ? ' · ' . esc($ec['tx_code']) : '' ?>
                            </div>
                        <?php elseif (! empty($ec['tx_code'])): ?>
                            <div class="text-[10px] font-mono text-slate-400 mt-0.5"><?= esc($ec['tx_code']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $ec['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $ec['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $ec['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openExtraChargeModal(<?= htmlspecialchars(json_encode($ec), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/extra-charge/toggle/' . $ec['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_extra_charge'), 'js') ?>', html: '<b><?= esc($ec['name'], 'js') ?></b> &rarr; <b><?= esc($ec['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $ec['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $ec['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($ec['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $ec['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/extra-charge/delete/' . $ec['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_extra_charge'), 'js') ?>', html: '<b><?= esc($ec['code'] . ' — ' . $ec['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Extra Charge -->
<div id="modal-extra-charge" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="ec-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-library-add mr-1.5"></i><?= ld('App.add_extra_charge') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-extra-charge')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="ec-form" method="post" action="<?= base_url('setup/extra-charge/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="ec-code" required maxlength="30" placeholder="EXB"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.charge_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="ec-name" required placeholder="Extra Bed"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.category') ?></label>
                    <select name="category" id="ec-cat" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($ecCatMeta as $ck => $cm): ?>
                            <option value="<?= $ck ?>"><?= $cm['label'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.charge_price') ?>*</label>
                    <input type="number" name="price" id="ec-price" required min="0" step="5000" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-bold text-pms-primary">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.charge_unit') ?></label>
                    <select name="charge_unit" id="ec-unit" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($unitLabels as $uk => $ul): ?>
                            <option value="<?= $uk ?>"><?= $ul ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label>
                    <input type="number" name="sort_order" id="ec-sort" min="0" value="1" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="ec-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_taxable" id="ec-taxable" value="1" onchange="syncExtraChargeTaxBoxes()" class="w-4 h-4 rounded accent-pms-primary">
                    <span><?= service('request')->getLocale() === 'id' ? 'Tax (Pajak)' : 'Tax (PB1)' ?></span>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_serviceable" id="ec-serviceable" value="1" onchange="syncExtraChargeTaxBoxes()" class="w-4 h-4 rounded accent-indigo-600">
                    <span>Service Charge</span>
                </label>
                <label id="ec-inclusive-wrap" class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_tax_inclusive" id="ec-inclusive" value="1" class="w-4 h-4 rounded accent-emerald-600">
                    <span>Inclusive (Nett)</span>
                </label>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.tx_type_mapping_opt') ?></label>
                    <select name="transaction_type_id" id="ec-tx" onchange="syncExtraChargeCoa()" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.no_coa_mapping') ?></option>
                        <?php foreach ($tx_types ?? [] as $tt): ?>
                            <option value="<?= (int) $tt['id'] ?>" data-coa-id="<?= (int) ($tt['coa_id'] ?? 0) ?>"><?= esc($tt['code'] . ' — ' . $tt['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_revenue_account') ?></label>
                    <select name="coa_id" id="ec-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.coa_default_auto') ?></option>
                        <?php foreach ($coas ?? [] as $c): ?>
                            <option value="<?= (int) $c['id'] ?>">[<?= esc($c['code']) ?>] <?= esc($c['name']) ?> (<?= esc($c['category']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="ec-desc" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-extra-charge')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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

function syncExtraChargeTaxBoxes() {
    var taxable = document.getElementById('ec-taxable');
    var service = document.getElementById('ec-serviceable');
    var incl    = document.getElementById('ec-inclusive');
    var wrap    = document.getElementById('ec-inclusive-wrap');
    if (!taxable || !service || !incl || !wrap) return;
    var hasAny = taxable.checked || service.checked;
    incl.disabled = !hasAny;
    wrap.classList.toggle('opacity-50', !hasAny);
}

function syncExtraChargeCoa() {
    var txSel  = document.getElementById('ec-tx');
    var coaSel = document.getElementById('ec-coa');
    if (!txSel || !coaSel || coaSel.value) return;
    var opt = txSel.options[txSel.selectedIndex];
    if (opt && opt.dataset && opt.dataset.coaId && opt.dataset.coaId !== '0') {
        coaSel.value = opt.dataset.coaId;
    }
}

function openExtraChargeModal(ec) {
    var form = document.getElementById('ec-form');
    if (!form) return;
    form.reset();

    if (ec && ec.id) {
        form.action = '<?= base_url('setup/extra-charge/update') ?>/' + ec.id;
        document.getElementById('ec-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_extra_charge'), 'js') ?>';
        document.getElementById('ec-code').value      = ec.code || '';
        document.getElementById('ec-name').value      = ec.name || '';
        document.getElementById('ec-cat').value       = ec.category || 'room';
        document.getElementById('ec-price').value     = parseFloat(ec.price || 0);
        document.getElementById('ec-unit').value      = ec.charge_unit || 'per_item';
        document.getElementById('ec-sort').value      = ec.sort_order || 0;
        document.getElementById('ec-active').value    = parseInt(ec.is_active) === 1 ? '1' : '0';
        var eTax = parseInt(ec.is_taxable || 0) === 1;
        var eSvc = (ec.is_serviceable !== undefined && ec.is_serviceable !== null) ? parseInt(ec.is_serviceable, 10) === 1 : eTax;
        document.getElementById('ec-taxable').checked     = eTax;
        document.getElementById('ec-serviceable').checked = eSvc;
        document.getElementById('ec-inclusive').checked   = parseInt(ec.is_tax_inclusive || 0) === 1;
        document.getElementById('ec-tx').value        = ec.transaction_type_id || '';
        document.getElementById('ec-coa').value       = ec.coa_id || '';
        document.getElementById('ec-desc').value      = ec.description || '';
    } else {
        form.action = '<?= base_url('setup/extra-charge/store') ?>';
        document.getElementById('ec-modal-title').innerHTML = '<i class="cil-library-add mr-1.5"></i><?= esc(ld('App.add_extra_charge'), 'js') ?>';
        document.getElementById('ec-cat').value         = 'room';
        document.getElementById('ec-unit').value        = 'per_item';
        document.getElementById('ec-sort').value        = 1;
        document.getElementById('ec-active').value      = '1';
        document.getElementById('ec-taxable').checked     = true;
        document.getElementById('ec-serviceable').checked = true;
        document.getElementById('ec-inclusive').checked   = pmsGlobalTaxIncl;
        document.getElementById('ec-coa').value         = '';
    }

    syncExtraChargeTaxBoxes();
    pmsOpenModal('modal-extra-charge');
}

(function() {
    var m = document.getElementById('modal-extra-charge');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-extra-charge'); };
})();
</script>
<?= $this->endSection() ?>
