<!DOCTYPE html>
<html lang="<?= service('request')->getLocale() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc(ld('App.sec_2fa_title')) ?> | OnePMS</title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/@coreui/icons/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-900 flex items-center justify-center p-4 font-sans text-slate-800">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200">
        <div class="px-6 py-5 bg-indigo-600 text-white flex items-center gap-3">
            <div class="w-10 h-10 rounded-2xl bg-white/20 flex items-center justify-center text-xl shrink-0">
                <i class="cil-lock-locked"></i>
            </div>
            <div>
                <h1 class="text-base font-black"><?= esc(ld('App.sec_2fa_title')) ?></h1>
                <p class="text-[11px] opacity-90"><?= esc(ld('App.sec_2fa_sub')) ?></p>
            </div>
        </div>

        <form method="post" action="<?= base_url('login/2fa/verify') ?>" class="p-6 space-y-4 text-xs">
            <?= csrf_field() ?>
            <?php if (session('error')): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-700 rounded-xl px-3 py-2 font-semibold"><?= esc(session('error')) ?></div>
            <?php endif; ?>

            <div>
                <label class="block font-bold text-slate-600 uppercase text-[10px] mb-1.5"><?= esc(ld('App.sec_2fa_code_label')) ?></label>
                <input type="text" name="totp_code" maxlength="6" pattern="[0-9]{6}" inputmode="numeric" required autofocus
                       placeholder="000000"
                       class="w-full px-4 py-3 text-center text-2xl font-mono font-black tracking-[0.4em] border border-slate-300 rounded-2xl focus:border-indigo-500 focus:outline-none">
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs shadow">
                <?= esc(ld('App.sec_2fa_verify_btn')) ?>
            </button>
            <div class="text-center">
                <a href="<?= base_url('logout') ?>" class="text-[11px] font-semibold text-slate-400 hover:text-slate-600"><?= esc(ld('App.cancel')) ?></a>
            </div>
        </form>
    </div>
</body>
</html>
