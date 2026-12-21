<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc(pms_t('Berita Hotel', 'Hotel News')) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><?= esc(pms_t('Berita & Info Hotel', 'Hotel News & Information')) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-6">
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-slate-900"><?= esc($company['name'] ?? 'OnePMS Hotel') ?></h2>
            <p class="text-xs text-slate-500 mt-1">
                <?= esc(pms_t('Tanggal Bisnis Aktif:', 'Active Business Date:')) ?> <span class="font-mono font-semibold text-blue-600"><?= esc($businessDate) ?></span>
                &bull; Check-In: <?= esc(substr((string) ($company['check_in_time'] ?? '14:00'), 0, 5)) ?>
                &bull; Check-Out: <?= esc(substr((string) ($company['check_out_time'] ?? '12:00'), 0, 5)) ?>
            </p>
        </div>
        <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold border border-emerald-200">
            <i class="fa-solid fa-bullhorn mr-1"></i> <?= esc(pms_t('Papan Informasi', 'Information Board')) ?>
        </span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h3 class="text-sm font-bold text-slate-800"><i class="fa-solid fa-tags text-indigo-500 mr-2"></i><?= esc(pms_t('Promo Aktif Hotel', 'Active Hotel Promotions')) ?></h3>
            </div>
            <div class="divide-y divide-slate-100">
                <?php if (empty($activePromos)): ?>
                    <div class="p-6 text-center text-xs text-slate-400"><?= esc(pms_t('Belum ada promo aktif saat ini.', 'No active promotions at the moment.')) ?></div>
                <?php else: foreach ($activePromos as $p): ?>
                    <div class="px-5 py-3.5 flex items-center justify-between text-xs">
                        <div>
                            <div class="font-bold text-slate-800"><?= esc($p['name'] ?? ($p['code'] ?? 'Promo')) ?></div>
                            <div class="text-[11px] text-slate-500"><?= esc($p['description'] ?? '-') ?></div>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold"><?= esc($p['code'] ?? '') ?></span>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h3 class="text-sm font-bold text-slate-800"><i class="fa-solid fa-clock-rotate-left text-sky-500 mr-2"></i><?= esc(pms_t('Aktivitas Operasional Terbaru', 'Recent Operational Activities')) ?></h3>
            </div>
            <div class="divide-y divide-slate-100">
                <?php if (empty($recentLogs)): ?>
                    <div class="p-6 text-center text-xs text-slate-400"><?= esc(pms_t('Belum ada aktivitas tercatat.', 'No recorded activities yet.')) ?></div>
                <?php else: foreach ($recentLogs as $l): ?>
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-xs">
                        <div class="min-w-0">
                            <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[10px] mr-1.5"><?= esc($l['action']) ?></span>
                            <span class="font-semibold text-slate-800"><?= esc($l['username'] ?? 'system') ?></span>
                            <span class="text-slate-600 ml-1"><?= esc($l['summary']) ?></span>
                        </div>
                        <span class="text-[11px] text-slate-400 whitespace-nowrap"><?= esc($l['created_at']) ?></span>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
