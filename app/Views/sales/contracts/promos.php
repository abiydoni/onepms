<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-tags mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-blue-50 border border-blue-200 rounded-xl px-4 py-2.5 text-xs text-blue-800">
        <i class="fa-solid fa-link mr-1.5"></i>Terintegrasi langsung ke tabel <strong>`pms_promos`</strong> — promo yang aktif di sini otomatis dapat dipilih di <strong>Front Office Reservasi</strong> &amp; tampil di <strong>Dashboard Berita Hotel</strong>.
    </div>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Buat Promo / Voucher Baru</h3>
        <form method="post" action="<?= base_url('sales/promos/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <?= csrf_field() ?>
            <input type="text" name="code" required placeholder="Kode Promo (mis. EARLY20)" class="px-3 py-2 rounded-lg border border-slate-300 uppercase">
            <input type="text" name="name" required placeholder="Nama Promo *" class="px-3 py-2 rounded-lg border border-slate-300">
            <select name="discount_type" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="percentage">Persentase (%)</option>
                <option value="fixed">Nominal Tetap (Rp)</option>
            </select>
            <input type="number" name="discount_value" min="0" step="0.01" required placeholder="Nilai Diskon" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="date" name="end_date" value="<?= date('Y-12-31') ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" name="min_nights" min="1" value="1" placeholder="Min. Malam" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Simpan Promo</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Kode &amp; Nama Promo</th>
                        <th class="px-4 py-3 text-right">Diskon</th>
                        <th class="px-4 py-3">Periode &amp; Min. Malam</th>
                        <th class="px-4 py-3 text-center">Dipakai di FO</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($promos)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada promo terdaftar.</td></tr>
                    <?php else: foreach ($promos as $p): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <span class="font-mono font-bold text-indigo-600 mr-1.5"><?= esc($p['code']) ?></span>
                                <span class="font-semibold text-slate-900"><?= esc($p['name']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-emerald-700">
                                <?= $p['discount_type'] === 'percentage' ? esc($p['discount_value']) . '%' : 'Rp ' . number_format((float) $p['discount_value'], 0, ',', '.') ?>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($p['start_date']) ?> &rarr; <?= esc($p['end_date']) ?> (min <?= (int) $p['min_nights'] ?> mlm)</td>
                            <td class="px-4 py-3 text-center font-bold"><?= (int) $p['usage_count'] ?>x</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= ! empty($p['is_active']) ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>"><?= ! empty($p['is_active']) ? 'Aktif' : 'Nonaktif' ?></span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <form method="post" action="<?= base_url('sales/promos/toggle/' . $p['id']) ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold">Toggle</button>
                                </form>
                                <form method="post" action="<?= base_url('sales/promos/delete/' . $p['id']) ?>" class="inline" onsubmit="return confirm('Hapus promo ini?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-600"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
