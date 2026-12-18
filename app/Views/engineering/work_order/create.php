<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-screwdriver-wrench mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="max-w-3xl bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
    <?php if (session('error')): ?>
        <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= base_url('engineering/wo-create/store') ?>" class="space-y-4 text-xs">
        <?= csrf_field() ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block font-semibold text-slate-700 mb-1">Judul Kerusakan / Pekerjaan *</label>
                <input type="text" name="title" required placeholder="Contoh: AC Kamar 102 tidak dingin / Lampu lobby mati" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kategori</label>
                <select name="category" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <?php foreach (['ELECTRICAL', 'PLUMBING', 'HVAC', 'CARPENTRY', 'PAINTING', 'IT_AV', 'APPLIANCE', 'EVENT_SETUP', 'OTHER'] as $cat): ?>
                        <option value="<?= esc($cat) ?>"><?= esc($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Prioritas</label>
                <select name="priority" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value="LOW">LOW</option>
                    <option value="MEDIUM" selected>MEDIUM</option>
                    <option value="HIGH">HIGH</option>
                    <option value="URGENT">URGENT</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Sumber Laporan</label>
                <select name="source_module" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <?php foreach (['ENGINEERING', 'HOUSEKEEPING', 'FRONT_OFFICE', 'SALES_BEO', 'FNB'] as $src): ?>
                        <option value="<?= esc($src) ?>" <?= $preSource === $src ? 'selected' : '' ?>><?= esc($src) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Target Selesai (Due Date)</label>
                <input type="date" name="due_date" value="<?= esc($businessDate) ?>" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Kamar (Jika Lokasi Kamar)</label>
                <select name="room_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value="">-- Bukan Kamar --</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= (int) $r['id'] ?>" <?= (int) $r['id'] === $preRoomId ? 'selected' : '' ?>>Kamar <?= esc($r['room_number']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Ruang Function / Venue (Opsional)</label>
                <select name="venue_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value="">-- Bukan Venue --</option>
                    <?php foreach ($venues as $v): ?>
                        <option value="<?= (int) $v['id'] ?>" <?= (int) $v['id'] === $preVenueId ? 'selected' : '' ?>><?= esc($v['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Aset Terkait (Opsional)</label>
                <select name="asset_id" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value="">-- Tidak Ada Aset Spesifik --</option>
                    <?php foreach ($assets as $a): ?>
                        <option value="<?= (int) $a['id'] ?>" <?= (int) $a['id'] === $preAssetId ? 'selected' : '' ?>>[<?= esc($a['asset_code']) ?>] <?= esc($a['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Teknisi Penanggung Jawab</label>
                <select name="assigned_to" class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                    <option value="">-- Pilih Teknisi --</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= (int) $u['id'] ?>"><?= esc($u['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Detail Lokasi Tambahan</label>
                <input type="text" name="location_detail" placeholder="Mis. Koridor Lt. 2 / Kitchen" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Estimasi Biaya (Rp)</label>
                <input type="number" name="estimated_cost" min="0" value="0" class="w-full px-3 py-2 rounded-lg border border-slate-300">
            </div>
        </div>

        <label class="flex items-center gap-2.5 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 font-semibold cursor-pointer">
            <input type="checkbox" name="set_room_ooo" value="1" class="rounded text-rose-600">
            <span>Otomatis set kamar menjadi <strong>OOO (Out of Order)</strong> di Front Office &amp; Housekeeping (otomatis dirilis ke Vacant Dirty saat WO selesai)</span>
        </label>

        <div>
            <label class="block font-semibold text-slate-700 mb-1">Deskripsi Kerusakan</label>
            <textarea name="description" rows="3" class="w-full px-3 py-2 rounded-lg border border-slate-300"></textarea>
        </div>

        <div class="pt-3 border-t border-slate-200 flex justify-end gap-2">
            <a href="<?= base_url('engineering/wo-list') ?>" class="px-4 py-2 rounded-lg bg-slate-100 text-slate-700 font-semibold">Batal</a>
            <button type="submit" class="px-5 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-paper-plane mr-1"></i>Buat Work Order</button>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
