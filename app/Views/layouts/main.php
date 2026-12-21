<!DOCTYPE html>
<html lang="<?= service('request')->getLocale() ?>">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->renderSection('title') ?> | <?= get_master_setting('app_name') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg?v=2') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('favicon-32x32.png?v=2') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=2') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('apple-touch-icon.png?v=2') ?>">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- CoreUI Icons (Cicoicon) -->
    <link rel="stylesheet" href="https://unpkg.com/@coreui/icons/css/all.min.css">
    
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Tom Select -->
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>

    <!-- Chart.js (Interactive Executive Dashboard & Analytics Charts) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    
    <style>
        :root {
            --pms-primary: #3b82f6;
            --pms-primary-text: #1e40af;
            --pms-primary-20: rgba(59, 130, 246, 0.2);
            --pms-primary-10: rgba(59, 130, 246, 0.1);
            --pms-primary-05: rgba(59, 130, 246, 0.05);
            --pms-primary-02: rgba(59, 130, 246, 0.02);
            
            --pms-secondary: <?= get_master_setting('secondary_color') ?>;
            --pms-success: <?= get_master_setting('success_color') ?>;
            --pms-danger: <?= get_master_setting('danger_color') ?>;
            --pms-warning: <?= get_master_setting('warning_color') ?>;
            --pms-info: <?= get_master_setting('info_color') ?>;
            --pms-dark: <?= get_master_setting('dark_color') ?>;
            --pms-light: <?= get_master_setting('light_color') ?>;
            --pms-font-family: <?= get_master_setting('font_family') ?>;
            --pms-font-size: <?= get_master_setting('font_size') ?>;
            --pms-table-bg: <?= get_master_setting('table_header_bg') ?>;
            --pms-table-border: <?= get_master_setting('table_border_color') ?>;
            --pms-table-font-size: <?= get_master_setting('table_font_size') ?>;
        }

        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }

        /* Prevent SweetAlert2 (body.swal2-height-auto { height: auto !important }) from collapsing h-screen shell & lifting the footer */
        html body.swal2-height-auto,
        html body.swal2-shown {
            height: 100vh !important;
            height: 100dvh !important;
            overflow: hidden !important;
        }

        body {
            font-family: var(--pms-font-family, 'Inter', sans-serif);
            font-size: var(--pms-font-size, 13px);
            color: var(--pms-dark, #1e293b);
            background-color: #f1f5f9;
        }

        /* Suppress transitions/animations during initial page paint to eliminate menu/sidebar flicker */
        .pms-no-transition,
        .pms-no-transition * {
            transition: none !important;
            animation: none !important;
        }

        /* Stable & Clean Layout (pre-sized shell prevents CLS & flicker before CDN CSS finishes) */
        header {
            background-color: white !important;
            border-top: 3px solid var(--pms-primary, #3b82f6);
            border-bottom: 1px solid #e2e8f0;
        }

        #top-module-nav {
            overflow: hidden;
        }

        #icon-bar {
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            min-height: 45px;
        }

        .sidebar { background-color: white; border-right: 1px solid #e2e8f0; z-index: 30; }
        .sidebar .bg-slate-50 { background-color: #f8fafc; border-bottom: 1px solid #e2e8f0; }

        /* Brand Primary (Fixed Blue for Active) */
        .text-pms-primary, .pms-primary-text { color: var(--pms-primary-text, #1d4ed8) !important; font-weight: 700 !important; }
        .bg-pms-primary { background-color: var(--pms-primary, #3b82f6) !important; color: white !important; }

        /* Dynamic Theme Helpers (Background & Border Only) - FIXED SIZE NO MOVEMENT */
        .pms-theme-bg { background-color: var(--pms-primary-10) !important; }
        .pms-theme-border { border: 1.5px solid var(--pms-primary, #3b82f6) !important; box-shadow: 0 2px 4px -1px rgba(59, 130, 246, 0.12) !important; }
        .submenu-icon { border: 1.5px solid transparent; transition: background-color 0.15s ease, border-color 0.15s ease; } /* Pre-set border to prevent jumping */
        
        .pms-gradient { background: linear-gradient(135deg, var(--pms-primary, #3b82f6) 0%, var(--pms-primary-text, #1d4ed8) 100%) !important; color: white !important; }
        .pms-gradient:hover { filter: brightness(1.1); box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.3); }

        /* Module Link Stabilizer (No Shift on Bold) */
        .module-link {
            position: relative;
            display: inline-flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .module-link::after {
            display: block;
            content: attr(data-text);
            font-weight: 800;
            height: 0;
            overflow: hidden;
            visibility: hidden;
        }

        .table-pms { background-color: white; border: 1px solid #e2e8f0; }

        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        /* Standard Table Design */
        .table-pms {
            width: 100%;
            border-collapse: collapse;
            font-size: var(--pms-table-font-size);
            background: white;
            border-radius: <?= get_master_setting('border_radius') ?>;
            overflow: hidden;
        }

        .table-pms thead tr {
            background-color: var(--pms-table-bg);
            border-bottom: 2px solid var(--pms-table-border);
            text-align: left;
        }

        .table-pms th, .table-pms td {
            padding: 8px 12px;
            border-bottom: 1px solid var(--pms-table-border);
        }

        @media (max-width: 1440px) {
            .table-pms th, .table-pms td {
                padding: 7px 10px;
                font-size: 12px;
            }
            /* Compact table density across all pages on 13"-14" laptops */
            #main-content table:not(.table-hk) th.px-6,
            #main-content table:not(.table-hk) td.px-6,
            #main-content table:not(.table-hk) th.px-5,
            #main-content table:not(.table-hk) td.px-5 {
                padding-left: 0.75rem;
                padding-right: 0.75rem;
            }
            #main-content table:not(.table-hk) th.px-4,
            #main-content table:not(.table-hk) td.px-4 {
                padding-left: 0.625rem;
                padding-right: 0.625rem;
            }
            #main-content table:not(.table-hk) th.px-3,
            #main-content table:not(.table-hk) td.px-3 {
                padding-left: 0.5rem;
                padding-right: 0.5rem;
            }
            #main-content table:not(.table-hk) th.py-4,
            #main-content table:not(.table-hk) td.py-4 {
                padding-top: 0.625rem;
                padding-bottom: 0.625rem;
            }
        }

        /* Global horizontal overflow & responsive wrappers across all views */
        #main-content > * {
            min-width: 0;
        }
        #main-content .overflow-x-auto {
            max-width: 100%;
            -webkit-overflow-scrolling: touch;
        }
        #pms-header-actions > .flex {
            flex-wrap: wrap;
        }

        /* Ensure all modals fit within 14" laptop viewport height (720px-768px) */
        .pms-modal-backdrop > div:not([class*="max-h-"]),
        #main-content .fixed.inset-0 > div:not([class*="max-h-"]),
        #pms-page-extra .fixed.inset-0 > div:not([class*="max-h-"]),
        #pms-modal-container .fixed.inset-0 > div:not([class*="max-h-"]) {
            max-height: calc(100vh - 2rem);
            overflow-y: auto;
        }

        .table-pms tbody tr:hover {
            background-color: #f8fafc;
        }

        /* Responsive Flex Shell Sidebar (Flush between Header and Footer) */
        .sidebar {
            width: 204px;
            flex-shrink: 0;
            background-color: white;
            border-right: 1px solid var(--pms-table-border, #e2e8f0);
            transition: width 0.2s ease, transform 0.2s ease;
        }

        @media (min-width: 1536px) {
            .sidebar {
                width: <?= get_master_setting('sidebar_width') ?>;
            }
        }

        body.sidebar-collapsed .sidebar {
            width: 0 !important;
            border-right-width: 0 !important;
            overflow: hidden !important;
        }

        /* Mobile / Small Tablet Drawer Sidebar */
        @media (max-width: 767px) {
            .sidebar {
                position: fixed;
                top: 0;
                bottom: 0;
                left: 0;
                width: 240px !important;
                z-index: 60;
                transform: translateX(-100%);
                box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.15);
            }
            body.sidebar-mobile-open .sidebar {
                transform: translateX(0);
            }
        }

        .main-content {
            flex: 1 1 0%;
            min-width: 0;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 16px 20px 24px;
        }

        @media (min-width: 1536px) {
            .main-content {
                padding: 20px 24px 28px;
            }
        }

        /* Custom Scrollbar */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--pms-primary); }

        /* Premium Form Controls */
        .input-sm {
            display: block;
            width: 100%;
            padding: 0.625rem 1rem;
            font-size: 0.75rem;
            font-weight: 500;
            line-height: 1.5;
            color: #1e293b;
            background-color: #fff;
            background-clip: padding-box;
            border: 1.5px solid #e2e8f0;
            appearance: none;
            border-radius: 0.75rem;
            transition: all 0.2s ease-in-out;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        }

        .input-sm:focus {
            color: #1e293b;
            background-color: #fff;
            border-color: var(--pms-primary);
            outline: 0;
            box-shadow: 0 0 0 4px var(--pms-primary-10);
            transform: translateY(-1px);
        }

        .input-sm::placeholder {
            color: #94a3b8;
            opacity: 1;
        }

        .input-sm:disabled {
            background-color: #f8fafc;
            opacity: 0.6;
            cursor: not-allowed;
        }

        label {
            display: inline-block;
            margin-bottom: 0.5rem;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
        }

        .label-required::after {
            content: " *";
            color: var(--pms-danger);
        }

        select.input-sm {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%2364748b' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
            background-position: right 0.75rem center;
            background-repeat: no-repeat;
            background-size: 1.25rem 1.25rem;
            padding-right: 2.5rem;
        }

        /* Card Section Styling */
        .form-section-title {
            font-size: 0.65rem;
            font-weight: 900;
            color: var(--pms-primary);
            text-transform: uppercase;
            letter-spacing: 0.2em;
            display: flex;
            items-center: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
        }

        .form-section-title::before {
            content: "";
            width: 2rem;
            height: 2px;
            background-color: var(--pms-primary-20);
        }

        /* Tom Select Premium Styling */
        .ts-wrapper.input-sm {
            padding: 0 !important;
            border: none !important;
            box-shadow: none !important;
        }
        .ts-control {
            border: 1.5px solid #e2e8f0 !important;
            border-radius: 0.75rem !important;
            padding: 0.625rem 1rem !important;
            font-size: 0.75rem !important;
            font-weight: 500 !important;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
            transition: all 0.2s ease-in-out !important;
        }
        .ts-wrapper.focus .ts-control {
            border-color: var(--pms-primary) !important;
            box-shadow: 0 0 0 4px var(--pms-primary-10) !important;
        }
        .ts-dropdown {
            border-radius: 0.75rem !important;
            border: 1.5px solid #e2e8f0 !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1) !important;
            margin-top: 5px !important;
            padding: 5px !important;
            z-index: 1002 !important;
        }
        .ts-dropdown .option {
            border-radius: 0.5rem !important;
            padding: 8px 12px !important;
            font-size: 0.75rem !important;
        }
        .ts-dropdown .active {
            background-color: var(--pms-primary-10) !important;
            color: var(--pms-primary) !important;
        }

        /* Global Native-Preserving Searchable Select (PmsSearchSelect) */
        .pms-ss-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
            vertical-align: middle;
            max-width: 100%;
        }
        .pms-ss-wrap.pms-ss-full {
            display: flex;
            width: 100%;
        }
        .pms-ss-native {
            position: absolute !important;
            width: 1px !important;
            height: 1px !important;
            padding: 0 !important;
            margin: -1px !important;
            overflow: hidden !important;
            clip: rect(0, 0, 0, 0) !important;
            white-space: nowrap !important;
            border: 0 !important;
            opacity: 0 !important;
            pointer-events: none !important;
        }
        .pms-ss-btn {
            width: 100%;
            min-height: 34px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            padding: 6px 10px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.35;
            color: #1e293b;
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            text-align: left;
            cursor: pointer;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
            overflow: hidden;
        }
        .pms-ss-btn:hover:not(:disabled) {
            border-color: #cbd5e1;
        }
        .pms-ss-btn:focus,
        .pms-ss-btn.is-open {
            outline: none;
            border-color: var(--pms-primary, #3b82f6);
            box-shadow: 0 0 0 3px var(--pms-primary-10, rgba(59, 130, 246, 0.12));
        }
        .pms-ss-btn:disabled {
            background-color: #f8fafc;
            color: #94a3b8;
            cursor: not-allowed;
        }
        .pms-ss-btn.pms-ss-compact {
            min-height: 30px;
            padding: 4px 8px;
            font-size: 11px;
            border-radius: 0.5rem;
        }
        .pms-ss-label {
            flex: 1 1 auto;
            min-width: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .pms-ss-label.is-placeholder {
            color: #64748b;
            font-weight: 500;
        }
        .pms-ss-caret {
            flex-shrink: 0;
            color: #94a3b8;
            font-size: 10px;
            transition: transform 0.15s ease;
        }
        .pms-ss-btn.is-open .pms-ss-caret {
            transform: rotate(180deg);
            color: var(--pms-primary, #3b82f6);
        }
        .pms-ss-panel {
            position: fixed;
            z-index: 9999;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.75rem;
            box-shadow: 0 18px 36px -8px rgba(15, 23, 42, 0.2), 0 4px 10px -2px rgba(15, 23, 42, 0.08);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            min-width: 220px;
        }
        .pms-ss-search-box {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 7px 9px;
            border-bottom: 1px solid #f1f5f9;
            background: #f8fafc;
        }
        .pms-ss-search-input {
            width: 100%;
            font-size: 12px;
            font-weight: 500;
            color: #0f172a;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 0.5rem;
            padding: 5px 8px;
            outline: none;
        }
        .pms-ss-search-input:focus {
            border-color: var(--pms-primary, #3b82f6);
            box-shadow: 0 0 0 2px var(--pms-primary-10, rgba(59, 130, 246, 0.12));
        }
        .pms-ss-list {
            max-height: 240px;
            overflow-y: auto;
            padding: 4px;
        }
        .pms-ss-group-label {
            padding: 5px 8px 2px;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            background: #f8fafc;
            border-radius: 0.375rem;
            margin-top: 3px;
        }
        .pms-ss-opt {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            width: 100%;
            text-align: left;
            padding: 6px 9px;
            font-size: 12px;
            font-weight: 500;
            color: #1e293b;
            border-radius: 0.5rem;
            cursor: pointer;
            transition: background-color 0.1s ease;
        }
        .pms-ss-opt:hover:not(.is-disabled),
        .pms-ss-opt.is-highlighted:not(.is-disabled) {
            background-color: var(--pms-primary-10, rgba(59, 130, 246, 0.1));
            color: var(--pms-primary-text, #1e40af);
        }
        .pms-ss-opt.is-selected {
            background-color: var(--pms-primary-10, rgba(59, 130, 246, 0.12));
            color: var(--pms-primary-text, #1e40af);
            font-weight: 700;
        }
        .pms-ss-opt.is-disabled {
            color: #94a3b8;
            cursor: not-allowed;
            opacity: 0.6;
        }
        .pms-ss-empty {
            padding: 14px 10px;
            text-align: center;
            font-size: 11px;
            color: #94a3b8;
            font-style: italic;
        }
        .pms-ss-footer {
            padding: 4px 9px;
            font-size: 10px;
            color: #94a3b8;
            border-top: 1px solid #f1f5f9;
            background: #f8fafc;
            display: flex;
            justify-content: space-between;
        }
    </style>
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        pms: {
                            primary: '<?= get_master_setting("primary_color") ?>',
                            secondary: '<?= get_master_setting("secondary_color") ?>',
                            success: '<?= get_master_setting("success_color") ?>',
                            danger: '<?= get_master_setting("danger_color") ?>',
                            warning: '<?= get_master_setting("warning_color") ?>',
                            info: '<?= get_master_setting("info_color") ?>',
                            dark: '<?= get_master_setting("dark_color") ?>',
                            light: '<?= get_master_setting("light_color") ?>',
                        }
                    },
                    borderRadius: {
                        'pms': '<?= get_master_setting("border_radius") ?>'
                    }
                }
            }
        }
    </script>
</head>
<?php $ssrNav = pms_resolve_active_nav($authorized_menu ?? []); ?>
<body class="antialiased flex flex-col h-screen overflow-hidden pms-no-transition">
<script>
    if (window.innerWidth >= 768 && localStorage.getItem('pms_sidebar_collapsed') === '1') {
        document.body.classList.add('sidebar-collapsed');
    }
    requestAnimationFrame(function () {
        requestAnimationFrame(function () {
            document.body.classList.remove('pms-no-transition');
        });
    });
</script>

    <?= $this->include('layouts/partials/header') ?>

    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebar-backdrop" onclick="togglePmsSidebar(false)" class="fixed inset-0 bg-slate-900/40 z-50 hidden md:hidden"></div>

    <!-- App Body: Sidebar + Main Content (Scrolls cleanly between Header and Docked Footer) -->
    <div id="app-shell" class="flex-1 flex min-h-0 overflow-hidden relative">
        <aside id="pms-sidebar" class="sidebar flex flex-col border-r border-slate-200">
            <div class="px-3.5 py-2.5 border-b border-slate-100 bg-slate-50 flex items-center justify-between flex-shrink-0">
                <h3 id="sidebar-title" class="text-[10px] font-black text-slate-400 uppercase tracking-widest truncate"><?= esc($ssrNav['sidebar_title']) ?></h3>
                <button type="button" onclick="togglePmsSidebar()" class="text-slate-400 hover:text-slate-600 p-0.5 rounded transition-colors" title="Toggle Sidebar">
                    <i class="cil-chevron-left text-xs"></i>
                </button>
            </div>
            <nav id="sidebar-nav" data-ssr-subkey="<?= esc($ssrNav['active_sub_key']) ?>" class="p-2 flex-1 overflow-y-auto overflow-x-hidden">
                <?php foreach ($ssrNav['sidebar_items'] as $opt): ?>
                    <?php
                        $href        = $opt['url'] ?: '#';
                        $activeClass = ! empty($opt['is_active'])
                            ? 'pms-sidebar-active'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-pms-primary';
                    ?>
                    <a href="<?= esc($href) ?>" class="flex items-center gap-2 py-1.5 px-2.5 rounded-lg mb-0.5 transition-colors <?= $activeClass ?> text-[13px]">
                        <?= pms_render_icon($opt['icon'], 'w-4 h-4', 'text-xs opacity-70 flex-shrink-0') ?>
                        <span class="font-medium truncate"><?= esc($opt['label']) ?></span>
                        <?php if ($href !== '#'): ?>
                            <i class="cil-arrow-right ml-auto text-[10px] opacity-25 flex-shrink-0"></i>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </aside>

        <main id="pms-main" class="main-content">
            <!-- Progress Bar for SPA loading -->
            <div id="page-progress" class="fixed top-0 left-0 h-1 bg-pms-primary z-[100] transition-all duration-300 w-0"></div>

            <div id="main-content" class="transition-opacity duration-150 min-w-0">
                <!-- Page Header -->
                <div class="flex flex-wrap justify-between items-center gap-3 mb-4">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <h2 class="text-xl xl:text-2xl font-black text-slate-800 tracking-tight italic min-w-0"><?= $this->renderSection('header') ?></h2>
                    </div>
                    <div id="pms-header-actions" class="flex flex-wrap items-center gap-2">
                        <?= $this->renderSection('header_actions') ?>
                    </div>
                </div>

                <?php
                    $__pmsFlash = [];
                    foreach (['success' => 'success', 'error' => 'error', 'warning' => 'warning', 'info' => 'info'] as $__fk => $__fi) {
                        $__fv = session($__fk);
                        if (! empty($__fv) && is_string($__fv)) {
                            $__pmsFlash[] = ['icon' => $__fi, 'text' => $__fv];
                        }
                    }
                ?>
                <?php if (! empty($__pmsFlash)): ?>
                <script>
                (function() {
                    if (typeof Swal === 'undefined') return;
                    const items = <?= json_encode($__pmsFlash, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
                    if (!Array.isArray(items) || !items.length) return;
                    const first = items[0];
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: first.icon,
                        title: first.text,
                        showConfirmButton: false,
                        timer: first.icon === 'error' || first.icon === 'warning' ? 5500 : 3500,
                        timerProgressBar: true,
                        didOpen: (toast) => {
                            toast.addEventListener('mouseenter', Swal.stopTimer);
                            toast.addEventListener('mouseleave', Swal.resumeTimer);
                        }
                    });
                })();
                </script>
                <?php endif; ?>

                <?= $this->renderSection('content') ?>
            </div>

            <!-- Modal Container (Global) -->
            <div id="pms-modal-container"></div>
        </main>
    </div>

    <?= $this->include('layouts/partials/footer') ?>
    <div id="pms-page-extra"><?= $this->renderSection('extra_content') ?></div>
    <div id="pms-page-scripts"><?= $this->renderSection('scripts') ?></div>

</body>
</html>
