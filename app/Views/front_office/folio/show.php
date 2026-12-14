<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-2.5">
    <a href="<?= base_url('front-office/folio') ?>" class="text-slate-400 hover:text-pms-primary transition-colors">
        <i class="cil-arrow-left"></i>
    </a>
    <span><?= esc(ld('App.folio_title')) ?></span>
    <span class="font-mono text-pms-primary text-sm"><?= esc($reservation['booking_code']) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex flex-wrap items-center gap-2">
    <a href="<?= base_url('front-office/folio/invoice/' . $reservation['id']) ?>" target="_blank"
       class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold text-xs inline-flex items-center gap-1.5">
        <i class="cil-print"></i> <?= esc(ld('App.cashier_print_invoice')) ?>
    </a>

    <?php if (in_array($reservation['status'], ['Reserved', 'Checked-In'], true)): ?>
        <?php if (! $has_room_charge_posted): ?>
            <form method="post" action="<?= base_url('front-office/folio/post-room-charge/' . $reservation['id']) ?>" class="inline">
                <?= csrf_field() ?>
                <button type="button"
                        onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.folio_post_room_charge'), 'js') ?>', '<?= esc(ld('App.folio_post_room_charge_confirm'), 'js') ?>', '<?= esc(ld('App.folio_post_room_charge'), 'js') ?>')"
                        class="px-3.5 py-2 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 font-bold text-xs inline-flex items-center gap-1.5">
                    <i class="cil-calculator"></i> <?= esc(ld('App.folio_post_room_charge')) ?>
                </button>
            </form>
        <?php endif; ?>

        <button type="button" onclick="folioOpenChargeModal()"
                class="px-3.5 py-2 rounded-xl pms-gradient text-white shadow font-bold text-xs inline-flex items-center gap-1.5 hover:opacity-95">
            <i class="cil-plus"></i> <?= esc(ld('App.folio_post_charge')) ?>
        </button>

        <button type="button" onclick="folioOpenPaymentModal()"
                class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white shadow font-bold text-xs inline-flex items-center gap-1.5 hover:bg-emerald-700">
            <i class="cil-money"></i> <?= esc(ld('App.folio_add_payment')) ?>
        </button>

        <?php if ($folio_balance < -0.01 || ($net_payments ?? 0) > 0): ?>
            <button type="button" onclick="folioOpenRefundModal()"
                    class="px-3.5 py-2 rounded-xl font-bold text-xs inline-flex items-center gap-1.5 <?= $folio_balance < -0.01 ? 'bg-amber-500 text-white shadow hover:bg-amber-600' : 'bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100' ?>">
                <i class="cil-action-undo"></i> <?= esc(ld('App.folio_refund_deposit')) ?>
            </button>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($reservation['status'] === 'Checked-In'): ?>
        <?php if (! empty($can_checkout)): ?>
            <form method="post" action="<?= base_url('front-office/reservation/check-out/' . $reservation['id']) ?>" class="inline">
                <?= csrf_field() ?>
                <button type="button"
                        onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.confirm_checkout_title'), 'js') ?>', '<?= esc($reservation['booking_code'], 'js') ?>', '<?= esc(ld('App.yes_checkout'), 'js') ?>', true)"
                        class="px-3.5 py-2 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-100 font-bold text-xs inline-flex items-center gap-1.5">
                    <i class="cil-account-logout"></i> Check-Out
                </button>
            </form>
        <?php else: ?>
            <button type="button" disabled
                    title="<?= esc(ld('App.co_blocked_folio_hint')) ?>"
                    class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-400 border border-slate-200 font-bold text-xs inline-flex items-center gap-1.5 cursor-not-allowed">
                <i class="cil-lock-locked"></i> Check-Out
            </button>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$canEdit = in_array($reservation['status'], ['Reserved', 'Checked-In'], true);
$stBadge = match ($reservation['status']) {
    'Checked-In'  => 'bg-emerald-100 text-emerald-700',
    'Checked-Out' => 'bg-slate-200 text-slate-700',
    'Reserved'    => 'bg-amber-100 text-amber-700',
    default       => 'bg-rose-100 text-rose-700',
};
?>
<div class="space-y-4">
    <!-- Guest & Financial Summary Strip -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
        <div class="flex flex-wrap justify-between items-start gap-4">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black <?= $stBadge ?>"><?= esc($reservation['status']) ?></span>
                    <?php if ((int) ($reservation['is_group'] ?? 0) === 1): ?>
                        <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black">GROUP: <?= esc($reservation['group_name'] ?: '-') ?></span>
                    <?php else: ?>
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">PERSONAL</span>
                    <?php endif; ?>
                    <?php if (! empty($reservation['company_name'])): ?>
                        <span class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 border border-sky-200 text-[10px] font-bold"><?= esc($reservation['company_name']) ?></span>
                    <?php endif; ?>
                    <?php if ($has_room_charge_posted): ?>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                            <i class="cil-check-circle mr-0.5"></i> <?= esc(ld('App.folio_room_charge_posted_badge')) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <h2 class="text-lg font-black text-slate-900 mt-1.5">
                    <?= esc(trim(($masterGuest['first_name'] ?? '') . ' ' . ($masterGuest['last_name'] ?? ''))) ?>
                </h2>
                <div class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-3">
                    <span><i class="cil-calendar mr-1"></i> <?= date('d M Y', strtotime($reservation['check_in_date'])) ?> &rarr; <?= date('d M Y', strtotime($reservation['check_out_date'])) ?> (<?= (int) $nights ?> <?= esc(ld('App.nights_unit')) ?>)</span>
                    <span><i class="cil-bed mr-1"></i> <?= count($rooms) ?> <?= esc(ld('App.room_short')) ?></span>
                    <span><i class="cil-people mr-1"></i> <?= (int) $reservation['adults'] ?>A / <?= (int) $reservation['children'] ?>C</span>
                    <a href="<?= base_url('front-office/reservation/' . $reservation['id']) ?>" class="text-pms-primary font-bold hover:underline">
                        <?= esc(ld('App.res_detail_title')) ?> &rarr;
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-right">
                <div class="px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[10px] font-bold text-slate-400 uppercase"><?= esc(ld('App.folio_est_stay_total')) ?></div>
                    <div class="text-sm font-black text-slate-700 font-mono mt-0.5">Rp <?= number_format((float) $reservation['total_amount'], 0, ',', '.') ?></div>
                </div>
                <div class="px-3.5 py-2 rounded-xl bg-rose-50/70 border border-rose-100">
                    <div class="text-[10px] font-bold text-rose-500 uppercase"><?= esc(ld('App.folio_posted_charges')) ?></div>
                    <div class="text-sm font-black text-rose-600 font-mono mt-0.5">Rp <?= number_format((float) ($net_charges ?? $total_debits), 0, ',', '.') ?></div>
                    <?php if (($total_rebates ?? 0) > 0.01): ?>
                        <div class="text-[9.5px] font-semibold text-indigo-700 mt-0.5">
                            <?= esc(ld('App.folio_rebate_short')) ?>: -Rp <?= number_format((float) $total_rebates, 0, ',', '.') ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="px-3.5 py-2 rounded-xl bg-emerald-50/70 border border-emerald-100">
                    <div class="text-[10px] font-bold text-emerald-600 uppercase"><?= esc(ld('App.folio_total_payments')) ?></div>
                    <div class="text-sm font-black text-emerald-600 font-mono mt-0.5">Rp <?= number_format((float) ($net_payments ?? $total_credits), 0, ',', '.') ?></div>
                    <?php if (($total_refunds ?? 0) > 0.01): ?>
                        <div class="text-[9.5px] font-semibold text-amber-700 mt-0.5">
                            <?= esc(ld('App.folio_refund_short')) ?>: Rp <?= number_format((float) $total_refunds, 0, ',', '.') ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="px-3.5 py-2 rounded-xl <?= $folio_balance > 0.01 ? 'bg-rose-600 text-white' : ($folio_balance < -0.01 ? 'bg-amber-500 text-white' : 'bg-emerald-600 text-white') ?>">
                    <div class="text-[10px] font-bold uppercase opacity-80"><?= esc(ld('App.folio_current_balance')) ?></div>
                    <div class="text-sm font-black font-mono mt-0.5">Rp <?= number_format((float) $folio_balance, 0, ',', '.') ?></div>
                </div>
            </div>
        </div>

        <?php
        $resNote    = trim((string) ($reservation['special_requests'] ?? ''));
        $ciNote     = trim((string) ($reservation['checkin_remark'] ?? ''));
        $cashNote   = trim((string) ($reservation['cashier_remark'] ?? ''));
        $guestNote  = trim((string) ($masterGuest['notes'] ?? ''));
        $isBlk      = ! empty($masterGuest['is_blacklisted']);
        ?>
        <?php if ($isBlk): ?>
            <div class="mt-3 px-3.5 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-2">
                <i class="cil-ban text-rose-600 mt-0.5"></i>
                <div>
                    <span class="font-bold"><?= esc(ld('App.guest_blacklist_alert')) ?></span>
                    <?php if (! empty($masterGuest['blacklist_reason'])): ?>
                        <span class="ml-1">— <?= esc($masterGuest['blacklist_reason']) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="mt-3 px-3.5 py-2.5 rounded-xl bg-blue-50/70 border border-blue-200 text-slate-700 text-xs flex flex-wrap items-start justify-between gap-2">
            <div class="space-y-1 flex-1 min-w-[220px]">
                <div class="flex items-start gap-2">
                    <i class="cil-notes text-pms-primary mt-0.5"></i>
                    <div>
                        <strong class="text-slate-800"><?= esc(ld('App.checkin_remark_label')) ?>:</strong>
                        <span><?= $ciNote !== '' ? esc($ciNote) : '<em class="text-slate-400">' . esc(ld('App.folio_no_notes_yet')) . '</em>' ?></span>
                    </div>
                </div>
                <div class="flex items-start gap-2">
                    <i class="cil-wallet text-pms-primary mt-0.5"></i>
                    <div>
                        <strong class="text-slate-800"><?= esc(ld('App.cashier_remark_label')) ?>:</strong>
                        <span><?= $cashNote !== '' ? esc($cashNote) : '<em class="text-slate-400">' . esc(ld('App.folio_no_notes_yet')) . '</em>' ?></span>
                    </div>
                </div>
                <div class="flex items-start gap-2">
                    <i class="cil-info text-pms-primary mt-0.5"></i>
                    <div>
                        <strong class="text-slate-800"><?= esc(ld('App.special_requests')) ?>:</strong>
                        <span><?= $resNote !== '' ? esc($resNote) : '<em class="text-slate-400">' . esc(ld('App.folio_no_notes_yet')) . '</em>' ?></span>
                    </div>
                </div>
                <div class="flex items-start gap-2">
                    <i class="cil-user text-pms-primary mt-0.5"></i>
                    <div>
                        <strong class="text-slate-800"><?= esc(ld('App.folio_guest_notes')) ?>:</strong>
                        <span><?= $guestNote !== '' ? esc($guestNote) : '<em class="text-slate-400">' . esc(ld('App.folio_no_notes_yet')) . '</em>' ?></span>
                    </div>
                </div>
            </div>
            <?php if ($canEdit): ?>
                <button type="button" onclick="pmsOpenModal('modal-folio-notes')"
                        class="px-2.5 py-1 rounded-lg bg-white border border-blue-200 text-pms-primary hover:bg-blue-100/70 text-[11px] font-bold inline-flex items-center gap-1 shrink-0">
                    <i class="cil-pencil"></i> <?= esc(ld('App.folio_edit_notes')) ?>
                </button>
            <?php endif; ?>
        </div>

        <?php if (! $has_room_charge_posted && $canEdit): ?>
            <div class="mt-3 px-3.5 py-2 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs flex items-center gap-2">
                <i class="cil-info text-amber-600"></i>
                <span><?= esc(ld('App.folio_room_charge_pending_hint')) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($folio_balance < -0.01 && $canEdit): ?>
            <div class="mt-3 px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-900 text-xs flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <i class="cil-wallet text-amber-600 text-base"></i>
                    <span>
                        <?= str_replace('{amount}', '<strong class="font-mono">Rp ' . number_format(abs((float) $folio_balance), 0, ',', '.') . '</strong>', esc(ld('App.folio_overpayment_banner'))) ?>
                    </span>
                </div>
                <button type="button" onclick="folioOpenRefundModal()"
                        class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white font-bold text-[11px] inline-flex items-center gap-1 shadow-sm shrink-0">
                    <i class="cil-action-undo"></i> <?= esc(ld('App.folio_refund_now_btn')) ?>
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Folio Ledger (Unified for Personal Single-Room; Tabs for Group / Multi-Room) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <?php if (! empty($is_multi_folio)): ?>
        <div class="flex border-b border-slate-200 bg-slate-50 overflow-x-auto px-3 pt-2 gap-1">
            <?php $first = true; foreach ($folios as $key => $folio): ?>
                <button type="button" onclick="folioSwitchTab('<?= esc($key, 'js') ?>')" id="tab-btn-<?= esc($key) ?>"
                        class="px-4 py-2.5 text-xs font-bold rounded-t-xl transition-colors inline-flex items-center gap-2 <?= $first ? 'bg-white text-pms-primary border-t border-x border-slate-200 -mb-[1px]' : 'text-slate-500 hover:text-slate-800' ?>">
                    <span><?= esc($folio['name']) ?></span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black <?= $first ? 'bg-pms-primary/10 text-pms-primary' : 'bg-slate-200 text-slate-600' ?>">
                        <?= count($folio['transactions']) ?>
                    </span>
                </button>
            <?php $first = false; endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="p-4">
            <?php $first = true; foreach ($folios as $key => $folio): ?>
                <div id="tab-content-<?= esc($key) ?>" class="<?= $first ? 'block' : 'hidden' ?>">
                    <div class="flex flex-wrap justify-between items-center gap-2 mb-3">
                        <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider"><?= esc($folio['name']) ?></h3>
                        <div class="text-xs font-bold text-slate-600 px-3 py-1 rounded-lg bg-slate-100">
                            <?= esc(ld('App.folio_tab_balance')) ?>:
                            <span class="font-mono font-black <?= $folio['balance'] > 0 ? 'text-rose-600' : 'text-emerald-600' ?>">
                                Rp <?= number_format((float) $folio['balance'], 0, ',', '.') ?>
                            </span>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-slate-50 border-y border-slate-200">
                                <tr class="text-[10px] font-black text-slate-500 uppercase tracking-wider">
                                    <th class="px-3 py-2.5"><?= esc(ld('App.date')) ?></th>
                                    <th class="px-3 py-2.5"><?= esc(ld('App.folio_tx_type')) ?></th>
                                    <th class="px-3 py-2.5"><?= esc(ld('App.folio_description')) ?></th>
                                    <th class="px-3 py-2.5 text-center"><?= esc(ld('App.folio_qty')) ?></th>
                                    <th class="px-3 py-2.5 text-right"><?= esc(ld('App.folio_debit')) ?></th>
                                    <th class="px-3 py-2.5 text-right"><?= esc(ld('App.folio_credit')) ?></th>
                                    <th class="px-3 py-2.5"><?= esc(ld('App.folio_posted_by')) ?></th>
                                    <?php if ($canEdit): ?>
                                        <th class="px-3 py-2.5 text-right"><?= esc(ld('App.actions')) ?></th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-xs">
                                <?php if (empty($folio['transactions'])): ?>
                                    <tr>
                                        <td colspan="<?= $canEdit ? 8 : 7 ?>" class="px-3 py-8 text-center text-slate-400">
                                            <?= esc(ld('App.folio_no_transactions')) ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($folio['transactions'] as $t): ?>
                                        <?php
                                            $txCode   = strtoupper((string) ($t['type_code'] ?? ''));
                                            $isCredit = ($t['debit_credit'] ?? 'DEBIT') === 'CREDIT';
                                            $isRefund = in_array($txCode, ['REFUND', 'PAID_OUT'], true);
                                            $isRebate = $isCredit && $txCode !== 'PAYMENT';
                                            $canRebateRow = ! $isCredit && ! $isRefund;
                                            $txBadgeCls = $isRefund
                                                ? 'bg-amber-100 text-amber-800'
                                                : ($isRebate
                                                    ? 'bg-indigo-50 text-indigo-700'
                                                    : ($isCredit ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'));
                                        ?>
                                        <tr class="hover:bg-slate-50/80 transition-colors">
                                            <td class="px-3 py-2.5 whitespace-nowrap font-mono text-[11px] text-slate-500">
                                                <?= date('d/m/Y H:i', strtotime($t['created_at'])) ?>
                                            </td>
                                            <td class="px-3 py-2.5 whitespace-nowrap">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $txBadgeCls ?>">
                                                    <?= esc($t['type_name'] ?? '-') ?>
                                                </span>
                                            </td>
                                            <td class="px-3 py-2.5">
                                                <div class="font-semibold text-slate-800"><?= esc($t['description']) ?></div>
                                                <?php if (($isCredit || $isRefund) && (! empty($t['payment_method_name']) || ! empty($t['ref_number']) || ! empty($t['payment_remarks']))): ?>
                                                    <div class="text-[10px] <?= $isRefund ? 'text-amber-700' : 'text-emerald-700' ?>">
                                                        <?= esc($t['payment_method_name'] ?? '') ?>
                                                        <?= ! empty($t['ref_number']) ? ' • Ref: ' . esc($t['ref_number']) : '' ?>
                                                        <?= ! empty($t['payment_remarks']) ? ' • ' . esc($t['payment_remarks']) : '' ?>
                                                    </div>
                                                <?php elseif ((float) ($t['discount_amount'] ?? 0) > 0 || (float) ($t['tax_amount'] ?? 0) > 0): ?>
                                                    <div class="text-[10px] text-slate-400">
                                                        Subtotal Rp <?= number_format((float) $t['subtotal'], 0, ',', '.') ?>
                                                        <?php if ((float) ($t['tax_amount'] ?? 0) > 0): ?>
                                                            + Tax Rp <?= number_format((float) $t['tax_amount'], 0, ',', '.') ?>
                                                        <?php endif; ?>
                                                        <?php if ((float) ($t['discount_amount'] ?? 0) > 0): ?>
                                                            - Disc Rp <?= number_format((float) $t['discount_amount'], 0, ',', '.') ?>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-3 py-2.5 text-center font-mono text-slate-600"><?= (int) ($t['qty'] ?? 1) ?></td>
                                            <td class="px-3 py-2.5 text-right whitespace-nowrap font-mono font-bold text-rose-600">
                                                <?= ! $isCredit ? 'Rp ' . number_format((float) $t['total_amount'], 0, ',', '.') : '' ?>
                                            </td>
                                            <td class="px-3 py-2.5 text-right whitespace-nowrap font-mono font-bold text-emerald-600">
                                                <?= $isCredit ? 'Rp ' . number_format((float) $t['total_amount'], 0, ',', '.') : '' ?>
                                            </td>
                                            <td class="px-3 py-2.5 whitespace-nowrap text-slate-500 text-[11px]">
                                                <?= esc($t['posted_by'] ?: '-') ?>
                                            </td>
                                            <?php if ($canEdit): ?>
                                                <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                                    <div class="inline-flex items-center gap-1">
                                                        <?php if (! empty($is_multi_folio)): ?>
                                                        <button type="button"
                                                                onclick="folioOpenTransferModal(<?= (int) $t['id'] ?>, '<?= esc((string) ($t['room_id'] ?? ''), 'js') ?>')"
                                                                class="p-1.5 rounded-lg bg-slate-100 text-slate-600 hover:text-pms-primary hover:bg-slate-200 text-xs"
                                                                title="<?= esc(ld('App.folio_transfer_item')) ?>">
                                                            <i class="cil-transfer"></i>
                                                        </button>
                                                        <?php endif; ?>
                                                        <?php if ($canRebateRow): ?>
                                                        <?php
                                                            $alreadyReb = (float) ($rebate_sum_by_folio[(int) $t['id']] ?? 0);
                                                            $remReb     = max(0.0, round((float) $t['total_amount'] - $alreadyReb, 2));
                                                        ?>
                                                        <?php if ($remReb > 0.01): ?>
                                                        <button type="button"
                                                                onclick="folioOpenRebateModal(<?= (int) $t['id'] ?>, '<?= esc((string) ($t['description'] ?? ''), 'js') ?>', <?= $remReb ?>)"
                                                                class="px-2 py-1 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-[10px] font-bold inline-flex items-center gap-1"
                                                                title="<?= esc(ld('App.rebate_request_btn')) ?>">
                                                            <i class="cil-contrast"></i> <?= esc(ld('App.rebate_request_short')) ?>
                                                        </button>
                                                        <?php else: ?>
                                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-400 text-[9.5px] font-bold" title="<?= esc(ld('App.rebate_already_requested')) ?>">
                                                            <i class="cil-clock"></i> Rebate
                                                        </span>
                                                        <?php endif; ?>
                                                        <?php elseif (empty($is_multi_folio)): ?>
                                                        <span class="text-slate-300 text-[11px]" title="<?= esc(ld('App.folio_immutable_hint')) ?>">
                                                            <i class="cil-lock-locked"></i>
                                                        </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php $first = false; endforeach; ?>
        </div>
    </div>

    <?php if (! empty($rebate_requests)): ?>
    <!-- Rebate / Allowance Request Tracker (3-Stage Approval Audit Trail) -->
    <div class="bg-white rounded-2xl shadow-sm border border-indigo-200/80 overflow-hidden">
        <div class="px-4 py-3 bg-indigo-50/70 border-b border-indigo-100 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-xs font-black text-indigo-950 uppercase tracking-wider flex items-center gap-1.5">
                <i class="cil-contrast text-indigo-600"></i>
                <?= esc(ld('App.rebate_tracker_title')) ?> (<?= count($rebate_requests) ?>)
            </h3>
            <a href="<?= base_url('front-office/rebate-approval') ?>" class="text-[11px] font-bold text-indigo-700 hover:underline">
                <?= esc(ld('App.rebate_open_approval_queue')) ?> &rarr;
            </a>
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            <?php foreach ($rebate_requests as $rr): ?>
                <?php
                    $rst = (string) $rr['status'];
                    $rstCls = match ($rst) {
                        'Pending L1'    => 'bg-amber-100 text-amber-800',
                        'Pending Final' => 'bg-blue-100 text-blue-800',
                        'Approved'      => 'bg-emerald-100 text-emerald-800',
                        default         => 'bg-rose-100 text-rose-700',
                    };
                    $rstLbl = match ($rst) {
                        'Pending L1'    => ld('App.rebate_status_pending_l1'),
                        'Pending Final' => ld('App.rebate_status_pending_final'),
                        'Approved'      => ld('App.rebate_status_approved'),
                        default         => ld('App.rebate_status_rejected'),
                    };
                ?>
                <div class="px-4 py-2.5 flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-mono font-black text-slate-800"><?= esc($rr['voucher_no']) ?></span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $rstCls ?>"><?= esc($rstLbl) ?></span>
                            <span class="px-1.5 py-0.2 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold"><?= esc($rr['reason_category']) ?></span>
                        </div>
                        <div class="text-[11px] text-slate-600 mt-0.5">
                            <strong><?= esc($rr['original_description']) ?></strong> — <?= esc($rr['reason_detail']) ?>
                        </div>
                        <div class="text-[10px] text-slate-400 mt-0.5">
                            Req: <?= esc($rr['requester_name'] ?: '-') ?>
                            <?= ! empty($rr['l1_name']) ? ' · L1: ' . esc($rr['l1_name']) : '' ?>
                            <?= ! empty($rr['final_name']) ? ' · Final: ' . esc($rr['final_name']) : '' ?>
                            <?= ! empty($rr['rejection_reason']) ? ' · Reject: ' . esc($rr['rejection_reason']) : '' ?>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="font-mono font-black text-indigo-700">Rp <?= number_format((float) $rr['rebate_amount'], 0, ',', '.') ?></span>
                        <a href="<?= base_url('front-office/rebate-approval/voucher/' . (int) $rr['id']) ?>" target="_blank"
                           class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px]">
                            <i class="cil-print"></i> Voucher
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal: Edit Folio / Guest Notes -->
<div id="modal-folio-notes" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="font-black text-sm text-slate-800 flex items-center gap-2">
                <i class="cil-notes text-pms-primary"></i>
                <?= esc(ld('App.folio_edit_notes')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-folio-notes')" class="text-slate-400 hover:text-slate-700 p-1">
                <i class="cil-x"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('front-office/folio/save-notes/' . $reservation['id']) ?>" class="p-5 space-y-3.5 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-500 mb-1 flex items-center gap-1">
                    <i class="cil-lock-locked text-slate-400"></i> <?= esc(ld('App.checkin_remark_label')) ?>
                </label>
                <textarea rows="2" readonly disabled class="w-full px-3 py-2 bg-slate-100 text-slate-500 border border-slate-200 rounded-xl cursor-not-allowed"><?= esc($reservation['checkin_remark'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(ld('App.cashier_remark_label')) ?></label>
                <textarea name="cashier_remark" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"><?= esc($reservation['cashier_remark'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(ld('App.special_requests')) ?></label>
                <textarea name="special_requests" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"><?= esc($reservation['special_requests'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_guest_notes')) ?></label>
                <textarea name="guest_notes" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl"><?= esc($masterGuest['notes'] ?? '') ?></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-folio-notes')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <?= esc(ld('App.cancel')) ?>
                </button>
                <button type="submit" class="px-5 py-2 rounded-xl text-xs font-bold pms-gradient text-white shadow">
                    <?= esc(ld('App.save')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Post Charge (with Extra Charge Quick Pick) -->
<div id="modal-folio-charge" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="font-black text-sm text-slate-800 flex items-center gap-2">
                <i class="cil-plus text-pms-primary"></i>
                <?= esc(ld('App.folio_post_charge')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-folio-charge')" class="text-slate-400 hover:text-slate-700 p-1">
                <i class="cil-x"></i>
            </button>
        </div>
        <form id="form-folio-charge" onsubmit="folioSubmitCharge(event)" class="p-5 space-y-3.5">
            <?= csrf_field() ?>
            <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">
                    <?= service('request')->getLocale() === 'id' ? 'Charge Item (Master Extra Charge)' : 'Charge Item (Master Extra Charge)' ?> *
                </label>
                <?php if (! empty($extraCharges)): ?>
                    <select name="extra_charge_id" id="folio-extra-pick" data-pms-search="1" required onchange="folioApplyExtraCharge(this)"
                            class="w-full px-3 py-2 bg-indigo-50/60 border border-indigo-200 rounded-xl text-xs font-semibold text-slate-800">
                        <option value=""><?= service('request')->getLocale() === 'id' ? '-- Pilih Charge Item --' : '-- Select Charge Item --' ?></option>
                        <?php foreach ($extraCharges as $ec): ?>
                            <?php
                            $ecTaxBadge = \App\Models\TaxServiceModel::formatTaxBadge($ec, ! empty($global_tax_inclusive));
                            $ecHasTax   = (int) ($ec['is_taxable'] ?? 0) === 1;
                            $ecHasSvc   = array_key_exists('is_serviceable', $ec) && $ec['is_serviceable'] !== null
                                ? ((int) $ec['is_serviceable'] === 1)
                                : $ecHasTax;
                            ?>
                            <option value="<?= (int) $ec['id'] ?>"
                                    data-name="<?= esc($ec['name']) ?>"
                                    data-price="<?= (float) $ec['price'] ?>"
                                    data-taxable="<?= $ecHasTax ? 1 : 0 ?>"
                                    data-serviceable="<?= $ecHasSvc ? 1 : 0 ?>"
                                    data-inclusive="<?= (int) ($ec['is_tax_inclusive'] ?? 0) ?>"
                                    data-tx-id="<?= (int) ($ec['transaction_type_id'] ?? 0) ?>"
                                    data-tx-name="<?= esc($ec['tx_name'] ?? '') ?>"
                                    data-category="<?= esc($ec['category'] ?? '') ?>">
                                [<?= esc($ec['code']) ?>] <?= esc($ec['name']) ?> — Rp <?= number_format((float) $ec['price'], 0, ',', '.') ?> (<?= esc($ecTaxBadge['label']) ?>)<?= ! empty($ec['coa_code']) ? ' · COA ' . esc($ec['coa_code']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <div class="px-3 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold flex items-center justify-between gap-2">
                        <span><?= service('request')->getLocale() === 'id' ? 'Belum ada Master Charge Item aktif.' : 'No active Master Charge Items found.' ?></span>
                        <a href="<?= base_url('setup/extra-charges') ?>" class="underline font-bold whitespace-nowrap">
                            <?= service('request')->getLocale() === 'id' ? 'Tambah di Master' : 'Add in Setup' ?>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="<?= ! empty($is_multi_folio) ? 'grid grid-cols-2 gap-3' : '' ?>">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_tx_type')) ?> *</label>
                    <input type="hidden" name="transaction_type_id" id="folio-tx-type-hidden" value="">
                    <select id="folio-tx-type-id" data-pms-search="1" required onchange="document.getElementById('folio-tx-type-hidden').value = this.value"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold disabled:bg-slate-100 disabled:text-slate-600 disabled:cursor-not-allowed">
                        <option value="">-- Select --</option>
                        <?php foreach ($transactionTypes as $tt): ?>
                            <option value="<?= (int) $tt['id'] ?>" data-code="<?= esc($tt['code']) ?>">
                                [<?= esc($tt['type']) ?>] <?= esc($tt['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div id="folio-tx-locked-hint" class="hidden text-[10px] text-indigo-600 font-semibold mt-1 flex items-center gap-1">
                        <i class="cil-lock-locked"></i> <?= esc(ld('App.folio_tx_locked_hint')) ?>
                    </div>
                </div>
                <?php if (! empty($is_multi_folio)): ?>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_route_to')) ?></label>
                    <select name="room_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                        <option value=""><?= esc(ld('App.folio_master_label')) ?></option>
                        <?php foreach ($rooms as $rm): if (! empty($rm['room_id'])): ?>
                            <option value="<?= (int) $rm['room_id'] ?>"><?= esc(ld('App.room_short')) ?> <?= esc($rm['room_number']) ?></option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <?php else: ?>
                    <input type="hidden" name="room_id" value="<?= esc((string) ($single_room_id ?? '')) ?>">
                <?php endif; ?>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_description')) ?> *</label>
                <input type="text" name="description" id="folio-charge-desc" required
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_qty')) ?> *</label>
                    <input type="number" name="qty" id="folio-charge-qty" value="1" min="1" required oninput="folioUpdateChargePreview()"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                        <span><?= esc(ld('App.folio_unit_price')) ?> *</span>
                        <span class="text-[10px] font-semibold text-slate-400"><i class="cil-lock-locked mr-0.5"></i>Master</span>
                    </label>
                    <input type="number" step="0.01" min="1" name="amount" id="folio-charge-amount" required readonly tabindex="-1"
                           class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-xl text-xs font-mono font-bold text-slate-600 text-right cursor-not-allowed">
                </div>
            </div>

            <div id="folio-tax-wrap" class="space-y-2">
                <div id="folio-charge-nett-hint" class="hidden px-2.5 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-semibold flex items-center gap-1.5">
                    <i class="cil-check-circle"></i>
                    <span id="folio-charge-nett-text"><?= esc(ld('App.folio_nett_auto_hint')) ?></span>
                </div>
                <div id="folio-charge-preview" class="hidden px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-[11px] space-y-1">
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal</span>
                        <span id="folio-prev-sub" class="font-mono font-bold">Rp 0</span>
                    </div>
                    <div id="folio-prev-tax-row" class="flex justify-between text-amber-700">
                        <span id="folio-prev-tax-lbl">Tax &amp; Service</span>
                        <span id="folio-prev-tax" class="font-mono font-bold">+ Rp 0</span>
                    </div>
                    <div class="flex justify-between pt-1 border-t border-slate-200 text-slate-900 font-black">
                        <span>Total Folio</span>
                        <span id="folio-prev-total" class="font-mono text-pms-primary">Rp 0</span>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-folio-charge')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <?= esc(ld('App.cancel')) ?>
                </button>
                <button type="submit" id="btn-folio-charge-save"
                        class="px-5 py-2 rounded-xl text-xs font-bold pms-gradient text-white shadow">
                    <?= esc(ld('App.save')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Add Payment -->
<div id="modal-folio-payment" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-emerald-100 bg-emerald-50 text-emerald-900">
            <h3 class="font-black text-sm flex items-center gap-2">
                <i class="cil-money"></i>
                <?= esc(ld('App.folio_add_payment')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-folio-payment')" class="text-emerald-700 hover:text-emerald-900 p-1">
                <i class="cil-x"></i>
            </button>
        </div>
        <form id="form-folio-payment" onsubmit="folioSubmitPayment(event)" class="p-5 space-y-3.5">
            <?= csrf_field() ?>
            <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">

            <div class="<?= ! empty($is_multi_folio) ? 'grid grid-cols-2 gap-3' : '' ?>">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.ci_payment_method')) ?> *</label>
                    <select name="payment_type_id" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                        <option value="">-- Select --</option>
                        <?php foreach ($paymentTypes as $pt): ?>
                            <option value="<?= (int) $pt['id'] ?>"><?= esc($pt['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if (! empty($is_multi_folio)): ?>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_route_to')) ?></label>
                    <select name="room_id" id="folio-pay-room-id" onchange="folioAutoFillPayment()"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                        <option value=""><?= esc(ld('App.folio_master_label')) ?></option>
                        <?php foreach ($rooms as $rm): if (! empty($rm['room_id'])): ?>
                            <option value="<?= (int) $rm['room_id'] ?>"><?= esc(ld('App.room_short')) ?> <?= esc($rm['room_number']) ?></option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <?php else: ?>
                    <input type="hidden" name="room_id" id="folio-pay-room-id" value="<?= esc((string) ($single_room_id ?? '')) ?>">
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_unit_price')) ?> *</label>
                    <input type="number" step="0.01" min="1" name="amount" id="folio-pay-amount" required
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-right text-emerald-700 font-black">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.ci_payment_ref')) ?></label>
                    <input type="text" name="ref_number" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_remarks')) ?></label>
                <input type="text" name="remarks" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-folio-payment')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <?= esc(ld('App.cancel')) ?>
                </button>
                <button type="submit" id="btn-folio-pay-save"
                        class="px-5 py-2 rounded-xl text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white shadow">
                    <?= esc(ld('App.save')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Refund Excess Deposit / Paid Out -->
<div id="modal-folio-refund" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-amber-200 bg-amber-50 text-amber-950">
            <h3 class="font-black text-sm flex items-center gap-2">
                <i class="cil-action-undo text-amber-600"></i>
                <?= esc(ld('App.folio_refund_deposit')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-folio-refund')" class="text-amber-700 hover:text-amber-950 p-1">
                <i class="cil-x"></i>
            </button>
        </div>
        <form id="form-folio-refund" onsubmit="folioSubmitRefund(event)" class="p-5 space-y-3.5">
            <?= csrf_field() ?>
            <input type="hidden" name="reservation_id" value="<?= (int) $reservation['id'] ?>">

            <div class="px-3 py-2.5 rounded-xl bg-amber-50/80 border border-amber-200 text-[11px] text-amber-900 space-y-1">
                <div class="flex justify-between">
                    <span><?= esc(ld('App.folio_excess_deposit')) ?>:</span>
                    <strong class="font-mono text-amber-800">Rp <?= number_format(max(0, -(float) $folio_balance), 0, ',', '.') ?></strong>
                </div>
                <div class="text-[10px] text-amber-700"><?= esc(ld('App.folio_refund_journal_hint')) ?></div>
            </div>

            <div class="<?= ! empty($is_multi_folio) ? 'grid grid-cols-2 gap-3' : '' ?>">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_refund_method')) ?> *</label>
                    <select name="payment_type_id" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                        <option value="">-- Select --</option>
                        <?php foreach ($paymentTypes as $pt): ?>
                            <option value="<?= (int) $pt['id'] ?>"><?= esc($pt['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if (! empty($is_multi_folio)): ?>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_route_to')) ?></label>
                    <select name="room_id" id="folio-refund-room-id" onchange="folioAutoFillRefund()"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                        <option value=""><?= esc(ld('App.folio_master_label')) ?></option>
                        <?php foreach ($rooms as $rm): if (! empty($rm['room_id'])): ?>
                            <option value="<?= (int) $rm['room_id'] ?>"><?= esc(ld('App.room_short')) ?> <?= esc($rm['room_number']) ?></option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <?php else: ?>
                    <input type="hidden" name="room_id" id="folio-refund-room-id" value="<?= esc((string) ($single_room_id ?? '')) ?>">
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_refund_amount')) ?> *</label>
                    <input type="number" step="0.01" min="1" name="amount" id="folio-refund-amount" required
                           class="w-full px-3 py-2 bg-slate-50 border border-amber-300 rounded-xl text-xs font-mono text-right text-amber-800 font-black">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.ci_payment_ref')) ?></label>
                    <input type="text" name="ref_number" placeholder="Receipt / Transfer Ref" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_refund_reason')) ?></label>
                <input type="text" name="remarks" placeholder="<?= esc(ld('App.folio_refund_reason_placeholder')) ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-folio-refund')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <?= esc(ld('App.cancel')) ?>
                </button>
                <button type="submit" id="btn-folio-refund-save"
                        class="px-5 py-2 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white shadow">
                    <i class="cil-action-undo mr-1"></i> <?= esc(ld('App.folio_refund_confirm_btn')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Stage-1 Rebate / Allowance Request (Requires 3-Stage Approval before Posting) -->
<div id="modal-folio-rebate" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-indigo-200 bg-indigo-50 text-indigo-950">
            <h3 class="font-black text-sm flex items-center gap-2">
                <i class="cil-contrast text-indigo-600"></i>
                <?= esc(ld('App.rebate_request_btn')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-folio-rebate')" class="text-indigo-700 hover:text-indigo-950 p-1">
                <i class="cil-x"></i>
            </button>
        </div>
        <form id="form-folio-rebate" onsubmit="folioSubmitRebate(event)" class="p-5 space-y-3.5">
            <?= csrf_field() ?>
            <input type="hidden" name="folio_id" id="folio-rebate-id">

            <div class="px-3 py-2.5 rounded-xl bg-indigo-50/70 border border-indigo-200 text-[11px] text-indigo-950 space-y-1">
                <div class="font-bold truncate" id="folio-rebate-orig-desc">—</div>
                <div class="flex justify-between text-indigo-700">
                    <span><?= esc(ld('App.folio_orig_amount')) ?>:</span>
                    <strong class="font-mono" id="folio-rebate-orig-amt">Rp 0</strong>
                </div>
                <div class="text-[10px] text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2 py-1 mt-1 font-semibold">
                    <i class="cil-shield-alt mr-1"></i><?= esc(ld('App.rebate_3stage_notice')) ?>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.rebate_reason_category')) ?> *</label>
                <?php $curLoc = service('request')->getLocale() ?: 'id'; ?>
                <select name="reason_id" id="folio-rebate-reason-id" required
                        class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                    <option value="">— <?= esc(ld('App.select')) ?> —</option>
                    <?php foreach ($rebate_reasons ?? [] as $rrCat): ?>
                        <option value="<?= (int) $rrCat['id'] ?>"><?= esc($curLoc === 'id' ? $rrCat['name_id'] : $rrCat['name_en']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_rebate_amount')) ?> *</label>
                    <input type="number" step="0.01" min="1" name="amount" id="folio-rebate-amount" required
                           class="w-full px-3 py-2 bg-slate-50 border border-indigo-300 rounded-xl text-xs font-mono text-right text-indigo-800 font-black">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.rebate_supporting_ref')) ?></label>
                    <input type="text" name="supporting_ref" id="folio-rebate-ref" placeholder="MOD Log / Email GM"
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_rebate_reason')) ?> *</label>
                <textarea name="reason" id="folio-rebate-reason" rows="2" required
                          placeholder="<?= esc(ld('App.folio_rebate_reason_placeholder')) ?>"
                          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-folio-rebate')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <?= esc(ld('App.cancel')) ?>
                </button>
                <button type="submit" id="btn-folio-rebate-save"
                        class="px-5 py-2 rounded-xl text-xs font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow">
                    <i class="cil-send mr-1"></i> <?= esc(ld('App.rebate_submit_stage1_btn')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Transfer Item -->
<div id="modal-folio-transfer" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="font-black text-sm text-slate-800 flex items-center gap-2">
                <i class="cil-transfer text-pms-primary"></i>
                <?= esc(ld('App.folio_transfer_item')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-folio-transfer')" class="text-slate-400 hover:text-slate-700 p-1">
                <i class="cil-x"></i>
            </button>
        </div>
        <form id="form-folio-transfer" onsubmit="folioSubmitTransfer(event)" class="p-5 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="folio_id" id="folio-transfer-id">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5"><?= esc(ld('App.folio_move_to')) ?></label>
                <select name="target_room_id" id="folio-transfer-target"
                        class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                    <option value=""><?= esc(ld('App.folio_master_label')) ?></option>
                    <?php foreach ($rooms as $rm): if (! empty($rm['room_id'])): ?>
                        <option value="<?= (int) $rm['room_id'] ?>"><?= esc(ld('App.room_short')) ?> <?= esc($rm['room_number']) ?></option>
                    <?php endif; endforeach; ?>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-folio-transfer')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <?= esc(ld('App.cancel')) ?>
                </button>
                <button type="submit" id="btn-folio-transfer-save"
                        class="px-5 py-2 rounded-xl text-xs font-bold pms-gradient text-white shadow">
                    <?= esc(ld('App.save')) ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    var folioKeys = <?= json_encode(array_keys($folios)) ?>;
    var tabBalances = {
        <?php foreach ($folios as $k => $f): ?>
        '<?= $k === 'master' ? '' : str_replace('room_', '', $k) ?>': <?= (float) $f['balance'] ?>,
        <?php endforeach; ?>
    };
    var overallBalance = <?= (float) ($folio_balance > 0 ? $folio_balance : max(0, (float) $reservation['balance_amount'])) ?>;
    var excessDeposit  = <?= (float) ($folio_balance < 0 ? abs((float) $folio_balance) : 0) ?>;

    window.folioSwitchTab = function(activeKey) {
        window._folioActiveTabKey = activeKey;
        folioKeys.forEach(function(k) {
            var btn = document.getElementById('tab-btn-' + k);
            var cnt = document.getElementById('tab-content-' + k);
            if (!btn || !cnt) return;
            if (k === activeKey) {
                btn.className = 'px-4 py-2.5 text-xs font-bold rounded-t-xl transition-colors inline-flex items-center gap-2 bg-white text-pms-primary border-t border-x border-slate-200 -mb-[1px]';
                cnt.classList.remove('hidden');
                cnt.classList.add('block');
            } else {
                btn.className = 'px-4 py-2.5 text-xs font-bold rounded-t-xl transition-colors inline-flex items-center gap-2 text-slate-500 hover:text-slate-800';
                cnt.classList.remove('block');
                cnt.classList.add('hidden');
            }
        });
    };

    if (window._folioActiveTabKey && folioKeys.indexOf(window._folioActiveTabKey) !== -1) {
        window.folioSwitchTab(window._folioActiveTabKey);
    }

    async function folioFastRefresh(successMsg) {
        if (typeof window.pmsRefreshCurrentPage === 'function') {
            await window.pmsRefreshCurrentPage();
            if (successMsg && typeof Swal !== 'undefined') {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: successMsg,
                    showConfirmButton: false,
                    timer: 1800,
                    timerProgressBar: true
                });
            }
        } else {
            window.location.reload();
        }
    }

    var folioTaxRules  = <?= json_encode(array_map(static fn ($r) => [
        'name'             => (string) ($r['name'] ?? ''),
        'category'         => strtoupper((string) ($r['category'] ?? 'TAX')),
        'calculation_type' => strtoupper((string) ($r['calculation_type'] ?? 'PERCENTAGE')),
        'rate'             => (float) ($r['rate'] ?? 0),
        'is_compound'      => ! empty($r['is_compound']),
        'applies_to'       => strtoupper((string) ($r['applies_to'] ?? 'ALL')),
    ], $active_tax_rules ?? [])) ?>;
    var folioIsId      = <?= service('request')->getLocale() === 'id' ? 'true' : 'false' ?>;
    var folioGlobalNett = <?= ! empty($global_tax_inclusive) ? 'true' : 'false' ?>;

    function folioMapScope(cat) {
        var c = (cat || '').toLowerCase();
        if (c === 'room') return 'ROOM';
        if (c === 'fnb' || c === 'food' || c === 'restaurant' || c === 'bar' || c === 'minibar') return 'FNB';
        if (c === 'laundry') return 'LAUNDRY';
        return 'OTHER';
    }

    function folioCalcExclusiveTax(subtotal, scope, applyTax, applyService) {
        var running = subtotal;
        var added   = 0;
        var names   = [];
        (folioTaxRules || []).forEach(function(r) {
            if (r.applies_to !== 'ALL' && r.applies_to !== scope) return;
            var isSvcRule = (r.category === 'SERVICE');
            if (isSvcRule && !applyService) return;
            if (!isSvcRule && !applyTax) return;
            var basis = r.is_compound ? running : subtotal;
            var amt   = r.calculation_type === 'FIXED' ? r.rate : Math.round(basis * (r.rate / 100) * 100) / 100;
            if (amt > 0) {
                running += amt;
                added   += amt;
                names.push(r.name);
            }
        });
        return { added: Math.round(added * 100) / 100, labels: names };
    }

    function folioDescribeComponent(hasTax, hasSvc) {
        if (hasTax && hasSvc) return folioIsId ? 'Pajak & Service' : 'Tax & Service';
        if (hasTax) return folioIsId ? 'Pajak Saja (tanpa Service)' : 'Tax Only (no Service)';
        if (hasSvc) return folioIsId ? 'Service Saja (tanpa Pajak)' : 'Service Only (no Tax)';
        return folioIsId ? 'Bebas Pajak & Service' : 'Non-Taxable';
    }

    window.folioUpdateChargePreview = function() {
        var extraSel  = document.getElementById('folio-extra-pick');
        var qtyEl     = document.getElementById('folio-charge-qty');
        var amtEl     = document.getElementById('folio-charge-amount');
        var prevBox   = document.getElementById('folio-charge-preview');
        var prevSub   = document.getElementById('folio-prev-sub');
        var prevTaxR  = document.getElementById('folio-prev-tax-row');
        var prevTaxL  = document.getElementById('folio-prev-tax-lbl');
        var prevTaxV  = document.getElementById('folio-prev-tax');
        var prevTot   = document.getElementById('folio-prev-total');
        if (!prevBox || !amtEl) return;

        var opt       = extraSel && extraSel.selectedIndex >= 0 ? extraSel.options[extraSel.selectedIndex] : null;
        var hasMaster = !!(opt && opt.value);
        var qty       = Math.max(1, parseInt((qtyEl && qtyEl.value) || '1', 10));
        var unit      = parseFloat(amtEl.value || '0');
        var sub       = Math.round(qty * unit * 100) / 100;
        if (!hasMaster || sub <= 0) {
            prevBox.classList.add('hidden');
            return;
        }

        var scope     = folioMapScope(opt.getAttribute('data-category'));
        var hasTax    = (opt.getAttribute('data-taxable') === '1');
        var hasSvc    = (opt.getAttribute('data-serviceable') === '1');
        var hasAny    = hasTax || hasSvc;
        var inclusive = (opt.getAttribute('data-inclusive') === '1') || folioGlobalNett;

        var added  = 0;
        var taxLbl = 'Tax & Service';
        if (hasAny && !inclusive) {
            var calc = folioCalcExclusiveTax(sub, scope, hasTax, hasSvc);
            added  = calc.added;
            taxLbl = calc.labels.length ? calc.labels.join(' + ') : (folioDescribeComponent(hasTax, hasSvc) + ' (++)');
        } else if (hasAny && inclusive) {
            taxLbl = (folioIsId ? 'Sudah Termasuk ' : 'Included: ') + folioDescribeComponent(hasTax, hasSvc) + ' (Nett)';
        } else {
            taxLbl = folioIsId ? 'Bebas Pajak & Service (Non-Tax)' : 'Non-Taxable';
        }

        var fmt = function(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); };
        prevSub.textContent  = fmt(sub);
        prevTaxL.textContent = taxLbl;
        prevTaxV.textContent = added > 0 ? ('+ ' + fmt(added)) : 'Rp 0';
        prevTaxR.className   = 'flex justify-between ' + (added > 0 ? 'text-amber-700' : (inclusive && hasAny ? 'text-emerald-700' : 'text-slate-400'));
        prevTot.textContent  = fmt(sub + added);
        prevBox.classList.remove('hidden');
    };

    window.folioOpenChargeModal = function() {
        var form = document.getElementById('form-folio-charge');
        if (form) form.reset();
        var extraSel  = document.getElementById('folio-extra-pick');
        var txSel     = document.getElementById('folio-tx-type-id');
        var txHid     = document.getElementById('folio-tx-type-hidden');
        var lockHint  = document.getElementById('folio-tx-locked-hint');
        var nettHint  = document.getElementById('folio-charge-nett-hint');
        var prevBox   = document.getElementById('folio-charge-preview');
        var saveBtn   = document.getElementById('btn-folio-charge-save');
        if (extraSel) {
            extraSel.value = '';
            if (extraSel.tomselect) extraSel.tomselect.clear(true);
        }
        if (txSel) {
            txSel.disabled = false;
            txSel.value = '';
            if (txSel.tomselect) { txSel.tomselect.enable(); txSel.tomselect.clear(true); }
        }
        if (txHid) txHid.value = '';
        if (lockHint) lockHint.classList.add('hidden');
        if (nettHint) nettHint.classList.add('hidden');
        if (prevBox) prevBox.classList.add('hidden');
        if (saveBtn) saveBtn.disabled = !extraSel;
        pmsOpenModal('modal-folio-charge');
    };

    window.folioApplyExtraCharge = function(sel) {
        var opt      = sel.options[sel.selectedIndex];
        var txSel    = document.getElementById('folio-tx-type-id');
        var txHid    = document.getElementById('folio-tx-type-hidden');
        var lockHint = document.getElementById('folio-tx-locked-hint');
        var nettHint = document.getElementById('folio-charge-nett-hint');
        var nettText = document.getElementById('folio-charge-nett-text');

        if (!opt || !opt.value) {
            document.getElementById('folio-charge-desc').value = '';
            document.getElementById('folio-charge-amount').value = '';
            if (txSel) {
                txSel.disabled = false;
                txSel.value = '';
                if (txSel.tomselect) { txSel.tomselect.enable(); txSel.tomselect.clear(true); }
            }
            if (txHid) txHid.value = '';
            if (lockHint) lockHint.classList.add('hidden');
            if (nettHint) nettHint.classList.add('hidden');
            folioUpdateChargePreview();
            return;
        }

        document.getElementById('folio-charge-desc').value = opt.getAttribute('data-name') || '';
        document.getElementById('folio-charge-amount').value = opt.getAttribute('data-price') || '';
        var itemTax  = (opt.getAttribute('data-taxable') === '1');
        var itemSvc  = (opt.getAttribute('data-serviceable') === '1');
        var itemAny  = itemTax || itemSvc;
        var itemIncl = (opt.getAttribute('data-inclusive') === '1') || folioGlobalNett;
        var compTxt  = folioDescribeComponent(itemTax, itemSvc);

        if (nettHint) {
            if (!itemAny) {
                nettHint.className = 'px-2.5 py-1.5 rounded-lg bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-semibold flex items-center gap-1.5';
                if (nettText) nettText.textContent = folioIsId
                    ? 'Item ini diset Bebas Pajak & Service (Non-Tax) di Master Extra Charge.'
                    : 'This item is configured as Non-Taxable in Master Extra Charges.';
            } else if (itemIncl) {
                nettHint.className = 'px-2.5 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-semibold flex items-center gap-1.5';
                if (nettText) nettText.textContent = folioIsId
                    ? ('Harga Nett — ' + compTxt + ' sudah termasuk (dipecah ke COA saat Night Audit).')
                    : ('Nett Price — ' + compTxt + ' included (extracted to COA during Night Audit).');
            } else {
                nettHint.className = 'px-2.5 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-semibold flex items-center gap-1.5';
                if (nettText) nettText.textContent = folioIsId
                    ? ('Harga ++ — ' + compTxt + ' otomatis ditambahkan di atas harga item.')
                    : ('++ Price — ' + compTxt + ' will be automatically added on top.');
            }
        }

        var mappedTxId = opt.getAttribute('data-tx-id') || '';
        if (mappedTxId && parseInt(mappedTxId, 10) > 0 && txSel) {
            txSel.value = mappedTxId;
            if (txHid) txHid.value = mappedTxId;
            txSel.disabled = true; // Read-only locked to master mapping
            if (txSel.tomselect) { txSel.tomselect.setValue(mappedTxId, true); txSel.tomselect.disable(); }
            if (lockHint) lockHint.classList.remove('hidden');
        } else if (txSel) {
            var cat = (opt.getAttribute('data-category') || '').toLowerCase();
            var codeMap = { room: 'EXTRA_BED', fnb: 'FNB', laundry: 'LAUNDRY', transport: 'MISC_OTHER', other: 'MISC_OTHER' };
            var desired = codeMap[cat] || '';
            var matchedVal = '';
            if (desired) {
                Array.from(txSel.options).forEach(function(o) {
                    if (o.getAttribute('data-code') === desired) {
                        o.selected = true;
                        matchedVal = o.value;
                        if (txHid) txHid.value = o.value;
                    }
                });
            }
            txSel.disabled = false;
            if (txSel.tomselect) {
                txSel.tomselect.enable();
                if (matchedVal) txSel.tomselect.setValue(matchedVal, true);
            }
            if (lockHint) lockHint.classList.add('hidden');
        }

        folioUpdateChargePreview();
    };

    window.folioSubmitCharge = async function(e) {
        e.preventDefault();
        var btn = document.getElementById('btn-folio-charge-save');
        var origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> ' + (folioIsId ? 'Menyimpan...' : 'Saving...');
        try {
            var resp = await fetch('<?= base_url('front-office/folio/post-charge') ?>', {
                method: 'POST',
                body: new FormData(e.target),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            if (data.status === 'success') {
                pmsCloseModal('modal-folio-charge');
                await folioFastRefresh(data.message);
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Error' });
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    };

    window.folioOpenPaymentModal = function() {
        pmsOpenModal('modal-folio-payment');
        window.folioAutoFillPayment();
    };

    window.folioAutoFillPayment = function() {
        var roomSel = document.getElementById('folio-pay-room-id');
        var amtInp  = document.getElementById('folio-pay-amount');
        if (!roomSel || !amtInp) return;
        var val = tabBalances[roomSel.value] || 0;
        if (val <= 0 && overallBalance > 0) val = overallBalance;
        amtInp.value = val > 0 ? Math.round(val) : '';
    };

    window.folioSubmitPayment = async function(e) {
        e.preventDefault();
        var btn = document.getElementById('btn-folio-pay-save');
        var origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> ' + (folioIsId ? 'Menyimpan...' : 'Saving...');
        try {
            var resp = await fetch('<?= base_url('front-office/folio/add-payment') ?>', {
                method: 'POST',
                body: new FormData(e.target),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            if (data.status === 'success') {
                pmsCloseModal('modal-folio-payment');
                await folioFastRefresh(data.message);
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Error' });
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    };

    window.folioOpenRefundModal = function() {
        pmsOpenModal('modal-folio-refund');
        window.folioAutoFillRefund();
    };

    window.folioAutoFillRefund = function() {
        var roomSel = document.getElementById('folio-refund-room-id');
        var amtInp  = document.getElementById('folio-refund-amount');
        if (!amtInp) return;
        var tabBal = roomSel ? (tabBalances[roomSel.value] || 0) : 0;
        var val = tabBal < 0 ? Math.abs(tabBal) : excessDeposit;
        amtInp.value = val > 0 ? Math.round(val) : '';
    };

    window.folioSubmitRefund = async function(e) {
        e.preventDefault();
        var btn = document.getElementById('btn-folio-refund-save');
        var origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> ' + (folioIsId ? 'Memproses...' : 'Processing...');
        try {
            var resp = await fetch('<?= base_url('front-office/folio/refund-deposit') ?>', {
                method: 'POST',
                body: new FormData(e.target),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            if (data.status === 'success') {
                pmsCloseModal('modal-folio-refund');
                await folioFastRefresh(data.message);
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Error' });
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    };

    window.folioOpenRebateModal = function(folioId, desc, origAmount) {
        document.getElementById('folio-rebate-id').value = folioId;
        document.getElementById('folio-rebate-orig-desc').textContent = desc || '-';
        document.getElementById('folio-rebate-orig-amt').textContent = 'Rp ' + Math.round(origAmount || 0).toLocaleString('id-ID');
        var amtInp = document.getElementById('folio-rebate-amount');
        amtInp.value = Math.round(origAmount || 0);
        amtInp.max   = Math.round(origAmount || 0);
        var catSel = document.getElementById('folio-rebate-reason-id');
        if (catSel) catSel.selectedIndex = 0;
        var refInp = document.getElementById('folio-rebate-ref');
        if (refInp) refInp.value = '';
        document.getElementById('folio-rebate-reason').value = '';
        pmsOpenModal('modal-folio-rebate');
    };

    window.folioSubmitRebate = async function(e) {
        e.preventDefault();
        var btn = document.getElementById('btn-folio-rebate-save');
        var origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> ' + (folioIsId ? 'Memproses...' : 'Processing...');
        try {
            var resp = await fetch('<?= base_url('front-office/folio/rebate-item') ?>', {
                method: 'POST',
                body: new FormData(e.target),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            if (data.status === 'success') {
                pmsCloseModal('modal-folio-rebate');
                await folioFastRefresh(data.message);
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Error' });
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    };

    window.folioOpenTransferModal = function(folioId, currentRoomId) {
        document.getElementById('folio-transfer-id').value = folioId;
        var sel = document.getElementById('folio-transfer-target');
        sel.value = currentRoomId || '';
        Array.from(sel.options).forEach(function(opt) {
            opt.disabled = (opt.value === (currentRoomId || ''));
        });
        pmsOpenModal('modal-folio-transfer');
    };

    window.folioSubmitTransfer = async function(e) {
        e.preventDefault();
        var btn = document.getElementById('btn-folio-transfer-save');
        var origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> ' + (folioIsId ? 'Menyimpan...' : 'Saving...');
        try {
            var resp = await fetch('<?= base_url('front-office/folio/transfer-item') ?>', {
                method: 'POST',
                body: new FormData(e.target),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            if (data.status === 'success') {
                pmsCloseModal('modal-folio-transfer');
                await folioFastRefresh(data.message);
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Error' });
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    };
})();
</script>
<?= $this->endSection() ?>
