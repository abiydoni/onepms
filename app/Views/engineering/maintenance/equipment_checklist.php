<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-clipboard-check mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Catat Inspeksi / Checklist Peralatan</h3>
        <form method="post" action="<?= base_url('engineering/equipment-checklist/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <?= csrf_field() ?>
            <input type="date" name="check_date" value="<?= esc($date) ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <select name="shift" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="morning">Shift Pagi</option>
                <option value="afternoon">Shift Siang</option>
                <option value="night">Shift Malam</option>
            </select>
            <select name="asset_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Pilih Aset (Opsional) --</option>
                <?php foreach ($assets as $a): ?><option value="<?= (int) $a['id'] ?>">[<?= esc($a['asset_code']) ?>] <?= esc($a['name']) ?></option><?php endforeach; ?>
            </select>
            <input type="text" name="equipment_name" placeholder="Nama Peralatan (jika manual)" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="area" placeholder="Area (mis. Ruang Pompa / Rooftop)" class="px-3 py-2 rounded-lg border border-slate-300">
            <input type="text" name="reading_value" placeholder="Nilai Bacaan (mis. 220V / 4.2 Bar)" class="px-3 py-2 rounded-lg border border-slate-300">
            <select name="status" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="NORMAL">NORMAL</option>
                <option value="WARNING">WARNING</option>
                <option value="FAULT">FAULT (Rusak)</option>
            </select>
            <div class="flex items-center gap-2">
                <label class="inline-flex items-center gap-1 text-[11px] font-semibold"><input type="checkbox" name="auto_wo" value="1" checked>Auto WO jika FAULT</label>
                <button type="submit" class="flex-1 px-3 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold">Simpan</button>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between">
            <span class="font-bold text-xs text-slate-800">Log Checklist Tanggal <?= esc($date) ?></span>
            <form method="get" action="<?= base_url('engineering/equipment-checklist') ?>"><input type="date" name="date" value="<?= esc($date) ?>" onchange="this.form.submit()" class="px-2.5 py-1 rounded border border-slate-300 text-xs"></form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr><th class="px-4 py-2.5">Shift</th><th class="px-4 py-2.5">Peralatan &amp; Area</th><th class="px-4 py-2.5">Bacaan</th><th class="px-4 py-2.5 text-center">Status</th><th class="px-4 py-2.5">Pemeriksa &amp; WO</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($items)): ?>
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">Belum ada checklist dicatat pada tanggal ini.</td></tr>
                    <?php else: foreach ($items as $it): ?>
                        <tr>
                            <td class="px-4 py-3 capitalize font-semibold"><?= esc($it['shift']) ?></td>
                            <td class="px-4 py-3"><div class="font-bold text-slate-900"><?= esc($it['equipment_name']) ?></div><div class="text-[11px] text-slate-400"><?= esc($it['area'] ?: '-') ?></div></td>
                            <td class="px-4 py-3 font-mono"><?= esc($it['reading_value'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $it['status'] === 'NORMAL' ? 'bg-emerald-100 text-emerald-700' : ($it['status'] === 'FAULT' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800') ?>"><?= esc($it['status']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                <?= esc($it['checker_name'] ?: '-') ?>
                                <?php if ($it['wo_no']): ?><a href="<?= base_url('engineering/wo-list') ?>" class="ml-1.5 px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-mono font-bold text-[10px]"><?= esc($it['wo_no']) ?></a><?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
