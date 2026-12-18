<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('header_actions') ?>
<span class="px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">
    Saldo Kas Kecil: Rp <?= number_format((float) $balance, 0, ',', '.') ?>
</span>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
        <h3 class="text-sm font-bold text-slate-800 mb-1 flex items-center gap-2">
            <i class="fa-solid fa-wallet text-indigo-600"></i> Input Transaksi Kas Kecil
        </h3>
        <p class="text-[11px] text-slate-400 mb-3">Pengeluaran (EXPENSE) otomatis memposting Jurnal (Dr Beban, Cr Kas).</p>
        <form action="<?= base_url('accounting/petty-cash/store') ?>" method="post" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Tanggal</label>
                    <input type="date" name="trx_date" value="<?= esc($businessDate) ?>" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Jenis Transaksi</label>
                    <select name="trx_type" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                        <option value="EXPENSE">Pengeluaran (Expense)</option>
                        <option value="TOPUP">Pengisian Dana (Top Up)</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Akun Beban (COA)</label>
                <select name="coa_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">-- Default Beban Operasional --</option>
                    <?php foreach ($coas as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= esc($c['code'] . ' - ' . $c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Nominal (Rp) *</label>
                <input type="number" name="amount" required min="1" step="0.01" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-semibold">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Penerima / Pemohon</label>
                <input type="text" name="recipient" placeholder="Nama staff / kurir" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Keterangan *</label>
                <textarea name="description" required rows="2" placeholder="Pembelian ATK, galon, parkir kurir..." class="w-full rounded-lg border border-slate-300 px-3 py-2"></textarea>
            </div>
            <button type="submit" class="w-full py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-semibold">
                <i class="fa-solid fa-plus mr-1"></i> Simpan Transaksi
            </button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-800">Buku Mutasi Kas Kecil</h3>
            <a href="<?= base_url('accounting/journal-list') ?>" class="text-xs font-semibold text-indigo-600 hover:underline">Lihat Jurnal &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-2.5">Voucher</th>
                        <th class="px-4 py-2.5">Tanggal</th>
                        <th class="px-4 py-2.5">Keterangan & COA</th>
                        <th class="px-4 py-2.5">Penerima</th>
                        <th class="px-4 py-2.5 text-center">Tipe</th>
                        <th class="px-4 py-2.5 text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada transaksi kas kecil.</td></tr>
                    <?php else: foreach ($rows as $r):
                        $isTopup = $r['trx_type'] === 'TOPUP';
                    ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono font-bold text-slate-800"><?= esc($r['voucher_no']) ?></td>
                            <td class="px-4 py-2.5"><?= esc($r['trx_date']) ?></td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium text-slate-800"><?= esc($r['description']) ?></div>
                                <?php if (!empty($r['coa_code'])): ?>
                                    <div class="text-[11px] text-slate-400"><?= esc($r['coa_code'] . ' - ' . $r['coa_name']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-2.5"><?= esc($r['recipient'] ?: '-') ?></td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $isTopup ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                                    <?= esc($r['trx_type']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-2.5 text-right font-bold <?= $isTopup ? 'text-emerald-600' : 'text-rose-600' ?>">
                                <?= $isTopup ? '+' : '-' ?> Rp <?= number_format((float) $r['amount'], 0, ',', '.') ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
