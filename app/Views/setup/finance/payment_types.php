<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.payment_types_title') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-credit-card mr-2"></i> <?= ld('App.payment_types_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/finance/transaction-types') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-list-numbered"></i> <?= ld('App.transaction_types_short') ?>
        </a>
        <a href="<?= base_url('setup/finance/bank-accounts') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-bank"></i> <?= ld('App.bank_accounts_short') ?>
        </a>
        <button type="button" onclick="openPayTypeModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_payment_type') ?>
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
                    <th class="py-2.5 px-3 w-32"><?= ld('App.code') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.payment_type_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.coa_account') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($payment_types)): ?>
                <tr>
                    <td colspan="6" class="text-center py-10 text-slate-400">
                        <i class="cil-credit-card text-3xl block mb-1"></i>
                        <?= ld('App.no_payment_types') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($payment_types as $pt): ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($pt['code']) ?></span>
                    </td>
                    <td class="py-2.5 px-3 font-bold text-slate-800"><?= esc($pt['name']) ?></td>
                    <td class="py-2.5 px-3 text-slate-600">
                        <?php if (! empty($pt['coa_code'])): ?>
                            <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold"><?= esc($pt['coa_code']) ?></code>
                            <span class="ml-1"><?= esc($pt['coa_name']) ?></span>
                        <?php else: ?>
                            <span class="text-slate-400">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $pt['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $pt['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $pt['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openPayTypeModal(<?= htmlspecialchars(json_encode($pt), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/finance/payment-types/toggle/' . $pt['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_payment_type'), 'js') ?>', html: '<b><?= esc($pt['name'], 'js') ?></b> &rarr; <b><?= esc($pt['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $pt['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $pt['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($pt['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $pt['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/finance/payment-types/delete/' . $pt['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_payment_type'), 'js') ?>', html: '<b><?= esc($pt['code'] . ' — ' . $pt['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Payment Type -->
<div id="modal-pay-type" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="pt-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-credit-card mr-1.5"></i><?= ld('App.add_payment_type') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-pay-type')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="pt-form" method="post" action="<?= base_url('setup/finance/payment-types/store') ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="pt-code" required placeholder="QRIS"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.payment_type_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="pt-name" required placeholder="QRIS Dynamic"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.coa_mapping_opt') ?></label>
                <select name="coa_id" id="pt-coa" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value=""><?= ld('App.no_coa_mapping') ?></option>
                    <?php foreach ($coa_list ?? [] as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= esc($c['code'] . ' — ' . $c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                <select name="is_active" id="pt-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="1"><?= ld('App.active') ?></option>
                    <option value="0"><?= ld('App.inactive') ?></option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-pay-type')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
function openPayTypeModal(pt) {
    var form = document.getElementById('pt-form');
    if (!form) return;
    form.reset();

    if (pt && pt.id) {
        form.action = '<?= base_url('setup/finance/payment-types/update') ?>/' + pt.id;
        document.getElementById('pt-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_payment_type'), 'js') ?>';
        document.getElementById('pt-code').value   = pt.code || '';
        document.getElementById('pt-name').value   = pt.name || '';
        document.getElementById('pt-coa').value    = pt.coa_id || '';
        document.getElementById('pt-active').value = parseInt(pt.is_active) === 1 ? '1' : '0';
    } else {
        form.action = '<?= base_url('setup/finance/payment-types/store') ?>';
        document.getElementById('pt-modal-title').innerHTML = '<i class="cil-credit-card mr-1.5"></i><?= esc(ld('App.add_payment_type'), 'js') ?>';
        document.getElementById('pt-active').value = '1';
    }

    pmsOpenModal('modal-pay-type');
}

(function() {
    var m = document.getElementById('modal-pay-type');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-pay-type'); };
})();
</script>
<?= $this->endSection() ?>
