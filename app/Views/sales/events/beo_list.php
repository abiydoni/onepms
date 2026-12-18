<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-file-signature mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>
    <?php if (session('error')): ?>
        <div class="bg-rose-50 border border-rose-200 text-rose-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('error')) ?></div>
    <?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Terbitkan Banquet Event Order (BEO) Baru</h3>
        <form method="post" action="<?= base_url('sales/beo-list/store') ?>" class="space-y-3 text-xs">
            <?= csrf_field() ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold mb-1">Pilih Booking Event *</label>
                    <select name="banquet_booking_id" required class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white">
                        <option value="">-- Pilih Booking Banquet --</option>
                        <?php foreach ($bookings as $bk): ?>
                            <option value="<?= (int) $bk['id'] ?>" <?= (int) $bk['id'] === $preselectId ? 'selected' : '' ?>>
                                [<?= esc($bk['booking_no']) ?>] <?= esc($bk['event_name']) ?> — <?= esc($bk['venue_name']) ?> (<?= esc($bk['event_date']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex items-end">
                    <label class="inline-flex items-center gap-2 p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 font-semibold cursor-pointer w-full">
                        <input type="checkbox" name="auto_create_eng_wo" value="1" checked class="rounded">
                        <span>Otomatis kirim Work Order setup AV/AC ke Engineering</span>
                    </label>
                </div>
                <div><label class="block font-semibold mb-1">Instruksi Setup Ruang (Banquet/HK)</label><textarea name="room_setup_notes" rows="2" placeholder="Meja registrasi, kursi teater, karpet merah..." class="w-full px-3 py-2 rounded-lg border border-slate-300"></textarea></div>
                <div><label class="block font-semibold mb-1">Instruksi F&amp;B / Kitchen</label><textarea name="fnb_menu_notes" rows="2" placeholder="Coffee break 10:00, Lunch buffet 12:00..." class="w-full px-3 py-2 rounded-lg border border-slate-300"></textarea></div>
                <div><label class="block font-semibold mb-1">Instruksi Engineering (Sound / Lighting / AC)</label><textarea name="av_engineering_notes" rows="2" placeholder="2 Mic wireless, LCD projector, AC dingin jam 07:30..." class="w-full px-3 py-2 rounded-lg border border-slate-300"></textarea></div>
                <div><label class="block font-semibold mb-1">Instruksi Front Office (Signage / VIP)</label><textarea name="front_office_notes" rows="2" placeholder="Welcome signage di lobby, parkir VIP..." class="w-full px-3 py-2 rounded-lg border border-slate-300"></textarea></div>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-paper-plane mr-1"></i>Terbitkan BEO</button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">No. BEO</th>
                        <th class="px-4 py-3">Event &amp; Venue</th>
                        <th class="px-4 py-3">Jadwal &amp; Pax</th>
                        <th class="px-4 py-3 text-center">Integrasi Engineering WO</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($beos)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada BEO diterbitkan.</td></tr>
                    <?php else: foreach ($beos as $beo): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono font-bold text-indigo-600"><?= esc($beo['beo_no']) ?></td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($beo['event_name']) ?></div>
                                <div class="text-[11px] text-slate-500"><?= esc($beo['venue_name']) ?> &bull; <?= esc($beo['client_name']) ?></div>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($beo['event_date']) ?> (<?= esc(substr((string) $beo['start_time'], 0, 5)) ?>) &bull; <?= (int) $beo['guaranteed_pax'] ?> pax</td>
                            <td class="px-4 py-3 text-center">
                                <?php if (! empty($beo['wo_no'])): ?>
                                    <a href="<?= base_url('engineering/wo-list') ?>" class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-mono font-bold text-[10px] border border-emerald-200">
                                        <?= esc($beo['wo_no']) ?> (<?= esc($beo['wo_status']) ?>)
                                    </a>
                                <?php else: ?>
                                    <form method="post" action="<?= base_url('sales/beo-list/create-wo/' . $beo['id']) ?>" class="inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="px-2 py-1 rounded bg-amber-50 hover:bg-amber-100 text-amber-800 font-semibold text-[11px]">
                                            <i class="fa-solid fa-wrench mr-1"></i>Kirim WO Engineering
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-bold text-[10px]"><?= esc($beo['status']) ?></span></td>
                            <td class="px-4 py-3 text-right">
                                <a href="<?= base_url('sales/beo-list/print/' . $beo['id']) ?>" target="_blank" class="px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 text-white font-semibold"><i class="fa-solid fa-print mr-1"></i>Cetak BEO</a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
