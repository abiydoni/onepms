<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-phone-volume mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-800 uppercase mb-3">Catat Aktivitas / Follow Up Baru</h3>
        <form method="post" action="<?= base_url('sales/activity/store') ?>" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <?= csrf_field() ?>
            <input type="text" name="subject" required placeholder="Subjek (mis. Kirim penawaran meeting)..." class="sm:col-span-2 px-3 py-2 rounded-lg border border-slate-300">
            <select name="activity_type" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <?php foreach (['CALL', 'EMAIL', 'MEETING', 'SITE_VISIT', 'PROPOSAL', 'FOLLOW_UP'] as $t): ?>
                    <option value="<?= esc($t) ?>"><?= esc($t) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="datetime-local" name="activity_date" value="<?= date('Y-m-d\TH:i') ?>" class="px-3 py-2 rounded-lg border border-slate-300">
            <select name="lead_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Kaitkan Prospek (Opsional) --</option>
                <?php foreach ($leads as $l): ?>
                    <option value="<?= (int) $l['id'] ?>">[<?= esc($l['lead_code']) ?>] <?= esc($l['title']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="fo_company_id" class="px-3 py-2 rounded-lg border border-slate-300 bg-white">
                <option value="">-- Kaitkan Corporate/TA (Opsional) --</option>
                <?php foreach ($companies as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="next_follow_up" title="Tanggal Follow Up Berikutnya" class="px-3 py-2 rounded-lg border border-slate-300">
            <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white font-semibold"><i class="fa-solid fa-plus mr-1"></i>Simpan Aktivitas</button>
        </form>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Tipe &amp; Subjek</th>
                        <th class="px-4 py-3">Prospek / Perusahaan</th>
                        <th class="px-4 py-3">Next Follow Up</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($activities)): ?>
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">Belum ada aktivitas sales tercatat.</td></tr>
                    <?php else: foreach ($activities as $a): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-mono text-[11px] text-slate-500"><?= esc($a['activity_date']) ?></td>
                            <td class="px-4 py-3">
                                <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px] mr-1"><?= esc($a['activity_type']) ?></span>
                                <span class="font-semibold text-slate-900"><?= esc($a['subject']) ?></span>
                                <?php if ($a['outcome']): ?><div class="text-[11px] text-slate-500 mt-0.5">Hasil: <?= esc($a['outcome']) ?></div><?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-slate-700"><?= esc($a['lead_title'] ?: ($a['company_name'] ?: '-')) ?></td>
                            <td class="px-4 py-3 font-mono text-[11px]"><?= esc($a['next_follow_up'] ?: '-') ?></td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $a['status'] === 'DONE' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>"><?= esc($a['status']) ?></span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <?php if ($a['status'] !== 'DONE'): ?>
                                    <form method="post" action="<?= base_url('sales/activity/update/' . $a['id']) ?>" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="status" value="DONE">
                                        <button type="submit" class="px-2 py-1 rounded bg-emerald-50 text-emerald-700 font-semibold hover:bg-emerald-100"><i class="fa-solid fa-check"></i> Selesai</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= base_url('sales/activity/delete/' . $a['id']) ?>" class="inline" onsubmit="return confirm('Hapus aktivitas ini?')">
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
