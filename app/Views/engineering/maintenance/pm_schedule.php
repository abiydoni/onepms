<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-calendar-check mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Tambah Jadwal Preventive Maintenance</h3>
        <form method="post" action="<?= base_url('engineering/pm-schedule/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <?= csrf_field() ?>
            <input type="text" name="title" required placeholder="Contoh: Service AC Chiller Bulanan" class="sm:col-span-2 px-3 py-2 rounded-lg border border-slate-300">
            <select name="frequency" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <?php foreach (['DAILY', 'WEEKLY', 'MONTHLY', 'QUARTERLY', 'SEMI_ANNUAL', 'ANNUAL'] as $f): ?><option value="<?= esc($f) ?>" <?= $f === 'MONTHLY' ? 'selected' : '' ?>><?= esc($f) ?></option><?php endforeach; ?>
            </select>
            <input type="date" name="next_due_date" value="<?= esc($businessDate) ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <select name="asset_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Kaitkan Aset (Opsional) --</option>
                <?php foreach ($assets as $a): ?><option value="<?= (int) $a['id'] ?>">[<?= esc($a['asset_code']) ?>] <?= esc($a['name']) ?></option><?php endforeach; ?>
            </select>
            <select name="room_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Kaitkan Kamar (Opsional) --</option>
                <?php foreach ($rooms as $r): ?><option value="<?= (int) $r['id'] ?>">Kamar <?= esc($r['room_number']) ?></option><?php endforeach; ?>
            </select>
            <select name="assigned_to" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Teknisi PIC --</option>
                <?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"><?= esc($u['full_name']) ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Simpan Jadwal</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Kode &amp; Tugas PM</th>
                        <th class="px-4 py-3">Aset / Lokasi</th>
                        <th class="px-4 py-3 text-center">Frekuensi</th>
                        <th class="px-4 py-3 text-center">Jadwal Berikutnya</th>
                        <th class="px-4 py-3">WO Terakhir</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($schedules)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada jadwal preventive maintenance.</td></tr>
                    <?php else: foreach ($schedules as $s):
                        $overdue = ($s['next_due_date'] && $s['next_due_date'] <= $businessDate);
                    ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900"><?= esc($s['title']) ?></div>
                                <div class="text-[11px] font-mono text-slate-400"><?= esc($s['pm_code']) ?> &bull; PIC: <?= esc($s['assigned_name'] ?: '-') ?></div>
                            </td>
                            <td class="px-4 py-3 text-slate-700"><?= esc($s['asset_name'] ?: ($s['room_number'] ? 'Kamar ' . $s['room_number'] : ($s['venue_name'] ?: ($s['location_detail'] ?: '-')))) ?></td>
                            <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px]"><?= esc($s['frequency']) ?></span></td>
                            <td class="px-4 py-3 text-center font-mono font-bold <?= $overdue ? 'text-rose-600' : 'text-emerald-700' ?>">
                                <?= esc($s['next_due_date']) ?> <?= $overdue ? '(Jatuh Tempo)' : '' ?>
                            </td>
                            <td class="px-4 py-3 font-mono text-[11px] text-blue-600"><?= esc($s['last_wo_no'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <form method="post" action="<?= base_url('engineering/pm-schedule/generate/' . $s['id']) ?>" class="inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="px-2.5 py-1 rounded bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold"><i class="fa-solid fa-wrench mr-1"></i>Generate WO</button>
                                </form>
                                <form method="post" action="<?= base_url('engineering/pm-schedule/delete/' . $s['id']) ?>" class="inline" onsubmit="return confirm('Hapus jadwal PM ini?')">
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
