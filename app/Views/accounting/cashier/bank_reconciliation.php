<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<a href="<?= base_url('accounting/cash-flow') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
    <i class="fa-solid fa-water mr-1"></i> Arus Kas
</a>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h3 class="text-sm font-bold text-slate-800 mb-3 flex items-center gap-2">
            <i class="fa-solid fa-building-columns text-indigo-600"></i> Input Rekonsiliasi Bank
        </h3>
        <form action="<?= base_url('accounting/bank-reconciliation/store') ?>" method="post" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Rekening Bank *</label>
                <select name="bank_account_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">-- Pilih Rekening Bank --</option>
                    <?php foreach ($banks as $b): ?>
                        <option value="<?= (int) $b['id'] ?>"><?= esc($b['bank_name'] . ' - ' . ($b['account_number'] ?? '-')) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Tanggal Rekening Koran</label>
                <input type="date" name="statement_date" value="<?= esc($businessDate) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Saldo Buku (PMS / GL) (Rp)</label>
                <input type="number" name="book_balance" required step="0.01" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Saldo Rekening Koran Bank (Rp)</label>
                <input type="number" name="statement_balance" required step="0.01" value="0" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Catatan (Biaya Admin / Deposit in Transit)</label>
                <textarea name="notes" rows="2" placeholder="Selisih biaya admin bank atau EDC settlement H+1..." class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">
                <i class="fa-solid fa-scale-balanced mr-1"></i> Simpan Rekonsiliasi
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-800">Riwayat Rekonsiliasi Bank</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">Tgl Koran</th>
                        <th class="px-4 py-2.5">Bank</th>
                        <th class="px-4 py-2.5 text-right">Saldo Buku</th>
                        <th class="px-4 py-2.5 text-right">Saldo Bank</th>
                        <th class="px-4 py-2.5 text-right">Selisih</th>
                        <th class="px-4 py-2.5 text-center">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($recons)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada riwayat rekonsiliasi bank.</td></tr>
                    <?php else: foreach ($recons as $r):
                        $matched = $r['status'] === 'MATCHED';
                    ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5"><?= esc($r['statement_date']) ?></td>
                            <td class="px-4 py-2.5">
                                <div class="font-semibold text-slate-800"><?= esc($r['bank_name'] ?: '-') ?></div>
                                <div class="text-[11px] text-slate-400"><?= esc($r['account_number'] ?: '') ?></div>
                            </td>
                            <td class="px-4 py-2.5 text-right">Rp <?= number_format((float) $r['book_balance'], 0, ',', '.') ?></td>
                            <td class="px-4 py-2.5 text-right font-semibold">Rp <?= number_format((float) $r['statement_balance'], 0, ',', '.') ?></td>
                            <td class="px-4 py-2.5 text-right font-bold <?= $matched ? 'text-emerald-600' : 'text-rose-600' ?>">
                                Rp <?= number_format((float) $r['difference'], 0, ',', '.') ?>
                            </td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $matched ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>">
                                    <?= esc($r['status']) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
