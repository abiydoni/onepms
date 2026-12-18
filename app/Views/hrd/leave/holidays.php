<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-calendar-day mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?><div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div><?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form method="post" action="<?= base_url('hrd/holidays/store') ?>" class="grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
            <?= csrf_field() ?>
            <input type="date" name="holiday_date" required class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="name" required placeholder="Nama Hari Libur (mis. Hari Kemerdekaan RI)" class="px-3 py-2 rounded-lg border border-slate-300">
            <select name="holiday_type" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="NATIONAL">Libur Nasional</option><option value="JOINT_LEAVE">Cuti Bersama</option><option value="HOTEL_EVENT">Event Hotel</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Tambah</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Hari Libur</th><th class="px-4 py-3 text-center">Kategori</th><th class="px-4 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($holidays)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400">Belum ada hari libur terdaftar.</td></tr>
                <?php else: foreach ($holidays as $h): ?>
                    <tr>
                        <td class="px-4 py-3 font-mono font-bold text-blue-600"><?= esc($h['holiday_date']) ?></td>
                        <td class="px-4 py-3 font-semibold text-slate-900"><?= esc($h['name']) ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded bg-rose-50 text-rose-700 font-bold text-[10px]"><?= esc($h['holiday_type']) ?></span></td>
                        <td class="px-4 py-3 text-right">
                            <form method="post" action="<?= base_url('hrd/holidays/delete/' . $h['id']) ?>" class="inline"><?= csrf_field() ?><button type="submit" class="px-2 py-1 rounded bg-rose-50 text-rose-600"><i class="fa-solid fa-trash"></i></button></form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
