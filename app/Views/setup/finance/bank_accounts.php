<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.bank_accounts_title') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-bank mr-2"></i> <?= ld('App.bank_accounts_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/finance/transaction-types') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-list-numbered"></i> <?= ld('App.transaction_types_short') ?>
        </a>
        <a href="<?= base_url('setup/finance/payment-types') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-credit-card"></i> <?= ld('App.payment_types_short') ?>
        </a>
        <button type="button" onclick="openBankModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_bank_account') ?>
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

<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-10">#</th>
                    <th class="py-2.5 px-3"><?= ld('App.bank_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.account_number') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.account_holder') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.coa_account') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-40"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($bank_accounts)): ?>
                <tr>
                    <td colspan="7" class="text-center py-10 text-slate-400">
                        <i class="cil-bank text-3xl block mb-1"></i>
                        <?= ld('App.no_bank_accounts') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($bank_accounts as $ba): ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($ba['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($ba['bank_name']) ?></span>
                            <?php if (! empty($ba['is_default'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold"><?= ld('App.default_badge') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-[10px] text-slate-400 mt-0.5">
                            <?= esc($ba['bank_branch'] ?: '—') ?>
                            <?php if (! empty($ba['branch_code'])): ?>
                                · <?= esc($ba['branch_code']) ?>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <div class="font-mono font-bold text-slate-800"><?= esc($ba['account_number']) ?></div>
                        <div class="text-[10px] text-slate-400">
                            <?= esc($ba['currency_code']) ?><?= ! empty($ba['swift_code']) ? ' · SWIFT: ' . esc($ba['swift_code']) : '' ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="font-semibold text-slate-700"><?= esc($ba['account_holder']) ?></div>
                        <?php if (! empty($ba['show_on_invoice'])): ?>
                            <span class="inline-block mt-0.5 px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[9px] font-bold"><?= ld('App.invoice_visible_badge') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-slate-600">
                        <?php if (! empty($ba['coa_code'])): ?>
                            <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold"><?= esc($ba['coa_code']) ?></code>
                            <div class="text-[10px] text-slate-400"><?= esc($ba['coa_name']) ?></div>
                        <?php else: ?>
                            <span class="text-slate-400">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $ba['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $ba['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $ba['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <?php if (empty($ba['is_default'])): ?>
                            <form method="post" action="<?= base_url('setup/finance/bank-accounts/set-default/' . $ba['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_default_bank'), 'js') ?>', html: '<b><?= esc($ba['bank_name'] . ' (' . $ba['account_number'] . ')', 'js') ?></b>', icon: 'question', confirmText: '<?= esc(ld('App.yes_set_default'), 'js') ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-amber-100 hover:text-amber-700 transition-colors"
                                        title="<?= esc(ld('App.set_default_bank')) ?>">
                                    <i class="cil-star"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                            <button type="button" onclick='openBankModal(<?= htmlspecialchars(json_encode($ba), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/finance/bank-accounts/toggle/' . $ba['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_bank'), 'js') ?>', html: '<b><?= esc($ba['bank_name'], 'js') ?></b> &rarr; <b><?= esc($ba['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $ba['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $ba['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($ba['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $ba['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/finance/bank-accounts/delete/' . $ba['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_bank'), 'js') ?>', html: '<b><?= esc($ba['bank_name'] . ' — ' . $ba['account_number'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Bank Account -->
<div id="modal-bank" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="ba-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-bank mr-1.5"></i><?= ld('App.add_bank_account') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-bank')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="ba-form" method="post" action="<?= base_url('setup/finance/bank-accounts/store') ?>" class="p-5 overflow-y-auto space-y-3.5 text-xs">
            <?= csrf_field() ?>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="ba-code" required maxlength="30" placeholder="BANK-BRI"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.bank_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="bank_name" id="ba-bank" required placeholder="Bank Central Asia (BCA)"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.account_number') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="account_number" id="ba-num" required placeholder="123-456-7890"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.account_holder') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="account_holder" id="ba-holder" required placeholder="PT OnePMS Hospitality"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.bank_branch') ?></label>
                    <input type="text" name="bank_branch" id="ba-bbranch" placeholder="KCU Sudirman"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.currency') ?></label>
                    <input type="text" name="currency_code" id="ba-curr" value="IDR" maxlength="10"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.swift_code') ?></label>
                    <input type="text" name="swift_code" id="ba-swift" placeholder="CENAIDJA"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_account') ?></label>
                    <select name="coa_id" id="ba-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.no_coa_mapping') ?></option>
                        <?php foreach ($coa_list ?? [] as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= esc($c['code'] . ' — ' . $c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.branch') ?></label>
                    <select name="branch_id" id="ba-branch" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= ld('App.all_branches') ?></option>
                        <?php foreach ($branches ?? [] as $b): ?>
                            <option value="<?= (int) $b['id'] ?>"><?= esc($b['code'] . ' — ' . $b['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                    <select name="is_active" id="ba-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="1"><?= ld('App.active') ?></option>
                        <option value="0"><?= ld('App.inactive') ?></option>
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap gap-4 p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                <label class="flex items-center gap-2 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="show_on_invoice" id="ba-inv" value="1" class="w-4 h-4 rounded accent-pms-primary">
                    <span><?= ld('App.show_on_invoice_label') ?></span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer font-semibold text-slate-700">
                    <input type="checkbox" name="is_default" id="ba-def" value="1" class="w-4 h-4 rounded accent-amber-600">
                    <span><?= ld('App.set_default_bank') ?></span>
                </label>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <textarea name="notes" id="ba-notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-bank')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
function openBankModal(ba) {
    var form = document.getElementById('ba-form');
    if (!form) return;
    form.reset();

    if (ba && ba.id) {
        form.action = '<?= base_url('setup/finance/bank-accounts/update') ?>/' + ba.id;
        document.getElementById('ba-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_bank_account'), 'js') ?>';
        document.getElementById('ba-code').value    = ba.code || '';
        document.getElementById('ba-bank').value    = ba.bank_name || '';
        document.getElementById('ba-num').value     = ba.account_number || '';
        document.getElementById('ba-holder').value  = ba.account_holder || '';
        document.getElementById('ba-bbranch').value = ba.bank_branch || '';
        document.getElementById('ba-curr').value    = ba.currency_code || 'IDR';
        document.getElementById('ba-swift').value   = ba.swift_code || '';
        document.getElementById('ba-coa').value     = ba.coa_id || '';
        document.getElementById('ba-branch').value  = ba.branch_id || '';
        document.getElementById('ba-active').value  = parseInt(ba.is_active) === 1 ? '1' : '0';
        document.getElementById('ba-inv').checked   = parseInt(ba.show_on_invoice || 0) === 1;
        document.getElementById('ba-def').checked   = parseInt(ba.is_default || 0) === 1;
        document.getElementById('ba-notes').value   = ba.notes || '';
    } else {
        form.action = '<?= base_url('setup/finance/bank-accounts/store') ?>';
        document.getElementById('ba-modal-title').innerHTML = '<i class="cil-bank mr-1.5"></i><?= esc(ld('App.add_bank_account'), 'js') ?>';
        document.getElementById('ba-curr').value    = 'IDR';
        document.getElementById('ba-active').value  = '1';
        document.getElementById('ba-inv').checked   = true;
        document.getElementById('ba-def').checked   = false;
    }

    pmsOpenModal('modal-bank');
}

(function() {
    var m = document.getElementById('modal-bank');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-bank'); };
})();
</script>
<?= $this->endSection() ?>
