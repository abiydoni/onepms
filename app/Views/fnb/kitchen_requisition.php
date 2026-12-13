<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-cart mr-2"></i><?= ld('App.fnb_req_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-req-add')" class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= ld('App.fnb_req_new') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span></div>
<?php endif; ?>

<!-- KPI Summary -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-amber-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-amber-600">Requested</div>
        <div class="text-2xl font-black text-amber-700 mt-0.5"><?= (int) $kpi['requested'] ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-blue-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-blue-600">Approved</div>
        <div class="text-2xl font-black text-blue-700 mt-0.5"><?= (int) $kpi['approved'] ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-emerald-600">Issued</div>
        <div class="text-2xl font-black text-emerald-700 mt-0.5"><?= (int) $kpi['issued'] ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-slate-500"><?= ld('App.fnb_req_issued_cost') ?></div>
        <div class="text-xl font-black text-slate-800 font-mono mt-0.5">Rp <?= number_format((float) $kpi['total_cost'], 0, ',', '.') ?></div>
    </div>
</div>

<!-- Filter Bar -->
<form method="get" class="bg-white rounded-2xl border border-slate-200/80 p-3.5 mb-4 flex flex-wrap items-center gap-3 text-xs shadow-sm">
    <select name="outlet_id" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
        <option value="0"><?= ld('App.all_outlets') ?></option>
        <?php foreach ($outlets as $o): ?>
            <option value="<?= (int) $o['id'] ?>" <?= (int) $outlet_filter === (int) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
        <option value=""><?= ld('App.all_statuses') ?></option>
        <?php foreach (['Requested', 'Approved', 'Issued', 'Rejected'] as $st): ?>
            <option value="<?= $st ?>" <?= $status_filter === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
    </select>
</form>

<!-- Requisition Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3">Req No / <?= ld('App.date') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_outlet') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_items') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.fnb_est_cost') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($requisitions)): ?>
                    <tr><td colspan="6" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($requisitions as $r): ?>
                        <?php
                            $rItems = $items_by_req[(int) $r['id']] ?? [];
                            $st     = (string) $r['status'];
                            $stCls  = match ($st) {
                                'Requested' => 'bg-amber-100 text-amber-800',
                                'Approved'  => 'bg-blue-100 text-blue-800',
                                'Issued'    => 'bg-emerald-100 text-emerald-800',
                                default     => 'bg-rose-100 text-rose-700',
                            };
                        ?>
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <div class="font-mono font-black text-slate-800"><?= esc($r['req_no']) ?></div>
                                <div class="text-[10px] text-slate-400"><?= date('d/m/Y', strtotime($r['req_date'])) ?> · <?= esc($r['requester_name'] ?: '-') ?></div>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <div class="font-bold text-slate-700"><?= esc($r['outlet_name'] ?: ld('App.all_outlets')) ?></div>
                                <?php if (! empty($r['notes'])): ?>
                                    <div class="text-[10px] text-slate-400 max-w-44 truncate"><?= esc($r['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="flex flex-wrap gap-1">
                                    <?php foreach ($rItems as $ri): ?>
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px]">
                                            <b><?= esc($ri['ingredient_name']) ?></b>: <?= rtrim(rtrim(number_format((float) $ri['qty_requested'], 2), '0'), '.') ?> <?= esc($ri['unit']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-black text-slate-800 whitespace-nowrap">
                                Rp <?= number_format((float) $r['total_cost'], 0, ',', '.') ?>
                            </td>
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $stCls ?>"><?= esc($st) ?></span>
                                <?php if (! empty($r['approver_name'])): ?>
                                    <div class="text-[10px] text-slate-400 mt-0.5">by <?= esc($r['approver_name']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <?php if ($st === 'Requested'): ?>
                                        <form method="post" action="<?= base_url('fnb/kitchen-requisition/status/' . (int) $r['id']) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="Approved">
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-blue-600 text-white font-bold text-[10px] hover:bg-blue-700">Approve</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (in_array($st, ['Requested', 'Approved'], true)): ?>
                                        <form method="post" action="<?= base_url('fnb/kitchen-requisition/status/' . (int) $r['id']) ?>" onsubmit="return confirm('<?= ld('App.fnb_req_confirm_issue') ?>')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="Issued">
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-emerald-600 text-white font-bold text-[10px] hover:bg-emerald-700"><?= ld('App.fnb_req_issue_stock') ?></button>
                                        </form>
                                        <form method="post" action="<?= base_url('fnb/kitchen-requisition/status/' . (int) $r['id']) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="status" value="Rejected">
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-rose-100 text-rose-700 font-bold text-[10px] hover:bg-rose-200">Reject</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($st !== 'Issued'): ?>
                                        <form method="post" action="<?= base_url('fnb/kitchen-requisition/delete/' . (int) $r['id']) ?>" onsubmit="return confirm('<?= ld('App.confirm_delete') ?>')">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="p-1.5 rounded-lg text-rose-500 hover:bg-rose-50"><i class="cil-trash"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- New Requisition Modal -->
<div id="modal-req-add" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.fnb_req_new') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-req-add')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('fnb/kitchen-requisition/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.date') ?> *</label>
                    <input type="date" name="req_date" value="<?= esc($business_date) ?>" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_outlet') ?></label>
                    <select name="outlet_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="0">— <?= ld('App.all_outlets') ?> —</option>
                        <?php foreach ($outlets as $o): ?>
                            <option value="<?= (int) $o['id'] ?>"><?= esc($o['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="font-bold text-slate-600"><?= ld('App.fnb_req_items_list') ?> *</label>
                    <button type="button" onclick="addReqRow()" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[11px]">
                        + <?= ld('App.add_row') ?>
                    </button>
                </div>
                <div id="req-rows" class="space-y-2 max-h-60 overflow-y-auto pr-1">
                    <div class="grid grid-cols-12 gap-2 items-center req-row">
                        <div class="col-span-6">
                            <select name="ingredient_id[]" required class="w-full px-2.5 py-2 border border-slate-200 rounded-xl bg-white">
                                <option value="">— <?= ld('App.fnb_select_ingredient') ?> —</option>
                                <?php foreach ($ingredients as $ing): ?>
                                    <option value="<?= (int) $ing['id'] ?>">
                                        <?= esc($ing['name']) ?> (<?= esc($ing['unit']) ?> · Stock: <?= number_format((float) $ing['current_stock'], 2) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-span-3">
                            <input type="number" step="0.1" min="0.1" name="qty_requested[]" placeholder="Qty" required class="w-full px-2.5 py-2 border border-slate-200 rounded-xl font-mono">
                        </div>
                        <div class="col-span-2">
                            <input type="text" name="item_notes[]" placeholder="<?= ld('App.notes') ?>" class="w-full px-2 py-2 border border-slate-200 rounded-xl">
                        </div>
                        <div class="col-span-1 text-right">
                            <button type="button" onclick="removeReqRow(this)" class="p-1.5 text-rose-500 hover:bg-rose-50 rounded-lg"><i class="cil-x"></i></button>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></textarea>
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-req-add')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function addReqRow() {
    const container = document.getElementById('req-rows');
    const first = container.querySelector('.req-row');
    if (!first) return;
    const clone = first.cloneNode(true);
    clone.querySelectorAll('input').forEach(i => i.value = '');
    clone.querySelectorAll('select').forEach(s => s.selectedIndex = 0);
    container.appendChild(clone);
}
function removeReqRow(btn) {
    const container = document.getElementById('req-rows');
    if (container.querySelectorAll('.req-row').length <= 1) return;
    btn.closest('.req-row').remove();
}
</script>

<?= $this->endSection() ?>
