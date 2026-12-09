<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($pageTitle) ?><?= $this->endSection() ?>

<?= $this->section('header') ?>
    <span class="inline-flex items-center gap-2"><?= pms_render_icon($icon, 'w-6 h-6', '') ?> <?= esc($pageTitle) ?></span>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-8">
    <div class="flex flex-col items-center justify-center py-10 text-center">
        <div class="w-14 h-14 rounded-2xl bg-slate-100 text-pms-primary flex items-center justify-center text-2xl mb-4">
            <?= pms_render_icon($icon, 'w-8 h-8', '') ?>
        </div>
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">
            <?= esc($moduleName) ?> &rsaquo; <?= esc($subName) ?>
        </div>
        <h3 class="text-lg font-bold text-slate-700 mb-2"><?= esc($pageTitle) ?></h3>
        <p class="text-xs text-slate-500 max-w-md mb-4">
            <?= ld('App.module_under_construction_desc') ?>
        </p>
        <code class="text-[11px] px-3 py-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-500 font-mono">
            /<?= esc($route) ?>
        </code>
    </div>
</div>
<?= $this->endSection() ?>
