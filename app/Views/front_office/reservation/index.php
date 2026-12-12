<?= $this->extend('layouts/main') ?>

<?php
    $statusBadge = [
        'Reserved'    => 'bg-emerald-50 text-emerald-700',
        'Checked-In'  => 'bg-blue-50 text-blue-700',
        'Checked-Out' => 'bg-slate-100 text-slate-600',
        'Cancelled'   => 'bg-rose-50 text-rose-700',
        'No-Show'     => 'bg-amber-50 text-amber-700',
    ];
    $tab = $active_tab ?? 'list';
?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="cil-calendar mr-2"></i> <?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <div class="flex flex-wrap items-center gap-2">
        <a href="<?= base_url('front-office/guest') ?>"
           class="bg-white border border-slate-200 text-slate-600 px-3 py-2 rounded-xl font-bold text-xs hover:bg-slate-50 flex items-center gap-1.5">
            <i class="cil-address-book"></i> <?= ld('App.guest_directory') ?>
        </a>
        <a href="<?= base_url('front-office/group-booking/create') ?>"
           class="bg-indigo-50 border border-indigo-200 text-indigo-700 px-3 py-2 rounded-xl font-bold text-xs hover:bg-indigo-100 flex items-center gap-1.5">
            <i class="cil-people"></i> <?= ld('App.new_group_booking') ?>
        </a>
        <a href="<?= base_url('front-office/reservation/create') ?>"
           class="bg-pms-primary text-white px-4 py-2 rounded-xl shadow-sm font-bold text-xs hover:opacity-90 flex items-center gap-1.5">
            <i class="cil-plus"></i> <?= ld('App.new_reservation') ?>
        </a>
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

<!-- Tab Switcher -->
<div class="mb-4 flex flex-wrap items-center gap-2">
    <a href="<?= base_url('front-office/reservation?tab=list') ?>"
       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-colors <?= $tab === 'list' ? 'bg-pms-primary text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <i class="cil-list mr-1"></i> <?= ld('App.tab_active_res') ?>
    </a>
    <a href="<?= base_url('front-office/reservation?tab=group') ?>"
       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-colors <?= $tab === 'group' ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <i class="cil-people mr-1"></i> <?= ld('App.tab_group_res') ?>
    </a>
    <a href="<?= base_url('front-office/reservation?tab=cancelled') ?>"
       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition-colors <?= $tab === 'cancelled' ? 'bg-rose-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' ?>">
        <i class="cil-ban mr-1"></i> <?= ld('App.tab_cancelled_res') ?>
    </a>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= base_url('front-office/reservation') ?>" class="mb-4 flex flex-wrap gap-2 items-center">
    <input type="hidden" name="tab" value="<?= esc($tab) ?>">
    <div class="relative flex-1 min-w-[180px]">
        <i class="cil-search absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
               placeholder="<?= esc(ld('App.search_res_placeholder')) ?>"
               class="w-full pl-8 pr-3 py-1.5 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
    </div>
    <?php if ($tab !== 'cancelled'): ?>
    <select name="status" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-xl">
        <option value="" <?= ($filters['status'] ?? '') === '' || ($filters['status'] ?? '') === 'Reserved' ? 'selected' : '' ?>>Reserved</option>
        <option value="Checked-In" <?= ($filters['status'] ?? '') === 'Checked-In' ? 'selected' : '' ?>>Checked-In</option>
        <option value="Checked-Out" <?= ($filters['status'] ?? '') === 'Checked-Out' ? 'selected' : '' ?>>Checked-Out</option>
        <option value="all" <?= ($filters['status'] ?? '') === 'all' ? 'selected' : '' ?>><?= ld('App.all_statuses') ?></option>
    </select>
    <?php endif; ?>
    <?php if ($tab !== 'group'): ?>
    <select name="booking_type" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_booking_types') ?></option>
        <option value="personal" <?= ($filters['booking_type'] ?? '') === 'personal' ? 'selected' : '' ?>><?= ld('App.personal_type') ?></option>
        <option value="group" <?= ($filters['booking_type'] ?? '') === 'group' ? 'selected' : '' ?>><?= ld('App.group_type') ?></option>
    </select>
    <?php endif; ?>
    <select name="source" onchange="this.form.submit()" class="px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_sources') ?></option>
        <?php foreach ($booking_sources ?? [] as $src): ?>
            <option value="<?= esc($src) ?>" <?= ($filters['source'] ?? '') === $src ? 'selected' : '' ?>><?= esc($src) ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" name="date_from" value="<?= esc($filters['date_from'] ?? '') ?>"
           class="px-2 py-1.5 text-xs bg-white border border-slate-200 rounded-xl" title="<?= esc(ld('App.check_in_date')) ?>">
    <button type="submit" class="px-3.5 py-1.5 bg-pms-primary text-white text-xs font-bold rounded-xl hover:opacity-90">
        <?= ld('App.search') ?>
    </button>
    <?php if (! empty($filters['q']) || ! empty($filters['status']) || ! empty($filters['booking_type']) || ! empty($filters['source']) || ! empty($filters['date_from'])): ?>
        <a href="<?= base_url('front-office/reservation?tab=' . esc($tab)) ?>" class="px-3 py-1.5 bg-slate-100 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-200">
            <?= ld('App.reset') ?>
        </a>
    <?php endif; ?>
</form>

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse border border-slate-200 text-[11px]">
            <thead>
                <tr class="bg-slate-100 border-b border-slate-300 text-[10px] font-bold text-slate-600 uppercase tracking-tight">
                    <th class="py-1.5 px-1.5 border-r border-slate-200 text-center w-10"><?= esc(ld('App.pms_col_legend')) ?></th>
                    <th class="py-1.5 px-1.5 border-r border-slate-200 min-w-[125px]">
                        <div class="text-slate-800"><?= esc(ld('App.guest_name')) ?></div>
                        <div class="text-[9px] font-normal text-slate-500 normal-case"><?= esc(ld('App.pms_col_checkin_remark')) ?></div>
                    </th>
                    <th class="py-1.5 px-1.5 border-r border-slate-200 text-center w-16">
                        <div class="text-slate-800"><?= esc(ld('App.room_short')) ?></div>
                        <div class="text-[9px] font-normal text-slate-500 normal-case"><?= esc(ld('App.pms_col_type')) ?></div>
                    </th>
                    <th class="py-1.5 px-1 border-r border-slate-200 text-center align-middle w-8">
                        <div class="text-slate-800"><?= esc(ld('App.pms_col_s')) ?></div>
                    </th>
                    <th class="py-1.5 px-1.5 border-r border-slate-200 text-center w-[72px]">
                        <div class="text-slate-800"><?= esc(ld('App.pms_col_in')) ?></div>
                        <div class="text-[9px] font-normal text-slate-500 normal-case"><?= esc(ld('App.pms_col_nights_stays')) ?></div>
                    </th>
                    <th class="py-1.5 px-1.5 border-r border-slate-200 text-center w-[72px]">
                        <div class="text-slate-800"><?= esc(ld('App.pms_col_out')) ?></div>
                        <div class="text-[9px] font-normal text-slate-500 normal-case"><?= esc(ld('App.pms_col_pax_child')) ?></div>
                    </th>
                    <th class="py-1.5 px-1.5 border-r border-slate-200 min-w-[90px]">
                        <div class="text-slate-800"><?= esc(ld('App.pms_col_source_via')) ?></div>
                        <div class="text-[9px] font-normal text-slate-500 normal-case"><?= esc(ld('App.booking_code')) ?></div>
                    </th>
                    <th class="py-1.5 px-1.5 border-r border-slate-200 min-w-[125px]">
                        <div class="text-slate-800"><?= esc(ld('App.pms_col_company_group')) ?></div>
                        <div class="text-[9px] font-normal text-slate-500 normal-case"><?= $tab === 'cancelled' ? esc(ld('App.cancel_reason')) : esc(ld('App.pms_col_cashier_remark')) ?></div>
                    </th>
                    <th class="py-1.5 px-1.5 border-r border-slate-200 text-center w-[72px]">
                        <div class="text-slate-800"><?= esc(ld('App.pms_col_folio')) ?></div>
                        <div class="text-[9px] font-normal text-slate-500 normal-case"><?= esc(ld('App.status')) ?></div>
                    </th>
                    <th class="py-1.5 px-1.5 border-r border-slate-200 text-right w-[76px]">
                        <div class="text-slate-800"><?= esc(ld('App.pms_col_rate_code')) ?></div>
                        <div class="text-[9px] font-normal text-slate-500 normal-case"><?= esc(ld('App.pms_col_rate_night')) ?></div>
                    </th>
                    <th class="py-1.5 px-1.5 border-r border-slate-200 text-right w-[82px]">
                        <div class="text-slate-800"><?= esc(ld('App.pms_col_balance_disc')) ?></div>
                        <div class="text-[9px] font-normal text-slate-500 normal-case"><?= esc(ld('App.pms_col_disc_short')) ?></div>
                    </th>
                    <th class="py-1.5 px-1.5 text-right w-[72px]"><?= esc(ld('App.actions')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200">
                <?php if (empty($reservations)): ?>
                <tr>
                    <td colspan="12" class="text-center py-10 text-slate-400">
                        <i class="cil-calendar text-3xl block mb-1"></i>
                        <?= $tab === 'cancelled' ? ld('App.no_cancelled_res') : ($tab === 'group' ? ld('App.no_group_res') : ld('App.no_reservations')) ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php $todayDate = ! empty($active_business_date) ? (string) $active_business_date : date('Y-m-d'); ?>
                <?php foreach ($reservations as $idx => $res): ?>
                <?php
                    $guestName   = trim(($res['first_name'] ?? '') . ' ' . ($res['last_name'] ?? '') . ($res['guest_title'] ? ', ' . $res['guest_title'] : ''));
                    $sClass      = $statusBadge[$res['status']] ?? 'bg-slate-100 text-slate-600';
                    $isCiToday   = ($res['status'] === 'Reserved' && $res['check_in_date'] === $todayDate);
                    $isCiOverdue = ($res['status'] === 'Reserved' && $res['check_in_date'] < $todayDate);
                    $isCoToday   = ($res['status'] === 'Checked-In' && $res['check_out_date'] === $todayDate);
                    $isCoOverdue = ($res['status'] === 'Checked-In' && $res['check_out_date'] < $todayDate);
                    $rmStatusCode = strtoupper((string) ($res['room_status_code'] ?? ''));
                    $rmStatusBadge = match ($rmStatusCode) {
                        'OD'  => 'bg-indigo-700 text-white',
                        'OC'  => 'bg-blue-700 text-white',
                        'OR'  => 'bg-amber-600 text-white',
                        'VR'  => 'bg-emerald-600 text-white',
                        'VC'  => 'bg-sky-500 text-white',
                        'VD'  => 'bg-blue-600 text-white',
                        'OOO' => 'bg-rose-600 text-white',
                        default => 'bg-slate-600 text-white',
                    };
                    $rowStripe     = $idx % 2 === 1 ? 'bg-slate-50/70' : 'bg-white';
                    $isGrp         = ! empty($res['is_group']);
                    $companyLine   = $isGrp
                        ? (trim((string) ($res['group_name'] ?? '')) ?: (trim((string) ($res['company_name'] ?? '')) ?: '—'))
                        : (trim((string) ($res['company_name'] ?? '')) ?: '—');
                    $companySub    = ($isGrp && ! empty($res['company_name']) && ($res['company_name'] !== ($res['group_name'] ?? '')))
                        ? trim((string) $res['company_name'])
                        : '';
                    $ciRemark      = trim((string) ($res['checkin_remark'] ?? ''));
                    $cashRemark    = trim((string) ($res['cashier_remark'] ?? ''));
                    $roomListStr   = ! empty($res['room_numbers']) ? implode(', ', $res['room_numbers']) : '';
                    $typeDisplay   = ! empty($res['room_type_codes']) ? $res['room_type_codes'] : ($res['room_types_summary'] ?? '');
                    $balAmt        = (float) ($res['folio_balance'] ?? 0);
                    $discAmt       = (float) ($res['discount_amount'] ?? 0);
                    $rateAfterDisc = (float) ($res['rate_after_disc'] ?? 0);
                    $statusLabel   = $res['status'] ?? '';
                ?>
                <tr class="<?= $rowStripe ?> hover:bg-blue-50/50 transition-colors align-top">
                    <td class="py-1.5 px-1.5 border-r border-slate-200 text-center whitespace-nowrap">
                        <div class="inline-flex items-center justify-center gap-0.5 text-[11px]">
                            <?php if (! empty($res['is_blacklisted'])): ?>
                                <span class="px-1 rounded bg-rose-600 text-white font-black text-[9px]" title="Blacklist">!</span>
                            <?php endif; ?>
                            <?php if (! empty($res['is_group'])): ?>
                                <span class="px-1 rounded bg-indigo-600 text-white font-black text-[9px]" title="Group">G</span>
                            <?php endif; ?>
                            <?php if (($res['guest_type'] ?? '') === 'VIP'): ?>
                                <span class="px-1 rounded bg-amber-400 text-slate-900 font-black text-[9px]" title="VIP">V</span>
                            <?php endif; ?>
                            <?php if (empty($res['is_blacklisted']) && empty($res['is_group']) && ($res['guest_type'] ?? '') !== 'VIP'): ?>
                                <i class="cil-user text-slate-400"></i>
                            <?php endif; ?>
                            <?php if ($ciRemark !== ''): ?>
                                <i class="cil-comment-square text-sky-600" title="<?= esc($ciRemark) ?>"></i>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-200">
                        <a href="<?= base_url('front-office/reservation/' . $res['id']) ?>" class="font-bold text-slate-900 hover:text-pms-primary hover:underline block leading-tight">
                            <?= esc($guestName) ?>
                        </a>
                        <div class="text-[10px] text-slate-500 truncate max-w-[155px] leading-tight mt-0.5" title="<?= esc($ciRemark) ?>">
                            <?= esc($ciRemark ?: '—') ?>
                        </div>
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-200 text-center whitespace-nowrap">
                        <?php if ($roomListStr !== ''): ?>
                            <div class="font-mono font-bold text-slate-900 leading-tight"><?= esc($roomListStr) ?></div>
                        <?php else: ?>
                            <div class="text-[10px] font-semibold text-amber-600 leading-tight">—</div>
                        <?php endif; ?>
                        <div class="text-[10px] text-slate-500 uppercase leading-tight mt-0.5">
                            <?= esc($typeDisplay ?: ((int) $res['room_count'] . ' ' . ld('App.rooms_unit'))) ?>
                        </div>
                    </td>
                    <td class="py-1.5 px-1 border-r border-slate-200 text-center align-middle whitespace-nowrap">
                        <?php if ($rmStatusCode !== ''): ?>
                            <span class="inline-block px-1 py-0.5 rounded text-[9px] font-black leading-none <?= $rmStatusBadge ?>">
                                <?= esc($rmStatusCode) ?>
                            </span>
                        <?php else: ?>
                            <span class="text-[10px] text-slate-300">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-200 text-center whitespace-nowrap">
                        <?php if ($isCiToday): ?>
                            <div class="px-1.5 py-0.5 rounded bg-amber-300 text-slate-900 font-black text-[10px] leading-tight">
                                <?= esc(ld('App.today')) ?>
                            </div>
                        <?php elseif ($isCiOverdue): ?>
                            <div class="px-1.5 py-0.5 rounded bg-rose-500 text-white font-black text-[10px] leading-tight" title="<?= esc(ld('App.overdue_badge')) ?>">
                                <?= date('d-M-y', strtotime($res['check_in_date'])) ?>
                            </div>
                        <?php else: ?>
                            <div class="font-bold text-slate-800 leading-tight"><?= date('d-M-y', strtotime($res['check_in_date'])) ?></div>
                        <?php endif; ?>
                        <div class="text-[10px] text-slate-500 leading-tight mt-0.5">
                            <?= (int) $res['nights'] ?> <?= esc(ld('App.days_unit')) ?>
                        </div>
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-200 text-center whitespace-nowrap">
                        <?php if ($isCoToday): ?>
                            <div class="px-1.5 py-0.5 rounded bg-cyan-300 text-slate-900 font-black text-[10px] leading-tight">
                                <?= esc(ld('App.today')) ?>
                            </div>
                        <?php elseif ($isCoOverdue): ?>
                            <div class="px-1.5 py-0.5 rounded bg-rose-500 text-white font-black text-[10px] leading-tight" title="<?= esc(ld('App.overdue_badge')) ?>">
                                <?= date('d-M-y', strtotime($res['check_out_date'])) ?>
                            </div>
                        <?php else: ?>
                            <div class="font-bold text-slate-800 leading-tight"><?= date('d-M-y', strtotime($res['check_out_date'])) ?></div>
                        <?php endif; ?>
                        <div class="text-[10px] text-slate-500 leading-tight mt-0.5">
                            <?= (int) ($res['adults'] ?? 1) ?><?= (int) ($res['children'] ?? 0) > 0 ? ' / ' . (int) $res['children'] : '' ?>
                        </div>
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-200 whitespace-nowrap">
                        <div class="font-bold text-sky-700 leading-tight uppercase text-[10px]">
                            <?= esc(trim((string) ($res['source'] ?? '')) ?: '—') ?>
                        </div>
                        <a href="<?= base_url('front-office/reservation/' . $res['id']) ?>" class="font-mono text-[10px] text-slate-500 hover:text-pms-primary hover:underline block leading-tight mt-0.5">
                            <?= esc($res['booking_code']) ?>
                        </a>
                    </td>
                    <td class="py-1.5 px-1.5 border-r border-slate-200">
                        <div class="font-bold text-slate-800 uppercase leading-tight truncate max-w-[155px]" title="<?= esc($companyLine . ($companySub !== '' ? ' · ' . $companySub : '')) ?>">
                            <?php if ($isGrp): ?>
                                <span class="px-1 py-0.2 rounded bg-indigo-100 text-indigo-700 font-black text-[9px] mr-1">GROUP</span>
                            <?php else: ?>
                                <span class="px-1 py-0.2 rounded bg-slate-100 text-slate-600 font-bold text-[9px] mr-1">PERSONAL</span>
                            <?php endif; ?>
                            <?= esc($companyLine) ?>
                            <?php if ($companySub !== ''): ?>
                                <span class="text-slate-500 font-semibold normal-case">· <?= esc($companySub) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php if ($tab === 'cancelled'): ?>
                            <div class="text-[10px] text-rose-600 truncate max-w-[155px] leading-tight mt-0.5" title="<?= esc($res['cancel_reason'] ?? '') ?>">
                                <?= esc($res['cancel_reason'] ?: '—') ?><?= ! empty($res['cancelled_at']) ? ' · ' . date('d/m H:i', strtotime($res['cancelled_at'])) : '' ?>
                            </div>
                        <?php else: ?>
                            <div class="text-[10px] text-slate-500 truncate max-w-[155px] leading-tight mt-0.5" title="<?= esc($cashRemark) ?>">
                                <?= esc($cashRemark ?: '—') ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="py-1.5 px-2 border-r border-slate-200 text-center whitespace-nowrap">
                        <a href="<?= base_url('front-office/folio/' . $res['id']) ?>" class="font-mono font-bold text-slate-700 hover:text-pms-primary hover:underline block leading-tight">
                            #<?= (int) $res['id'] ?>
                        </a>
                        <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[9px] font-bold leading-tight <?= $sClass ?>">
                            <?= esc($statusLabel) ?>
                        </span>
                    </td>
                    <td class="py-1.5 px-2 border-r border-slate-200 text-right whitespace-nowrap">
                        <div class="font-bold text-slate-800 leading-tight uppercase">
                            <?= esc(trim((string) ($res['rate_codes'] ?? '')) ?: '—') ?>
                        </div>
                        <div class="text-[10px] text-slate-500 font-mono leading-tight mt-0.5">
                            <?= $rateAfterDisc > 0 ? number_format($rateAfterDisc, 0, ',', '.') : '—' ?>
                        </div>
                    </td>
                    <td class="py-1.5 px-2 border-r border-slate-200 text-right whitespace-nowrap font-mono">
                        <div class="font-black leading-tight <?= $balAmt > 0 ? 'text-rose-600' : ($balAmt < 0 ? 'text-emerald-600' : 'text-slate-400') ?>">
                            <?php if ($balAmt > 0): ?>
                                +<?= number_format($balAmt, 0, ',', '.') ?>
                            <?php elseif ($balAmt < 0): ?>
                                -<?= number_format(abs($balAmt), 0, ',', '.') ?>
                            <?php else: ?>
                                0
                            <?php endif; ?>
                        </div>
                        <div class="text-[10px] text-slate-500 leading-tight mt-0.5">
                            <?= $discAmt > 0 ? number_format($discAmt, 0, ',', '.') : '0' ?>
                        </div>
                    </td>
                    <td class="py-1.5 px-2 whitespace-nowrap">
                        <div class="flex items-center justify-end gap-1">
                            <a href="<?= base_url('front-office/reservation/' . $res['id']) ?>"
                               class="px-2 py-1 rounded bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-[10px] inline-flex items-center gap-1 transition-colors">
                                <i class="cil-magnifying-glass"></i> Detail
                            </a>
                            <?php if ($tab === 'cancelled'): ?>
                            <form method="post" action="<?= base_url('front-office/reservation/restore/' . $res['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_restore_title'), 'js') ?>', html: '<b><?= esc($res['booking_code'], 'js') ?></b>', icon: 'question', confirmText: '<?= esc(ld('App.yes_restore'), 'js') ?>', confirmColor: '#10b981' })">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-1.5 py-1 rounded bg-emerald-50 text-emerald-700 hover:bg-emerald-100 transition-colors text-[10px]"
                                        title="<?= esc(ld('App.restore_reservation')) ?>">
                                    <i class="cil-reload"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
