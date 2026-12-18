<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-door-closed mr-2 text-rose-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-rose-50 border border-rose-200 rounded-xl px-4 py-2.5 text-xs text-rose-900 flex flex-wrap items-center justify-between gap-2">
        <span><i class="fa-solid fa-link mr-1.5"></i>Terintegrasi penuh dengan <strong>Front Office &amp; Housekeeping Room Status</strong> (`pms_rooms`, `pms_room_blocks`, &amp; `pms_hk_tasks`). Saat kamar dirilis, otomatis jadi <strong>Vacant Dirty (VD)</strong> &amp; masuk antrian Housekeeping.</span>
        <a href="<?= base_url('housekeeping/status') ?>" class="font-bold underline">Buka Status Kamar HK &rarr;</a>
    </div>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Blokir Kamar untuk Perawatan (OOO / OOI)</h3>
        <form method="post" action="<?= base_url('engineering/room-maintenance/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
            <?= csrf_field() ?>
            <select name="room_id" required class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Kamar * --</option>
                <?php foreach ($rooms as $r): ?>
                    <option value="<?= (int) $r['id'] ?>">Kamar <?= esc($r['room_number']) ?> (<?= esc($r['status_code']) ?> · <?= esc($r['room_type_name']) ?>)</option>
                <?php endforeach; ?>
            </select>
            <select name="block_type" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="OOO">OOO (Out of Order)</option>
                <option value="OOI">OOI (Out of Inventory)</option>
            </select>
            <input type="text" name="reason" required placeholder="Alasan perbaikan (mis. Pipa bocor)..." class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="date" name="end_date" value="<?= date('Y-m-d', strtotime($businessDate . ' +2 days')) ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <div class="flex items-center gap-2">
                <label class="inline-flex items-center gap-1 text-[11px] font-semibold"><input type="checkbox" name="create_wo" value="1" checked>+ WO</label>
                <button type="submit" class="flex-1 px-3 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold">Set OOO</button>
            </div>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Blocked Rooms -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800">Kamar Sedang OOO / OOI (<?= count($blockedRooms) ?>)</div>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200">
                    <tr><th class="px-4 py-2.5">Kamar</th><th class="px-4 py-2.5">Tipe &amp; Alasan</th><th class="px-4 py-2.5">WO</th><th class="px-4 py-2.5 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($blockedRooms)): ?>
                        <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Tidak ada kamar yang sedang diblokir OOO/OOI.</td></tr>
                    <?php else: foreach ($blockedRooms as $b): ?>
                        <tr>
                            <td class="px-4 py-3 font-bold text-slate-900">Kamar <?= esc($b['room_number']) ?><div class="text-[10px] font-normal text-slate-400"><?= esc($b['room_type_name']) ?></div></td>
                            <td class="px-4 py-3"><span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-bold text-[10px] mr-1"><?= esc($b['block_type']) ?></span><?= esc($b['reason']) ?></td>
                            <td class="px-4 py-3 font-mono text-[11px] text-blue-600"><?= esc($b['wo_no'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-right">
                                <form method="post" action="<?= base_url('engineering/room-maintenance/release/' . $b['id']) ?>" onsubmit="return confirm('Rilis kamar ini ke Vacant Dirty (VD) dan kirim ke Housekeeping?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white font-semibold">Release &rarr; HK</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Room WOs -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b border-slate-200 font-bold text-xs text-slate-800">Work Order Kamar Aktif (<?= count($roomWos) ?>)</div>
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 text-[11px] border-b border-slate-200">
                    <tr><th class="px-4 py-2.5">Kamar</th><th class="px-4 py-2.5">No. WO &amp; Keluhan</th><th class="px-4 py-2.5">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($roomWos)): ?>
                        <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400">Tidak ada WO kamar yang terbuka.</td></tr>
                    <?php else: foreach ($roomWos as $rw): ?>
                        <tr>
                            <td class="px-4 py-3 font-bold">Kamar <?= esc($rw['room_number']) ?> <span class="text-[10px] text-slate-400">(<?= esc($rw['room_status']) ?>)</span></td>
                            <td class="px-4 py-3"><span class="font-mono text-blue-600 font-bold"><?= esc($rw['wo_no']) ?></span> — <?= esc($rw['title']) ?></td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]"><?= esc($rw['status']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
