<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.transaction_types_title') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-list-numbered mr-2"></i> <?= ld('App.transaction_types_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('accounting/coa-list') ?>"
           class="bg-white border border-indigo-200 text-indigo-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-indigo-50 flex items-center gap-1.5">
            <i class="cil-book"></i> <?= ld('App.coa_master_short') ?>
        </a>
        <a href="<?= base_url('setup/finance/payment-types') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-credit-card"></i> <?= ld('App.payment_types_short') ?>
        </a>
        <a href="<?= base_url('setup/finance/bank-accounts') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-bank"></i> <?= ld('App.bank_accounts_short') ?>
        </a>
        <button type="button" onclick="openTxTypeModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_tx_type') ?>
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

<!-- Auto-Journal Rule Banner -->
<div class="mb-3 bg-blue-50/80 border border-blue-200 text-blue-900 rounded-xl px-4 py-2.5 text-xs flex items-start gap-2.5">
    <i class="cil-info text-base mt-0.5 text-blue-600"></i>
    <div class="leading-relaxed">
        <strong><?= ld('App.tx_auto_journal_rule_title') ?>:</strong>
        <?= ld('App.tx_auto_journal_rule_desc') ?>
    </div>
</div>

<!-- Filter Pills -->
<div class="mb-3 flex flex-wrap items-center gap-2">
    <a href="<?= base_url('setup/finance/transaction-types') ?>"
       class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors <?= ($active_type ?? '') === '' ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <?= ld('App.all_tx_directions') ?>
    </a>
    <a href="<?= base_url('setup/finance/transaction-types?type=DEBIT') ?>"
       class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors <?= ($active_type ?? '') === 'DEBIT' ? 'bg-rose-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        DEBIT (Charge)
    </a>
    <a href="<?= base_url('setup/finance/transaction-types?type=CREDIT') ?>"
       class="px-3 py-1.5 rounded-xl text-xs font-bold transition-colors <?= ($active_type ?? '') === 'CREDIT' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        CREDIT (Payment / Allowance)
    </a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-10">#</th>
                    <th class="py-2.5 px-3 w-32"><?= ld('App.code') ?></th>
                    <th class="py-2.5 px-3 min-w-[180px]"><?= ld('App.tx_type_name') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.type') ?></th>
                    <th class="py-2.5 px-3 min-w-[210px]"><?= ld('App.tx_coa_debit') ?></th>
                    <th class="py-2.5 px-3 min-w-[210px]"><?= ld('App.tx_coa_credit') ?></th>
                    <th class="py-2.5 px-3 text-right w-24"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($types)): ?>
                <tr>
                    <td colspan="7" class="text-center py-10 text-slate-400">
                        <i class="cil-list-numbered text-3xl block mb-1"></i>
                        <?= ld('App.no_tx_types') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($types as $t):
                    $isPayment = strtoupper((string) ($t['code'] ?? '')) === 'PAYMENT';
                    $drName    = \App\Models\COAModel::localizedName($t, 'debit_coa_');
                    $crName    = \App\Models\COAModel::localizedName($t, 'credit_coa_');
                ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-800 font-mono font-bold text-[10.5px]"><?= esc($t['code']) ?></span>
                    </td>
                    <td class="py-2.5 px-3 font-bold text-slate-800"><?= esc($t['name']) ?></td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold <?= $t['type'] === 'DEBIT' ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' ?>">
                            <?= esc($t['type']) ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if (! empty($t['debit_coa_code'])): ?>
                            <div class="flex items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 font-mono text-[9.5px] font-extrabold">DR</span>
                                <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 text-[10.5px] font-bold"><?= esc($t['debit_coa_code']) ?></code>
                                <span class="text-slate-700 truncate max-w-[180px]" title="<?= esc($drName) ?>"><?= esc($drName) ?></span>
                            </div>
                        <?php elseif ($isPayment): ?>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-amber-50 text-amber-800 text-[10px] font-semibold">
                                <i class="cil-credit-card"></i> <?= ld('App.tx_auto_payment_coa') ?>
                            </span>
                        <?php else: ?>
                            <span class="text-slate-400">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if (! empty($t['credit_coa_code'])): ?>
                            <div class="flex items-center gap-1.5">
                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono text-[9.5px] font-extrabold">CR</span>
                                <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 text-[10.5px] font-bold"><?= esc($t['credit_coa_code']) ?></code>
                                <span class="text-slate-700 truncate max-w-[180px]" title="<?= esc($crName) ?>"><?= esc($crName) ?></span>
                            </div>
                            <?php if ($isPayment): ?>
                                <div class="text-[10px] text-indigo-600 mt-0.5 font-medium"><?= ld('App.tx_payment_reserved_note') ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-slate-400">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openTxTypeModal(<?= htmlspecialchars(json_encode($t), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/finance/transaction-types/delete/' . $t['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_tx_type'), 'js') ?>', html: '<b><?= esc($t['code'] . ' — ' . $t['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Transaction Type with Debit & Credit COA Mapping -->
<div id="modal-tx-type" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="tt-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-list-numbered mr-1.5"></i><?= ld('App.add_tx_type') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-tx-type')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="tt-form" method="post" action="<?= base_url('setup/finance/transaction-types/store') ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="tt-code" required placeholder="ROOM_CHARGE"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase font-bold">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.tx_type_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="tt-name" required placeholder="Room Charge"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.tx_direction') ?> <span class="text-rose-500">*</span></label>
                <select name="type" id="tt-type" required onchange="syncTxTypeDefaultCoa()" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
                    <option value="DEBIT"><?= ld('App.tx_debit_label') ?></option>
                    <option value="CREDIT"><?= ld('App.tx_credit_label') ?></option>
                </select>
            </div>

            <!-- Double-Entry Journal COA Pair -->
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <div class="font-extrabold text-slate-700 text-[11px] uppercase tracking-wider flex items-center gap-1.5">
                    <i class="cil-swap-horizontal text-pms-primary"></i> <?= ld('App.tx_journal_pair_title') ?>
                </div>
                <div>
                    <label class="block font-bold text-sky-800 mb-1"><?= ld('App.tx_coa_debit') ?></label>
                    <select name="debit_coa_id" id="tt-debit-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.tx_coa_auto_opt') ?></option>
                        <?php foreach ($coa_list ?? [] as $c): ?>
                            <option value="<?= (int) $c['id'] ?>">
                                [<?= esc($c['code']) ?>] <?= esc(\App\Models\COAModel::localizedName($c)) ?> (<?= esc($c['category']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-emerald-800 mb-1"><?= ld('App.tx_coa_credit') ?></label>
                    <select name="credit_coa_id" id="tt-credit-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.tx_coa_auto_opt') ?></option>
                        <?php foreach ($coa_list ?? [] as $c): ?>
                            <option value="<?= (int) $c['id'] ?>">
                                [<?= esc($c['code']) ?>] <?= esc(\App\Models\COAModel::localizedName($c)) ?> (<?= esc($c['category']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <p class="text-[10.5px] text-slate-500 leading-relaxed">
                    <?= ld('App.tx_journal_override_hint') ?>
                </p>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-tx-type')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
var pmsArGuestCoaId = '<?= (int) ($ar_guest_coa_id ?? 0) ?>';

function syncTxTypeDefaultCoa() {
    var dir = document.getElementById('tt-type')?.value || 'DEBIT';
    var dr  = document.getElementById('tt-debit-coa');
    var cr  = document.getElementById('tt-credit-coa');
    if (!dr || !cr || !pmsArGuestCoaId || pmsArGuestCoaId === '0') return;

    if (dir === 'DEBIT' && !dr.value) {
        dr.value = pmsArGuestCoaId;
    } else if (dir === 'CREDIT' && !cr.value) {
        cr.value = pmsArGuestCoaId;
    }
}

function openTxTypeModal(t) {
    var form = document.getElementById('tt-form');
    if (!form) return;
    form.reset();

    if (t && t.id) {
        form.action = '<?= base_url('setup/finance/transaction-types/update') ?>/' + t.id;
        document.getElementById('tt-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_tx_type'), 'js') ?>';
        document.getElementById('tt-code').value       = t.code || '';
        document.getElementById('tt-type').value       = t.type || 'DEBIT';
        document.getElementById('tt-name').value       = t.name || '';
        document.getElementById('tt-debit-coa').value  = t.debit_coa_id || '';
        document.getElementById('tt-credit-coa').value = t.credit_coa_id || '';
    } else {
        form.action = '<?= base_url('setup/finance/transaction-types/store') ?>';
        document.getElementById('tt-modal-title').innerHTML = '<i class="cil-list-numbered mr-1.5"></i><?= esc(ld('App.add_tx_type'), 'js') ?>';
        document.getElementById('tt-type').value = 'DEBIT';
        syncTxTypeDefaultCoa();
    }

    pmsOpenModal('modal-tx-type');
}

(function() {
    var m = document.getElementById('modal-tx-type');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-tx-type'); };
})();
</script>
<?= $this->endSection() ?>
