<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<button onclick="window.print()" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold">
    <i class="fa-solid fa-print mr-1"></i> Cetak
</button>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 mb-5">
    <form method="get" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs items-end">
        <div class="md:col-span-2">
            <label class="block font-semibold text-slate-600 mb-1">Filter Akun COA</label>
            <select name="coa_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                <option value="0">-- Semua Akun COA --</option>
                <?php foreach ($coas as $c): ?>
                    <option value="<?= (int) $c['id'] ?>" <?= (int) $filters['coa_id'] === (int) $c['id'] ? 'selected' : '' ?>>
                        <?= esc($c['code'] . ' - ' . $c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Dari</label>
                <input type="date" name="from" value="<?= esc($filters['from']) ?>" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Sampai</label>
                <input type="date" name="to" value="<?= esc($filters['to']) ?>" class="w-full rounded-lg border border-slate-300 px-2.5 py-2">
            </div>
        </div>
        <div>
            <button type="submit" class="w-full py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">
                <i class="fa-solid fa-filter mr-1"></i> Tampilkan Buku Besar
            </button>
        </div>
    </form>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                <tr>
                    <th class="px-4 py-2.5">Tanggal</th>
                    <th class="px-4 py-2.5">Akun COA</th>
                    <th class="px-4 py-2.5">Ref</th>
                    <th class="px-4 py-2.5">Keterangan</th>
                    <th class="px-4 py-2.5 text-right">Debit</th>
                    <th class="px-4 py-2.5 text-right">Kredit</th>
                    <th class="px-4 py-2.5 text-right">Running Balance</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php
                $totDr = 0; $totCr = 0; $run = 0;
                if (empty($entries)): ?>
                    <tr><td colspan="7" class="px-4 py-10 text-center text-slate-400">Tidak ada mutasi buku besar pada periode ini.</td></tr>
                <?php else: foreach ($entries as $e):
                    $dr = (float) $e['debit'];
                    $cr = (float) $e['credit'];
                    $totDr += $dr;
                    $totCr += $cr;
                    $run += ($e['normal_balance'] === 'CREDIT') ? ($cr - $dr) : ($dr - $cr);
                ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 whitespace-nowrap"><?= esc($e['audit_date']) ?></td>
                        <td class="px-4 py-2.5 font-semibold text-slate-800"><?= esc(($e['coa_code'] ?? '-') . ' - ' . ($e['coa_name'] ?? '-')) ?></td>
                        <td class="px-4 py-2.5 font-mono text-[10px] text-slate-500"><?= esc($e['reference_type'] ?: '-') ?></td>
                        <td class="px-4 py-2.5 text-slate-600"><?= esc($e['description']) ?></td>
                        <td class="px-4 py-2.5 text-right"><?= $dr > 0 ? number_format($dr, 0, ',', '.') : '-' ?></td>
                        <td class="px-4 py-2.5 text-right"><?= $cr > 0 ? number_format($cr, 0, ',', '.') : '-' ?></td>
                        <td class="px-4 py-2.5 text-right font-bold text-slate-800"><?= number_format($run, 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
            <tfoot class="bg-slate-50 border-t border-slate-200 font-bold">
                <tr>
                    <td colspan="4" class="px-4 py-2.5 text-right">TOTAL MUTASI</td>
                    <td class="px-4 py-2.5 text-right">Rp <?= number_format($totDr, 0, ',', '.') ?></td>
                    <td class="px-4 py-2.5 text-right">Rp <?= number_format($totCr, 0, ',', '.') ?></td>
                    <td class="px-4 py-2.5 text-right"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
