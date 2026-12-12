<?= $this->extend('layouts/main') ?>

<?php
    $statusBadge = [
        'Reserved'    => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'Checked-In'  => 'bg-blue-50 text-blue-700 border-blue-200',
        'Checked-Out' => 'bg-slate-100 text-slate-600 border-slate-200',
        'Cancelled'   => 'bg-rose-50 text-rose-700 border-rose-200',
        'No-Show'     => 'bg-amber-50 text-amber-700 border-amber-200',
    ];
    $sClass      = $statusBadge[$reservation['status']] ?? 'bg-slate-100 text-slate-600 border-slate-200';
    $guestName   = trim((($guest['title'] ?? '') ? $guest['title'] . '. ' : '') . ($guest['first_name'] ?? '') . ' ' . ($guest['last_name'] ?? ''));
    $allAssigned = ! empty($rooms);
    foreach ($rooms ?? [] as $rm) {
        if (empty($rm['room_id'])) {
            $allAssigned = false;
        }
    }
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?>
    <i class="cil-calendar-check mr-2"></i>
    <?= ld('App.res_detail_title') ?>: <span class="font-mono text-pms-primary"><?= esc($reservation['booking_code']) ?></span>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= base_url('front-office/reservation?tab=list') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-arrow-left"></i> <?= ld('App.back') ?>
        </a>
        <button type="button" onclick="window.print()"
                class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-print"></i> <?= ld('App.print_reg_card') ?>
        </button>

        <?php if ($reservation['status'] === 'Reserved'): ?>
            <form method="post" action="<?= base_url('front-office/reservation/check-in/' . $reservation['id']) ?>"
                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_checkin_title'), 'js') ?>', html: '<b><?= esc($guestName, 'js') ?></b> (<?= esc($reservation['booking_code'], 'js') ?>)', icon: 'question', confirmText: '<?= esc(ld('App.yes_checkin'), 'js') ?>', confirmColor: '#10b981' })">
                <?= csrf_field() ?>
                <button type="submit" <?= ! $allAssigned ? 'disabled' : '' ?>
                        class="px-3.5 py-2 rounded-xl font-bold text-xs flex items-center gap-1.5 <?= $allAssigned ? 'bg-emerald-600 text-white hover:opacity-90' : 'bg-slate-100 text-slate-400 cursor-not-allowed' ?>"
                        title="<?= ! $allAssigned ? esc(ld('App.err_res_assign_first')) : '' ?>">
                    <i class="cil-check-circle"></i> <?= ld('App.process_checkin') ?>
                </button>
            </form>
            <form method="post" action="<?= base_url('front-office/reservation/no-show/' . $reservation['id']) ?>"
                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_noshow_title'), 'js') ?>', html: '<b><?= esc($reservation['booking_code'], 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_continue'), 'js') ?>', confirmColor: '#f59e0b' })">
                <?= csrf_field() ?>
                <button type="submit" class="px-3 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 hover:bg-amber-100 font-bold text-xs">
                    <?= ld('App.mark_noshow') ?>
                </button>
            </form>
            <button type="button" onclick="pmsOpenModal('modal-cancel-res')"
                    class="px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 font-bold text-xs flex items-center gap-1">
                <i class="cil-ban"></i> <?= ld('App.cancel_reservation') ?>
            </button>
        <?php elseif ($reservation['status'] === 'Checked-In'): ?>
            <a href="<?= base_url('front-office/folio/' . $reservation['id']) ?>"
               class="px-3.5 py-2 rounded-xl bg-pms-primary text-white font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
                <i class="cil-wallet"></i> <?= ld('App.view_folio') ?>
            </a>
            <?php if (! empty($can_checkout)): ?>
                <form method="post" action="<?= base_url('front-office/reservation/check-out/' . $reservation['id']) ?>"
                      onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_checkout_title'), 'js') ?>', html: '<b><?= esc($guestName, 'js') ?></b>', icon: 'warning', confirmText: '<?= esc(ld('App.yes_checkout'), 'js') ?>', confirmColor: '#ef4444', danger: true })">
                    <?= csrf_field() ?>
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-600 text-white font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
                        <i class="cil-account-logout"></i> <?= ld('App.process_checkout') ?>
                    </button>
                </form>
            <?php else: ?>
                <button type="button" disabled
                        title="<?= esc(! empty($co_block_reason) ? $co_block_reason : ld('App.co_blocked_folio_hint')) ?>"
                        class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-400 border border-slate-200 font-bold text-xs cursor-not-allowed flex items-center gap-1.5">
                    <i class="cil-lock-locked"></i> <?= ld('App.process_checkout') ?>
                </button>
            <?php endif; ?>
        <?php elseif (in_array($reservation['status'], ['Cancelled', 'No-Show'], true)): ?>
            <form method="post" action="<?= base_url('front-office/reservation/restore/' . $reservation['id']) ?>"
                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_restore_title'), 'js') ?>', html: '<b><?= esc($reservation['booking_code'], 'js') ?></b>', icon: 'question', confirmText: '<?= esc(ld('App.yes_restore'), 'js') ?>', confirmColor: '#10b981' })">
                <?= csrf_field() ?>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
                    <i class="cil-reload"></i> <?= ld('App.restore_reservation') ?>
                </button>
            </form>
        <?php endif; ?>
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

<?php if (! empty($guest['is_blacklisted'])): ?>
<div class="mb-4 bg-rose-50 border border-rose-300 text-rose-800 rounded-xl px-4 py-3 text-xs flex items-center gap-2.5">
    <i class="cil-ban text-lg text-rose-600"></i>
    <div>
        <div class="font-bold"><?= ld('App.guest_blacklist_alert') ?></div>
        <?php if (! empty($guest['blacklist_reason'])): ?>
            <div class="text-[11px] text-rose-700"><?= esc($guest['blacklist_reason']) ?></div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Top Info Strip (Clean Compact Grid) -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4 text-xs">
    <!-- Booking Info -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 space-y-2">
        <div class="flex items-center justify-between">
            <span class="font-mono font-bold text-sm text-pms-primary"><?= esc($reservation['booking_code']) ?></span>
            <div class="flex items-center gap-1.5">
                <?php if (! empty($reservation['is_group'])): ?>
                    <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black"><?= esc(ld('App.group_type')) ?></span>
                <?php else: ?>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold"><?= esc(ld('App.personal_type')) ?></span>
                <?php endif; ?>
                <span class="px-2.5 py-0.5 rounded-full border text-[10px] font-bold <?= $sClass ?>"><?= esc($reservation['status']) ?></span>
            </div>
        </div>
        <div class="flex justify-between text-slate-600">
            <span><?= ld('App.stay_dates') ?></span>
            <b class="text-slate-800"><?= date('d M', strtotime($reservation['check_in_date'])) ?> &rarr; <?= date('d M Y', strtotime($reservation['check_out_date'])) ?> (<?= (int) $nights ?> <?= ld('App.nights_unit') ?>)</b>
        </div>
        <div class="flex justify-between text-slate-600">
            <span><?= ld('App.booking_source') ?></span>
            <b class="text-slate-800"><?= esc($reservation['source']) ?></b>
        </div>
        <?php if (! empty($reservation['company_name'])): ?>
        <div class="flex justify-between text-slate-600">
            <span><?= ld('App.company_name') ?></span>
            <b class="text-slate-800"><?= esc($reservation['company_name']) ?></b>
        </div>
        <?php endif; ?>
        <div class="flex justify-between text-slate-600">
            <span><?= ld('App.pax_col') ?></span>
            <b class="text-slate-800"><?= (int) $reservation['adults'] ?> <?= ld('App.adults') ?> / <?= (int) $reservation['children'] ?> <?= ld('App.children') ?></b>
        </div>
        <?php if (! empty($reservation['group_name'])): ?>
        <div class="flex justify-between text-indigo-700 pt-1 border-t border-slate-100">
            <span><?= ld('App.group_name') ?></span>
            <b><?= esc($reservation['group_name']) ?></b>
        </div>
        <?php endif; ?>
    </div>

    <!-- Guest Info -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 space-y-2">
        <div class="font-bold text-slate-800 text-sm flex items-center gap-1.5">
            <i class="cil-user text-pms-primary"></i> <?= esc($guestName) ?>
        </div>
        <div class="text-slate-600"><i class="cil-phone mr-1.5 text-slate-400"></i><?= esc($guest['phone'] ?? '—') ?></div>
        <div class="text-slate-600"><i class="cil-envelope-closed mr-1.5 text-slate-400"></i><?= esc($guest['email'] ?: '—') ?></div>
        <div class="text-slate-600">
            <i class="cil-credit-card mr-1.5 text-slate-400"></i>
            <?= esc(($guest['id_type'] ?: 'ID') . ': ' . ($guest['id_number'] ?: '—')) ?>
        </div>
        <?php if (! empty($reservation['special_requests'])): ?>
        <div class="pt-1 border-t border-slate-100 text-[11px] text-amber-700">
            <b><?= ld('App.special_requests') ?>:</b> <?= esc($reservation['special_requests']) ?>
        </div>
        <?php endif; ?>
        <?php if (! empty($reservation['checkin_remark'])): ?>
        <div class="pt-1 border-t border-slate-100 text-[11px] text-sky-700">
            <b><?= ld('App.checkin_remark_label') ?>:</b> <?= esc($reservation['checkin_remark']) ?>
        </div>
        <?php endif; ?>
        <?php if (! empty($reservation['cashier_remark'])): ?>
        <div class="pt-1 border-t border-slate-100 text-[11px] text-indigo-700">
            <b><?= ld('App.cashier_remark_label') ?>:</b> <?= esc($reservation['cashier_remark']) ?>
        </div>
        <?php endif; ?>
        <div class="pt-1">
            <button type="button" onclick="pmsOpenModal('modal-res-remarks')"
                    class="text-[11px] font-bold text-pms-primary hover:underline inline-flex items-center gap-1">
                <i class="cil-pencil"></i> <?= ld('App.res_edit_remarks') ?>
            </button>
        </div>
    </div>

    <!-- Financial Summary -->
    <?php
        $discAmt  = (float) ($reservation['discount_amount'] ?? 0);
        $netTotal = (float) ($reservation['total_amount'] ?? 0);
        $grossAmt = $netTotal + $discAmt;
    ?>
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 space-y-2">
        <?php if ((float) ($reservation['tax_amount'] ?? 0) > 0): ?>
        <div class="flex justify-between text-slate-600">
            <span><?= ld('App.tax_and_service') ?></span>
            <b>Rp <?= number_format((float) $reservation['tax_amount'], 0, ',', '.') ?></b>
        </div>
        <?php else: ?>
        <div class="text-[11px] text-emerald-700 font-semibold">
            <i class="cil-check-circle mr-1"></i><?= ld('App.tax_included_badge') ?>
        </div>
        <?php endif; ?>
        <div class="flex justify-between text-slate-800 font-bold text-sm pt-1 border-t border-slate-100">
            <span><?= ld('App.total_amount') ?></span>
            <span class="text-pms-primary">Rp <?= number_format($grossAmt, 0, ',', '.') ?></span>
        </div>
        <?php if ($discAmt > 0): ?>
        <div class="flex justify-between text-slate-600">
            <span><?= ld('App.discount_amount') ?></span>
            <b class="text-rose-600">- Rp <?= number_format($discAmt, 0, ',', '.') ?></b>
        </div>
        <?php endif; ?>
        <div class="flex justify-between text-slate-600">
            <span><?= ld('App.paid_amount') ?></span>
            <b class="text-emerald-600">Rp <?= number_format((float) $reservation['paid_amount'], 0, ',', '.') ?></b>
        </div>
        <div class="flex justify-between text-slate-700 font-bold pt-1 border-t border-slate-100">
            <span><?= ld('App.balance_amount') ?></span>
            <span class="<?= (float) $reservation['balance_amount'] > 0 ? 'text-rose-600' : 'text-emerald-600' ?>">
                Rp <?= number_format((float) $reservation['balance_amount'], 0, ',', '.') ?>
            </span>
        </div>
    </div>
</div>

<!-- Booked Rooms & Room Assignment Row Table -->
<?php
    $isId = service('request')->getLocale() === 'id';
    $canEditSchedule = in_array($reservation['status'], ['Reserved', 'Checked-In'], true);
?>
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
        <h3 class="font-bold text-slate-800 text-xs uppercase tracking-wider">
            <i class="cil-bed mr-1.5 text-pms-primary"></i><?= ld('App.rooms_booked') ?> &amp; <?= ld('App.room_assignment') ?>
        </h3>
        <div class="flex items-center gap-2">
            <?php if ($canEditSchedule && count($rooms ?? []) > 1): ?>
                <button type="button" onclick="openDailyRateModal(0, 'all_rooms')"
                        class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 font-bold text-[11px] inline-flex items-center gap-1">
                    <i class="cil-calendar"></i> <?= $isId ? 'Atur Tarif/Malam (Semua Kamar)' : 'Set Daily Rates (All Rooms)' ?>
                </button>
            <?php endif; ?>
            <span class="text-[11px] font-bold text-slate-500"><?= count($rooms ?? []) ?> <?= ld('App.rooms_unit') ?></span>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3 w-10">#</th>
                    <th class="py-2.5 px-3"><?= ld('App.room_type_short') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.rate_plan_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.pax_col') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.price_per_night') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.assigned_room') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <?php if ($canEditSchedule): ?>
                        <th class="py-2.5 px-3 text-right"><?= ld('App.actions') ?></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php $no = 1; ?>
                <?php foreach ($rooms ?? [] as $rm): ?>
                <?php
                    $availList = $avail_by_type[(int) $rm['room_type_id']] ?? [];
                    $rmSched   = $daily_schedules[(int) $rm['id']] ?? [];
                    $hasOv     = ! empty(array_filter($rmSched, static fn ($s) => ! empty($s['is_override'])));
                ?>
                <tr class="hover:bg-slate-50/70">
                    <td class="py-2.5 px-3 text-slate-400"><?= $no++ ?></td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800"><?= esc($rm['room_type_name'] ?? '—') ?></div>
                        <?php if (! empty($rm['guest_names'])): ?>
                            <div class="text-[10px] text-slate-400"><?= esc($rm['guest_names']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if (! empty($rm['room_rate_code'])): ?>
                            <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($rm['room_rate_code']) ?></span>
                            <div class="text-[10px] text-slate-400 mt-0.5"><?= esc($rm['rate_plan_name'] ?: $rm['room_rate_name']) ?></div>
                        <?php elseif (! empty($rm['rate_plan_code'])): ?>
                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-mono font-bold text-[10px]"><?= esc($rm['rate_plan_code']) ?></span>
                        <?php else: ?>
                            <span class="text-slate-400">—</span>
                        <?php endif; ?>
                        <?php if ($hasOv && count($rmSched) > 0): ?>
                            <div class="mt-1 flex flex-wrap gap-1">
                                <?php foreach ($rmSched as $ns): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200/80 text-[9.5px] font-mono font-bold">
                                        <?= date('d/m', strtotime($ns['stay_date'])) ?>: <?= esc($ns['room_rate_code'] ?: 'Custom') ?> (Rp <?= number_format((float) $ns['price_per_night'], 0, ',', '.') ?>)
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-slate-600"><?= (int) $rm['adults'] ?>A / <?= (int) $rm['children'] ?>C</td>
                    <td class="py-2.5 px-3 text-right font-bold text-slate-800 whitespace-nowrap">
                        Rp <?= number_format((float) $rm['price_per_night'], 0, ',', '.') ?>
                        <?php if ($hasOv): ?>
                            <div class="text-[9.5px] font-normal text-indigo-600"><?= $isId ? 'Rata-rata/mlm' : 'Avg/night' ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <?php if ($reservation['status'] === 'Reserved'): ?>
                            <form method="post" action="<?= base_url('front-office/reservation/assign-room') ?>" class="flex items-center gap-1.5">
                                <?= csrf_field() ?>
                                <input type="hidden" name="reservation_room_id" value="<?= (int) $rm['id'] ?>">
                                <select name="room_id" required class="px-2.5 py-1 text-xs bg-white border border-slate-200 rounded-lg">
                                    <?php if (empty($availList) && empty($rm['room_id'])): ?>
                                        <option value=""><?= ld('App.no_avail_room_type') ?></option>
                                    <?php else: ?>
                                        <option value=""><?= ld('App.select_available_room') ?></option>
                                    <?php endif; ?>
                                    <?php if (! empty($rm['room_id']) && ! empty($rm['room_number'])): ?>
                                        <option value="<?= (int) $rm['room_id'] ?>" selected>#<?= esc($rm['room_number']) ?> (Assigned)</option>
                                    <?php endif; ?>
                                    <?php foreach ($availList as $av): ?>
                                        <?php if ((int) $av['id'] === (int) ($rm['room_id'] ?? 0)) continue; ?>
                                        <option value="<?= (int) $av['id'] ?>">#<?= esc($av['room_number']) ?> (<?= esc($av['status_code']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="px-2.5 py-1 bg-pms-primary text-white font-bold text-[11px] rounded-lg hover:opacity-90">
                                    <?= ld('App.assign_room_btn') ?>
                                </button>
                            </form>
                        <?php elseif (! empty($rm['room_number'])): ?>
                            <span class="px-2 py-0.5 rounded-md bg-slate-800 text-white font-mono font-bold text-[11px]">#<?= esc($rm['room_number']) ?></span>
                        <?php else: ?>
                            <span class="text-slate-400 italic"><?= ld('App.not_assigned') ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700"><?= esc($rm['status']) ?></span>
                    </td>
                    <?php if ($canEditSchedule): ?>
                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                        <div class="inline-flex items-center gap-1">
                            <button type="button"
                                    onclick="openDailyRateModal(<?= (int) $rm['id'] ?>, 'single')"
                                    class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 font-bold text-[11px] inline-flex items-center gap-1"
                                    title="<?= $isId ? 'Atur tarif & breakdown berbeda per malam' : 'Set different rate & breakdown per night' ?>">
                                <i class="cil-calendar"></i> <?= $isId ? 'Tarif/Malam' : 'Daily Rate' ?>
                            </button>
                            <?php if ($reservation['status'] === 'Reserved'): ?>
                            <button type="button"
                                    onclick="openEditResRoomModal(<?= (int) $rm['id'] ?>, <?= (int) $rm['room_type_id'] ?>, <?= (int) ($rm['room_rate_id'] ?? 0) ?>, <?= (int) ($rm['adults'] ?? 1) ?>, <?= (int) ($rm['children'] ?? 0) ?>, '<?= esc((string) ($rm['guest_names'] ?? ''), 'js') ?>')"
                                    class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 font-bold text-[11px] inline-flex items-center gap-1"
                                    title="<?= esc(ld('App.res_edit_room_btn')) ?>">
                                <i class="cil-pencil"></i> <?= ld('App.res_edit_room_btn') ?>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal: Daily Rate Schedule (Atur Tarif & Breakdown Berbeda per Malam) -->
<div id="modal-daily-rates" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-indigo-50/70 shrink-0">
            <div>
                <h3 id="dr-modal-title" class="font-black text-slate-800 text-sm flex items-center gap-1.5">
                    <i class="cil-calendar text-indigo-600"></i>
                    <span><?= $isId ? 'Jadwal Tarif & Breakdown per Malam' : 'Daily Rate & Breakdown Schedule' ?></span>
                </h3>
                <div id="dr-modal-subtitle" class="text-[11px] text-slate-500 mt-0.5"></div>
            </div>
            <button type="button" onclick="pmsCloseModal('modal-daily-rates')" class="text-slate-400 hover:text-slate-700"><i class="cil-x text-base"></i></button>
        </div>

        <form id="form-daily-rates" method="post" action="<?= base_url('front-office/reservation/save-daily-rates/' . (int) $reservation['id']) ?>" class="flex flex-col flex-1 min-h-0">
            <?= csrf_field() ?>
            <input type="hidden" name="apply_mode" id="dr-apply-mode" value="single">
            <input type="hidden" name="reservation_room_id" id="dr-rr-id" value="">

            <div class="p-5 overflow-y-auto flex-1 space-y-3 text-xs">
                <div class="p-2.5 rounded-xl bg-blue-50/70 border border-blue-200/80 text-[11px] text-blue-800 flex items-start gap-2">
                    <i class="cil-info text-sm text-blue-600 shrink-0 mt-0.5"></i>
                    <span id="dr-mode-hint">
                        <?= $isId
                            ? 'Pilih Room Rate berbeda untuk tiap tanggal menginap (misal Malam 1 Fullboard, Malam 2 Room Breakfast). Saat Night Audit Running per malam, Jurnal USALI otomatis memecah breakdown sesuai paket tanggal tersebut.'
                            : 'Pick a different Room Rate for each stay night (e.g. Night 1 Fullboard, Night 2 Bed & Breakfast). During Night Audit, USALI journals automatically split each night according to that night\'s package breakdown.' ?>
                    </span>
                </div>

                <div class="overflow-x-auto border border-slate-200 rounded-xl">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                            <tr>
                                <th class="px-3 py-2 w-36"><?= $isId ? 'Tanggal Malam' : 'Stay Night' ?></th>
                                <th class="px-3 py-2 min-w-[230px]"><?= $isId ? 'Room Rate (Paket Malam Ini)' : 'Room Rate (Package)' ?></th>
                                <th class="px-3 py-2 min-w-[180px]"><?= $isId ? 'Preview Breakdown' : 'Breakdown Preview' ?></th>
                                <th class="px-3 py-2 w-36 text-right"><?= $isId ? 'Harga / Malam (Rp)' : 'Price / Night' ?></th>
                            </tr>
                        </thead>
                        <tbody id="dr-tbody" class="divide-y divide-slate-100"></tbody>
                    </table>
                </div>
            </div>

            <div class="px-5 py-3 border-t border-slate-100 bg-slate-50 flex flex-wrap items-center justify-between gap-2 shrink-0 text-xs">
                <div id="dr-total-wrap" class="font-bold text-slate-700">
                    <?= $isId ? 'Total Kamar Ini:' : 'Room Stay Total:' ?>
                    <span id="dr-total-val" class="font-mono font-black text-pms-primary text-sm ml-1">Rp 0</span>
                </div>
                <div class="flex items-center gap-2 ml-auto">
                    <button type="button" onclick="pmsCloseModal('modal-daily-rates')" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-600 font-bold hover:bg-slate-100">
                        <?= ld('App.cancel') ?>
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold inline-flex items-center gap-1.5">
                        <i class="cil-check"></i> <?= $isId ? 'Simpan Jadwal Tarif' : 'Save Daily Schedule' ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Room Type / Rate -->
<div id="modal-edit-res-room" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-1.5">
                <i class="cil-bed text-pms-primary"></i> <?= ld('App.res_edit_room_title') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-edit-res-room')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form method="post" id="form-edit-res-room" action="" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-[11px] flex items-start gap-2">
                <i class="cil-info text-amber-600 mt-0.5"></i>
                <span><?= ld('App.res_edit_room_hint') ?></span>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.room_type') ?> <span class="text-rose-500">*</span></label>
                <select name="room_type_id" id="edit-rr-type" required onchange="onEditResRoomTypeChange()"
                        class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                    <?php
                    $bizTodayStr = ! empty($active_business_date) ? (string) $active_business_date : date('Y-m-d');
                    $isTodayCi = ($reservation['check_in_date'] <= $bizTodayStr);
                    foreach ($room_types ?? [] as $rt):
                        $av = $availability_map[(int) $rt['id']] ?? null;
                        $avLabel = '';
                        if ($av) {
                            if ((int) $av['total_rooms'] <= 0) {
                                $avLabel = ' — [' . ld('App.avail_sold_out') . ' / 0]';
                            } elseif ((int) $av['available'] <= 0) {
                                $avLabel = ' — [' . ld('App.avail_sold_out') . ' 0/' . (int) $av['total_rooms'] . ']';
                            } else {
                                $avLabel = ' (' . str_replace(['{avail}', '{total}'], [(int) $av['available'], (int) $av['total_rooms']], ld('App.avail_left_tag'));
                                if ($isTodayCi) {
                                    $avLabel .= ' • ' . str_replace('{vr}', (int) $av['vr_ready'], ld('App.avail_vr_ready_tag'));
                                }
                                $avLabel .= ')';
                            }
                        }
                    ?>
                        <option value="<?= (int) $rt['id'] ?>"><?= esc($rt['code'] . ' — ' . $rt['name'] . $avLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <div id="edit-rr-avail-box" class="hidden mt-2"></div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.select_room_rate') ?></label>
                <select name="room_rate_id" id="edit-rr-rate"
                        class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.custom_rate_opt') ?></label>
                    <input type="number" name="custom_price" id="edit-rr-custom" min="0" step="5000" placeholder="Otomatis dari Master Tarif"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.discount_amount') ?></label>
                    <input type="number" name="discount_amount" id="edit-rr-discount" min="0" step="5000" value="<?= (float) ($reservation['discount_amount'] ?? 0) ?>"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.adults') ?></label>
                    <input type="number" name="adults" id="edit-rr-adults" min="1" value="1"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.children') ?></label>
                    <input type="number" name="children" id="edit-rr-children" min="0" value="0"
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.guest_occupant_opt') ?></label>
                <input type="text" name="guest_names" id="edit-rr-guests"
                       class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-edit-res-room')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl pms-gradient text-white font-bold shadow hover:opacity-95"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Edit Remarks -->
<div id="modal-res-remarks" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm"><i class="cil-notes mr-1.5 text-pms-primary"></i><?= ld('App.res_edit_remarks') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-res-remarks')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('front-office/reservation/update-remarks/' . $reservation['id']) ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.booking_source') ?> <span class="text-rose-500">*</span></label>
                    <select name="source" required class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value=""><?= esc(ld('App.select_booking_source')) ?></option>
                        <?php
                        $curSrc  = (string) ($reservation['source'] ?? '');
                        $srcOpts = $booking_sources ?? [];
                        if ($curSrc !== '' && ! in_array($curSrc, $srcOpts, true)) {
                            $srcOpts[] = $curSrc;
                        }
                        foreach ($srcOpts as $so):
                        ?>
                            <option value="<?= esc($so) ?>" <?= $curSrc === $so ? 'selected' : '' ?>><?= esc($so) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="font-bold text-slate-600"><?= ld('App.company_name') ?></label>
                        <a href="<?= base_url('front-office/company?new=1') ?>" target="_blank"
                           class="text-[10px] font-bold text-pms-primary hover:underline inline-flex items-center gap-0.5">
                            + <?= esc(ld('App.fo_add_company')) ?> <i class="cil-external-link"></i>
                        </a>
                    </div>
                    <select name="fo_company_id"
                            onchange="document.getElementById('res-edit-company-name').value = this.options[this.selectedIndex]?.getAttribute('data-name') || ''"
                            class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                        <option value="0" data-name="">— <?= esc(ld('App.none')) ?> —</option>
                        <?php $curFcId = (int) ($reservation['fo_company_id'] ?? 0); ?>
                        <?php foreach ($fo_companies ?? [] as $fc): ?>
                            <option value="<?= (int) $fc['id'] ?>" data-name="<?= esc($fc['name']) ?>" <?= $curFcId === (int) $fc['id'] ? 'selected' : '' ?>>
                                [<?= esc($fc['code']) ?>] <?= esc($fc['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="company_name" id="res-edit-company-name" value="<?= esc($reservation['company_name'] ?? '') ?>">
                </div>
            </div>
            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-slate-700"><?= ld('App.booking_type_label') ?></span>
                    <div class="inline-flex items-center gap-3">
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="radio" name="is_group" value="0" <?= empty($reservation['is_group']) ? 'checked' : '' ?>
                                   onchange="document.getElementById('res-edit-group-wrap').classList.add('hidden')">
                            <span class="font-semibold text-slate-700"><?= ld('App.personal_type') ?></span>
                        </label>
                        <label class="inline-flex items-center gap-1 cursor-pointer">
                            <input type="radio" name="is_group" value="1" <?= ! empty($reservation['is_group']) ? 'checked' : '' ?>
                                   onchange="document.getElementById('res-edit-group-wrap').classList.remove('hidden')">
                            <span class="font-semibold text-indigo-700"><?= ld('App.group_type') ?></span>
                        </label>
                    </div>
                </div>
                <div id="res-edit-group-wrap" class="<?= empty($reservation['is_group']) ? 'hidden' : '' ?>">
                    <label class="block font-bold text-slate-600 mb-1"><?= ld('App.group_name') ?></label>
                    <input type="text" name="group_name" value="<?= esc($reservation['group_name'] ?? '') ?>" placeholder="Nama Grup / Rombongan..."
                           class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.checkin_remark_label') ?></label>
                <textarea name="checkin_remark" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl"><?= esc($reservation['checkin_remark'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.cashier_remark_label') ?></label>
                <textarea name="cashier_remark" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl"><?= esc($reservation['cashier_remark'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.special_requests') ?></label>
                <textarea name="special_requests" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl"><?= esc($reservation['special_requests'] ?? '') ?></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-res-remarks')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl pms-gradient text-white font-bold shadow"><?= ld('App.save') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Cancel Reservation -->
<div id="modal-cancel-res" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-rose-50">
            <h3 class="font-bold text-rose-800 text-sm"><i class="cil-ban mr-1.5"></i><?= ld('App.cancel_reservation') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-cancel-res')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <form method="post" action="<?= base_url('front-office/reservation/cancel/' . $reservation['id']) ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <p class="text-slate-600"><?= ld('App.booking_code') ?>: <b class="font-mono text-slate-800"><?= esc($reservation['booking_code']) ?></b></p>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.cancel_reason') ?> <span class="text-rose-500">*</span></label>
                <textarea name="cancel_reason" rows="3" required class="w-full px-3 py-2 border border-slate-200 rounded-xl resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-cancel-res')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 text-white font-bold hover:opacity-90"><?= ld('App.yes_cancel_res') ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    var allRates = <?= json_encode($room_rates ?? []) ?>;
    var availMap = <?= json_encode($availability_map ?? []) ?>;
    var isTodayCi = <?= json_encode($reservation['check_in_date'] <= (! empty($active_business_date) ? (string) $active_business_date : date('Y-m-d'))) ?>;
    var rateNotSetTxt = <?= json_encode(ld('App.rate_not_set')) ?>;
    var avI18n = {
        noPhysical: <?= json_encode(ld('App.avail_no_physical_room')) ?>,
        soldOutMsg: <?= json_encode(ld('App.avail_sold_out_msg')) ?>,
        okMsg: <?= json_encode(ld('App.avail_ok_msg')) ?>,
        noVrToday: <?= json_encode(ld('App.avail_no_vr_today_msg')) ?>,
        vrTag: <?= json_encode(ld('App.avail_vr_ready_tag')) ?>
    };

    function fmtRp(n) {
        return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
    }

    function renderEditAvail(roomTypeId) {
        var box = document.getElementById('edit-rr-avail-box');
        if (!box) return;
        var av = availMap[roomTypeId];
        if (!av) { box.className = 'hidden mt-2'; return; }
        var total = parseInt(av.total_rooms || 0, 10);
        var avail = parseInt(av.available || 0, 10);
        var vr    = parseInt(av.vr_ready || 0, 10);
        var vcvd  = parseInt(av.vc_vd_rooms || 0, 10);

        if (total <= 0) {
            box.className = 'mt-2 px-2.5 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold';
            box.textContent = avI18n.noPhysical;
        } else if (avail <= 0) {
            box.className = 'mt-2 px-2.5 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold';
            box.textContent = avI18n.soldOutMsg.replace('{total}', total);
        } else if (isTodayCi && vr <= 0) {
            box.className = 'mt-2 px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold';
            box.textContent = avI18n.okMsg.replace('{avail}', avail).replace('{total}', total) + ' — ' + avI18n.noVrToday.replace('{vcvd}', vcvd);
        } else {
            var msg = avI18n.okMsg.replace('{avail}', avail).replace('{total}', total);
            if (isTodayCi) msg += ' (' + avI18n.vrTag.replace('{vr}', vr) + ')';
            box.className = 'mt-2 px-2.5 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-bold';
            box.textContent = msg;
        }
    }

    function populateEditRates(roomTypeId, selectedRateId) {
        var sel = document.getElementById('edit-rr-rate');
        if (!sel) return;
        var filtered = allRates.filter(function(r) {
            return Number(r.room_type_id) === Number(roomTypeId);
        });
        if (!filtered.length) {
            sel.innerHTML = '<option value="">-- ' + rateNotSetTxt + ' --</option>';
            return;
        }
        sel.innerHTML = filtered.map(function(r) {
            var globalNett = <?= ! empty($global_tax_inclusive) ? 'true' : 'false' ?>;
            var tag = (parseInt(r.is_tax_inclusive || 0, 10) === 1 || globalNett) ? 'Nett' : '++';
            var isSel = (Number(r.id) === Number(selectedRateId)) ? ' selected' : '';
            return '<option value="' + r.id + '"' + isSel + '>' + r.code + ' — ' + r.name + ' (WD ' + fmtRp(r.weekday_rate) + ' / WE ' + fmtRp(r.weekend_rate) + ' ' + tag + ')</option>';
        }).join('');
    }

    window.onEditResRoomTypeChange = function() {
        var typeSel = document.getElementById('edit-rr-type');
        if (typeSel) {
            populateEditRates(typeSel.value, 0);
            renderEditAvail(typeSel.value);
        }
    };

    window.openEditResRoomModal = function(rrId, roomTypeId, roomRateId, adults, children, guestNames) {
        var form = document.getElementById('form-edit-res-room');
        if (form) form.action = '<?= base_url('front-office/reservation/update-room') ?>/' + rrId;
        var typeSel = document.getElementById('edit-rr-type');
        if (typeSel) typeSel.value = String(roomTypeId);
        populateEditRates(roomTypeId, roomRateId);
        renderEditAvail(roomTypeId);
        document.getElementById('edit-rr-custom').value = '';
        var discEl = document.getElementById('edit-rr-discount');
        if (discEl) discEl.value = <?= json_encode((float) ($reservation['discount_amount'] ?? 0)) ?>;
        document.getElementById('edit-rr-adults').value = adults || 1;
        document.getElementById('edit-rr-children').value = children || 0;
        document.getElementById('edit-rr-guests').value = guestNames || '';
        pmsOpenModal('modal-edit-res-room');
    };

    var m = document.getElementById('modal-cancel-res');
    if (m) m.onclick = function(e) { if (e.target === m) pmsCloseModal('modal-cancel-res'); };

    // =========================================================================
    // Daily Rate Schedule Modal (Per-Night Different Room Rate & Breakdown)
    // =========================================================================
    var drIsId            = <?= json_encode($isId) ?>;
    var drRoomsData       = <?= json_encode($rooms ?? []) ?>;
    var drDailySchedules  = <?= json_encode($daily_schedules ?? []) ?>;
    var drStayDates       = <?= json_encode($stay_dates ?? []) ?>;
    var drMasterRates     = <?= json_encode($master_rates ?? []) ?>;
    var drBreakdownsByRr  = <?= json_encode($room_rate_breakdowns ?? []) ?>;
    var drCurrentMode     = 'single';
    var drCurrentRoomType = 0;

    function drFormatDateLabel(iso) {
        var d = new Date(iso + 'T00:00:00');
        var daysId = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        var daysEn = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        var dow = d.getDay();
        var isWe = (dow === 5 || dow === 6);
        var dayNm = (drIsId ? daysId : daysEn)[dow];
        var dd = String(d.getDate()).padStart(2, '0');
        var mm = String(d.getMonth() + 1).padStart(2, '0');
        var badge = isWe
            ? '<span class="px-1.5 py-0.2 rounded bg-sky-50 text-sky-700 text-[9px] font-black ml-1">WE</span>'
            : '<span class="px-1.5 py-0.2 rounded bg-slate-100 text-slate-500 text-[9px] font-bold ml-1">WD</span>';
        return { html: '<div class="font-mono font-bold text-slate-800">' + dd + '/' + mm + '/' + d.getFullYear() + '</div><div class="text-[10px] text-slate-500">' + dayNm + badge + '</div>', isWe: isWe };
    }

    function drRenderBreakdownHtml(rateId) {
        var list = drBreakdownsByRr[String(rateId)] || [];
        if (!list.length) {
            return '<span class="text-[10px] text-slate-400 italic">' + (drIsId ? '100% Room Revenue' : '100% Room Revenue') + '</span>';
        }
        return '<div class="flex flex-wrap gap-1">' + list.map(function(pk) {
            var q = Math.max(1, parseInt(pk.qty || 1, 10));
            var lbl = (q > 1 ? q + '× ' : '') + (pk.pkg_name || pk.pkg_code || 'Pkg');
            var val = parseInt(pk.is_percentage || 0, 10) === 1 ? (Number(pk.amount) * q + '%') : fmtRp(Number(pk.amount) * q);
            return '<span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200/80 text-[9.5px] font-semibold">' + lbl + ' ' + val + '</span>';
        }).join('') + '</div>';
    }

    window.drOnRateChange = function(sel) {
        var tr = sel.closest('tr.dr-night-row');
        if (!tr) return;
        var dt   = tr.dataset.date;
        var isWe = tr.dataset.isWe === '1';
        var rid  = parseInt(sel.value || '0', 10);

        var brEl = tr.querySelector('.dr-br-preview');
        if (brEl) brEl.innerHTML = drRenderBreakdownHtml(rid);

        if (drCurrentMode === 'single') {
            var match = allRates.find(function(r) {
                return Number(r.id) === rid && Number(r.room_type_id) === Number(drCurrentRoomType);
            });
            var priceInp = tr.querySelector('.dr-price-inp');
            if (match && priceInp) {
                var wd = parseFloat(match.weekday_rate || 0);
                var we = parseFloat(match.weekend_rate || wd);
                priceInp.value = isWe ? (we > 0 ? we : wd) : wd;
            }
            drRecalcTotal();
        }
    };

    window.drRecalcTotal = function() {
        var sum = 0;
        document.querySelectorAll('#dr-tbody .dr-price-inp').forEach(function(inp) {
            sum += Math.max(0, parseFloat(inp.value || 0));
        });
        var el = document.getElementById('dr-total-val');
        if (el) el.textContent = fmtRp(sum);
    };

    window.openDailyRateModal = function(rrId, mode) {
        drCurrentMode = (mode === 'all_rooms') ? 'all_rooms' : 'single';
        document.getElementById('dr-apply-mode').value = drCurrentMode;
        document.getElementById('dr-rr-id').value = rrId ? String(rrId) : '';

        var tbody = document.getElementById('dr-tbody');
        var totalWrap = document.getElementById('dr-total-wrap');
        var subEl = document.getElementById('dr-modal-subtitle');

        var sched = [];
        var rateChoices = [];

        if (drCurrentMode === 'all_rooms') {
            drCurrentRoomType = 0;
            var firstRm = drRoomsData[0] || null;
            sched = firstRm ? (drDailySchedules[String(firstRm.id)] || []) : [];
            rateChoices = drMasterRates;
            if (subEl) subEl.textContent = (drIsId ? 'Terapkan ke semua ' : 'Apply to all ') + drRoomsData.length + (drIsId ? ' kamar (harga otomatis sesuai tipe kamar masing-masing)' : ' rooms (prices auto-resolve per room type)');
            if (totalWrap) totalWrap.classList.add('hidden');
        } else {
            var rmObj = drRoomsData.find(function(x) { return Number(x.id) === Number(rrId); });
            drCurrentRoomType = rmObj ? Number(rmObj.room_type_id) : 0;
            sched = drDailySchedules[String(rrId)] || [];
            rateChoices = allRates.filter(function(r) { return Number(r.room_type_id) === drCurrentRoomType; });
            if (subEl && rmObj) {
                subEl.textContent = (rmObj.room_type_name || 'Room') + (rmObj.room_number ? ' • #' + rmObj.room_number : '') + (rmObj.guest_names ? ' (' + rmObj.guest_names + ')' : '');
            }
            if (totalWrap) totalWrap.classList.remove('hidden');
        }

        tbody.innerHTML = drStayDates.map(function(dt, i) {
            var rowInfo = sched[i] || { stay_date: dt, room_rate_id: 0, price_per_night: 0 };
            var dtMeta  = drFormatDateLabel(dt);
            var curRid  = parseInt(rowInfo.room_rate_id || 0, 10);

            var optsHtml = '<option value="">— ' + (drIsId ? 'Pilih Room Rate' : 'Select Room Rate') + ' —</option>'
                + rateChoices.map(function(r) {
                    var sel = (Number(r.id) === curRid) ? ' selected' : '';
                    var priceTag = drCurrentMode === 'all_rooms'
                        ? ''
                        : (' (' + fmtRp(dtMeta.isWe ? (r.weekend_rate || r.weekday_rate) : r.weekday_rate) + ')');
                    return '<option value="' + r.id + '"' + sel + '>' + r.code + ' — ' + r.name + priceTag + '</option>';
                }).join('');

            var priceCell = drCurrentMode === 'all_rooms'
                ? '<span class="text-[10.5px] text-indigo-700 font-semibold italic">' + (drIsId ? 'Otomatis per tipe kamar' : 'Auto per room type') + '</span>'
                : '<input type="number" name="daily[' + dt + '][price_per_night]" value="' + parseFloat(rowInfo.price_per_night || 0) + '" min="0" step="5000" oninput="drRecalcTotal()" class="dr-price-inp w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white font-mono font-bold text-right text-slate-800">';

            return '<tr class="dr-night-row hover:bg-slate-50/70" data-date="' + dt + '" data-is-we="' + (dtMeta.isWe ? '1' : '0') + '">'
                + '<td class="px-3 py-2 whitespace-nowrap">' + dtMeta.html + '</td>'
                + '<td class="px-3 py-2"><select name="daily[' + dt + '][room_rate_id]" data-pms-search="1" onchange="drOnRateChange(this)" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-white text-xs font-semibold">' + optsHtml + '</select></td>'
                + '<td class="px-3 py-2 dr-br-preview">' + drRenderBreakdownHtml(curRid) + '</td>'
                + '<td class="px-3 py-2 text-right">' + priceCell + '</td>'
                + '</tr>';
        }).join('');

        drRecalcTotal();
        pmsOpenModal('modal-daily-rates');
    };
})();
</script>
<?= $this->endSection() ?>
