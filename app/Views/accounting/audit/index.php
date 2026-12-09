<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
<div class="flex items-center gap-2">
    <i class="cil-media-play text-pms-primary"></i>
    <span><?= esc(ld('App.na_run_title')) ?></span>
</div>
<?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<div class="flex items-center gap-2">
    <a href="<?= base_url('front-office/audit-checklist') ?>"
       class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-bold">
        <?= esc(ld('App.na_checklist_title')) ?>
    </a>
    <a href="<?= base_url('front-office/night-audit-report') ?>"
       class="px-3.5 py-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 text-xs font-bold">
        <?= esc(ld('App.na_report_title')) ?>
    </a>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <!-- Left Column: Audit Execution Control -->
    <div class="lg:col-span-1">
        <form method="post" action="<?= base_url('accounting/audit/run') ?>" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 space-y-4 text-xs">
            <?= csrf_field() ?>
            <h3 class="font-black text-slate-800 text-sm border-b border-slate-100 pb-2.5 flex items-center gap-2">
                <i class="cil-clock text-pms-primary"></i> <?= esc(ld('App.na_run_title')) ?>
            </h3>

            <div class="space-y-2.5">
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <span class="text-slate-500"><?= esc(ld('App.na_business_date')) ?></span>
                    <strong class="font-mono text-slate-900"><?= date('d M Y', strtotime($auditDate)) ?></strong>
                </div>
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <span class="text-slate-500"><?= esc(ld('App.na_next_business_date')) ?></span>
                    <strong class="font-mono text-emerald-700"><?= date('d M Y', strtotime($nextDate)) ?></strong>
                </div>
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <span class="text-slate-500"><?= esc(ld('App.na_inhouse_rooms')) ?></span>
                    <strong class="text-slate-900"><?= count($postingItems) ?></strong>
                </div>
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <span class="text-slate-500"><?= esc(ld('App.na_unposted_rooms')) ?></span>
                    <strong class="text-amber-700"><?= (int) $unpostedCount ?></strong>
                </div>
                <div class="flex justify-between py-2">
                    <span class="text-slate-500"><?= esc(ld('App.na_pending_amount')) ?></span>
                    <strong class="font-mono text-pms-primary">Rp <?= number_format((float) $estRevenue, 0, ',', '.') ?></strong>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-600 mb-1"><?= esc(ld('App.na_notes_optional')) ?></label>
                <textarea name="notes" rows="2" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs"></textarea>
            </div>

            <button type="button"
                    onclick="pmsConfirmSubmit(this.form, '<?= esc(ld('App.na_run_confirm_title'), 'js') ?>', '<?= esc(ld('App.na_run_confirm_text'), 'js') ?>', '<?= esc(ld('App.na_yes_run'), 'js') ?>')"
                    class="w-full py-3 rounded-xl pms-gradient text-white font-black text-xs shadow-lg hover:opacity-95 flex items-center justify-center gap-2">
                <i class="cil-media-play"></i> <?= esc(ld('App.na_run_btn')) ?>
            </button>
        </form>
    </div>

    <!-- Right 2 Columns: In-House Rooms Preview Row Table -->
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden h-fit">
        <div class="px-4 py-3 bg-slate-50 border-b border-slate-200 text-xs font-black text-slate-800 uppercase tracking-wider">
            <?= esc(ld('App.na_inhouse_rooms')) ?> (<?= esc($auditDate) ?>)
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-black text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-2.5"><?= esc(ld('App.room_short')) ?></th>
                        <th class="px-4 py-2.5"><?= esc(ld('App.booking_code')) ?> / <?= esc(ld('App.guest_name')) ?></th>
                        <th class="px-4 py-2.5"><?= esc(ld('App.select_room_rate')) ?></th>
                        <th class="px-4 py-2.5 text-right"><?= esc(ld('App.grand_total')) ?></th>
                        <th class="px-4 py-2.5 text-center"><?= esc(ld('App.status')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($postingItems)): ?>
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-slate-400"><?= esc(ld('App.ci_empty_inhouse')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($postingItems as $it): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-2.5 font-black text-slate-800"><?= esc($it['room_number'] ?: '-') ?></td>
                                <td class="px-4 py-2.5">
                                    <div class="font-mono font-bold text-pms-primary"><?= esc($it['booking_code']) ?></div>
                                    <div class="text-slate-700 font-semibold"><?= esc($it['guest_name']) ?></div>
                                </td>
                                <td class="px-4 py-2.5 font-mono text-[11px] text-slate-600">
                                    <?= esc($it['room_rate_code']) ?> (<?= $it['is_tax_inclusive'] ? 'Nett' : '++' ?>)
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-800">
                                    Rp <?= number_format((float) $it['line_total'], 0, ',', '.') ?>
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $it['is_posted'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>">
                                        <?= esc($it['is_posted'] ? ld('App.na_posted_badge') : ld('App.na_unposted_badge')) ?>
                                    </span>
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
