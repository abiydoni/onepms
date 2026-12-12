<?= $this->extend('layouts/main') ?>

<?php
    $pTypeMeta = [
        'half_day'     => ['label' => ld('App.ptype_half_day'),     'badge' => 'bg-sky-50 text-sky-700'],
        'full_day'     => ['label' => ld('App.ptype_full_day'),     'badge' => 'bg-blue-50 text-blue-700'],
        'fullboard'    => ['label' => ld('App.ptype_fullboard'),    'badge' => 'bg-indigo-50 text-indigo-700'],
        'wedding'      => ['label' => ld('App.ptype_wedding'),      'badge' => 'bg-rose-50 text-rose-700'],
        'social_event' => ['label' => ld('App.ptype_social_event'), 'badge' => 'bg-amber-50 text-amber-700'],
        'custom'       => ['label' => ld('App.ptype_custom'),       'badge' => 'bg-slate-100 text-slate-600'],
    ];
?>

<?= $this->section('title') ?><?= ld('App.banquet_packages') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-gift mr-2"></i> <?= ld('App.banquet_packages') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/venues') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-building"></i> <?= ld('App.venue_short') ?>
        </a>
        <button type="button" onclick="openPackageModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_package') ?>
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
    <a href="<?= base_url('setup/banquet-packages') ?>"
       class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors <?= ($active_type ?? '') === '' ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <?= ld('App.all_package_types') ?>
    </a>
    <?php foreach ($pTypeMeta as $pk => $pm): ?>
    <a href="<?= base_url('setup/banquet-packages?type=' . $pk) ?>"
       class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors <?= ($active_type ?? '') === $pk ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <?= $pm['label'] ?>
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
                    <th class="py-2.5 px-3"><?= ld('App.package_type') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.venue_short') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.inclusions') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.pricing_and_min_pax') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($packages)): ?>
                <tr>
                    <td colspan="8" class="text-center py-10 text-slate-400">
                        <i class="cil-gift text-3xl block mb-1"></i>
                        <?= ld('App.no_packages') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($packages as $p): ?>
                <?php $pm = $pTypeMeta[$p['package_type']] ?? ['label' => ucfirst($p['package_type']), 'badge' => 'bg-slate-100 text-slate-600']; ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-center font-mono text-slate-400"><?= (int) $p['sort_order'] ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-mono font-bold text-[10px]"><?= esc($p['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($p['name']) ?></span>
                        </div>
                        <div class="text-[10px] text-slate-400 mt-0.5">
                            <?= rtrim(rtrim(number_format((float) $p['duration_hours'], 1), '0'), '.') ?> <?= ld('App.hours_unit') ?> · Min. <?= (int) $p['min_pax'] ?> pax
                        </div>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold <?= $pm['badge'] ?>"><?= $pm['label'] ?></span>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <?php if (! empty($p['venue_name'])): ?>
                            <span class="font-semibold text-slate-700"><?= esc($p['venue_name']) ?></span>
                        <?php else: ?>
                            <span class="text-slate-400 italic text-[11px]"><?= ld('App.all_venues_opt') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 max-w-xs">
                        <div class="text-[11px] text-slate-600 line-clamp-2" title="<?= esc($p['inclusions'] ?? '') ?>">
                            <?= esc($p['inclusions'] ?: '—') ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                        <?php if ((float) $p['flat_price'] > 0): ?>
                            <div class="font-bold text-slate-800">Rp <?= number_format((float) $p['flat_price'], 0, ',', '.') ?> <span class="text-[10px] font-normal text-slate-400">/ flat</span></div>
                        <?php endif; ?>
                        <?php if ((float) $p['price_per_pax'] > 0): ?>
                            <div class="font-bold text-pms-primary">Rp <?= number_format((float) $p['price_per_pax'], 0, ',', '.') ?> <span class="text-[10px] font-normal text-slate-400">/ pax</span></div>
                        <?php endif; ?>
                        <div class="mt-0.5 flex flex-wrap justify-end gap-1">
                            <?php $pkgBadge = \App\Models\TaxServiceModel::formatTaxBadge($p, ! empty($global_tax_inclusive)); ?>
                            <span class="px-1.5 py-0.5 rounded <?= esc($pkgBadge['class']) ?> text-[9px] font-bold"><?= esc($pkgBadge['label']) ?></span>
                            <?php if (! empty($p['coa_code'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[9px] font-bold" title="<?= esc($p['coa_name'] ?? '') ?>">COA <?= esc($p['coa_code']) ?></span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $p['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $p['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $p['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openPackageModal(<?= htmlspecialchars(json_encode($p), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/banquet-packages/toggle/' . $p['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_package'), 'js') ?>', html: '<b><?= esc($p['name'], 'js') ?></b> &rarr; <b><?= esc($p['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $p['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $p['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($p['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $p['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/banquet-packages/delete/' . $p['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_package'), 'js') ?>', html: '<b><?= esc($p['code'] . ' — ' . $p['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Banquet Package -->
<div id="modal-package" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="pkg-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-gift mr-1.5"></i><?= ld('App.add_package') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-package')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="pkg-form" method="post" action="<?= base_url('setup/banquet-packages/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="pkg-code" required placeholder="PKG-FDM"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.package_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="pkg-name" required placeholder="Full Day Meeting Package"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.package_type') ?></label>
                    <select name="package_type" id="pkg-type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($pTypeMeta as $pk => $pm): ?>
                            <option value="<?= $pk ?>"><?= $pm['label'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.assigned_venue') ?></label>
                    <select name="venue_id" id="pkg-venue" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.all_venues_opt') ?></option>
                        <?php foreach ($venues ?? [] as $vn): ?>
                            <option value="<?= (int) $vn['id'] ?>"><?= esc($vn['code'] . ' — ' . $vn['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.price_per_pax') ?></label>
                    <input type="number" name="price_per_pax" id="pkg-pax-price" min="0" step="5000" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-bold text-pms-primary">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.flat_price') ?></label>
                    <input type="number" name="flat_price" id="pkg-flat-price" min="0" step="100000" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.min_pax') ?></label>
                    <input type="number" name="min_pax" id="pkg-min-pax" min="1" value="20"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.duration_hours') ?></label>
                    <input type="number" name="duration_hours" id="pkg-hours" min="0.5" step="0.5" value="8"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_taxable" id="pkg-taxable" value="1" onchange="syncPkgTaxBoxes()" class="w-4 h-4 rounded accent-pms-primary">
                    <span><?= service('request')->getLocale() === 'id' ? 'Tax (Pajak)' : 'Tax (PB1)' ?></span>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_serviceable" id="pkg-serviceable" value="1" onchange="syncPkgTaxBoxes()" class="w-4 h-4 rounded accent-indigo-600">
                    <span>Service Charge</span>
                </label>
                <label id="pkg-inclusive-wrap" class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_tax_inclusive" id="pkg-inclusive" value="1" class="w-4 h-4 rounded accent-emerald-600">
                    <span>Inclusive (Nett)</span>
                </label>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.sort_order') ?></label>
                    <input type="number" name="sort_order" id="pkg-sort" min="0" value="1" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="pkg-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_revenue_account') ?></label>
                <select name="coa_id" id="pkg-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value=""><?= ld('App.coa_default_auto') ?></option>
                    <?php foreach ($coas ?? [] as $c): ?>
                        <option value="<?= (int) $c['id'] ?>">[<?= esc($c['code']) ?>] <?= esc($c['name']) ?> (<?= esc($c['category']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.inclusions') ?></label>
                <textarea name="inclusions" id="pkg-inc" rows="3" placeholder="2x Coffee Break, 1x Buffet Lunch, LCD Projector, Sound System..."
                          class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.terms_notes') ?></label>
                <textarea name="terms_notes" id="pkg-terms" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-package')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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

function syncPkgTaxBoxes() {
    var taxable = document.getElementById('pkg-taxable');
    var service = document.getElementById('pkg-serviceable');
    var incl    = document.getElementById('pkg-inclusive');
    var wrap    = document.getElementById('pkg-inclusive-wrap');
    if (!taxable || !service || !incl || !wrap) return;
    var hasAny = taxable.checked || service.checked;
    incl.disabled = !hasAny;
    wrap.classList.toggle('opacity-50', !hasAny);
}

function openPackageModal(p) {
    var form = document.getElementById('pkg-form');
    if (!form) return;
    form.reset();

    if (p && p.id) {
        form.action = '<?= base_url('setup/banquet-packages/update') ?>/' + p.id;
        document.getElementById('pkg-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_package'), 'js') ?>';
        document.getElementById('pkg-code').value       = p.code || '';
        document.getElementById('pkg-name').value       = p.name || '';
        document.getElementById('pkg-type').value       = p.package_type || 'full_day';
        document.getElementById('pkg-venue').value      = p.venue_id || '';
        document.getElementById('pkg-pax-price').value    = parseFloat(p.price_per_pax || 0);
        document.getElementById('pkg-flat-price').value   = parseFloat(p.flat_price || 0);
        var pTax = parseInt(p.is_taxable !== undefined && p.is_taxable !== null ? p.is_taxable : 1, 10) === 1;
        var pSvc = (p.is_serviceable !== undefined && p.is_serviceable !== null) ? parseInt(p.is_serviceable, 10) === 1 : pTax;
        document.getElementById('pkg-taxable').checked      = pTax;
        document.getElementById('pkg-serviceable').checked  = pSvc;
        document.getElementById('pkg-inclusive').checked    = parseInt(p.is_tax_inclusive || 0) === 1;
        document.getElementById('pkg-min-pax').value    = p.min_pax || 10;
        document.getElementById('pkg-hours').value      = parseFloat(p.duration_hours || 4);
        document.getElementById('pkg-sort').value       = p.sort_order || 0;
        document.getElementById('pkg-active').value     = parseInt(p.is_active) === 1 ? '1' : '0';
        document.getElementById('pkg-coa').value        = p.coa_id || '';
        document.getElementById('pkg-inc').value        = p.inclusions || '';
        document.getElementById('pkg-terms').value      = p.terms_notes || '';
    } else {
        form.action = '<?= base_url('setup/banquet-packages/store') ?>';
        document.getElementById('pkg-modal-title').innerHTML = '<i class="cil-gift mr-1.5"></i><?= esc(ld('App.add_package'), 'js') ?>';
        document.getElementById('pkg-type').value       = 'full_day';
        document.getElementById('pkg-min-pax').value    = 20;
        document.getElementById('pkg-hours').value      = 8;
        document.getElementById('pkg-sort').value       = 1;
        document.getElementById('pkg-active').value     = '1';
        document.getElementById('pkg-coa').value        = '';
        document.getElementById('pkg-taxable').checked      = true;
        document.getElementById('pkg-serviceable').checked  = true;
        document.getElementById('pkg-inclusive').checked    = pmsGlobalTaxIncl;
    }

    syncPkgTaxBoxes();
    pmsOpenModal('modal-package');
}

(function() {
    var m = document.getElementById('modal-package');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-package'); };
})();
</script>
<?= $this->endSection() ?>
