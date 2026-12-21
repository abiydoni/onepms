<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-screwdriver-wrench mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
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
$sourceLabels = [
    'ENGINEERING'  => pms_t('Engineering', 'Engineering'),
    'HOUSEKEEPING' => pms_t('Housekeeping', 'Housekeeping'),
    'FRONT_OFFICE' => pms_t('Front Office', 'Front Office'),
    'SALES_BEO'    => pms_t('Sales & BEO', 'Sales & BEO'),
    'FNB'          => pms_t('F&B', 'F&B'),
];
?>
<div class="max-w-3xl bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
    <?php if (session('error')): ?>
        <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= base_url('engineering/wo-create/store') ?>" class="space-y-4 text-xs">
        <?= csrf_field() ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1"><?= esc(pms_t('Judul Kerusakan / Pekerjaan *', 'Issue / Work Title *')) ?></label>
                <input type="text" name="title" required placeholder="<?= esc(pms_t('Contoh: AC Kamar 102 tidak dingin / Lampu lobby mati', 'e.g., Room 102 AC not cooling / Lobby light out')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1"><?= esc(pms_t('Kategori', 'Category')) ?></label>
                <select name="category" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <?php foreach (['ELECTRICAL', 'PLUMBING', 'HVAC', 'CARPENTRY', 'PAINTING', 'IT_AV', 'APPLIANCE', 'EVENT_SETUP', 'OTHER'] as $cat): ?>
                        <option value="<?= esc($cat) ?>"><?= esc($categoryLabels[$cat] ?? $cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1"><?= esc(pms_t('Prioritas', 'Priority')) ?></label>
                <select name="priority" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value="LOW"><?= esc(pms_t('Rendah (LOW)', 'Low')) ?></option>
                    <option value="MEDIUM" selected><?= esc(pms_t('Sedang (MEDIUM)', 'Medium')) ?></option>
                    <option value="HIGH"><?= esc(pms_t('Tinggi (HIGH)', 'High')) ?></option>
                    <option value="URGENT"><?= esc(pms_t('Urgent (URGENT)', 'Urgent')) ?></option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1"><?= esc(pms_t('Sumber Laporan', 'Report Source')) ?></label>
                <select name="source_module" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <?php foreach (['ENGINEERING', 'HOUSEKEEPING', 'FRONT_OFFICE', 'SALES_BEO', 'FNB'] as $src): ?>
                        <option value="<?= esc($src) ?>" <?= $preSource === $src ? 'selected' : '' ?>><?= esc($sourceLabels[$src] ?? $src) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1"><?= esc(pms_t('Target Selesai (Due Date)', 'Target Completion (Due Date)')) ?></label>
                <input type="date" name="due_date" value="<?= esc($businessDate) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1"><?= esc(pms_t('Kamar (Jika Lokasi Kamar)', 'Room (If Room Location)')) ?></label>
                <select name="room_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= esc(pms_t('-- Bukan Kamar --', '-- Not a Room --')) ?></option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= (int) $r['id'] ?>" <?= (int) $r['id'] === $preRoomId ? 'selected' : '' ?>><?= esc(pms_t('Kamar', 'Room')) ?> <?= esc($r['room_number']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1"><?= esc(pms_t('Ruang Function / Venue (Opsional)', 'Function Room / Venue (Optional)')) ?></label>
                <select name="venue_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= esc(pms_t('-- Bukan Venue --', '-- Not a Venue --')) ?></option>
                    <?php foreach ($venues as $v): ?>
                        <option value="<?= (int) $v['id'] ?>" <?= (int) $v['id'] === $preVenueId ? 'selected' : '' ?>><?= esc($v['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1"><?= esc(pms_t('Aset Terkait (Opsional)', 'Related Asset (Optional)')) ?></label>
                <select name="asset_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= esc(pms_t('-- Tidak Ada Aset Spesifik --', '-- No Specific Asset --')) ?></option>
                    <?php foreach ($assets as $a): ?>
                        <option value="<?= (int) $a['id'] ?>" <?= (int) $a['id'] === $preAssetId ? 'selected' : '' ?>>[<?= esc($a['asset_code']) ?>] <?= esc($a['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1"><?= esc(pms_t('Teknisi Penanggung Jawab', 'Assigned Technician')) ?></label>
                <select name="assigned_to" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value=""><?= esc(pms_t('-- Pilih Teknisi --', '-- Select Technician --')) ?></option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= (int) $u['id'] ?>"><?= esc($u['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1"><?= esc(pms_t('Detail Lokasi Tambahan', 'Additional Location Detail')) ?></label>
                <input type="text" name="location_detail" placeholder="<?= esc(pms_t('Mis. Koridor Lt. 2 / Kitchen', 'e.g., 2nd Floor Corridor / Kitchen')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1"><?= esc(pms_t('Estimasi Biaya (Rp)', 'Estimated Cost (Rp)')) ?></label>
                <input type="number" name="estimated_cost" min="0" value="0" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
        </div>

        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 font-semibold cursor-pointer">
            <input type="checkbox" name="set_room_ooo" value="1" class="rounded text-rose-600">
            <span><?= pms_t(
                'Otomatis set kamar menjadi <strong>OOO (Out of Order)</strong> di Front Office &amp; Housekeeping (otomatis dirilis ke Vacant Dirty saat WO selesai)',
                'Automatically set room to <strong>OOO (Out of Order)</strong> in Front Office &amp; Housekeeping (auto-released to Vacant Dirty when WO is completed)'
            ) ?></span>
        </label>

        <div>
            <label class="block font-semibold text-slate-700 mb-1"><?= esc(pms_t('Deskripsi Kerusakan', 'Issue Description')) ?></label>
            <textarea name="description" rows="3" placeholder="<?= esc(pms_t('Jelaskan detail kendala atau pekerjaan...', 'Describe the issue or required work...')) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300"></textarea>
        </div>

        <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
            <a href="<?= base_url('engineering/wo-list') ?>" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-semibold"><?= esc(pms_t('Batal', 'Cancel')) ?></a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-paper-plane mr-1"></i><?= esc(pms_t('Buat Work Order', 'Create Work Order')) ?></button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
