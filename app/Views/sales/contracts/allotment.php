<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-cubes-stacked mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Alokasi Kamar (Allotment) Baru</h3>
        <form method="post" action="<?= base_url('sales/allotment/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="fo_company_id" required class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Travel Agent / OTA / Corp * --</option>
                <?php foreach ($companies as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?> (<?= esc($c['segment']) ?>)</option><?php endforeach; ?>
            </select>
            <select name="room_type_id" required class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Tipe Kamar * --</option>
                <?php foreach ($roomTypes as $rt): ?><option value="<?= (int) $rt['id'] ?>"><?= esc($rt['name']) ?></option><?php endforeach; ?>
            </select>
            <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="date" name="end_date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" name="allotted_rooms" min="1" value="5" placeholder="Jumlah Kamar" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="number" name="cutoff_days" min="0" value="3" placeholder="Cut-off (Hari)" class="px-3 py-2 rounded-lg border border-slate-300">
            <select name="release_type" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="COMMITTED">COMMITTED</option>
                <option value="FREE_SALE">FREE_SALE</option>
                <option value="ON_REQUEST">ON_REQUEST</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Simpan Allotment</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Partner (TA/OTA/Corp)</th>
                        <th class="px-4 py-3">Tipe Kamar</th>
                        <th class="px-4 py-3">Periode</th>
                        <th class="px-4 py-3 text-center">Alokasi / Terpakai / Sisa</th>
                        <th class="px-4 py-3 text-center">Cut-off &amp; Tipe</th>
                        <th class="px-4 py-3 text-right">Update Terpakai / Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($allotments)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada data allotment kamar.</td></tr>
                    <?php else: foreach ($allotments as $al):
                        $rem = max(0, (int) $al['allotted_rooms'] - (int) $al['picked_up_rooms']);
                    ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-bold text-slate-900"><?= esc($al['company_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 font-semibold text-slate-700"><?= esc($al['room_type_name'] ?: '-') ?></td>
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($al['start_date']) ?> &rarr; <?= esc($al['end_date']) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="font-bold text-slate-800"><?= (int) $al['allotted_rooms'] ?></span> /
                                <span class="font-bold text-blue-600"><?= (int) $al['picked_up_rooms'] ?></span> /
                                <span class="font-bold <?= $rem > 0 ? 'text-emerald-600' : 'text-rose-600' ?>"><?= $rem ?></span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-bold"><?= esc($al['release_type']) ?></span>
                                <span class="text-[11px] text-slate-400 ml-1">H-<?= (int) $al['cutoff_days'] ?></span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <form method="post" action="<?= base_url('sales/allotment/update/' . $al['id']) ?>" class="inline-flex items-center gap-1">
                                    <?= csrf_field() ?>
                                    <input type="number" name="picked_up_rooms" min="0" max="<?= (int) $al['allotted_rooms'] ?>" value="<?= (int) $al['picked_up_rooms'] ?>" class="w-16 px-2 py-1 rounded border border-slate-300 text-center">
                                    <button type="submit" class="px-2 py-1 rounded bg-blue-50 text-blue-700 font-semibold hover:bg-blue-100">Simpan</button>
                                </form>
                                <form method="post" action="<?= base_url('sales/allotment/delete/' . $al['id']) ?>" class="inline ml-1" onsubmit="return confirm('Hapus allotment ini?')">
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
