<?= $this->extend('layouts/main') ?>

<?php
$secColors = [
    'REVENUE'     => 'bg-blue-50 text-blue-700',
    'LIABILITIES' => 'bg-amber-50 text-amber-800',
    'CREDIT'      => 'bg-rose-50 text-rose-700',
    'BALANCE'     => 'bg-emerald-50 text-emerald-700',
];
$typeColors = [
    'HEADER'   => 'bg-slate-800 text-white',
    'LINE'     => 'bg-sky-50 text-sky-700 border border-sky-200',
    'SUBTOTAL' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
    'FORMULA'  => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
];
$fmtPrev = static function (float $v): string {
    if (abs($v) < 0.005) return '0';
    $s = number_format(abs($v), 2, '.', ',');
    return $v < 0 ? '(' . $s . ')' : $s;
};
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-functions mr-2"></i><?= ld('App.drr_setup_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('reports/daily-flash') ?>"
           class="bg-white border border-blue-200 text-blue-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-blue-50 flex items-center gap-1.5">
            <i class="cil-spreadsheet"></i> <?= ld('App.drr_view_report_btn') ?>
        </a>
        <form method="post" action="<?= base_url('reports/manager-daily/reset-default') ?>"
              onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.drr_confirm_reset'), 'js') ?>', text: '<?= esc(ld('App.drr_confirm_reset_desc'), 'js') ?>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_proceed'), 'js') ?>', danger: true })">
            <?= csrf_field() ?>
            <button type="submit"
                    class="bg-amber-50 border border-amber-200 text-amber-800 px-3 py-2 rounded-xl font-bold text-xs hover:bg-amber-100 flex items-center gap-1.5">
                <i class="cil-reload"></i> <?= ld('App.drr_reset_default_btn') ?>
            </button>
        </form>
        <button type="button" onclick="openDrrModal()"
                class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.drr_add_row') ?>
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

<!-- Info Hint + Section Filter Pills -->
<div class="mb-3 bg-white border border-slate-200 rounded-xl p-3 flex flex-wrap items-center justify-between gap-2 text-xs shadow-sm">
    <div class="flex flex-wrap items-center gap-1.5">
        <?php foreach (['' => ld('App.all'), 'REVENUE' => 'Revenue', 'LIABILITIES' => 'Liabilities (Tax/Svc)', 'CREDIT' => 'Credit (Payments)', 'BALANCE' => 'Balance'] as $sk => $sl): ?>
            <a href="<?= base_url('reports/manager-daily' . ($sk !== '' ? '?section=' . $sk : '')) ?>"
               class="px-3 py-1.5 rounded-lg font-bold transition-colors <?= ($active_section ?? '') === $sk ? 'bg-pms-primary text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                <?= esc($sl) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="relative w-56">
        <i class="cil-search absolute left-2.5 top-2 text-slate-400"></i>
        <input type="text" oninput="filterDrrSetupRows(this.value)" placeholder="Cari kode, nama, rumus..."
               class="w-full pl-8 pr-2.5 py-1.5 border border-slate-200 rounded-lg text-xs bg-slate-50 focus:bg-white focus:outline-none focus:border-pms-primary">
    </div>
</div>

<!-- DRR Rows & Formulas Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table id="drr-setup-table" class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-2.5 w-20 text-center"><?= ld('App.order_col') ?></th>
                    <th class="py-2.5 px-3 w-36"><?= ld('App.code') ?></th>
                    <th class="py-2.5 px-3 min-w-[200px]"><?= ld('App.drr_description_col') ?></th>
                    <th class="py-2.5 px-2.5 w-24"><?= ld('App.type') ?></th>
                    <th class="py-2.5 px-3 min-w-[230px]"><?= ld('App.drr_source_or_formula') ?></th>
                    <th class="py-2.5 px-3 text-right w-32">Today / MTD</th>
                    <th class="py-2.5 px-3 text-right w-28">Budget MTD</th>
                    <th class="py-2.5 px-2.5 w-20"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-28"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($items)): ?>
                    <tr><td colspan="9" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($items as $it):
                        $indent = (int) ($it['indent_level'] ?? 0);
                        $pad    = $indent === 2 ? 'pl-7' : ($indent === 1 ? 'pl-4' : '');
                        $c      = $it['calc'] ?? [];
                        $isHdr  = ($it['row_type'] === 'HEADER');
                    ?>
                    <tr class="drr-setup-row hover:bg-slate-50/80 transition-colors <?= $isHdr ? 'bg-slate-50/70' : '' ?>"
                        data-search="<?= esc(strtolower($it['code'] . ' ' . $it['name'] . ' ' . ($it['formula'] ?? '') . ' ' . ($it['source_codes'] ?? ''))) ?>">
                        <td class="py-2 px-2.5 text-center whitespace-nowrap">
                            <div class="inline-flex items-center gap-0.5">
                                <span class="font-mono text-[11px] text-slate-400 mr-1"><?= (int) $it['sort_order'] ?></span>
                                <form method="post" action="<?= base_url('reports/manager-daily/move/' . (int) $it['id'] . '/up') ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-1 py-0.5 rounded hover:bg-slate-200 text-slate-500 text-[10px]" title="Naik">&uarr;</button>
                                </form>
                                <form method="post" action="<?= base_url('reports/manager-daily/move/' . (int) $it['id'] . '/down') ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-1 py-0.5 rounded hover:bg-slate-200 text-slate-500 text-[10px]" title="Turun">&darr;</button>
                                </form>
                            </div>
                        </td>
                        <td class="py-2 px-3 whitespace-nowrap">
                            <code class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-bold text-[10.5px]"><?= esc($it['code']) ?></code>
                            <div class="mt-0.5">
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold <?= $secColors[$it['section']] ?? 'bg-slate-100 text-slate-600' ?>">
                                    <?= esc($it['section']) ?>
                                </span>
                            </div>
                        </td>
                        <td class="py-2 px-3">
                            <div class="<?= $pad ?> <?= ! empty($it['is_bold']) ? 'font-extrabold text-slate-900' : 'text-slate-700 font-medium' ?>">
                                <?= esc($it['name']) ?>
                                <?php if (! empty($it['highlight_color'])): ?>
                                    <span class="ml-1 inline-block w-2.5 h-2.5 rounded-full align-middle border border-slate-300
                                        <?= $it['highlight_color'] === 'yellow' ? 'bg-yellow-300' : ($it['highlight_color'] === 'blue' ? 'bg-blue-300' : ($it['highlight_color'] === 'indigo' ? 'bg-indigo-300' : 'bg-slate-300')) ?>"
                                        title="Highlight: <?= esc($it['highlight_color']) ?>"></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-2 px-2.5 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $typeColors[$it['row_type']] ?? 'bg-slate-100 text-slate-600' ?>">
                                <?= esc($it['row_type']) ?>
                            </span>
                        </td>
                        <td class="py-2 px-3">
                            <?php if ($isHdr): ?>
                                <span class="text-slate-400 italic text-[11px]">Section / Group Header</span>
                            <?php elseif (in_array($it['row_type'], ['SUBTOTAL', 'FORMULA'], true)): ?>
                                <code class="inline-block px-2 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 font-mono text-[10.5px] break-all">
                                    = <?= esc($it['formula'] ?: '0') ?>
                                </code>
                            <?php else: ?>
                                <div class="text-[10.5px] font-bold text-sky-700"><?= esc($it['source_type']) ?></div>
                                <?php if (! empty($it['source_codes'])): ?>
                                    <div class="text-[10px] font-mono text-slate-500 break-all"><?= esc($it['source_codes']) ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td class="py-2 px-3 text-right font-mono whitespace-nowrap">
                            <?php if (! $isHdr): ?>
                                <div class="font-bold text-slate-800"><?= $fmtPrev((float) ($c['today'] ?? 0)) ?></div>
                                <div class="text-[10px] text-slate-400">MTD: <?= $fmtPrev((float) ($c['mtd'] ?? 0)) ?></div>
                            <?php else: ?>
                                <span class="text-slate-300">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-2 px-3 text-right font-mono text-[11px] whitespace-nowrap">
                            <?php if (! $isHdr): ?>
                                <div class="<?= abs((float) ($c['budget_mtd'] ?? 0)) > 0 ? 'font-bold text-indigo-700' : 'text-slate-400' ?>">
                                    <?= $fmtPrev((float) ($c['budget_mtd'] ?? 0)) ?>
                                </div>
                            <?php else: ?>
                                <span class="text-slate-300">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-2 px-2.5 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                                <?= ! empty($it['is_active']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                                <?= ! empty($it['is_active']) ? ld('App.active') : ld('App.inactive') ?>
                            </span>
                        </td>
                        <td class="py-2 px-3 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button type="button" onclick='openDrrModal(<?= htmlspecialchars(json_encode($it), ENT_QUOTES, "UTF-8") ?>)'
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700" title="<?= esc(ld('App.edit')) ?>">
                                    <i class="cil-pencil"></i>
                                </button>
                                <form method="post" action="<?= base_url('reports/manager-daily/toggle/' . (int) $it['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_status'), 'js') ?>', html: '<b><?= esc($it['code'] . ' — ' . $it['name'], 'js') ?></b>', icon: 'warning' })">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-amber-100 hover:text-amber-700" title="Toggle">
                                        <i class="cil-<?= ! empty($it['is_active']) ? 'ban' : 'check' ?>"></i>
                                    </button>
                                </form>
                                <form method="post" action="<?= base_url('reports/manager-daily/delete/' . (int) $it['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.drr_confirm_delete'), 'js') ?>', html: '<b><?= esc($it['code'] . ' — ' . $it['name'], 'js') ?></b>', danger: true })">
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
<!-- Modal: Add / Edit DRR Row & Formula Builder -->
<div id="modal-drr-item" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="drr-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-functions mr-1.5"></i><?= ld('App.drr_add_row') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-drr-item')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>

        <form id="drr-form" method="post" action="<?= base_url('reports/manager-daily/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="drr-code" required placeholder="TOT_ROOM_REV"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase font-bold">
                    <p class="text-[10px] text-slate-400 mt-0.5">Dipakai sebagai variabel di dalam rumus.</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.drr_description_col') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="drr-name" required placeholder="Total Room Revenue"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Section</label>
                    <select name="section" id="drr-section" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
                        <option value="REVENUE">REVENUE</option>
                        <option value="LIABILITIES">LIABILITIES</option>
                        <option value="CREDIT">CREDIT</option>
                        <option value="BALANCE">BALANCE</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.type') ?></label>
                    <select name="row_type" id="drr-type" onchange="syncDrrTypePanels()" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-bold text-pms-primary">
                        <option value="LINE">LINE (Data Transaksi)</option>
                        <option value="SUBTOTAL">SUBTOTAL (Rumus SUM)</option>
                        <option value="FORMULA">FORMULA (Rumus Bebas)</option>
                        <option value="HEADER">HEADER (Judul Grup)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.order_col') ?></label>
                    <input type="number" name="sort_order" id="drr-order" value="100" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Indentasi</label>
                    <select name="indent_level" id="drr-indent" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="0">Level 0 (Utama)</option>
                        <option value="1">Level 1 (Sub-item)</option>
                        <option value="2">Level 2 (Anak Sub)</option>
                    </select>
                </div>
            </div>

            <!-- Panel A: Data Source Mapping (for LINE) -->
            <div id="drr-panel-source" class="p-3.5 rounded-xl bg-sky-50/70 border border-sky-200 space-y-2.5">
                <div class="font-extrabold text-sky-900 text-[11px] uppercase tracking-wider flex items-center gap-1.5">
                    <i class="cil-storage"></i> <?= ld('App.drr_source_panel_title') ?>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Source Type</label>
                        <select name="source_type" id="drr-src-type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                            <?php foreach ($source_types as $sk => $sl): ?>
                                <option value="<?= esc($sk) ?>"><?= esc($sl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Source Codes (pisah koma)</label>
                        <input type="text" name="source_codes" id="drr-src-codes" placeholder="ROOM_TRANSIENT,ROOM_CHARGE_TRANSIENT"
                               class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-mono uppercase">
                    </div>
                </div>
                <div class="space-y-2">
                    <div>
                        <div class="text-[10px] font-bold text-indigo-700 mb-1"><?= ld('App.drr_pick_coa_hint') ?></div>
                        <div class="flex flex-wrap gap-1 max-h-24 overflow-y-auto p-1.5 bg-white rounded-lg border border-indigo-200">
                            <?php foreach ($coas ?? [] as $c): ?>
                                <button type="button" onclick="appendDrrSourceCode('<?= esc($c['code'], 'js') ?>', 'COA_ACCOUNT')"
                                        class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-800 font-mono text-[10px] hover:bg-indigo-100"
                                        title="<?= esc($c['name'] . ' (' . $c['category'] . ')') ?>">
                                    <b><?= esc($c['code']) ?></b> <?= esc($c['name']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if (! empty($extra_charges)): ?>
                    <div>
                        <div class="text-[10px] font-bold text-emerald-700 mb-1"><?= ld('App.drr_pick_item_charge_hint') ?></div>
                        <div class="flex flex-wrap gap-1 max-h-24 overflow-y-auto p-1.5 bg-white rounded-lg border border-emerald-200">
                            <?php foreach ($extra_charges as $ec): ?>
                                <button type="button" onclick="appendDrrSourceCode('<?= esc($ec['code'], 'js') ?>', 'EXTRA_CHARGE')"
                                        class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 font-mono text-[10px] hover:bg-emerald-100"
                                        title="<?= esc($ec['name'] . (! empty($ec['coa_code']) ? ' — COA ' . $ec['coa_code'] : '')) ?>">
                                    <b><?= esc($ec['code']) ?></b> <?= esc($ec['name']) ?><?= ! empty($ec['coa_code']) ? ' [' . esc($ec['coa_code']) . ']' : '' ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div>
                        <div class="text-[10px] font-bold text-slate-500 mb-1">Transaction Types / Payment Types / Dept:</div>
                        <div class="flex flex-wrap gap-1 max-h-20 overflow-y-auto p-1.5 bg-white rounded-lg border border-slate-200">
                            <button type="button" onclick="appendDrrSourceCode('ROOM_CHARGE_TRANSIENT', 'FOLIO_DEBIT')" class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-mono text-[10px] hover:bg-blue-100">ROOM_CHARGE_TRANSIENT</button>
                            <button type="button" onclick="appendDrrSourceCode('ROOM_CHARGE_GROUP', 'FOLIO_DEBIT')" class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-mono text-[10px] hover:bg-blue-100">ROOM_CHARGE_GROUP</button>
                            <?php foreach ($tx_types as $tt): ?>
                                <button type="button" onclick="appendDrrSourceCode('<?= esc($tt['code'], 'js') ?>', '<?= ($tt['type'] ?? 'DEBIT') === 'CREDIT' ? 'FOLIO_CREDIT' : 'FOLIO_DEBIT' ?>')"
                                        class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10px] hover:bg-sky-100 hover:text-sky-800"
                                        title="<?= esc($tt['name']) ?>">
                                    <?= esc($tt['code']) ?>
                                </button>
                            <?php endforeach; ?>
                            <?php foreach ($pay_types as $pt): ?>
                                <button type="button" onclick="appendDrrSourceCode('<?= esc($pt['code'], 'js') ?>', 'PAYMENT_TYPE')"
                                        class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 font-mono text-[10px] hover:bg-rose-100"
                                        title="Payment: <?= esc($pt['name']) ?>">
                                    PAY:<?= esc($pt['code']) ?>
                                </button>
                            <?php endforeach; ?>
                            <?php foreach (['ROOM', 'FB', 'OOD', 'MISC'] as $dept): ?>
                                <button type="button" onclick="appendDrrSourceCode('<?= $dept ?>')"
                                        class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 font-mono text-[10px] hover:bg-amber-100">
                                    DEPT:<?= $dept ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel B: Visual Formula Builder (for SUBTOTAL / FORMULA) -->
            <div id="drr-panel-formula" class="hidden p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <div class="font-extrabold text-emerald-900 text-[11px] uppercase tracking-wider flex items-center gap-1.5">
                        <i class="cil-functions"></i> <?= ld('App.drr_formula_panel_title') ?>
                    </div>
                    <button type="button" onclick="testDrrFormula()"
                            class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white font-bold text-[11px] hover:bg-emerald-700 flex items-center gap-1">
                        <i class="cil-media-play"></i> <?= ld('App.drr_test_formula') ?>
                    </button>
                </div>

                <div>
                    <textarea name="formula" id="drr-formula" rows="2" placeholder="Contoh: SUM(ROOM_TRANS, ROOM_GROUP) atau TOT_HOTEL_REV + TOT_LIAB"
                              class="w-full px-3 py-2 border border-emerald-300 rounded-xl bg-white font-mono text-xs font-bold text-emerald-950 focus:outline-none focus:ring-2 focus:ring-emerald-200"></textarea>
                    <div id="drr-formula-preview" class="hidden mt-1.5 px-3 py-1.5 rounded-lg bg-white border border-emerald-200 text-[11px] font-mono text-emerald-800 font-bold"></div>
                </div>

                <!-- Operator Buttons -->
                <div class="flex flex-wrap items-center gap-1">
                    <span class="text-[10px] font-bold text-slate-500 mr-1">Operator:</span>
                    <?php foreach (['SUM(', '+', '-', '*', '/', '(', ')', ',', ':'] as $op): ?>
                        <button type="button" onclick="insertFormulaToken('<?= esc($op, 'js') ?>')"
                                class="px-2 py-0.5 rounded bg-white border border-emerald-200 font-mono font-bold text-emerald-800 hover:bg-emerald-100">
                            <?= esc($op) ?>
                        </button>
                    <?php endforeach; ?>
                    <button type="button" onclick="document.getElementById('drr-formula').value=''"
                            class="px-2 py-0.5 rounded bg-rose-50 border border-rose-200 text-rose-700 font-bold text-[10px] ml-auto hover:bg-rose-100">
                        Clear
                    </button>
                </div>

                <!-- Clickable Existing Row Codes -->
                <div>
                    <div class="text-[10px] font-bold text-slate-500 mb-1">Klik kode baris DRR untuk disisipkan ke rumus:</div>
                    <div class="flex flex-wrap gap-1 max-h-28 overflow-y-auto p-1.5 bg-white rounded-lg border border-emerald-200/80">
                        <?php foreach ($all_items as $ai): if ($ai['row_type'] === 'HEADER') continue; ?>
                            <button type="button" onclick="insertFormulaToken('<?= esc($ai['code'], 'js') ?>')"
                                    class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 font-mono text-[10px] hover:bg-emerald-100 hover:text-emerald-900"
                                    title="<?= esc($ai['name']) ?>">
                                <?= esc($ai['code']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Panel C: Budget & Forecast + Display Options -->
            <div id="drr-panel-budget" class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Budget MTD</label>
                    <input type="number" step="0.01" name="budget_mtd" id="drr-bmtd" value="0" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Budget YTD</label>
                    <input type="number" step="0.01" name="budget_ytd" id="drr-bytd" value="0" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Forecast MTD</label>
                    <input type="number" step="0.01" name="forecast_mtd" id="drr-fmtd" value="0" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Forecast YTD</label>
                    <input type="number" step="0.01" name="forecast_ytd" id="drr-fytd" value="0" class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Highlight Baris</label>
                    <select name="highlight_color" id="drr-hl" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">Normal (Putih)</option>
                        <option value="slate">Abu-abu (Subtotal)</option>
                        <option value="blue">Biru Muda (Total Departemen)</option>
                        <option value="indigo">Indigo (Total Rev &amp; Liab)</option>
                        <option value="yellow">Kuning (Today Balance)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="drr-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
                <div class="pt-4">
                    <label class="flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer font-semibold text-slate-700">
                        <input type="checkbox" name="is_bold" id="drr-bold" value="1" class="w-4 h-4 rounded accent-pms-primary">
                        <span>Teks Tebal (Bold)</span>
                    </label>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-drr-item')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
function syncDrrTypePanels() {
    var t      = (document.getElementById('drr-type')?.value || 'LINE').toUpperCase();
    var pSrc   = document.getElementById('drr-panel-source');
    var pForm  = document.getElementById('drr-panel-formula');
    var pBud   = document.getElementById('drr-panel-budget');

    if (pSrc)  pSrc.classList.toggle('hidden', t !== 'LINE');
    if (pForm) pForm.classList.toggle('hidden', !(t === 'SUBTOTAL' || t === 'FORMULA'));
    if (pBud)  pBud.classList.toggle('hidden', t === 'HEADER');
}

function openDrrModal(item) {
    var form = document.getElementById('drr-form');
    if (!form) return;
    form.reset();
    var prevEl = document.getElementById('drr-formula-preview');
    if (prevEl) prevEl.classList.add('hidden');

    if (item && item.id) {
        form.action = '<?= base_url('reports/manager-daily/update') ?>/' + item.id;
        document.getElementById('drr-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.drr_edit_row'), 'js') ?>';
        document.getElementById('drr-code').value      = item.code || '';
        document.getElementById('drr-name').value      = item.name || '';
        document.getElementById('drr-section').value   = item.section || 'REVENUE';
        document.getElementById('drr-type').value      = item.row_type || 'LINE';
        document.getElementById('drr-order').value     = item.sort_order || 0;
        document.getElementById('drr-indent').value    = item.indent_level || 0;
        document.getElementById('drr-src-type').value  = item.source_type || 'NONE';
        document.getElementById('drr-src-codes').value = item.source_codes || '';
        document.getElementById('drr-formula').value   = item.formula || '';
        document.getElementById('drr-bmtd').value      = parseFloat(item.budget_mtd || 0);
        document.getElementById('drr-bytd').value      = parseFloat(item.budget_ytd || 0);
        document.getElementById('drr-fmtd').value      = parseFloat(item.forecast_mtd || 0);
        document.getElementById('drr-fytd').value      = parseFloat(item.forecast_ytd || 0);
        document.getElementById('drr-hl').value        = item.highlight_color || '';
        document.getElementById('drr-active').value    = parseInt(item.is_active) === 1 ? '1' : '0';
        document.getElementById('drr-bold').checked    = parseInt(item.is_bold || 0) === 1;
    } else {
        form.action = '<?= base_url('reports/manager-daily/store') ?>';
        document.getElementById('drr-modal-title').innerHTML = '<i class="cil-functions mr-1.5"></i><?= esc(ld('App.drr_add_row'), 'js') ?>';
        document.getElementById('drr-section').value   = 'REVENUE';
        document.getElementById('drr-type').value      = 'LINE';
        document.getElementById('drr-order').value     = <?= (count($all_items) + 1) * 10 ?>;
        document.getElementById('drr-indent').value    = 1;
        document.getElementById('drr-src-type').value  = 'COA_ACCOUNT';
        document.getElementById('drr-active').value    = '1';
        document.getElementById('drr-bold').checked    = false;
    }

    syncDrrTypePanels();
    pmsOpenModal('modal-drr-item');
}

function appendDrrSourceCode(code, suggestedSourceType) {
    var inp = document.getElementById('drr-src-codes');
    var sel = document.getElementById('drr-src-type');
    if (!inp) return;
    if (suggestedSourceType && sel && sel.value !== suggestedSourceType) {
        if (!inp.value.trim() || sel.value === 'NONE') {
            sel.value = suggestedSourceType;
        } else {
            sel.value = suggestedSourceType;
            inp.value = '';
        }
    }
    var cur = inp.value.split(',').map(function(s){ return s.trim().toUpperCase(); }).filter(Boolean);
    if (!cur.includes(code.toUpperCase())) {
        cur.push(code.toUpperCase());
    }
    inp.value = cur.join(',');
}

function insertFormulaToken(tok) {
    var ta = document.getElementById('drr-formula');
    if (!ta) return;
    var start = ta.selectionStart || ta.value.length;
    var end   = ta.selectionEnd || ta.value.length;
    var sep   = (start > 0 && ta.value[start - 1] !== ' ' && ta.value[start - 1] !== '(' && tok !== ')' && tok !== ',' && tok !== ':') ? ' ' : '';
    ta.value  = ta.value.slice(0, start) + sep + tok + ta.value.slice(end);
    ta.focus();
}

async function testDrrFormula() {
    var expr   = document.getElementById('drr-formula')?.value || '';
    var prevEl = document.getElementById('drr-formula-preview');
    if (!prevEl) return;

    var fd = new FormData();
    fd.append('<?= csrf_token() ?>', document.querySelector('#drr-form input[name="<?= csrf_token() ?>"]')?.value || '');
    fd.append('formula', expr);

    try {
        var resp = await fetch('<?= base_url('reports/manager-daily/test-formula') ?>', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        var data = await resp.json();
        if (data.status === 'success') {
            var fmt = function(n) { return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
            prevEl.textContent = 'Hasil Live -> Today: ' + fmt(data.today) + '  |  MTD: ' + fmt(data.mtd) + '  |  YTD: ' + fmt(data.ytd);
            prevEl.classList.remove('hidden');
        }
    } catch (e) {
        prevEl.textContent = 'Gagal menguji rumus.';
        prevEl.classList.remove('hidden');
    }
}

function filterDrrSetupRows(q) {
    var term = (q || '').trim().toLowerCase();
    document.querySelectorAll('#drr-setup-table tr.drr-setup-row').forEach(function(tr) {
        if (!term) {
            tr.classList.remove('hidden');
            return;
        }
        var hay = tr.getAttribute('data-search') || '';
        tr.classList.toggle('hidden', !hay.includes(term));
    });
}
</script>
<?= $this->endSection() ?>
