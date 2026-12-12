<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-2">
    <i class="cil-calculator text-pms-primary"></i>
    <span><?= esc(ld('App.na_posting_title')) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('front-office/audit-checklist') ?>"
       class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold">
        <?= esc(ld('App.na_checklist_title')) ?>
    </a>
    <a href="<?= base_url('accounting/audit') ?>"
       class="px-3.5 py-2 rounded-xl pms-gradient text-white shadow text-xs font-bold inline-flex items-center gap-1.5">
        <i class="cil-media-play"></i> <?= esc(ld('App.na_run_title')) ?>
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <!-- Summary Strip -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-[10px] font-black text-slate-400 uppercase"><?= esc(ld('App.na_business_date')) ?></div>
            <div class="text-base font-black text-slate-900 font-mono mt-1"><?= date('d M Y', strtotime($business_date)) ?></div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-[10px] font-black text-slate-400 uppercase"><?= esc(ld('App.na_inhouse_rooms')) ?></div>
            <div class="text-base font-black text-slate-900 mt-1"><?= (int) ($summary['total_rooms'] ?? 0) ?></div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-[10px] font-black text-emerald-600 uppercase"><?= esc(ld('App.na_posted_rooms')) ?> / <?= esc(ld('App.na_unposted_rooms')) ?></div>
            <div class="text-base font-black text-slate-900 mt-1">
                <span class="text-emerald-600"><?= (int) ($summary['posted_count'] ?? 0) ?></span>
                <span class="text-slate-300 mx-1">/</span>
                <span class="text-amber-600"><?= (int) ($summary['unposted_count'] ?? 0) ?></span>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <div class="text-[10px] font-black text-rose-500 uppercase"><?= esc(ld('App.na_pending_amount')) ?></div>
            <div class="text-base font-black text-rose-600 font-mono mt-1">Rp <?= number_format((float) ($summary['pending_total'] ?? 0), 0, ',', '.') ?></div>
        </div>
    </div>

    <!-- Batch Posting Form & Row Table -->
    <form method="post" action="<?= base_url('front-office/room-charge-posting/post') ?>" id="form-na-posting"
          class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <?= csrf_field() ?>

        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer">
                <input type="checkbox" id="na-check-all" checked onchange="naToggleAllPosting(this.checked)" class="rounded border-slate-300">
                <span><?= esc(ld('App.na_inhouse_rooms')) ?></span>
            </label>
            <?php if ((int) ($summary['unposted_count'] ?? 0) > 0): ?>
                <button type="button"
                        onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.na_post_confirm_title'), 'js') ?>', '<?= esc(ld('App.na_post_confirm_text'), 'js') ?>', '<?= esc(ld('App.na_post_selected_btn'), 'js') ?>')"
                        class="px-4 py-2 rounded-xl pms-gradient text-white text-xs font-bold shadow inline-flex items-center gap-1.5">
                    <i class="cil-check-circle"></i> <?= esc(ld('App.na_post_selected_btn')) ?>
                </button>
            <?php endif; ?>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5 w-10"></th>
                        <th class="px-4 py-2.5"><?= esc(ld('App.room_short')) ?></th>
                        <th class="px-4 py-2.5"><?= esc(ld('App.booking_code')) ?> / <?= esc(ld('App.guest_name')) ?></th>
                        <th class="px-4 py-2.5 text-center">Check-In / Check-Out</th>
                        <th class="px-4 py-2.5"><?= esc(ld('App.select_room_rate')) ?></th>
                        <th class="px-4 py-2.5 text-right"><?= esc(ld('App.na_nightly_rate')) ?></th>
                        <th class="px-4 py-2.5 text-right"><?= esc(ld('App.tax_and_service')) ?></th>
                        <th class="px-4 py-2.5 text-right"><?= esc(ld('App.grand_total')) ?></th>
                        <th class="px-4 py-2.5 text-center"><?= esc(ld('App.status')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-slate-400"><?= esc(ld('App.ci_empty_inhouse')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($items as $it): ?>
                            <?php
                            $ciStr    = ! empty($it['check_in_date']) ? date('d M y', strtotime($it['check_in_date'])) : '-';
                            $coStr    = ! empty($it['check_out_date']) ? date('d M y', strtotime($it['check_out_date'])) : '-';
                            $isDueOut = ! empty($it['is_due_out']);
                            ?>
                            <tr class="<?= $isDueOut ? 'bg-rose-50/40 hover:bg-rose-50/70' : 'hover:bg-slate-50/70' ?>">
                                <td class="px-4 py-2.5 text-center">
                                    <?php if (! $it['is_posted']): ?>
                                        <input type="checkbox" name="rr_ids[]" value="<?= (int) $it['rr_id'] ?>" checked class="na-rr-cb rounded border-slate-300">
                                    <?php else: ?>
                                        <i class="cil-check-alt text-emerald-600 font-bold"></i>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <div class="font-black text-slate-800"><?= esc($it['room_number'] ?: '-') ?></div>
                                    <div class="text-[10px] text-slate-400"><?= esc($it['room_type_code'] ?: '-') ?></div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="flex items-center gap-1.5">
                                        <a href="<?= base_url('front-office/folio/' . $it['reservation_id']) ?>" class="font-mono font-bold text-pms-primary hover:underline">
                                            <?= esc($it['booking_code']) ?>
                                        </a>
                                        <?php if ($isDueOut): ?>
                                            <span class="px-1.5 py-0.2 rounded bg-rose-100 text-rose-700 text-[9px] font-black uppercase">Due-Out</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="font-semibold text-slate-700"><?= esc($it['guest_name']) ?></div>
                                </td>
                                <td class="px-4 py-2.5 text-center font-mono text-[11px] whitespace-nowrap">
                                    <div class="text-slate-600">CI: <strong class="text-slate-800"><?= esc($ciStr) ?></strong></div>
                                    <div class="<?= $isDueOut ? 'text-rose-700 font-black' : 'text-slate-500' ?>">CO: <strong><?= esc($coStr) ?></strong></div>
                                </td>
                                <td class="px-4 py-2.5 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($it['room_rate_code']) ?></span>
                                    <span class="text-[10px] text-slate-400 ml-1"><?= $it['is_tax_inclusive'] ? 'Nett' : '++' ?></span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono text-slate-700">
                                    Rp <?= number_format((float) $it['nightly_base'], 0, ',', '.') ?>
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono text-slate-500">
                                    <?= (float) $it['tax_amount'] > 0 ? 'Rp ' . number_format((float) $it['tax_amount'], 0, ',', '.') : '—' ?>
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono font-black text-slate-900">
                                    Rp <?= number_format((float) $it['line_total'], 0, ',', '.') ?>
                                </td>
                                <td class="px-4 py-2.5 text-center whitespace-nowrap">
                                    <?php if ($it['is_posted']): ?>
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-black"><?= esc(ld('App.na_posted_badge')) ?></span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 text-[10px] font-black"><?= esc(ld('App.na_unposted_badge')) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
window.naToggleAllPosting = function(checked) {
    document.querySelectorAll('.na-rr-cb').forEach(function(cb) {
        cb.checked = !!checked;
    });
};
</script>
<?= $this->endSection() ?>
