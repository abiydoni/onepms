<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-boxes-stacked mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <form method="get" action="<?= base_url('engineering/asset-register') ?>" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" placeholder="Cari kode, nama aset, merk, serial..." class="px-3 py-1.5 rounded-lg border border-slate-300 min-w-[200px]">
            <select name="category" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
                <option value="">Semua Kategori</option>
                <?php foreach (['HVAC', 'ELECTRICAL', 'PLUMBING', 'ELEVATOR', 'KITCHEN', 'IT_NETWORK', 'BUILDING', 'FIRE_SAFETY', 'OTHER'] as $cat): ?>
                    <option value="<?= esc($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= esc($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-800 text-white font-semibold">Filter</button>
        </form>
        <button type="button" onclick="document.getElementById('modalAddAsset').classList.remove('hidden')" class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"><i class="fa-solid fa-plus mr-1"></i>Tambah Aset</button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Kode &amp; Nama Aset</th>
                        <th class="px-4 py-3">Kategori / Merk</th>
                        <th class="px-4 py-3">Lokasi</th>
                        <th class="px-4 py-3 text-center">Garansi s/d</th>
                        <th class="px-4 py-3 text-center">Kondisi</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($assets)): ?>
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada aset terdaftar.</td></tr>
                    <?php else: foreach ($assets as $a): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($a['name']) ?></div>
                                <div class="text-[11px] font-mono text-blue-600"><?= esc($a['asset_code']) ?> <?= $a['serial_no'] ? '· SN: ' . esc($a['serial_no']) : '' ?></div>
                            </td>
                            <td class="px-4 py-3"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]"><?= esc($a['category']) ?></span><div class="text-[11px] text-slate-500 mt-0.5"><?= esc(trim(($a['brand'] ?? '') . ' ' . ($a['model_no'] ?? '')) ?: '-') ?></div></td>
                            <td class="px-4 py-3 text-slate-700"><?= $a['room_number'] ? 'Kamar ' . esc($a['room_number']) : ($a['venue_name'] ? esc($a['venue_name']) : esc($a['location_detail'] ?: $a['location_type'])) ?></td>
                            <td class="px-4 py-3 text-center font-mono text-[11px]"><?= esc($a['warranty_expiry'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $a['condition_status'] === 'GOOD' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>"><?= esc($a['condition_status']) ?></span>
                                <?php if ((int) $a['open_wo_count'] > 0): ?><div class="text-[10px] text-rose-600 font-bold mt-0.5"><?= (int) $a['open_wo_count'] ?> WO Aktif</div><?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <a href="<?= base_url('engineering/wo-create?asset_id=' . $a['id']) ?>" class="px-2 py-1 rounded bg-amber-50 text-amber-800 font-semibold hover:bg-amber-100"><i class="fa-solid fa-wrench mr-1"></i>WO</a>
                                <form method="post" action="<?= base_url('engineering/asset-register/delete/' . $a['id']) ?>" class="inline" onsubmit="return confirm('Hapus aset ini?')">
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

<!-- Modal Tambah Aset -->
<div id="modalAddAsset" class="fixed inset-0 z-50 hidden bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-xl w-full max-h-[90vh] overflow-y-auto">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="text-sm font-bold text-slate-900">Daftarkan Aset / Peralatan Baru</h3>
            <button type="button" onclick="document.getElementById('modalAddAsset').classList.add('hidden')" class="text-slate-400"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="post" action="<?= base_url('engineering/asset-register/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div><label class="block font-semibold mb-1">Kode Aset (Kosong = Auto)</label><input type="text" name="asset_code" class="w-full px-3 py-2 rounded-lg border border-slate-300 uppercase"></div>
                <div>
                    <label class="block font-semibold mb-1">Kategori</label>
                    <select name="category" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <?php foreach (['HVAC', 'ELECTRICAL', 'PLUMBING', 'ELEVATOR', 'KITCHEN', 'IT_NETWORK', 'BUILDING', 'FIRE_SAFETY', 'OTHER'] as $cat): ?><option value="<?= esc($cat) ?>"><?= esc($cat) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="sm:col-span-2"><label class="block font-semibold mb-1">Nama Aset *</label><input type="text" name="name" required placeholder="Contoh: AC Split Daikin 1.5 PK / Genset 250 kVA" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1">Merk / Brand</label><input type="text" name="brand" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1">No. Seri</label><input type="text" name="serial_no" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div>
                    <label class="block font-semibold mb-1">Kamar (Jika di Kamar)</label>
                    <select name="room_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="">-- Bukan Kamar --</option>
                        <?php foreach ($rooms as $r): ?><option value="<?= (int) $r['id'] ?>">Kamar <?= esc($r['room_number']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1">Venue (Jika di Function Room)</label>
                    <select name="venue_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="">-- Bukan Venue --</option>
                        <?php foreach ($venues as $v): ?><option value="<?= (int) $v['id'] ?>"><?= esc($v['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="block font-semibold mb-1">Lokasi Detail</label><input type="text" name="location_detail" placeholder="Rooftop / Basement" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1">Vendor / Supplier</label><input type="text" name="vendor_name" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1">Tanggal Beli</label><input type="date" name="purchase_date" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1">Garansi Berakhir</label><input type="date" name="warranty_expiry" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalAddAsset').classList.add('hidden')" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold">Simpan Aset</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
