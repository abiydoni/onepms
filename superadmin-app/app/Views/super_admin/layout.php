<!DOCTYPE html>
<html lang="<?= esc(service('request')->getLocale() ?: 'id') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($page_title ?? 'Super Admin') ?> | OnePMS Super Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f1f5f9;
            color: #0f172a;
        }
        .sa-nav-item {
            transition: all 0.15s ease;
        }
        .sa-nav-active {
            background: linear-gradient(90deg, rgba(99,102,241,0.22) 0%, rgba(59,130,246,0.12) 100%);
            color: #ffffff !important;
            border-left: 3px solid #6366f1;
        }
        .sa-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .sa-scrollbar::-webkit-scrollbar-thumb { background: rgba(148,163,184,0.35); border-radius: 999px; }
    </style>
    <?= $this->renderSection('styles') ?>
</head>
<body class="h-screen overflow-hidden flex bg-slate-100">
    <?php
        $navActive  = $sa_nav_active ?? 'dashboard';
        $stats      = $sa_stats ?? ['active_tenants' => 0, 'unpaid_invoices' => 0, 'integration_alerts' => 0];
        $userName   = session('sa_user_name') ?? 'Super Admin';
        $initials   = strtoupper(substr($userName, 0, 2));
        $activeLang = service('request')->getLocale() ?: (session('lang') ?: 'id');
    ?>

    <!-- Dedicated Super Admin Sidebar -->
    <aside id="sa-sidebar" class="w-64 flex-shrink-0 bg-slate-950 text-slate-300 flex flex-col border-r border-slate-800/80 z-30 transition-all duration-200">
        <!-- Brand Header -->
        <div class="h-16 px-5 flex items-center justify-between border-b border-slate-800/90">
            <a href="<?= base_url('/') ?>" class="flex items-center gap-2.5 group">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-blue-600 text-white flex items-center justify-center shadow-lg shadow-indigo-500/25">
                    <i class="fa-solid fa-crown text-sm"></i>
                </div>
                <div>
                    <div class="text-sm font-extrabold text-white tracking-tight leading-none">OnePMS</div>
                    <div class="text-[10px] font-bold uppercase tracking-widest text-indigo-400 mt-1">Super Admin</div>
                </div>
            </a>
            <span class="px-1.5 py-0.5 text-[9px] font-bold uppercase rounded bg-indigo-500/20 text-indigo-300 border border-indigo-500/30">HQ</span>
        </div>

        <!-- Navigation Menu -->
        <nav class="flex-1 overflow-y-auto sa-scrollbar py-4 px-3 space-y-1">
            <div class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500"><?= esc(lang('SuperAdmin.nav_group_owner')) ?></div>

            <a href="<?= base_url('/') ?>"
               class="sa-nav-item flex items-center justify-between px-3 py-2.5 rounded-lg text-[13px] font-medium hover:bg-slate-900 hover:text-white <?= $navActive === 'dashboard' ? 'sa-nav-active' : 'text-slate-300' ?>">
                <span class="flex items-center gap-3">
                    <i class="fa-solid fa-server w-4 text-center <?= $navActive === 'dashboard' ? 'text-indigo-400' : 'text-slate-400' ?>"></i>
                    <span><?= esc(lang('SuperAdmin.nav_dashboard')) ?></span>
                </span>
            </a>

            <a href="<?= base_url('properties') ?>"
               class="sa-nav-item flex items-center justify-between px-3 py-2.5 rounded-lg text-[13px] font-medium hover:bg-slate-900 hover:text-white <?= $navActive === 'properties' ? 'sa-nav-active' : 'text-slate-300' ?>">
                <span class="flex items-center gap-3">
                    <i class="fa-solid fa-hotel w-4 text-center <?= $navActive === 'properties' ? 'text-indigo-400' : 'text-slate-400' ?>"></i>
                    <span><?= esc(lang('SuperAdmin.nav_properties')) ?></span>
                </span>
                <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-md bg-slate-800 text-slate-300"><?= (int) $stats['active_tenants'] ?></span>
            </a>

            <a href="<?= base_url('subscriptions') ?>"
               class="sa-nav-item flex items-center justify-between px-3 py-2.5 rounded-lg text-[13px] font-medium hover:bg-slate-900 hover:text-white <?= $navActive === 'subscriptions' ? 'sa-nav-active' : 'text-slate-300' ?>">
                <span class="flex items-center gap-3">
                    <i class="fa-solid fa-credit-card w-4 text-center <?= $navActive === 'subscriptions' ? 'text-indigo-400' : 'text-slate-400' ?>"></i>
                    <span><?= esc(lang('SuperAdmin.nav_subscriptions')) ?></span>
                </span>
                <?php if (! empty($stats['unpaid_invoices'])): ?>
                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-md bg-amber-500/20 text-amber-300"><?= (int) $stats['unpaid_invoices'] ?></span>
                <?php endif; ?>
            </a>

            <div class="px-3 pt-4 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-slate-500"><?= esc(lang('SuperAdmin.nav_group_ops')) ?></div>

            <a href="<?= base_url('access') ?>"
               class="sa-nav-item flex items-center justify-between px-3 py-2.5 rounded-lg text-[13px] font-medium hover:bg-slate-900 hover:text-white <?= $navActive === 'access' ? 'sa-nav-active' : 'text-slate-300' ?>">
                <span class="flex items-center gap-3">
                    <i class="fa-solid fa-sliders w-4 text-center <?= $navActive === 'access' ? 'text-indigo-400' : 'text-slate-400' ?>"></i>
                    <span><?= esc(lang('SuperAdmin.nav_access')) ?></span>
                </span>
            </a>

            <a href="<?= base_url('integrations') ?>"
               class="sa-nav-item flex items-center justify-between px-3 py-2.5 rounded-lg text-[13px] font-medium hover:bg-slate-900 hover:text-white <?= $navActive === 'integrations' ? 'sa-nav-active' : 'text-slate-300' ?>">
                <span class="flex items-center gap-3">
                    <i class="fa-solid fa-plug-circle-bolt w-4 text-center <?= $navActive === 'integrations' ? 'text-indigo-400' : 'text-slate-400' ?>"></i>
                    <span><?= esc(lang('SuperAdmin.nav_integrations')) ?></span>
                </span>
                <?php if (! empty($stats['integration_alerts'])): ?>
                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-md bg-rose-500/20 text-rose-300"><?= (int) $stats['integration_alerts'] ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= base_url('security') ?>"
               class="sa-nav-item flex items-center justify-between px-3 py-2.5 rounded-lg text-[13px] font-medium hover:bg-slate-900 hover:text-white <?= $navActive === 'security' ? 'sa-nav-active' : 'text-slate-300' ?>">
                <span class="flex items-center gap-3">
                    <i class="fa-solid fa-shield-halved w-4 text-center <?= $navActive === 'security' ? 'text-indigo-400' : 'text-slate-400' ?>"></i>
                    <span><?= esc(lang('SuperAdmin.nav_security')) ?></span>
                </span>
            </a>
        </nav>

        <!-- Bottom Switch to Property PMS -->
        <div class="p-3 border-t border-slate-800/90 space-y-2">
            <a href="<?= esc($main_app_url ?? 'http://localhost:8080/') ?>" target="_blank" rel="noopener"
               class="flex items-center justify-center gap-2 w-full px-3 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-slate-200 text-xs font-semibold border border-slate-700/70 transition-colors">
                <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                <span><?= esc(lang('SuperAdmin.back_to_pms')) ?></span>
            </a>
            <div class="flex items-center justify-between px-2 pt-1 text-[11px] text-slate-500">
                <span class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <?= esc(lang('SuperAdmin.system_online')) ?>
                </span>
                <span>v4.7</span>
            </div>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
        <!-- Top Header -->
        <header class="h-16 flex-shrink-0 bg-white border-b border-slate-200 px-6 flex items-center justify-between gap-4 z-20">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="document.getElementById('sa-sidebar').classList.toggle('hidden')"
                        class="lg:hidden w-8 h-8 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 flex items-center justify-center">
                    <i class="fa-solid fa-bars text-sm"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="text-base font-extrabold text-slate-900 truncate"><?= esc($page_title ?? 'Super Admin Portal') ?></h1>
                    <p class="text-[11px] text-slate-500 truncate"><?= esc(lang('SuperAdmin.portal_subtitle')) ?></p>
                </div>
            </div>

            <div class="flex items-center gap-3 flex-shrink-0">
                <!-- Language Switcher (ID / EN) -->
                <div class="flex items-center bg-slate-100 rounded-full p-0.5 border border-slate-200/80" title="Bahasa / Language">
                    <a href="<?= base_url('lang/id') ?>"
                       class="px-2.5 py-1 rounded-full text-[10.5px] font-extrabold tracking-wide transition-all <?= $activeLang === 'id' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>">
                        ID
                    </a>
                    <a href="<?= base_url('lang/en') ?>"
                       class="px-2.5 py-1 rounded-full text-[10.5px] font-extrabold tracking-wide transition-all <?= $activeLang === 'en' ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>">
                        EN
                    </a>
                </div>

                <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100 border border-slate-200 text-[11px] font-semibold text-slate-600">
                    <i class="fa-regular fa-calendar text-indigo-500"></i>
                    <span><?= date('d M Y · H:i') ?> WIB</span>
                </div>

                <div class="flex items-center gap-2.5 pl-3 border-l border-slate-200">
                    <div class="text-right hidden sm:block">
                        <div class="text-xs font-bold text-slate-800 leading-tight"><?= esc($userName) ?></div>
                        <div class="text-[10px] font-semibold text-indigo-600 leading-tight"><?= esc(lang('SuperAdmin.super_administrator')) ?></div>
                    </div>
                    <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-600 to-blue-600 text-white font-extrabold text-xs flex items-center justify-center shadow-sm">
                        <?= esc($initials) ?>
                    </div>
                    <a href="<?= base_url('logout') ?>"
                       class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white flex items-center justify-center transition-colors"
                       title="Logout">
                        <i class="fa-solid fa-right-from-bracket text-xs"></i>
                    </a>
                </div>
            </div>
        </header>

        <!-- Scrollable Content -->
        <main class="flex-1 overflow-y-auto sa-scrollbar p-6">
            <?php if (session()->getFlashdata('success')): ?>
                <div class="mb-5 px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                        <span><?= esc(session()->getFlashdata('success')) ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="mb-5 px-4 py-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-circle-exclamation text-rose-600 text-sm"></i>
                        <span><?= esc(session()->getFlashdata('error')) ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-800">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </main>
    </div>

    <?= $this->renderSection('scripts') ?>
</body>
</html>
