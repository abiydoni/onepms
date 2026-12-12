<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-2">
    <i class="cil-door text-pms-primary"></i>
    <span><?= esc(ld('App.ci_page_title')) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('front-office/check-in?tab=walkin') ?>"
       class="px-3.5 py-2 rounded-xl text-xs font-bold <?= $tab === 'walkin' ? 'bg-emerald-600 text-white shadow' : 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' ?> transition-all inline-flex items-center gap-1.5">
        <i class="cil-plus"></i> <?= esc(ld('App.ci_tab_walkin')) ?>
    </a>
    <a href="<?= base_url('front-office/reservation/create') ?>"
       class="px-3.5 py-2 rounded-xl text-xs font-bold pms-gradient text-white shadow hover:opacity-95 transition-all inline-flex items-center gap-1.5">
        <i class="cil-calendar-check"></i> <?= esc(ld('App.new_reservation')) ?>
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$tabDefs = [
    'arrival'    => ['label' => ld('App.ci_tab_arrival'),    'icon' => 'cil-list',           'badge' => $counts['arrival'] ?? 0,    'badgeClass' => 'bg-amber-100 text-amber-700'],
    'inhouse'    => ['label' => ld('App.ci_tab_inhouse'),    'icon' => 'cil-home',           'badge' => $counts['inhouse'] ?? 0,    'badgeClass' => 'bg-emerald-100 text-emerald-700'],
    'out'        => ['label' => ld('App.ci_tab_out'),        'icon' => 'cil-account-logout', 'badge' => $counts['out'] ?? 0,        'badgeClass' => 'bg-slate-200 text-slate-700'],
    'assignment' => ['label' => ld('App.ci_tab_assignment'), 'icon' => 'cil-bed',            'badge' => $counts['unassigned'] ?? 0, 'badgeClass' => 'bg-rose-100 text-rose-700'],
    'walkin'     => ['label' => ld('App.ci_tab_walkin'),     'icon' => 'cil-plus',           'badge' => null,                       'badgeClass' => ''],
];
?>

<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
            <i class="cil-check-circle text-base"></i><span><?= esc(session('success')) ?></span>
        </div>
    <?php endif; ?>

    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
            <i class="cil-warning text-base"></i><span><?= esc(session('error')) ?></span>
        </div>
    <?php endif; ?>

    <!-- Tab Navigation Bar -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-1.5 flex flex-wrap items-center gap-1">
        <?php foreach ($tabDefs as $tKey => $tCfg): ?>
            <?php $isActive = ($tab === $tKey); ?>
            <a href="<?= base_url('front-office/check-in?tab=' . $tKey) ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-2 transition-all <?= $isActive ? 'pms-gradient text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                <i class="<?= $tCfg['icon'] ?>"></i>
                <span><?= esc($tCfg['label']) ?></span>
                <?php if ($tCfg['badge'] !== null): ?>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black <?= $isActive ? 'bg-white/20 text-white' : $tCfg['badgeClass'] ?>">
                        <?= (int) $tCfg['badge'] ?>
                    </span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (in_array($tab, ['arrival', 'inhouse', 'out'], true)): ?>
        <!-- Filter Bar -->
        <form method="get" action="<?= base_url('front-office/check-in') ?>"
              class="bg-white rounded-2xl shadow-sm border border-slate-200 p-3 flex flex-wrap items-center gap-3">
            <input type="hidden" name="tab" value="<?= esc($tab) ?>">
            <div class="relative flex-1 min-w-[220px]">
                <i class="cil-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
                       placeholder="<?= esc(ld('App.ci_search_placeholder')) ?>"
                       class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-pms-primary/20">
            </div>

            <?php if ($tab === 'arrival'): ?>
                <select name="scope" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700">
                    <option value="all" <?= ($filters['scope'] ?? '') === 'all' ? 'selected' : '' ?>><?= esc(ld('App.ci_scope_all')) ?> (<?= (int) ($counts['arrival'] ?? 0) ?>)</option>
                    <option value="today" <?= ($filters['scope'] ?? '') === 'today' ? 'selected' : '' ?>><?= esc(ld('App.ci_scope_today')) ?> (<?= (int) ($counts['arrival_today'] ?? 0) ?>)</option>
                    <option value="upcoming" <?= ($filters['scope'] ?? '') === 'upcoming' ? 'selected' : '' ?>><?= esc(ld('App.ci_scope_upcoming')) ?></option>
                    <option value="overdue" <?= ($filters['scope'] ?? '') === 'overdue' ? 'selected' : '' ?>><?= esc(ld('App.ci_scope_overdue')) ?></option>
                </select>
            <?php endif; ?>

            <select name="booking_type" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700">
                <option value=""><?= esc(ld('App.all_booking_types')) ?></option>
                <option value="personal" <?= ($filters['booking_type'] ?? '') === 'personal' ? 'selected' : '' ?>><?= esc(ld('App.personal_type')) ?></option>
                <option value="group" <?= ($filters['booking_type'] ?? '') === 'group' ? 'selected' : '' ?>><?= esc(ld('App.group_type')) ?></option>
            </select>

            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold hover:bg-slate-900 transition-colors">
                <i class="cil-filter mr-1"></i> <?= esc(ld('App.search')) ?>
            </button>
            <?php if (($filters['q'] ?? '') !== '' || ($filters['booking_type'] ?? '') !== '' || ($tab === 'arrival' && ($filters['scope'] ?? 'all') !== 'all')): ?>
                <a href="<?= base_url('front-office/check-in?tab=' . $tab) ?>"
                   class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200 transition-colors">
                    <?= esc(ld('App.reset')) ?>
                </a>
            <?php endif; ?>
        </form>

        <!-- Dense VHP-Style 2-Line PMS Grid Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-[11px]">
                    <thead class="bg-slate-100/90 border-b border-slate-300 text-[10px] font-bold text-slate-600">
                        <tr>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 text-center w-10"><?= esc(ld('App.pms_col_legend')) ?></th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 min-w-[130px]">
                                <div><?= esc(ld('App.guest_name')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_checkin_remark')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 text-center w-16">
                                <div><?= esc(ld('App.room_short')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_type')) ?></div>
                            </th>
                            <th class="px-1 py-1.5 border-r border-slate-200 text-center align-middle w-8"><?= esc(ld('App.pms_col_s')) ?></th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 text-center w-[74px]">
                                <div><?= esc(ld('App.pms_col_in')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_nights_stays')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 text-center w-[74px]">
                                <div><?= esc(ld('App.pms_col_out')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_pax_child')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 min-w-[90px]">
                                <div><?= esc(ld('App.pms_col_source_via')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.booking_code')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 min-w-[125px]">
                                <div><?= esc(ld('App.pms_col_company_group')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_cashier_remark')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 w-[72px]">
                                <div><?= esc(ld('App.pms_col_folio')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.status')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 text-right w-[76px]">
                                <div><?= esc(ld('App.pms_col_rate_code')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_rate_night')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 text-right w-[82px]">
                                <div><?= esc(ld('App.pms_col_balance_disc')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_disc_short')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 text-right w-[90px]"><?= esc(ld('App.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 text-[11px]">
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="12" class="px-4 py-10 text-center text-slate-400 font-medium">
                                    <?php
                                    if ($tab === 'arrival') echo esc(ld('App.ci_empty_arrival'));
                                    elseif ($tab === 'inhouse') echo esc(ld('App.ci_empty_inhouse'));
                                    else echo esc(ld('App.ci_empty_out'));
                                    ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $r): ?>
                                <?php
                                $allAssigned = ((int) $r['room_count'] > 0 && (int) $r['assigned_count'] >= (int) $r['room_count']);
                                $balance     = (float) ($r['folio_balance'] ?? 0);
                                $discount    = (float) ($r['discount_amount'] ?? 0);
                                $rateNight   = (float) ($r['rate_after_disc'] ?? 0);
                                $isCiOverdue = ($tab === 'arrival' && $r['check_in_date'] < $today);
                                $isCiToday   = ($tab === 'arrival' && $r['check_in_date'] === $today);
                                $isCoOverdue = ($tab === 'inhouse' && $r['check_out_date'] < $today);
                                $isCoToday   = ($tab === 'inhouse' && $r['check_out_date'] === $today);
                                $fullName    = ! empty($r['display_guest_name'])
                                    ? (string) $r['display_guest_name']
                                    : trim((! empty($r['guest_title']) ? $r['guest_title'] . '. ' : '') . ($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
                                $rsCode      = (string) ($r['room_status_code'] ?? '');
                                $rsBadgeCls  = match ($rsCode) {
                                    'OD'    => 'bg-indigo-700 text-white',
                                    'OC'    => 'bg-blue-700 text-white',
                                    'OR'    => 'bg-amber-600 text-white',
                                    'VR'    => 'bg-emerald-600 text-white',
                                    'VC'    => 'bg-sky-500 text-white',
                                    'VD'    => 'bg-blue-600 text-white',
                                    'OOO'   => 'bg-rose-600 text-white',
                                    default => 'bg-slate-600 text-white',
                                };
                                $isGrp          = (int) ($r['is_group'] ?? 0) === 1;
                                $companyDisplay = $isGrp
                                    ? (trim((string) ($r['group_name'] ?? '')) ?: (trim((string) ($r['company_name'] ?? '')) ?: '—'))
                                    : (trim((string) ($r['company_name'] ?? '')) ?: '—');
                                $companySub     = ($isGrp && ! empty($r['company_name']) && ($r['company_name'] !== ($r['group_name'] ?? '')))
                                    ? trim((string) $r['company_name'])
                                    : '';
                                $checkinRemark  = trim((string) ($r['checkin_remark'] ?? ''));
                                $cashierRemark  = trim((string) ($r['cashier_remark'] ?? ''));
                                ?>
                                <tr class="odd:bg-white even:bg-slate-50/50 hover:bg-blue-50/40 transition-colors">
                                    <!-- 1. Legend Icons -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-0.5 text-[11px]">
                                            <?php if ((int) ($r['is_vip'] ?? 0) === 1): ?>
                                                <span class="px-1 py-0.2 rounded bg-amber-100 text-amber-700 text-[9px] font-black" title="VIP">VIP</span>
                                            <?php endif; ?>
                                            <?php if (! empty($r['is_blacklisted'])): ?>
                                                <i class="cil-ban text-rose-600" title="Blacklist"></i>
                                            <?php endif; ?>
                                            <?php if ((int) ($r['is_group'] ?? 0) === 1): ?>
                                                <i class="cil-people text-indigo-600" title="Group"></i>
                                            <?php endif; ?>
                                            <?php if ($checkinRemark !== ''): ?>
                                                <i class="cil-notes text-sky-600" title="<?= esc($checkinRemark) ?>"></i>
                                            <?php endif; ?>
                                            <?php if ((int) ($r['is_vip'] ?? 0) === 0 && empty($r['is_blacklisted']) && (int) ($r['is_group'] ?? 0) === 0 && $checkinRemark === ''): ?>
                                                <i class="cil-user text-slate-400"></i>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- 2. Guest Name / Check In Remark -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100">
                                        <div class="font-bold text-slate-900 leading-tight truncate max-w-[155px]" title="<?= esc($fullName) ?>">
                                            <?= esc($fullName) ?>
                                        </div>
                                        <div class="text-[10px] text-slate-500 leading-tight truncate max-w-[155px]" title="<?= esc($checkinRemark) ?>">
                                            <?= esc($checkinRemark !== '' ? $checkinRemark : '—') ?>
                                        </div>
                                    </td>

                                    <!-- 3. Room / Type -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 text-center whitespace-nowrap">
                                        <?php if (! empty($r['room_numbers'])): ?>
                                            <div class="font-black text-slate-900 leading-tight"><?= esc($r['room_numbers']) ?></div>
                                        <?php else: ?>
                                            <div class="text-[10px] font-bold text-rose-600 leading-tight">—</div>
                                        <?php endif; ?>
                                        <div class="text-[10px] text-slate-500 font-mono leading-tight"><?= esc($r['room_type_codes'] ?: '-') ?></div>
                                    </td>

                                    <!-- 4. Room Status S -->
                                    <td class="px-1 py-1.5 border-r border-slate-100 text-center align-middle whitespace-nowrap">
                                        <?php if ($rsCode !== ''): ?>
                                            <span class="inline-block w-8 py-0.5 rounded text-[9px] font-black uppercase <?= $rsBadgeCls ?>"><?= esc($rsCode) ?></span>
                                        <?php else: ?>
                                            <span class="text-[10px] text-slate-300">—</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- 5. In / Nights -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 text-center whitespace-nowrap">
                                        <?php if ($isCiToday): ?>
                                            <div class="inline-block px-2 py-0.5 rounded bg-amber-300 text-slate-900 font-black text-[10px] leading-tight">
                                                <?= esc(ld('App.today')) ?>
                                            </div>
                                        <?php elseif ($isCiOverdue): ?>
                                            <div class="inline-block px-2 py-0.5 rounded bg-rose-500 text-white font-black text-[10px] leading-tight">
                                                <?= date('d-M-y', strtotime($r['check_in_date'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="font-bold text-slate-800 leading-tight"><?= date('d-M-y', strtotime($r['check_in_date'])) ?></div>
                                        <?php endif; ?>
                                        <div class="text-[10px] text-slate-500 leading-tight mt-0.5"><?= (int) $r['nights'] ?> <?= esc(ld('App.days_unit')) ?></div>
                                    </td>

                                    <!-- 6. Out / Pax Child -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 text-center whitespace-nowrap">
                                        <?php if ($isCoToday): ?>
                                            <div class="inline-block px-2 py-0.5 rounded bg-cyan-300 text-slate-900 font-black text-[10px] leading-tight">
                                                <?= esc(ld('App.today')) ?>
                                            </div>
                                        <?php elseif ($isCoOverdue): ?>
                                            <div class="inline-block px-2 py-0.5 rounded bg-rose-500 text-white font-black text-[10px] leading-tight">
                                                <?= date('d-M-y', strtotime($r['check_out_date'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="font-bold text-slate-800 leading-tight"><?= date('d-M-y', strtotime($r['check_out_date'])) ?></div>
                                        <?php endif; ?>
                                        <div class="text-[10px] text-slate-500 leading-tight mt-0.5">
                                            <?= (int) $r['adults'] ?> <?= (int) $r['children'] > 0 ? '/ ' . (int) $r['children'] : '' ?>
                                        </div>
                                    </td>

                                    <!-- 7. Reservasi Via (Source) -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 whitespace-nowrap">
                                        <div class="font-bold text-slate-800 leading-tight"><?= esc(trim((string) ($r['source'] ?? '')) ?: '—') ?></div>
                                        <div class="text-[10px] font-mono text-pms-primary leading-tight">
                                            <a href="<?= base_url('front-office/reservation/' . $r['id']) ?>" class="hover:underline"><?= esc($r['booking_code']) ?></a>
                                        </div>
                                    </td>

                                    <!-- 8. Company / Group Name & Cashier Remark -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100">
                                        <div class="font-bold text-slate-900 uppercase leading-tight truncate max-w-[155px]" title="<?= esc($companyDisplay . ($companySub !== '' ? ' · ' . $companySub : '')) ?>">
                                            <?php if ($isGrp): ?>
                                                <span class="px-1 py-0.2 rounded bg-indigo-100 text-indigo-700 font-black text-[9px] mr-1">GROUP</span>
                                            <?php else: ?>
                                                <span class="px-1 py-0.2 rounded bg-slate-100 text-slate-600 font-bold text-[9px] mr-1">PERSONAL</span>
                                            <?php endif; ?>
                                            <?= esc($companyDisplay) ?>
                                            <?php if ($companySub !== ''): ?>
                                                <span class="text-slate-500 font-semibold normal-case">· <?= esc($companySub) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-[10px] text-slate-500 leading-tight truncate max-w-[155px]" title="<?= esc($cashierRemark) ?>">
                                            <?= esc($cashierRemark !== '' ? $cashierRemark : '—') ?>
                                        </div>
                                    </td>

                                    <!-- 9. Folio / Status -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 whitespace-nowrap">
                                        <div class="font-mono font-bold text-slate-800 leading-tight">
                                            <a href="<?= base_url('front-office/folio/' . $r['id']) ?>" class="text-pms-primary hover:underline">#<?= (int) $r['id'] ?></a>
                                        </div>
                                        <div class="text-[10px] font-bold text-slate-600 leading-tight">
                                            <?= esc($r['status']) ?>
                                        </div>
                                    </td>

                                    <!-- 10. Rate Code / Rate Night (After Disc.) -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 text-right whitespace-nowrap font-mono">
                                        <div class="font-bold text-slate-800 leading-tight"><?= esc(trim((string) ($r['rate_codes'] ?? '')) ?: '—') ?></div>
                                        <div class="text-[10px] text-slate-500 leading-tight"><?= $rateNight > 0 ? number_format($rateNight, 0, ',', '.') : '—' ?></div>
                                    </td>

                                    <!-- 11. Folio Balance (+/-) / Discount -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 text-right whitespace-nowrap font-mono">
                                        <div class="font-black leading-tight <?= $balance > 0 ? 'text-rose-600' : ($balance < 0 ? 'text-emerald-600' : 'text-slate-400') ?>">
                                            <?php if ($balance > 0): ?>
                                                +<?= number_format($balance, 0, ',', '.') ?>
                                            <?php elseif ($balance < 0): ?>
                                                -<?= number_format(abs($balance), 0, ',', '.') ?>
                                            <?php else: ?>
                                                0
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-[10px] text-slate-500 leading-tight">
                                            <?= $discount > 0 ? number_format($discount, 0, ',', '.') : '0' ?>
                                        </div>
                                    </td>

                                    <!-- 12. Action Buttons -->
                                    <td class="px-2.5 py-1.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <?php if ($tab === 'arrival'): ?>
                                                <?php if (! $allAssigned && ! empty($r['first_unassigned_rr_id'])): ?>
                                                    <button type="button"
                                                            onclick="ciOpenAssignModal(<?= (int) $r['first_unassigned_rr_id'] ?>, <?= (int) $r['first_unassigned_type_id'] ?>, '<?= esc($r['booking_code'], 'js') ?>', '<?= esc(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')), 'js') ?>', '')"
                                                            class="px-2 py-1 rounded bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 text-[10px] font-bold">
                                                        <?= esc(ld('App.assign_room_btn')) ?>
                                                    </button>
                                                <?php elseif ($allAssigned): ?>
                                                    <form method="post" action="<?= base_url('front-office/reservation/check-in/' . $r['id']) ?>" class="inline">
                                                        <?= csrf_field() ?>
                                                        <button type="button"
                                                                onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.confirm_checkin_title'), 'js') ?>', '<?= esc($r['booking_code'] . ' — RM ' . $r['room_numbers'], 'js') ?>', '<?= esc(ld('App.yes_checkin'), 'js') ?>')"
                                                                class="px-2 py-1 rounded bg-emerald-600 text-white hover:bg-emerald-700 text-[10px] font-bold">
                                                            CI
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="post" action="<?= base_url('front-office/reservation/no-show/' . $r['id']) ?>" class="inline">
                                                    <?= csrf_field() ?>
                                                    <button type="button"
                                                            onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.confirm_noshow_title'), 'js') ?>', '<?= esc($r['booking_code'], 'js') ?>', 'No-Show')"
                                                            class="p-1 rounded bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-100 text-[11px]"
                                                            title="<?= esc(ld('App.mark_noshow')) ?>">
                                                        <i class="cil-user-unfollow"></i>
                                                    </button>
                                                </form>
                                            <?php elseif ($tab === 'inhouse'): ?>
                                                <a href="<?= base_url('front-office/folio/' . $r['id']) ?>"
                                                   class="px-2 py-1 rounded bg-pms-primary/10 text-pms-primary hover:bg-pms-primary hover:text-white text-[10px] font-bold transition-colors">
                                                    Folio
                                                </a>
                                                <?php if ($isGrp && (int) ($r['room_count'] ?? 1) > 1): ?>
                                                    <a href="<?= base_url('front-office/group-check-out?q=' . urlencode((string) $r['booking_code'])) ?>"
                                                       class="px-2 py-1 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 text-[10px] font-bold"
                                                       title="<?= esc(ld('App.gci_tab_checkout')) ?>">
                                                        Grp CO
                                                    </a>
                                                <?php elseif (! empty($r['can_checkout'])): ?>
                                                    <form method="post" action="<?= base_url('front-office/reservation/check-out/' . $r['id']) ?>" class="inline">
                                                        <?= csrf_field() ?>
                                                        <button type="button"
                                                                onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.confirm_checkout_title'), 'js') ?>', '<?= esc($r['booking_code'] . ' — RM ' . $r['room_numbers'], 'js') ?>', '<?= esc(ld('App.yes_checkout'), 'js') ?>', true)"
                                                                class="px-2 py-1 rounded bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-100 text-[10px] font-bold">
                                                            CO
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <button type="button" disabled
                                                            title="<?= esc(ld('App.co_blocked_folio_hint')) ?>"
                                                            class="px-2 py-1 rounded bg-slate-100 text-slate-400 border border-slate-200 text-[10px] font-bold cursor-not-allowed inline-flex items-center gap-0.5">
                                                        <i class="cil-lock-locked text-[9px]"></i> CO
                                                    </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <a href="<?= base_url('front-office/folio/' . $r['id']) ?>"
                                                   class="px-2 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 text-[10px] font-bold">
                                                    Folio
                                                </a>
                                                <a href="<?= base_url('front-office/folio/invoice/' . $r['id']) ?>" target="_blank"
                                                   class="p-1 rounded bg-indigo-50 text-indigo-600 hover:bg-indigo-100 text-[11px]"
                                                   title="<?= esc(ld('App.cashier_print_invoice')) ?>">
                                                    <i class="cil-print"></i>
                                                </a>
                                            <?php endif; ?>
                                            <a href="<?= base_url('front-office/reservation/' . $r['id']) ?>"
                                               class="p-1 rounded bg-slate-100 text-slate-600 hover:bg-slate-200 text-[11px]"
                                               title="<?= esc(ld('App.res_detail_title')) ?>">
                                                <i class="cil-external-link"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Accurate Footer Stats -->
            <div class="bg-slate-50 border-t border-slate-200 px-4 py-2.5 flex flex-wrap justify-between items-center gap-2 text-[11px] font-bold text-slate-500">
                <div><?= esc(ld('App.ci_total_records')) ?>: <span class="text-slate-800"><?= count($rows) ?></span></div>
                <div class="flex flex-wrap items-center gap-4">
                    <span><?= esc(ld('App.ci_total_pax')) ?>: <strong class="text-slate-800"><?= (int) ($footer_stats['total_pax'] ?? 0) ?></strong></span>
                    <?php foreach (($footer_stats['status_counts'] ?? []) as $sCode => $sCnt): ?>
                        <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-black"><?= esc($sCode) ?>: <?= (int) $sCnt ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    <?php elseif ($tab === 'assignment'): ?>
        <!-- Room Assignment Filter Bar -->
        <form method="get" action="<?= base_url('front-office/check-in') ?>"
              class="bg-white rounded-2xl shadow-sm border border-slate-200 p-3 flex flex-wrap items-center gap-3">
            <input type="hidden" name="tab" value="assignment">
            <div class="relative flex-1 min-w-[220px]">
                <i class="cil-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
                       placeholder="<?= esc(ld('App.ci_search_placeholder')) ?>"
                       class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-pms-primary/20">
            </div>
            <select name="assign_filter" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700">
                <option value="all" <?= ($filters['assign_filter'] ?? '') === 'all' ? 'selected' : '' ?>><?= esc(ld('App.ci_assign_all')) ?></option>
                <option value="unassigned" <?= ($filters['assign_filter'] ?? '') === 'unassigned' ? 'selected' : '' ?>><?= esc(ld('App.ci_assign_unassigned')) ?> (<?= (int) ($counts['unassigned'] ?? 0) ?>)</option>
                <option value="assigned" <?= ($filters['assign_filter'] ?? '') === 'assigned' ? 'selected' : '' ?>><?= esc(ld('App.ci_assign_assigned')) ?></option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold hover:bg-slate-900">
                <i class="cil-filter mr-1"></i> <?= esc(ld('App.search')) ?>
            </button>
        </form>

        <!-- Room Assignment Row Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr class="text-[10px] font-black text-slate-500 uppercase tracking-wider">
                            <th class="px-4 py-3"><?= esc(ld('App.booking_code')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.guest_name')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.stay_dates')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.room_type')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.assigned_room')) ?></th>
                            <th class="px-4 py-3 text-right"><?= esc(ld('App.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <?php if (empty($assignment_rows)): ?>
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-slate-400"><?= esc(ld('App.ci_empty_assignment')) ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($assignment_rows as $ar): ?>
                                <?php $isAssigned = ! empty($ar['room_id']); ?>
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <a href="<?= base_url('front-office/reservation/' . $ar['reservation_id']) ?>"
                                           class="font-mono font-black text-pms-primary hover:underline">
                                            <?= esc($ar['booking_code']) ?>
                                        </a>
                                        <?php if (! empty($ar['group_name'])): ?>
                                            <div class="text-[10px] text-indigo-600 font-bold"><?= esc($ar['group_name']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-800"><?= esc(trim(($ar['first_name'] ?? '') . ' ' . ($ar['last_name'] ?? ''))) ?></div>
                                        <?php if (! empty($ar['guest_names'])): ?>
                                            <div class="text-[10px] text-slate-400"><?= esc($ar['guest_names']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap font-semibold text-slate-700">
                                        <?= date('d M', strtotime($ar['check_in_date'])) ?> &rarr; <?= date('d M Y', strtotime($ar['check_out_date'])) ?>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="font-bold text-slate-800"><?= esc($ar['room_type_name'] ?? '-') ?></div>
                                        <div class="text-[10px] font-mono text-slate-400"><?= esc($ar['room_rate_code'] ?? '-') ?></div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <?php if ($isAssigned): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 font-black">
                                                <i class="cil-bed"></i> <?= esc($ar['room_number']) ?>
                                                <?php if (! empty($ar['room_status_code'])): ?>
                                                    <span class="text-[9px] px-1 rounded bg-emerald-600 text-white"><?= esc($ar['room_status_code']) ?></span>
                                                <?php endif; ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 text-rose-600 border border-rose-200 text-[11px] font-bold">
                                                <i class="cil-warning"></i> <?= esc(ld('App.not_assigned')) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <button type="button"
                                                onclick="ciOpenAssignModal(<?= (int) $ar['id'] ?>, <?= (int) $ar['room_type_id'] ?>, '<?= esc($ar['booking_code'], 'js') ?>', '<?= esc(trim(($ar['first_name'] ?? '') . ' ' . ($ar['last_name'] ?? '')), 'js') ?>', '<?= esc((string) ($ar['room_id'] ?? ''), 'js') ?>')"
                                                class="px-3 py-1.5 rounded-lg text-[11px] font-bold inline-flex items-center gap-1 <?= $isAssigned ? 'bg-slate-100 text-slate-700 hover:bg-slate-200' : 'pms-gradient text-white shadow-sm' ?>">
                                            <i class="cil-bed"></i> <?= esc($isAssigned ? ld('App.ci_change_room') : ld('App.assign_room_btn')) ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <?php elseif ($tab === 'walkin'): ?>
        <!-- Direct Walk-In Registration & Instant Check-In Form -->
        <?php
        $wRates    = $walk_in['room_rates'] ?? [];
        $wPayTypes = $walk_in['payment_types'] ?? [];
        $wTaxes    = $walk_in['room_taxes'] ?? [];
        ?>
        <form method="post" action="<?= base_url('front-office/check-in/walk-in-store') ?>" id="walkin-form" class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <?= csrf_field() ?>

            <!-- Left 2 Columns: Guest, Stay & Room -->
            <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 p-5 space-y-5">
                <div class="border-b border-slate-100 pb-3">
                    <h2 class="text-sm font-black text-slate-800 flex items-center gap-2">
                        <i class="cil-user-follow text-emerald-600"></i>
                        <?= esc(ld('App.ci_walkin_title')) ?>
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5"><?= esc(ld('App.ci_walkin_subtitle')) ?></p>
                </div>

                <!-- Guest Live Search + Quick Add -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-xs font-bold text-slate-700"><?= esc(ld('App.guest_name')) ?> *</label>
                        <button type="button" onclick="pmsOpenModal('modal-ci-quick-guest')"
                                class="text-xs font-bold text-pms-primary hover:underline inline-flex items-center gap-1">
                            <i class="cil-plus"></i> <?= esc(ld('App.quick_register_guest')) ?>
                        </button>
                    </div>
                    <input type="hidden" name="guest_id" id="walkin-guest-id" value="">

                    <div id="walkin-guest-selected" class="hidden items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-full bg-emerald-600 text-white flex items-center justify-center font-black text-xs shrink-0" id="walkin-guest-avatar">G</div>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-800 text-xs truncate" id="walkin-guest-sel-name"></div>
                                <div class="text-[11px] text-slate-500 truncate" id="walkin-guest-sel-meta"></div>
                            </div>
                        </div>
                        <button type="button" onclick="ciClearWalkInGuest()"
                                class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-600 hover:text-rose-600 text-[11px] font-bold shrink-0">
                            <i class="cil-x mr-0.5"></i> <?= esc(ld('App.guest_selected_change')) ?>
                        </button>
                    </div>

                    <div id="walkin-guest-search-wrap" class="relative">
                        <i class="cil-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" id="walkin-guest-search-input" autocomplete="off"
                               placeholder="<?= esc(ld('App.guest_search_placeholder')) ?>"
                               onfocus="ciWalkInGuestSearchNow()"
                               oninput="ciWalkInGuestSearchDebounced()"
                               class="w-full pl-9 pr-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:bg-white focus:border-pms-primary">
                        <div id="walkin-guest-results"
                             class="hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl z-30 max-h-64 overflow-y-auto divide-y divide-slate-100">
                        </div>
                    </div>
                </div>

                <?php
                $wkBizToday = ! empty($today) ? (string) $today : (! empty($active_business_date) ? (string) $active_business_date : date('Y-m-d'));
                $wkBizNext  = date('Y-m-d', strtotime($wkBizToday . ' +1 day'));
                ?>
                <!-- Dates, Pax, Source & Company -->
                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.check_in_date')) ?> *</label>
                        <input type="date" name="check_in_date" id="walkin-ci" value="<?= esc($wkBizToday) ?>" required onchange="ciOnWalkInDatesChange()"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.check_out_date')) ?> *</label>
                        <input type="date" name="check_out_date" id="walkin-co" value="<?= esc($wkBizNext) ?>" required onchange="ciOnWalkInDatesChange()"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.adults')) ?></label>
                        <input type="number" name="adults" value="1" min="1" max="20"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.children')) ?></label>
                        <input type="number" name="children" value="0" min="0" max="20"
                               class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.pms_col_source_via')) ?> <span class="text-rose-500">*</span></label>
                        <select name="source" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                            <?php $wiSrc = (string) old('source', 'Walk-in'); ?>
                            <?php foreach ($booking_sources ?? [] as $src): ?>
                                <option value="<?= esc($src) ?>" <?= $wiSrc === $src ? 'selected' : '' ?>><?= esc($src) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="text-xs font-bold text-slate-700 mb-0 truncate"><?= esc(ld('App.company_name')) ?></label>
                            <div class="inline-flex items-center gap-2 shrink-0">
                                <button type="button" onclick="ciOpenQuickCompanyModal()"
                                        class="text-[11px] font-bold text-pms-primary hover:underline">
                                    + <?= esc(ld('App.fo_add_company')) ?>
                                </button>
                                <a href="<?= base_url('front-office/company?new=1') ?>" target="_blank"
                                   title="<?= esc(ld('App.fo_company_manage_link')) ?>"
                                   class="text-[10px] font-bold text-slate-400 hover:text-pms-primary">
                                    <i class="cil-external-link"></i>
                                </a>
                            </div>
                        </div>
                        <input type="hidden" name="fo_company_id" id="walkin-company-id" value="">
                        <input type="hidden" name="company_name" id="walkin-company-name" value="">

                        <div id="walkin-company-selected" class="hidden items-center justify-between gap-2 px-3 py-1.5 rounded-xl bg-sky-50/70 border border-sky-200">
                            <div class="min-w-0">
                                <div class="font-bold text-slate-800 text-xs truncate" id="walkin-company-sel-name"></div>
                                <div class="text-[10px] text-slate-500 truncate" id="walkin-company-sel-meta"></div>
                            </div>
                            <button type="button" onclick="ciClearWalkInCompany()"
                                    class="text-[11px] font-bold text-rose-600 hover:underline shrink-0">
                                <i class="cil-x"></i>
                            </button>
                        </div>

                        <div id="walkin-company-search-wrap" class="relative">
                            <i class="cil-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                            <input type="text" id="walkin-company-search-input" autocomplete="off"
                                   placeholder="<?= esc(ld('App.fo_company_search_placeholder')) ?>"
                                   onfocus="ciWalkInCompanySearchNow()"
                                   oninput="ciWalkInCompanySearchDebounced()"
                                   class="w-full pl-8 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                            <div id="walkin-company-results"
                                 class="hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-xl z-30 max-h-60 overflow-y-auto divide-y divide-slate-100">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_group" id="walkin-is-group" value="1"
                               onchange="document.getElementById('walkin-group-wrap').classList.toggle('hidden', !this.checked)"
                               class="rounded border-slate-300 text-indigo-600">
                        <span><?= esc(ld('App.group_booking_toggle')) ?></span>
                    </label>
                    <div id="walkin-group-wrap" class="hidden">
                        <input type="text" name="group_name" id="walkin-group-name" placeholder="<?= esc(ld('App.group_name')) ?>..."
                               class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs">
                    </div>
                </div>

                <!-- Live Room Availability Table (1-Click Quick Pick & Status Per Room Type) -->
                <div class="rounded-xl border border-slate-200 overflow-hidden bg-white">
                    <div class="px-3.5 py-2.5 bg-emerald-50/60 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-black text-slate-800 flex items-center gap-1.5">
                                <i class="cil-bed text-emerald-600"></i>
                                <span><?= esc(ld('App.wi_avail_board_title')) ?></span>
                                <span id="wi-avail-dates-badge" class="px-2 py-0.5 rounded-full bg-white border border-emerald-200 text-emerald-700 font-mono text-[10px]">
                                    <?= date('d/m') ?> &rarr; <?= date('d/m', strtotime('+1 day')) ?>
                                </span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-0.5"><?= esc(ld('App.wi_avail_board_hint')) ?></div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5 text-[10px] font-bold text-slate-600">
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> <?= esc(ld('App.res_legend_vr')) ?></span>
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-sky-400"></span> <?= esc(ld('App.res_legend_hk')) ?></span>
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-400"></span> <?= esc(ld('App.res_legend_booked')) ?></span>
                            <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-slate-400"></span> <?= esc(ld('App.res_legend_ooo')) ?></span>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase tracking-wider">
                                <tr>
                                    <th class="px-3 py-2 w-44"><?= esc(ld('App.room_type')) ?></th>
                                    <th class="px-3 py-2 w-36"><?= esc(ld('App.res_col_availability')) ?></th>
                                    <th class="px-3 py-2"><?= esc(ld('App.res_col_room_list_status')) ?></th>
                                </tr>
                            </thead>
                            <tbody id="wi-avail-board" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>

                <!-- Master Tarif Kamar + Clean Physical Room -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.select_room_rate')) ?> *</label>
                        <select name="room_rate_id" id="walkin-rate-id" required onchange="ciOnWalkInRateChange()"
                                class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                            <option value="">-- <?= esc(ld('App.select_room_rate')) ?> --</option>
                            <?php $wAvailMap = $walk_in['availability_map'] ?? []; ?>
                            <?php foreach ($wRates as $rt): ?>
                                <?php
                                $rtTid     = (int) ($rt['room_type_id'] ?? 0);
                                $vrCnt     = (int) ($wAvailMap[$rtTid]['vr_ready'] ?? 0);
                                $isEffNett = ! empty($walk_in['global_tax_inclusive']) || (int) ($rt['is_tax_inclusive'] ?? 0) === 1;
                                $rHasTax   = array_key_exists('is_taxable', $rt) ? ((int) $rt['is_taxable'] === 1) : true;
                                $rHasSvc   = array_key_exists('is_serviceable', $rt) ? ((int) $rt['is_serviceable'] === 1) : $rHasTax;
                                $rtBadge   = \App\Models\TaxServiceModel::formatTaxBadge($rt, ! empty($walk_in['global_tax_inclusive']));
                                $baseLabel = '[' . $rt['code'] . '] ' . ($rt['room_type_name'] ?? $rt['name']) . ' — Rp ' . number_format((float) $rt['weekday_rate'], 0, ',', '.') . '/' . number_format((float) $rt['weekend_rate'], 0, ',', '.') . ' (' . $rtBadge['label'] . ')';
                                ?>
                                <option value="<?= (int) $rt['id'] ?>"
                                        data-room-type-id="<?= $rtTid ?>"
                                        data-base-label="<?= esc($baseLabel) ?>"
                                        data-wd="<?= (float) $rt['weekday_rate'] ?>"
                                        data-we="<?= (float) $rt['weekend_rate'] ?>"
                                        data-tax="<?= $rHasTax ? 1 : 0 ?>"
                                        data-svc="<?= $rHasSvc ? 1 : 0 ?>"
                                        data-nett="<?= $isEffNett ? 1 : 0 ?>">
                                    <?= esc($baseLabel . ' • ' . $vrCnt . ' VR') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.ci_select_clean_room')) ?> *</label>
                        <select name="room_id" id="walkin-room-id" required onchange="ciRenderWalkInAvailBoard()"
                                class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                            <option value=""><?= esc(ld('App.select_available_room')) ?></option>
                        </select>
                    </div>
                </div>

                <!-- Initial Deposit (Optional) -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                    <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="post_room_charge" value="1" checked class="rounded border-slate-300 text-pms-primary">
                        <span><?= esc(ld('App.ci_post_room_charge_now')) ?></span>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1"><?= esc(ld('App.ci_initial_deposit')) ?></label>
                            <input type="number" step="0.01" min="0" name="deposit_amount" placeholder="0"
                                   class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs font-mono text-right">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1"><?= esc(ld('App.ci_payment_method')) ?></label>
                            <select name="payment_type_id" class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs">
                                <option value="">-- <?= esc(ld('App.ci_payment_method')) ?> --</option>
                                <?php foreach ($wPayTypes as $pt): ?>
                                    <option value="<?= (int) $pt['id'] ?>"><?= esc($pt['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-slate-600 mb-1"><?= esc(ld('App.ci_payment_ref')) ?></label>
                            <input type="text" name="payment_ref" placeholder="Ref / Approval Code"
                                   class="w-full px-3 py-2 bg-white border border-slate-200 rounded-xl text-xs">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.checkin_remark_label')) ?></label>
                        <input type="text" name="checkin_remark" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.cashier_remark_label')) ?></label>
                        <input type="text" name="cashier_remark" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.special_requests')) ?></label>
                    <textarea name="special_requests" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"></textarea>
                </div>
            </div>

            <!-- Right Column: Live Stay & Tax Summary -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 flex flex-col justify-between space-y-4 h-fit">
                <div class="space-y-3">
                    <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider border-b border-slate-100 pb-2">
                        <?= esc(ld('App.res_summary')) ?>
                    </h3>
                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between text-slate-600">
                            <span><?= esc(ld('App.nights_unit')) ?></span>
                            <strong id="walkin-nights-lbl">1</strong>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span><?= esc(ld('App.room_subtotal')) ?></span>
                            <strong id="walkin-subtotal-lbl">Rp 0</strong>
                        </div>
                        <div id="walkin-tax-row" class="hidden justify-between text-slate-600">
                            <span><?= esc(ld('App.tax_and_service')) ?></span>
                            <strong id="walkin-tax-lbl">Rp 0</strong>
                        </div>
                        <div id="walkin-nett-note" class="hidden text-[11px] text-emerald-700 font-semibold text-right">
                            <i class="cil-check-circle mr-0.5"></i><?= esc(ld('App.tax_included_badge')) ?>
                        </div>
                        <div class="border-t border-slate-200 pt-2 flex justify-between text-sm font-black text-slate-900">
                            <span><?= esc(ld('App.grand_total')) ?></span>
                            <span id="walkin-total-lbl" class="text-emerald-600">Rp 0</span>
                        </div>
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-lg transition-all flex items-center justify-center gap-2">
                    <i class="cil-door"></i>
                    <span><?= esc(ld('App.ci_submit_walkin')) ?></span>
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal: Assign Room -->
<div id="modal-ci-assign" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-black text-slate-800 flex items-center gap-2">
                <i class="cil-bed text-pms-primary"></i>
                <?= esc(ld('App.ci_assign_modal_title')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-ci-assign')" class="text-slate-400 hover:text-slate-700 p-1">
                <i class="cil-x"></i>
            </button>
        </div>
        <form id="form-ci-assign" onsubmit="ciSubmitAssign(event)" class="p-5 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="reservation_room_id" id="ci-assign-rr-id">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                <div class="font-mono font-black text-pms-primary" id="ci-assign-booking-lbl"></div>
                <div class="font-bold text-slate-700 mt-0.5" id="ci-assign-guest-lbl"></div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5"><?= esc(ld('App.ci_select_clean_room')) ?> *</label>
                <select name="room_id" id="ci-assign-room-select" required
                        class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                    <option value=""><?= esc(ld('App.select_available_room')) ?></option>
                </select>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-ci-assign')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <?= esc(ld('App.cancel')) ?>
                </button>
                <button type="submit" id="btn-ci-assign-save"
                        class="px-5 py-2 rounded-xl text-xs font-bold pms-gradient text-white shadow">
                    <?= esc(ld('App.save')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<?php if ($tab === 'walkin'): ?>
<!-- Modal: Quick Add Guest (Walk-In) -->
<div id="modal-ci-quick-guest" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-black text-slate-800 flex items-center gap-2">
                <i class="cil-user-plus text-pms-primary"></i>
                <?= esc(ld('App.quick_register_guest')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-ci-quick-guest')" class="text-slate-400 hover:text-slate-700 p-1">
                <i class="cil-x"></i>
            </button>
        </div>
        <form id="form-ci-quick-guest" onsubmit="ciSubmitQuickGuest(event)" class="p-5 space-y-3">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.first_name')) ?> *</label>
                    <input type="text" name="first_name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.last_name')) ?></label>
                    <input type="text" name="last_name" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.phone')) ?> *</label>
                    <input type="text" name="phone" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.id_number')) ?></label>
                    <input type="text" name="id_number" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1"><?= esc(ld('App.email')) ?></label>
                <input type="email" name="email" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-ci-quick-guest')"
                        class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">
                    <?= esc(ld('App.cancel')) ?>
                </button>
                <button type="submit" id="btn-ci-qguest-save"
                        class="px-5 py-2 rounded-xl text-xs font-bold pms-gradient text-white shadow">
                    <?= esc(ld('App.save')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Quick Add Company (Walk-In) -->
<div id="modal-ci-quick-company" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="text-sm font-black text-slate-800 flex items-center gap-2">
                <i class="cil-building text-pms-primary"></i>
                <?= esc(ld('App.fo_add_company')) ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-ci-quick-company')" class="text-slate-400 hover:text-slate-700 p-1">
                <i class="cil-x"></i>
            </button>
        </div>
        <form id="form-ci-quick-company" onsubmit="ciSubmitQuickCompany(event)" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= esc(ld('App.company_name')) ?> *</label>
                <input type="text" name="name" id="ci-qc-name" required class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(ld('App.fo_company_segment')) ?></label>
                    <select name="segment" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                        <?php foreach (\App\Models\FoCompanyModel::SEGMENTS as $seg): ?>
                            <option value="<?= esc($seg) ?>"><?= esc($seg) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(ld('App.fo_company_pic')) ?></label>
                    <input type="text" name="contact_person" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(ld('App.phone')) ?></label>
                    <input type="text" name="phone" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= esc(ld('App.city')) ?></label>
                    <input type="text" name="city" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl">
                </div>
            </div>
            <div class="flex items-center justify-between gap-2 pt-3 border-t border-slate-100">
                <a href="<?= base_url('front-office/company?new=1') ?>" target="_blank"
                   class="text-[11px] font-bold text-slate-500 hover:text-pms-primary inline-flex items-center gap-1">
                    <i class="cil-external-link"></i> <?= esc(ld('App.fo_company_manage_link')) ?>
                </a>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="pmsCloseModal('modal-ci-quick-company')"
                            class="px-4 py-2 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 hover:bg-slate-200">
                        <?= esc(ld('App.cancel')) ?>
                    </button>
                    <button type="submit" id="btn-ci-qcomp-save"
                            class="px-5 py-2 rounded-xl text-xs font-bold pms-gradient text-white shadow">
                        <?= esc(ld('App.save')) ?>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    var availByType = <?= json_encode($avail_by_type ?? []) ?>;
    var wiAvailMap  = <?= json_encode($walk_in['availability_map'] ?? []) ?>;
    var roomTaxes   = <?= json_encode($walk_in['room_taxes'] ?? []) ?>;
    var noCleanMsg  = <?= json_encode(ld('App.ci_no_clean_room')) ?>;
    var selectMsg   = <?= json_encode(ld('App.select_available_room')) ?>;
    var wiI18n      = {
        vrShort: <?= json_encode(ld('App.wi_vr_ready_short')) ?>,
        noVr: <?= json_encode(ld('App.wi_no_vr_rooms')) ?>,
        soldOut: <?= json_encode(ld('App.avail_sold_out')) ?>
    };

    function fmtRp(n) {
        return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
    }

    window.ciOpenAssignModal = function(rrId, roomTypeId, bookingCode, guestName, currentRoomId) {
        document.getElementById('ci-assign-rr-id').value = rrId;
        document.getElementById('ci-assign-booking-lbl').textContent = bookingCode;
        document.getElementById('ci-assign-guest-lbl').textContent = guestName;

        var sel = document.getElementById('ci-assign-room-select');
        sel.innerHTML = '';
        var rooms = availByType[roomTypeId] || [];
        if (rooms.length === 0) {
            var opt0 = document.createElement('option');
            opt0.value = '';
            opt0.textContent = noCleanMsg;
            sel.appendChild(opt0);
        } else {
            var optDef = document.createElement('option');
            optDef.value = '';
            optDef.textContent = selectMsg;
            sel.appendChild(optDef);
            rooms.forEach(function(rm) {
                var o = document.createElement('option');
                o.value = rm.id;
                o.textContent = 'RM ' + rm.room_number + ' (' + rm.status_code + (rm.floor ? ' • Fl ' + rm.floor : '') + ')';
                if (String(rm.id) === String(currentRoomId)) o.selected = true;
                sel.appendChild(o);
            });
        }
        pmsOpenModal('modal-ci-assign');
    };

    window.ciSubmitAssign = async function(e) {
        e.preventDefault();
        var form = e.target;
        var btn  = document.getElementById('btn-ci-assign-save');
        btn.disabled = true;
        try {
            var resp = await fetch('<?= base_url('front-office/reservation/assign-room') ?>', {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            if (data.status === 'success') {
                pmsCloseModal('modal-ci-assign');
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

    window.ciOnWalkInRateChange = function() {
        var rateSel = document.getElementById('walkin-rate-id');
        var roomSel = document.getElementById('walkin-room-id');
        if (!rateSel || !roomSel) return;

        var opt = rateSel.options[rateSel.selectedIndex];
        var typeId = opt ? opt.getAttribute('data-room-type-id') : '';
        roomSel.innerHTML = '';

        if (!typeId) {
            var o0 = document.createElement('option');
            o0.value = '';
            o0.textContent = selectMsg;
            roomSel.appendChild(o0);
        } else {
            var rooms = availByType[typeId] || [];
            if (rooms.length === 0) {
                var oEmpty = document.createElement('option');
                oEmpty.value = '';
                oEmpty.textContent = noCleanMsg;
                roomSel.appendChild(oEmpty);
            } else {
                var oDef = document.createElement('option');
                oDef.value = '';
                oDef.textContent = selectMsg;
                roomSel.appendChild(oDef);
                rooms.forEach(function(rm) {
                    var o = document.createElement('option');
                    o.value = rm.id;
                    o.textContent = 'RM ' + rm.room_number + ' (' + rm.status_code + (rm.floor ? ' • Fl ' + rm.floor : '') + ')';
                    roomSel.appendChild(o);
                });
            }
        }
        window.ciRecalcWalkIn();
        if (typeof window.ciRenderWalkInAvailBoard === 'function') {
            window.ciRenderWalkInAvailBoard();
        }
    };

    window.ciRenderWalkInAvailBoard = function() {
        var board = document.getElementById('wi-avail-board');
        if (!board) return;

        var selectedRoomId = String(document.getElementById('walkin-room-id')?.value || '');
        var rateSel        = document.getElementById('walkin-rate-id');
        var selRateTypeId  = '';
        if (rateSel && rateSel.selectedIndex >= 0) {
            selRateTypeId = String(rateSel.options[rateSel.selectedIndex].getAttribute('data-room-type-id') || '');
        }

        var entries = Object.values(wiAvailMap || {});
        if (!entries.length) {
            board.innerHTML = '<tr><td colspan="3" class="px-3 py-4 text-center text-xs text-slate-400">-</td></tr>';
            return;
        }

        board.innerHTML = entries.map(function(av) {
            var vrCnt    = parseInt(av.vr_ready || 0, 10);
            var vcVdCnt  = parseInt(av.vc_vd_rooms || 0, 10);
            var totalCnt = parseInt(av.total_rooms || 0, 10);
            var isTypeActive = (selRateTypeId === String(av.room_type_id));

            var badgeCls = vrCnt > 0
                ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
                : (vcVdCnt > 0 ? 'bg-amber-100 text-amber-800 border-amber-200' : 'bg-rose-100 text-rose-700 border-rose-200');
            var badgeTxt = vrCnt > 0
                ? (vrCnt + ' ' + wiI18n.vrShort + ' / ' + totalCnt)
                : (vcVdCnt > 0 ? ('0 VR · ' + vcVdCnt + ' VC/VD') : wiI18n.soldOut);

            var rooms = av.physical_rooms || [];
            var pillsHtml = rooms.length
                ? rooms.map(function(rm) {
                    var tip = [rm.floor ? ('Fl ' + rm.floor) : '', rm.view_type || '', rm.booked_code || rm.status_name].filter(Boolean).join(' • ');
                    if (rm.is_vr_ready) {
                        var isSel = (selectedRoomId === String(rm.id));
                        var cls   = isSel
                            ? 'bg-emerald-600 text-white border-emerald-700 ring-2 ring-emerald-300 shadow-sm'
                            : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-600 hover:text-white';
                        return '<button type="button" onclick="ciQuickPickWalkInRoom(' + av.room_type_id + ', ' + rm.id + ')" title="' + escH(tip) + '"'
                            + ' class="px-2 py-0.5 rounded-lg border font-mono text-[11px] font-bold transition-all ' + cls + '">'
                            + '#' + escH(rm.room_number) + ' <span class="text-[9px] opacity-80">VR</span></button>';
                    }
                    if (rm.is_ooo) {
                        return '<span title="' + escH(tip) + '" class="px-2 py-0.5 rounded-lg border border-slate-200 bg-slate-100 text-slate-400 font-mono text-[11px]">'
                            + '#' + escH(rm.room_number) + ' <span class="text-[9px]">' + escH(rm.status_code) + '</span></span>';
                    }
                    if (rm.is_booked) {
                        return '<span title="' + escH(tip) + '" class="px-2 py-0.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-600 font-mono text-[11px]">'
                            + '#' + escH(rm.room_number) + ' <span class="text-[9px]">' + escH(rm.status_code || 'BOOKED') + '</span></span>';
                    }
                    return '<span title="' + escH(tip) + '" class="px-2 py-0.5 rounded-lg border border-sky-200 bg-sky-50 text-sky-700 font-mono text-[11px]">'
                        + '#' + escH(rm.room_number) + ' <span class="text-[9px]">' + escH(rm.status_code) + '</span></span>';
                }).join('')
                : '<span class="text-[11px] italic text-slate-400">' + escH(wiI18n.noVr) + '</span>';

            return '<tr class="' + (isTypeActive ? 'bg-blue-50/40' : 'hover:bg-slate-50/70') + ' align-top transition-colors">'
                + '<td class="px-3 py-2.5 border-r border-slate-100">'
                + '<div class="font-black text-slate-800 leading-tight">' + escH(av.room_type_name) + '</div>'
                + '<div class="text-[10px] font-mono text-pms-primary mt-0.5">' + escH(av.room_type_code) + '</div>'
                + '</td>'
                + '<td class="px-3 py-2.5 border-r border-slate-100 whitespace-nowrap">'
                + '<span class="inline-block px-2 py-0.5 rounded-md border text-[10px] font-black ' + badgeCls + '">' + escH(badgeTxt) + '</span>'
                + (vrCnt > 0 && vcVdCnt > 0 ? '<div class="text-[10px] text-slate-400 mt-1">' + vcVdCnt + ' VC/VD</div>' : '')
                + '</td>'
                + '<td class="px-3 py-2.5"><div class="flex flex-wrap items-center gap-1">' + pillsHtml + '</div></td>'
                + '</tr>';
        }).join('');
    };

    window.ciQuickPickWalkInRoom = function(typeId, roomId) {
        var rateSel = document.getElementById('walkin-rate-id');
        var roomSel = document.getElementById('walkin-room-id');
        if (!rateSel || !roomSel) return;

        var curOpt = rateSel.options[rateSel.selectedIndex];
        var curTid = curOpt ? String(curOpt.getAttribute('data-room-type-id') || '') : '';
        if (curTid !== String(typeId)) {
            for (var i = 0; i < rateSel.options.length; i++) {
                if (String(rateSel.options[i].getAttribute('data-room-type-id') || '') === String(typeId)) {
                    rateSel.selectedIndex = i;
                    break;
                }
            }
        }

        window.ciOnWalkInRateChange();
        roomSel.value = String(roomId);
        window.ciRenderWalkInAvailBoard();
    };

    window.ciOnWalkInDatesChange = async function() {
        window.ciRecalcWalkIn();
        var ci = document.getElementById('walkin-ci')?.value || '';
        var co = document.getElementById('walkin-co')?.value || '';
        if (!ci || !co) return;

        var badge = document.getElementById('wi-avail-dates-badge');
        if (badge) badge.textContent = ci + ' → ' + co;

        try {
            var url  = '<?= base_url('front-office/reservation/availability-check') ?>?check_in=' + encodeURIComponent(ci) + '&check_out=' + encodeURIComponent(co);
            var resp = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            var data = await resp.json();
            if (data && data.status === 'success' && data.availability) {
                wiAvailMap = data.availability;
                var nextByType = {};
                Object.values(wiAvailMap).forEach(function(av) {
                    nextByType[av.room_type_id] = (av.physical_rooms || []).filter(function(rm) { return !!rm.is_vr_ready; });
                });
                availByType = nextByType;

                var rateSel = document.getElementById('walkin-rate-id');
                if (rateSel) {
                    Array.from(rateSel.options).forEach(function(o) {
                        var base = o.getAttribute('data-base-label');
                        var tid  = o.getAttribute('data-room-type-id');
                        if (base && tid && wiAvailMap[tid]) {
                            o.textContent = base + ' • ' + (wiAvailMap[tid].vr_ready || 0) + ' VR';
                        }
                    });
                }

                var prevRoom = document.getElementById('walkin-room-id')?.value || '';
                window.ciOnWalkInRateChange();
                if (prevRoom) {
                    var roomSel = document.getElementById('walkin-room-id');
                    if (roomSel && Array.from(roomSel.options).some(function(o) { return o.value === prevRoom; })) {
                        roomSel.value = prevRoom;
                    }
                }
                window.ciRenderWalkInAvailBoard();
            }
        } catch (err) {
            // keep existing map if offline
        }
    };

    if (document.getElementById('wi-avail-board')) {
        window.ciRenderWalkInAvailBoard();
    }

    window.ciRecalcWalkIn = function() {
        var ciEl = document.getElementById('walkin-ci');
        var coEl = document.getElementById('walkin-co');
        var rateSel = document.getElementById('walkin-rate-id');
        if (!ciEl || !coEl || !rateSel) return;

        var d1 = new Date(ciEl.value + 'T00:00:00');
        var d2 = new Date(coEl.value + 'T00:00:00');
        var nights = Math.max(1, Math.round((d2 - d1) / 86400000));
        if (isNaN(nights) || d2 <= d1) nights = 1;

        document.getElementById('walkin-nights-lbl').textContent = nights;

        var opt = rateSel.options[rateSel.selectedIndex];
        if (!opt || !opt.value) {
            document.getElementById('walkin-subtotal-lbl').textContent = fmtRp(0);
            document.getElementById('walkin-tax-lbl').textContent = fmtRp(0);
            document.getElementById('walkin-total-lbl').textContent = fmtRp(0);
            return;
        }

        var wd = parseFloat(opt.getAttribute('data-wd') || '0');
        var we = parseFloat(opt.getAttribute('data-we') || '0');
        var globalNett = <?= ! empty($walk_in['global_tax_inclusive']) ? 'true' : 'false' ?>;
        var hasTax = opt.getAttribute('data-tax') !== null ? (opt.getAttribute('data-tax') === '1') : true;
        var hasSvc = opt.getAttribute('data-svc') !== null ? (opt.getAttribute('data-svc') === '1') : hasTax;
        var isNett = globalNett || (opt.getAttribute('data-nett') === '1');

        var subtotal = 0;
        var cur = new Date(d1.getTime());
        for (var i = 0; i < nights; i++) {
            var dow = cur.getDay(); // 5=Fri, 6=Sat
            subtotal += (dow === 5 || dow === 6) ? (we > 0 ? we : wd) : wd;
            cur.setDate(cur.getDate() + 1);
        }

        var taxAdded = 0;
        if (!isNett && (hasTax || hasSvc) && subtotal > 0 && Array.isArray(roomTaxes)) {
            roomTaxes.forEach(function(t) {
                var isSvcRule = String(t.category || 'TAX').toUpperCase() === 'SERVICE';
                if (isSvcRule && !hasSvc) return;
                if (!isSvcRule && !hasTax) return;
                var rate = parseFloat(t.rate || '0');
                var isComp = parseInt(t.is_compound || '0', 10) === 1;
                if (rate > 0) {
                    var base = isComp ? (subtotal + taxAdded) : subtotal;
                    var amt = (String(t.calculation_type || '').toUpperCase() === 'FIXED') ? rate : Math.round(base * (rate / 100));
                    taxAdded += amt;
                }
            });
        }

        document.getElementById('walkin-subtotal-lbl').textContent = fmtRp(subtotal);
        document.getElementById('walkin-tax-lbl').textContent = fmtRp(taxAdded);
        var wiTaxRow = document.getElementById('walkin-tax-row');
        var wiNettRow = document.getElementById('walkin-nett-note');
        if (wiTaxRow) {
            wiTaxRow.classList.toggle('hidden', taxAdded <= 0);
            wiTaxRow.classList.toggle('flex', taxAdded > 0);
        }
        if (wiNettRow) {
            wiNettRow.classList.toggle('hidden', !(subtotal > 0 && taxAdded <= 0));
        }
        document.getElementById('walkin-total-lbl').textContent = fmtRp(subtotal + taxAdded);
    };

    var ciGuestTimer = null;
    var ciLastGuestList = [];

    function escH(s) {
        return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    window.ciSelectWalkInGuest = function(g) {
        var idInp = document.getElementById('walkin-guest-id');
        if (!idInp) return;
        idInp.value = g.id;
        var bVip = parseInt(g.is_vip || 0, 10) === 1 ? ' <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 text-[9px] font-black">VIP</span>' : '';
        document.getElementById('walkin-guest-sel-name').innerHTML = escH(g.full_name) + bVip;
        document.getElementById('walkin-guest-sel-meta').textContent = [g.phone, g.id_number, g.email].filter(Boolean).join(' • ') || '-';
        document.getElementById('walkin-guest-avatar').textContent = (g.full_name || 'G').charAt(0).toUpperCase();
        document.getElementById('walkin-guest-selected').classList.remove('hidden');
        document.getElementById('walkin-guest-selected').classList.add('flex');
        document.getElementById('walkin-guest-search-wrap').classList.add('hidden');
        document.getElementById('walkin-guest-results').classList.add('hidden');
        var wiComp = document.getElementById('walkin-company-name');
        if (wiComp && !wiComp.value.trim() && g.company_name) {
            window.ciSelectWalkInCompany({ id: '', name: g.company_name, segment: '', code: '', contact_person: '', phone: '', city: '' });
        }
    };

    window.ciClearWalkInGuest = function() {
        document.getElementById('walkin-guest-id').value = '';
        document.getElementById('walkin-guest-selected').classList.add('hidden');
        document.getElementById('walkin-guest-selected').classList.remove('flex');
        document.getElementById('walkin-guest-search-wrap').classList.remove('hidden');
        var inp = document.getElementById('walkin-guest-search-input');
        if (inp) { inp.value = ''; inp.focus(); window.ciWalkInGuestSearchNow(); }
    };

    window.ciWalkInGuestSearchDebounced = function() {
        clearTimeout(ciGuestTimer);
        ciGuestTimer = setTimeout(window.ciWalkInGuestSearchNow, 220);
    };

    window.ciWalkInGuestSearchNow = async function() {
        var inp = document.getElementById('walkin-guest-search-input');
        var box = document.getElementById('walkin-guest-results');
        if (!inp || !box) return;
        var q = inp.value.trim();
        box.classList.remove('hidden');
        box.innerHTML = '<div class="px-3.5 py-2.5 text-[11px] text-slate-400"><?= esc(ld('App.guest_search_loading'), 'js') ?></div>';
        try {
            var resp = await fetch('<?= base_url('front-office/guest/search-ajax') ?>?exclude_blacklisted=1&q=' + encodeURIComponent(q), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            ciLastGuestList = (data && data.guests) ? data.guests : [];
            if (!ciLastGuestList.length) {
                box.innerHTML = '<div class="px-3.5 py-3 text-center text-[11px] text-slate-400"><?= esc(ld('App.guest_search_empty'), 'js') ?></div>';
                return;
            }
            box.innerHTML = ciLastGuestList.map(function(g, idx) {
                var meta = [g.phone, g.id_number, g.email].filter(Boolean).join(' • ');
                var bVip = parseInt(g.is_vip || 0, 10) === 1 ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-700 text-[9px] font-black ml-1">VIP</span>' : '';
                return '<button type="button" onclick="ciPickWalkInIdx(' + idx + ')" class="w-full text-left px-3.5 py-2 hover:bg-emerald-50/70 transition-colors flex items-center justify-between gap-2">'
                    + '<div class="min-w-0"><div class="font-bold text-slate-800 text-xs truncate">' + escH(g.full_name) + bVip + '</div>'
                    + '<div class="text-[11px] text-slate-400 truncate">' + escH(meta || '-') + '</div></div>'
                    + (g.guest_type ? '<span class="px-2 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-semibold shrink-0">' + escH(g.guest_type) + '</span>' : '')
                    + '</button>';
            }).join('');
        } catch (err) {
            box.innerHTML = '<div class="px-3.5 py-2.5 text-[11px] text-rose-500">Network error.</div>';
        }
    };

    window.ciPickWalkInIdx = function(idx) {
        if (ciLastGuestList[idx]) window.ciSelectWalkInGuest(ciLastGuestList[idx]);
    };

    document.addEventListener('click', function(ev) {
        var wrap = document.getElementById('walkin-guest-search-wrap');
        var box  = document.getElementById('walkin-guest-results');
        if (wrap && box && !wrap.contains(ev.target)) box.classList.add('hidden');
        var cWrap = document.getElementById('walkin-company-search-wrap');
        var cBox  = document.getElementById('walkin-company-results');
        if (cWrap && cBox && !cWrap.contains(ev.target)) cBox.classList.add('hidden');
    });

    var ciCompTimer = null;
    var ciLastCompList = [];

    window.ciSelectWalkInCompany = function(c) {
        var idInp   = document.getElementById('walkin-company-id');
        var nameInp = document.getElementById('walkin-company-name');
        if (!nameInp) return;
        if (idInp) idInp.value = c.id || '';
        nameInp.value = c.name || '';
        document.getElementById('walkin-company-sel-name').textContent = (c.name || '') + (c.segment ? ' (' + c.segment + ')' : '');
        document.getElementById('walkin-company-sel-meta').textContent = [c.code, c.contact_person, c.phone, c.city].filter(Boolean).join(' • ') || '-';
        document.getElementById('walkin-company-selected').classList.remove('hidden');
        document.getElementById('walkin-company-selected').classList.add('flex');
        document.getElementById('walkin-company-search-wrap').classList.add('hidden');
        document.getElementById('walkin-company-results').classList.add('hidden');
    };

    window.ciClearWalkInCompany = function() {
        var idInp   = document.getElementById('walkin-company-id');
        var nameInp = document.getElementById('walkin-company-name');
        if (idInp) idInp.value = '';
        if (nameInp) nameInp.value = '';
        document.getElementById('walkin-company-selected').classList.add('hidden');
        document.getElementById('walkin-company-selected').classList.remove('flex');
        document.getElementById('walkin-company-search-wrap').classList.remove('hidden');
        var inp = document.getElementById('walkin-company-search-input');
        if (inp) { inp.value = ''; inp.focus(); window.ciWalkInCompanySearchNow(); }
    };

    window.ciWalkInCompanySearchDebounced = function() {
        clearTimeout(ciCompTimer);
        ciCompTimer = setTimeout(window.ciWalkInCompanySearchNow, 220);
    };

    window.ciWalkInCompanySearchNow = async function() {
        var inp = document.getElementById('walkin-company-search-input');
        var box = document.getElementById('walkin-company-results');
        if (!inp || !box) return;
        var q = inp.value.trim();
        box.classList.remove('hidden');
        box.innerHTML = '<div class="px-3 py-2 text-[11px] text-slate-400"><?= esc(ld('App.guest_search_loading'), 'js') ?></div>';
        try {
            var resp = await fetch('<?= base_url('front-office/company/search-ajax') ?>?q=' + encodeURIComponent(q), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            ciLastCompList = (data && data.companies) ? data.companies : [];
            if (!ciLastCompList.length) {
                box.innerHTML = '<div class="p-3 text-center space-y-2">'
                    + '<div class="text-[11px] text-slate-500"><?= esc(ld('App.fo_company_search_empty'), 'js') ?></div>'
                    + '<div class="flex flex-wrap items-center justify-center gap-1.5">'
                    + '<button type="button" onclick="ciOpenQuickCompanyModal()" class="px-2.5 py-1 rounded-lg bg-pms-primary text-white text-[11px] font-bold">+ <?= esc(ld('App.fo_company_register_new_btn'), 'js') ?></button>'
                    + '<a href="<?= base_url('front-office/company?new=1') ?>" target="_blank" class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold inline-flex items-center gap-1"><i class="cil-external-link"></i> <?= esc(ld('App.fo_company_manage_link'), 'js') ?></a>'
                    + '</div></div>';
                return;
            }
            box.innerHTML = ciLastCompList.map(function(c, idx) {
                var meta = [c.code, c.contact_person, c.phone, c.city].filter(Boolean).join(' • ');
                return '<button type="button" onclick="ciPickWalkInCompanyIdx(' + idx + ')" class="w-full text-left px-3 py-2 hover:bg-sky-50/70 transition-colors flex items-center justify-between gap-2">'
                    + '<div class="min-w-0"><div class="font-bold text-slate-800 text-xs truncate">' + escH(c.name) + '</div>'
                    + '<div class="text-[10px] text-slate-400 truncate">' + escH(meta || '-') + '</div></div>'
                    + '<span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[9px] font-bold shrink-0">' + escH(c.segment || 'Corporate') + '</span>'
                    + '</button>';
            }).join('')
            + '<div class="px-3 py-1.5 bg-slate-50 flex items-center justify-between text-[10px]">'
            + '<button type="button" onclick="ciOpenQuickCompanyModal()" class="font-bold text-pms-primary hover:underline">+ <?= esc(ld('App.fo_company_register_new_btn'), 'js') ?></button>'
            + '<a href="<?= base_url('front-office/company') ?>" target="_blank" class="font-bold text-slate-500 hover:text-pms-primary inline-flex items-center gap-0.5"><i class="cil-external-link"></i> <?= esc(ld('App.fo_company_manage_link'), 'js') ?></a>'
            + '</div>';
        } catch (err) {
            box.innerHTML = '<div class="px-3 py-2 text-[11px] text-rose-500">Network error.</div>';
        }
    };

    window.ciPickWalkInCompanyIdx = function(idx) {
        if (ciLastCompList[idx]) window.ciSelectWalkInCompany(ciLastCompList[idx]);
    };

    window.ciOpenQuickCompanyModal = function() {
        var searchVal = (document.getElementById('walkin-company-search-input')?.value || '').trim();
        var inp = document.getElementById('ci-qc-name');
        if (inp && searchVal) inp.value = searchVal;
        pmsOpenModal('modal-ci-quick-company');
    };

    window.ciSubmitQuickCompany = async function(e) {
        e.preventDefault();
        var form = e.target;
        var btn  = document.getElementById('btn-ci-qcomp-save');
        if (btn) btn.disabled = true;
        try {
            var resp = await fetch('<?= base_url('front-office/company/store-ajax') ?>', {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            if (data.status === 'success' && data.company) {
                window.ciSelectWalkInCompany(data.company);
                form.reset();
                pmsCloseModal('modal-ci-quick-company');
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Error' });
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
        } finally {
            if (btn) btn.disabled = false;
        }
    };

    var wiForm = document.getElementById('walkin-form');
    if (wiForm && !wiForm.dataset.guestGuardBound) {
        wiForm.dataset.guestGuardBound = '1';
        wiForm.addEventListener('submit', function(ev) {
            if (!document.getElementById('walkin-guest-id').value) {
                ev.preventDefault();
                Swal.fire({ icon: 'warning', title: '<?= esc(ld('App.guest_name'), 'js') ?>', text: '<?= esc(ld('App.guest_search_required_alert'), 'js') ?>' });
                var inp = document.getElementById('walkin-guest-search-input');
                if (inp) inp.focus();
            }
        });
    }

    window.ciSubmitQuickGuest = async function(e) {
        e.preventDefault();
        var form = e.target;
        var btn = document.getElementById('btn-ci-qguest-save');
        btn.disabled = true;
        try {
            var resp = await fetch('<?= base_url('front-office/guest/store-ajax') ?>', {
                method: 'POST',
                body: new FormData(form),
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            var data = await resp.json();
            if (data.status === 'success' && data.guest) {
                window.ciSelectWalkInGuest({
                    id: data.guest.id,
                    full_name: ((data.guest.first_name || '') + ' ' + (data.guest.last_name || '')).trim(),
                    phone: data.guest.phone || '',
                    email: data.guest.email || '',
                    id_number: data.guest.id_number || '',
                    is_vip: 0
                });
                form.reset();
                pmsCloseModal('modal-ci-quick-guest');
            } else {
                Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Error' });
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'Error', text: 'Network error.' });
        } finally {
            btn.disabled = false;
        }
    };
})();
</script>
<?= $this->endSection() ?>
