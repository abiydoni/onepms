<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.tax_service_setup') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-calculator mr-2"></i> <?= ld('App.tax_service_setup') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/hotel-profile') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50">
            <?= ld('App.hotel_profile') ?>
        </a>
        <a href="<?= base_url('setup/invoice-template') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50">
            <?= ld('App.invoice_template_short') ?>
        </a>
        <button type="button" onclick="openTaxModal()"
                class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_tax_service') ?>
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

<!-- Pengaturan Umum: General Include / Exclude (Berlaku untuk semua item: Room, F&B, Laundry, Venue, dll.) -->
<?php $isGlobalOn = ! empty($global_tax_inclusive); ?>
<div class="mb-4 rounded-2xl border shadow-sm overflow-hidden <?= $isGlobalOn ? 'bg-emerald-50/40 border-emerald-200' : 'bg-white border-slate-200/80' ?>">
    <form method="post" action="<?= base_url('setup/tax-service/global-mode') ?>">
        <?= csrf_field() ?>
        <div class="px-5 py-3.5 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
            <div class="flex items-start gap-3 min-w-0">
                <span class="w-9 h-9 rounded-xl flex items-center justify-center text-sm shrink-0 mt-0.5 <?= $isGlobalOn ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600' ?>">
                    <i class="cil-settings"></i>
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h3 class="font-bold text-slate-800 text-sm leading-tight"><?= ld('App.global_tax_title') ?></h3>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap <?= $isGlobalOn ? 'bg-emerald-600 text-white' : 'bg-amber-100 text-amber-800' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $isGlobalOn ? 'bg-emerald-200' : 'bg-amber-500' ?>"></span>
                            <?= $isGlobalOn ? ld('App.global_tax_badge_on') : ld('App.global_tax_badge_off') ?>
                        </span>
                    </div>
                    <p class="text-[11.5px] text-slate-500 mt-1 leading-relaxed"><?= ld('App.global_tax_desc') ?></p>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0 md:pl-4">
                <label class="!mb-0 !normal-case !tracking-normal inline-flex items-center gap-2.5 px-3.5 py-2 rounded-xl border cursor-pointer transition-colors whitespace-nowrap <?= $isGlobalOn ? 'bg-white border-emerald-300 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100' ?>">
                    <input type="checkbox" name="global_tax_inclusive" value="1" <?= $isGlobalOn ? 'checked' : '' ?>
                           class="w-4 h-4 rounded accent-emerald-600 shrink-0">
                    <span class="text-xs font-bold"><?= ld('App.global_tax_toggle_label') ?></span>
                </label>
                <button type="submit" class="px-4 py-2 rounded-xl bg-pms-primary text-white text-xs font-bold hover:opacity-90 inline-flex items-center gap-1.5 shadow-sm whitespace-nowrap">
                    <i class="cil-check"></i> <?= ld('App.save') ?>
                </button>
            </div>
        </div>

        <div class="px-5 py-2.5 border-t flex items-center justify-between gap-3 <?= $isGlobalOn ? 'bg-emerald-50/70 border-emerald-100' : 'bg-slate-50/80 border-slate-100' ?>">
            <label class="!mb-0 !normal-case !tracking-normal inline-flex items-center gap-2 text-[11.5px] font-medium text-slate-600 cursor-pointer select-none">
                <input type="checkbox" name="sync_all_items" value="1" class="w-3.5 h-3.5 rounded accent-pms-primary shrink-0">
                <span><?= ld('App.global_tax_sync_items') ?></span>
            </label>
        </div>
    </form>
</div>

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden mb-4">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-12 text-center"><?= ld('App.order_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.code_and_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.category') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.rate') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.applies_to') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.calc_method') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.coa_account') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($taxes)): ?>
                <tr>
                    <td colspan="9" class="text-center py-10 text-slate-400"><?= ld('App.no_tax_service') ?></td>
                </tr>
                <?php else: ?>
                <?php
                    $catColors = [
                        'TAX'     => 'bg-rose-50 text-rose-700',
                        'SERVICE' => 'bg-blue-50 text-blue-700',
                        'FEE'     => 'bg-amber-50 text-amber-700',
                    ];
                    $scopeLabels = [
                        'ALL'     => ld('App.scope_all'),
                        'ROOM'    => ld('App.scope_room'),
                        'FNB'     => ld('App.scope_fnb'),
                        'LAUNDRY' => ld('App.scope_laundry'),
                        'OTHER'   => ld('App.scope_other'),
                    ];
                ?>
                <?php foreach ($taxes as $t): ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-center text-slate-400 font-mono"><?= (int) $t['sort_order'] ?></td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800"><?= esc($t['name']) ?></div>
                        <code class="text-[10px] text-slate-400"><?= esc($t['code']) ?></code>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold <?= $catColors[$t['category']] ?? 'bg-slate-100 text-slate-600' ?>">
                            <?= esc($t['category']) ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3 text-right font-bold text-slate-800 whitespace-nowrap">
                        <?= $t['calculation_type'] === 'FIXED'
                            ? 'Rp ' . number_format((float) $t['rate'], 0, ',', '.')
                            : rtrim(rtrim(number_format((float) $t['rate'], 2, '.', ''), '0'), '.') . '%' ?>
                    </td>
                    <td class="py-2.5 px-3 text-slate-600"><?= $scopeLabels[$t['applies_to']] ?? esc($t['applies_to']) ?></td>
                    <td class="py-2.5 px-3 text-[11px] whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-md <?= ! empty($t['is_inclusive']) ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?> font-semibold">
                            <?= ! empty($t['is_inclusive']) ? 'Include (Nett)' : 'Exclude (+)' ?>
                        </span>
                        <?php if (! empty($t['is_compound'])): ?>
                            <span class="ml-1 px-2 py-0.5 rounded-md bg-purple-50 text-purple-700 font-semibold" title="Dihitung setelah Service Charge (tax-on-service)">
                                Compound
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-[11px] text-slate-500">
                        <?php if (! empty($t['coa_code'])): ?>
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono font-bold mr-1"><?= esc($t['coa_code']) ?></span>
                            <span><?= esc($t['coa_name']) ?></span>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= ! empty($t['is_active']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= ! empty($t['is_active']) ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= ! empty($t['is_active']) ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openTaxModal(<?= htmlspecialchars(json_encode($t), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-amber-100 hover:text-amber-700" title="Edit">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/tax-service/toggle/' . $t['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= ! empty($t['is_active']) ? 'Nonaktifkan' : 'Aktifkan' ?> Pajak/Service?', html: 'Status <b><?= esc($t['name'], 'js') ?></b> akan diubah menjadi <b><?= ! empty($t['is_active']) ? 'Nonaktif' : 'Aktif' ?></b>.', icon: 'warning', confirmText: 'Ya, Ubah Status', confirmColor: '<?= ! empty($t['is_active']) ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 <?= ! empty($t['is_active']) ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= ! empty($t['is_active']) ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                    <i class="cil-<?= ! empty($t['is_active']) ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/tax-service/delete/' . $t['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: 'Hapus Pajak / Service?', html: 'Data <b><?= esc($t['name'], 'js') ?></b> akan dihapus.', confirmText: 'Ya, Hapus', danger: true })">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-100 hover:text-rose-700" title="Hapus">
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

<!-- Live Calculation Preview Bar -->
<?php if (! empty($simulation)): ?>
<div class="bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-xs flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2 text-slate-600">
        <span class="font-bold text-slate-700"><i class="cil-info text-blue-500 mr-1"></i><?= ld('App.room_price_simulation') ?></span>
        <?php foreach ($simulation['breakdown'] as $b): ?>
            <span class="px-2 py-0.5 rounded-lg bg-white border border-slate-200">
                <?= esc($b['name']) ?>:
                <b><?= ! empty($b['inclusive']) ? 'Include' : '+Rp ' . number_format($b['amount'], 0, ',', '.') ?></b>
            </span>
        <?php endforeach; ?>
    </div>
    <div class="font-bold text-slate-800">
        <?= ld('App.total_bill') ?> <span class="text-pms-primary">Rp <?= number_format($simulation['grand_total'], 0, ',', '.') ?></span>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal Create / Edit Tax & Service -->
<div id="tax-modal" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="tax-modal-title" class="font-bold text-slate-800 text-sm">Tambah Pajak / Service</h3>
            <button type="button" onclick="closeTaxModal()" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="tax-form" method="post" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="t-code" required placeholder="PB1"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl uppercase font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.category') ?> <span class="text-rose-500">*</span></label>
                    <select name="category" id="t-category" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="TAX">TAX</option>
                        <option value="SERVICE">SERVICE</option>
                        <option value="FEE">FEE</option>
                    </select>
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.tax_service_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="t-name" required placeholder="PB1 (11%)"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.rate') ?> <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0" name="rate" id="t-rate" required placeholder="10"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.calc_type') ?></label>
                    <select name="calculation_type" id="t-calc" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="PERCENTAGE"><?= ld('App.percentage') ?></option>
                        <option value="FIXED"><?= ld('App.fixed_amount') ?></option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.applies_to') ?></label>
                    <select name="applies_to" id="t-scope" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="ALL"><?= ld('App.scope_all') ?></option>
                        <option value="ROOM"><?= ld('App.scope_room') ?></option>
                        <option value="FNB"><?= ld('App.scope_fnb') ?></option>
                        <option value="LAUNDRY"><?= ld('App.scope_laundry') ?></option>
                        <option value="OTHER"><?= ld('App.scope_other') ?></option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.calc_order') ?></label>
                    <input type="number" min="1" max="99" name="sort_order" id="t-order" value="1"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_mapping_opt') ?></label>
                    <select name="coa_id" id="t-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.no_coa_mapping') ?></option>
                        <?php foreach ($coas ?? [] as $coa): ?>
                            <option value="<?= (int) $coa['id'] ?>"><?= esc($coa['code'] . ' — ' . $coa['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="space-y-2 pt-1">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_inclusive" value="1" id="t-inclusive" class="w-4 h-4 rounded accent-blue-600">
                    <span class="text-slate-700 font-semibold"><?= ld('App.inclusive_nett') ?></span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_compound" value="1" id="t-compound" class="w-4 h-4 rounded accent-purple-600">
                    <span class="text-slate-700 font-semibold"><?= ld('App.compound_tax_desc') ?></span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer" id="t-wrap-active">
                    <input type="checkbox" name="is_active" value="1" id="t-active" checked class="w-4 h-4 rounded accent-emerald-600">
                    <span class="text-emerald-700 font-bold"><?= ld('App.active') ?></span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="closeTaxModal()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function openTaxModal(data = null) {
    const modal = document.getElementById('tax-modal');
    const form  = document.getElementById('tax-form');
    const title = document.getElementById('tax-modal-title');
    form.reset();

    if (data) {
        title.textContent = '<?= esc(ld('App.edit_tax_service'), 'js') ?>';
        form.action = `<?= base_url('setup/tax-service/update') ?>/${data.id}`;
        document.getElementById('t-code').value        = data.code || '';
        document.getElementById('t-name').value        = data.name || '';
        document.getElementById('t-category').value    = data.category || 'TAX';
        document.getElementById('t-rate').value        = data.rate ?? 0;
        document.getElementById('t-calc').value        = data.calculation_type || 'PERCENTAGE';
        document.getElementById('t-scope').value       = data.applies_to || 'ALL';
        document.getElementById('t-order').value       = data.sort_order || 1;
        document.getElementById('t-coa').value         = data.coa_id || '';
        document.getElementById('t-inclusive').checked = parseInt(data.is_inclusive) === 1;
        document.getElementById('t-compound').checked  = parseInt(data.is_compound) === 1;
        document.getElementById('t-active').checked    = parseInt(data.is_active) === 1;
        document.getElementById('t-wrap-active').classList.remove('hidden');
    } else {
        title.textContent = '<?= esc(ld('App.add_tax_service'), 'js') ?>';
        form.action = `<?= base_url('setup/tax-service/store') ?>`;
        document.getElementById('t-order').value    = 1;
        document.getElementById('t-active').checked = true;
        document.getElementById('t-wrap-active').classList.add('hidden');
    }

    pmsOpenModal(modal);
}

function closeTaxModal() {
    pmsCloseModal('tax-modal');
}

document.getElementById('tax-modal')?.addEventListener('click', e => {
    if (e.target.id === 'tax-modal') closeTaxModal();
});
</script>
<?= $this->endSection() ?>
