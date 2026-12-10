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
        <a href="<?= base_url('front-office/reservation/create?group=1') ?>"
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
    <div class="relative flex-1 min-w-[220px]">
        <i class="cil-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
        <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
               placeholder="<?= esc(ld('App.search_res_placeholder')) ?>"
               class="w-full pl-8 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-pms-primary">
    </div>
    <?php if ($tab !== 'cancelled'): ?>
    <select name="status" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_statuses') ?></option>
        <option value="Reserved" <?= ($filters['status'] ?? '') === 'Reserved' ? 'selected' : '' ?>>Reserved</option>
        <option value="Checked-In" <?= ($filters['status'] ?? '') === 'Checked-In' ? 'selected' : '' ?>>Checked-In</option>
        <option value="Checked-Out" <?= ($filters['status'] ?? '') === 'Checked-Out' ? 'selected' : '' ?>>Checked-Out</option>
    </select>
    <?php endif; ?>
    <select name="source" onchange="this.form.submit()" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl">
        <option value=""><?= ld('App.all_sources') ?></option>
        <?php foreach (['Walk-in', 'Direct', 'Phone', 'WhatsApp', 'OTA', 'Corporate', 'Travel Agent', 'Website'] as $src): ?>
            <option value="<?= $src ?>" <?= ($filters['source'] ?? '') === $src ? 'selected' : '' ?>><?= $src ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" name="date_from" value="<?= esc($filters['date_from'] ?? '') ?>"
           class="px-2.5 py-2 text-xs bg-white border border-slate-200 rounded-xl" title="<?= esc(ld('App.check_in_date')) ?>">
    <button type="submit" class="px-4 py-2 bg-pms-primary text-white text-xs font-bold rounded-xl hover:opacity-90">
        <?= ld('App.search') ?>
    </button>
    <?php if (! empty($filters['q']) || ! empty($filters['status']) || ! empty($filters['source']) || ! empty($filters['date_from'])): ?>
        <a href="<?= base_url('front-office/reservation?tab=' . esc($tab)) ?>" class="px-3 py-2 bg-slate-100 text-slate-600 text-xs font-bold rounded-xl hover:bg-slate-200">
            <?= ld('App.reset') ?>
        </a>
    <?php endif; ?>
</form>

<!-- Clean Row Table -->
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                    <th class="py-2.5 px-3"><?= ld('App.booking_code') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.guest_name') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.check_in_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.check_out_col') ?></th>
                    <th class="py-2.5 px-3 text-center"><?= ld('App.stay_duration_col') ?></th>
                    <th class="py-2.5 px-3"><?= ld('App.rooms_booked') ?></th>
                    <th class="py-2.5 px-3 w-24"><?= ld('App.status') ?></th>
                    <?php if ($tab === 'cancelled'): ?>
                        <th class="py-2.5 px-3"><?= ld('App.cancel_reason') ?></th>
                    <?php else: ?>
                        <th class="py-2.5 px-3 text-right"><?= ld('App.total_and_balance') ?></th>
                    <?php endif; ?>
                    <th class="py-2.5 px-3 text-right w-32"><?= ld('App.action') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
                <?php if (empty($reservations)): ?>
                <tr>
                    <td colspan="9" class="text-center py-10 text-slate-400">
                        <i class="cil-calendar text-3xl block mb-1"></i>
                        <?= $tab === 'cancelled' ? ld('App.no_cancelled_res') : ($tab === 'group' ? ld('App.no_group_res') : ld('App.no_reservations')) ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php $todayDate = date('Y-m-d'); ?>
                <?php foreach ($reservations as $res): ?>
                <?php
                    $guestName   = trim(($res['guest_title'] ? $res['guest_title'] . '. ' : '') . ($res['first_name'] ?? '') . ' ' . ($res['last_name'] ?? ''));
                    $sClass      = $statusBadge[$res['status']] ?? 'bg-slate-100 text-slate-600';
                    $isCiToday   = ($res['status'] === 'Reserved' && $res['check_in_date'] === $todayDate);
                    $isCiOverdue = ($res['status'] === 'Reserved' && $res['check_in_date'] < $todayDate);
                    $isCoToday   = ($res['status'] === 'Checked-In' && $res['check_out_date'] === $todayDate);
                    $isCoOverdue = ($res['status'] === 'Checked-In' && $res['check_out_date'] < $todayDate);
                ?>
                <tr class="hover:bg-slate-50/70 transition-colors">
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <a href="<?= base_url('front-office/reservation/' . $res['id']) ?>" class="font-mono font-bold text-pms-primary hover:underline">
                            <?= esc($res['booking_code']) ?>
                        </a>
                        <div class="text-[10px] text-slate-400 mt-0.5 flex items-center gap-1">
                            <span><?= esc($res['source']) ?></span>
                            <?php if (! empty($res['is_group'])): ?>
                                <span class="px-1.5 py-0.2 rounded bg-indigo-50 text-indigo-700 font-bold text-[9px]">GROUP</span>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-800 flex items-center gap-1.5">
                            <span><?= esc($guestName) ?></span>
                            <?php if (! empty($res['is_blacklisted'])): ?>
                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-bold"><?= ld('App.blacklist_badge') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-[10px] text-slate-400">
                            <?= esc($res['phone'] ?: '—') ?>
                            <?php if (! empty($res['group_name'])): ?>
                                · <span class="text-indigo-600 font-semibold"><?= esc($res['group_name']) ?></span>
                            <?php endif; ?>
                            <?php if (! empty($res['company_name'])): ?>
                                · <?= esc($res['company_name']) ?>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <div class="font-semibold text-emerald-600"><?= date('d M Y', strtotime($res['check_in_date'])) ?></div>
                        <?php if ($isCiToday || $isCiOverdue): ?>
                        <div class="mt-0.5">
                            <?php if ($isCiToday): ?>
                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-black text-[9px]"><?= esc(ld('App.today_badge')) ?></span>
                            <?php elseif ($isCiOverdue): ?>
                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-black text-[9px]"><?= esc(ld('App.overdue_badge')) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <div class="font-semibold text-slate-700"><?= date('d M Y', strtotime($res['check_out_date'])) ?></div>
                        <?php if ($isCoToday || $isCoOverdue): ?>
                        <div class="mt-0.5">
                            <?php if ($isCoToday): ?>
                                <span class="px-1.5 py-0.5 rounded bg-orange-100 text-orange-800 font-black text-[9px]"><?= esc(ld('App.today_badge')) ?></span>
                            <?php elseif ($isCoOverdue): ?>
                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-black text-[9px]"><?= esc(ld('App.overdue_badge')) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                        <div class="font-bold text-slate-700"><?= (int) $res['nights'] ?> <?= esc(ld('App.days_unit')) ?></div>
                        <div class="text-[10px] text-slate-400"><?= (int) $res['adults'] ?>A<?= (int) $res['children'] > 0 ? '/' . (int) $res['children'] . 'C' : '' ?></div>
                    </td>
                    <td class="py-2.5 px-3">
                        <div class="font-bold text-slate-700">
                            <?= (int) $res['room_count'] ?> <?= ld('App.rooms_unit') ?>
                            <?php if (! empty($res['room_types_summary'])): ?>
                                <span class="text-slate-400 font-normal">(<?= esc($res['room_types_summary']) ?>)</span>
                            <?php endif; ?>
                        </div>
                        <?php if (! empty($res['room_numbers'])): ?>
                            <div class="flex flex-wrap gap-1 mt-0.5">
                                <?php foreach ($res['room_numbers'] as $rn): ?>
                                    <span class="px-1.5 py-0.5 rounded bg-slate-800 text-white font-mono text-[9px] font-bold">#<?= esc($rn) ?></span>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-[10px] text-amber-600 italic"><?= ld('App.not_assigned') ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold <?= $sClass ?>">
                            <?= esc($res['status']) ?>
                        </span>
                    </td>
                    <?php if ($tab === 'cancelled'): ?>
                    <td class="py-2.5 px-3 text-slate-500 max-w-xs">
                        <div><?= esc($res['cancel_reason'] ?: '—') ?></div>
                        <?php if (! empty($res['cancelled_at'])): ?>
                            <div class="text-[10px] text-slate-400"><?= date('d/m/Y H:i', strtotime($res['cancelled_at'])) ?></div>
                        <?php endif; ?>
                    </td>
                    <?php else: ?>
                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                        <div class="font-bold text-slate-800">Rp <?= number_format((float) $res['total_amount'], 0, ',', '.') ?></div>
                        <?php if ((float) $res['balance_amount'] > 0): ?>
                            <div class="text-[10px] text-rose-600 font-semibold">Sisa: Rp <?= number_format((float) $res['balance_amount'], 0, ',', '.') ?></div>
                        <?php else: ?>
                            <div class="text-[10px] text-emerald-600 font-semibold">Lunas</div>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                    <td class="py-2.5 px-3">
                        <div class="flex items-center justify-end gap-1">
                            <a href="<?= base_url('front-office/reservation/' . $res['id']) ?>"
                               class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 font-bold text-[11px] inline-flex items-center gap-1 transition-colors">
                                <i class="cil-magnifying-glass"></i> Detail
                            </a>
                            <?php if ($tab === 'cancelled'): ?>
                            <form method="post" action="<?= base_url('front-office/reservation/restore/' . $res['id']) ?>"
                                  onsubmit="return pmsConfirmSubmit(this, { title: '<?= esc(ld('App.confirm_restore_title'), 'js') ?>', html: '<b><?= esc($res['booking_code'], 'js') ?></b>', icon: 'question', confirmText: '<?= esc(ld('App.yes_restore'), 'js') ?>', confirmColor: '#10b981' })">
                                <?= csrf_field() ?>
                                <button type="submit" class="px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 transition-colors"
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
