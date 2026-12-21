<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-clock mr-2 text-blue-600"></i><?= esc($title) ?> (<?= pms_t('Per', 'As of') ?> <?= esc($today) ?>)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
    <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
            <tr><th class="px-4 py-3"><?= pms_t('Perusahaan / TA', 'Company / TA') ?></th><th class="px-4 py-3 text-right"><?= pms_t('Belum Jatuh Tempo', 'Current') ?></th><th class="px-4 py-3 text-right"><?= pms_t('1-30 Hari', '1-30 Days') ?></th><th class="px-4 py-3 text-right"><?= pms_t('31-60 Hari', '31-60 Days') ?></th><th class="px-4 py-3 text-right"><?= pms_t('61-90 Hari', '61-90 Days') ?></th><th class="px-4 py-3 text-right"><?= pms_t('&gt;90 Hari', '&gt;90 Days') ?></th><th class="px-4 py-3 text-right"><?= pms_t('Total Piutang', 'Total Receivables') ?></th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            <?php if (empty($buckets)): ?>
                <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400"><?= pms_t('Tidak ada piutang tertunggak.', 'No outstanding receivables.') ?></td></tr>
            <?php else: foreach ($buckets as $b): ?>
                <tr>
                    <td class="px-4 py-3 font-bold text-slate-900"><?= esc($b['name']) ?></td>
                    <td class="px-4 py-3 text-right">Rp <?= number_format($b['current'], 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right">Rp <?= number_format($b['d30'], 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right">Rp <?= number_format($b['d60'], 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right text-amber-700">Rp <?= number_format($b['d90'], 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right text-rose-700 font-bold">Rp <?= number_format($b['d90p'], 0, ',', '.') ?></td>
                    <td class="px-4 py-3 text-right font-extrabold text-slate-900">Rp <?= number_format($b['total'], 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
<?= $this->endSection() ?>
