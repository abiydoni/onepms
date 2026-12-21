<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-2">
    <i class="cil-task text-pms-primary"></i>
    <span><?= esc(ld('App.na_checklist_title')) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('front-office/room-charge-posting') ?>"
       class="px-3.5 py-2 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 text-xs font-bold inline-flex items-center gap-1.5">
        <i class="cil-calculator"></i> <?= esc(ld('App.na_posting_title')) ?>
    </a>
    <a href="<?= base_url('accounting/audit') ?>"
       class="px-3.5 py-2 rounded-xl pms-gradient text-white shadow text-xs font-bold inline-flex items-center gap-1.5">
        <i class="cil-media-play"></i> <?= esc(ld('App.na_run_title')) ?>
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$preAuditBackup = $pre_audit_backup ?? null;
$hasIssues = ! empty($pending_arrivals) || ! empty($due_outs) || ! empty($unassigned_in_house) || empty($preAuditBackup);
?>
<div class="space-y-4">
    <!-- Top Status Banner -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-[11px] font-bold text-slate-400 uppercase"><?= esc(ld('App.na_business_date')) ?></div>
            <div class="text-xl font-black text-slate-900 font-mono mt-0.5"><?= date('d M Y', strtotime($business_date)) ?></div>
            <?php if (! empty($already_audited)): ?>
                <div class="text-xs text-amber-700 font-semibold mt-1">
                    <i class="cil-info mr-1"></i><?= esc(ld('App.na_already_audited_notice')) ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <div class="px-4 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                <span class="text-slate-500"><?= esc(ld('App.na_inhouse_rooms')) ?>:</span>
                <strong class="ml-1 text-slate-900"><?= (int) $inhouse_room_count ?></strong>
            </div>
            <div class="px-4 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs">
                <span class="text-slate-500"><?= esc(ld('App.na_unposted_rooms')) ?>:</span>
                <strong class="ml-1 <?= $unposted_count > 0 ? 'text-amber-700' : 'text-emerald-700' ?>"><?= (int) $unposted_count ?></strong>
            </div>
            <span class="px-3.5 py-2 rounded-xl text-xs font-black <?= $hasIssues ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' ?>">
                <i class="<?= $hasIssues ? 'cil-warning' : 'cil-check-circle' ?> mr-1"></i>
                <?= esc($hasIssues ? ld('App.na_attention_badge') : ld('App.na_ready_badge')) ?>
            </span>
        </div>
    </div>

    <!-- Checklist Summary Row Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">Item Checklist</th>
                    <th class="px-4 py-3 w-36 text-center"><?= esc(ld('App.status')) ?></th>
                    <th class="px-4 py-3"><?= esc(ld('App.folio_description')) ?></th>
                    <th class="px-4 py-3 w-40 text-right"><?= esc(ld('App.actions')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <!-- 1. Pending Arrivals -->
                <tr>
                    <td class="px-4 py-3.5 font-bold text-slate-800"><?= esc(ld('App.na_chk_pending_arrivals')) ?></td>
                    <td class="px-4 py-3.5 text-center">
                        <?php if (empty($pending_arrivals)): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black">OK (0)</span>
                        <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-700 text-[10px] font-black"><?= count($pending_arrivals) ?> Pending</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3.5 text-slate-600">
                        <?php if (empty($pending_arrivals)): ?>
                            <?= esc(ld('App.na_chk_clear')) ?>
                        <?php else: ?>
                            <?php foreach ($pending_arrivals as $pa): ?>
                                <div class="font-mono text-[11px]">
                                    <a href="<?= base_url('front-office/reservation/' . $pa['id']) ?>" class="text-pms-primary font-bold hover:underline"><?= esc($pa['booking_code']) ?></a>
                                    — <?= esc(trim(($pa['first_name'] ?? '') . ' ' . ($pa['last_name'] ?? ''))) ?> (In: <?= esc($pa['check_in_date']) ?>)
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3.5 text-right">
                        <a href="<?= base_url('front-office/check-in?tab=arrival') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold text-[11px]">
                            <?= esc(ld('App.ci_tab_arrival')) ?> &rarr;
                        </a>
                    </td>
                </tr>

                <!-- 2. Due Outs -->
                <tr>
                    <td class="px-4 py-3.5 font-bold text-slate-800"><?= esc(ld('App.na_chk_due_outs')) ?></td>
                    <td class="px-4 py-3.5 text-center">
                        <?php if (empty($due_outs)): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black">OK (0)</span>
                        <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-black"><?= count($due_outs) ?> Due-Out</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3.5 text-slate-600">
                        <?php if (empty($due_outs)): ?>
                            <?= esc(ld('App.na_chk_clear')) ?>
                        <?php else: ?>
                            <?php foreach ($due_outs as $do): ?>
                                <div class="font-mono text-[11px]">
                                    <a href="<?= base_url('front-office/folio/' . $do['id']) ?>" class="text-rose-600 font-bold hover:underline"><?= esc($do['booking_code']) ?></a>
                                    — <?= esc(trim(($do['first_name'] ?? '') . ' ' . ($do['last_name'] ?? ''))) ?> (Out: <?= esc($do['check_out_date']) ?>)
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3.5 text-right">
                        <a href="<?= base_url('front-office/check-in?tab=inhouse') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold text-[11px]">
                            <?= esc(ld('App.ci_tab_inhouse')) ?> &rarr;
                        </a>
                    </td>
                </tr>

                <!-- 3. Unassigned In-House Rooms -->
                <tr>
                    <td class="px-4 py-3.5 font-bold text-slate-800"><?= esc(ld('App.na_chk_unassigned_inhouse')) ?></td>
                    <td class="px-4 py-3.5 text-center">
                        <?php if (empty($unassigned_in_house)): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black">OK (0)</span>
                        <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-black"><?= count($unassigned_in_house) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3.5 text-slate-600">
                        <?= empty($unassigned_in_house) ? esc(ld('App.na_chk_clear')) : count($unassigned_in_house) . ' room(s)' ?>
                    </td>
                    <td class="px-4 py-3.5 text-right">
                        <a href="<?= base_url('front-office/check-in?tab=assignment') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold text-[11px]">
                            <?= esc(ld('App.ci_tab_assignment')) ?> &rarr;
                        </a>
                    </td>
                </tr>

                <!-- 4. Unposted Room Charges -->
                <tr>
                    <td class="px-4 py-3.5 font-bold text-slate-800"><?= esc(ld('App.na_chk_unposted_charges')) ?></td>
                    <td class="px-4 py-3.5 text-center">
                        <?php if ($unposted_count === 0): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black">OK (0)</span>
                        <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 text-[10px] font-black"><?= (int) $unposted_count ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3.5 text-slate-600">
                        <?= $unposted_count === 0 ? esc(ld('App.na_chk_clear')) : (int) $unposted_count . ' / ' . (int) $inhouse_room_count ?>
                    </td>
                    <td class="px-4 py-3.5 text-right">
                        <a href="<?= base_url('front-office/room-charge-posting') ?>" class="px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 font-bold text-[11px]">
                            Posting &rarr;
                        </a>
                    </td>
                </tr>

                <!-- 5. Mandatory Pre-Audit Database Backup -->
                <tr>
                    <td class="px-4 py-3.5 font-bold text-slate-800"><?= esc(pms_t('Backup Database Pra-Running System (Wajib)', 'Pre-Running System Database Backup (Mandatory)')) ?></td>
                    <td class="px-4 py-3.5 text-center">
                        <?php if (! empty($preAuditBackup)): ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black"><?= esc(pms_t('OK (Siap)', 'OK (Ready)')) ?></span>
                        <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-black"><?= esc(pms_t('Belum Backup', 'No Backup')) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3.5 text-slate-600">
                        <?php if (! empty($preAuditBackup)): ?>
                            <span class="font-mono font-bold text-emerald-700"><?= esc($preAuditBackup['filename']) ?></span>
                            (<?= esc($preAuditBackup['size_kb']) ?> KB &bull; <?= esc($preAuditBackup['created_at']) ?>)
                        <?php else: ?>
                            <?= esc(pms_t('Wajib melakukan Backup Database terlebih dahulu sebelum menjalankan Running System / Night Audit.', 'You must create a Database Backup first before executing Running System / Night Audit.')) ?>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3.5 text-right">
                        <a href="<?= base_url('accounting/audit') ?>" class="px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100 font-bold text-[11px]">
                            <?= esc(pms_t('Backup & Audit', 'Backup & Audit')) ?> &rarr;
                        </a>
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
