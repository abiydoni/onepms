<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Income Statement<?= $this->endSection() ?>

<?= $this->section('header') ?>Income Statement<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
    <div class="flex flex-col items-center justify-center py-12 text-slate-400">
        <i class="cil-puzzle text-4xl mb-4 opacity-50"></i>
        <h3 class="text-lg font-bold text-slate-600 mb-2">Income Statement</h3>
        <p class="text-sm text-center max-w-md"><?= ld('App.module_under_construction_desc') ?></p>
    </div>
</div>
<?= $this->endSection() ?>