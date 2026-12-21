<!DOCTYPE html>
<html lang="<?= service('request')->getLocale() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc(ld('App.sec_device_pending_title')) ?> | OnePMS</title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/@coreui/icons/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-900 flex items-center justify-center p-4 font-sans text-slate-800">
    <?php $isBlocked = (($info['status'] ?? 'Pending') === 'Blocked'); ?>
    <div class="w-full max-w-md bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200">
        <div class="px-6 py-5 <?= $isBlocked ? 'bg-rose-600' : 'bg-amber-500' ?> text-white flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-white/20 flex items-center justify-center text-2xl shrink-0">
                <i class="<?= $isBlocked ? 'cil-ban' : 'cil-shield-alt' ?>"></i>
            </div>
            <div>
                <h1 class="text-base font-black tracking-tight">
                    <?= esc($isBlocked ? ld('App.sec_device_blocked_title') : ld('App.sec_device_pending_title')) ?>
                </h1>
                <p class="text-[11px] opacity-90"><?= esc(ld('App.sec_device_pending_sub')) ?></p>
            </div>
        </div>

        <div class="p-6 space-y-4 text-xs">
            <p class="text-slate-600 leading-relaxed">
                <?= esc($isBlocked ? ld('App.sec_device_blocked_desc') : ld('App.sec_device_pending_desc')) ?>
            </p>

            <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-2">
                <div class="flex justify-between">
                    <span class="text-slate-400 font-bold uppercase text-[10px]"><?= esc(ld('App.sec_device_code')) ?></span>
                    <span class="font-mono font-black text-sm text-indigo-700"><?= esc($info['device_code'] ?? '-') ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400 font-bold uppercase text-[10px]">Device</span>
                    <span class="font-bold text-slate-700 text-right"><?= esc($info['device_name'] ?? '-') ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400 font-bold uppercase text-[10px]">IP Address</span>
                    <span class="font-mono font-bold text-slate-700"><?= esc($info['ip'] ?? '-') ?></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-400 font-bold uppercase text-[10px]">Status</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black <?= $isBlocked ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' ?>">
                        <?= esc($info['status'] ?? 'Pending') ?>
                    </span>
                </div>
            </div>

            <div class="pt-2 flex items-center justify-between gap-2">
                <a href="<?= base_url('/') ?>" class="flex-1 text-center py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-bold">
                    <i class="cil-arrow-left mr-1"></i> <?= esc(ld('App.sec_back_to_login')) ?>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
