<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-chart mr-2"></i><?= ld('App.hk_par_stock_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= base_url('housekeeping/linen-stock') ?>"
   class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
    <i class="cil-layers"></i> <?= ld('App.hk_linen_stock_title') ?>
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
    <i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span>
</div>
<?php endif; ?>

<!-- Par Summary KPI -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase flex items-center justify-between">
            <span><?= ld('App.hk_active_rooms_basis') ?></span>
            <a href="<?= base_url('setup/room-master') ?>" class="text-[10px] text-pms-primary hover:underline">Setup &rarr;</a>
        </div>
        <div class="text-2xl font-black text-slate-800 mt-1"><?= (int) $total_rooms ?> <span class="text-xs font-semibold text-slate-400"><?= ld('App.room_short') ?></span></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_par_below_items') ?></div>
        <div class="text-2xl font-black <?= (int) ($summary['below_par_items'] ?? 0) > 0 ? 'text-rose-600' : 'text-emerald-600' ?> mt-1"><?= (int) ($summary['below_par_items'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_par_total_shortage') ?></div>
        <div class="text-2xl font-black text-amber-600 mt-1"><?= number_format((int) ($summary['total_shortage'] ?? 0)) ?> pcs</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_par_est_purchase') ?></div>
        <div class="text-xl font-black text-pms-primary mt-1">Rp <?= number_format((float) ($summary['est_cost'] ?? 0), 0, ',', '.') ?></div>
    </div>
</div>

<!-- Par Stock Planning Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3"><?= ld('App.hk_item_name') ?></th>
                    <th class="py-2.5 px-3 text-right">1 Par (<?= (int) $total_rooms ?> Rm)</th>
                    <th class="py-2.5 px-3 text-right">Target Par</th>
                    <th class="py-2.5 px-3 text-right">Required Qty</th>
                    <th class="py-2.5 px-3 text-right">Active Stock</th>
                    <th class="py-2.5 px-3 text-right">Actual Par</th>
                    <th class="py-2.5 px-3 w-36">Coverage</th>
                    <th class="py-2.5 px-3 text-right">Shortage / Est. Cost</th>
                    <th class="py-2.5 px-3 text-right w-24"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($rows)): ?>
                    <tr><td colspan="9" class="text-center py-10 text-slate-400"><?= ld('App.hk_no_linen_items') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                    <?php
                        $cov = (float) $r['coverage'];
                        $barCls = $cov >= 100 ? 'bg-emerald-500' : ($cov >= 70 ? 'bg-amber-500' : 'bg-rose-500');
                    ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3">
                            <div class="font-bold text-slate-800"><?= esc($r['name']) ?></div>
                            <div class="text-[10px] text-slate-400 font-mono"><?= esc($r['code']) ?> • <?= esc($r['par_per_room']) ?>/rm</div>
                        </td>
                        <td class="py-2.5 px-3 text-right font-mono text-slate-600"><?= number_format((int) $r['one_par_qty']) ?></td>
                        <td class="py-2.5 px-3 text-right font-bold text-slate-800"><?= number_format((float) $r['target_par_level'], 1) ?> Par</td>
                        <td class="py-2.5 px-3 text-right font-black text-slate-800"><?= number_format((int) $r['req_qty']) ?></td>
                        <td class="py-2.5 px-3 text-right font-black text-pms-primary"><?= number_format((int) $r['active_qty']) ?></td>
                        <td class="py-2.5 px-3 text-right font-bold <?= $r['actual_par'] >= (float) $r['target_par_level'] ? 'text-emerald-600' : 'text-rose-600' ?>">
                            <?= number_format((float) $r['actual_par'], 2) ?> Par
                        </td>
                        <td class="py-2.5 px-3">
                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full <?= $barCls ?>" style="width: <?= $cov ?>%"></div>
                            </div>
                            <div class="text-[10px] font-bold text-slate-500 mt-0.5"><?= number_format($cov, 1) ?>%</div>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <?php if ((int) $r['shortage'] > 0): ?>
                                <div class="font-black text-rose-600">-<?= number_format((int) $r['shortage']) ?> <?= esc($r['unit']) ?></div>
                                <div class="text-[10px] font-mono text-slate-500">Rp <?= number_format((float) $r['est_cost'], 0, ',', '.') ?></div>
                            <?php else: ?>
                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold">OK</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3 text-right">
                            <button type="button" onclick='openParModal(<?= json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                                    class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 text-[10px] font-bold hover:bg-slate-50">
                                <?= ld('App.edit') ?>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit Par Target Modal -->
<div id="modal-par-edit" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="par-modal-title" class="font-black text-slate-800 text-sm">Edit Par Target</h3>
            <button type="button" onclick="pmsCloseModal('modal-par-edit')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-par-edit" method="post" action="" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Qty per Room (1 Par)</label>
                <input type="number" name="par_per_room" id="par-ppr" min="0.1" step="0.5" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Target Par Level (Standard Hotel: 3.0 – 4.0)</label>
                <input type="number" name="target_par_level" id="par-tpl" min="1" step="0.5" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_unit_cost') ?> (Rp)</label>
                <input type="number" name="unit_cost" id="par-cost" min="0" step="1000" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-par-edit')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function openParModal(r) {
    document.getElementById('par-modal-title').textContent = 'Edit Par — ' + r.name;
    document.getElementById('form-par-edit').action = '<?= base_url('housekeeping/linen-par-stock/update') ?>/' + r.id;
    document.getElementById('par-ppr').value = r.par_per_room || 1;
    document.getElementById('par-tpl').value = r.target_par_level || 3;
    document.getElementById('par-cost').value = r.unit_cost || 0;
    pmsOpenModal('modal-par-edit');
}
</script>

<?= $this->endSection() ?>
