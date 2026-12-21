<?php
$activeLang   = session('lang') ?: service('request')->getLocale();
$hotelName    = ! empty($company['name']) ? $company['name'] : (get_master_setting('app_short_name') ?: 'OnePMS');
$legalName    = $company['legal_name'] ?? get_master_setting('app_name');
$hotelCity    = trim(($company['city'] ?? '') . (! empty($company['country']) ? ', ' . $company['country'] : ''), ', ');
$starRating   = max(0, min(5, (int) ($company['star_rating'] ?? 4)));
$logoPath     = ! empty($company['logo_path']) ? $company['logo_path'] : null;
$businessDate = ! empty($business_date) ? date('d M Y', strtotime($business_date)) : date('d M Y');
?>
<!DOCTYPE html>
<html lang="<?= esc($activeLang) ?>">
<head>
    <meta charset="UTF-8">
    <title><?= esc(ld('App.login_title')) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('favicon-32x32.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('apple-touch-icon.png?v=2') ?>">

    <!-- Fonts & Icons matched to Dashboard -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/@coreui/icons/css/all.min.css">

    <style>
        :root {
            --pms-primary: <?= get_master_setting('primary_color') ?: '#3b82f6' ?>;
            --pms-primary-text: #1e40af;
            --pms-dark: <?= get_master_setting('dark_color') ?: '#1e293b' ?>;
            --pms-font-family: <?= get_master_setting('font_family') ?: "'Inter', sans-serif" ?>;
        }
        body {
            font-family: var(--pms-font-family);
            color: var(--pms-dark);
            background-color: #f1f5f9;
        }
        .pms-gradient {
            background: linear-gradient(135deg, var(--pms-primary) 0%, var(--pms-primary-text) 100%);
        }
        .pms-gradient:hover {
            filter: brightness(1.06);
        }
        .login-grid-bg {
            background-image: radial-gradient(rgba(255, 255, 255, 0.12) 1px, transparent 1px);
            background-size: 22px 22px;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between border-t-[3px] border-[#3b82f6] bg-[#f1f5f9]">

    <!-- Main Centered Workspace -->
    <main class="flex-1 flex items-center justify-center p-4 sm:p-6 lg:p-10">
        <div class="w-full max-w-5xl bg-white rounded-2xl shadow-xl border border-slate-200/90 overflow-hidden grid grid-cols-1 lg:grid-cols-12">

            <!-- Left Column: Dashboard-Styled Property Overview -->
            <div class="lg:col-span-7 relative bg-gradient-to-br from-slate-900 via-[#1e3a8a] to-[#1d4ed8] text-white p-7 sm:p-9 flex flex-col justify-between overflow-hidden">
                <div class="absolute inset-0 login-grid-bg pointer-events-none"></div>
                <div class="absolute -top-24 -right-24 w-64 h-64 bg-blue-400/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-24 -left-24 w-64 h-64 bg-sky-300/10 rounded-full blur-3xl pointer-events-none"></div>

                <!-- Top Brand Identity -->
                <div class="relative z-10">
                    <div class="flex items-center justify-between gap-3 mb-7">
                        <div class="flex items-center gap-3.5">
                            <?php if ($logoPath): ?>
                                <div class="w-12 h-12 rounded-2xl bg-white p-1.5 shadow-lg flex items-center justify-center shrink-0">
                                    <img src="<?= base_url($logoPath) ?>" alt="<?= esc($hotelName) ?>" class="w-full h-full object-contain rounded-xl">
                                </div>
                            <?php else: ?>
                                <div class="w-12 h-12 rounded-2xl bg-white/15 border border-white/25 backdrop-blur-sm flex items-center justify-center text-white text-2xl shadow-lg shrink-0">
                                    <i class="cil-building"></i>
                                </div>
                            <?php endif; ?>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-black text-xl tracking-tight leading-none"><?= esc($hotelName) ?></span>
                                    <?php if ($starRating > 0): ?>
                                        <span class="px-2 py-0.5 rounded-full bg-amber-400/20 border border-amber-300/30 text-amber-200 text-[10px] font-bold">
                                            <?= str_repeat('★', $starRating) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-blue-100/80 font-medium mt-1">
                                    <?= esc($legalName) ?><?= $hotelCity !== '' ? ' · ' . esc($hotelCity) : '' ?>
                                </p>
                            </div>
                        </div>

                        <span class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/30 text-emerald-200 text-[10px] font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                            PMS Online
                        </span>
                    </div>

                    <div class="mb-6">
                        <h2 class="text-2xl sm:text-3xl font-black tracking-tight leading-snug">
                            <?= esc(ld('App.login_hero_title')) ?>
                        </h2>
                        <p class="text-xs sm:text-sm text-blue-100/80 mt-2 max-w-lg leading-relaxed">
                            <?= esc(ld('App.login_hero_desc')) ?>
                        </p>
                    </div>

                    <!-- Mini Dashboard Cards (Mirrors Dashboard KPI Grid) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="rounded-2xl bg-white/10 border border-white/15 backdrop-blur-sm p-3.5 hover:bg-white/15 transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-blue-400/25 text-blue-100 flex items-center justify-center text-base shrink-0">
                                    <i class="cil-bed"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-white">Front Office</div>
                                    <div class="text-[11px] text-blue-100/75 truncate"><?= esc(ld('App.login_mod_fo_desc')) ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white/10 border border-white/15 backdrop-blur-sm p-3.5 hover:bg-white/15 transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-emerald-400/25 text-emerald-100 flex items-center justify-center text-base shrink-0">
                                    <i class="cil-room"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-white">Housekeeping</div>
                                    <div class="text-[11px] text-blue-100/75 truncate"><?= esc(ld('App.login_mod_hk_desc')) ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white/10 border border-white/15 backdrop-blur-sm p-3.5 hover:bg-white/15 transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-amber-400/25 text-amber-100 flex items-center justify-center text-base shrink-0">
                                    <i class="cil-restaurant"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-white">F&amp;B &amp; Banquet</div>
                                    <div class="text-[11px] text-blue-100/75 truncate"><?= esc(ld('App.login_mod_fnb_desc')) ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="rounded-2xl bg-white/10 border border-white/15 backdrop-blur-sm p-3.5 hover:bg-white/15 transition-colors">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-indigo-400/25 text-indigo-100 flex items-center justify-center text-base shrink-0">
                                    <i class="cil-calculator"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-extrabold text-white">Audit &amp; Finance</div>
                                    <div class="text-[11px] text-blue-100/75 truncate"><?= esc(ld('App.login_mod_acc_desc')) ?></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Live Property Status Bar -->
                <div class="relative z-10 mt-7 pt-4 border-t border-white/15 flex flex-wrap items-center justify-between gap-3 text-[11px] text-blue-100/85 font-semibold">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="flex items-center gap-1.5">
                            <i class="cil-calendar text-blue-200"></i>
                            <?= esc(ld('App.business_date_lbl')) ?>: <strong class="text-white"><?= esc($businessDate) ?></strong>
                        </span>
                        <span class="flex items-center gap-1.5">
                            <i class="cil-house text-blue-200"></i>
                            <strong class="text-white"><?= (int) ($room_count ?? 0) ?></strong> <?= esc(ld('App.rooms_unit')) ?>
                        </span>
                    </div>
                    <div class="text-[10px] text-blue-200/80 font-mono">
                        CI <?= esc(substr((string) ($ci_time ?? '14:00:00'), 0, 5)) ?> · CO <?= esc(substr((string) ($co_time ?? '12:00:00'), 0, 5)) ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Clean Sign-In Card -->
            <div class="lg:col-span-5 bg-white p-7 sm:p-9 flex flex-col justify-between">
                <div>
                    <!-- Top Header Row (Brand Badge + Language Switcher) -->
                    <div class="flex items-center justify-between gap-2 mb-7">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl pms-gradient text-white flex items-center justify-center text-sm shadow-sm">
                                <i class="cil-speedometer"></i>
                            </span>
                            <div>
                                <div class="text-xs font-black text-slate-800 tracking-tight leading-none"><?= esc(get_master_setting('app_short_name') ?: 'OnePMS') ?></div>
                                <div class="text-[10px] font-semibold text-slate-400 mt-0.5"><?= esc($branch_name ?? 'Main Property') ?></div>
                            </div>
                        </div>

                        <div class="flex items-center bg-slate-100 rounded-xl p-0.5 border border-slate-200/70">
                            <a href="<?= base_url('home/setLang/id') ?>"
                               class="px-2.5 py-1 rounded-lg text-[10px] font-black tracking-wide transition-all <?= $activeLang === 'id' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-500 hover:text-slate-700' ?>">
                                ID
                            </a>
                            <a href="<?= base_url('home/setLang/en') ?>"
                               class="px-2.5 py-1 rounded-lg text-[10px] font-black tracking-wide transition-all <?= $activeLang === 'en' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-500 hover:text-slate-700' ?>">
                                EN
                            </a>
                        </div>
                    </div>

                    <!-- Heading -->
                    <div class="mb-6">
                        <h1 class="text-2xl font-black text-slate-800 tracking-tight"><?= esc(ld('App.login_welcome')) ?></h1>
                        <p class="text-xs text-slate-500 font-medium mt-1"><?= esc(ld('App.login_subtitle')) ?></p>
                    </div>

                    <!-- Flash Messages -->
                    <?php if (session()->getFlashdata('error')): ?>
                        <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-xl px-3.5 py-2.5 text-xs font-semibold flex items-center gap-2.5">
                            <i class="cil-warning text-base shrink-0"></i>
                            <span><?= esc(session()->getFlashdata('error')) ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if (session()->getFlashdata('success')): ?>
                        <div class="mb-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-xl px-3.5 py-2.5 text-xs font-semibold flex items-center gap-2.5">
                            <i class="cil-check-circle text-base shrink-0"></i>
                            <span><?= esc(session()->getFlashdata('success')) ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- Login Form -->
                    <form id="login-form" action="<?= base_url('login/auth') ?>" method="post" onsubmit="onLoginSubmit()" class="space-y-4">
                        <?= csrf_field() ?>

                        <div>
                            <label for="login-username" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider mb-1.5">
                                <?= esc(ld('App.username_email')) ?>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="cil-user"></i>
                                </span>
                                <input type="text" id="login-username" name="username" required autofocus
                                       value="<?= esc(old('username') ?? '') ?>"
                                       placeholder="<?= esc(ld('App.login_user_placeholder')) ?>"
                                       class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="login-password" class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                                    <?= esc(ld('App.password')) ?>
                                </label>
                                <span id="caps-lock-warn" class="hidden text-[10px] font-bold text-amber-600">
                                    <i class="cil-warning mr-0.5"></i>Caps Lock ON
                                </span>
                            </div>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 pointer-events-none">
                                    <i class="cil-lock-locked"></i>
                                </span>
                                <input type="password" id="login-password" name="password" required placeholder="••••••••"
                                       onkeyup="checkCapsLock(event)"
                                       class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all">
                                <button type="button" onclick="togglePasswordVisibility()" tabindex="-1"
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors"
                                        title="Show / Hide Password">
                                    <i id="pw-toggle-icon" class="cil-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="pt-1">
                            <button type="submit" id="btn-login-submit"
                                    class="w-full py-3 pms-gradient text-white rounded-xl font-bold text-xs shadow-md shadow-blue-500/20 transition-all flex items-center justify-center gap-2">
                                <span><?= esc(ld('App.signin')) ?></span>
                                <i class="cil-arrow-right"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Sample Accounts (Dev convenience, 1-click fill) -->
                <div class="mt-7 pt-5 border-t border-slate-100">
                    <?php if (ENVIRONMENT === 'development'): ?>
                        <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-2 text-center">
                            <?= esc(ld('App.sample_accounts')) ?> <span class="font-mono text-slate-500">(password123)</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                            <?php foreach (['admin' => 'Admin', 'manager' => 'GM', 'receptionist' => 'FO / FDA', 'accountant' => 'Acct'] as $uAcc => $uLbl): ?>
                                <button type="button" onclick="fillDemoAccount('<?= $uAcc ?>')"
                                        class="px-2 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-[10px] font-bold text-slate-600 hover:bg-blue-50 hover:border-blue-200 hover:text-blue-700 transition-colors text-center">
                                    <?= esc($uLbl) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-[11px] text-slate-400 text-center">
                            &copy; <?= date('Y') ?> <?= esc($hotelName) ?> · <?= esc(get_master_setting('app_short_name') ?: 'OnePMS') ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Bottom Minimal Footer matching Shell -->
    <footer class="py-3 px-6 text-center text-[11px] text-slate-400 font-medium">
        &copy; <?= date('Y') ?> <?= esc(get_master_setting('app_name') ?: 'One Property Management System') ?>
    </footer>

    <script>
    function togglePasswordVisibility() {
        var inp  = document.getElementById('login-password');
        var icon = document.getElementById('pw-toggle-icon');
        if (!inp || !icon) return;
        if (inp.type === 'password') {
            inp.type = 'text';
            icon.className = 'cil-lock-unlocked';
        } else {
            inp.type = 'password';
            icon.className = 'cil-eye';
        }
    }

    function checkCapsLock(e) {
        var warn = document.getElementById('caps-lock-warn');
        if (!warn || !e.getModifierState) return;
        warn.classList.toggle('hidden', !e.getModifierState('CapsLock'));
    }

    function fillDemoAccount(username) {
        var u = document.getElementById('login-username');
        var p = document.getElementById('login-password');
        if (u) u.value = username;
        if (p) p.value = 'password123';
        if (u) u.focus();
    }

    function onLoginSubmit() {
        var btn = document.getElementById('btn-login-submit');
        if (btn) {
            btn.disabled = true;
            btn.classList.add('opacity-80');
            btn.innerHTML = '<i class="cil-sync animate-spin"></i> <span><?= esc(ld('App.signin'), 'js') ?>...</span>';
        }
    }
    </script>
</body>
</html>
