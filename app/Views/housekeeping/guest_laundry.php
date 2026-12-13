<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-tags mr-2"></i><?= ld('App.hk_guest_laundry_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button type="button" onclick="pmsOpenModal('modal-guest-laundry')"
        class="pms-gradient px-4 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= ld('App.hk_gl_add_order') ?>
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
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_gl_active_orders') ?></div>
        <div class="text-2xl font-black text-blue-600 mt-1"><?= (int) ($kpi['active_orders'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_gl_delivered') ?></div>
        <div class="text-2xl font-black text-emerald-600 mt-1"><?= (int) ($kpi['delivered'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_gl_unposted') ?></div>
        <div class="text-2xl font-black text-amber-600 mt-1"><?= (int) ($kpi['unposted'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200/80 p-3.5 shadow-sm">
        <div class="text-[11px] font-bold text-slate-400 uppercase"><?= ld('App.hk_gl_revenue_today') ?></div>
        <div class="text-xl font-black text-emerald-700 mt-1">Rp <?= number_format((float) ($kpi['revenue_today'] ?? 0), 0, ',', '.') ?></div>
    </div>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= base_url('housekeeping/guest-laundry') ?>" class="bg-white rounded-2xl border border-slate-200/80 p-3 mb-4 flex flex-wrap items-center gap-2 text-xs">
    <input type="text" name="q" value="<?= esc($search) ?>" placeholder="<?= esc(ld('App.search_placeholder')) ?>"
           class="px-3 py-1.5 rounded-xl border border-slate-200 w-52">
    <select name="status" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white">
        <option value=""><?= ld('App.all') ?> <?= ld('App.status') ?></option>
        <?php foreach (['Received', 'Washing', 'Ironing', 'Ready', 'Delivered', 'Cancelled'] as $st): ?>
            <option value="<?= $st ?>" <?= $status_filter === $st ? 'selected' : '' ?>><?= $st ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-pms-primary text-white font-bold"><?= ld('App.filter') ?></button>
    <a href="<?= base_url('housekeeping/guest-laundry') ?>" class="px-3 py-1.5 rounded-xl border border-slate-200 text-slate-500 font-semibold"><?= ld('App.reset') ?></a>
</form>

<!-- Guest Laundry Orders Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3">Order No</th>
                    <th class="py-2.5 px-3"><?= ld('App.guest_name') ?> / <?= ld('App.room_short') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.hk_service_items') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.total') ?></th>
                    <th class="py-2.5 px-3 w-32">Folio &amp; GL</th>
                    <th class="py-2.5 px-3 w-36"><?= ld('App.status') ?></th>
                    <th class="py-2.5 px-3 text-right w-40"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="text-center py-10 text-slate-400"><?= ld('App.hk_no_guest_laundry') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): ?>
                    <?php $itemsArr = json_decode((string) ($o['items_json'] ?? '[]'), true) ?: []; ?>
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <div class="font-mono font-black text-slate-800"><?= esc($o['order_no']) ?></div>
                            <div class="text-[10px] text-slate-400"><?= date('d/m/Y', strtotime($o['order_date'])) ?></div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <div class="font-bold text-slate-800"><?= esc($o['guest_name']) ?></div>
                            <div class="text-[10px] text-slate-500">
                                <?php if (! empty($o['room_number'])): ?>
                                    <a href="<?= base_url('housekeeping/status?tab=map&q=' . urlencode((string) $o['room_number'])) ?>" class="font-bold hover:text-pms-primary hover:underline">RM #<?= esc($o['room_number']) ?></a>
                                <?php else: ?>
                                    Walk-In
                                <?php endif; ?>
                                <?php if (! empty($o['reservation_id'])): ?>
                                    • <a href="<?= base_url('front-office/reservation/' . (int) $o['reservation_id']) ?>" class="text-pms-primary font-semibold hover:underline"><?= esc($o['booking_code'] ?: ('RES #' . $o['reservation_id'])) ?></a>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-2.5 px-3">
                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold"><?= esc($o['service_type']) ?></span>
                            <span class="text-[10px] font-bold text-slate-500 ml-1"><?= (int) $o['total_pcs'] ?> pcs</span>
                            <div class="text-[10px] text-slate-500 mt-0.5">
                                <?php
                                    $parts = [];
                                    foreach ($itemsArr as $ia) {
                                        $parts[] = ($ia['name'] ?? '') . ' x' . (int) ($ia['qty'] ?? 0);
                                    }
                                    echo esc(implode(', ', $parts));
                                ?>
                            </div>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <div class="font-black text-slate-800">Rp <?= number_format((float) $o['total_amount'], 0, ',', '.') ?></div>
                            <div class="text-[10px] text-slate-400">Sub: <?= number_format((float) $o['subtotal'], 0, ',', '.') ?></div>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <?php if (! empty($o['folio_id'])): ?>
                                <a href="<?= base_url('front-office/folio/' . (int) $o['reservation_id']) ?>"
                                   class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold hover:underline">
                                    <i class="cil-check-circle"></i> Posted #<?= (int) $o['folio_id'] ?>
                                </a>
                            <?php elseif (! empty($o['reservation_id'])): ?>
                                <form method="post" action="<?= base_url('housekeeping/guest-laundry/post-folio/' . (int) $o['id']) ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-600 text-white text-[10px] font-bold hover:bg-amber-700">
                                        Post to Folio
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-[10px] text-slate-400">Cash / Non-Folio</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-2.5 px-3">
                            <form method="post" action="<?= base_url('housekeeping/guest-laundry/status/' . (int) $o['id']) ?>">
                                <?= csrf_field() ?>
                                <select name="status" onchange="this.form.submit()" class="px-2 py-1 border border-slate-200 rounded-lg text-[11px] font-bold bg-white">
                                    <?php foreach (['Received', 'Washing', 'Ironing', 'Ready', 'Delivered', 'Cancelled'] as $st): ?>
                                        <option value="<?= $st ?>" <?= $o['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap">
                            <form method="post" action="<?= base_url('housekeeping/guest-laundry/delete/' . (int) $o['id']) ?>" class="inline"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_delete'), 'js') ?>', icon: 'warning', confirmText: '<?= esc(ld('App.delete'), 'js') ?>' })">
                                <?= csrf_field() ?>
                                <button type="submit" class="p-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50"><i class="cil-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- New Guest Laundry Order Modal -->
<div id="modal-guest-laundry" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl overflow-hidden max-h-[92vh] flex flex-col">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.hk_gl_add_order') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-guest-laundry')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('housekeeping/guest-laundry/store') ?>" class="p-5 space-y-3 text-xs overflow-y-auto">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_inhouse_room') ?></label>
                    <select name="in_house_room" id="gl-inhouse" onchange="syncGlGuest(this)" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="">— Walk-In / Non-Resident —</option>
                        <?php foreach ($in_house_rooms as $ih): ?>
                            <?php $gName = trim((string) ($ih['guest_names'] ?: ($ih['first_name'] . ' ' . $ih['last_name']))); ?>
                            <option value="<?= (int) $ih['reservation_id'] ?>|<?= (int) $ih['room_id'] ?>|<?= (int) ($ih['guest_id'] ?? 0) ?>|<?= esc($gName) ?>" data-guest="<?= esc($gName) ?>">
                                #<?= esc($ih['room_number']) ?> — <?= esc($gName) ?> (<?= esc($ih['booking_code']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.guest_name') ?> *</label>
                    <input type="text" name="guest_name" id="gl-guest-name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_service_type') ?></label>
                    <select name="service_type" class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <?php foreach ($service_options as $so): ?>
                            <option value="<?= esc($so['code']) ?>"><?= esc($so['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.date') ?></label>
                    <input type="date" name="order_date" value="<?= esc($business_date ?? date('Y-m-d')) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.hk_delivery_date') ?></label>
                    <input type="date" name="delivery_date" value="<?= esc($business_date ?? date('Y-m-d')) ?>" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
                </div>
            </div>

            <!-- Garment Builder (100% live from Master Extra Charges pms_extra_charges -> category='laundry') -->
            <div class="border border-slate-200 rounded-xl p-3 bg-slate-50/70 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <span class="font-bold text-slate-700"><?= ld('App.hk_garment_items') ?></span>
                        <a href="<?= base_url('setup/extra-charge') ?>" class="ml-1.5 text-[10px] font-bold text-pms-primary hover:underline">
                            (<?= ld('App.hk_manage_laundry_tariffs') ?> &rarr;)
                        </a>
                    </div>
                    <button type="button" onclick="addGlRow('', 1, 0)" class="px-2.5 py-1 rounded-lg bg-slate-800 text-white text-[10px] font-bold hover:bg-slate-900">
                        + <?= ld('App.add') ?>
                    </button>
                </div>
                <div class="flex flex-wrap gap-1">
                    <?php foreach ($laundry_tariffs as $trf): ?>
                        <button type="button" onclick="addGlRow('<?= esc($trf['name'], 'js') ?>', 1, <?= (float) $trf['price'] ?>)"
                                class="px-2 py-0.5 rounded-full bg-white border border-slate-200 text-[10px] text-slate-600 hover:border-pms-primary">
                            + <?= esc($trf['name']) ?> (Rp <?= number_format((float) $trf['price'], 0, ',', '.') ?>)
                        </button>
                    <?php endforeach; ?>
                </div>
                <div id="gl-rows" class="space-y-1.5"></div>
                <div class="flex justify-end text-xs font-black text-slate-800 pt-1 border-t border-slate-200">
                    Subtotal: Rp <span id="gl-subtotal" class="ml-1">0</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <label class="inline-flex items-center gap-1.5 font-semibold text-slate-600">
                    <input type="checkbox" name="is_taxable" value="1" checked> Tax (PB1)
                </label>
                <label class="inline-flex items-center gap-1.5 font-semibold text-slate-600">
                    <input type="checkbox" name="is_serviceable" value="1" checked> Service Charge
                </label>
                <label class="inline-flex items-center gap-1.5 font-semibold text-slate-600">
                    <input type="checkbox" name="is_tax_inclusive" value="1" <?= ! empty($global_tax_inclusive) ? 'checked' : '' ?>> Nett (Inclusive)
                </label>
                <?php if (! empty($global_tax_inclusive)): ?>
                    <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Global Nett ON</span>
                <?php endif; ?>
                <label class="inline-flex items-center gap-1.5 font-bold text-emerald-700">
                    <input type="checkbox" name="post_to_folio_now" value="1" checked> <?= ld('App.hk_post_folio_now') ?>
                </label>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?></label>
                <input type="text" name="notes" class="w-full px-3 py-2 border border-slate-200 rounded-xl">
            </div>

            <div class="pt-2 flex justify-end gap-2">
                <button type="button" onclick="pmsCloseModal('modal-guest-laundry')" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="pms-gradient px-5 py-2 rounded-xl font-bold"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<script>
function syncGlGuest(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.dataset.guest) {
        document.getElementById('gl-guest-name').value = opt.dataset.guest;
    }
}
function addGlRow(name, qty, price) {
    const wrap = document.getElementById('gl-rows');
    const div = document.createElement('div');
    div.className = 'grid grid-cols-12 gap-1.5 items-center';
    div.innerHTML = `
        <input type="text" name="item_name[]" value="${name || ''}" placeholder="Garment name" required class="col-span-6 px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white">
        <input type="number" name="item_qty[]" value="${qty || 1}" min="1" oninput="recalcGl()" class="col-span-2 px-2 py-1.5 border border-slate-200 rounded-lg bg-white text-right">
        <input type="number" name="item_price[]" value="${price || 0}" min="0" step="1000" oninput="recalcGl()" class="col-span-3 px-2 py-1.5 border border-slate-200 rounded-lg bg-white text-right">
        <button type="button" onclick="this.parentElement.remove(); recalcGl();" class="col-span-1 text-rose-500 font-bold hover:text-rose-700">&times;</button>
    `;
    wrap.appendChild(div);
    recalcGl();
}
function recalcGl() {
    let sub = 0;
    const qtys = document.querySelectorAll('input[name="item_qty[]"]');
    const prices = document.querySelectorAll('input[name="item_price[]"]');
    for (let i = 0; i < qtys.length; i++) {
        sub += (parseInt(qtys[i].value || '0', 10) * parseFloat(prices[i].value || '0'));
    }
    document.getElementById('gl-subtotal').textContent = sub.toLocaleString('id-ID');
}
// Pre-populate 1 row from first live DB tariff (or empty row)
const firstDbTariff = <?= json_encode(! empty($laundry_tariffs) ? ['name' => $laundry_tariffs[0]['name'], 'price' => (float) $laundry_tariffs[0]['price']] : ['name' => '', 'price' => 0]) ?>;
addGlRow(firstDbTariff.name, 1, firstDbTariff.price);
</script>

<?= $this->endSection() ?>
