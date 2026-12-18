<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-hand-holding-dollar mr-2 text-emerald-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-emerald-50 border border-emerald-200 rounded-xl px-4 py-2.5 text-xs text-emerald-900">
        <i class="fa-solid fa-link mr-1"></i>Estimasi Pool Service Charge periode <strong><?= esc($period) ?></strong> ditarik dari transaksi Folio &amp; F&amp;B POS: <strong>Rp <?= number_format($estimatedPool, 0, ',', '.') ?></strong> (Total Poin Aktif: <strong><?= number_format($totalPoints, 1) ?></strong>).
    </div>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="post" action="<?= base_url('hrd/service-charge/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <?= csrf_field() ?>
            <input type="month" name="period_ym" value="<?= esc($period) ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" name="total_pool" value="<?= esc((string) ($currentSc['total_pool'] ?? $estimatedPool)) ?>" placeholder="Total Pool SC (Rp)" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" step="0.5" name="breakage_pct" value="<?= esc((string) ($currentSc['breakage_pct'] ?? 5)) ?>" placeholder="Breakage (%)" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="notes" placeholder="Catatan" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold"><i class="fa-solid fa-calculator mr-1"></i>Hitung &amp; Finalisasi</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800">Riwayat Distribusi Service Charge</div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-2.5">Periode</th><th class="px-4 py-2.5 text-right">Total Pool</th><th class="px-4 py-2.5 text-center">Breakage</th><th class="px-4 py-2.5 text-right">Dibagikan</th><th class="px-4 py-2.5 text-center">Total Poin</th><th class="px-4 py-2.5 text-right">Nilai / 1 Poin</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($history)): ?>
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada distribusi service charge.</td></tr>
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
<?= $this->endSection() ?>
