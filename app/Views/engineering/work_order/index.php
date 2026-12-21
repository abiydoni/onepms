<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-wrench mr-2 text-amber-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$priorityLabels = [
    'URGENT' => pms_t('Urgent', 'Urgent'),
    'HIGH'   => pms_t('Tinggi', 'High'),
    'MEDIUM' => pms_t('Sedang', 'Medium'),
    'LOW'    => pms_t('Rendah', 'Low'),
];
$sourceLabels = [
    'ENGINEERING'  => pms_t('Engineering', 'Engineering'),
    'HOUSEKEEPING' => pms_t('Housekeeping', 'Housekeeping'),
    'FRONT_OFFICE' => pms_t('Front Office', 'Front Office'),
    'SALES_BEO'    => pms_t('Sales & BEO', 'Sales & BEO'),
    'PM_SCHEDULE'  => pms_t('Jadwal PM', 'PM Schedule'),
    'FNB'          => pms_t('F&B', 'F&B'),
];
$statusLabels = [
    'OPEN'         => pms_t('Terbuka', 'Open'),
    'IN_PROGRESS'  => pms_t('Dikerjakan', 'In Progress'),
    'WAITING_PART' => pms_t('Tunggu Sparepart', 'Waiting Part'),
    'COMPLETED'    => pms_t('Selesai', 'Completed'),
    'CANCELLED'    => pms_t('Dibatalkan', 'Cancelled'),
];
$categoryLabels = [
    'ELECTRICAL'  => pms_t('Listrik', 'Electrical'),
    'PLUMBING'    => pms_t('Plumbing / Air', 'Plumbing'),
    'HVAC'        => pms_t('HVAC / AC', 'HVAC / AC'),
    'CARPENTRY'   => pms_t('Pertukangan', 'Carpentry'),
    'PAINTING'    => pms_t('Pengecatan', 'Painting'),
    'IT_AV'       => pms_t('IT & AV', 'IT & AV'),
    'APPLIANCE'   => pms_t('Peralatan', 'Appliance'),
    'EVENT_SETUP' => pms_t('Setup Event', 'Event Setup'),
    'OTHER'       => pms_t('Lainnya', 'Other'),
];
?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <!-- KPI -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm"><div class="text-[11px] font-bold text-slate-500 uppercase"><?= esc(pms_t('WO Terbuka', 'Open WO')) ?></div><div class="text-xl font-extrabold text-amber-600 mt-1"><?= (int) $kpi['open'] ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm"><div class="text-[11px] font-bold text-slate-500 uppercase"><?= esc(pms_t('Sedang Dikerjakan', 'In Progress')) ?></div><div class="text-xl font-extrabold text-blue-600 mt-1"><?= (int) $kpi['in_progress'] ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm"><div class="text-[11px] font-bold text-slate-500 uppercase"><?= esc(pms_t('Menunggu Sparepart', 'Waiting Sparepart')) ?></div><div class="text-xl font-extrabold text-indigo-600 mt-1"><?= (int) $kpi['waiting_part'] ?></div></div>
        <div class="bg-white p-4 rounded-xl border border-rose-200 bg-rose-50/40 shadow-sm"><div class="text-[11px] font-bold text-rose-600 uppercase"><?= esc(pms_t('Prioritas Urgent', 'Urgent Priority')) ?></div><div class="text-xl font-extrabold text-rose-700 mt-1"><?= (int) $kpi['urgent'] ?></div></div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-3.5 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <form method="get" action="<?= base_url('engineering/wo-list') ?>" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="q" value="<?= esc($filters['q']) ?>" placeholder="<?= esc(pms_t('Cari no WO, judul, kamar...', 'Search WO no., title, room...')) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 min-w-[180px]">
            <select name="priority" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
                <option value=""><?= esc(pms_t('Semua Prioritas', 'All Priorities')) ?></option>
                <?php foreach (['URGENT', 'HIGH', 'MEDIUM', 'LOW'] as $pr): ?><option value="<?= esc($pr) ?>" <?= $filters['priority'] === $pr ? 'selected' : '' ?>><?= esc($priorityLabels[$pr] ?? $pr) ?></option><?php endforeach; ?>
            </select>
            <select name="source" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white">
                <option value=""><?= esc(pms_t('Semua Sumber', 'All Sources')) ?></option>
                <?php foreach (['ENGINEERING', 'HOUSEKEEPING', 'FRONT_OFFICE', 'SALES_BEO', 'PM_SCHEDULE'] as $src): ?><option value="<?= esc($src) ?>" <?= $filters['source'] === $src ? 'selected' : '' ?>><?= esc($sourceLabels[$src] ?? $src) ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-800 text-white font-semibold"><?= esc(pms_t('Filter', 'Filter')) ?></button>
        </form>
        <div class="flex items-center gap-2">
            <a href="<?= base_url('engineering/wo-history') ?>" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold"><i class="fa-solid fa-clock-rotate-left mr-1"></i><?= esc(pms_t('Riwayat', 'History')) ?></a>
            <a href="<?= base_url('engineering/wo-create') ?>" class="px-3.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Buat Work Order', 'Create Work Order')) ?></a>
        </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3"><?= esc(pms_t('No. WO & Pekerjaan', 'WO No. & Job')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Lokasi / Aset / BEO', 'Location / Asset / BEO')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Prioritas & Sumber', 'Priority & Source')) ?></th>
                        <th class="px-4 py-3"><?= esc(pms_t('Teknisi & Tenggat', 'Technician & Due')) ?></th>
                        <th class="px-4 py-3 text-center"><?= esc(pms_t('Status', 'Status')) ?></th>
                        <th class="px-4 py-3 text-right"><?= esc(pms_t('Update Progres', 'Update Progress')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($workOrders)): ?>
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-400"><?= esc(pms_t('Tidak ada Work Order aktif saat ini.', 'No active Work Orders at the moment.')) ?></td></tr>
                    <?php else: foreach ($workOrders as $w):
                        $pBadge = match ($w['priority']) {
                            'URGENT' => 'bg-rose-100 text-rose-700',
                            'HIGH'   => 'bg-amber-100 text-amber-800',
                            'MEDIUM' => 'bg-blue-50 text-blue-700',
                            default  => 'bg-slate-100 text-slate-600',
                        };
                    ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($w['title']) ?></div>
                                <div class="text-[11px] font-mono text-blue-600"><?= esc($w['wo_no']) ?> &bull; <?= esc($categoryLabels[$w['category']] ?? $w['category']) ?></div>
                                <?php if ($w['description']): ?><div class="text-[11px] text-slate-500 mt-0.5 line-clamp-2"><?= esc($w['description']) ?></div><?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <?php if ($w['room_number']): ?><span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold"><?= esc(pms_t('Kamar', 'Room')) ?> <?= esc($w['room_number']) ?></span><?php endif; ?>
                                <?php if ($w['venue_name']): ?><span class="px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 font-bold"><?= esc($w['venue_name']) ?></span><?php endif; ?>
                                <?php if ($w['asset_code']): ?><div class="text-[11px] text-slate-600 mt-0.5"><?= esc(pms_t('Aset', 'Asset')) ?>: <?= esc($w['asset_code']) ?> — <?= esc($w['asset_name']) ?></div><?php endif; ?>
                                <?php if ($w['beo_no']): ?><div class="text-[11px] text-emerald-700 font-semibold mt-0.5">BEO: <?= esc($w['beo_no']) ?></div><?php endif; ?>
                                <?php if ($w['location_detail']): ?><div class="text-[11px] text-slate-400"><?= esc($w['location_detail']) ?></div><?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full font-bold text-[10px] <?= $pBadge ?>"><?= esc($priorityLabels[$w['priority']] ?? $w['priority']) ?></span>
                                <div class="text-[10px] text-slate-400 mt-1"><?= esc($sourceLabels[$w['source_module']] ?? $w['source_module']) ?></div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-800"><?= esc($w['technician_name'] ?: pms_t('Belum ditugaskan', 'Unassigned')) ?></div>
                                <div class="text-[11px] font-mono text-slate-400"><?= esc(pms_t('Tenggat', 'Due')) ?>: <?= esc($w['due_date'] ?: '-') ?></div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $w['status'] === 'IN_PROGRESS' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-800' ?>"><?= esc($statusLabels[$w['status']] ?? $w['status']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url('engineering/wo-list/update/' . $w['id']) ?>" class="inline-flex flex-wrap items-center justify-end gap-1">
                                    <?= csrf_field() ?>
                                    <select name="status" class="px-2 py-1 rounded border border-slate-300 text-[11px] bg-white">
                                        <?php foreach (['OPEN', 'IN_PROGRESS', 'WAITING_PART', 'COMPLETED', 'CANCELLED'] as $st): ?>
                                            <option value="<?= esc($st) ?>" <?= $w['status'] === $st ? 'selected' : '' ?>><?= esc($statusLabels[$st] ?? $st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold"><?= esc(pms_t('Simpan', 'Save')) ?></button>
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
