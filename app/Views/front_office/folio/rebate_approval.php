<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?><i class="cil-contrast mr-2"></i><?= ld('App.rebate_approval_title') ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <?php if (! empty($caps['can_l1']) || ! empty($caps['can_final'])): ?>
    <button type="button" onclick="pmsOpenModal('modal-rebate-reasons')" class="bg-white border border-slate-200 text-slate-700 px-3.5 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
        <i class="cil-tags"></i> <?= ld('App.rebate_manage_reasons') ?>
    </button>
    <?php endif; ?>
    <a href="<?= base_url('front-office/folio') ?>" class="pms-gradient px-3.5 py-2 rounded-xl shadow-sm font-bold text-xs flex items-center gap-1.5">
        <i class="cil-wallet"></i> <?= ld('App.folio_title') ?>
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php if (session('success')): ?>
<div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span></div>
<?php endif; ?>
<?php if (session('error')): ?>
<div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2"><i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span></div>
<?php endif; ?>

<!-- 3-Stage SOP Guide Strip -->
<div class="mb-4 bg-indigo-50/80 border border-indigo-200 rounded-2xl px-4 py-3 text-xs text-indigo-950 flex flex-wrap items-center justify-between gap-2">
    <div class="flex flex-wrap items-center gap-2 font-semibold">
        <span class="px-2 py-0.5 rounded-full bg-indigo-600 text-white text-[10px] font-black uppercase">SOP 3-Stage</span>
        <span><b>1.</b> <?= ld('App.rebate_stage_1') ?></span>
        <i class="cil-arrow-right text-indigo-400"></i>
        <span><b>2.</b> <?= ld('App.rebate_stage_2') ?></span>
        <i class="cil-arrow-right text-indigo-400"></i>
        <span><b>3.</b> <?= ld('App.rebate_stage_3') ?></span>
    </div>
    <div class="text-[11px] font-bold text-indigo-700">
        <?php if (! empty($caps['can_final'])): ?>
            <i class="cil-shield-alt mr-1"></i><?= ld('App.rebate_your_auth_final') ?>
        <?php elseif (! empty($caps['can_l1'])): ?>
            <i class="cil-check-circle mr-1"></i><?= ld('App.rebate_your_auth_l1') ?>
        <?php else: ?>
            <i class="cil-user mr-1"></i><?= ld('App.rebate_your_auth_requester') ?>
        <?php endif; ?>
    </div>
</div>

<!-- KPI Strip -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-4">
    <div class="bg-white rounded-2xl border border-amber-200 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-amber-600"><?= ld('App.rebate_status_pending_l1') ?></div>
        <div class="text-2xl font-black text-amber-700 mt-0.5"><?= (int) ($kpi['pending_l1'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-blue-200 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-blue-600"><?= ld('App.rebate_status_pending_final') ?></div>
        <div class="text-2xl font-black text-blue-700 mt-0.5"><?= (int) ($kpi['pending_final'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-200 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-emerald-600"><?= ld('App.rebate_status_approved') ?></div>
        <div class="text-2xl font-black text-emerald-700 mt-0.5"><?= (int) ($kpi['approved'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-rose-200 p-3.5 shadow-sm">
        <div class="text-[10px] font-bold uppercase text-rose-600"><?= ld('App.rebate_status_rejected') ?></div>
        <div class="text-2xl font-black text-rose-700 mt-0.5"><?= (int) ($kpi['rejected'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-3.5 shadow-sm col-span-2 lg:col-span-1">
        <div class="text-[10px] font-bold uppercase text-slate-500"><?= ld('App.rebate_total_approved') ?></div>
        <div class="text-base font-black text-slate-800 font-mono mt-1">Rp <?= number_format((float) ($kpi['approved_amt'] ?? 0), 0, ',', '.') ?></div>
    </div>
</div>

<!-- Filter Bar -->
<form method="get" class="bg-white rounded-2xl border border-slate-200/80 p-3.5 mb-4 flex flex-wrap items-center gap-2.5 text-xs shadow-sm">
    <select name="status" onchange="this.form.submit()" class="px-3 py-2 border border-slate-200 rounded-xl bg-white font-semibold">
        <option value=""><?= ld('App.all_statuses') ?></option>
        <option value="Pending L1" <?= $status_filter === 'Pending L1' ? 'selected' : '' ?>>1. <?= ld('App.rebate_status_pending_l1') ?></option>
        <option value="Pending Final" <?= $status_filter === 'Pending Final' ? 'selected' : '' ?>>2. <?= ld('App.rebate_status_pending_final') ?></option>
        <option value="Approved" <?= $status_filter === 'Approved' ? 'selected' : '' ?>>3. <?= ld('App.rebate_status_approved') ?></option>
        <option value="Rejected" <?= $status_filter === 'Rejected' ? 'selected' : '' ?>><?= ld('App.rebate_status_rejected') ?></option>
    </select>
    <input type="text" name="q" value="<?= esc($search) ?>" placeholder="<?= esc(ld('App.search_placeholder')) ?> (Voucher / Booking / Guest)..." class="flex-1 min-w-[200px] px-3 py-2 border border-slate-200 rounded-xl">
    <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white font-bold"><?= ld('App.search') ?></button>
    <?php if ($status_filter !== '' || $search !== ''): ?>
        <a href="<?= base_url('front-office/rebate-approval') ?>" class="px-3 py-2 rounded-xl border border-slate-200 text-slate-500 font-bold"><?= ld('App.reset') ?></a>
    <?php endif; ?>
</form>

<!-- Rebate Approval Queue Table -->
<div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase">
                    <th class="py-2.5 px-3">Voucher / <?= ld('App.date') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.guest_name') ?> / Folio</th>
                    <th class="py-2.5 px-3"><?= ld('App.rebate_charge_and_reason') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.folio_rebate_amount') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.rebate_approval_trail') ?></th>
                    <th class="py-2.5 px-3 text-right"><?= ld('App.actions') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($requests)): ?>
                    <tr><td colspan="6" class="text-center py-10 text-slate-400"><?= ld('App.no_data') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($requests as $r): ?>
                        <?php
                            $st = (string) $r['status'];
                            $stCls = match ($st) {
                                'Pending L1'    => 'bg-amber-100 text-amber-800',
                                'Pending Final' => 'bg-blue-100 text-blue-800',
                                'Approved'      => 'bg-emerald-100 text-emerald-800',
                                default         => 'bg-rose-100 text-rose-700',
                            };
                            $stLabel = match ($st) {
                                'Pending L1'    => ld('App.rebate_status_pending_l1'),
                                'Pending Final' => ld('App.rebate_status_pending_final'),
                                'Approved'      => ld('App.rebate_status_approved'),
                                default         => ld('App.rebate_status_rejected'),
                            };
                            $guestName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?: '-';
                        ?>
                        <tr class="hover:bg-slate-50/70 align-top">
                            <td class="py-3 px-3 whitespace-nowrap">
                                <div class="font-mono font-black text-slate-800"><?= esc($r['voucher_no']) ?></div>
                                <div class="text-[10px] text-slate-400"><?= date('d/m/Y', strtotime($r['business_date'])) ?></div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold <?= $stCls ?>"><?= esc($stLabel) ?></span>
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap">
                                <div class="font-bold text-slate-800"><?= esc($guestName) ?></div>
                                <a href="<?= base_url('front-office/folio/' . (int) $r['reservation_id']) ?>" class="text-[10.5px] font-mono font-bold text-pms-primary hover:underline">
                                    <?= esc($r['booking_code'] ?: ('RES#' . $r['reservation_id'])) ?>
                                    <?= ! empty($r['room_number']) ? ' · RM ' . esc($r['room_number']) : '' ?>
                                </a>
                            </td>
                            <td class="py-3 px-3 max-w-xs">
                                <div class="font-bold text-slate-800"><?= esc($r['original_description']) ?></div>
                                <div class="inline-flex items-center gap-1 mt-0.5">
                                    <span class="px-1.5 py-0.2 rounded bg-indigo-50 text-indigo-700 text-[10px] font-bold"><?= esc($r['reason_category']) ?></span>
                                    <?php if (! empty($r['coa_code'])): ?>
                                        <span class="text-[10px] font-mono text-slate-400">COA <?= esc($r['coa_code']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-[11px] text-slate-600 mt-1"><?= esc($r['reason_detail']) ?></div>
                                <?php if (! empty($r['supporting_ref'])): ?>
                                    <div class="text-[10px] text-slate-400 mt-0.5">Ref: <?= esc($r['supporting_ref']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                <div class="font-mono font-black text-indigo-700 text-sm">Rp <?= number_format((float) $r['rebate_amount'], 0, ',', '.') ?></div>
                                <div class="text-[10px] text-slate-400 font-mono">/ Rp <?= number_format((float) $r['original_amount'], 0, ',', '.') ?></div>
                            </td>
                            <td class="py-3 px-3 text-[10.5px] space-y-1 whitespace-nowrap">
                                <div class="text-slate-700"><span class="font-bold text-slate-500">1. Req:</span> <?= esc($r['requester_name'] ?: '-') ?> <span class="text-slate-400"><?= ! empty($r['requested_at']) ? date('d/m H:i', strtotime($r['requested_at'])) : '' ?></span></div>
                                <?php if (! empty($r['verified_l1_by'])): ?>
                                    <div class="text-blue-700"><span class="font-bold">2. L1:</span> <?= esc($r['l1_name'] ?: '-') ?> <span class="text-slate-400"><?= ! empty($r['verified_l1_at']) ? date('d/m H:i', strtotime($r['verified_l1_at'])) : '' ?></span></div>
                                <?php else: ?>
                                    <div class="text-slate-400">2. L1: —</div>
                                <?php endif; ?>
                                <?php if (! empty($r['approved_final_by'])): ?>
                                    <div class="text-emerald-700 font-bold"><span>3. Final:</span> <?= esc($r['final_name'] ?: '-') ?> <span class="font-normal text-slate-400"><?= ! empty($r['approved_final_at']) ? date('d/m H:i', strtotime($r['approved_final_at'])) : '' ?></span></div>
                                <?php elseif (! empty($r['rejected_by'])): ?>
                                    <div class="text-rose-600 font-bold">Rejected: <?= esc($r['rejecter_name'] ?: '-') ?> — <?= esc($r['rejection_reason']) ?></div>
                                <?php else: ?>
                                    <div class="text-slate-400">3. Final: —</div>
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-3 text-right whitespace-nowrap">
                                <div class="inline-flex flex-col items-end gap-1">
                                    <?php if ($st === 'Pending L1' && ! empty($caps['can_l1'])): ?>
                                        <div class="flex items-center gap-1">
                                            <button type="button" onclick="openRebateL1Modal(<?= (int) $r['id'] ?>, '<?= esc($r['voucher_no'], 'js') ?>', <?= (float) $r['rebate_amount'] ?>)"
                                                    class="px-2.5 py-1 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-bold text-[10.5px]">
                                                <i class="cil-check mr-0.5"></i> <?= ld('App.rebate_btn_verify_l1') ?>
                                            </button>
                                            <button type="button" onclick="openRebateRejectModal(<?= (int) $r['id'] ?>, '<?= esc($r['voucher_no'], 'js') ?>')"
                                                    class="px-2 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-[10.5px]">
                                                Reject
                                            </button>
                                        </div>
                                    <?php elseif ($st === 'Pending Final' && ! empty($caps['can_final'])): ?>
                                        <div class="flex items-center gap-1">
                                            <button type="button" onclick="openRebateFinalModal(<?= (int) $r['id'] ?>, '<?= esc($r['voucher_no'], 'js') ?>', <?= (float) $r['rebate_amount'] ?>)"
                                                    class="px-2.5 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[10.5px]">
                                                <i class="cil-check-alt mr-0.5"></i> <?= ld('App.rebate_btn_approve_final') ?>
                                            </button>
                                            <button type="button" onclick="openRebateRejectModal(<?= (int) $r['id'] ?>, '<?= esc($r['voucher_no'], 'js') ?>')"
                                                    class="px-2 py-1 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-700 font-bold text-[10.5px]">
                                                Reject
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                    <a href="<?= base_url('front-office/rebate-approval/voucher/' . (int) $r['id']) ?>" target="_blank"
                                       class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-[10px] inline-flex items-center gap-1">
                                        <i class="cil-print"></i> Voucher
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Stage 2: Verify L1 (Dept Head) -->
<div id="modal-rebate-l1" class="pms-modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-blue-200 bg-blue-50 text-blue-950 flex items-center justify-between">
            <h3 class="font-black text-sm"><i class="cil-check-circle mr-1.5"></i><?= ld('App.rebate_btn_verify_l1') ?> (<span id="l1-voucher-no"></span>)</h3>
            <button type="button" onclick="pmsCloseModal('modal-rebate-l1')" class="text-blue-700 hover:text-blue-950"><i class="cil-x"></i></button>
        </div>
        <form id="form-rebate-l1" method="post" action="" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="p-3 rounded-xl bg-blue-50/70 border border-blue-200 text-blue-900">
                <div><?= ld('App.folio_rebate_amount') ?>: <strong class="font-mono" id="l1-amount">Rp 0</strong></div>
                <div class="text-[10.5px] text-blue-700 mt-1"><?= ld('App.rebate_l1_hint') ?></div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?> (Dept Head / FOM)</label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl" placeholder="Catatan verifikasi operasional..."></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="pmsCloseModal('modal-rebate-l1')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold"><?= ld('App.rebate_btn_verify_l1') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Stage 3: Final Approve & Post to Folio + USALI Journal -->
<div id="modal-rebate-final" class="pms-modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-emerald-200 bg-emerald-50 text-emerald-950 flex items-center justify-between">
            <h3 class="font-black text-sm"><i class="cil-shield-alt mr-1.5"></i><?= ld('App.rebate_btn_approve_final') ?> (<span id="final-voucher-no"></span>)</h3>
            <button type="button" onclick="pmsCloseModal('modal-rebate-final')" class="text-emerald-700 hover:text-emerald-950"><i class="cil-x"></i></button>
        </div>
        <form id="form-rebate-final" method="post" action="" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="p-3 rounded-xl bg-emerald-50/80 border border-emerald-200 text-emerald-900">
                <div><?= ld('App.folio_rebate_amount') ?>: <strong class="font-mono" id="final-amount">Rp 0</strong></div>
                <div class="text-[10.5px] text-emerald-700 mt-1"><?= ld('App.rebate_final_hint') ?></div>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.notes') ?> (IA / CA / GM)</label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl" placeholder="Catatan approval akhir..."></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="pmsCloseModal('modal-rebate-final')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold"><?= ld('App.rebate_btn_approve_final') ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Reject -->
<div id="modal-rebate-reject" class="pms-modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
        <div class="px-5 py-3.5 border-b border-rose-200 bg-rose-50 text-rose-950 flex items-center justify-between">
            <h3 class="font-black text-sm"><i class="cil-ban mr-1.5"></i>Reject Rebate (<span id="reject-voucher-no"></span>)</h3>
            <button type="button" onclick="pmsCloseModal('modal-rebate-reject')" class="text-rose-700 hover:text-rose-950"><i class="cil-x"></i></button>
        </div>
        <form id="form-rebate-reject" method="post" action="" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= ld('App.rebate_reject_reason') ?> *</label>
                <textarea name="rejection_reason" rows="3" required class="w-full px-3 py-2 border border-rose-200 rounded-xl" placeholder="Jelaskan alasan penolakan pengajuan rebate..."></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="pmsCloseModal('modal-rebate-reject')" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-600 font-bold"><?= ld('App.cancel') ?></button>
                <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold">Reject</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Master Rebate Reason Categories -->
<div id="modal-rebate-reasons" class="pms-modal-backdrop fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-black text-slate-800 text-sm"><?= ld('App.rebate_manage_reasons') ?></h3>
            <button type="button" onclick="pmsCloseModal('modal-rebate-reasons')" class="text-slate-400 hover:text-slate-600"><i class="cil-x"></i></button>
        </div>
        <div class="p-5 space-y-4 text-xs">
            <div class="max-h-48 overflow-y-auto divide-y divide-slate-100 border border-slate-200 rounded-xl">
                <?php foreach ($reasons as $rs): ?>
                    <div class="px-3 py-2 flex items-center justify-between gap-2">
                        <div>
                            <span class="font-mono font-bold text-slate-500 text-[10px] mr-1.5"><?= esc($rs['code']) ?></span>
                            <span class="font-bold text-slate-800"><?= esc($rs['name_id']) ?></span>
                            <span class="text-slate-400 text-[10.5px]"> / <?= esc($rs['name_en']) ?></span>
                        </div>
                        <form method="post" action="<?= base_url('front-office/rebate-approval/reasons/delete/' . (int) $rs['id']) ?>" onsubmit="return confirm('<?= esc(ld('App.confirm_delete'), 'js') ?>')">
                            <?= csrf_field() ?>
                            <button type="submit" class="p-1 text-rose-500 hover:bg-rose-50 rounded"><i class="cil-x"></i></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
            <form method="post" action="<?= base_url('front-office/rebate-approval/reasons/store') ?>" class="space-y-2.5 pt-2 border-t border-slate-100">
                <?= csrf_field() ?>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block font-bold text-slate-600 mb-1"><?= ld('App.code') ?> *</label>
                        <input type="text" name="code" required placeholder="NO_SHOW_ADJ" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl uppercase font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Nama (ID) *</label>
                        <input type="text" name="name_id" required class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-600 mb-1">Name (EN)</label>
                        <input type="text" name="name_en" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-xl">
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="pms-gradient px-4 py-1.5 rounded-xl font-bold">+ <?= ld('App.save') ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openRebateL1Modal(id, voucherNo, amt) {
    document.getElementById('l1-voucher-no').textContent = voucherNo;
    document.getElementById('l1-amount').textContent = 'Rp ' + Math.round(amt).toLocaleString('id-ID');
    document.getElementById('form-rebate-l1').action = '<?= base_url('front-office/rebate-approval/verify-l1') ?>/' + id;
    pmsOpenModal('modal-rebate-l1');
}
function openRebateFinalModal(id, voucherNo, amt) {
    document.getElementById('final-voucher-no').textContent = voucherNo;
    document.getElementById('final-amount').textContent = 'Rp ' + Math.round(amt).toLocaleString('id-ID');
    document.getElementById('form-rebate-final').action = '<?= base_url('front-office/rebate-approval/approve-final') ?>/' + id;
    pmsOpenModal('modal-rebate-final');
}
function openRebateRejectModal(id, voucherNo) {
    document.getElementById('reject-voucher-no').textContent = voucherNo;
    document.getElementById('form-rebate-reject').action = '<?= base_url('front-office/rebate-approval/reject') ?>/' + id;
    pmsOpenModal('modal-rebate-reject');
}
</script>

<?= $this->endSection() ?>
