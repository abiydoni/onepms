<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-2">
    <i class="cil-people text-pms-primary"></i>
    <span><?= esc(ld('App.gci_page_title')) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('front-office/group-booking/create') ?>"
       class="px-3.5 py-2 rounded-xl text-xs font-bold pms-gradient text-white shadow hover:opacity-95 inline-flex items-center gap-1.5">
        <i class="cil-bolt"></i> <?= service('request')->getLocale() === 'id' ? 'Reservasi & CI Grup Cepat' : 'Express Group Booking & CI' ?>
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$isId = service('request')->getLocale() === 'id';
$tabs = [
    'arrival'  => ['label' => ld('App.gci_tab_arrival'),  'icon' => 'cil-people',         'url' => base_url('front-office/group-arrival'),      'badge' => $counts['arrival'] ?? 0, 'bCls' => 'bg-amber-100 text-amber-700'],
    'rooming'  => ['label' => ld('App.gci_tab_rooming'),  'icon' => 'cil-list',           'url' => base_url('front-office/group-rooming-list'), 'badge' => $counts['all_grp'] ?? 0, 'bCls' => 'bg-indigo-100 text-indigo-700'],
    'checkin'  => ['label' => ld('App.gci_tab_checkin'),  'icon' => 'cil-user-follow',    'url' => base_url('front-office/group-check-in'),     'badge' => $counts['arrival'] ?? 0, 'bCls' => 'bg-emerald-100 text-emerald-700'],
    'checkout' => ['label' => ld('App.gci_tab_checkout'), 'icon' => 'cil-account-logout', 'url' => base_url('front-office/group-check-out'),    'badge' => $counts['inhouse'] ?? 0, 'bCls' => 'bg-rose-100 text-rose-700'],
];
$coInvSummary = session('co_invoice_summary');
?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
            <i class="cil-check-circle text-base shrink-0"></i><span><?= esc(session('success')) ?></span>
        </div>
    <?php endif; ?>

    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold flex items-center gap-2">
            <i class="cil-warning text-base shrink-0"></i><span><?= esc(session('error')) ?></span>
        </div>
    <?php endif; ?>

    <?php if (! empty($coInvSummary) && is_array($coInvSummary)): ?>
        <div class="bg-indigo-50 border border-indigo-200 rounded-xl px-4 py-3 text-xs space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="font-bold text-indigo-900">
                    <i class="cil-print mr-1"></i>
                    <?= $isId ? 'Cetak Invoice Check-Out' : 'Print Check-Out Invoice' ?>:
                    <span class="font-mono"><?= esc($coInvSummary['booking_code'] ?? '') ?></span> — <?= esc($coInvSummary['group_name'] ?? '') ?>
                </div>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= ($coInvSummary['folio_mode'] ?? 'group') === 'individual' ? 'bg-indigo-600 text-white' : 'bg-blue-600 text-white' ?>">
                    <?= ($coInvSummary['folio_mode'] ?? 'group') === 'individual'
                        ? ($isId ? 'Folio Sendiri-Sendiri (Per Kamar)' : 'Individual Room Folios')
                        : ($isId ? 'Group Folio (Master)' : 'Master Group Folio') ?>
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-1.5">
                <?php if (($coInvSummary['folio_mode'] ?? 'group') === 'group'): ?>
                    <a href="<?= base_url('front-office/folio/invoice/' . (int) $coInvSummary['reservation_id']) ?>" target="_blank"
                       class="px-3 py-1.5 rounded-lg bg-blue-600 text-white font-bold text-[11px] hover:bg-blue-700 inline-flex items-center gap-1">
                        <i class="cil-print"></i> <?= $isId ? 'Cetak Invoice Grup' : 'Print Group Invoice' ?>
                    </a>
                <?php else: ?>
                    <?php foreach ($coInvSummary['rooms'] ?? [] as $invRm): ?>
                        <a href="<?= base_url('front-office/folio/invoice/' . (int) $coInvSummary['reservation_id'] . '?room_id=' . (int) $invRm['room_id']) ?>" target="_blank"
                           class="px-2.5 py-1.5 rounded-lg bg-indigo-600 text-white font-bold text-[11px] hover:bg-indigo-700 inline-flex items-center gap-1">
                            <i class="cil-print"></i> RM <?= esc($invRm['room_number']) ?><?= ! empty($invRm['guest_names']) ? ' (' . esc($invRm['guest_names']) . ')' : '' ?>
                        </a>
                    <?php endforeach; ?>
                    <a href="<?= base_url('front-office/folio/invoice/' . (int) $coInvSummary['reservation_id']) ?>" target="_blank"
                       class="px-2.5 py-1.5 rounded-lg bg-white border border-indigo-200 text-indigo-700 font-bold text-[11px] hover:bg-indigo-100 inline-flex items-center gap-1">
                        <i class="cil-file"></i> <?= $isId ? 'Ringkasan Semua' : 'All Summary' ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    <!-- Tab Navigation -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-1.5 flex flex-wrap items-center gap-1">
        <?php foreach ($tabs as $tKey => $tCfg): ?>
            <?php $active = ($tab === $tKey); ?>
            <a href="<?= $tCfg['url'] ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-2 transition-all <?= $active ? 'pms-gradient text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                <i class="<?= $tCfg['icon'] ?>"></i>
                <span><?= esc($tCfg['label']) ?></span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black <?= $active ? 'bg-white/20 text-white' : $tCfg['bCls'] ?>">
                    <?= (int) $tCfg['badge'] ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($tab === 'rooming'): ?>
        <!-- Group Picker Bar -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 flex flex-wrap items-center justify-between gap-3">
            <form method="get" action="<?= base_url('front-office/group-rooming-list') ?>" class="flex flex-wrap items-center gap-2.5 flex-1">
                <label class="text-xs font-bold text-slate-700"><?= esc(ld('App.gci_select_group')) ?>:</label>
                <select name="reservation_id" onchange="this.form.submit()"
                        class="flex-1 min-w-[260px] max-w-xl px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800">
                    <?php if (empty($group_list)): ?>
                        <option value=""><?= esc(ld('App.gci_no_active_groups')) ?></option>
                    <?php else: ?>
                        <?php foreach ($group_list as $gl): ?>
                            <option value="<?= (int) $gl['id'] ?>" <?= ((int) ($selected_group['id'] ?? 0) === (int) $gl['id']) ? 'selected' : '' ?>>
                                [<?= esc($gl['booking_code']) ?>] <?= esc($gl['group_name'] ?: trim(($gl['first_name'] ?? '') . ' ' . ($gl['last_name'] ?? ''))) ?>
                                — <?= date('d M', strtotime($gl['check_in_date'])) ?> (<?= (int) $gl['assigned_count'] ?>/<?= (int) $gl['room_count'] ?> <?= esc(ld('App.room_short')) ?> • <?= esc($gl['status']) ?>)
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </form>

            <?php if ($selected_group && $selected_group['status'] === 'Reserved'): ?>
                <div class="flex items-center gap-2">
                    <form method="post" action="<?= base_url('front-office/group-rooming-list/auto-assign/' . $selected_group['id']) ?>" class="inline">
                        <?= csrf_field() ?>
                        <button type="button"
                                onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.gci_auto_assign_vr'), 'js') ?>', '<?= esc(ld('App.gci_auto_assign_confirm'), 'js') ?>', '<?= esc(ld('App.gci_auto_assign_vr'), 'js') ?>')"
                                class="px-3.5 py-2 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 text-xs font-bold inline-flex items-center gap-1.5">
                            <i class="cil-bolt"></i> <?= esc(ld('App.gci_auto_assign_vr')) ?>
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($selected_group): ?>
            <form method="post" action="<?= base_url('front-office/group-rooming-list/save') ?>" class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <?= csrf_field() ?>
                <input type="hidden" name="reservation_id" value="<?= (int) $selected_group['id'] ?>">

                <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="font-mono font-black text-pms-primary"><?= esc($selected_group['booking_code']) ?></span>
                        <?php if (! empty($selected_group['group_name'])): ?>
                            <strong class="ml-2 text-slate-800"><?= esc($selected_group['group_name']) ?></strong>
                        <?php endif; ?>
                        <?php if (! empty($selected_group['company_name'])): ?>
                            <span class="text-slate-500 ml-1">(<?= esc($selected_group['company_name']) ?>)</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="<?= base_url('front-office/reservation/' . $selected_group['id']) ?>"
                           class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 font-bold text-[11px]">
                            <?= esc(ld('App.res_detail_title')) ?>
                        </a>
                        <button type="submit" class="px-4 py-1.5 rounded-lg pms-gradient text-white font-bold text-[11px] shadow">
                            <i class="cil-save mr-1"></i> <?= esc(ld('App.gci_save_rooming')) ?>
                        </button>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                            <tr>
                                <th class="px-3 py-2.5 w-10">#</th>
                                <th class="px-3 py-2.5"><?= esc(ld('App.room_type')) ?></th>
                                <th class="px-3 py-2.5"><?= esc(ld('App.assigned_room')) ?> (VR)</th>
                                <th class="px-3 py-2.5"><?= esc(ld('App.gci_occupant_names')) ?></th>
                                <th class="px-3 py-2.5 w-24 text-center"><?= esc(ld('App.adults')) ?></th>
                                <th class="px-3 py-2.5 w-24 text-center"><?= esc(ld('App.children')) ?></th>
                                <th class="px-3 py-2.5 text-right"><?= esc(ld('App.price_per_night')) ?></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php
                                $allAvailVrFlat = [];
                                foreach ($avail_vr ?? [] as $tidKey => $vrItems) {
                                    foreach ($vrItems as $vrIt) {
                                        $allAvailVrFlat[] = $vrIt;
                                    }
                                }
                                $idx = 1;
                                foreach ($rooming_rows as $rm):
                                    $rmTid  = (int) ($rm['room_type_id'] ?? 0);
                                    $vrList = $rmTid > 0 ? ($avail_vr[$rmTid] ?? []) : $allAvailVrFlat;
                            ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-3 py-2.5 text-slate-400 font-bold"><?= $idx++ ?></td>
                                    <td class="px-3 py-2.5">
                                        <?php if ($rmTid > 0): ?>
                                            <div class="font-bold text-slate-800"><?= esc($rm['room_type_name'] ?? '-') ?></div>
                                            <div class="text-[10px] font-mono text-slate-400"><?= esc($rm['room_rate_code'] ?? '-') ?></div>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-bold">
                                                <?= $isId ? 'Belum Pilih Tipe' : 'Unassigned Type' ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <?php if ($selected_group['status'] === 'Reserved'): ?>
                                            <select name="items[<?= (int) $rm['id'] ?>][room_id]"
                                                    data-room-type="<?= $rmTid ?>"
                                                    class="gci-rooming-select px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold">
                                                <option value=""><?= esc(! empty($vrList) || ! empty($rm['room_id']) ? ld('App.select_available_room') : ld('App.no_avail_room_type')) ?></option>
                                                <?php if (! empty($rm['room_id']) && ! empty($rm['room_number'])): ?>
                                                    <option value="<?= (int) $rm['room_id'] ?>" selected>#<?= esc($rm['room_number']) ?> (Assigned)</option>
                                                <?php endif; ?>
                                                <?php foreach ($vrList as $vr): ?>
                                                    <?php if ((int) $vr['id'] === (int) ($rm['room_id'] ?? 0)) continue; ?>
                                                    <?php $stCode = strtoupper((string) ($vr['status_code'] ?? 'VR')); ?>
                                                    <?php $typeHint = ($rmTid <= 0 && ! empty($vr['room_type_code'])) ? (' • ' . $vr['room_type_code']) : ''; ?>
                                                    <option value="<?= (int) $vr['id'] ?>">#<?= esc($vr['room_number']) ?><?= esc($typeHint) ?> (<?= esc($stCode) ?>)</option>
                                                <?php endforeach; ?>
                                            </select>
                                        <?php else: ?>
                                            <span class="px-2.5 py-1 rounded-lg bg-slate-800 text-white font-mono font-bold text-[11px]">
                                                #<?= esc($rm['room_number'] ?: '-') ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <input type="text" name="items[<?= (int) $rm['id'] ?>][guest_names]"
                                               value="<?= esc($rm['guest_names'] ?? '') ?>"
                                               placeholder="<?= esc(ld('App.gci_occupant_names')) ?>"
                                               class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs">
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        <input type="number" name="items[<?= (int) $rm['id'] ?>][adults]"
                                               value="<?= (int) ($rm['adults'] ?? 1) ?>" min="1" max="10"
                                               class="w-16 px-2 py-1.5 bg-white border border-slate-200 rounded-lg text-center text-xs font-bold">
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        <input type="number" name="items[<?= (int) $rm['id'] ?>][children]"
                                               value="<?= (int) ($rm['children'] ?? 0) ?>" min="0" max="10"
                                               class="w-16 px-2 py-1.5 bg-white border border-slate-200 rounded-lg text-center text-xs font-bold">
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono font-bold text-slate-700 whitespace-nowrap">
                                        Rp <?= number_format((float) $rm['price_per_night'], 0, ',', '.') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </form>
        <?php endif; ?>

    <?php else: ?>
        <!-- Filter Bar for Arrival / Check-In / Check-Out -->
        <?php
        $actionUrl = match ($tab) {
            'checkin'  => base_url('front-office/group-check-in'),
            'checkout' => base_url('front-office/group-check-out'),
            default    => base_url('front-office/group-arrival'),
        };
        ?>
        <form method="get" action="<?= $actionUrl ?>"
              class="bg-white rounded-2xl shadow-sm border border-slate-200 p-3 flex flex-wrap items-center gap-3">
            <div class="relative flex-1 min-w-[220px]">
                <i class="cil-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
                       placeholder="<?= esc(ld('App.ci_search_placeholder')) ?>"
                       class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            </div>

            <?php if ($tab === 'arrival' || $tab === 'checkin'): ?>
                <select name="scope" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                    <option value="all" <?= ($filters['scope'] ?? '') === 'all' ? 'selected' : '' ?>><?= esc(ld('App.ci_scope_all')) ?></option>
                    <option value="today" <?= ($filters['scope'] ?? '') === 'today' ? 'selected' : '' ?>><?= esc(ld('App.ci_scope_today')) ?></option>
                    <option value="upcoming" <?= ($filters['scope'] ?? '') === 'upcoming' ? 'selected' : '' ?>><?= esc(ld('App.ci_scope_upcoming')) ?></option>
                </select>
            <?php elseif ($tab === 'checkout'): ?>
                <select name="scope" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                    <option value="inhouse" <?= ($filters['scope'] ?? '') !== 'out' ? 'selected' : '' ?>><?= esc(ld('App.gci_inhouse_groups')) ?> (<?= (int) ($counts['inhouse'] ?? 0) ?>)</option>
                    <option value="out" <?= ($filters['scope'] ?? '') === 'out' ? 'selected' : '' ?>><?= esc(ld('App.gci_checkedout_groups')) ?> (<?= (int) ($counts['out'] ?? 0) ?>)</option>
                </select>
            <?php endif; ?>

            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold hover:bg-slate-900">
                <i class="cil-filter mr-1"></i> <?= esc(ld('App.search')) ?>
            </button>
        </form>

        <!-- Dense VHP-Style 2-Line PMS Grid Table (Matching Personal Front Office — Check In) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-[11px]">
                    <thead class="bg-slate-100/90 border-b border-slate-300 text-[10px] font-bold text-slate-600">
                        <tr>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 text-center w-10"><?= esc(ld('App.pms_col_legend')) ?></th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 min-w-[130px]">
                                <div><?= esc(ld('App.guest_name')) ?> (PIC)</div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_checkin_remark')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 text-center w-20">
                                <div><?= esc(ld('App.room_short')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_type')) ?></div>
                            </th>
                            <th class="px-1 py-1.5 border-r border-slate-200 text-center align-middle w-10"><?= esc(ld('App.pms_col_s')) ?></th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 text-center w-[74px]">
                                <div><?= esc(ld('App.pms_col_in')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_nights_stays')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 text-center w-[74px]">
                                <div><?= esc(ld('App.pms_col_out')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_pax_child')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 min-w-[95px]">
                                <div><?= esc(ld('App.pms_col_source_via')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.booking_code')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 min-w-[130px]">
                                <div><?= esc(ld('App.pms_col_company_group')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_cashier_remark')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 w-[72px]">
                                <div><?= esc(ld('App.pms_col_folio')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.status')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 text-right w-[82px]">
                                <div><?= esc(ld('App.pms_col_rate_code')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_rate_night')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 border-r border-slate-200 text-right w-[86px]">
                                <div><?= esc(ld('App.pms_col_balance_disc')) ?></div>
                                <div class="text-[9px] font-medium text-slate-400"><?= esc(ld('App.pms_col_disc_short')) ?></div>
                            </th>
                            <th class="px-1.5 py-1.5 text-right min-w-[140px]"><?= esc(ld('App.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 text-[11px]">
                        <?php if (empty($groups)): ?>
                            <tr>
                                <td colspan="12" class="px-4 py-10 text-center text-slate-400 font-medium"><?= esc(ld('App.gci_empty_groups')) ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($groups as $g): ?>
                                <?php
                                $allReady       = ((int) $g['room_count'] > 0 && (int) $g['assigned_count'] >= (int) $g['room_count']);
                                $balance        = (float) ($g['folio_balance'] ?? $g['live_balance'] ?? 0);
                                $discount       = (float) ($g['discount_amount'] ?? 0);
                                $rateNight      = (float) ($g['rate_after_disc'] ?? 0);
                                $isCiToday      = ($g['status'] === 'Reserved' && $g['check_in_date'] === $today);
                                $isCiOverdue    = ($g['status'] === 'Reserved' && $g['check_in_date'] < $today);
                                $isCoToday      = ($g['status'] === 'Checked-In' && $g['check_out_date'] === $today);
                                $isCoOverdue    = ($g['status'] === 'Checked-In' && $g['check_out_date'] < $today);
                                $fullName       = trim((! empty($g['guest_title']) ? $g['guest_title'] . '. ' : '') . ($g['first_name'] ?? '') . ' ' . ($g['last_name'] ?? ''));
                                $rsCode         = (string) ($g['room_status_code'] ?? '');
                                $rsBadgeCls     = match ($rsCode) {
                                    'OD'    => 'bg-indigo-700 text-white',
                                    'OC'    => 'bg-blue-700 text-white',
                                    'OR'    => 'bg-amber-600 text-white',
                                    'VR'    => 'bg-emerald-600 text-white',
                                    'VC'    => 'bg-sky-500 text-white',
                                    'VD'    => 'bg-blue-600 text-white',
                                    'OOO'   => 'bg-rose-600 text-white',
                                    default => 'bg-slate-600 text-white',
                                };
                                $companyDisplay = trim((string) ($g['group_name'] ?? '')) ?: (trim((string) ($g['company_name'] ?? '')) ?: '—');
                                $companySub     = (! empty($g['company_name']) && ($g['company_name'] !== ($g['group_name'] ?? '')))
                                    ? trim((string) $g['company_name'])
                                    : '';
                                $checkinRemark  = trim((string) ($g['checkin_remark'] ?? ''));
                                $cashierRemark  = trim((string) ($g['cashier_remark'] ?? ''));
                                ?>
                                <tr class="odd:bg-white even:bg-slate-50/50 hover:bg-blue-50/40 transition-colors">
                                    <!-- 1. Legend Icons -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-0.5 text-[11px]">
                                            <?php if ((int) ($g['is_vip'] ?? 0) === 1): ?>
                                                <span class="px-1 py-0.2 rounded bg-amber-100 text-amber-700 text-[9px] font-black" title="VIP">VIP</span>
                                            <?php endif; ?>
                                            <?php if (! empty($g['is_blacklisted'])): ?>
                                                <i class="cil-ban text-rose-600" title="Blacklist"></i>
                                            <?php endif; ?>
                                            <i class="cil-people text-indigo-600" title="Group"></i>
                                            <?php if ($checkinRemark !== ''): ?>
                                                <i class="cil-notes text-sky-600" title="<?= esc($checkinRemark) ?>"></i>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                    <!-- 2. Guest Name (PIC) / Check In Remark -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100">
                                        <div class="font-bold text-slate-900 leading-tight truncate max-w-[155px]" title="<?= esc($fullName) ?>">
                                            <?= esc($fullName !== '' ? $fullName : '—') ?>
                                        </div>
                                        <div class="text-[10px] text-slate-500 leading-tight truncate max-w-[155px]" title="<?= esc($checkinRemark) ?>">
                                            <?= esc($checkinRemark !== '' ? $checkinRemark : '—') ?>
                                        </div>
                                    </td>

                                    <!-- 3. Room / Type -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 text-center whitespace-nowrap">
                                        <?php if (! empty($g['room_numbers'])): ?>
                                            <div class="font-black text-slate-900 leading-tight truncate max-w-[95px]" title="<?= esc($g['room_numbers']) ?>">
                                                <?= esc($g['room_numbers']) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="text-[10px] font-bold text-amber-700 leading-tight">
                                                <?= (int) $g['assigned_count'] ?>/<?= (int) $g['room_count'] ?> <?= $isId ? 'Kmr' : 'Rm' ?>
                                            </div>
                                        <?php endif; ?>
                                        <div class="text-[10px] text-slate-500 font-mono leading-tight truncate max-w-[95px]" title="<?= esc($g['room_type_codes'] ?: '-') ?>">
                                            <?= esc($g['room_type_codes'] ?: '-') ?>
                                        </div>
                                    </td>

                                    <!-- 4. Room Status S / Assigned Ratio -->
                                    <td class="px-1 py-1.5 border-r border-slate-100 text-center align-middle whitespace-nowrap">
                                        <?php if ($rsCode !== ''): ?>
                                            <span class="inline-block w-8 py-0.5 rounded text-[9px] font-black uppercase <?= $rsBadgeCls ?>"><?= esc($rsCode) ?></span>
                                        <?php else: ?>
                                            <span class="inline-block px-1.5 py-0.5 rounded text-[9px] font-black <?= $allReady ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>"
                                                  title="<?= $isId ? 'Kamar Terpasang / Total' : 'Assigned / Total Rooms' ?>">
                                                <?= (int) $g['assigned_count'] ?>/<?= (int) $g['room_count'] ?>
                                            </span>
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
                                                <?= date('d-M-y', strtotime($g['check_in_date'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="font-bold text-slate-800 leading-tight"><?= date('d-M-y', strtotime($g['check_in_date'])) ?></div>
                                        <?php endif; ?>
                                        <div class="text-[10px] text-slate-500 leading-tight mt-0.5"><?= (int) $g['nights'] ?> <?= esc(ld('App.days_unit')) ?></div>
                                    </td>

                                    <!-- 6. Out / Pax Child -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 text-center whitespace-nowrap">
                                        <?php if ($isCoToday): ?>
                                            <div class="inline-block px-2 py-0.5 rounded bg-cyan-300 text-slate-900 font-black text-[10px] leading-tight">
                                                <?= esc(ld('App.today')) ?>
                                            </div>
                                        <?php elseif ($isCoOverdue): ?>
                                            <div class="inline-block px-2 py-0.5 rounded bg-rose-500 text-white font-black text-[10px] leading-tight">
                                                <?= date('d-M-y', strtotime($g['check_out_date'])) ?>
                                            </div>
                                        <?php else: ?>
                                            <div class="font-bold text-slate-800 leading-tight"><?= date('d-M-y', strtotime($g['check_out_date'])) ?></div>
                                        <?php endif; ?>
                                        <div class="text-[10px] text-slate-500 leading-tight mt-0.5">
                                            <?= (int) $g['adults'] ?><?= (int) $g['children'] > 0 ? ' / ' . (int) $g['children'] : '' ?>
                                        </div>
                                    </td>

                                    <!-- 7. Reservasi Via (Source) / Booking Code -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 whitespace-nowrap">
                                        <div class="font-bold text-slate-800 leading-tight"><?= esc(trim((string) ($g['source'] ?? '')) ?: '—') ?></div>
                                        <div class="text-[10px] font-mono text-pms-primary leading-tight">
                                            <a href="<?= base_url('front-office/reservation/' . $g['id']) ?>" class="hover:underline"><?= esc($g['booking_code']) ?></a>
                                        </div>
                                    </td>

                                    <!-- 8. Company / Group Name & Cashier Remark -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100">
                                        <div class="font-bold text-slate-900 uppercase leading-tight truncate max-w-[165px]" title="<?= esc($companyDisplay . ($companySub !== '' ? ' · ' . $companySub : '')) ?>">
                                            <span class="px-1 py-0.2 rounded bg-indigo-100 text-indigo-700 font-black text-[9px] mr-1">GROUP</span>
                                            <?= esc($companyDisplay) ?>
                                            <?php if ($companySub !== ''): ?>
                                                <span class="text-slate-500 font-semibold normal-case">· <?= esc($companySub) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-[10px] text-slate-500 leading-tight truncate max-w-[165px]" title="<?= esc($cashierRemark) ?>">
                                            <?= esc($cashierRemark !== '' ? $cashierRemark : '—') ?>
                                        </div>
                                    </td>

                                    <!-- 9. Folio / Status -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 whitespace-nowrap">
                                        <div class="font-mono font-bold text-slate-800 leading-tight">
                                            <a href="<?= base_url('front-office/folio/' . $g['id']) ?>" class="text-pms-primary hover:underline">#<?= (int) $g['id'] ?></a>
                                        </div>
                                        <div class="text-[10px] font-bold text-slate-600 leading-tight">
                                            <?= esc($g['status']) ?>
                                        </div>
                                    </td>

                                    <!-- 10. Rate Code / Rate Night (After Disc.) -->
                                    <td class="px-1.5 py-1.5 border-r border-slate-100 text-right whitespace-nowrap font-mono">
                                        <div class="font-bold text-slate-800 leading-tight truncate max-w-[90px] ml-auto" title="<?= esc(trim((string) ($g['rate_codes'] ?? '')) ?: '—') ?>">
                                            <?= esc(trim((string) ($g['rate_codes'] ?? '')) ?: '—') ?>
                                        </div>
                                        <div class="text-[10px] text-slate-500 leading-tight">
                                            <?= $rateNight > 0 ? number_format($rateNight, 0, ',', '.') : '—' ?>
                                        </div>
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
                                    <td class="px-2 py-1.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center justify-end gap-1">
                                            <a href="<?= base_url('front-office/group-rooming-list?reservation_id=' . $g['id']) ?>"
                                               class="px-2 py-1 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 text-[10px] font-bold"
                                               title="Rooming List">
                                                <i class="cil-list"></i>
                                            </a>

                                            <?php if ($g['status'] === 'Reserved'): ?>
                                                <button type="button"
                                                        onclick="openGroupCiModal(<?= (int) $g['id'] ?>)"
                                                        class="px-2 py-1 rounded bg-emerald-600 text-white hover:bg-emerald-700 text-[10px] font-bold inline-flex items-center gap-0.5">
                                                    <i class="cil-door"></i> <?= $allReady ? 'CI' : ($isId ? 'Pilih & CI' : 'Pick & CI') ?>
                                                </button>
                                            <?php elseif ($g['status'] === 'Checked-In'): ?>
                                                <a href="<?= base_url('front-office/folio/' . $g['id']) ?>"
                                                   class="px-2 py-1 rounded bg-pms-primary/10 text-pms-primary hover:bg-pms-primary hover:text-white text-[10px] font-bold transition-colors">
                                                    Folio
                                                </a>
                                                <button type="button"
                                                        onclick="openGroupCoModal(<?= (int) $g['id'] ?>)"
                                                        class="px-2 py-1 rounded bg-rose-600 text-white hover:bg-rose-700 text-[10px] font-bold inline-flex items-center gap-0.5">
                                                    <i class="cil-account-logout"></i> CO
                                                </button>
                                            <?php else: ?>
                                                <a href="<?= base_url('front-office/folio/' . $g['id']) ?>"
                                                   class="px-2 py-1 rounded bg-slate-100 text-slate-700 hover:bg-slate-200 text-[10px] font-bold">
                                                    Folio
                                                </a>
                                                <a href="<?= base_url('front-office/folio/invoice/' . $g['id']) ?>" target="_blank"
                                                   class="px-1.5 py-1 rounded bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100 text-[10px] font-bold"
                                                   title="<?= $isId ? 'Invoice Grup' : 'Group Invoice' ?>">
                                                    <i class="cil-print"></i>
                                                </a>
                                                <?php if (! empty($g['room_items']) && count($g['room_items']) > 1): ?>
                                                    <button type="button"
                                                            onclick='openIndivInvoicesModal(<?= (int) $g['id'] ?>, <?= htmlspecialchars(json_encode($g['group_name'] ?: $g['booking_code']), ENT_QUOTES, "UTF-8") ?>, <?= htmlspecialchars(json_encode($g['room_items']), ENT_QUOTES, "UTF-8") ?>)'
                                                            class="px-1.5 py-1 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 text-[10px] font-bold"
                                                            title="<?= $isId ? 'Invoice Per Kamar' : 'Per-Room Invoices' ?>">
                                                        <i class="cil-layers"></i>
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <a href="<?= base_url('front-office/reservation/' . $g['id']) ?>"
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

            <!-- Accurate Footer Stats (Matching Personal Check-In) -->
            <div class="bg-slate-50 border-t border-slate-200 px-4 py-2.5 flex flex-wrap justify-between items-center gap-2 text-[11px] font-bold text-slate-500">
                <div><?= esc(ld('App.ci_total_records')) ?>: <span class="text-slate-800"><?= count($groups) ?></span></div>
                <div class="flex flex-wrap items-center gap-4">
                    <span><?= $isId ? 'Total Kamar' : 'Total Rooms' ?>: <strong class="text-slate-800"><?= (int) ($footer_stats['total_rooms'] ?? 0) ?></strong></span>
                    <span><?= esc(ld('App.ci_total_pax')) ?>: <strong class="text-slate-800"><?= (int) ($footer_stats['total_pax'] ?? 0) ?></strong></span>
                    <?php foreach (($footer_stats['status_counts'] ?? []) as $sCode => $sCnt): ?>
                        <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-black"><?= esc($sCode) ?>: <?= (int) $sCnt ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<!-- Modal Pilih Kamar & Check-In Grup (Wajib Pilih Nomor Kamar sebelum Check-In) -->
<div id="modal-group-ci" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-emerald-50/70 shrink-0">
            <div>
                <h3 class="font-black text-slate-800 text-sm flex items-center gap-1.5">
                    <i class="cil-door text-emerald-600"></i>
                    <?= $isId ? 'Pilih Kamar & Check-In Grup' : 'Select Rooms & Group Check-In' ?>
                </h3>
                <div id="gci-subtitle" class="text-[11px] text-slate-500 mt-0.5"><?= $isId ? 'Memuat data grup...' : 'Loading group...' ?></div>
            </div>
            <button type="button" onclick="pmsCloseModal('modal-group-ci')" class="text-slate-400 hover:text-slate-700">
                <i class="cil-x text-base"></i>
            </button>
        </div>

        <form id="form-group-ci" method="post" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
            <?= csrf_field() ?>

            <div id="gci-loading" class="py-10 text-center text-slate-400">
                <i class="cil-sync text-2xl animate-spin block mb-1"></i>
                <?= $isId ? 'Mengambil data ketersediaan kamar...' : 'Loading room availability...' ?>
            </div>

            <div id="gci-body" class="hidden space-y-4">
                <!-- 1. Tabel Room Available -->
                <div class="space-y-1.5">
                    <div class="text-[11px] font-black text-slate-600 uppercase tracking-wider">
                        1. <?= $isId ? 'Room Available (Ketersediaan Kamar)' : 'Room Available Summary' ?>
                    </div>
                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-left border-collapse text-[11px]">
                            <thead class="bg-slate-100 text-[10px] font-black text-slate-500 uppercase">
                                <tr>
                                    <th class="px-2.5 py-1.5"><?= esc(ld('App.room_type')) ?></th>
                                    <th class="px-2 py-1.5 text-center w-12">Total</th>
                                    <th class="px-2 py-1.5 text-center w-14 text-emerald-700">VR</th>
                                    <th class="px-2 py-1.5 text-center w-14 text-sky-700">VC/VD</th>
                                    <th class="px-2 py-1.5 text-center w-16"><?= $isId ? 'Terisi/OOO' : 'Busy/OOO' ?></th>
                                    <th class="px-2 py-1.5 text-center w-16 text-pms-primary"><?= $isId ? 'Tersedia' : 'Avail' ?></th>
                                    <th class="px-2.5 py-1.5"><?= $isId ? 'Nomor Kamar VR Siap' : 'Ready VR Rooms' ?></th>
                                </tr>
                            </thead>
                            <tbody id="gci-avail-tbody" class="divide-y divide-slate-100 bg-white"></tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Tabel Pilih Nomor Kamar untuk Setiap Baris Grup -->
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-[11px] font-black text-slate-600 uppercase tracking-wider">
                            2. <?= $isId ? 'Pilih Nomor Kamar untuk Check-In' : 'Assign Room Numbers Before Check-In' ?>
                        </div>
                        <button type="button" onclick="gciAutoFillRooms()"
                                class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 font-bold text-[11px] inline-flex items-center gap-1">
                            <i class="cil-bolt"></i> <?= $isId ? 'Auto-Pilih Semua Kamar VR' : 'Auto-Pick All VR Rooms' ?>
                        </button>
                    </div>
                    <div id="gci-dup-warning" class="hidden px-3 py-2 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-[11px] font-bold"></div>
                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="w-full text-left border-collapse text-[11px]">
                            <thead class="bg-slate-100 text-[10px] font-black text-slate-500 uppercase">
                                <tr>
                                    <th class="px-2.5 py-2 w-8 text-center">#</th>
                                    <th class="px-2.5 py-2"><?= esc(ld('App.room_type')) ?></th>
                                    <th class="px-2.5 py-2"><?= $isId ? 'Nama Anggota / Tamu' : 'Guest / Member Name' ?></th>
                                    <th class="px-2 py-2 text-center w-14">Pax</th>
                                    <th class="px-2.5 py-2 w-48"><?= $isId ? 'Pilih Nomor Kamar' : 'Select Room No.' ?> <span class="text-rose-500">*</span></th>
                                </tr>
                            </thead>
                            <tbody id="gci-rooms-tbody" class="divide-y divide-slate-100 bg-white"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </form>

        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50 flex flex-wrap items-center justify-between gap-2 shrink-0 text-xs">
            <span class="text-[11px] text-slate-500">
                <i class="cil-info mr-1 text-emerald-600"></i>
                <?= $isId ? 'Status seluruh kamar terpilih akan otomatis berubah ke OC/OD saat Check-In.' : 'Selected rooms will automatically change to OC/OD on Check-In.' ?>
            </span>
            <div class="flex items-center gap-2">
                <button type="button" onclick="pmsCloseModal('modal-group-ci')"
                        class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-600 font-bold hover:bg-slate-100">
                    <?= esc(ld('App.cancel')) ?>
                </button>
                <button type="button" onclick="submitGroupCiForm()"
                        class="px-5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black shadow inline-flex items-center gap-1.5">
                    <i class="cil-check-circle"></i> <?= $isId ? 'Konfirmasi Check-In Grup' : 'Confirm Group Check-In' ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 1-Klik Check-Out Grup & Pilihan Mode Folio (Group Folio vs Folio Sendiri-Sendiri) -->
<div id="modal-group-co" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[92vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-rose-50/70 shrink-0">
            <div>
                <h3 class="font-black text-slate-800 text-sm flex items-center gap-1.5">
                    <i class="cil-account-logout text-rose-600"></i>
                    <?= $isId ? 'Check-Out Grup & Pilihan Folio' : 'Group Check-Out & Folio Mode' ?>
                </h3>
                <div id="gco-subtitle" class="text-[11px] text-slate-500 mt-0.5">Memuat rincian grup...</div>
            </div>
            <button type="button" onclick="pmsCloseModal('modal-group-co')" class="text-slate-400 hover:text-slate-700">
                <i class="cil-x text-base"></i>
            </button>
        </div>

        <form id="form-group-co" method="post" class="flex-1 overflow-y-auto p-5 space-y-4 text-xs">
            <?= csrf_field() ?>

            <div id="gco-loading" class="py-10 text-center text-slate-400">
                <i class="cil-sync text-2xl animate-spin block mb-1"></i>
                <?= $isId ? 'Mengambil data kamar & folio...' : 'Loading rooms & folio details...' ?>
            </div>

            <div id="gco-body" class="hidden space-y-4">
                <!-- 1. Pilihan Mode Folio -->
                <div class="space-y-2">
                    <label class="block text-[11px] font-black text-slate-600 uppercase tracking-wider mb-0">
                        1. <?= $isId ? 'Pilih Bentuk Folio / Tagihan Saat Check-Out' : 'Select Folio Billing Mode on Check-Out' ?>
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <label class="flex items-start gap-2.5 p-3 rounded-xl border-2 border-slate-200 cursor-pointer hover:border-blue-300 has-[:checked]:border-blue-600 has-[:checked]:bg-blue-50/50 transition-all">
                            <input type="radio" name="folio_mode" value="group" checked onchange="gcoToggleMode()" class="mt-0.5 accent-blue-600">
                            <div>
                                <div class="font-black text-slate-800 text-xs flex items-center gap-1.5">
                                    <i class="cil-people text-blue-600"></i>
                                    <?= $isId ? 'Group Folio (Digabung)' : 'Master Group Folio' ?>
                                </div>
                                <div class="text-[10.5px] text-slate-500 mt-0.5">
                                    <?= $isId ? 'Semua tagihan kamar digabung ke 1 Folio Grup, 1 kali bayar & 1 Invoice Grup.' : 'All room charges merged into 1 Master Folio, 1 payment & 1 Group Invoice.' ?>
                                </div>
                            </div>
                        </label>
                        <label class="flex items-start gap-2.5 p-3 rounded-xl border-2 border-slate-200 cursor-pointer hover:border-indigo-300 has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50/50 transition-all">
                            <input type="radio" name="folio_mode" value="individual" onchange="gcoToggleMode()" class="mt-0.5 accent-indigo-600">
                            <div>
                                <div class="font-black text-slate-800 text-xs flex items-center gap-1.5">
                                    <i class="cil-bed text-indigo-600"></i>
                                    <?= $isId ? 'Folio Sendiri-Sendiri (Per Kamar)' : 'Individual Folio (Per Room)' ?>
                                </div>
                                <div class="text-[10.5px] text-slate-500 mt-0.5">
                                    <?= $isId ? 'Setiap kamar punya folio, pembayaran, & cetak invoice masing-masing.' : 'Each room keeps its own folio, payment method, and separate invoice.' ?>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- 2. Ringkasan Tagihan -->
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px] font-black text-slate-600 uppercase tracking-wider">
                            2. <?= $isId ? 'Ringkasan Tagihan & Kamar' : 'Billing & Rooms Summary' ?>
                        </span>
                        <span id="gco-posting-badge" class="px-2 py-0.5 rounded-full text-[10px] font-black"></span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div class="bg-white rounded-lg p-2 border border-slate-200/80">
                            <div class="text-[10px] text-slate-400 font-bold"><?= $isId ? 'Total Tagihan' : 'Total Charges' ?></div>
                            <div id="gco-sum-charges" class="font-mono font-black text-slate-800 text-xs mt-0.5">Rp 0</div>
                        </div>
                        <div class="bg-white rounded-lg p-2 border border-slate-200/80">
                            <div class="text-[10px] text-slate-400 font-bold"><?= $isId ? 'Sudah Dibayar' : 'Paid / Deposit' ?></div>
                            <div id="gco-sum-paid" class="font-mono font-black text-emerald-700 text-xs mt-0.5">Rp 0</div>
                        </div>
                        <div class="bg-white rounded-lg p-2 border border-slate-200/80">
                            <div class="text-[10px] text-slate-400 font-bold"><?= $isId ? 'Sisa Tagihan' : 'Balance Due' ?></div>
                            <div id="gco-sum-due" class="font-mono font-black text-rose-600 text-xs mt-0.5">Rp 0</div>
                        </div>
                    </div>

                    <!-- Room Breakdown Table -->
                    <div class="overflow-x-auto bg-white rounded-xl border border-slate-200">
                        <table class="w-full text-left border-collapse text-[11px]">
                            <thead class="bg-slate-100 text-[10px] font-black text-slate-500 uppercase">
                                <tr>
                                    <th class="px-2.5 py-1.5"><?= esc(ld('App.room_short')) ?></th>
                                    <th class="px-2.5 py-1.5"><?= $isId ? 'Nama Tamu' : 'Guest(s)' ?></th>
                                    <th class="px-2.5 py-1.5 text-right"><?= $isId ? 'Tagihan' : 'Balance' ?></th>
                                    <th id="gco-th-pay" class="px-2.5 py-1.5 hidden"><?= $isId ? 'Metode Bayar' : 'Payment' ?></th>
                                </tr>
                            </thead>
                            <tbody id="gco-rooms-tbody" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>

                <!-- 3. Pelunasan Otomatis 1-Klik -->
                <div id="gco-settle-box" class="p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200 space-y-2.5">
                    <label class="flex items-center gap-2 cursor-pointer font-bold text-emerald-900 mb-0">
                        <input type="checkbox" name="auto_settle" id="gco-auto-settle" value="1" checked onchange="gcoToggleSettleInputs()" class="w-4 h-4 rounded accent-emerald-600">
                        <span><?= $isId ? 'Auto-posting tagihan kamar & lunasi sisa tagihan sekaligus saat Check-Out' : 'Auto-post room charges & settle remaining balance on Check-Out' ?></span>
                    </label>

                    <div id="gco-pay-controls" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                        <div>
                            <label id="gco-pay-label" class="block text-[10px] font-bold text-slate-600 mb-1">
                                <?= $isId ? 'Metode Pembayaran (Group Folio)' : 'Payment Method (Group Folio)' ?> *
                            </label>
                            <select name="payment_type_id" id="gco-default-pay" onchange="gcoSyncAllRoomPay()"
                                    class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-xs font-semibold">
                                <?php foreach ($payment_types ?? [] as $pt): ?>
                                    <option value="<?= (int) $pt['id'] ?>"><?= esc($pt['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-bold text-slate-600 mb-1"><?= $isId ? 'No. Referensi / Catatan (Opsional)' : 'Reference / Remarks (Optional)' ?></label>
                            <input type="text" name="ref_number" placeholder="TRX / No. Transfer / Kwitansi..."
                                   class="w-full px-3 py-2 border border-slate-200 rounded-xl bg-white text-xs">
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div class="px-5 py-3 border-t border-slate-100 bg-slate-50 flex flex-wrap items-center justify-between gap-2 shrink-0 text-xs">
            <a id="gco-open-folio-link" href="#" class="text-pms-primary font-bold hover:underline inline-flex items-center gap-1">
                <i class="cil-wallet"></i> <?= $isId ? 'Buka Detail Folio' : 'Open Full Folio' ?>
            </a>
            <div class="flex items-center gap-2">
                <button type="button" onclick="pmsCloseModal('modal-group-co')"
                        class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-600 font-bold hover:bg-slate-100">
                    <?= esc(ld('App.cancel')) ?>
                </button>
                <button type="button" id="gco-submit-btn" onclick="submitGroupCoForm()"
                        class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-black shadow inline-flex items-center gap-1.5">
                    <i class="cil-account-logout"></i> <?= $isId ? 'Proses Check-Out Grup' : 'Confirm Group Check-Out' ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Cetak Invoice Per Kamar (untuk grup yang sudah Checked-Out) -->
<div id="modal-indiv-invoices" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-indigo-50">
            <h3 class="font-bold text-indigo-900 text-sm"><i class="cil-print mr-1.5"></i><span id="inv-modal-title">Invoice Per Kamar</span></h3>
            <button type="button" onclick="pmsCloseModal('modal-indiv-invoices')" class="text-slate-400 hover:text-slate-700"><i class="cil-x"></i></button>
        </div>
        <div id="inv-modal-list" class="p-4 space-y-2 text-xs"></div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function() {
    const isId = <?= json_encode($isId) ?>;
    const paymentTypes = <?= json_encode($payment_types ?? []) ?>;
    let currentCoData = null;

    function fmtRp(n) {
        return 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
    }

    window.openGroupCoModal = async function(resId) {
        pmsOpenModal('modal-group-co');
        document.getElementById('gco-loading').classList.remove('hidden');
        document.getElementById('gco-body').classList.add('hidden');
        document.getElementById('gco-subtitle').textContent = isId ? 'Memuat rincian grup...' : 'Loading group details...';
        document.getElementById('form-group-co').action = `<?= base_url('front-office/group-check-out/process') ?>/${resId}`;
        document.getElementById('gco-open-folio-link').href = `<?= base_url('front-office/folio') ?>/${resId}`;

        try {
            const resp = await fetch(`<?= base_url('front-office/group-check-out/preview') ?>/${resId}`);
            const data = await resp.json();
            if (data.status !== 'success') {
                pmsCloseModal('modal-group-co');
                pmsAlert('Error', data.message || 'Gagal memuat data.', 'warning');
                return;
            }
            currentCoData = data;
            renderCoModal(data);
        } catch (err) {
            pmsCloseModal('modal-group-co');
            pmsAlert('Error', 'Gagal mengambil rincian Check-Out.', 'danger');
        }
    };

    function renderCoModal(data) {
        document.getElementById('gco-subtitle').textContent =
            `${data.booking_code} • ${data.group_name} (${data.rooms.length} ${isId ? 'Kamar' : 'Rooms'}, ${data.nights} ${isId ? 'Malam' : 'Nights'})`;

        // Pre-select preferred folio mode
        const pref = data.preferred_folio_mode === 'individual' ? 'individual' : 'group';
        const radio = document.querySelector(`#form-group-co input[name="folio_mode"][value="${pref}"]`);
        if (radio) radio.checked = true;

        const totalCharges = (data.totals.posted_debits || 0) + (data.totals.unposted_room_charge || 0);
        const totalPaid = data.totals.posted_credits || 0;
        const due = Math.max(0, data.totals.grand_projected_balance || 0);

        document.getElementById('gco-sum-charges').textContent = fmtRp(totalCharges);
        document.getElementById('gco-sum-paid').textContent = fmtRp(totalPaid);
        document.getElementById('gco-sum-due').textContent = fmtRp(due);

        const badge = document.getElementById('gco-posting-badge');
        if (data.totals.can_checkout_now) {
            badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-700';
            badge.textContent = isId ? 'Lunas • Siap CO' : 'Settled • Ready';
        } else if (!data.has_room_charge_posted) {
            badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800';
            badge.textContent = isId ? 'Tagihan kamar akan diposting otomatis saat CO' : 'Room charges will auto-post on CO';
        } else {
            badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-black bg-rose-100 text-rose-700';
            badge.textContent = isId ? 'Masih ada sisa tagihan' : 'Outstanding balance';
        }

        const autoSettleCb = document.getElementById('gco-auto-settle');
        const settleBox = document.getElementById('gco-settle-box');
        if (data.totals.can_checkout_now) {
            autoSettleCb.checked = false;
            settleBox.classList.add('hidden');
        } else {
            autoSettleCb.checked = true;
            settleBox.classList.remove('hidden');
        }

        gcoToggleMode();
        gcoToggleSettleInputs();

        document.getElementById('gco-loading').classList.add('hidden');
        document.getElementById('gco-body').classList.remove('hidden');
    }

    window.gcoToggleMode = function() {
        if (!currentCoData) return;
        const mode = document.querySelector('#form-group-co input[name="folio_mode"]:checked')?.value || 'group';
        const isIndiv = (mode === 'individual');
        const defaultPt = document.getElementById('gco-default-pay')?.value || '';

        const payLabel = document.getElementById('gco-pay-label');
        if (payLabel) {
            payLabel.textContent = isIndiv
                ? (isId ? 'Samakan Metode Bayar Semua Kamar' : 'Default Payment Method (All Rooms)')
                : (isId ? 'Metode Pembayaran (Group Folio) *' : 'Payment Method (Group Folio) *');
        }

        const thPay = document.getElementById('gco-th-pay');
        if (thPay) thPay.classList.toggle('hidden', !isIndiv);

        const ptOptions = paymentTypes.map(pt =>
            `<option value="${pt.id}" ${String(pt.id) === String(defaultPt) ? 'selected' : ''}>${pt.name}</option>`
        ).join('');

        const tbody = document.getElementById('gco-rooms-tbody');
        tbody.innerHTML = currentCoData.rooms.map(rm => {
            const bal = rm.projected_balance || 0;
            const balCls = bal > 0 ? 'text-rose-600' : 'text-emerald-700';
            const payTd = isIndiv
                ? `<td class="px-2.5 py-1.5">
                       ${bal > 0.01
                           ? `<select name="room_payment_type_id[${rm.room_id}]" class="gco-room-pay w-full px-2 py-1 border border-slate-200 rounded-lg bg-white text-[11px]">${ptOptions}</select>`
                           : `<span class="text-[10px] font-bold text-emerald-600">${isId ? 'Lunas' : 'Paid'}</span>`}
                   </td>`
                : '';

            return `
                <tr>
                    <td class="px-2.5 py-1.5 font-mono font-black text-slate-800 whitespace-nowrap">
                        RM ${rm.room_number}
                        <span class="text-[9px] text-slate-400 font-normal">(${rm.room_type_code})</span>
                    </td>
                    <td class="px-2.5 py-1.5 text-slate-700">${rm.guest_names || '<span class="text-slate-400 italic">—</span>'}</td>
                    <td class="px-2.5 py-1.5 text-right font-mono font-bold whitespace-nowrap ${balCls}">${fmtRp(bal)}</td>
                    ${payTd}
                </tr>
            `;
        }).join('');
    };

    window.gcoSyncAllRoomPay = function() {
        const val = document.getElementById('gco-default-pay')?.value || '';
        document.querySelectorAll('.gco-room-pay').forEach(sel => { sel.value = val; });
    };

    window.gcoToggleSettleInputs = function() {
        const on = document.getElementById('gco-auto-settle')?.checked;
        document.getElementById('gco-pay-controls')?.classList.toggle('hidden', !on);
    };

    window.submitGroupCoForm = function() {
        document.getElementById('form-group-co').submit();
    };

    window.openIndivInvoicesModal = function(resId, groupTitle, roomItems) {
        document.getElementById('inv-modal-title').textContent = (isId ? 'Invoice Per Kamar — ' : 'Per-Room Invoices — ') + groupTitle;
        const list = document.getElementById('inv-modal-list');
        list.innerHTML = (roomItems || []).filter(r => r.room_id).map(r => `
            <a href="<?= base_url('front-office/folio/invoice') ?>/${resId}?room_id=${r.room_id}" target="_blank"
               class="flex items-center justify-between p-2.5 rounded-xl border border-slate-200 hover:border-indigo-400 hover:bg-indigo-50/50 transition-colors">
                <div>
                    <div class="font-mono font-black text-slate-800">RM ${r.room_number} <span class="text-[10px] font-normal text-slate-400">(${r.room_type_code || ''})</span></div>
                    <div class="text-[11px] text-slate-500">${r.guest_names || '—'}</div>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white font-bold text-[10px]">
                    <i class="cil-print mr-0.5"></i> Cetak
                </span>
            </a>
        `).join('');
        pmsOpenModal('modal-indiv-invoices');
    };

    // ----- Modal Pilih Kamar & Check-In Grup -----
    let currentCiData = null;

    window.openGroupCiModal = async function(resId) {
        pmsOpenModal('modal-group-ci');
        document.getElementById('gci-loading').classList.remove('hidden');
        document.getElementById('gci-body').classList.add('hidden');
        document.getElementById('gci-dup-warning').classList.add('hidden');
        document.getElementById('gci-subtitle').textContent = isId ? 'Memuat data grup...' : 'Loading group...';
        document.getElementById('form-group-ci').action = `<?= base_url('front-office/group-check-in/process') ?>/${resId}`;

        try {
            const resp = await fetch(`<?= base_url('front-office/group-check-in/preview') ?>/${resId}`);
            const data = await resp.json();
            if (data.status !== 'success') {
                pmsCloseModal('modal-group-ci');
                pmsAlert('Error', data.message || 'Gagal memuat data.', 'warning');
                return;
            }
            currentCiData = data;
            renderCiModal(data);
        } catch (err) {
            pmsCloseModal('modal-group-ci');
            pmsAlert('Error', 'Gagal mengambil data ketersediaan kamar.', 'danger');
        }
    };

    function renderCiModal(data) {
        document.getElementById('gci-subtitle').textContent =
            `${data.booking_code} • ${data.group_name} (${data.rooms.length} ${isId ? 'Kamar' : 'Rooms'}, ${data.check_in_date} → ${data.check_out_date})`;

        // 1. Render Room Available Table
        const availTbody = document.getElementById('gci-avail-tbody');
        availTbody.innerHTML = (data.availability_table || []).map(row => {
            const busyTot = (row.busy_count || 0) + (row.ooo_count || 0);
            const vrNums  = (row.vr_numbers || []).length > 0
                ? row.vr_numbers.map(n => `<span class="inline-block px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-700 font-mono text-[10px] font-bold mr-1 mb-0.5">${n}</span>`).join('')
                : '<span class="text-slate-400 italic">—</span>';
            return `
                <tr>
                    <td class="px-2.5 py-1.5 font-bold text-slate-800 whitespace-nowrap">
                        <span class="px-1.5 py-0.5 rounded bg-slate-800 text-white font-mono text-[9px] mr-1">${row.code}</span>${row.name}
                    </td>
                    <td class="px-2 py-1.5 text-center font-mono font-bold text-slate-600">${row.total_rooms}</td>
                    <td class="px-2 py-1.5 text-center"><span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono font-black">${row.vr_count}</span></td>
                    <td class="px-2 py-1.5 text-center"><span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 font-mono font-bold">${row.vc_vd_count}</span></td>
                    <td class="px-2 py-1.5 text-center font-mono text-slate-500">${busyTot}</td>
                    <td class="px-2 py-1.5 text-center font-mono font-black text-pms-primary">${row.available_count}</td>
                    <td class="px-2.5 py-1.5">${vrNums}</td>
                </tr>
            `;
        }).join('');

        // 2. Render Per-Row Room Picker Table
        const roomsTbody = document.getElementById('gci-rooms-tbody');
        roomsTbody.innerHTML = (data.rooms || []).map((rm, idx) => {
            const hasTid = parseInt(rm.room_type_id || '0', 10) > 0;
            const pool = hasTid
                ? ((data.selectable_rooms_by_type && data.selectable_rooms_by_type[rm.room_type_id]) || [])
                : (data.all_selectable_rooms || []);
            let opts = `<option value="">-- ${isId ? 'Pilih Kamar' : 'Select Room'} --</option>`;
            let hasCurrentInPool = false;
            pool.forEach(cand => {
                const isSel = rm.room_id && parseInt(cand.id, 10) === parseInt(rm.room_id, 10);
                if (isSel) hasCurrentInPool = true;
                const tTag = (!hasTid && cand.room_type_code) ? ` • ${cand.room_type_code}` : '';
                opts += `<option value="${cand.id}" data-vr="${cand.is_vr ? '1' : '0'}" ${isSel ? 'selected' : ''}>RM ${cand.room_number}${tTag} (${cand.status_code})</option>`;
            });
            if (rm.room_id && !hasCurrentInPool) {
                opts += `<option value="${rm.room_id}" selected>RM ${rm.room_number} (Assigned)</option>`;
            }
            const safeNames = (rm.guest_names || '').replace(/"/g, '&quot;');
            const typeCellHtml = hasTid
                ? `<span class="px-1.5 py-0.5 rounded bg-slate-800 text-white font-mono text-[9px] mr-1">${rm.room_type_code}</span><span class="font-bold text-slate-800">${rm.room_type_name}</span>`
                : `<span class="px-1.5 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-700 text-[10px] font-bold">${isId ? 'Pilih saat CI' : 'Pick on CI'}</span>`;

            return `
                <tr>
                    <td class="px-2.5 py-1.5 text-center text-slate-400 font-bold">${idx + 1}</td>
                    <td class="px-2.5 py-1.5 whitespace-nowrap">
                        ${typeCellHtml}
                    </td>
                    <td class="px-2.5 py-1.5">
                        <input type="text" name="guest_names[${rm.id}]" value="${safeNames}"
                               placeholder="${isId ? 'Nama penghuni kamar...' : 'Room occupant names...'}"
                               class="w-full px-2 py-1 border border-slate-200 rounded-lg bg-white text-[11px]">
                    </td>
                    <td class="px-2 py-1.5 text-center font-semibold text-slate-600 whitespace-nowrap">${rm.adults}A${rm.children > 0 ? '/' + rm.children + 'C' : ''}</td>
                    <td class="px-2.5 py-1.5">
                        <select name="room_assignments[${rm.id}]" data-type-id="${rm.room_type_id}" onchange="gciCheckDuplicates()"
                                class="gci-room-select w-full px-2 py-1.5 border border-slate-200 rounded-lg bg-white text-[11px] font-mono font-bold text-slate-800">
                            ${opts}
                        </select>
                    </td>
                </tr>
            `;
        }).join('');

        document.getElementById('gci-loading').classList.add('hidden');
        document.getElementById('gci-body').classList.remove('hidden');
        gciCheckDuplicates();
    }

    window.gciAutoFillRooms = function() {
        const selects = Array.from(document.querySelectorAll('#gci-rooms-tbody .gci-room-select'));
        const used = new Set();
        // Keep already-chosen rooms
        selects.forEach(sel => { if (sel.value) used.add(sel.value); });

        selects.forEach(sel => {
            if (sel.value) return;
            const opts = Array.from(sel.options).filter(o => o.value !== '');
            // Prefer VR first, then any available
            const pick = opts.find(o => o.dataset.vr === '1' && !used.has(o.value))
                      || opts.find(o => !used.has(o.value));
            if (pick) {
                sel.value = pick.value;
                used.add(pick.value);
            }
        });
        gciCheckDuplicates();
    };

    window.gciCheckDuplicates = function() {
        const selects = Array.from(document.querySelectorAll('#gci-rooms-tbody .gci-room-select'));
        const counts = {};
        selects.forEach(sel => {
            sel.classList.remove('border-rose-500', 'bg-rose-50');
            if (sel.value) counts[sel.value] = (counts[sel.value] || 0) + 1;
        });
        let hasDup = false;
        selects.forEach(sel => {
            if (sel.value && counts[sel.value] > 1) {
                sel.classList.add('border-rose-500', 'bg-rose-50');
                hasDup = true;
            }
        });
        const warn = document.getElementById('gci-dup-warning');
        if (warn) {
            if (hasDup) {
                warn.textContent = isId ? 'Nomor kamar tidak boleh sama antar baris! Silakan pilih kamar berbeda.' : 'Duplicate room numbers selected! Please pick distinct rooms.';
                warn.classList.remove('hidden');
            } else {
                warn.classList.add('hidden');
            }
        }
        return !hasDup;
    };

    window.submitGroupCiForm = function() {
        const selects = Array.from(document.querySelectorAll('#gci-rooms-tbody .gci-room-select'));
        const missing = selects.filter(s => !s.value);
        if (missing.length > 0) {
            missing.forEach(s => s.classList.add('border-amber-500', 'bg-amber-50'));
            pmsAlert(
                isId ? 'Pilih Kamar Terlebih Dahulu' : 'Select Rooms First',
                isId ? `Masih ada ${missing.length} baris yang belum dipilih nomor kamarnya.` : `${missing.length} row(s) still need a room number selected.`,
                'warning'
            );
            return;
        }
        if (!gciCheckDuplicates()) return;
        document.getElementById('form-group-ci').submit();
    };

    // Rooming List tab: prevent picking the same room number on multiple rows (disable & label rooms used in other rows)
    window.gciSyncRoomingDropdowns = function() {
        const selects = Array.from(document.querySelectorAll('.gci-rooming-select'));
        if (!selects.length) return;

        const usedByOther = new Map();
        selects.forEach(sel => {
            if (sel.value) usedByOther.set(sel.value, sel);
        });

        const dupTag = isId ? ' — dipakai baris lain' : ' — used on another row';
        selects.forEach(sel => {
            Array.from(sel.options).forEach(opt => {
                if (!opt.value) return;
                if (!opt.dataset.baseLabel) opt.dataset.baseLabel = opt.textContent;
                const owner = usedByOther.get(opt.value);
                const isTakenElsewhere = owner && owner !== sel;
                opt.disabled = !!isTakenElsewhere;
                opt.textContent = isTakenElsewhere ? (opt.dataset.baseLabel + dupTag) : opt.dataset.baseLabel;
            });
        });
    };

    document.addEventListener('change', (ev) => {
        if (ev.target && ev.target.classList && ev.target.classList.contains('gci-rooming-select')) {
            gciSyncRoomingDropdowns();
        }
    });
    if (document.readyState !== 'loading') {
        gciSyncRoomingDropdowns();
    } else {
        window.addEventListener('DOMContentLoaded', gciSyncRoomingDropdowns);
    }

    // Auto-open Check-In Modal if redirected with ?ci_modal={id}
    const urlParams = new URLSearchParams(window.location.search);
    const autoCiId = parseInt(urlParams.get('ci_modal') || '0', 10);
    if (autoCiId > 0) {
        window.addEventListener('DOMContentLoaded', () => openGroupCiModal(autoCiId));
        if (document.readyState !== 'loading') openGroupCiModal(autoCiId);
    }
})();
</script>
<?= $this->endSection() ?>
