<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-file-contract mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Buat Kontrak Tarif Corporate / TA</h3>
        <form method="post" action="<?= base_url('sales/corporate-rates/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="fo_company_id" required class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Perusahaan / TA * --</option>
                <?php foreach ($companies as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?> (<?= esc($c['segment']) ?>)</option><?php endforeach; ?>
            </select>
            <select name="room_type_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">Semua Tipe Kamar</option>
                <?php foreach ($roomTypes as $rt): ?><option value="<?= (int) $rt['id'] ?>"><?= esc($rt['name']) ?></option><?php endforeach; ?>
            </select>
            <select name="rate_plan_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">Semua Rate Plan</option>
                <?php foreach ($ratePlans as $rp): ?><option value="<?= (int) $rp['id'] ?>"><?= esc($rp['name']) ?></option><?php endforeach; ?>
            </select>
            <input type="number" name="contract_rate" min="0" placeholder="Harga Kontrak / Malam (Rp)" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" step="0.5" name="discount_percent" min="0" max="100" placeholder="Diskon (%)" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="date" name="valid_from" value="<?= date('Y-m-d') ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="date" name="valid_to" value="<?= date('Y-12-31') ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Simpan Kontrak</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">No. Kontrak</th>
                        <th class="px-4 py-3">Perusahaan / TA</th>
                        <th class="px-4 py-3">Tipe Kamar / Rate Plan</th>
                        <th class="px-4 py-3 text-right">Tarif Kontrak / Diskon</th>
                        <th class="px-4 py-3">Periode Berlaku</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($rates)): ?>
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">Belum ada kontrak tarif corporate.</td></tr>
                    <?php else: foreach ($rates as $r): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($r['contract_no']) ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($r['company_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-slate-600"><?= esc($r['room_type_name'] ?: 'Semua Tipe') ?> &bull; <?= esc($r['rate_plan_name'] ?: 'Semua Plan') ?></td>
                            <td class="px-4 py-3 text-right font-bold">
                                Rp <?= number_format((float) $r['contract_rate'], 0, ',', '.') ?>
                                <?php if ((float) $r['discount_percent'] > 0): ?><span class="text-emerald-600 ml-1">(-<?= esc($r['discount_percent']) ?>%)</span><?php endif; ?>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($r['valid_from']) ?> &rarr; <?= esc($r['valid_to']) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $r['status'] === 'ACTIVE' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>"><?= esc($r['status']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url('sales/corporate-rates/delete/' . $r['id']) ?>" class="inline" onsubmit="return confirm('Hapus kontrak ini?')">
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
