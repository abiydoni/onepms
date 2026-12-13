<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-history mr-2"></i><?= ld('App.fnb_history_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= base_url('fnb/pos-order') ?>" class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= ld('App.fnb_pos_order_title') ?>
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span></div>
<?php endif; ?>

<!-- KPI Strip -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.fnb_today_sales') ?></div>
        <div class="text-xl font-black text-emerald-700 mt-1">Rp <?= number_format((float) ($kpi['today_sales'] ?? 0), 0, ',', '.') ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.fnb_today_orders') ?></div>
        <div class="text-2xl font-black text-slate-800 mt-1"><?= (int) ($kpi['today_cnt'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.fnb_open_bills') ?></div>
        <div class="text-2xl font-black text-amber-600 mt-1"><?= (int) ($kpi['unpaid_cnt'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase">Room Charge Today</div>
        <div class="text-xl font-black text-pms-primary mt-1">Rp <?= number_format((float) ($kpi['room_chg'] ?? 0), 0, ',', '.') ?></div>
    </div>
</div>

<!-- Filters -->
<form method="get" action="<?= base_url('fnb/pos-history') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 mb-4 flex flex-wrap items-center gap-2 text-xs">
    <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>" placeholder="<?= esc(ld('App.search_placeholder')) ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 w-44">
    <select name="outlet_id" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> Outlet</option>
        <?php foreach ($outlets as $o): ?>
            <option value="<?= (int) $o['id'] ?>" <?= (string) ($filters['outlet_id'] ?? '') === (string) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="order_type" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.type') ?></option>
        <?php foreach (['Dine-In', 'Room Service', 'Takeaway'] as $ot): ?>
            <option value="<?= $ot ?>" <?= ($filters['order_type'] ?? '') === $ot ? 'selected' : '' ?>><?= $ot ?></option>
        <?php endforeach; ?>
    </select>
    <select name="payment_status" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> Payment</option>
        <?php foreach (['Unpaid', 'Paid', 'Room Charge', 'Void'] as $ps): ?>
            <option value="<?= $ps ?>" <?= ($filters['payment_status'] ?? '') === $ps ? 'selected' : '' ?>><?= $ps ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" name="date" value="<?= esc($filters['date'] ?? '') ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-pms-primary text-white font-bold"><?= ld('App.filter') ?></button>
    <a href="<?= base_url('fnb/pos-history') ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-500 font-semibold"><?= ld('App.reset') ?></a>
</form>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3">Order No</th>
                    <th class="py-2.5 px-3">Outlet / Table / Room</th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_items') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.total') ?></th>
                    <th class="py-2.5 px-3 w-32">Payment / Folio</th>
                    <th class="py-2.5 px-3 w-24">Kitchen</th>
                    <th class="py-2.5 px-3 text-right w-36"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                    <?php
                        $oItems = $items_by_order[(int) $o['id']] ?? [];
                        $pCls = match ($o['payment_status']) {
                            'Paid'        => 'bg-emerald-100 text-emerald-700',
                            'Room Charge' => 'bg-blue-100 text-blue-700',
                            'Void'        => 'bg-slate-100 text-slate-500 line-through',
                            default       => 'bg-amber-100 text-amber-700',
                        };
                    ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <div class="font-mono font-black text-slate-800"><?= esc($o['order_no']) ?></div>
                            <div class="text-[10px] text-slate-400"><?= date('d/m/Y', strtotime($o['order_date'])) ?> • <?= esc($o['order_type']) ?></div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <div class="font-bold text-slate-800"><?= esc($o['customer_name']) ?></div>
                            <div class="text-[10px] text-slate-500">
                                <?= esc($o['outlet_name']) ?>
                                <?= ! empty($o['table_no']) ? ' • ' . esc($o['table_no']) : '' ?>
                                <?php if (! empty($o['room_number'])): ?>
                                    • <a href="<?= base_url('front-office/reservation/' . (int) $o['reservation_id']) ?>" class="text-pms-primary font-bold hover:underline">RM #<?= esc($o['room_number']) ?></a>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-2.5 px-3">
                            <div class="flex flex-wrap gap-1">
                                <?php foreach ($oItems as $oi): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px]"><?= esc($oi['item_name']) ?> <b>x<?= (int) $oi['qty'] ?></b></span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <div class="font-mono font-black text-slate-800">Rp <?= number_format((float) $o['total_amount'], 0, ',', '.') ?></div>
                            <div class="text-[10px] text-slate-400">Tax+Svc: <?= number_format((float) $o['tax_amount'] + (float) $o['service_amount'], 0, ',', '.') ?></div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $pCls ?>"><?= esc($o['payment_status']) ?></span>
                            <?php if (! empty($o['payment_type_name'])): ?>
                                <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($o['payment_type_name']) ?></div>
                            <?php elseif (! empty($o['folio_id']) && ! empty($o['reservation_id'])): ?>
                                <a href="<?= base_url('front-office/folio/' . (int) $o['reservation_id']) ?>" class="block text-[10px] font-bold text-pms-primary hover:underline mt-0.5">Folio #<?= (int) $o['folio_id'] ?></a>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3">
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold"><?= esc($o['kitchen_status']) ?></span>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <?php if ($o['payment_status'] === 'Unpaid'): ?>
                                <a href="<?= base_url('fnb/pos-order?order_id=' . (int) $o['id']) ?>"
                                   class="inline-block px-2.5 py-1 rounded-lg bg-blue-600 text-white text-[10px] font-bold hover:bg-blue-700 mr-1">
                                    + <?= ld('App.fnb_add_items_btn') ?>
                                </a>
                                <button type="button" onclick="openSettleModal(<?= (int) $o['id'] ?>, '<?= esc($o['order_no'], 'js') ?>', <?= (float) $o['total_amount'] ?>)"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[10px] font-bold hover:bg-emerald-700">Settle</button>
                            <?php endif; ?>
                            <?php if ($o['payment_status'] !== 'Void'): ?>
                                <form method="post" action="<?= base_url('fnb/pos-history/void/' . (int) $o['id']) ?>" class="inline"
                                      onsubmit="return pmsConfirmSubmit(this, { title: 'Void order <?= esc($o['order_no'], 'js') ?>?', icon: 'warning', confirmText: 'Void' })">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2 py-1 rounded-lg border border-rose-200 text-rose-600 text-[10px] font-bold hover:bg-rose-50">Void</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Settle Open Bill Modal -->
<div id="modal-pos-settle" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 id="settle-title" class="font-black text-slate-800 text-sm">Settle Bill</h3>
            <button type="button" onclick="pmsCloseModal('modal-pos-settle')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form id="form-pos-settle" method="post" action="" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between">
                <span class="font-bold text-emerald-800">Amount Due</span>
                <span id="settle-amount" class="text-base font-black text-emerald-700 font-mono">Rp 0</span>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Settlement Method</label>
                <select name="settle_method" id="settle-method" onchange="toggleSettleFields()" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-bold">
                    <option value="direct">Direct Payment (Cash / EDC / QRIS / Transfer)</option>
                    <option value="room_charge">Post to In-House Room Folio</option>
                </select>
            </div>
            <div id="settle-direct-wrap">
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.fnb_payment_method') ?></label>
                <select name="payment_type_id" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <?php foreach ($payment_types as $pt): ?><option value="<?= (int) $pt['id'] ?>"><?= esc($pt['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div id="settle-room-wrap" class="hidden">
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_inhouse_room') ?></label>
                <select name="in_house_room" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <option value="">— <?= ld('App.select') ?> —</option>
                    <?php foreach ($in_house_rooms as $ih): ?>
                        <?php $gName = trim((string) ($ih['guest_names'] ?: trim(($ih['first_name'] ?? '') . ' ' . ($ih['last_name'] ?? '')))); ?>
                        <option value="<?= (int) $ih['reservation_id'] ?>|<?= (int) $ih['room_id'] ?>">
                            #<?= esc($ih['room_number']) ?> — <?= esc($gName) ?> (<?= esc($ih['booking_code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-pos-settle')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 text-white font-bold hover:bg-emerald-700">Confirm Settlement</button>
            </div>
        </form>
    </div>
</div>

<script>
function openSettleModal(id, orderNo, total) {
    document.getElementById('settle-title').textContent = 'Settle Bill — ' + orderNo;
    document.getElementById('settle-amount').textContent = 'Rp ' + Number(total).toLocaleString('id-ID');
    document.getElementById('form-pos-settle').action = '<?= base_url('fnb/pos-history/settle') ?>/' + id;
    document.getElementById('settle-method').value = 'direct';
    toggleSettleFields();
    pmsOpenModal('modal-pos-settle');
}
function toggleSettleFields() {
    const m = document.getElementById('settle-method').value;
    document.getElementById('settle-direct-wrap').classList.toggle('hidden', m !== 'direct');
    document.getElementById('settle-room-wrap').classList.toggle('hidden', m !== 'room_charge');
}
</script>

<?= $this->endSection() ?>
