<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-boxes-stacked mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$assetCategoryLabels = [
    'HVAC'        => pms_t('HVAC / AC', 'HVAC / AC'),
    'ELECTRICAL'  => pms_t('Listrik', 'Electrical'),
    'PLUMBING'    => pms_t('Plumbing / Air', 'Plumbing'),
    'ELEVATOR'    => pms_t('Lift / Elevator', 'Elevator'),
    'KITCHEN'     => pms_t('Dapur / Kitchen', 'Kitchen'),
    'IT_NETWORK'  => pms_t('IT & Jaringan', 'IT & Network'),
    'BUILDING'    => pms_t('Bangunan', 'Building'),
    'FIRE_SAFETY' => pms_t('Keselamatan Kebakaran', 'Fire Safety'),
    'OTHER'       => pms_t('Lainnya', 'Other'),
];
$conditionLabels = [
    'GOOD'              => pms_t('Baik', 'Good'),
    'FAIR'              => pms_t('Cukup', 'Fair'),
    'NEEDS_REPAIR'      => pms_t('Perlu Perbaikan', 'Needs Repair'),
    'UNDER_MAINTENANCE' => pms_t('Dalam Perawatan', 'Under Maintenance'),
    'RETIRED'           => pms_t('Tidak Aktif', 'Retired'),
];
?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <form method="get" action="<?= base_url('engineering/asset-register') ?>" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" placeholder="<?= esc(pms_t('Cari kode, nama aset, merk, serial...', 'Search code, asset name, brand, serial...')) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 min-w-[200px]">
            <select name="category" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
                <option value=""><?= esc(pms_t('Semua Kategori', 'All Categories')) ?></option>
                <?php foreach (['HVAC', 'ELECTRICAL', 'PLUMBING', 'ELEVATOR', 'KITCHEN', 'IT_NETWORK', 'BUILDING', 'FIRE_SAFETY', 'OTHER'] as $cat): ?>
                    <option value="<?= esc($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= esc($assetCategoryLabels[$cat] ?? $cat) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-800 text-white font-semibold"><?= esc(pms_t('Filter', 'Filter')) ?></button>
        </form>
        <button type="button" onclick="document.getElementById('modalAddAsset').classList.remove('hidden')" class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Tambah Aset', 'Add Asset')) ?></button>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Kode & Nama Aset', 'Asset Code & Name')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Kategori / Merk', 'Category / Brand')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Lokasi', 'Location')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Garansi s/d', 'Warranty Until')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Kondisi', 'Condition')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Aksi', 'Actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($assets)): ?>
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400"><?= esc(pms_t('Belum ada aset terdaftar.', 'No assets registered yet.')) ?></td></tr>
                    <?php else: foreach ($assets as $a): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($a['name']) ?></div>
                                <div class="text-[11px] font-mono text-blue-600"><?= esc($a['asset_code']) ?> <?= $a['serial_no'] ? '· SN: ' . esc($a['serial_no']) : '' ?></div>
                            </td>
                            <td class="px-4 py-3"><span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]"><?= esc($assetCategoryLabels[$a['category']] ?? $a['category']) ?></span><div class="text-[11px] text-slate-500 mt-0.5"><?= esc(trim(($a['brand'] ?? '') . ' ' . ($a['model_no'] ?? '')) ?: '-') ?></div></td>
                            <td class="px-4 py-3 text-slate-700"><?= $a['room_number'] ? esc(pms_t('Kamar', 'Room')) . ' ' . esc($a['room_number']) : ($a['venue_name'] ? esc($a['venue_name']) : esc($a['location_detail'] ?: $a['location_type'])) ?></td>
                            <td class="px-4 py-3 text-center font-mono text-[11px]"><?= esc($a['warranty_expiry'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $a['condition_status'] === 'GOOD' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>"><?= esc($conditionLabels[$a['condition_status']] ?? $a['condition_status']) ?></span>
                                <?php if ((int) $a['open_wo_count'] > 0): ?><div class="text-[10px] text-rose-600 font-bold mt-0.5"><?= (int) $a['open_wo_count'] ?> <?= esc(pms_t('WO Aktif', 'Active WO')) ?></div><?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <a href="<?= base_url('engineering/wo-create?asset_id=' . $a['id']) ?>" class="px-2 py-1 rounded bg-amber-50 text-amber-800 font-semibold hover:bg-amber-100"><i class="fa-solid fa-wrench mr-1"></i>WO</a>
                                <form method="post" action="<?= base_url('engineering/asset-register/delete/' . $a['id']) ?>" class="inline" onsubmit="return confirm('<?= esc(pms_t('Hapus aset ini?', 'Delete this asset?'), 'js') ?>')">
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
            <h3 class="text-sm font-bold text-slate-900"><?= esc(pms_t('Daftarkan Aset / Peralatan Baru', 'Register New Asset / Equipment')) ?></h3>
            <button type="button" onclick="document.getElementById('modalAddAsset').classList.add('hidden')" class="text-slate-400"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form method="post" action="<?= base_url('engineering/asset-register/store') ?>" class="p-5 space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('Kode Aset (Kosong = Auto)', 'Asset Code (Blank = Auto)')) ?></label><input type="text" name="asset_code" class="w-full px-3 py-2 rounded-lg border border-slate-300 uppercase"></div>
                <div>
                    <label class="block font-semibold mb-1"><?= esc(pms_t('Kategori', 'Category')) ?></label>
                    <select name="category" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <?php foreach (['HVAC', 'ELECTRICAL', 'PLUMBING', 'ELEVATOR', 'KITCHEN', 'IT_NETWORK', 'BUILDING', 'FIRE_SAFETY', 'OTHER'] as $cat): ?><option value="<?= esc($cat) ?>"><?= esc($assetCategoryLabels[$cat] ?? $cat) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="sm:col-span-2"><label class="block font-semibold mb-1"><?= esc(pms_t('Nama Aset *', 'Asset Name *')) ?></label><input type="text" name="name" required placeholder="<?= esc(pms_t('Contoh: AC Split Daikin 1.5 PK / Genset 250 kVA', 'e.g., Daikin 1.5 HP Split AC / 250 kVA Generator')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('Merk / Brand', 'Brand')) ?></label><input type="text" name="brand" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('No. Seri', 'Serial No.')) ?></label><input type="text" name="serial_no" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div>
                    <label class="block font-semibold mb-1"><?= esc(pms_t('Kamar (Jika di Kamar)', 'Room (If in Room)')) ?></label>
                    <select name="room_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('-- Bukan Kamar --', '-- Not a Room --')) ?></option>
                        <?php foreach ($rooms as $r): ?><option value="<?= (int) $r['id'] ?>"><?= esc(pms_t('Kamar', 'Room')) ?> <?= esc($r['room_number']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold mb-1"><?= esc(pms_t('Venue (Jika di Function Room)', 'Venue (If in Function Room)')) ?></label>
                    <select name="venue_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value=""><?= esc(pms_t('-- Bukan Venue --', '-- Not a Venue --')) ?></option>
                        <?php foreach ($venues as $v): ?><option value="<?= (int) $v['id'] ?>"><?= esc($v['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('Lokasi Detail', 'Location Detail')) ?></label><input type="text" name="location_detail" placeholder="Rooftop / Basement" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('Vendor / Supplier', 'Vendor / Supplier')) ?></label><input type="text" name="vendor_name" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('Tanggal Beli', 'Purchase Date')) ?></label><input type="date" name="purchase_date" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
                <div><label class="block font-semibold mb-1"><?= esc(pms_t('Garansi Berakhir', 'Warranty Expiry')) ?></label><input type="date" name="warranty_expiry" class="w-full px-3 py-2 rounded-lg border border-slate-300"></div>
            </div>
            <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
                <button type="button" onclick="document.getElementById('modalAddAsset').classList.add('hidden')" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></button>
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><?= esc(pms_t('Simpan Aset', 'Save Asset')) ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
