<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-fastfood mr-2"></i><?= ld('App.fnb_pos_order_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('fnb/pos-table') ?>" class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50"><i class="cil-grid mr-1"></i><?= ld('App.fnb_table_title') ?></a>
    <a href="<?= base_url('fnb/pos-history') ?>" class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50"><i class="cil-history mr-1"></i><?= ld('App.fnb_history_title') ?></a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <!-- Left: Menu Catalog (7 cols) -->
    <div class="lg:col-span-7 space-y-3">
        <!-- Outlet Selector & Search -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3 flex flex-wrap items-center gap-2 text-xs shadow-sm">
            <select id="pos-outlet-switch" onchange="window.location.href='<?= base_url('fnb/pos-order') ?>?outlet_id=' + this.value"
                    class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-bold text-slate-800">
                <?php foreach ($outlets as $o): ?>
                    <option value="<?= (int) $o['id'] ?>" <?= (int) $selected_outlet_id === (int) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" id="pos-menu-search" oninput="filterPosMenus()" placeholder="<?= esc(ld('App.search_placeholder')) ?>"
                   class="flex-1 min-w-[160px] px-3 py-1.5 rounded-xl border border-slate-200">
        </div>

        <!-- Category Tabs -->
        <div class="flex flex-wrap gap-1.5 text-xs">
            <button type="button" onclick="selectPosCat('')" data-cat="" class="pos-cat-btn px-3 py-1.5 rounded-xl font-bold bg-pms-primary text-white"><?= ld('App.all') ?></button>
            <?php foreach ($categories as $c): ?>
                <button type="button" onclick="selectPosCat('<?= (int) $c['id'] ?>')" data-cat="<?= (int) $c['id'] ?>"
                        class="pos-cat-btn px-3 py-1.5 rounded-xl font-bold bg-white border border-slate-200 text-slate-600 hover:bg-slate-50">
                    <?= esc($c['name']) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Menu Grid -->
        <div id="pos-menu-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
            <?php foreach ($menus as $m): ?>
            <button type="button"
                    data-cat="<?= (int) ($m['category_id'] ?? 0) ?>"
                    data-name="<?= esc(strtolower($m['name'] . ' ' . $m['code'])) ?>"
                    onclick='addToPosCart(<?= json_encode([
                        'id'    => (int) $m['id'],
                        'name'  => $m['name'],
                        'price' => (float) $m['selling_price'],
                        'type'  => $m['item_type'],
                    ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                    class="pos-menu-card text-left bg-white rounded-2xl border border-slate-200/80 p-3 shadow-sm hover:border-pms-primary hover:shadow transition-all flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-1 mb-1">
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase <?= $m['item_type'] === 'food' ? 'bg-orange-100 text-orange-700' : 'bg-sky-100 text-sky-700' ?>"><?= esc($m['item_type']) ?></span>
                        <span class="text-[9.5px] font-mono text-slate-400"><?= esc($m['code']) ?></span>
                    </div>
                    <div class="font-bold text-slate-800 text-xs leading-snug"><?= esc($m['name']) ?></div>
                    <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($m['category_name'] ?? '') ?></div>
                </div>
                <div class="mt-2.5 pt-2 border-t border-slate-100 flex items-center justify-between">
                    <span class="font-black text-pms-primary text-xs">Rp <?= number_format((float) $m['selling_price'], 0, ',', '.') ?></span>
                    <span class="w-6 h-6 rounded-lg bg-blue-50 text-pms-primary flex items-center justify-center font-black">+</span>
                </div>
            </button>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Right: Order Cart & Checkout (5 cols) -->
    <div class="lg:col-span-5">
        <form id="form-pos-order" method="post" action="<?= base_url('fnb/pos-order/store') ?>" class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden sticky top-3">
            <?= csrf_field() ?>
            <input type="hidden" name="outlet_id" value="<?= (int) $selected_outlet_id ?>">
            <input type="hidden" name="return_to" value="fnb/pos-order?outlet_id=<?= (int) $selected_outlet_id ?>">
            <input type="hidden" name="pay_action" id="pos-pay-action" value="open">

            <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <h3 class="font-black text-slate-800 text-xs uppercase tracking-wider"><i class="cil-cart mr-1.5"></i><?= ld('App.fnb_current_order') ?></h3>
                <button type="button" onclick="clearPosCart()" class="text-[10px] font-bold text-rose-600 hover:underline"><?= ld('App.reset') ?></button>
            </div>

            <div class="p-4 space-y-3 text-xs">
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block font-bold text-slate-500 text-[10px] uppercase mb-1"><?= ld('App.type') ?></label>
                        <select name="order_type" id="pos-order-type" onchange="togglePosMode()" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl bg-white font-bold">
                            <option value="Dine-In" <?= $default_order_type === 'Dine-In' ? 'selected' : '' ?>>Dine-In</option>
                            <option value="Room Service" <?= $default_order_type === 'Room Service' ? 'selected' : '' ?>>Room Service</option>
                            <option value="Takeaway" <?= $default_order_type === 'Takeaway' ? 'selected' : '' ?>>Takeaway</option>
                        </select>
                    </div>
                    <div id="wrap-pos-table">
                        <label class="block font-bold text-slate-500 text-[10px] uppercase mb-1"><?= ld('App.fnb_table') ?></label>
                        <select name="table_id" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl bg-white">
                            <option value="">— No Table —</option>
                            <?php foreach ($tables as $t): ?>
                                <option value="<?= (int) $t['id'] ?>" <?= (int) $selected_table_id === (int) $t['id'] ? 'selected' : '' ?>>
                                    <?= esc($t['table_no']) ?> (<?= esc($t['status']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-500 text-[10px] uppercase mb-1">Pax</label>
                        <input type="number" name="pax" value="1" min="1" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-500 text-[10px] uppercase mb-1"><?= ld('App.hk_inhouse_room') ?> (Room Charge)</label>
                        <select name="in_house_room" id="pos-inhouse" onchange="syncPosGuest(this)" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl bg-white">
                            <option value="">— Walk-In / Non-Resident —</option>
                            <?php foreach ($in_house_rooms as $ih): ?>
                                <?php $gName = trim((string) ($ih['guest_names'] ?: trim(($ih['first_name'] ?? '') . ' ' . ($ih['last_name'] ?? '')))); ?>
                                <option value="<?= (int) $ih['reservation_id'] ?>|<?= (int) $ih['room_id'] ?>|<?= (int) ($ih['guest_id'] ?? 0) ?>|<?= esc($gName) ?>" data-guest="<?= esc($gName) ?>">
                                    #<?= esc($ih['room_number']) ?> — <?= esc($gName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-500 text-[10px] uppercase mb-1"><?= ld('App.guest_name') ?></label>
                        <input type="text" name="customer_name" id="pos-customer" placeholder="Walk-In Guest" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <!-- Cart Items Container -->
                <div id="pos-cart-list" class="border border-slate-200 rounded-xl divide-y divide-slate-100 max-h-60 overflow-y-auto bg-slate-50/50">
                    <div id="pos-cart-empty" class="text-center py-8 text-slate-400"><?= ld('App.fnb_cart_empty_hint') ?></div>
                </div>

                <!-- Totals -->
                <div class="bg-slate-50 rounded-xl p-3 space-y-1.5 border border-slate-200">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal</span>
                        <span class="font-mono font-bold">Rp <span id="pos-sub">0</span></span>
                    </div>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Discount (Rp)</span>
                        <input type="number" name="discount_amount" id="pos-disc" value="0" min="0" step="500" oninput="renderPosCart()"
                               class="w-28 px-2 py-0.5 border border-slate-200 rounded-lg text-right font-mono bg-white">
                    </div>
                    <?php if (! empty($global_tax_inclusive)): ?>
                        <div class="text-[10px] text-emerald-700 font-bold text-right">Harga Nett (Include Tax &amp; Service)</div>
                    <?php else: ?>
                        <div class="text-[10px] text-slate-400 text-right">Tax &amp; Service auto-calculated on submit (F&amp;B Setup)</div>
                    <?php endif; ?>
                    <div class="flex justify-between text-sm font-black text-slate-800 pt-1.5 border-t border-slate-200">
                        <span>Est. Total</span>
                        <span class="font-mono text-pms-primary">Rp <span id="pos-tot">0</span></span>
                    </div>
                </div>

                <!-- Payment Method (for Pay Now) -->
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-500 text-[10px] uppercase mb-1"><?= ld('App.fnb_payment_method') ?></label>
                        <select name="payment_type_id" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl bg-white">
                            <?php foreach ($payment_types as $pt): ?>
                                <option value="<?= (int) $pt['id'] ?>"><?= esc($pt['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-500 text-[10px] uppercase mb-1"><?= ld('App.notes') ?></label>
                        <input type="text" name="notes" placeholder="Kitchen / bill notes..." class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="grid grid-cols-3 gap-2 pt-1">
                    <button type="button" onclick="submitPosOrder('open')" class="py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-bold text-[11px]">
                        <i class="cil-restaurant block text-sm mb-0.5"></i>Open Bill
                    </button>
                    <button type="button" onclick="submitPosOrder('pay_now')" class="py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">
                        <i class="cil-money block text-sm mb-0.5"></i>Pay Now
                    </button>
                    <button type="button" onclick="submitPosOrder('room_charge')" class="py-2.5 rounded-xl bg-pms-primary hover:opacity-90 text-white font-bold text-[11px]">
                        <i class="cil-bed block text-sm mb-0.5"></i>Room Folio
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
let posCart = [];
let activeCat = '';

function selectPosCat(catId) {
    activeCat = catId;
    document.querySelectorAll('.pos-cat-btn').forEach(btn => {
        const active = (btn.dataset.cat === catId);
        btn.className = 'pos-cat-btn px-3 py-1.5 rounded-xl font-bold ' + (active ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50');
    });
    filterPosMenus();
}

function filterPosMenus() {
    const q = (document.getElementById('pos-menu-search').value || '').toLowerCase().trim();
    document.querySelectorAll('.pos-menu-card').forEach(card => {
        const matchCat = !activeCat || card.dataset.cat === activeCat;
        const matchQ   = !q || (card.dataset.name || '').includes(q);
        card.classList.toggle('hidden', !(matchCat && matchQ));
    });
}

function addToPosCart(item) {
    const found = posCart.find(c => c.id === item.id);
    if (found) {
        found.qty += 1;
    } else {
        posCart.push({ id: item.id, name: item.name, price: item.price, qty: 1, notes: '' });
    }
    renderPosCart();
}

function updateCartQty(idx, delta) {
    if (!posCart[idx]) return;
    posCart[idx].qty += delta;
    if (posCart[idx].qty <= 0) posCart.splice(idx, 1);
    renderPosCart();
}

function clearPosCart() {
    posCart = [];
    renderPosCart();
}

function renderPosCart() {
    const wrap = document.getElementById('pos-cart-list');
    if (posCart.length === 0) {
        wrap.innerHTML = '<div class="text-center py-8 text-slate-400"><?= esc(ld('App.fnb_cart_empty_hint'), 'js') ?></div>';
        document.getElementById('pos-sub').textContent = '0';
        document.getElementById('pos-tot').textContent = '0';
        return;
    }
    let sub = 0;
    wrap.innerHTML = '';
    posCart.forEach((c, idx) => {
        const line = c.price * c.qty;
        sub += line;
        const row = document.createElement('div');
        row.className = 'px-3 py-2 bg-white flex items-center justify-between gap-2';
        row.innerHTML = `
            <input type="hidden" name="item_menu_id[]" value="${c.id}">
            <input type="hidden" name="item_qty[]" value="${c.qty}">
            <input type="hidden" name="item_notes[]" value="${c.notes || ''}">
            <div class="min-w-0 flex-1">
                <div class="font-bold text-slate-800 truncate">${c.name}</div>
                <div class="text-[10px] font-mono text-slate-400">Rp ${c.price.toLocaleString('id-ID')} &times; ${c.qty} = <b class="text-slate-700">Rp ${line.toLocaleString('id-ID')}</b></div>
            </div>
            <div class="flex items-center gap-1 flex-shrink-0">
                <button type="button" onclick="updateCartQty(${idx}, -1)" class="w-6 h-6 rounded-lg bg-slate-100 font-black hover:bg-slate-200">-</button>
                <span class="w-6 text-center font-black">${c.qty}</span>
                <button type="button" onclick="updateCartQty(${idx}, 1)" class="w-6 h-6 rounded-lg bg-slate-100 font-black hover:bg-slate-200">+</button>
            </div>
        `;
        wrap.appendChild(row);
    });
    const disc = parseFloat(document.getElementById('pos-disc').value || '0');
    const tot  = Math.max(0, sub - disc);
    document.getElementById('pos-sub').textContent = sub.toLocaleString('id-ID');
    document.getElementById('pos-tot').textContent = tot.toLocaleString('id-ID');
}

function syncPosGuest(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (opt && opt.dataset.guest) {
        document.getElementById('pos-customer').value = opt.dataset.guest;
    }
}

function togglePosMode() {
    const tp = document.getElementById('pos-order-type').value;
    document.getElementById('wrap-pos-table').classList.toggle('opacity-40', tp !== 'Dine-In');
}

function submitPosOrder(action) {
    if (posCart.length === 0) {
        pmsAlert('<?= esc(ld('App.warning'), 'js') ?>', '<?= esc(ld('App.fnb_err_cart_empty'), 'js') ?>', 'warning');
        return;
    }
    if (action === 'room_charge' && !document.getElementById('pos-inhouse').value) {
        pmsAlert('<?= esc(ld('App.warning'), 'js') ?>', '<?= esc(ld('App.hk_err_select_inhouse_room'), 'js') ?>', 'warning');
        return;
    }
    document.getElementById('pos-pay-action').value = action;
    document.getElementById('form-pos-order').submit();
}
</script>

<?= $this->endSection() ?>
