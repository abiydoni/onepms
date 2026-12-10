<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-2">
    <i class="cil-people text-pms-primary"></i>
    <span><?= esc(ld('App.gci_page_title')) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= base_url('front-office/reservation/create?group=1') ?>"
   class="px-3.5 py-2 rounded-xl text-xs font-bold pms-gradient text-white shadow hover:opacity-95 inline-flex items-center gap-1.5">
    <i class="cil-plus"></i> <?= esc(ld('App.new_group_booking')) ?>
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$tabs = [
    'arrival'  => ['label' => ld('App.gci_tab_arrival'),  'icon' => 'cil-people',         'url' => base_url('front-office/group-arrival'),      'badge' => $counts['arrival'] ?? 0, 'bCls' => 'bg-amber-100 text-amber-700'],
    'rooming'  => ['label' => ld('App.gci_tab_rooming'),  'icon' => 'cil-list',           'url' => base_url('front-office/group-rooming-list'), 'badge' => $counts['all_grp'] ?? 0, 'bCls' => 'bg-indigo-100 text-indigo-700'],
    'checkin'  => ['label' => ld('App.gci_tab_checkin'),  'icon' => 'cil-user-follow',    'url' => base_url('front-office/group-check-in'),     'badge' => $counts['arrival'] ?? 0, 'bCls' => 'bg-emerald-100 text-emerald-700'],
    'checkout' => ['label' => ld('App.gci_tab_checkout'), 'icon' => 'cil-account-logout', 'url' => base_url('front-office/group-check-out'),    'badge' => $counts['inhouse'] ?? 0, 'bCls' => 'bg-rose-100 text-rose-700'],
];
?>
<div class="space-y-4">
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
                            <?php $idx = 1; foreach ($rooming_rows as $rm): ?>
                                <?php $vrList = $avail_vr[(int) $rm['room_type_id']] ?? []; ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-3 py-2.5 text-slate-400 font-bold"><?= $idx++ ?></td>
                                    <td class="px-3 py-2.5">
                                        <div class="font-bold text-slate-800"><?= esc($rm['room_type_name'] ?? '-') ?></div>
                                        <div class="text-[10px] font-mono text-slate-400"><?= esc($rm['room_rate_code'] ?? '-') ?></div>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <?php if ($selected_group['status'] === 'Reserved'): ?>
                                            <select name="items[<?= (int) $rm['id'] ?>][room_id]"
                                                    class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold">
                                                <option value=""><?= esc(! empty($vrList) || ! empty($rm['room_id']) ? ld('App.select_available_room') : ld('App.no_avail_room_type')) ?></option>
                                                <?php if (! empty($rm['room_id']) && ! empty($rm['room_number'])): ?>
                                                    <option value="<?= (int) $rm['room_id'] ?>" selected>#<?= esc($rm['room_number']) ?> (Assigned)</option>
                                                <?php endif; ?>
                                                <?php foreach ($vrList as $vr): ?>
                                                    <?php if ((int) $vr['id'] === (int) ($rm['room_id'] ?? 0)) continue; ?>
                                                    <option value="<?= (int) $vr['id'] ?>">#<?= esc($vr['room_number']) ?> (VR)</option>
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

        <!-- Group Row Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-4 py-3"><?= esc(ld('App.booking_code')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.group_name')) ?> / PIC</th>
                            <th class="px-4 py-3"><?= esc(ld('App.check_in_col')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.check_out_col')) ?></th>
                            <th class="px-4 py-3 text-center"><?= esc(ld('App.stay_duration_col')) ?></th>
                            <th class="px-4 py-3 text-center"><?= esc(ld('App.gci_rooms_assigned_col')) ?></th>
                            <th class="px-4 py-3 text-center"><?= esc(ld('App.pax_col')) ?></th>
                            <th class="px-4 py-3 text-right"><?= esc(ld('App.total_and_balance')) ?></th>
                            <th class="px-4 py-3 text-right"><?= esc(ld('App.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($groups)): ?>
                            <tr>
                                <td colspan="9" class="px-4 py-10 text-center text-slate-400"><?= esc(ld('App.gci_empty_groups')) ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($groups as $g): ?>
                                <?php
                                $allReady    = ((int) $g['room_count'] > 0 && (int) $g['assigned_count'] >= (int) $g['room_count']);
                                $bal         = (float) ($g['live_balance'] ?? 0);
                                $isCiToday   = ($g['status'] === 'Reserved' && $g['check_in_date'] === $today);
                                $isCiOverdue = ($g['status'] === 'Reserved' && $g['check_in_date'] < $today);
                                $isCoToday   = ($g['status'] === 'Checked-In' && $g['check_out_date'] === $today);
                                $isCoOverdue = ($g['status'] === 'Checked-In' && $g['check_out_date'] < $today);
                                ?>
                                <tr class="hover:bg-slate-50/80">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <a href="<?= base_url('front-office/reservation/' . $g['id']) ?>"
                                           class="font-mono font-black text-pms-primary hover:underline">
                                            <?= esc($g['booking_code']) ?>
                                        </a>
                                        <div class="text-[10px] text-slate-400"><?= esc($g['room_type_codes'] ?: '-') ?></div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-indigo-700"><?= esc($g['group_name'] ?: '-') ?></div>
                                        <div class="text-[11px] text-slate-600">
                                            PIC: <?= esc(trim(($g['first_name'] ?? '') . ' ' . ($g['last_name'] ?? ''))) ?>
                                            <?= ! empty($g['company_name']) ? ' • ' . esc($g['company_name']) : '' ?>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap font-semibold">
                                        <div class="text-emerald-700"><?= date('d M Y', strtotime($g['check_in_date'])) ?></div>
                                        <?php if ($isCiToday || $isCiOverdue): ?>
                                        <div class="mt-0.5">
                                            <?php if ($isCiToday): ?>
                                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-black"><?= esc(ld('App.today_badge')) ?></span>
                                            <?php elseif ($isCiOverdue): ?>
                                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-black"><?= esc(ld('App.overdue_badge')) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap font-semibold text-slate-700">
                                        <div><?= date('d M Y', strtotime($g['check_out_date'])) ?></div>
                                        <?php if ($isCoToday || $isCoOverdue): ?>
                                        <div class="mt-0.5">
                                            <?php if ($isCoToday): ?>
                                                <span class="px-1.5 py-0.5 rounded bg-orange-100 text-orange-800 text-[9px] font-black"><?= esc(ld('App.today_badge')) ?></span>
                                            <?php elseif ($isCoOverdue): ?>
                                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-black"><?= esc(ld('App.overdue_badge')) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap font-bold text-slate-700">
                                        <?= (int) $g['nights'] ?> <?= esc(ld('App.days_unit')) ?>
                                    </td>
                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black <?= $allReady ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>">
                                            <?= (int) $g['assigned_count'] ?> / <?= (int) $g['room_count'] ?>
                                        </span>
                                        <?php if (! empty($g['room_numbers'])): ?>
                                            <div class="text-[10px] font-mono text-slate-500 mt-0.5"><?= esc($g['room_numbers']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-center font-semibold text-slate-700">
                                        <?= (int) $g['adults'] ?>A / <?= (int) $g['children'] ?>C
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap font-mono">
                                        <div class="font-bold text-slate-800">Rp <?= number_format((float) $g['total_amount'], 0, ',', '.') ?></div>
                                        <div class="text-[10px] font-bold <?= $bal > 0 ? 'text-rose-600' : ($bal < 0 ? 'text-emerald-600' : 'text-slate-400') ?>">
                                            <?php if ($bal > 0): ?>
                                                Bal: +Rp <?= number_format($bal, 0, ',', '.') ?>
                                            <?php elseif ($bal < 0): ?>
                                                Bal: -Rp <?= number_format(abs($bal), 0, ',', '.') ?>
                                            <?php elseif (! empty($g['can_checkout'])): ?>
                                                <?= esc(ld('App.ci_settled')) ?>
                                            <?php else: ?>
                                                Unposted
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="<?= base_url('front-office/group-rooming-list?reservation_id=' . $g['id']) ?>"
                                               class="px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 text-[11px] font-bold">
                                                <i class="cil-list mr-0.5"></i> Rooming
                                            </a>

                                            <?php if ($g['status'] === 'Reserved'): ?>
                                                <?php if ($allReady): ?>
                                                    <form method="post" action="<?= base_url('front-office/group-check-in/process/' . $g['id']) ?>" class="inline">
                                                        <?= csrf_field() ?>
                                                        <button type="button"
                                                                onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.confirm_checkin_title'), 'js') ?>', '<?= esc(ld('App.gci_confirm_checkin'), 'js') ?>', '<?= esc(ld('App.yes_checkin'), 'js') ?>')"
                                                                class="px-2.5 py-1.5 rounded-lg bg-emerald-600 text-white hover:bg-emerald-700 text-[11px] font-bold shadow-sm">
                                                            <i class="cil-door mr-0.5"></i> Check-In
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            <?php elseif ($g['status'] === 'Checked-In'): ?>
                                                <a href="<?= base_url('front-office/folio/' . $g['id']) ?>"
                                                   class="px-2.5 py-1.5 rounded-lg bg-pms-primary/10 text-pms-primary hover:bg-pms-primary hover:text-white text-[11px] font-bold">
                                                    <i class="cil-wallet mr-0.5"></i> Folio
                                                </a>
                                                <?php if (! empty($g['can_checkout'])): ?>
                                                    <form method="post" action="<?= base_url('front-office/group-check-out/process/' . $g['id']) ?>" class="inline">
                                                        <?= csrf_field() ?>
                                                        <button type="button"
                                                                onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.confirm_checkout_title'), 'js') ?>', '<?= esc(ld('App.gci_confirm_checkout'), 'js') ?>', '<?= esc(ld('App.yes_checkout'), 'js') ?>', true)"
                                                                class="px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-100 text-[11px] font-bold">
                                                            <i class="cil-account-logout mr-0.5"></i> Check-Out
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <button type="button" disabled
                                                            title="<?= esc(ld('App.co_blocked_folio_hint')) ?>"
                                                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-400 border border-slate-200 text-[11px] font-bold cursor-not-allowed">
                                                        <i class="cil-lock-locked mr-0.5"></i> Check-Out
                                                    </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <a href="<?= base_url('front-office/folio/' . $g['id']) ?>"
                                                   class="px-2.5 py-1.5 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold">Folio</a>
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
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
