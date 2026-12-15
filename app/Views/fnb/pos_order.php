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

<?php
    $isEditMode     = ! empty($editing_order);
    $selOutletType  = strtolower((string) ($selected_outlet['outlet_type'] ?? 'other'));
    $selOutletTheme = $outlet_themes[$selOutletType] ?? $outlet_themes['other'];
    $selOutletName  = (string) ($selected_outlet['name'] ?? ld('App.fnb_outlet'));
?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
    <!-- Left: Menu Catalog (7 cols) -->
    <div class="lg:col-span-7 space-y-3">
        <!-- Outlet Switcher Tabs (Strict 1 Bill = 1 Outlet with Switch Confirmation) -->
        <div class="bg-white rounded-2xl border border-slate-200/80 p-3 space-y-2.5 text-xs shadow-sm">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[10px] font-bold uppercase text-slate-400 mr-1"><?= ld('App.fnb_outlet') ?>:</span>
                <?php foreach ($outlets as $o): ?>
                    <?php
                        $oId    = (int) $o['id'];
                        $oType  = strtolower((string) ($o['outlet_type'] ?? 'other'));
                        $oTheme = $outlet_themes[$oType] ?? $outlet_themes['other'];
                        $oCnt   = (int) ($outlet_menu_counts[$oId] ?? 0);
                        $isCur  = ((int) $selected_outlet_id === $oId);
                    ?>
                    <button type="button"
                            onclick="switchPosOutlet(<?= $oId ?>, '<?= esc($o['name'], 'js') ?>')"
                            class="px-3 py-1.5 rounded-full border font-bold inline-flex items-center gap-1.5 transition <?= $isCur ? esc($oTheme['pill_a']) . ' shadow-sm' : esc($oTheme['pill']) . ' hover:opacity-85' ?>">
                        <span class="w-2 h-2 rounded-full <?= $isCur ? 'bg-white' : esc($oTheme['dot']) ?>"></span>
                        <span><?= esc($o['name']) ?></span>
                        <span class="opacity-80">(<?= $oCnt ?>)</span>
                    </button>
                <?php endforeach; ?>
                <span class="ml-auto px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[10px] font-bold">
                    <i class="cil-lock-locked mr-0.5"></i><?= ld('App.fnb_single_outlet_badge') ?>
                </span>
            </div>
            <div class="flex items-center gap-2">
                <input type="text" id="pos-menu-search" oninput="filterPosMenus()" placeholder="<?= esc(ld('App.search_placeholder')) ?> — <?= esc($selOutletName) ?>..."
                       class="flex-1 px-3 py-1.5 rounded-xl border border-slate-200">
            </div>
        </div>

        <!-- Category Tabs (only categories available in selected outlet) -->
        <?php if (! empty($categories)): ?>
        <div class="flex flex-wrap gap-1.5 text-xs">
            <button type="button" onclick="selectPosCat('')" data-cat="" class="pos-cat-btn px-3 py-1.5 rounded-xl font-bold bg-pms-primary text-white"><?= ld('App.all') ?></button>
            <?php foreach ($categories as $c): ?>
                <button type="button" onclick="selectPosCat('<?= (int) $c['id'] ?>')" data-cat="<?= (int) $c['id'] ?>"
                        class="pos-cat-btn px-3 py-1.5 rounded-xl font-bold bg-white border border-slate-200 text-slate-600 hover:bg-slate-50">
                    <?= esc($c['name']) ?>
                </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Menu Grid (Strictly Selected Outlet Menus, Color-Coded by Outlet Type) -->
        <?php if (empty($menus)): ?>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-10 text-center shadow-sm">
            <div class="text-slate-400 text-xs font-semibold mb-2"><?= ld('App.no_data') ?> — <?= esc($selOutletName) ?></div>
            <a href="<?= base_url('fnb/menu-list?outlet_id=' . (int) $selected_outlet_id) ?>"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl pms-gradient font-bold text-xs">
                <i class="cil-plus"></i> <?= ld('App.fnb_add_menu') ?>
            </a>
        </div>
        <?php else: ?>
        <div id="pos-menu-grid" class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
            <?php foreach ($menus as $m): ?>
            <?php
                $mOutletId   = (int) ($m['outlet_id'] ?? $selected_outlet_id);
                $mOutletType = strtolower((string) ($m['outlet_type'] ?? $selOutletType));
                $mTheme      = $outlet_themes[$mOutletType] ?? $outlet_themes['other'];
                $mOutletName = (string) ($m['outlet_name'] ?: $selOutletName);
            ?>
            <button type="button"
                    data-cat="<?= (int) ($m['category_id'] ?? 0) ?>"
                    data-name="<?= esc(strtolower($m['name'] . ' ' . $m['code'])) ?>"
                    onclick='addToPosCart(<?= json_encode([
                        'id'           => (int) $m['id'],
                        'name'         => $m['name'],
                        'price'        => (float) $m['selling_price'],
                        'type'         => $m['item_type'],
                        'outlet_id'    => $mOutletId,
                        'outlet_name'  => $mOutletName,
                        'outlet_dot'   => $mTheme['dot'],
                    ], JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'
                    class="pos-menu-card text-left rounded-2xl border p-3 shadow-sm hover:shadow-md transition-all flex flex-col justify-between <?= esc($mTheme['card']) ?>">
                <div>
                    <!-- Outlet Color Strip Header -->
                    <div class="flex items-center justify-between gap-1 mb-1.5">
                        <span class="px-1.5 py-0.5 rounded-md text-[9px] font-black tracking-tight truncate <?= esc($mTheme['badge']) ?>">
                            <?= esc($mOutletName) ?>
                        </span>
                        <span class="text-[9.5px] font-mono text-slate-500 shrink-0"><?= esc($m['code']) ?></span>
                    </div>
                    <div class="flex items-center gap-1 mb-1">
                        <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase <?= $m['item_type'] === 'food' ? 'bg-orange-100 text-orange-700' : 'bg-cyan-100 text-cyan-800' ?>"><?= esc($m['item_type']) ?></span>
                    </div>
                    <div class="font-bold text-slate-800 text-xs leading-snug"><?= esc($m['name']) ?></div>
                    <div class="text-[10px] text-slate-500 mt-0.5"><?= esc($m['category_name'] ?? '') ?></div>
                </div>
                <div class="mt-2.5 pt-2 border-t border-black/5 flex items-center justify-between">
                    <span class="font-black text-xs <?= esc($mTheme['price']) ?>">Rp <?= number_format((float) $m['selling_price'], 0, ',', '.') ?></span>
                    <span class="w-6 h-6 rounded-lg flex items-center justify-center font-black <?= esc($mTheme['plus']) ?>">+</span>
                </div>
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Right: Order Cart & Checkout (5 cols) -->
    <?php
        $editOrderId     = $isEditMode ? (int) $editing_order['id'] : 0;
        $editExistingSub = $isEditMode ? (float) ($editing_order['subtotal'] ?? 0) : 0.0;
        $editExistingTot = $isEditMode ? (float) ($editing_order['total_amount'] ?? 0) : 0.0;
        $formAction      = $isEditMode
            ? base_url('fnb/pos-order/add-items/' . $editOrderId)
            : base_url('fnb/pos-order/store');
    ?>
    <div class="lg:col-span-5 space-y-2.5">
        <!-- Quick Open Bill Switcher -->
        <?php if (! empty($open_bills)): ?>
        <div class="bg-amber-50/90 border border-amber-200 rounded-2xl px-3.5 py-2.5 flex items-center gap-2 text-xs shadow-sm">
            <i class="cil-notes text-amber-700 text-base shrink-0"></i>
            <select id="pos-openbill-switch" onchange="switchPosOpenBill(this)"
                    class="flex-1 min-w-0 px-2.5 py-1.5 rounded-xl border border-amber-300 bg-white font-bold text-slate-800 text-xs">
                <option value="">+ <?= ld('App.fnb_new_order_mode') ?> (<?= count($open_bills) ?> <?= ld('App.fnb_open_bills') ?>)</option>
                <?php foreach ($open_bills as $ob): ?>
                    <?php
                        $obLoc = $ob['order_type'];
                        if (! empty($ob['table_no'])) $obLoc .= ' #' . $ob['table_no'];
                        elseif (! empty($ob['room_number'])) $obLoc .= ' Rm ' . $ob['room_number'];
                    ?>
                    <option value="<?= (int) $ob['id'] ?>" data-outlet-name="<?= esc($ob['outlet_name'] ?: '') ?>" <?= $editOrderId === (int) $ob['id'] ? 'selected' : '' ?>>
                        [<?= esc($ob['outlet_name'] ?: 'POS') ?>] <?= esc($ob['order_no']) ?> · <?= esc($ob['customer_name']) ?> · <?= esc($obLoc) ?> (Rp <?= number_format((float) $ob['total_amount'], 0, ',', '.') ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if ($isEditMode): ?>
                <button type="button" onclick="switchPosOutlet(<?= (int) $selected_outlet_id ?>, '<?= esc($selOutletName, 'js') ?>', true)"
                        class="px-2.5 py-1.5 rounded-xl bg-white border border-amber-300 text-amber-800 font-bold text-[10.5px] hover:bg-amber-100 shrink-0">
                    <?= ld('App.fnb_new_order_short') ?>
                </button>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <form id="form-pos-order" method="post" action="<?= $formAction ?>" class="bg-white rounded-2xl border <?= $isEditMode ? 'border-amber-400 ring-2 ring-amber-200/70' : 'border-slate-200/80' ?> shadow-sm overflow-hidden sticky top-3">
            <?= csrf_field() ?>
            <input type="hidden" name="outlet_id" value="<?= (int) $selected_outlet_id ?>">
            <input type="hidden" name="return_to" value="fnb/pos-order?outlet_id=<?= (int) $selected_outlet_id ?>">
            <input type="hidden" name="pay_action" id="pos-pay-action" value="open">

            <div class="px-4 py-3 border-b flex items-center justify-between <?= $isEditMode ? 'bg-amber-100/90 border-amber-300 text-amber-950' : esc($selOutletTheme['banner']) ?>">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0 <?= esc($selOutletTheme['dot']) ?>"></span>
                    <h3 class="font-black text-xs uppercase tracking-wider truncate">
                        <?php if ($isEditMode): ?>
                            <i class="cil-plus mr-1"></i><?= ld('App.fnb_add_to_open_bill') ?>: <?= esc($editing_order['order_no']) ?>
                        <?php else: ?>
                            <i class="cil-cart mr-1"></i><?= ld('App.fnb_current_order') ?> · <?= esc($selOutletName) ?>
                        <?php endif; ?>
                    </h3>
                </div>
                <button type="button" onclick="clearPosCart()" class="text-[10px] font-bold text-rose-600 hover:underline shrink-0"><?= ld('App.reset') ?></button>
            </div>

            <div class="p-4 space-y-3 text-xs">
                <?php if ($isEditMode): ?>
                    <!-- Active Open Bill Summary & Previously Ordered Items -->
                    <div class="rounded-xl bg-amber-50/80 border border-amber-200 p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <div class="font-bold text-amber-950">
                                <?= esc($editing_order['outlet_name']) ?> · <?= esc($editing_order['order_type']) ?>
                                <?= ! empty($editing_order['table_no']) ? ' · ' . ld('App.fnb_table') . ' ' . esc($editing_order['table_no']) : '' ?>
                                <?= ! empty($editing_order['room_number']) ? ' · ' . ld('App.room_short') . ' #' . esc($editing_order['room_number']) : '' ?>
                            </div>
                            <span class="font-mono font-black text-amber-800">Rp <?= number_format($editExistingTot, 0, ',', '.') ?></span>
                        </div>
                        <div class="border-t border-amber-200/70 pt-1.5">
                            <div class="text-[10px] font-bold uppercase text-amber-700 mb-1"><?= ld('App.fnb_existing_items') ?> (<?= count($editing_items) ?>)</div>
                            <div class="max-h-28 overflow-y-auto space-y-1 pr-1">
                                <?php foreach ($editing_items as $ei): ?>
                                    <div class="flex items-center justify-between gap-2 text-[11px] bg-white/80 rounded-lg px-2 py-1 border border-amber-100">
                                        <span class="truncate font-semibold text-slate-700">
                                            <b><?= (int) $ei['qty'] ?>x</b> <?= esc($ei['item_name']) ?>
                                            <span class="ml-1 px-1.5 py-0.2 rounded bg-slate-100 text-slate-500 text-[9px] font-bold"><?= esc($ei['kitchen_status']) ?></span>
                                        </span>
                                        <span class="font-mono text-slate-600 shrink-0">Rp <?= number_format((float) $ei['line_total'], 0, ',', '.') ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block font-bold text-slate-500 text-[10px] uppercase mb-1"><?= ld('App.type') ?></label>
                        <select name="order_type" id="pos-order-type" onchange="togglePosMode()" <?= $isEditMode ? 'disabled' : '' ?> class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl bg-white font-bold <?= $isEditMode ? 'opacity-70 bg-slate-50' : '' ?>">
                            <option value="Dine-In" <?= $default_order_type === 'Dine-In' ? 'selected' : '' ?>>Dine-In</option>
                            <option value="Room Service" <?= $default_order_type === 'Room Service' ? 'selected' : '' ?>>Room Service</option>
                            <option value="Takeaway" <?= $default_order_type === 'Takeaway' ? 'selected' : '' ?>>Takeaway</option>
                        </select>
                    </div>
                    <div id="wrap-pos-table">
                        <label class="block font-bold text-slate-500 text-[10px] uppercase mb-1"><?= ld('App.fnb_table') ?></label>
                        <select name="table_id" <?= $isEditMode ? 'disabled' : '' ?> class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl bg-white <?= $isEditMode ? 'opacity-70 bg-slate-50' : '' ?>">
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
                        <input type="number" name="pax" value="<?= $isEditMode ? (int) ($editing_order['pax'] ?? 1) : 1 ?>" min="1" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold text-slate-500 text-[10px] uppercase mb-1"><?= ld('App.hk_inhouse_room') ?> (Room Charge)</label>
                        <?php $editResId = $isEditMode ? (int) ($editing_order['reservation_id'] ?? 0) : 0; ?>
                        <select name="in_house_room" id="pos-inhouse" onchange="syncPosGuest(this)" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl bg-white">
                            <option value="">— Walk-In / Non-Resident —</option>
                            <?php foreach ($in_house_rooms as $ih): ?>
                                <?php $gName = trim((string) ($ih['guest_names'] ?: trim(($ih['first_name'] ?? '') . ' ' . ($ih['last_name'] ?? '')))); ?>
                                <option value="<?= (int) $ih['reservation_id'] ?>|<?= (int) $ih['room_id'] ?>|<?= (int) ($ih['guest_id'] ?? 0) ?>|<?= esc($gName) ?>"
                                        data-guest="<?= esc($gName) ?>"
                                        <?= $editResId > 0 && $editResId === (int) $ih['reservation_id'] ? 'selected' : '' ?>>
                                    #<?= esc($ih['room_number']) ?> — <?= esc($gName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-500 text-[10px] uppercase mb-1"><?= ld('App.guest_name') ?></label>
                        <input type="text" name="customer_name" id="pos-customer" value="<?= $isEditMode ? esc($editing_order['customer_name']) : '' ?>" placeholder="Walk-In Guest" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <!-- New Cart Items Container -->
                <?php if ($isEditMode): ?>
                    <div class="text-[10px] font-bold uppercase text-pms-primary -mb-1.5"><?= ld('App.fnb_new_items_to_add') ?></div>
                <?php endif; ?>
                <div id="pos-cart-list" class="border border-slate-200 rounded-xl divide-y divide-slate-100 max-h-56 overflow-y-auto bg-slate-50/50">
                    <div id="pos-cart-empty" class="text-center py-8 text-slate-400"><?= ld('App.fnb_cart_empty_hint') ?></div>
                </div>

                <!-- Totals -->
                <div class="bg-slate-50 rounded-xl p-3 space-y-1.5 border border-slate-200">
                    <?php if ($isEditMode): ?>
                    <div class="flex justify-between text-amber-800 font-semibold">
                        <span><?= ld('App.fnb_prev_bill_subtotal') ?></span>
                        <span class="font-mono">Rp <?= number_format($editExistingSub, 0, ',', '.') ?></span>
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span><?= ld('App.fnb_added_subtotal') ?></span>
                        <span class="font-mono font-bold">+ Rp <span id="pos-sub">0</span></span>
                    </div>
                    <?php else: ?>
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal</span>
                        <span class="font-mono font-bold">Rp <span id="pos-sub">0</span></span>
                    </div>
                    <?php endif; ?>
                    <div class="flex items-center justify-between text-slate-600">
                        <span>Discount (Rp)</span>
                        <input type="number" name="discount_amount" id="pos-disc" value="<?= $isEditMode ? (float) ($editing_order['discount_amount'] ?? 0) : 0 ?>" min="0" step="500" oninput="renderPosCart()"
                               class="w-28 px-2 py-0.5 border border-slate-200 rounded-lg text-right font-mono bg-white">
                    </div>
                    <?php if (! empty($global_tax_inclusive)): ?>
                        <div class="text-[10px] text-emerald-700 font-bold text-right">Harga Nett (Include Tax &amp; Service)</div>
                    <?php else: ?>
                        <div class="text-[10px] text-slate-400 text-right">Tax &amp; Service auto-calculated on submit (F&amp;B Setup)</div>
                    <?php endif; ?>
                    <div class="flex justify-between text-sm font-black text-slate-800 pt-1.5 border-t border-slate-200">
                        <span><?= $isEditMode ? ld('App.fnb_est_combined_total') : 'Est. Total' ?></span>
                        <span class="font-mono text-pms-primary">Rp <span id="pos-tot"><?= $isEditMode ? number_format(max(0, $editExistingSub - (float) ($editing_order['discount_amount'] ?? 0)), 0, ',', '.') : '0' ?></span></span>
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
                        <i class="<?= $isEditMode ? 'cil-plus' : 'cil-restaurant' ?> block text-sm mb-0.5"></i><?= $isEditMode ? ld('App.fnb_save_add_open') : 'Open Bill' ?>
                    </button>
                    <button type="button" onclick="submitPosOrder('pay_now')" class="py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">
                        <i class="cil-money block text-sm mb-0.5"></i><?= $isEditMode ? ld('App.fnb_add_and_pay') : 'Pay Now' ?>
                    </button>
                    <button type="button" onclick="submitPosOrder('room_charge')" class="py-2.5 rounded-xl bg-pms-primary hover:opacity-90 text-white font-bold text-[11px]">
                        <i class="cil-bed block text-sm mb-0.5"></i><?= $isEditMode ? ld('App.fnb_add_and_folio') : 'Room Folio' ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
const activePosOutletId   = <?= (int) $selected_outlet_id ?>;
const activePosOutletName = <?= json_encode($selOutletName) ?>;
const isPosEditMode       = <?= $isEditMode ? 'true' : 'false' ?>;
const currentEditOrderId  = '<?= $isEditMode ? (int) $editOrderId : '' ?>';
const existingBillSub     = <?= json_encode($editExistingSub) ?>;
const posBaseOrderUrl     = '<?= base_url('fnb/pos-order') ?>';
let posCart = [];
let activeCat = '';

function navigatePosTarget(targetUrl) {
    if (typeof loadPage === 'function') {
        loadPage(targetUrl);
    } else {
        window.location.href = targetUrl;
    }
}

function switchPosOutlet(targetOutletId, targetOutletName, forceNewBill = false) {
    if (!forceNewBill && targetOutletId === activePosOutletId && !isPosEditMode) {
        return;
    }
    const targetUrl = posBaseOrderUrl + '?outlet_id=' + targetOutletId;
    const hasPendingBill = posCart.length > 0 || isPosEditMode;

    if (!hasPendingBill) {
        navigatePosTarget(targetUrl);
        return;
    }

    const msgHtml = '<?= esc(ld('App.fnb_switch_outlet_msg'), 'js') ?>'
        .replace('{current_outlet}', '<b>' + activePosOutletName + '</b>')
        .replace('{target_outlet}', '<b>' + targetOutletName + '</b>');

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'warning',
            heightAuto: false,
            title: '<?= esc(ld('App.fnb_switch_outlet_title'), 'js') ?>',
            html: msgHtml,
            showCancelButton: true,
            confirmButtonText: '<?= esc(ld('App.fnb_switch_outlet_confirm'), 'js') ?>',
            cancelButtonText: '<?= esc(ld('App.cancel'), 'js') ?>',
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#64748b',
            customClass: {
                popup: 'rounded-2xl',
                confirmButton: 'rounded-xl px-5 py-2 font-bold text-xs',
                cancelButton: 'rounded-xl px-5 py-2 font-bold text-xs'
            }
        }).then(res => {
            if (res.isConfirmed) {
                posCart = [];
                navigatePosTarget(targetUrl);
            }
        });
    } else if (confirm(msgHtml.replace(/<[^>]+>/g, ''))) {
        posCart = [];
        navigatePosTarget(targetUrl);
    }
}

function switchPosOpenBill(sel) {
    const val = sel.value;
    const targetUrl = val
        ? (posBaseOrderUrl + '?order_id=' + val)
        : (posBaseOrderUrl + '?outlet_id=' + activePosOutletId);

    if (posCart.length === 0) {
        navigatePosTarget(targetUrl);
        return;
    }

    const opt = sel.options[sel.selectedIndex];
    const targetOutletName = (opt && opt.dataset.outletName) ? opt.dataset.outletName : activePosOutletName;
    const msgHtml = '<?= esc(ld('App.fnb_switch_outlet_msg'), 'js') ?>'
        .replace('{current_outlet}', '<b>' + activePosOutletName + '</b>')
        .replace('{target_outlet}', '<b>' + targetOutletName + '</b>');

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'warning',
            heightAuto: false,
            title: '<?= esc(ld('App.fnb_switch_outlet_title'), 'js') ?>',
            html: msgHtml,
            showCancelButton: true,
            confirmButtonText: '<?= esc(ld('App.fnb_switch_outlet_confirm'), 'js') ?>',
            cancelButtonText: '<?= esc(ld('App.cancel'), 'js') ?>',
            confirmButtonColor: '#2563eb',
            cancelButtonColor: '#64748b',
            customClass: {
                popup: 'rounded-2xl',
                confirmButton: 'rounded-xl px-5 py-2 font-bold text-xs',
                cancelButton: 'rounded-xl px-5 py-2 font-bold text-xs'
            }
        }).then(res => {
            if (res.isConfirmed) {
                posCart = [];
                navigatePosTarget(targetUrl);
            } else {
                sel.value = currentEditOrderId;
            }
        });
    } else if (confirm(msgHtml.replace(/<[^>]+>/g, ''))) {
        posCart = [];
        navigatePosTarget(targetUrl);
    } else {
        sel.value = currentEditOrderId;
    }
}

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
        posCart.push({
            id: item.id,
            name: item.name,
            price: item.price,
            outlet_name: item.outlet_name || '',
            outlet_dot: item.outlet_dot || 'bg-slate-400',
            outlet_id: item.outlet_id || 0,
            qty: 1,
            notes: ''
        });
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
        const diffWarn = (c.outlet_id > 0 && activePosOutletId > 0 && c.outlet_id !== activePosOutletId)
            ? '<span class="ml-1 px-1 py-0.2 rounded bg-amber-100 text-amber-800 text-[9px] font-black"><?= esc(ld('App.fnb_outlet_mismatch_badge'), 'js') ?></span>'
            : '';
        const row = document.createElement('div');
        row.className = 'px-3 py-2 bg-white flex items-center justify-between gap-2';
        row.innerHTML = `
            <input type="hidden" name="item_menu_id[]" value="${c.id}">
            <input type="hidden" name="item_qty[]" value="${c.qty}">
            <input type="hidden" name="item_notes[]" value="${c.notes || ''}">
            <div class="min-w-0 flex-1">
                <div class="font-bold text-slate-800 truncate flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full shrink-0 ${c.outlet_dot}"></span>
                    <span class="truncate">${c.name}</span>
                </div>
                <div class="text-[10px] text-slate-400 flex items-center flex-wrap gap-1">
                    <span class="font-semibold text-slate-500">${c.outlet_name}</span>${diffWarn}
                    <span>·</span>
                    <span class="font-mono">Rp ${c.price.toLocaleString('id-ID')} &times; ${c.qty} = <b class="text-slate-700">Rp ${line.toLocaleString('id-ID')}</b></span>
                </div>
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
    const tot  = Math.max(0, (existingBillSub + sub) - disc);
    document.getElementById('pos-sub').textContent = sub.toLocaleString('id-ID');
    document.getElementById('pos-tot').textContent = tot.toLocaleString('id-ID');
}

// Ensure empty cart resets to existingBillSub when editing an open bill
(function() {
    const origRender = renderPosCart;
    renderPosCart = function() {
        origRender();
        if (posCart.length === 0 && existingBillSub > 0) {
            const disc = parseFloat(document.getElementById('pos-disc').value || '0');
            document.getElementById('pos-tot').textContent = Math.max(0, existingBillSub - disc).toLocaleString('id-ID');
        }
    };
})();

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

window.switchPosOutlet   = switchPosOutlet;
window.switchPosOpenBill = switchPosOpenBill;
window.selectPosCat      = selectPosCat;
window.filterPosMenus    = filterPosMenus;
window.addToPosCart      = addToPosCart;
window.updateCartQty     = updateCartQty;
window.clearPosCart      = clearPosCart;
window.renderPosCart     = renderPosCart;
window.syncPosGuest      = syncPosGuest;
window.togglePosMode     = togglePosMode;
window.submitPosOrder    = submitPosOrder;
})();
</script>

<?= $this->endSection() ?>
