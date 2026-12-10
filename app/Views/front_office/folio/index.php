<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-2">
    <i class="cil-wallet text-pms-primary"></i>
    <span><?= esc(ld('App.cashier_page_title')) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$tabDefs = [
    'inhouse' => ['label' => ld('App.cashier_tab_inhouse'), 'icon' => 'cil-money',            'badge' => $counts['inhouse'] ?? 0, 'badgeClass' => 'bg-emerald-100 text-emerald-700', 'url' => base_url('front-office/folio')],
    'out'     => ['label' => ld('App.cashier_tab_out'),     'icon' => 'cil-check-alt',        'badge' => $counts['out'] ?? 0,     'badgeClass' => 'bg-slate-200 text-slate-700',     'url' => base_url('front-office/cashier?tab=out')],
    'group'   => ['label' => ld('App.cashier_tab_group'),   'icon' => 'cil-people',           'badge' => $counts['group'] ?? 0,   'badgeClass' => 'bg-indigo-100 text-indigo-700',   'url' => base_url('front-office/cashier?tab=group')],
    'find'    => ['label' => ld('App.cashier_tab_find'),    'icon' => 'cil-magnifying-glass', 'badge' => $counts['all'] ?? 0,     'badgeClass' => 'bg-sky-100 text-sky-700',         'url' => base_url('front-office/cashier?tab=find')],
    'billing' => ['label' => ld('App.cashier_tab_billing'), 'icon' => 'cil-description',      'badge' => $counts['billing'] ?? 0, 'badgeClass' => 'bg-amber-100 text-amber-700',     'url' => base_url('front-office/cashier?tab=billing')],
];
?>

<div class="space-y-4">
    <!-- Tab Navigation Bar -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-1.5 flex flex-wrap items-center gap-1">
        <?php foreach ($tabDefs as $tKey => $tCfg): ?>
            <?php $isActive = ($tab === $tKey); ?>
            <a href="<?= $tCfg['url'] ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center gap-2 transition-all <?= $isActive ? 'pms-gradient text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                <i class="<?= $tCfg['icon'] ?>"></i>
                <span><?= esc($tCfg['label']) ?></span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black <?= $isActive ? 'bg-white/20 text-white' : $tCfg['badgeClass'] ?>">
                    <?= (int) $tCfg['badge'] ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (in_array($tab, ['inhouse', 'out', 'group', 'find'], true)): ?>
        <!-- Search & Filter Bar -->
        <form method="get" action="<?= base_url('front-office/cashier') ?>"
              class="bg-white rounded-2xl shadow-sm border border-slate-200 p-3 flex flex-wrap items-center gap-3">
            <input type="hidden" name="tab" value="<?= esc($tab) ?>">
            <div class="relative flex-1 min-w-[220px]">
                <i class="cil-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
                       placeholder="<?= esc(ld('App.cashier_search_placeholder')) ?>"
                       class="w-full pl-9 pr-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-none focus:ring-2 focus:ring-pms-primary/20">
            </div>

            <?php if ($tab === 'find'): ?>
                <select name="status" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700">
                    <option value=""><?= esc(ld('App.cashier_all_statuses')) ?></option>
                    <?php foreach (['Reserved', 'Checked-In', 'Checked-Out', 'Cancelled', 'No-Show'] as $st): ?>
                        <option value="<?= $st ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold hover:bg-slate-900">
                <i class="cil-filter mr-1"></i> <?= esc(ld('App.search')) ?>
            </button>
            <?php if (($filters['q'] ?? '') !== '' || ($filters['status'] ?? '') !== ''): ?>
                <a href="<?= base_url('front-office/cashier?tab=' . $tab) ?>"
                   class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200">
                    <?= esc(ld('App.reset')) ?>
                </a>
            <?php endif; ?>
        </form>

        <!-- Folios Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr class="text-[10px] font-black text-slate-500 uppercase tracking-wider">
                            <th class="px-4 py-3"><?= esc(ld('App.booking_code')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.guest_name')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.assigned_room')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.check_in_col')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.check_out_col')) ?></th>
                            <th class="px-4 py-3 text-center"><?= esc(ld('App.status')) ?></th>
                            <th class="px-4 py-3 text-right"><?= esc(ld('App.folio_posted_charges')) ?></th>
                            <th class="px-4 py-3 text-right"><?= esc(ld('App.paid_amount')) ?></th>
                            <th class="px-4 py-3 text-right"><?= esc(ld('App.balance_amount')) ?></th>
                            <th class="px-4 py-3 text-right"><?= esc(ld('App.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <?php if (empty($folios)): ?>
                            <tr>
                                <td colspan="10" class="px-4 py-10 text-center text-slate-400"><?= esc(ld('App.cashier_empty_folios')) ?></td>
                            </tr>
                        <?php else: ?>
                            <?php $todayDate = date('Y-m-d'); ?>
                            <?php foreach ($folios as $f): ?>
                                <?php
                                $stBadge = match ($f['status'] ?? '') {
                                    'Checked-In'  => 'bg-emerald-100 text-emerald-700',
                                    'Checked-Out' => 'bg-slate-200 text-slate-700',
                                    'Reserved'    => 'bg-amber-100 text-amber-700',
                                    'Cancelled'   => 'bg-rose-100 text-rose-700',
                                    default       => 'bg-slate-100 text-slate-600',
                                };
                                $bal         = (float) ($f['live_balance'] ?? 0);
                                $isCiToday   = (($f['status'] ?? '') === 'Reserved' && ($f['check_in_date'] ?? '') === $todayDate);
                                $isCiOverdue = (($f['status'] ?? '') === 'Reserved' && ($f['check_in_date'] ?? '') < $todayDate);
                                $isCoToday   = (($f['status'] ?? '') === 'Checked-In' && ($f['check_out_date'] ?? '') === $todayDate);
                                $isCoOverdue = (($f['status'] ?? '') === 'Checked-In' && ($f['check_out_date'] ?? '') < $todayDate);
                                ?>
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <a href="<?= base_url('front-office/folio/' . $f['id']) ?>"
                                           class="font-mono font-black text-pms-primary hover:underline">
                                            <?= esc($f['booking_code']) ?>
                                        </a>
                                        <?php if ((int) ($f['is_group'] ?? 0) === 1): ?>
                                            <div class="mt-0.5"><span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[9px] font-black">GROUP</span></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-800">
                                            <?= esc(trim(($f['first_name'] ?? '') . ' ' . ($f['last_name'] ?? ''))) ?>
                                        </div>
                                        <?php if (! empty($f['group_name'])): ?>
                                            <div class="text-[11px] text-indigo-600 font-semibold"><?= esc($f['group_name']) ?></div>
                                        <?php elseif (! empty($f['company_name'])): ?>
                                            <div class="text-[11px] text-slate-400"><?= esc($f['company_name']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="font-bold text-slate-800"><?= esc($f['room_numbers'] ?: '-') ?></div>
                                        <div class="text-[10px] text-slate-400"><?= esc($f['room_type_codes'] ?: '-') ?> (<?= (int) $f['room_count'] ?>)</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap font-medium">
                                        <div class="text-emerald-700 font-semibold"><?= date('d M Y', strtotime($f['check_in_date'])) ?></div>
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
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-600 font-medium">
                                        <div><?= date('d M Y', strtotime($f['check_out_date'])) ?></div>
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
                                    <td class="px-4 py-3 text-center whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $stBadge ?>">
                                            <?= esc($f['status']) ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap font-mono font-bold text-slate-700">
                                        Rp <?= number_format((float) ($f['folio_debits'] > 0 ? $f['folio_debits'] : $f['total_amount']), 0, ',', '.') ?>
                                        <?php if ((float) $f['folio_debits'] <= 0): ?>
                                            <div class="text-[9px] text-amber-600 font-sans">Est.</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap font-mono font-bold text-emerald-600">
                                        Rp <?= number_format((float) $f['folio_credits'], 0, ',', '.') ?>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap font-mono font-black <?= $bal > 0 ? 'text-rose-600' : 'text-emerald-600' ?>">
                                        Rp <?= number_format($bal, 0, ',', '.') ?>
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="<?= base_url('front-office/folio/' . $f['id']) ?>"
                                               class="px-3 py-1.5 rounded-lg pms-gradient text-white text-[11px] font-bold inline-flex items-center gap-1 shadow-sm hover:opacity-95">
                                                <i class="cil-wallet"></i> <?= esc(ld('App.cashier_open_folio')) ?>
                                            </a>
                                            <a href="<?= base_url('front-office/folio/invoice/' . $f['id']) ?>" target="_blank"
                                               class="p-1.5 rounded-lg bg-slate-100 text-slate-600 hover:bg-slate-200 text-xs"
                                               title="<?= esc(ld('App.cashier_print_invoice')) ?>">
                                                <i class="cil-print"></i>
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

    <?php elseif ($tab === 'billing'): ?>
        <!-- Billing Details Summary Bar -->
        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider"><?= esc(ld('App.cashier_tx_count')) ?></div>
                <div class="text-lg font-black text-slate-800 mt-1"><?= (int) ($billing_summary['count'] ?? 0) ?></div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider"><?= esc(ld('App.cashier_total_debit')) ?></div>
                <div class="text-lg font-black text-rose-600 font-mono mt-1">Rp <?= number_format((float) ($billing_summary['total_debit'] ?? 0), 0, ',', '.') ?></div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider"><?= esc(ld('App.cashier_total_credit')) ?></div>
                <div class="text-lg font-black text-emerald-600 font-mono mt-1">Rp <?= number_format((float) ($billing_summary['total_credit'] ?? 0), 0, ',', '.') ?></div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[10px] font-black text-slate-400 uppercase tracking-wider"><?= esc(ld('App.cashier_net_balance')) ?></div>
                <div class="text-lg font-black text-slate-900 font-mono mt-1">Rp <?= number_format((float) ($billing_summary['net'] ?? 0), 0, ',', '.') ?></div>
            </div>
        </div>

        <!-- Billing Filter Bar -->
        <form method="get" action="<?= base_url('front-office/cashier') ?>"
              class="bg-white rounded-2xl shadow-sm border border-slate-200 p-3 flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="tab" value="billing">
            <input type="text" name="q" value="<?= esc($filters['q'] ?? '') ?>"
                   placeholder="<?= esc(ld('App.cashier_billing_search')) ?>"
                   class="flex-1 min-w-[180px] px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            <input type="date" name="date_from" value="<?= esc($filters['date_from'] ?? '') ?>"
                   class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            <input type="date" name="date_to" value="<?= esc($filters['date_to'] ?? '') ?>"
                   class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs">
            <select name="tx_type" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                <option value=""><?= esc(ld('App.cashier_all_tx_types')) ?></option>
                <option value="DEBIT" <?= ($filters['tx_type'] ?? '') === 'DEBIT' ? 'selected' : '' ?>><?= esc(ld('App.folio_debit')) ?></option>
                <option value="CREDIT" <?= ($filters['tx_type'] ?? '') === 'CREDIT' ? 'selected' : '' ?>><?= esc(ld('App.folio_credit')) ?></option>
            </select>
            <select name="payment_type_id" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold">
                <option value="0"><?= esc(ld('App.cashier_all_methods')) ?></option>
                <?php foreach ($payment_types as $pt): ?>
                    <option value="<?= (int) $pt['id'] ?>" <?= (int) ($filters['payment_type_id'] ?? 0) === (int) $pt['id'] ? 'selected' : '' ?>>
                        <?= esc($pt['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold hover:bg-slate-900">
                <i class="cil-filter mr-1"></i> <?= esc(ld('App.search')) ?>
            </button>
            <a href="<?= base_url('front-office/cashier?tab=billing') ?>"
               class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-bold hover:bg-slate-200">
                <?= esc(ld('App.reset')) ?>
            </a>
        </form>

        <!-- Billing Details Table -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 border-b border-slate-200">
                        <tr class="text-[10px] font-black text-slate-500 uppercase tracking-wider">
                            <th class="px-4 py-3"><?= esc(ld('App.date')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.booking_code')) ?> / <?= esc(ld('App.guest_name')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.room_short')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.folio_tx_type')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.folio_description')) ?></th>
                            <th class="px-4 py-3 text-right"><?= esc(ld('App.folio_debit')) ?></th>
                            <th class="px-4 py-3 text-right"><?= esc(ld('App.folio_credit')) ?></th>
                            <th class="px-4 py-3"><?= esc(ld('App.folio_posted_by')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        <?php if (empty($billing_rows)): ?>
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-slate-400"><?= esc(ld('App.cashier_empty_billing')) ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($billing_rows as $br): ?>
                                <?php $isCredit = ($br['debit_credit'] ?? 'DEBIT') === 'CREDIT'; ?>
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="px-4 py-2.5 whitespace-nowrap text-slate-500 font-mono text-[11px]">
                                        <?= date('d/m/Y H:i', strtotime($br['created_at'])) ?>
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        <a href="<?= base_url('front-office/folio/' . $br['reservation_id']) ?>"
                                           class="font-mono font-bold text-pms-primary hover:underline">
                                            <?= esc($br['booking_code'] ?? '-') ?>
                                        </a>
                                        <div class="text-[11px] text-slate-600"><?= esc(trim(($br['first_name'] ?? '') . ' ' . ($br['last_name'] ?? ''))) ?></div>
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap font-bold text-slate-700">
                                        <?= ! empty($br['room_number']) ? 'RM ' . esc($br['room_number']) : 'Master' ?>
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $isCredit ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' ?>">
                                            <?= esc($br['type_name'] ?? '-') ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <div class="font-medium text-slate-800"><?= esc($br['description']) ?></div>
                                        <?php if (! empty($br['payment_method_name'])): ?>
                                            <div class="text-[10px] text-emerald-600 font-semibold">
                                                <?= esc($br['payment_method_name']) ?>
                                                <?= ! empty($br['ref_number']) ? ' • Ref: ' . esc($br['ref_number']) : '' ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-2.5 text-right whitespace-nowrap font-mono font-bold text-rose-600">
                                        <?= ! $isCredit ? 'Rp ' . number_format((float) $br['total_amount'], 0, ',', '.') : '' ?>
                                    </td>
                                    <td class="px-4 py-2.5 text-right whitespace-nowrap font-mono font-bold text-emerald-600">
                                        <?= $isCredit ? 'Rp ' . number_format((float) $br['total_amount'], 0, ',', '.') : '' ?>
                                    </td>
                                    <td class="px-4 py-2.5 whitespace-nowrap text-slate-500 text-[11px]">
                                        <?= esc($br['posted_by'] ?: '-') ?>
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
