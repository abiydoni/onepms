<?= $this->extend('layouts/main') ?>

<?php
    $catMeta = [
        'ASSET'     => ['label' => ld('App.coa_cat_asset'),     'badge' => 'bg-blue-50 text-blue-700 border-blue-200'],
        'LIABILITY' => ['label' => ld('App.coa_cat_liability'), 'badge' => 'bg-amber-50 text-amber-800 border-amber-200'],
        'EQUITY'    => ['label' => ld('App.coa_cat_equity'),    'badge' => 'bg-purple-50 text-purple-700 border-purple-200'],
        'REVENUE'   => ['label' => ld('App.coa_cat_revenue'),   'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
        'EXPENSE'   => ['label' => ld('App.coa_cat_expense'),   'badge' => 'bg-rose-50 text-rose-700 border-rose-200'],
    ];
    $actCat = strtoupper((string) ($active_category ?? ''));
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-folder mr-2"></i><?= ld('App.coa_groups_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('accounting/coa-list') ?>"
           class="bg-white border border-slate-200 text-slate-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-list-numbered"></i> <?= ld('App.coa_master_short') ?>
        </a>
        <button type="button" onclick="openCoaGroupModal()"
                class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.coa_add_group') ?>
        </button>
    </div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-3 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span>
</div>
<?php endif; ?>

<?php if (session('error')): ?>
<div class="mb-3 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span>
</div>
<?php endif; ?>

<!-- Category Filter Pills -->
<div class="mb-3 flex flex-wrap items-center gap-1.5 text-xs">
    <a href="<?= base_url('accounting/coa-groups') ?>"
       class="px-3 py-1.5 rounded-xl font-bold transition-colors <?= $actCat === '' ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <?= ld('App.all') ?>
    </a>
    <?php foreach ($catMeta as $ck => $cm): ?>
    <a href="<?= base_url('accounting/coa-groups?category=' . $ck) ?>"
       class="px-3 py-1.5 rounded-xl font-bold transition-colors <?= $actCat === $ck ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <?= esc($cm['label']) ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- USALI Groups Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-12 text-center"><?= ld('App.order_col') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.code') ?></th>
                    <th class="py-2.5 px-3 min-w-[220px]"><?= ld('App.coa_group_label') ?></th>
                    <th class="py-2.5 px-3 min-w-[200px]"><?= ld('App.coa_usali_schedule') ?></th>
                    <th class="py-2.5 px-3 w-36"><?= ld('App.category') ?> / <?= ld('App.coa_normal_bal') ?></th>
                    <th class="py-2.5 px-3 w-36"><?= ld('App.coa_report_type') ?></th>
                    <th class="py-2.5 px-3 text-center w-24"><?= ld('App.coa_accounts_col') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-28"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($groups)): ?>
                    <tr><td colspan="9" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($groups as $g):
                        $cm     = $catMeta[$g['category']] ?? ['badge' => 'bg-slate-100 text-slate-700 border-slate-200', 'label' => $g['category']];
                        $nb     = strtoupper((string) ($g['normal_balance'] ?? 'DEBIT'));
                        $dispGn = \App\Models\COAModel::localizedName($g);
                        $altGn  = ($dispGn === ($g['name_id'] ?? '')) ? ($g['name_en'] ?? '') : ($g['name_id'] ?? '');
                    ?>
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="py-2.5 px-3 text-center font-mono text-slate-400"><?= (int) $g['sort_order'] ?></td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-md bg-slate-800 text-white font-mono text-[11px] font-bold"><?= esc($g['code']) ?></span>
                        </td>
                        <td class="py-2.5 px-3">
                            <div class="font-bold text-slate-800"><?= esc($dispGn) ?></div>
                            <?php if ($altGn !== '' && $altGn !== $dispGn): ?>
                                <div class="text-[10px] text-indigo-500/80 italic"><?= esc($altGn) ?></div>
                            <?php endif; ?>
                            <?php if (! empty($g['description'])): ?>
                                <div class="text-[10.5px] text-slate-400 mt-0.5 line-clamp-1" title="<?= esc($g['description']) ?>"><?= esc($g['description']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3">
                            <div class="text-[11px] font-semibold text-slate-700"><?= esc($g['usali_schedule'] ?: '—') ?></div>
                            <?php if (! empty($g['department_code'])): ?>
                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[9.5px] font-bold"><?= esc($g['department_code']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <div class="flex items-center gap-1">
                                <span class="px-1.5 py-0.5 rounded border text-[9.5px] font-bold <?= $cm['badge'] ?>"><?= esc($cm['label']) ?></span>
                                <span class="px-1.5 py-0.5 rounded font-mono text-[9.5px] font-extrabold <?= $nb === 'DEBIT' ? 'bg-sky-50 text-sky-700' : 'bg-indigo-50 text-indigo-700' ?>">
                                    <?= $nb === 'DEBIT' ? 'DR' : 'CR' ?>
                                </span>
                            </div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap text-[11px] text-slate-600">
                            <?= $g['report_type'] === 'INCOME_STATEMENT' ? 'Income Statement (P&L)' : 'Balance Sheet (Neraca)' ?>
                        </td>
                        <td class="py-2.5 px-3 text-center whitespace-nowrap">
                            <a href="<?= base_url('accounting/coa-list?group_id=' . (int) $g['id']) ?>"
                               class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-bold text-[11px] hover:bg-indigo-100">
                                <?= (int) ($g['account_count'] ?? 0) ?> &rarr;
                            </a>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                                <?= ! empty($g['is_active']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                                <span class="w-1.5 h-1.5 rounded-full <?= ! empty($g['is_active']) ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                                <?= ! empty($g['is_active']) ? ld('App.active') : ld('App.inactive') ?>
                            </span>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button type="button" onclick='openCoaGroupModal(<?= htmlspecialchars(json_encode($g), ENT_QUOTES, "UTF-8") ?>)'
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700" title="<?= esc(ld('App.edit')) ?>">
                                    <i class="cil-pencil"></i>
                                </button>
                                <form method="post" action="<?= base_url('accounting/coa-groups/toggle/' . (int) $g['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_status'), 'js') ?>', html: '<b><?= esc($g['code'] . ' — ' . $g['name'], 'js') ?></b>', icon: 'warning' })">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-amber-100 hover:text-amber-700" title="Toggle">
                                        <i class="cil-<?= ! empty($g['is_active']) ? 'ban' : 'check' ?>"></i>
                                    </button>
                                </form>
                                <form method="post" action="<?= base_url('accounting/coa-groups/delete/' . (int) $g['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.coa_group_confirm_delete'), 'js') ?>', html: '<b><?= esc($g['code'] . ' — ' . $g['name'], 'js') ?></b>', danger: true })">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-100 hover:text-rose-700" title="<?= esc(ld('App.delete')) ?>">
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
<!-- Modal: Add / Edit USALI COA Group -->
<div id="modal-coa-group" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="cg-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-folder mr-1.5"></i><?= ld('App.coa_add_group') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-coa-group')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="cg-form" method="post" action="<?= base_url('accounting/coa-groups/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="cg-code" required maxlength="20" placeholder="45000"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_name_id') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name_id" id="cg-name-id" required maxlength="120" placeholder="Pendapatan Rekreasi"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_name_en') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name_en" id="cg-name-en" required maxlength="120" placeholder="Recreation Revenue"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.category') ?></label>
                    <select name="category" id="cg-cat" onchange="syncCoaGroupDefaults()" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
                        <?php foreach ($catMeta as $ck => $cm): ?>
                            <option value="<?= $ck ?>"><?= esc($cm['label']) ?> (<?= $ck ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_normal_bal') ?></label>
                    <select name="normal_balance" id="cg-normal" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="DEBIT">DEBIT (DR)</option>
                        <option value="CREDIT">CREDIT (CR)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_report_type') ?></label>
                    <select name="report_type" id="cg-report" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="BALANCE_SHEET">Balance Sheet</option>
                        <option value="INCOME_STATEMENT">Income Statement</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_usali_schedule') ?></label>
                    <input type="text" name="usali_schedule" id="cg-schedule" maxlength="100" placeholder="Schedule 3 — Other Operated Departments"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_department') ?></label>
                    <select name="department_code" id="cg-dept" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">—</option>
                        <?php foreach ($usali_depts as $dk => $dl): ?>
                            <option value="<?= esc($dk) ?>"><?= esc($dk) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.order_col') ?></label>
                    <input type="number" name="sort_order" id="cg-order" value="100" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="cg-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="cg-desc" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-coa-group')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
function syncCoaGroupDefaults() {
    var cat = document.getElementById('cg-cat')?.value || 'ASSET';
    document.getElementById('cg-normal').value = (cat === 'ASSET' || cat === 'EXPENSE') ? 'DEBIT' : 'CREDIT';
    document.getElementById('cg-report').value = (cat === 'REVENUE' || cat === 'EXPENSE') ? 'INCOME_STATEMENT' : 'BALANCE_SHEET';
}

function openCoaGroupModal(g) {
    var form = document.getElementById('cg-form');
    if (!form) return;
    form.reset();

    if (g && g.id) {
        form.action = '<?= base_url('accounting/coa-groups/update') ?>/' + g.id;
        document.getElementById('cg-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.coa_edit_group'), 'js') ?>';
        document.getElementById('cg-code').value     = g.code || '';
        document.getElementById('cg-name-id').value  = g.name_id || g.name || '';
        document.getElementById('cg-name-en').value  = g.name_en || g.name || '';
        document.getElementById('cg-cat').value      = g.category || 'ASSET';
        document.getElementById('cg-normal').value   = g.normal_balance || 'DEBIT';
        document.getElementById('cg-report').value   = g.report_type || 'BALANCE_SHEET';
        document.getElementById('cg-schedule').value = g.usali_schedule || '';
        document.getElementById('cg-dept').value     = g.department_code || '';
        document.getElementById('cg-order').value    = g.sort_order || 0;
        document.getElementById('cg-active').value   = parseInt(g.is_active) === 1 ? '1' : '0';
        document.getElementById('cg-desc').value     = g.description || '';
    } else {
        form.action = '<?= base_url('accounting/coa-groups/store') ?>';
        document.getElementById('cg-modal-title').innerHTML = '<i class="cil-folder mr-1.5"></i><?= esc(ld('App.coa_add_group'), 'js') ?>';
        document.getElementById('cg-cat').value      = 'REVENUE';
        document.getElementById('cg-order').value    = 150;
        document.getElementById('cg-active').value   = '1';
        syncCoaGroupDefaults();
    }

    pmsOpenModal('modal-coa-group');
}

(function() {
    var m = document.getElementById('modal-coa-group');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-coa-group'); };
})();
</script>
<?= $this->endSection() ?>
