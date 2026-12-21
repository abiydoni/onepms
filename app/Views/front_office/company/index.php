<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc(ld('App.fo_company_directory')) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-building mr-2"></i> <?= esc(ld('App.fo_company_directory')) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= base_url('sales/corporate-rates') ?>"
           class="bg-white border border-indigo-200 text-indigo-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-indigo-50 flex items-center gap-1.5">
            <i class="fa-solid fa-file-contract"></i> <?= esc(pms_t('Kontrak Tarif Sales', 'Sales Rate Contracts')) ?>
        </a>
        <a href="<?= base_url('sales/allotment') ?>"
           class="bg-white border border-blue-200 text-blue-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-blue-50 flex items-center gap-1.5">
            <i class="fa-solid fa-cubes-stacked"></i> <?= esc(pms_t('Allotment', 'Allotments')) ?>
        </a>
        <a href="<?= base_url('front-office/reservation/create') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-calendar-check"></i> <?= esc(ld('App.new_reservation')) ?>
        </a>
        <button type="button" onclick="openFoCompanyModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= esc(ld('App.fo_add_company')) ?>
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
<form method="get" action="<?= base_url('front-office/company') ?>" class="mb-4 flex flex-wrap gap-2 items-center">
    <div class="relative flex-1 min-w-[220px]">
        <i class="cil-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
               placeholder="<?= esc(ld('App.fo_company_search_placeholder')) ?>"
               class="w-full pl-8 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
    </div>
    <select name="segment" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= esc(ld('App.fo_company_segment')) ?>: All</option>
        <?php foreach ($segments ?? [] as $seg): ?>
            <option value="<?= esc($seg) ?>" <?= ($filters['segment'] ?? '') === $seg ? 'selected' : '' ?>><?= esc($seg) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= esc(ld('App.status')) ?>: All</option>
        <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>><?= esc(ld('App.active')) ?></option>
        <option value="inactive" <?= ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' ?>><?= esc(ld('App.inactive')) ?></option>
    </select>
    <button type="submit" class="px-4 py-2 bg-pms-primary text-white text-xs font-bold rounded-xl hover:opacity-90">
        <?= esc(ld('App.search')) ?>
    </button>
    <?php if (! empty(array_filter($filters ?? []))): ?>
        <a href="<?= base_url('front-office/company') ?>" class="px-3 py-2 bg-slate-100 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-200">
            <?= esc(ld('App.reset')) ?>
        </a>
    <?php endif; ?>
</form>

<!-- Companies Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-10">#</th>
                    <th class="py-2.5 px-3 w-28"><?= esc(ld('App.fo_company_code')) ?></th>
                    <th class="py-2.5 px-3"><?= esc(ld('App.company_name')) ?></th>
                    <th class="py-2.5 px-3 w-32"><?= esc(ld('App.fo_company_segment')) ?></th>
                    <th class="py-2.5 px-3"><?= esc(ld('App.fo_company_pic')) ?></th>
                    <th class="py-2.5 px-3"><?= esc(ld('App.city')) ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= esc(ld('App.fo_company_credit_limit')) ?></th>
                    <th class="py-2.5 px-3 text-center w-24"><?= esc(ld('App.status')) ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= esc(ld('App.actions')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($companies)): ?>
                    <tr>
                        <td colspan="9" class="py-10 text-center text-slate-400">
                            <i class="cil-building text-3xl block mb-1"></i>
                            <?= esc(ld('App.no_data')) ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; ?>
                    <?php foreach ($companies as $c): ?>
                        <?php $isActive = ! empty($c['is_active']); ?>
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                            <td class="py-2.5 px-3 font-mono font-bold text-pms-primary whitespace-nowrap"><?= esc($c['code']) ?></td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-800"><?= esc($c['name']) ?></div>
                                <?php if (! empty($c['npwp'])): ?>
                                    <div class="text-[10px] text-slate-400 font-mono">NPWP: <?= esc($c['npwp']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold">
                                    <?= esc($c['segment'] ?: 'Corporate') ?>
                                </span>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-semibold text-slate-700"><?= esc($c['contact_person'] ?: '—') ?></div>
                                <div class="text-[10px] text-slate-400">
                                    <?= esc(implode(' · ', array_filter([$c['phone'] ?? '', $c['email'] ?? ''])) ?: '—') ?>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 text-slate-600"><?= esc($c['city'] ?: '—') ?></td>
                            <td class="py-2.5 px-3 text-right font-mono text-slate-700 whitespace-nowrap">
                                <?= (float) ($c['credit_limit'] ?? 0) > 0 ? 'Rp ' . number_format((float) $c['credit_limit'], 0, ',', '.') : '—' ?>
                            </td>
                            <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                <form method="post" action="<?= base_url('front-office/company/toggle/' . $c['id']) ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="button"
                                            onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.confirm_toggle_status'), 'js') ?>', '<?= esc($c['name'], 'js') ?>', '<?= esc(ld('App.yes_continue'), 'js') ?>')"
                                            class="px-2.5 py-0.5 rounded-full text-[10px] font-bold transition-colors <?= $isActive ? 'bg-emerald-100 text-emerald-700 hover:bg-emerald-200' : 'bg-slate-200 text-slate-600 hover:bg-slate-300' ?>">
                                        <?= esc($isActive ? ld('App.active') : ld('App.inactive')) ?>
                                    </button>
                                </form>
                            </td>
                            <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <button type="button"
                                            onclick='openFoCompanyModal(<?= json_encode($c, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'
                                            class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-[11px]">
                                        <i class="cil-pencil"></i>
                                    </button>
                                    <form method="post" action="<?= base_url('front-office/company/delete/' . $c['id']) ?>" class="inline">
                                        <?= csrf_field() ?>
                                        <button type="button"
                                                onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.confirm_delete_title'), 'js') ?>', '<?= esc($c['name'], 'js') ?>', '<?= esc(ld('App.yes_delete'), 'js') ?>', true)"
                                                class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 font-bold text-[11px]">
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
<!-- Modal: Add / Edit Front Office Company -->
<div id="modal-fo-company" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="foc-modal-title" class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="cil-building text-pms-primary"></i> <?= esc(ld('App.fo_add_company')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-fo-company')" class="text-slate-400 hover:text-slate-700 p-1">
                <i class="cil-x"></i>
            </button>
        </div>
        <form id="foc-form" method="post" action="<?= base_url('front-office/company/store') ?>" class="p-5 space-y-3 text-xs max-h-[82vh] overflow-y-auto">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.fo_company_code')) ?></label>
                    <input type="text" name="code" id="foc-code" placeholder="Auto (CMP-xxx)"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.company_name')) ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="foc-name" required placeholder="PT / Instansi / Travel Agent..."
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.fo_company_segment')) ?></label>
                    <select name="segment" id="foc-segment" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($segments ?? [] as $seg): ?>
                            <option value="<?= esc($seg) ?>"><?= esc($seg) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.fo_company_pic')) ?></label>
                    <input type="text" name="contact_person" id="foc-pic" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.phone')) ?></label>
                    <input type="text" name="phone" id="foc-phone" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.email')) ?></label>
                    <input type="email" name="email" id="foc-email" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.city')) ?></label>
                    <input type="text" name="city" id="foc-city" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">NPWP</label>
                    <input type="text" name="npwp" id="foc-npwp" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.fo_company_credit_limit')) ?></label>
                    <input type="number" min="0" step="10000" name="credit_limit" id="foc-credit" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono text-right">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.address')) ?></label>
                <textarea name="address" id="foc-addr" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.notes')) ?></label>
                <textarea name="notes" id="foc-notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-fo-company')"
                        class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">
                    <?= esc(ld('App.cancel')) ?>
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90 flex items-center gap-1.5">
                    <i class="cil-check"></i> <?= esc(ld('App.save')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    window.openFoCompanyModal = function(c) {
        var form = document.getElementById('foc-form');
        if (!form) return;
        form.reset();

        if (c && c.id) {
            form.action = '<?= base_url('front-office/company/update') ?>/' + c.id;
            document.getElementById('foc-modal-title').innerHTML = '<i class="cil-pencil mr-1.5 text-pms-primary"></i><?= esc(ld('App.fo_edit_company'), 'js') ?>';
            document.getElementById('foc-code').value    = c.code || '';
            document.getElementById('foc-name').value    = c.name || '';
            document.getElementById('foc-segment').value = c.segment || 'Corporate';
            document.getElementById('foc-pic').value     = c.contact_person || '';
            document.getElementById('foc-phone').value   = c.phone || '';
            document.getElementById('foc-email').value   = c.email || '';
            document.getElementById('foc-city').value    = c.city || '';
            document.getElementById('foc-npwp').value    = c.npwp || '';
            document.getElementById('foc-credit').value  = c.credit_limit || 0;
            document.getElementById('foc-addr').value    = c.address || '';
            document.getElementById('foc-notes').value   = c.notes || '';
        } else {
            form.action = '<?= base_url('front-office/company/store') ?>';
            document.getElementById('foc-modal-title').innerHTML = '<i class="cil-plus mr-1.5 text-pms-primary"></i><?= esc(ld('App.fo_add_company'), 'js') ?>';
        }
        pmsOpenModal('modal-fo-company');
    };

    <?php if (! empty($open_new)): ?>
    window.openFoCompanyModal();
    <?php endif; ?>
})();
</script>
<?= $this->endSection() ?>
