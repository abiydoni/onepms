<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-hand-holding-dollar mr-2 text-emerald-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
    <button type="button" onclick="pmsOpenModal('modal-hrd-service-charge')"
            class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm flex items-center gap-1.5 transition cursor-pointer">
        <i class="fa-solid fa-plus"></i> <?= pms_t('Hitung & Finalisasi', 'Calculate & Finalize') ?>
    </button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>
    <?php if (session('error')): ?><div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div><?php endif; ?>

    <div class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-2.5 text-xs text-emerald-900">
        <i class="fa-solid fa-link mr-1"></i><?= pms_t('Estimasi Pool Service Charge periode', 'Estimated Service Charge Pool for period') ?> <strong><?= esc($period) ?></strong> <?= pms_t('ditarik dari transaksi Folio &amp; F&amp;B POS:', 'pulled from Folio &amp; F&amp;B POS transactions:') ?> <strong>Rp <?= number_format($estimatedPool, 0, ',', '.') ?></strong> (<?= pms_t('Total Poin Aktif:', 'Total Active Points:') ?> <strong><?= number_format($totalPoints, 1) ?></strong>).
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800"><?= pms_t('Riwayat Distribusi Service Charge', 'Service Charge Distribution History') ?></div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200">
                    <tr><th class="px-4 py-2.5"><?= pms_t('Periode', 'Period') ?></th><th class="px-4 py-2.5 text-right"><?= pms_t('Total Pool', 'Total Pool') ?></th><th class="px-4 py-2.5 text-center"><?= pms_t('Breakage', 'Breakage') ?></th><th class="px-4 py-2.5 text-right"><?= pms_t('Dibagikan', 'Distributable') ?></th><th class="px-4 py-2.5 text-center"><?= pms_t('Total Poin', 'Total Points') ?></th><th class="px-4 py-2.5 text-right"><?= pms_t('Nilai / 1 Poin', 'Value / 1 Pt') ?></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($history)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Belum ada distribusi service charge.', 'No service charge distributions yet.') ?></td></tr>
                    <?php else: foreach ($history as $h): ?>
                        <tr>
                            <td class="px-4 py-3 font-mono font-bold"><?= esc($h['period_ym']) ?></td>
                            <td class="px-4 py-3 text-right">Rp <?= number_format((float) $h['total_pool'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3 text-center"><?= esc($h['breakage_pct']) ?>%</td>
                            <td class="px-4 py-3 text-right font-semibold">Rp <?= number_format((float) $h['distributable'], 0, ',', '.') ?></td>
                            <td class="px-4 py-3 text-center"><?= esc($h['total_points']) ?></td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700">Rp <?= number_format((float) $h['amount_per_pt'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('extra_content') ?>
<div id="modal-hrd-service-charge" class="pms-modal-backdrop fixed inset-0 z-[1050] hidden items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4" onclick="if(event.target === this) pmsCloseModal('modal-hrd-service-charge')">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                <i class="fa-solid fa-hand-holding-dollar text-emerald-600"></i>
                <?= pms_t('Hitung & Finalisasi Service Charge', 'Calculate & Finalize Service Charge') ?>
            </h3>
            <button type="button" onclick="pmsCloseModal('modal-hrd-service-charge')" class="w-7 h-7 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 flex items-center justify-center transition cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form method="post" action="<?= base_url('hrd/service-charge/store') ?>" class="p-5 overflow-y-auto space-y-4 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Periode', 'Period') ?></label>
                    <input type="month" name="period_ym" value="<?= esc($period) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-emerald-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Breakage (%)', 'Breakage (%)') ?></label>
                    <input type="number" step="0.5" name="breakage_pct" value="<?= esc((string) ($currentSc['breakage_pct'] ?? 5)) ?>" placeholder="<?= esc(pms_t('Breakage (%)', 'Breakage (%)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-emerald-500 focus:outline-none">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Total Pool SC (Rp)', 'Total SC Pool (Rp)') ?></label>
                <input type="number" name="total_pool" value="<?= esc((string) ($currentSc['total_pool'] ?? $estimatedPool)) ?>" placeholder="<?= esc(pms_t('Total Pool SC (Rp)', 'Total SC Pool (Rp)')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-emerald-500 focus:outline-none">
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1"><?= pms_t('Catatan', 'Notes') ?></label>
                <input type="text" name="notes" placeholder="<?= esc(pms_t('Catatan', 'Notes')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300 focus:border-emerald-500 focus:outline-none">
            </div>
            <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                <button type="button" onclick="pmsCloseModal('modal-hrd-service-charge')" class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold transition cursor-pointer">
                    <?= pms_t('Batal', 'Cancel') ?>
                </button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold transition cursor-pointer">
                    <i class="fa-solid fa-calculator mr-1"></i><?= pms_t('Hitung & Finalisasi', 'Calculate & Finalize') ?>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
