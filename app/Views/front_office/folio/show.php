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
                    <div class="text-sm font-black text-rose-600 font-mono mt-0.5">Rp <?= number_format((float) $total_debits, 0, ',', '.') ?></div>
                </div>
                <div class="px-3.5 py-2 rounded-xl bg-emerald-50/70 border border-emerald-100">
                    <div class="text-[10px] font-bold text-emerald-600 uppercase"><?= esc(ld('App.folio_total_payments')) ?></div>
                    <div class="text-sm font-black text-emerald-600 font-mono mt-0.5">Rp <?= number_format((float) $total_credits, 0, ',', '.') ?></div>
                </div>
                <div class="px-3.5 py-2 rounded-xl <?= $folio_balance > 0 ? 'bg-rose-600 text-white' : 'bg-emerald-600 text-white' ?>">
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
                                        <?php $isCredit = ($t['debit_credit'] ?? 'DEBIT') === 'CREDIT'; ?>
                                        <tr class="hover:bg-slate-50/80 transition-colors">
                                            <td class="px-3 py-2.5 whitespace-nowrap font-mono text-[11px] text-slate-500">
                                                <?= date('d/m/Y H:i', strtotime($t['created_at'])) ?>
                                            </td>
                                            <td class="px-3 py-2.5 whitespace-nowrap">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $isCredit ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' ?>">
                                                    <?= esc($t['type_name'] ?? '-') ?>
                                                </span>
                                            </td>
                                            <td class="px-3 py-2.5">
                                                <div class="font-semibold text-slate-800"><?= esc($t['description']) ?></div>
                                                <?php if ($isCredit && (! empty($t['payment_method_name']) || ! empty($t['ref_number']) || ! empty($t['payment_remarks']))): ?>
                                                    <div class="text-[10px] text-emerald-700">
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
                                                        <form method="post" action="<?= base_url('front-office/folio/void-item/' . $t['id']) ?>" class="inline">
                                                            <?= csrf_field() ?>
                                                            <button type="button"
                                                                    onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.folio_void_item'), 'js') ?>', '<?= esc(ld('App.folio_void_confirm'), 'js') ?>', '<?= esc(ld('App.folio_yes_void'), 'js') ?>')"
                                                                    class="p-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs"
                                                                    title="<?= esc(ld('App.folio_void_item')) ?>">
                                                                <i class="cil-trash"></i>
                                                            </button>
                                                        </form>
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

            <?php if (! empty($extraCharges)): ?>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_quick_extra_charge')) ?></label>
                    <select name="extra_charge_id" id="folio-extra-pick" onchange="folioApplyExtraCharge(this)"
                            class="w-full px-3 py-2 bg-indigo-50/60 border border-indigo-200 rounded-xl text-xs font-semibold text-slate-800">
                        <option value=""><?= esc(ld('App.folio_manual_entry')) ?></option>
                        <?php foreach ($extraCharges as $ec): ?>
                            <?php
                            $ecTaxTag = empty($ec['is_taxable'])
                                ? ld('App.non_taxable_badge')
                                : ((! empty($ec['is_tax_inclusive']) || ! empty($global_tax_inclusive)) ? 'Nett' : '++');
                            ?>
                            <option value="<?= (int) $ec['id'] ?>"
                                    data-name="<?= esc($ec['name']) ?>"
                                    data-price="<?= (float) $ec['price'] ?>"
                                    data-taxable="<?= (int) ($ec['is_taxable'] ?? 0) ?>"
                                    data-inclusive="<?= (int) ($ec['is_tax_inclusive'] ?? 0) ?>"
                                    data-tx-id="<?= (int) ($ec['transaction_type_id'] ?? 0) ?>"
                                    data-tx-name="<?= esc($ec['tx_name'] ?? '') ?>"
                                    data-category="<?= esc($ec['category'] ?? '') ?>">
                                [<?= esc($ec['code']) ?>] <?= esc($ec['name']) ?> — Rp <?= number_format((float) $ec['price'], 0, ',', '.') ?> (<?= esc($ecTaxTag) ?>)<?= ! empty($ec['coa_code']) ? ' · COA ' . esc($ec['coa_code']) : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <div class="<?= ! empty($is_multi_folio) ? 'grid grid-cols-2 gap-3' : '' ?>">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_tx_type')) ?> *</label>
                    <input type="hidden" name="transaction_type_id" id="folio-tx-type-hidden" value="">
                    <select id="folio-tx-type-id" required onchange="document.getElementById('folio-tx-type-hidden').value = this.value"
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
                    <input type="number" name="qty" value="1" min="1" required
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.folio_unit_price')) ?> *</label>
                    <input type="number" step="0.01" min="1" name="amount" id="folio-charge-amount" required
                           class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono text-right">
                </div>
            </div>

            <div id="folio-tax-wrap" class="space-y-1.5">
                <label class="flex items-center gap-2 text-xs font-semibold text-slate-600 cursor-pointer">
                    <input type="checkbox" name="apply_tax" id="folio-charge-tax" value="1" class="rounded border-slate-300 text-pms-primary">
                    <span><?= esc(ld('App.folio_apply_tax')) ?></span>
                </label>
                <div id="folio-charge-nett-hint" class="hidden px-2.5 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-[11px] font-semibold flex items-center gap-1.5">
                    <i class="cil-check-circle"></i>
                    <span id="folio-charge-nett-text"><?= esc(ld('App.folio_nett_auto_hint')) ?></span>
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

    window.folioSwitchTab = function(activeKey) {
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

    window.folioOpenChargeModal = function() {
        var form = document.getElementById('form-folio-charge');
        if (form) form.reset();
        var txSel = document.getElementById('folio-tx-type-id');
        var txHid = document.getElementById('folio-tx-type-hidden');
        var lockHint = document.getElementById('folio-tx-locked-hint');
        var taxCb    = document.getElementById('folio-charge-tax');
        var nettHint = document.getElementById('folio-charge-nett-hint');
        var globalNett = <?= ! empty($global_tax_inclusive) ? 'true' : 'false' ?>;
        if (txSel) {
            txSel.disabled = false;
            txSel.value = '';
        }
        if (txHid) txHid.value = '';
        if (lockHint) lockHint.classList.add('hidden');
        if (taxCb) {
            taxCb.checked = !globalNett;
            taxCb.disabled = globalNett;
        }
        if (nettHint) {
            nettHint.classList.toggle('hidden', !globalNett);
        }
        pmsOpenModal('modal-folio-charge');
    };

    window.folioApplyExtraCharge = function(sel) {
        var opt = sel.options[sel.selectedIndex];
        var txSel = document.getElementById('folio-tx-type-id');
        var txHid = document.getElementById('folio-tx-type-hidden');
        var lockHint = document.getElementById('folio-tx-locked-hint');
        var taxCb    = document.getElementById('folio-charge-tax');
        var nettHint = document.getElementById('folio-charge-nett-hint');
        var globalNett = <?= ! empty($global_tax_inclusive) ? 'true' : 'false' ?>;

        if (!opt || !opt.value) {
            // Switched back to Manual Entry -> unlock DEBIT transaction type selector
            if (txSel) txSel.disabled = false;
            if (lockHint) lockHint.classList.add('hidden');
            if (taxCb) {
                taxCb.checked = !globalNett;
                taxCb.disabled = globalNett;
            }
            if (nettHint) nettHint.classList.toggle('hidden', !globalNett);
            return;
        }

        document.getElementById('folio-charge-desc').value = opt.getAttribute('data-name') || '';
        document.getElementById('folio-charge-amount').value = opt.getAttribute('data-price') || '';
        var itemTaxable = (opt.getAttribute('data-taxable') === '1');
        var itemIncl    = (opt.getAttribute('data-inclusive') === '1') || globalNett;
        if (taxCb) {
            taxCb.checked  = itemTaxable && !itemIncl;
            taxCb.disabled = itemIncl;
        }
        if (nettHint) {
            nettHint.classList.toggle('hidden', !itemIncl);
        }

        var mappedTxId = opt.getAttribute('data-tx-id') || '';
        if (mappedTxId && parseInt(mappedTxId, 10) > 0 && txSel) {
            txSel.value = mappedTxId;
            if (txHid) txHid.value = mappedTxId;
            txSel.disabled = true; // Read-only locked to master mapping
            if (lockHint) lockHint.classList.remove('hidden');
        } else if (txSel) {
            var cat = (opt.getAttribute('data-category') || '').toLowerCase();
            var codeMap = { room: 'EXTRA_BED', fnb: 'FNB', laundry: 'LAUNDRY', transport: 'MISC_OTHER', other: 'MISC_OTHER' };
            var desired = codeMap[cat] || '';
            if (desired) {
                Array.from(txSel.options).forEach(function(o) {
                    if (o.getAttribute('data-code') === desired) {
                        o.selected = true;
                        if (txHid) txHid.value = o.value;
                    }
                });
            }
            txSel.disabled = false;
            if (lockHint) lockHint.classList.add('hidden');
        }
    };

    window.folioSubmitCharge = async function(e) {
        e.preventDefault();
        var btn = document.getElementById('btn-folio-charge-save');
        btn.disabled = true;
        try {
            var resp = await fetch('<?= base_url('front-office/folio/post-charge') ?>', {
                method: 'POST',
                body: new FormData(e.target),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            if (data.status === 'success') {
                pmsCloseModal('modal-folio-charge');
                window.location.reload();
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Error' });
                btn.disabled = false;
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
            btn.disabled = false;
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
        btn.disabled = true;
        try {
            var resp = await fetch('<?= base_url('front-office/folio/add-payment') ?>', {
                method: 'POST',
                body: new FormData(e.target),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            if (data.status === 'success') {
                pmsCloseModal('modal-folio-payment');
                window.location.reload();
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Error' });
                btn.disabled = false;
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
            btn.disabled = false;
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
        btn.disabled = true;
        try {
            var resp = await fetch('<?= base_url('front-office/folio/transfer-item') ?>', {
                method: 'POST',
                body: new FormData(e.target),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            if (data.status === 'success') {
                pmsCloseModal('modal-folio-transfer');
                window.location.reload();
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Error' });
                btn.disabled = false;
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
            btn.disabled = false;
        }
    };
})();
</script>
<?= $this->endSection() ?>
