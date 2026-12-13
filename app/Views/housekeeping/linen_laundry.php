<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-loop mr-2"></i><?= ld('App.hk_linen_laundry_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-laundry-batch')"
        class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= ld('App.hk_send_laundry_batch') ?>
</button>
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

<!-- KPI Strip -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_active_batches') ?></div>
        <div class="text-2xl font-black text-blue-600 mt-1"><?= (int) ($kpi['active_batches'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_linen_in_laundry') ?></div>
        <div class="text-2xl font-black text-pms-primary mt-1"><?= number_format((int) ($kpi['total_in_wash'] ?? 0)) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_linen_dirty') ?> (Queue)</div>
        <div class="text-2xl font-black text-amber-600 mt-1"><?= number_format((int) ($kpi['total_dirty'] ?? 0)) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_completed_batches') ?></div>
        <div class="text-2xl font-black text-emerald-600 mt-1"><?= (int) ($kpi['completed_cnt'] ?? 0) ?></div>
    </div>
</div>

<!-- Status Pills -->
<div class="mb-4 flex flex-wrap gap-2 text-xs">
    <?php foreach (['' => ld('App.all'), 'Sent' => 'Sent', 'Washing' => 'Washing', 'Partial' => 'Partial', 'Completed' => 'Completed'] as $sk => $sl): ?>
        <a href="<?= base_url('housekeeping/linen-laundry' . ($sk !== '' ? '?status=' . $sk : '')) ?>"
           class="px-3.5 py-1.5 rounded-xl font-bold <?= $status_filter === $sk ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
            <?= esc($sl) ?>
        </a>
    <?php endforeach; ?>
</div>

<!-- Batches Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3">Batch No</th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_laundry_vendor') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.period') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_batch_items') ?></th>
                    <th class="py-2.5 px-3 text-right">Sent / Ret / Dmg</th>
                    <th class="py-2.5 px-3 w-28"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-36"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($batches)): ?>
                    <tr><td colspan="7" class="text-center py-10 text-slate-400"><?= ld('App.hk_no_batches') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($batches as $b): ?>
                    <?php
                        $bItems = $items_by_batch[(int) $b['id']] ?? [];
                        $stCls = match ($b['status']) {
                            'Completed' => 'bg-emerald-100 text-emerald-700',
                            'Partial'   => 'bg-amber-100 text-amber-700',
                            default     => 'bg-blue-100 text-blue-700',
                        };
                    ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 font-mono font-black text-slate-800 whitespace-nowrap"><?= esc($b['batch_no']) ?></td>
                        <td class="py-2.5 px-3">
                            <div class="font-bold text-slate-800"><?= esc($b['vendor_name'] ?: 'In-House Laundry') ?></div>
                            <span class="text-[10px] text-slate-400 uppercase"><?= esc($b['laundry_type']) ?></span>
                        </td>
                        <td class="py-2.5 px-3 font-mono text-[11px] whitespace-nowrap">
                            <div>Sent: <?= date('d/m/Y', strtotime($b['sent_date'])) ?></div>
                            <?php if (! empty($b['returned_date'])): ?>
                                <div class="text-emerald-600">Ret: <?= date('d/m/Y', strtotime($b['returned_date'])) ?></div>
                            <?php elseif (! empty($b['expected_return_date'])): ?>
                                <div class="text-slate-400">Est: <?= date('d/m/Y', strtotime($b['expected_return_date'])) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3">
                            <div class="flex flex-wrap gap-1">
                                <?php foreach ($bItems as $bi): ?>
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-semibold">
                                        <?= esc($bi['linen_name']) ?>: <b><?= (int) $bi['qty_sent'] ?></b>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td class="py-2.5 px-3 text-right font-mono font-bold whitespace-nowrap">
                            <?= (int) $b['total_qty_sent'] ?> / <span class="text-emerald-600"><?= (int) $b['total_qty_returned'] ?></span> / <span class="text-rose-600"><?= (int) $b['total_qty_damaged'] ?></span>
                        </td>
                        <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $stCls ?>"><?= esc($b['status']) ?></span></td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <?php if ($b['status'] !== 'Completed'): ?>
                                <button type="button" onclick='openReceiveBatchModal(<?= (int) $b["id"] ?>, <?= json_encode($b["batch_no"]) ?>, <?= json_encode($bItems, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                        class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-bold hover:bg-emerald-700">
                                    <i class="cil-check mr-1"></i><?= ld('App.hk_receive_return_btn') ?>
                                </button>
                            <?php else: ?>
                                <span class="text-slate-400 text-[11px]">Completed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Send New Laundry Batch Modal -->
<div id="modal-laundry-batch" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.hk_send_laundry_batch') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-laundry-batch')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('housekeeping/linen-laundry/store') ?>" class="p-5 space-y-3 text-xs overflow-y-auto">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.type') ?></label>
                    <select name="laundry_type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="in_house">In-House Laundry</option>
                        <option value="vendor">External Vendor</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_laundry_vendor') ?></label>
                    <input type="text" name="vendor_name" list="hk-vendor-list" placeholder="In-House / Vendor" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                    <datalist id="hk-vendor-list">
                        <?php foreach ($vendors ?? [] as $vn): ?>
                            <option value="<?= esc($vn) ?>">
                        <?php endforeach; ?>
                    </datalist>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_sent_date') ?></label>
                    <input type="date" name="sent_date" value="<?= esc($business_date ?? date('Y-m-d')) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_est_return') ?></label>
                    <input type="date" name="expected_return_date" value="<?= date('Y-m-d', strtotime(($business_date ?? date('Y-m-d')) . ' +1 day')) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold text-slate-500 uppercase">
                            <th class="py-2 px-3"><?= ld('App.hk_item_name') ?></th>
                            <th class="py-2 px-3 text-right"><?= ld('App.hk_linen_dirty') ?></th>
                            <th class="py-2 px-3 text-right w-28"><?= ld('App.hk_qty_to_send') ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($linen_items as $li): ?>
                        <tr>
                            <td class="py-1.5 px-3 font-semibold text-slate-700"><?= esc($li['name']) ?> <span class="text-[10px] text-slate-400">(<?= esc($li['code']) ?>)</span></td>
                            <td class="py-1.5 px-3 text-right font-bold text-amber-700"><?= (int) $li['qty_dirty'] ?></td>
                            <td class="py-1.5 px-3 text-right">
                                <input type="number" name="qty_send[<?= (int) $li['id'] ?>]" value="<?= (int) $li['qty_dirty'] > 0 ? (int) $li['qty_dirty'] : 0 ?>" min="0"
                                       class="w-20 px-2 py-1 border border-slate-200 rounded-lg text-right font-bold">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_laundry_cost') ?> (Rp)</label>
                    <input type="number" name="laundry_cost" value="0" min="0" step="1000" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                    <input type="text" name="notes" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-laundry-batch')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.hk_send_laundry_batch') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Receive Return Modal -->
<div id="modal-laundry-receive" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="rcv-batch-title" class="font-black text-slate-800 text-sm"><?= ld('App.hk_receive_return_btn') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-laundry-receive')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-laundry-receive" method="post" action="" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold text-slate-500 uppercase">
                            <th class="py-2 px-3"><?= ld('App.hk_item_name') ?></th>
                            <th class="py-2 px-3 text-right">Pending</th>
                            <th class="py-2 px-3 text-right w-24">Clean Ret</th>
                            <th class="py-2 px-3 text-right w-24">Damaged</th>
                        </tr>
                    </thead>
                    <tbody id="rcv-batch-tbody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-laundry-receive')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700"><?= ld('App.hk_confirm_receive') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function openReceiveBatchModal(batchId, batchNo, items) {
    document.getElementById('rcv-batch-title').textContent = '<?= esc(ld('App.hk_receive_return_btn'), 'js') ?> — ' + batchNo;
    document.getElementById('form-laundry-receive').action = '<?= base_url('housekeeping/linen-laundry/receive') ?>/' + batchId;
    const tb = document.getElementById('rcv-batch-tbody');
    tb.innerHTML = '';
    (items || []).forEach(it => {
        const remain = Math.max(0, parseInt(it.qty_sent || 0, 10) - parseInt(it.qty_returned || 0, 10) - parseInt(it.qty_damaged || 0, 10));
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td class="py-2 px-3 font-semibold text-slate-700">${it.linen_name || ''}</td>
            <td class="py-2 px-3 text-right font-bold text-slate-600">${remain}</td>
            <td class="py-2 px-3 text-right"><input type="number" name="qty_returned[${it.id}]" value="${remain}" min="0" max="${remain}" class="w-20 px-2 py-1 border border-slate-200 rounded-lg text-right font-bold text-emerald-700"></td>
            <td class="py-2 px-3 text-right"><input type="number" name="qty_damaged[${it.id}]" value="0" min="0" max="${remain}" class="w-20 px-2 py-1 border border-slate-200 rounded-lg text-right font-bold text-rose-600"></td>
        `;
        tb.appendChild(tr);
    });
    pmsOpenModal('modal-laundry-receive');
}
</script>

<?= $this->endSection() ?>
