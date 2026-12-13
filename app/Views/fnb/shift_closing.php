<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-lock-locked mr-2"></i><?= ld('App.fnb_shift_closing_title') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>

<!-- Outlet & Date Selector -->
<form method="get" action="<?= base_url('fnb/shift-closing') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 mb-4 flex flex-wrap items-center gap-2 text-xs">
    <select name="outlet_id" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-bold">
        <?php foreach ($outlets as $o): ?>
            <option value="<?= (int) $o['id'] ?>" <?= (int) $selected_outlet_id === (int) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" name="date" value="<?= esc($selected_date) ?>" onchange="this.form.submit()" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-mono">
    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-pms-primary text-white font-bold"><?= ld('App.filter') ?></button>
</form>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-4 mb-5">
    <!-- Left: Live Sales Summary & Close Form (5 cols) -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 font-black text-slate-700 text-xs uppercase tracking-wider">
            Live Outlet Summary — <?= date('d/m/Y', strtotime($selected_date)) ?>
        </div>
        <form method="post" action="<?= base_url('fnb/shift-closing/store') ?>" class="p-4 space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="outlet_id" value="<?= (int) $selected_outlet_id ?>">
            <input type="hidden" name="business_date" value="<?= esc($selected_date) ?>">
            <?php foreach (['orders_count','total_food','total_beverage','total_other','total_discount','total_service','total_tax','grand_total','cash_expected','card_total','room_charge_total'] as $fk): ?>
                <input type="hidden" name="<?= $fk ?>" value="<?= esc($summary[$fk] ?? 0) ?>">
            <?php endforeach; ?>

            <div class="bg-slate-50 rounded-xl p-3 space-y-1.5 border border-slate-200 font-mono">
                <div class="flex justify-between"><span>Total Orders</span><b><?= (int) $summary['orders_count'] ?></b></div>
                <div class="flex justify-between"><span>Food Sales</span><span>Rp <?= number_format((float) $summary['total_food'], 0, ',', '.') ?></span></div>
                <div class="flex justify-between"><span>Beverage Sales</span><span>Rp <?= number_format((float) $summary['total_beverage'], 0, ',', '.') ?></span></div>
                <div class="flex justify-between"><span>Service + Tax</span><span>Rp <?= number_format((float) $summary['total_service'] + (float) $summary['total_tax'], 0, ',', '.') ?></span></div>
                <div class="flex justify-between text-rose-600"><span>Discounts</span><span>-Rp <?= number_format((float) $summary['total_discount'], 0, ',', '.') ?></span></div>
                <div class="flex justify-between font-black text-slate-900 pt-1.5 border-t border-slate-200"><span>Grand Total</span><span>Rp <?= number_format((float) $summary['grand_total'], 0, ',', '.') ?></span></div>
                <div class="pt-1.5 border-t border-slate-200 space-y-1 text-[11px]">
                    <div class="flex justify-between text-emerald-700"><span>Expected Cash</span><b>Rp <?= number_format((float) $summary['cash_expected'], 0, ',', '.') ?></b></div>
                    <div class="flex justify-between text-blue-700"><span>Card / QRIS / Transfer</span><b>Rp <?= number_format((float) $summary['card_total'], 0, ',', '.') ?></b></div>
                    <div class="flex justify-between text-indigo-700"><span>Posted to Room Folio</span><b>Rp <?= number_format((float) $summary['room_charge_total'], 0, ',', '.') ?></b></div>
                    <?php if ((float) $summary['unpaid_total'] > 0): ?>
                        <div class="flex justify-between text-amber-700"><span>Unpaid Open Bills</span><b>Rp <?= number_format((float) $summary['unpaid_total'], 0, ',', '.') ?></b></div>
                    <?php endif; ?>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1">Work Shift</label>
                <select name="shift_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="">— All Day / Full Shift —</option>
                    <?php foreach ($shifts as $sh): ?>
                        <option value="<?= (int) $sh['id'] ?>"><?= esc($sh['name']) ?> (<?= substr((string) $sh['start_time'], 0, 5) ?>–<?= substr((string) $sh['end_time'], 0, 5) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_actual_cash') ?> (Rp) *</label>
                <input type="number" name="cash_actual" value="<?= (float) $summary['cash_expected'] ?>" min="0" step="500" required class="w-full px-3 py-2 border border-slate-200 rounded-xl font-mono font-bold">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl"></textarea>
            </div>
            <button type="submit" class="w-full pms-gradient py-2.5 rounded-xl font-bold"><?= ld('App.fnb_close_shift_btn') ?></button>
        </form>
    </div>

    <!-- Right: Closing History (7 cols) -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 font-black text-slate-700 text-xs uppercase tracking-wider">
            <?= ld('App.fnb_closing_history') ?>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/70 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                        <th class="py-2.5 px-3">Closing No</th>
                        <th class="py-2.5 px-3">Outlet / Shift</th>
                        <th class="py-2.5 px-3 text-right">Grand Total</th>
                        <th class="py-2.5 px-3 text-right">Cash Exp / Act</th>
                        <th class="py-2.5 px-3 text-right">Variance</th>
                        <th class="py-2.5 px-3"><?= ld('App.user_actor') ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <?php if (empty($closings)): ?>
                        <tr><td colspan="6" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($closings as $cl): ?>
                        <?php $var = (float) $cl['cash_variance']; ?>
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-2.5 px-3 whitespace-nowrap">
                                <div class="font-mono font-bold text-slate-800"><?= esc($cl['closing_no']) ?></div>
                                <div class="text-[10px] text-slate-400"><?= date('d/m/Y', strtotime($cl['business_date'])) ?></div>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-slate-700"><?= esc($cl['outlet_name']) ?></div>
                                <div class="text-[10px] text-slate-400"><?= esc($cl['shift_name'] ?: 'Full Day') ?> • <?= (int) $cl['orders_count'] ?> orders</div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-black text-slate-800">Rp <?= number_format((float) $cl['grand_total'], 0, ',', '.') ?></td>
                            <td class="py-2.5 px-3 text-right font-mono text-[11px]">
                                <div><?= number_format((float) $cl['cash_expected'], 0, ',', '.') ?></div>
                                <div class="font-bold text-emerald-700"><?= number_format((float) $cl['cash_actual'], 0, ',', '.') ?></div>
                            </td>
                            <td class="py-2.5 px-3 text-right font-mono font-black <?= $var < 0 ? 'text-rose-600' : ($var > 0 ? 'text-blue-600' : 'text-emerald-600') ?>">
                                <?= $var == 0 ? '0' : (($var > 0 ? '+' : '') . number_format($var, 0, ',', '.')) ?>
                            </td>
                            <td class="py-2.5 px-3 text-[11px] text-slate-500"><?= esc($cl['cashier_name'] ?: 'System') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
