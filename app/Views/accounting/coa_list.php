<?= $this->extend('layouts/main') ?>

<?php
    $catMeta = [
        'ASSET'     => ['label' => ld('App.coa_cat_asset'),     'badge' => 'bg-blue-50 text-blue-700 border-blue-200',     'ring' => 'border-blue-500 bg-blue-50/70'],
        'LIABILITY' => ['label' => ld('App.coa_cat_liability'), 'badge' => 'bg-amber-50 text-amber-800 border-amber-200',  'ring' => 'border-amber-500 bg-amber-50/70'],
        'EQUITY'    => ['label' => ld('App.coa_cat_equity'),    'badge' => 'bg-purple-50 text-purple-700 border-purple-200','ring' => 'border-purple-500 bg-purple-50/70'],
        'REVENUE'   => ['label' => ld('App.coa_cat_revenue'),   'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200','ring' => 'border-emerald-500 bg-emerald-50/70'],
        'EXPENSE'   => ['label' => ld('App.coa_cat_expense'),   'badge' => 'bg-rose-50 text-rose-700 border-rose-200',     'ring' => 'border-rose-500 bg-rose-50/70'],
    ];
    $activeCat = strtoupper((string) ($filters['category'] ?? ''));
    $fmtRp = static function (float $v): string {
        if (abs($v) < 0.005) return '0';
        $s = number_format(abs($v), 0, ',', '.');
        return $v < 0 ? '(' . $s . ')' : $s;
    };
    $exportQs = http_build_query(array_filter($filters ?? []));
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-list-numbered mr-2"></i><?= ld('App.coa_master_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= base_url('accounting/coa-groups') ?>"
           class="bg-white border border-slate-200 text-slate-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-folder"></i> <?= ld('App.coa_groups_short') ?>
        </a>
        <a href="<?= base_url('accounting/coa-list/export' . ($exportQs !== '' ? '?' . $exportQs : '')) ?>"
           class="bg-white border border-emerald-200 text-emerald-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-emerald-50 flex items-center gap-1.5">
            <i class="cil-cloud-download"></i> CSV
        </a>
        <form method="post" action="<?= base_url('accounting/coa-list/seed-usali') ?>"
              onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.coa_confirm_sync_usali'), 'js') ?>', text: '<?= esc(ld('App.coa_confirm_sync_usali_desc'), 'js') ?>', icon: 'info', confirmText: '<?= esc(ld('App.yes_proceed'), 'js') ?>' })">
            <?= csrf_field() ?>
            <button type="submit"
                    class="bg-indigo-50 border border-indigo-200 text-indigo-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-indigo-100 flex items-center gap-1.5">
                <i class="cil-sync"></i> <?= ld('App.coa_sync_usali_btn') ?>
            </button>
        </form>
        <button type="button" onclick="openCoaModal()"
                class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.coa_add_account') ?>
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

<!-- USALI Category Summary Cards -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 mb-3">
    <a href="<?= base_url('accounting/coa-list') ?>"
       class="rounded-xl border p-3 transition-all <?= $activeCat === '' ? 'border-pms-primary bg-blue-50/60 shadow-sm' : 'border-slate-200 bg-white hover:bg-slate-50' ?>">
        <div class="text-[10px] font-bold uppercase text-slate-500"><?= ld('App.all') ?> USALI</div>
        <div class="text-xl font-black text-slate-800 mt-0.5"><?= (int) ($counts['ALL'] ?? 0) ?></div>
        <div class="text-[10px] text-slate-400">10000 – 79999</div>
    </a>
    <?php
        $catRanges = [
            'ASSET'     => '10000 – 19999',
            'LIABILITY' => '20000 – 29999',
            'EQUITY'    => '30000 – 39999',
            'REVENUE'   => '40000 – 49999',
            'EXPENSE'   => '50000 – 79999',
        ];
        foreach ($catMeta as $ck => $cm):
            $isAct = ($activeCat === $ck);
    ?>
    <a href="<?= base_url('accounting/coa-list?category=' . $ck) ?>"
       class="rounded-xl border p-3 transition-all <?= $isAct ? $cm['ring'] . ' shadow-sm' : 'border-slate-200 bg-white hover:bg-slate-50' ?>">
        <div class="text-[10px] font-bold uppercase text-slate-500"><?= esc($cm['label']) ?></div>
        <div class="text-xl font-black text-slate-800 mt-0.5"><?= (int) ($counts[$ck] ?? 0) ?></div>
        <div class="text-[10px] font-mono text-slate-400"><?= $catRanges[$ck] ?></div>
    </a>
    <?php endforeach; ?>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= base_url('accounting/coa-list') ?>" class="mb-3 bg-white border border-slate-200 rounded-xl p-3 flex flex-wrap items-center gap-2 text-xs shadow-sm">
    <?php if ($activeCat !== ''): ?>
        <input type="hidden" name="category" value="<?= esc($activeCat) ?>">
    <?php endif; ?>

    <div class="relative flex-1 min-w-[200px]">
        <i class="cil-search absolute left-2.5 top-2.5 text-slate-400"></i>
        <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="<?= esc(ld('App.coa_search_placeholder')) ?>"
               class="w-full pl-8 pr-3 py-1.5 border border-slate-200 rounded-lg bg-slate-50 focus:bg-white focus:outline-none focus:border-pms-primary">
    </div>

    <select name="group_id" onchange="this.form.submit()" class="px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white max-w-[240px]">
        <option value=""><?= ld('App.coa_all_groups') ?></option>
        <?php foreach ($groups as $g): ?>
            <option value="<?= (int) $g['id'] ?>" <?= (int) ($filters['group_id'] ?? 0) === (int) $g['id'] ? 'selected' : '' ?>>
                <?= esc($g['code'] . ' — ' . \App\Models\COAModel::localizedName($g)) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="report_type" onchange="this.form.submit()" class="px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
        <option value=""><?= ld('App.coa_all_reports') ?></option>
        <option value="BALANCE_SHEET" <?= ($filters['report_type'] ?? '') === 'BALANCE_SHEET' ? 'selected' : '' ?>>Balance Sheet (Neraca)</option>
        <option value="INCOME_STATEMENT" <?= ($filters['report_type'] ?? '') === 'INCOME_STATEMENT' ? 'selected' : '' ?>>Income Statement (Laba Rugi)</option>
    </select>

    <select name="department_code" onchange="this.form.submit()" class="px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white max-w-[200px]">
        <option value=""><?= ld('App.coa_all_schedules') ?></option>
        <?php foreach ($usali_depts as $dk => $dl): ?>
            <option value="<?= esc($dk) ?>" <?= strtoupper((string) ($filters['department_code'] ?? '')) === $dk ? 'selected' : '' ?>>
                <?= esc($dl) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select name="account_kind" onchange="this.form.submit()" class="px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
        <option value=""><?= ld('App.all') ?></option>
        <option value="posting" <?= ($filters['account_kind'] ?? '') === 'posting' ? 'selected' : '' ?>>Posting Detail</option>
        <option value="header" <?= ($filters['account_kind'] ?? '') === 'header' ? 'selected' : '' ?>>Header / Induk</option>
    </select>

    <button type="submit" class="px-3 py-1.5 rounded-lg bg-pms-primary text-white font-bold hover:opacity-90">
        <?= ld('App.filter') ?>
    </button>
    <?php if (! empty(array_filter($filters ?? []))): ?>
        <a href="<?= base_url('accounting/coa-list') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-600 font-bold hover:bg-slate-200">
            <?= ld('App.reset') ?>
        </a>
    <?php endif; ?>
</form>

<!-- Detailed USALI COA Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-28"><?= ld('App.code') ?></th>
                    <th class="py-2.5 px-3 min-w-[240px]"><?= ld('App.coa_account_name') ?></th>
                    <th class="py-2.5 px-3 min-w-[180px]"><?= ld('App.coa_usali_schedule') ?></th>
                    <th class="py-2.5 px-3 w-36"><?= ld('App.category') ?> / <?= ld('App.coa_normal_bal') ?></th>
                    <th class="py-2.5 px-3 w-32"><?= ld('App.type') ?></th>
                    <th class="py-2.5 px-3 text-right w-36"><?= ld('App.coa_gl_balance') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-28"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($accounts)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-10 text-slate-400">
                            <i class="cil-list-numbered text-3xl block mb-1"></i>
                            <?= ld('App.no_data') ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php
                        $lastGroupKey = null;
                        foreach ($accounts as $acc):
                            $grpKey = (string) ($acc['group_code'] ?: $acc['category']);
                            if ($grpKey !== $lastGroupKey):
                                $lastGroupKey = $grpKey;
                                $cmHdr = $catMeta[$acc['category']] ?? ['badge' => 'bg-slate-100 text-slate-700 border-slate-200', 'label' => $acc['category']];
                    ?>
                    <tr class="bg-slate-100/80 border-t border-slate-200">
                        <td colspan="8" class="py-1.5 px-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded font-mono text-[10px] font-black bg-slate-800 text-white">
                                        <?= esc($acc['group_code'] ?: '—') ?>
                                    </span>
                                    <span class="font-extrabold text-slate-800 text-[11.5px]">
                                        <?= esc(\App\Models\COAModel::localizedName($acc, 'group_') ?: $acc['category']) ?>
                                    </span>
                                    <?php if (! empty($acc['group_schedule'])): ?>
                                        <span class="text-[10px] text-slate-500 font-semibold">• <?= esc($acc['group_schedule']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <span class="px-2 py-0.5 rounded border text-[9.5px] font-bold <?= $cmHdr['badge'] ?>">
                                    <?= esc($acc['report_type'] === 'INCOME_STATEMENT' ? 'Income Statement (P&L)' : 'Balance Sheet (Neraca)') ?>
                                </span>
                            </div>
                        </td>
                    </tr>
                    <?php endif;
                        $cm      = $catMeta[$acc['category']] ?? ['badge' => 'bg-slate-100 text-slate-700 border-slate-200', 'label' => $acc['category']];
                        $isHdr   = ! empty($acc['is_header']);
                        $hasPar  = ! empty($acc['parent_id']);
                        $glBal   = (float) ($acc['gl_balance'] ?? 0);
                        $glTx    = (int) ($acc['gl_tx_count'] ?? 0);
                        $normBal = strtoupper((string) ($acc['normal_balance'] ?? 'DEBIT'));
                        $dispNm  = \App\Models\COAModel::localizedName($acc);
                        $altNm   = ($dispNm === ($acc['name_id'] ?? '')) ? ($acc['name_en'] ?? '') : ($acc['name_id'] ?? '');
                    ?>
                    <tr class="hover:bg-slate-50/80 transition-colors <?= $isHdr ? 'bg-blue-50/30' : '' ?>">
                        <td class="py-2 px-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-md font-mono text-[11px] font-bold <?= $isHdr ? 'bg-slate-800 text-white' : 'bg-slate-100 text-slate-800' ?>">
                                <?= esc($acc['code']) ?>
                            </span>
                        </td>
                        <td class="py-2 px-3">
                            <div class="<?= $hasPar ? 'pl-4 border-l-2 border-slate-200' : '' ?>">
                                <div class="flex items-center gap-1.5">
                                    <span class="<?= $isHdr ? 'font-extrabold text-slate-900' : 'font-semibold text-slate-800' ?>">
                                        <?= esc($dispNm) ?>
                                    </span>
                                    <?php if (! empty($acc['parent_code'])): ?>
                                        <span class="text-[9.5px] font-mono text-slate-400">&larr; <?= esc($acc['parent_code']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($altNm !== '' && $altNm !== $dispNm): ?>
                                    <div class="text-[10px] text-indigo-500/80 italic"><?= esc($altNm) ?></div>
                                <?php endif; ?>
                                <?php if (! empty($acc['description'])): ?>
                                    <div class="text-[10.5px] text-slate-400 mt-0.5 line-clamp-1" title="<?= esc($acc['description']) ?>">
                                        <?= esc($acc['description']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-2 px-3">
                            <div class="text-[11px] font-medium text-slate-700"><?= esc($acc['usali_schedule'] ?: ($acc['group_schedule'] ?: '—')) ?></div>
                            <?php if (! empty($acc['department_code'])): ?>
                                <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 font-mono text-[9.5px] font-bold">
                                    <?= esc($acc['department_code']) ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="py-2 px-3 whitespace-nowrap">
                            <div class="flex items-center gap-1">
                                <span class="px-1.5 py-0.5 rounded border text-[9.5px] font-bold <?= $cm['badge'] ?>">
                                    <?= esc($cm['label']) ?>
                                </span>
                                <span class="px-1.5 py-0.5 rounded font-mono text-[9.5px] font-extrabold <?= $normBal === 'DEBIT' ? 'bg-sky-50 text-sky-700' : 'bg-indigo-50 text-indigo-700' ?>"
                                      title="Normal Balance: <?= esc($normBal) ?>">
                                    <?= $normBal === 'DEBIT' ? 'DR' : 'CR' ?>
                                </span>
                            </div>
                        </td>
                        <td class="py-2 px-3 whitespace-nowrap">
                            <div class="flex flex-wrap gap-1">
                                <?php if ($isHdr): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-800 text-white text-[9.5px] font-bold">Header</span>
                                <?php else: ?>
                                    <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 text-[9.5px] font-bold">Posting</span>
                                <?php endif; ?>
                                <?php if (! empty($acc['is_cash_flow'])): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[9.5px] font-bold" title="Cash & Bank Account">Cash</span>
                                <?php endif; ?>
                                <?php if (! empty($acc['is_system'])): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 text-[9.5px] font-bold" title="Core Auto-Journal Account">Core</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-2 px-3 text-right font-mono whitespace-nowrap">
                            <?php
                                $draftBal = (float) ($acc['draft_balance'] ?? 0);
                                $draftTx  = (int) ($acc['draft_tx_count'] ?? 0);
                            ?>
                            <?php if ($glTx > 0): ?>
                                <div class="font-bold <?= $glBal < 0 ? 'text-rose-600' : 'text-slate-900' ?>">
                                    Rp <?= $fmtRp($glBal) ?>
                                </div>
                                <div class="text-[9.5px] text-emerald-600 font-semibold"><?= $glTx ?> posted</div>
                            <?php elseif ($draftTx === 0): ?>
                                <span class="text-slate-300">0</span>
                            <?php endif; ?>
                            <?php if ($draftTx > 0): ?>
                                <div class="text-[10px] font-bold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded inline-block mt-0.5" title="<?= esc(ld('App.je_status_draft')) ?>">
                                    <?= esc(ld('App.je_draft_short')) ?>: Rp <?= $fmtRp($draftBal) ?> (<?= $draftTx ?>)
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2 px-3 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                                <?= ! empty($acc['is_active']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                                <span class="w-1.5 h-1.5 rounded-full <?= ! empty($acc['is_active']) ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                                <?= ! empty($acc['is_active']) ? ld('App.active') : ld('App.inactive') ?>
                            </span>
                        </td>
                        <td class="py-2 px-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button type="button" onclick='openCoaModal(<?= htmlspecialchars(json_encode($acc), ENT_QUOTES, "UTF-8") ?>)'
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                        title="<?= esc(ld('App.edit')) ?>">
                                    <i class="cil-pencil"></i>
                                </button>
                                <form method="post" action="<?= base_url('accounting/coa-list/toggle/' . (int) $acc['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_status'), 'js') ?>', html: '<b><?= esc($acc['code'] . ' — ' . $acc['name'], 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>' })">
                                    <?= csrf_field() ?>
                                    <button type="submit"
                                            class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= ! empty($acc['is_active']) ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                            title="<?= esc(! empty($acc['is_active']) ? ld('App.deactivate') : ld('App.activate')) ?>">
                                        <i class="cil-<?= ! empty($acc['is_active']) ? 'ban' : 'check' ?>"></i>
                                    </button>
                                </form>
                                <?php if (empty($acc['is_system'])): ?>
                                <form method="post" action="<?= base_url('accounting/coa-list/delete/' . (int) $acc['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.coa_confirm_delete'), 'js') ?>', html: '<b><?= esc($acc['code'] . ' — ' . $acc['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
                                    <?= csrf_field() ?>
                                    <button type="submit"
                                            class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-rose-100 hover:text-rose-700 transition-colors"
                                            title="<?= esc(ld('App.delete')) ?>">
                                        <i class="cil-trash"></i>
                                    </button>
                                </form>
                                <?php else: ?>
                                <span class="px-2 py-1 rounded-lg bg-slate-50 text-slate-300 cursor-not-allowed" title="<?= esc(ld('App.coa_err_system_protected')) ?>">
                                    <i class="cil-lock-locked"></i>
                                </span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-600">
        <div>
            <?= ld('App.total') ?>: <b><?= count($accounts) ?></b> <?= ld('App.coa_accounts_unit') ?>
        </div>
        <div class="flex flex-wrap items-center gap-4 font-mono">
            <span>Total GL Debit: <b class="text-slate-900">Rp <?= $fmtRp((float) ($total_gl_debit ?? 0)) ?></b></span>
            <span>Total GL Credit: <b class="text-slate-900">Rp <?= $fmtRp((float) ($total_gl_credit ?? 0)) ?></b></span>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal: Add / Edit USALI COA Account -->
<div id="modal-coa" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="coa-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-list-numbered mr-1.5"></i><?= ld('App.coa_add_account') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-coa')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="coa-form" method="post" action="<?= base_url('accounting/coa-list/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="coa-code" required maxlength="20" placeholder="52108"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_name_id') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name_id" id="coa-name-id" required maxlength="120" placeholder="FO - Tunjangan Lembur"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_name_en') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name_en" id="coa-name-en" required maxlength="120" placeholder="FO - Overtime Allowance"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_group_label') ?></label>
                    <select name="group_id" id="coa-group" onchange="syncCoaFromGroup()" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— <?= ld('App.coa_select_group') ?> —</option>
                        <?php foreach ($groups as $g): ?>
                            <option value="<?= (int) $g['id'] ?>"
                                    data-category="<?= esc($g['category']) ?>"
                                    data-normal="<?= esc($g['normal_balance']) ?>"
                                    data-report="<?= esc($g['report_type']) ?>"
                                    data-schedule="<?= esc($g['usali_schedule'] ?? '') ?>"
                                    data-dept="<?= esc($g['department_code'] ?? '') ?>">
                                [<?= esc($g['code']) ?>] <?= esc(\App\Models\COAModel::localizedName($g)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_parent_account') ?></label>
                    <select name="parent_id" id="coa-parent" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— <?= ld('App.coa_no_parent') ?> —</option>
                        <?php foreach ($parents as $pr): ?>
                            <option value="<?= (int) $pr['id'] ?>">[<?= esc($pr['code']) ?>] <?= esc(\App\Models\COAModel::localizedName($pr)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.category') ?> <span class="text-rose-500">*</span></label>
                    <select name="category" id="coa-cat" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
                        <?php foreach ($catMeta as $ck => $cm): ?>
                            <option value="<?= $ck ?>"><?= esc($cm['label']) ?> (<?= $ck ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_normal_bal') ?></label>
                    <select name="normal_balance" id="coa-normal" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
                        <option value="DEBIT">DEBIT (DR)</option>
                        <option value="CREDIT">CREDIT (CR)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_report_type') ?></label>
                    <select name="report_type" id="coa-report" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="BALANCE_SHEET">Balance Sheet (Neraca)</option>
                        <option value="INCOME_STATEMENT">Income Statement (Laba Rugi)</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_usali_schedule') ?></label>
                    <input type="text" name="usali_schedule" id="coa-schedule" maxlength="100" placeholder="Schedule 1 — Rooms"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_department') ?></label>
                    <select name="department_code" id="coa-dept" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">—</option>
                        <?php foreach ($usali_depts as $dk => $dl): ?>
                            <option value="<?= esc($dk) ?>"><?= esc($dk) ?> — <?= esc($dl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_level') ?></label>
                    <select name="account_level" id="coa-level" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1">Level 1 (Class)</option>
                        <option value="2">Level 2 (Sub-Header)</option>
                        <option value="3" selected>Level 3 (Detail Posting)</option>
                        <option value="4">Level 4 (Sub-Detail)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="coa-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_header" id="coa-header" value="1" class="w-4 h-4 rounded accent-slate-800">
                    <span><?= ld('App.coa_is_header') ?></span>
                </label>
                <label class="flex items-center gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_cash_flow" id="coa-cash" value="1" class="w-4 h-4 rounded accent-emerald-600">
                    <span><?= ld('App.coa_is_cash') ?></span>
                </label>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="coa-desc" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-coa')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
function syncCoaFromGroup() {
    var sel = document.getElementById('coa-group');
    if (!sel || !sel.value) return;
    var opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.dataset) return;
    if (opt.dataset.category) document.getElementById('coa-cat').value      = opt.dataset.category;
    if (opt.dataset.normal)   document.getElementById('coa-normal').value   = opt.dataset.normal;
    if (opt.dataset.report)   document.getElementById('coa-report').value   = opt.dataset.report;
    if (opt.dataset.schedule) document.getElementById('coa-schedule').value = opt.dataset.schedule;
    if (opt.dataset.dept)     document.getElementById('coa-dept').value     = opt.dataset.dept;
}

function openCoaModal(acc) {
    var form = document.getElementById('coa-form');
    if (!form) return;
    form.reset();

    if (acc && acc.id) {
        form.action = '<?= base_url('accounting/coa-list/update') ?>/' + acc.id;
        document.getElementById('coa-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.coa_edit_account'), 'js') ?>';
        document.getElementById('coa-code').value     = acc.code || '';
        document.getElementById('coa-name-id').value  = acc.name_id || acc.name || '';
        document.getElementById('coa-name-en').value  = acc.name_en || acc.name || '';
        document.getElementById('coa-group').value    = acc.group_id || '';
        document.getElementById('coa-parent').value   = acc.parent_id || '';
        document.getElementById('coa-cat').value      = acc.category || 'ASSET';
        document.getElementById('coa-normal').value   = acc.normal_balance || 'DEBIT';
        document.getElementById('coa-report').value   = acc.report_type || 'BALANCE_SHEET';
        document.getElementById('coa-schedule').value = acc.usali_schedule || '';
        document.getElementById('coa-dept').value     = acc.department_code || '';
        document.getElementById('coa-level').value    = acc.account_level || 3;
        document.getElementById('coa-active').value   = parseInt(acc.is_active) === 1 ? '1' : '0';
        document.getElementById('coa-header').checked = parseInt(acc.is_header || 0) === 1;
        document.getElementById('coa-cash').checked   = parseInt(acc.is_cash_flow || 0) === 1;
        document.getElementById('coa-desc').value     = acc.description || '';
    } else {
        form.action = '<?= base_url('accounting/coa-list/store') ?>';
        document.getElementById('coa-modal-title').innerHTML = '<i class="cil-list-numbered mr-1.5"></i><?= esc(ld('App.coa_add_account'), 'js') ?>';
        document.getElementById('coa-cat').value      = 'REVENUE';
        document.getElementById('coa-normal').value   = 'CREDIT';
        document.getElementById('coa-report').value   = 'INCOME_STATEMENT';
        document.getElementById('coa-level').value    = 3;
        document.getElementById('coa-active').value   = '1';
    }

    pmsOpenModal('modal-coa');
}

(function() {
    var m = document.getElementById('modal-coa');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-coa'); };
})();
</script>
<?= $this->endSection() ?>
