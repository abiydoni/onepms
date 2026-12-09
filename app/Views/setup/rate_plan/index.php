<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= ld('App.rate_plans_title') ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-layers mr-2"></i> <?= ld('App.rate_plans_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex items-center gap-2">
        <a href="<?= base_url('setup/room-rate') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-money"></i> <?= ld('App.room_rate_short') ?>
        </a>
        <a href="<?= base_url('setup/extra-charge') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-library-add"></i> <?= ld('App.extra_charge_short') ?>
        </a>
        <button type="button" onclick="openRatePlanModal()"
                class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.add_rate_plan') ?>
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

<div class="mb-4 bg-blue-50 border border-blue-200 text-blue-800 rounded-xl px-4 py-2.5 text-xs flex items-center gap-2">
    <i class="cil-info text-base text-blue-600"></i>
    <span><?= ld('App.breakdown_split_info') ?></span>
</div>

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-10">#</th>
                    <th class="py-2.5 px-3"><?= ld('App.code_and_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.breakdown_components') ?></th>
                    <th class="py-2.5 px-3 text-right w-36"><?= ld('App.breakdown_allocation') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-40"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($rate_plans)): ?>
                <tr>
                    <td colspan="6" class="text-center py-10 text-slate-400">
                        <i class="cil-layers text-3xl block mb-1"></i>
                        <?= ld('App.no_rate_plans') ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php $no = 1; ?>
                <?php foreach ($rate_plans as $plan): ?>
                <?php
                    $fixedTotal = 0;
                    $pctTotal   = 0;
                    foreach ($plan['breakdowns'] ?? [] as $b) {
                        if (! empty($b['is_percentage'])) {
                            $pctTotal += (float) $b['amount'];
                        } else {
                            $fixedTotal += (float) $b['amount'];
                        }
                    }
                ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($plan['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($plan['name']) ?></span>
                        </div>
                        <?php if (! empty($plan['description'])): ?>
                            <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($plan['description']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <?php if (empty($plan['breakdowns'])): ?>
                                <span class="text-[11px] text-slate-400 italic"><?= ld('App.no_breakdowns') ?></span>
                            <?php else: ?>
                                <?php foreach ($plan['breakdowns'] as $br): ?>
                                <span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-medium">
                                    <span><?= esc($br['transaction_name'] ?? 'Item') ?></span>
                                    <b class="text-pms-primary">
                                        <?= ! empty($br['is_percentage']) ? rtrim(rtrim(number_format((float) $br['amount'], 2), '0'), '.') . '%' : 'Rp ' . number_format((float) $br['amount'], 0, ',', '.') ?>
                                    </b>
                                    <form method="post" action="<?= base_url('setup/room/rates/breakdown/delete/' . $br['id']) ?>" class="inline-flex"
                                          onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_breakdown'), 'js') ?>', html: '<b><?= esc($br['transaction_name'] ?? '', 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="text-slate-400 hover:text-rose-600 leading-none" title="<?= esc(ld('App.delete')) ?>">
                                            <i class="cil-x"></i>
                                        </button>
                                    </form>
                                </span>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <button type="button" onclick="openBreakdownModal(<?= (int) $plan['id'] ?>, '<?= esc($plan['name'], 'js') ?>')"
                                    class="px-2 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 text-[10px] font-bold inline-flex items-center gap-1">
                                <i class="cil-plus"></i> <?= ld('App.add_breakdown') ?>
                            </button>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 text-right whitespace-nowrap font-bold text-slate-800">
                        <div>Rp <?= number_format($fixedTotal, 0, ',', '.') ?></div>
                        <?php if ($pctTotal > 0): ?>
                            <div class="text-[10px] text-indigo-600">+ <?= rtrim(rtrim(number_format($pctTotal, 2), '0'), '.') ?>%</div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold
                            <?= $plan['is_active'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?>">
                            <span class="w-1.5 h-1.5 rounded-full <?= $plan['is_active'] ? 'bg-emerald-500' : 'bg-slate-400' ?>"></span>
                            <?= $plan['is_active'] ? ld('App.active') : ld('App.inactive') ?>
                        </span>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <button type="button" onclick='openRatePlanModal(<?= htmlspecialchars(json_encode($plan), ENT_QUOTES, "UTF-8") ?>)'
                                    class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 hover:bg-blue-100 hover:text-blue-700 transition-colors"
                                    title="<?= esc(ld('App.edit')) ?>">
                                <i class="cil-pencil"></i>
                            </button>
                            <form method="post" action="<?= base_url('setup/room/rates/toggle/' . $plan['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_toggle_rate_plan'), 'js') ?>', html: '<b><?= esc($plan['name'], 'js') ?></b> &rarr; <b><?= esc($plan['is_active'] ? ld('App.inactive') : ld('App.active'), 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_change_status'), 'js') ?>', confirmColor: '<?= $plan['is_active'] ? '#f59e0b' : '#10b981' ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="px-2 py-1 rounded-lg bg-slate-100 text-slate-600 transition-colors <?= $plan['is_active'] ? 'hover:bg-amber-100 hover:text-amber-700' : 'hover:bg-emerald-100 hover:text-emerald-700' ?>"
                                        title="<?= esc($plan['is_active'] ? ld('App.deactivate') : ld('App.activate')) ?>">
                                    <i class="cil-<?= $plan['is_active'] ? 'ban' : 'check' ?>"></i>
                                </button>
                            </form>
                            <form method="post" action="<?= base_url('setup/room/rates/delete/' . $plan['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete_rate_plan'), 'js') ?>', html: '<b><?= esc($plan['code'] . ' — ' . $plan['name'], 'js') ?></b>', confirmText: '<?= esc(ld('App.yes_delete'), 'js') ?>', danger: true })">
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
<!-- Modal: Add / Edit Rate Plan -->
<div id="modal-rate-plan" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 id="rp-modal-title" class="font-bold text-slate-800 text-sm">
                <i class="cil-layers mr-1.5"></i><?= ld('App.add_rate_plan') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-rate-plan')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="rp-form" method="post" action="<?= base_url('setup/room/rates/store') ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="code" id="rp-code" required placeholder="BB"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono uppercase">
                </div>
                <div class="col-span-2">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.rate_plan_name') ?> <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" id="rp-name" required placeholder="Bed & Breakfast"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.status') ?></label>
                <select name="is_active" id="rp-active" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="1"><?= ld('App.active') ?></option>
                    <option value="0"><?= ld('App.inactive') ?></option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.description') ?></label>
                <textarea name="description" id="rp-desc" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-rate-plan')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-pms-primary text-white font-bold hover:opacity-90 flex items-center gap-1.5">
                    <i class="cil-check"></i> <?= ld('App.save') ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Add Breakdown Component -->
<div id="modal-breakdown" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm">
                <i class="cil-plus mr-1.5"></i><?= ld('App.add_breakdown') ?> — <span id="br-plan-name" class="text-pms-primary"></span>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-breakdown')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form id="br-form" method="post" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.transaction_types_short') ?> <span class="text-rose-500">*</span></label>
                <select name="transaction_type_id" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <?php foreach ($transaction_types ?? [] as $tt): ?>
                        <option value="<?= (int) $tt['id'] ?>"><?= esc($tt['code'] . ' — ' . $tt['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.amount') ?>*</label>
                    <input type="number" name="amount" required min="0" step="0.01" placeholder="125000"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.calc_type') ?></label>
                    <select name="is_percentage" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="0"><?= ld('App.fixed_amount') ?></option>
                        <option value="1"><?= ld('App.percentage') ?></option>
                    </select>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-breakdown')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold hover:bg-slate-200"><?= ld('App.cancel') ?></button>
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
function openRatePlanModal(p) {
    var form = document.getElementById('rp-form');
    if (!form) return;
    form.reset();

    if (p && p.id) {
        form.action = '<?= base_url('setup/room/rates/update') ?>/' + p.id;
        document.getElementById('rp-modal-title').innerHTML = '<i class="cil-pencil mr-1.5"></i><?= esc(ld('App.edit_rate_plan'), 'js') ?>';
        document.getElementById('rp-code').value   = p.code || '';
        document.getElementById('rp-name').value   = p.name || '';
        document.getElementById('rp-active').value = parseInt(p.is_active) === 1 ? '1' : '0';
        document.getElementById('rp-desc').value   = p.description || '';
    } else {
        form.action = '<?= base_url('setup/room/rates/store') ?>';
        document.getElementById('rp-modal-title').innerHTML = '<i class="cil-layers mr-1.5"></i><?= esc(ld('App.add_rate_plan'), 'js') ?>';
        document.getElementById('rp-active').value = '1';
    }

    pmsOpenModal('modal-rate-plan');
}

function openBreakdownModal(ratePlanId, planName) {
    var form = document.getElementById('br-form');
    if (!form) return;
    form.reset();
    form.action = '<?= base_url('setup/room/rates/breakdown/store') ?>/' + ratePlanId;
    var lbl = document.getElementById('br-plan-name');
    if (lbl) lbl.textContent = planName || '';
    pmsOpenModal('modal-breakdown');
}

(function() {
    ['modal-rate-plan', 'modal-breakdown'].forEach(function(id) {
        var m = document.getElementById(id);
        if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal(id); };
    });
})();
</script>
<?= $this->endSection() ?>
