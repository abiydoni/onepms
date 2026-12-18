<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<form method="get" class="flex items-center gap-2">
    <input type="date" name="date" value="<?= esc($date) ?>" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
    <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold">Tampilkan</button>
</form>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-5">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500">Penerimaan FO (<?= esc($date) ?>)</p>
        <p class="text-xl font-bold text-indigo-600 mt-1">Rp <?= number_format((float) $foCollected, 0, ',', '.') ?></p>
        <a href="<?= base_url('front-office/payments') ?>" class="text-[11px] text-slate-400 hover:text-indigo-600">Sumber: Front Office Payments &rarr;</a>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500">Kas Tunai F&B Shift Closing (<?= esc($date) ?>)</p>
        <p class="text-xl font-bold text-emerald-600 mt-1">Rp <?= number_format((float) $fnbCollected, 0, ',', '.') ?></p>
        <a href="<?= base_url('fnb/cashier/shift-closing') ?>" class="text-[11px] text-slate-400 hover:text-emerald-600">Sumber: F&B Shift Closing &rarr;</a>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <p class="text-xs text-slate-500">Total Sistem Harus Disetor</p>
        <p class="text-xl font-bold text-slate-800 mt-1">Rp <?= number_format((float) $foCollected + (float) $fnbCollected, 0, ',', '.') ?></p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h3 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
            <i class="fa-solid fa-vault text-indigo-600"></i> Verifikasi Setoran Kasir
        </h3>
        <form action="<?= base_url('accounting/daily-remittance/store') ?>" method="post" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Tanggal Setor</label>
                    <input type="date" name="remit_date" value="<?= esc($date) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Sumber Kasir</label>
                    <select name="source_desk" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="FRONT_OFFICE">Front Office</option>
                        <option value="FNB_POS">F&B / Restoran</option>
                        <option value="BANQUET">Banquet / Sales</option>
                        <option value="OTHER">Lainnya</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Nama Kasir Penyetor</label>
                <input type="text" name="cashier_name" required placeholder="Nama kasir shift" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Nominal Sistem (Rp)</label>
                    <input type="number" name="expected_amount" value="<?= (float) $foCollected ?>" step="0.01" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Nominal Fisik (Rp)</label>
                    <input type="number" name="actual_amount" value="<?= (float) $foCollected ?>" step="0.01" min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Catatan Selisih / Amplop</label>
                <input type="text" name="notes" placeholder="Shift pagi / amplop #01" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">
                <i class="fa-solid fa-check-double mr-1"></i> Verifikasi & Simpan Setoran
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-800">Log Setoran Kasir (General Cashier)</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">No. Remit</th>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">Desk / Kasir</th>
                        <th class="px-4 py-2.5 text-right">Sistem</th>
                        <th class="px-4 py-2.5 text-right">Fisik</th>
                        <th class="px-4 py-2.5 text-right">Selisih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($remittances)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada setoran kasir dicatat.</td></tr>
                    <?php else: foreach ($remittances as $r):
                        $var = (float) $r['variance'];
                    ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono font-bold text-indigo-700"><?= esc($r['remit_no']) ?></td>
                            <td class="px-4 py-2.5"><?= esc($r['remit_date']) ?></td>
                            <td class="px-4 py-2.5">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]"><?= esc($r['source_desk']) ?></span>
                                <span class="ml-1 text-slate-700"><?= esc($r['cashier_name']) ?></span>
                            </td>
                            <td class="px-4 py-2.5 text-right">Rp <?= number_format((float) $r['expected_amount'], 0, ',', '.') ?></td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rp <?= number_format((float) $r['actual_amount'], 0, ',', '.') ?></td>
                            <td class="px-4 py-2.5 text-right font-bold <?= abs($var) < 0.01 ? 'text-emerald-600' : 'text-rose-600' ?>">
                                <?= ($var > 0 ? '+' : '') . number_format($var, 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
