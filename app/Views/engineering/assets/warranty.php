<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-shield-halved mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$warrantyStateLabels = [
    'ACTIVE'      => pms_t('AKTIF', 'ACTIVE'),
    'EXPIRING'    => pms_t('SEGERA HABIS', 'EXPIRING'),
    'EXPIRED'     => pms_t('HABIS', 'EXPIRED'),
    'NO_WARRANTY' => pms_t('TANPA GARANSI', 'NO WARRANTY'),
];
$conditionLabels = [
    'GOOD'              => pms_t('Baik (GOOD)', 'Good'),
    'FAIR'              => pms_t('Cukup (FAIR)', 'Fair'),
    'NEEDS_REPAIR'      => pms_t('Perlu Perbaikan', 'Needs Repair'),
    'UNDER_MAINTENANCE' => pms_t('Dalam Perawatan', 'Under Maintenance'),
    'RETIRED'           => pms_t('Tidak Aktif / Afkir', 'Retired'),
];
?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <a href="<?= base_url('engineering/asset-warranty?filter=active') ?>" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm hover:border-emerald-400"><div class="text-[11px] font-bold text-slate-500 uppercase"><?= esc(pms_t('Garansi Aktif', 'Active Warranty')) ?></div><div class="text-xl font-extrabold text-emerald-600 mt-1"><?= (int) $kpi['active'] ?></div></a>
        <a href="<?= base_url('engineering/asset-warranty?filter=expiring') ?>" class="bg-white p-4 rounded-xl border border-amber-200 shadow-sm hover:border-amber-400"><div class="text-[11px] font-bold text-amber-700 uppercase"><?= esc(pms_t('Segera Habis (≤60 hr)', 'Expiring Soon (≤60d)')) ?></div><div class="text-xl font-extrabold text-amber-600 mt-1"><?= (int) $kpi['expiring'] ?></div></a>
        <a href="<?= base_url('engineering/asset-warranty?filter=expired') ?>" class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm hover:border-rose-400"><div class="text-[11px] font-bold text-slate-500 uppercase"><?= esc(pms_t('Garansi Habis', 'Warranty Expired')) ?></div><div class="text-xl font-extrabold text-rose-600 mt-1"><?= (int) $kpi['expired'] ?></div></a>
        <a href="<?= base_url('engineering/asset-warranty?filter=repair') ?>" class="bg-white p-4 rounded-xl border border-rose-200 bg-rose-50/40 shadow-sm"><div class="text-[11px] font-bold text-rose-700 uppercase"><?= esc(pms_t('Perlu Perbaikan', 'Needs Repair')) ?></div><div class="text-xl font-extrabold text-rose-700 mt-1"><?= (int) $kpi['needs_repair'] ?></div></a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('Aset & Vendor', 'Asset & Vendor')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Lokasi', 'Location')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Status Garansi', 'Warranty Status')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Update Kondisi & Garansi', 'Update Condition & Warranty')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($assets)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Tidak ada aset pada filter ini.', 'No assets match this filter.')) ?></td></tr>
                    <?php else: foreach ($assets as $a): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($a['name']) ?> <span class="font-mono text-blue-600 text-[11px]">(<?= esc($a['asset_code']) ?>)</span></div>
                                <div class="text-[11px] text-slate-500">Vendor: <?= esc($a['vendor_name'] ?: '-') ?> <?= $a['vendor_phone'] ? '· ' . esc($a['vendor_phone']) : '' ?></div>
                            </td>
                            <td class="px-4 py-3"><?= $a['room_number'] ? esc(pms_t('Kamar', 'Room')) . ' ' . esc($a['room_number']) : ($a['venue_name'] ? esc($a['venue_name']) : esc($a['location_detail'] ?: '-')) ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $a['warranty_state'] === 'ACTIVE' ? 'bg-emerald-100 text-emerald-700' : ($a['warranty_state'] === 'EXPIRING' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') ?>"><?= esc($warrantyStateLabels[$a['warranty_state']] ?? $a['warranty_state']) ?></span>
                                <div class="text-[10px] font-mono text-slate-400 mt-0.5"><?= esc($a['warranty_expiry'] ?: '-') ?></div>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url('engineering/asset-warranty/update/' . $a['id']) ?>" class="inline-flex items-center gap-1.5">
                                    <?= csrf_field() ?>
                                    <select name="condition_status" class="px-2 py-1 rounded border border-slate-300 text-[11px] bg-white">
                                        <?php foreach (['GOOD', 'FAIR', 'NEEDS_REPAIR', 'UNDER_MAINTENANCE', 'RETIRED'] as $cs): ?>
                                            <option value="<?= esc($cs) ?>" <?= $a['condition_status'] === $cs ? 'selected' : '' ?>><?= esc($conditionLabels[$cs] ?? $cs) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-blue-600 text-white font-semibold"><?= esc(pms_t('Simpan', 'Save')) ?></button>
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
