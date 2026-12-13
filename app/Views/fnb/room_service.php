<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-bell mr-2"></i><?= ld('App.fnb_room_service_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-rs-order')" class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= ld('App.fnb_new_rs_order') ?>
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span></div>
<?php endif; ?>

<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3">Order No</th>
                    <th class="py-2.5 px-3"><?= ld('App.room_short') ?> / <?= ld('App.guest_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.fnb_items') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.total') ?></th>
                    <th class="py-2.5 px-3 w-32">Folio / Payment</th>
                    <th class="py-2.5 px-3 w-36">Delivery Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($orders)): ?>
                    <tr><td colspan="6" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                    <?php $oItems = $items_by_order[(int) $o['id']] ?? []; ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <div class="font-mono font-black text-slate-800"><?= esc($o['order_no']) ?></div>
                            <div class="text-[10px] text-slate-400"><?= date('d/m/Y', strtotime($o['order_date'])) ?></div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <div class="font-black text-slate-800">#<?= esc($o['room_number'] ?: '—') ?> — <?= esc($o['customer_name']) ?></div>
                            <?php if (! empty($o['reservation_id'])): ?>
                                <a href="<?= base_url('front-office/reservation/' . (int) $o['reservation_id']) ?>" class="text-[10px] text-pms-primary hover:underline font-bold"><?= esc($o['booking_code']) ?></a>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3">
                            <div class="flex flex-wrap gap-1">
                                <?php foreach ($oItems as $oi): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px]"><?= esc($oi['item_name']) ?> <b>x<?= (int) $oi['qty'] ?></b></span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td class="py-2.5 px-3 text-right font-mono font-black text-slate-800">Rp <?= number_format((float) $o['total_amount'], 0, ',', '.') ?></td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $o['payment_status'] === 'Room Charge' ? 'bg-blue-100 text-blue-700' : ($o['payment_status'] === 'Paid' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700') ?>">
                                <?= esc($o['payment_status']) ?>
                            </span>
                            <?php if (! empty($o['folio_id']) && ! empty($o['reservation_id'])): ?>
                                <a href="<?= base_url('front-office/folio/' . (int) $o['reservation_id']) ?>" class="block text-[10px] font-bold text-pms-primary hover:underline mt-0.5">Folio #<?= (int) $o['folio_id'] ?></a>
                            <?php elseif ($o['payment_status'] === 'Unpaid'): ?>
                                <a href="<?= base_url('fnb/pos-order?order_id=' . (int) $o['id']) ?>" class="inline-block mt-1 px-2 py-0.5 rounded bg-blue-600 text-white text-[10px] font-bold hover:bg-blue-700">+ <?= ld('App.fnb_add_items_btn') ?></a>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3">
                            <form method="post" action="<?= base_url('fnb/kitchen-display/order-status/' . (int) $o['id']) ?>">
                                <?= csrf_field() ?>
                                <select name="kitchen_status" onchange="this.form.submit()" class="px-2 py-1 border border-slate-200 rounded-lg text-[11px] font-bold bg-white">
                                    <?php foreach (['Pending', 'Preparing', 'Ready', 'Served', 'Cancelled'] as $ks): ?>
                                        <option value="<?= $ks ?>" <?= $o['kitchen_status'] === $ks ? 'selected' : '' ?>><?= $ks ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- New Room Service Order Modal -->
<div id="modal-rs-order" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.fnb_new_rs_order') ?> (USALI 42012 / 42022)</h3>
            <button type="button" onclick="pmsCloseModal('modal-rs-order')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('fnb/pos-order/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <input type="hidden" name="outlet_id" value="<?= (int) ($rs_outlet['id'] ?? 1) ?>">
            <input type="hidden" name="order_type" value="Room Service">
            <input type="hidden" name="return_to" value="fnb/room-service">

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_inhouse_room') ?> *</label>
                    <select name="in_house_room" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— <?= ld('App.select') ?> —</option>
                        <?php foreach ($in_house_rooms as $ih): ?>
                            <?php $gName = trim((string) ($ih['guest_names'] ?: trim(($ih['first_name'] ?? '') . ' ' . ($ih['last_name'] ?? '')))); ?>
                            <option value="<?= (int) $ih['reservation_id'] ?>|<?= (int) $ih['room_id'] ?>|<?= (int) ($ih['guest_id'] ?? 0) ?>|<?= esc($gName) ?>">
                                #<?= esc($ih['room_number']) ?> — <?= esc($gName) ?> (<?= esc($ih['booking_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Settlement</label>
                    <select name="pay_action" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white font-bold">
                        <option value="room_charge">Post to Room Folio (+ Auto-Journal)</option>
                        <option value="open">Open Bill (Pay on Delivery)</option>
                    </select>
                </div>
            </div>

            <div class="border border-slate-200 rounded-xl p-3 bg-slate-50 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-700"><?= ld('App.fnb_items') ?></span>
                    <button type="button" onclick="addRsRow()" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-[10px] font-bold">+ <?= ld('App.add') ?></button>
                </div>
                <div id="rs-rows" class="space-y-1.5"></div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <input type="text" name="notes" placeholder="Cutlery / allergy / delivery time..." class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-rs-order')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
const rsMenuOpts = <?= json_encode(array_map(fn($m) => ['id' => (int) $m['id'], 'label' => $m['name'] . ' — Rp ' . number_format((float) $m['selling_price'], 0, ',', '.')], $menus)) ?>;
function addRsRow() {
    const wrap = document.getElementById('rs-rows');
    const div = document.createElement('div');
    div.className = 'grid grid-cols-12 gap-1.5 items-center';
    const optsHtml = rsMenuOpts.map(m => `<option value="${m.id}">${m.label}</option>`).join('');
    div.innerHTML = `
        <select name="item_menu_id[]" required class="col-span-8 px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">${optsHtml}</select>
        <input type="number" name="item_qty[]" value="1" min="1" class="col-span-3 px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white text-right font-bold">
        <button type="button" onclick="this.parentElement.remove()" class="col-span-1 text-rose-500 font-bold">&times;</button>
    `;
    wrap.appendChild(div);
}
addRsRow();
</script>

<?= $this->endSection() ?>
