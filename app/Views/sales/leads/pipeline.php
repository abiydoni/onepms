<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($title) ?><?= $this->endSection() ?>
<?= $this->section('header') ?><i class="fa-solid fa-chart-simple mr-2 text-blue-600"></i><?= esc($title) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="space-y-4">
    <?php if (session('success')): ?>
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl px-4 py-2.5 text-xs font-semibold"><?= esc(session('success')) ?></div>
    <?php endif; ?>

    <div class="flex items-center justify-between">
        <p class="text-xs text-slate-500"><?= esc(pms_t('Pindahkan tahap prospek langsung dari papan Kanban di bawah ini.', 'Move lead stages directly from the Kanban board below.')) ?></p>
        <a href="<?= base_url('sales/lead-list') ?>" class="px-3.5 py-1.5 rounded-lg bg-blue-600 text-white text-xs font-semibold"><i class="fa-solid fa-plus mr-1"></i><?= esc(pms_t('Kelola Prospek', 'Manage Leads')) ?></a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3">
        <?php foreach ($stages as $st):
            $list = $grouped[$st] ?? [];
            $hdrColor = match ($st) {
                'WON' => 'bg-emerald-600 text-white',
                'LOST' => 'bg-rose-600 text-white',
                'NEGOTIATION' => 'bg-amber-500 text-white',
                'PROPOSAL' => 'bg-indigo-600 text-white',
                default => 'bg-slate-800 text-white',
            };
        ?>
            <div class="bg-slate-50 rounded-xl border border-slate-200 flex flex-col min-h-[380px]">
                <div class="px-3 py-2.5 rounded-t-xl <?= $hdrColor ?>">
                    <div class="flex items-center justify-between text-xs font-bold">
                        <span><?= esc($st) ?></span>
                        <span class="px-1.5 py-0.5 rounded bg-white/20 text-[10px]"><?= count($list) ?></span>
                    </div>
                    <div class="text-[10px] opacity-90 mt-0.5">Rp <?= number_format((float) ($totals[$st] ?? 0), 0, ',', '.') ?></div>
                </div>
                <div class="p-2.5 space-y-2.5 flex-1">
                    <?php if (empty($list)): ?>
                        <div class="text-center py-8 text-[11px] text-slate-400"><?= esc(pms_t('Kosong', 'Empty')) ?></div>
                    <?php else: foreach ($list as $item): ?>
                        <div class="bg-white p-3 rounded-lg border border-slate-200 shadow-sm text-xs space-y-1.5">
                            <div class="font-bold text-slate-900 leading-snug"><?= esc($item['title']) ?></div>
                            <div class="text-[11px] text-slate-500"><?= esc($item['company_name'] ?: $item['contact_name']) ?></div>
                            <div class="font-bold text-blue-600">Rp <?= number_format((float) $item['estimated_value'], 0, ',', '.') ?></div>
                            <form method="post" action="<?= base_url('sales/pipeline/update/' . $item['id']) ?>" class="pt-1.5 border-t border-slate-100">
                                <?= csrf_field() ?>
                                <select name="stage" onchange="this.form.submit()" class="w-full px-2 py-1 rounded border border-slate-200 text-[11px] bg-slate-50">
                                    <?php foreach ($stages as $opt): ?>
                                        <option value="<?= esc($opt) ?>" <?= $opt === $st ? 'selected' : '' ?>><?= esc(pms_t('Pindah:', 'Move:')) ?> <?= esc($opt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?= $this->endSection() ?>
