<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc(pms_t('Tingkat Hunian', 'Occupancy Rate')) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc(pms_t('Tingkat Hunian Kamar', 'Room Occupancy Rate')) ?> (<?= esc($businessDate) ?>)<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
        <?php foreach ($byStatus as $s): ?>
            <div class="bg-white rounded-2xl border border-slate-200 p-4 text-center shadow-sm">
                <div class="text-xs font-bold text-slate-500"><?= esc($s['code']) ?></div>
                <div class="text-2xl font-extrabold text-slate-900 my-1"><?= (int) $s['total'] ?></div>
                <div class="text-[11px] text-slate-400 truncate"><?= esc($s['name']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h3 class="text-sm font-bold text-slate-800"><?= esc(pms_t('Okupansi per Tipe Kamar', 'Occupancy by Room Type')) ?></h3>
        </div>
        <table class="w-full text-left text-xs">
            <thead class="bg-slate-50 text-slate-600 uppercase text-[11px] border-b border-slate-200">
                <tr>
                    <th class="px-4 py-3"><?= esc(pms_t('Tipe Kamar', 'Room Type')) ?></th>
                    <th class="px-4 py-3 text-center"><?= esc(pms_t('Terisi', 'Occupied')) ?></th>
                    <th class="px-4 py-3 text-center"><?= esc(pms_t('Total Kamar', 'Total Rooms')) ?></th>
                    <th class="px-4 py-3 text-right"><?= esc(pms_t('Okupansi (%)', 'Occupancy (%)')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php if (empty($byType)): ?>
                    <tr><td colspan="4" class="px-4 py-8 text-center text-slate-400"><?= esc(pms_t('Belum ada data tipe kamar.', 'No room type data yet.')) ?></td></tr>
                <?php else: foreach ($byType as $t):
                    $tot = (int) $t['total_rooms'];
                    $occ = (int) $t['occupied_rooms'];
                    $pct = $tot > 0 ? round(($occ / $tot) * 100, 1) : 0;
                ?>
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-800"><?= esc($t['room_type']) ?></td>
                        <td class="px-4 py-3 text-center font-bold text-blue-600"><?= $occ ?></td>
                        <td class="px-4 py-3 text-center"><?= $tot ?></td>
                        <td class="px-4 py-3 text-right font-bold"><?= esc((string) $pct) ?>%</td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
