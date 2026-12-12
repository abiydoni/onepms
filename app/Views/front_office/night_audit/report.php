<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-2">
    <i class="cil-description text-pms-primary"></i>
    <span><?= esc(ld('App.na_report_title')) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <button type="button" onclick="window.print()"
            class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-bold inline-flex items-center gap-1.5">
        <i class="cil-print"></i> <?= esc(ld('App.folio_print_now')) ?>
    </button>
    <a href="<?= base_url('accounting/audit') ?>"
       class="px-3.5 py-2 rounded-xl pms-gradient text-white shadow text-xs font-bold inline-flex items-center gap-1.5">
        <i class="cil-media-play"></i> <?= esc(ld('App.na_run_title')) ?>
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <!-- Filter Date & KPI Strip -->
    <form method="get" action="<?= base_url('front-office/night-audit-report') ?>"
          class="bg-white rounded-2xl shadow-sm border border-slate-200 p-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <label class="text-xs font-bold text-slate-700"><?= esc(ld('App.na_select_audit_date')) ?>:</label>
            <input type="date" name="audit_date" value="<?= esc($selected_date) ?>" onchange="this.form.submit()"
                   class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-mono font-bold">
        </div>
        <div class="text-xs text-slate-500">
            <?= esc(ld('App.na_business_date')) ?>: <strong class="font-mono text-slate-800"><?= esc($business_date) ?></strong>
        </div>
    </form>

    <?php if ($selected_log): ?>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[10px] font-black text-slate-400 uppercase"><?= esc(ld('App.na_occupancy_col')) ?></div>
                <div class="text-lg font-black text-slate-900 mt-1">
                    <?= number_format((float) $selected_log['occupancy_rate'], 1) ?>%
                    <span class="text-xs font-semibold text-slate-400">(<?= (int) $selected_log['occupied_rooms'] ?>/<?= (int) $selected_log['total_rooms'] ?>)</span>
                </div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[10px] font-black text-slate-400 uppercase"><?= esc(ld('App.na_room_rev_col')) ?></div>
                <div class="text-lg font-black text-pms-primary font-mono mt-1">Rp <?= number_format((float) $selected_log['room_revenue'], 0, ',', '.') ?></div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[10px] font-black text-slate-400 uppercase"><?= esc(ld('App.tax_and_service')) ?></div>
                <div class="text-lg font-black text-amber-600 font-mono mt-1">Rp <?= number_format((float) $selected_log['tax_posted'], 0, ',', '.') ?></div>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-4">
                <div class="text-[10px] font-black text-slate-400 uppercase"><?= esc(ld('App.na_payments_col')) ?></div>
                <div class="text-lg font-black text-emerald-600 font-mono mt-1">Rp <?= number_format((float) $selected_log['payments_journalized'], 0, ',', '.') ?></div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Daily Journal Entries Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap justify-between items-center gap-2 text-xs">
            <div class="flex items-center gap-2">
                <span class="font-black text-slate-800 uppercase tracking-wider">
                    <?= esc(ld('App.na_journal_preview')) ?>: <span class="font-mono text-pms-primary"><?= esc($selected_date) ?></span>
                </span>
                <?php if (! empty($posted_count)): ?>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">
                        <?= (int) $posted_count ?> <?= esc(ld('App.je_status_posted')) ?>
                    </span>
                <?php endif; ?>
                <?php if (! empty($draft_count)): ?>
                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]">
                        <?= (int) $draft_count ?> <?= esc(ld('App.je_status_draft')) ?>
                    </span>
                <?php endif; ?>
            </div>
            <span class="font-mono font-bold text-slate-600">
                D: Rp <?= number_format((float) $total_debit, 0, ',', '.') ?> | C: Rp <?= number_format((float) $total_credit, 0, ',', '.') ?>
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5">COA</th>
                        <th class="px-4 py-2.5">Ref</th>
                        <th class="px-4 py-2.5"><?= esc(ld('App.folio_description')) ?></th>
                        <th class="px-4 py-2.5 text-center"><?= esc(ld('App.status')) ?></th>
                        <th class="px-4 py-2.5 text-right"><?= esc(ld('App.folio_debit')) ?></th>
                        <th class="px-4 py-2.5 text-right"><?= esc(ld('App.folio_credit')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($journals)): ?>
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= esc(ld('App.na_no_journals')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($journals as $jn):
                            $isPosted    = (($jn['status'] ?? 'DRAFT') === 'POSTED');
                            $dr          = (float) ($jn['debit'] ?? 0);
                            $cr          = (float) ($jn['credit'] ?? 0);
                            $isCredit    = ($cr > 0 && $dr <= 0);
                            $pairIdx     = (int) ($jn['_pair_idx'] ?? 1);
                            $isPairFirst = ! empty($jn['_pair_first']);
                            $pairBg      = ! $isPosted ? 'bg-amber-50/40' : (($pairIdx % 2 === 0) ? 'bg-slate-50/75' : 'bg-white');
                            $pairBorder  = ($isPairFirst && $pairIdx > 1) ? 'border-t-2 border-slate-300' : '';
                        ?>
                            <tr class="<?= $pairBg ?> <?= $pairBorder ?> hover:bg-blue-50/30">
                                <td class="px-4 py-2 whitespace-nowrap <?= $isCredit ? 'pl-9' : '' ?>">
                                    <?php if ($isCredit): ?><span class="text-slate-300 mr-1">↳</span><?php endif; ?>
                                    <span class="font-mono font-bold <?= $isCredit ? 'text-slate-700' : 'text-slate-900' ?>"><?= esc($jn['coa_code'] ?? '-') ?></span>
                                    <span class="<?= $isCredit ? 'text-slate-600' : 'font-bold text-slate-800' ?> ml-1"><?= esc(\App\Models\COAModel::localizedName($jn, 'coa_')) ?></span>
                                </td>
                                <td class="px-4 py-2 whitespace-nowrap font-mono text-[11px] <?= $isPairFirst ? 'text-slate-700 font-bold' : 'text-slate-400' ?>">
                                    <?= esc(($jn['reference_type'] ?? '') . ' #' . ($jn['reference_id'] ?? '')) ?>
                                    <?php if ($isPairFirst && ! empty($jn['_pair_balanced'])): ?>
                                        <span class="ml-1 px-1 py-0.2 rounded bg-emerald-50 text-emerald-700 text-[9px] font-sans font-bold" title="DR = CR = Rp <?= number_format((float) ($jn['_pair_debit'] ?? 0), 0, ',', '.') ?>">✓</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-2 text-slate-700"><?= esc($jn['description']) ?></td>
                                <td class="px-4 py-2 text-center whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $isPosted ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>">
                                        <?= esc($isPosted ? ld('App.je_status_posted') : ld('App.je_status_draft')) ?>
                                    </span>
                                </td>
                                <td class="px-4 py-2 text-right font-mono font-bold text-slate-800 whitespace-nowrap">
                                    <?= $dr > 0 ? 'Rp ' . number_format($dr, 0, ',', '.') : '' ?>
                                </td>
                                <td class="px-4 py-2 text-right font-mono font-bold text-emerald-700 whitespace-nowrap">
                                    <?= $cr > 0 ? 'Rp ' . number_format($cr, 0, ',', '.') : '' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Night Audit Execution History -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-black text-slate-800 uppercase tracking-wider">
            <?= esc(ld('App.na_history_table')) ?>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5"><?= esc(ld('App.na_business_date')) ?></th>
                        <th class="px-4 py-2.5 text-center"><?= esc(ld('App.na_occupancy_col')) ?></th>
                        <th class="px-4 py-2.5 text-center"><?= esc(ld('App.na_posted_rooms')) ?></th>
                        <th class="px-4 py-2.5 text-right"><?= esc(ld('App.na_room_rev_col')) ?></th>
                        <th class="px-4 py-2.5 text-right"><?= esc(ld('App.tax_and_service')) ?></th>
                        <th class="px-4 py-2.5 text-right"><?= esc(ld('App.na_payments_col')) ?></th>
                        <th class="px-4 py-2.5 text-center"><?= esc(ld('App.na_journals_col')) ?></th>
                        <th class="px-4 py-2.5 text-right"><?= esc(ld('App.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="8" class="px-4 py-8 text-center text-slate-400"><?= esc(ld('App.na_no_logs')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $lg): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-2.5 font-mono font-bold text-slate-800"><?= esc($lg['business_date']) ?> &rarr; <?= esc($lg['next_business_date']) ?></td>
                                <td class="px-4 py-2.5 text-center font-bold"><?= number_format((float) $lg['occupancy_rate'], 1) ?>% (<?= (int) $lg['occupied_rooms'] ?>/<?= (int) $lg['total_rooms'] ?>)</td>
                                <td class="px-4 py-2.5 text-center font-mono"><?= (int) $lg['rooms_charged'] ?></td>
                                <td class="px-4 py-2.5 text-right font-mono font-bold">Rp <?= number_format((float) $lg['room_revenue'], 0, ',', '.') ?></td>
                                <td class="px-4 py-2.5 text-right font-mono">Rp <?= number_format((float) $lg['tax_posted'], 0, ',', '.') ?></td>
                                <td class="px-4 py-2.5 text-right font-mono text-emerald-700">Rp <?= number_format((float) $lg['payments_journalized'], 0, ',', '.') ?></td>
                                <td class="px-4 py-2.5 text-center font-mono"><?= (int) $lg['journals_created'] ?></td>
                                <td class="px-4 py-2.5 text-right">
                                    <a href="<?= base_url('front-office/night-audit-report?audit_date=' . $lg['business_date']) ?>"
                                       class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold text-[11px]">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
