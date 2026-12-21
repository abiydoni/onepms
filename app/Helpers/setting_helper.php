<?php

if (!function_exists('get_master_setting')) {
    /**
     * Get global UI settings for OnePMS.
     * This ensures all pages have consistent design.
     */
    function get_master_setting($key = null)
    {
        $settings = [
            'app_name'      => 'One Property Management System',
            'app_short_name' => 'OnePMS',
            'font_family'   => "'Inter', sans-serif",
            'font_size'     => '14px', // base font size
            'primary_color' => '#3b82f6', // blue-500
            'secondary_color' => '#64748b', // slate-500
            'success_color' => '#10b981', // emerald-500
            'danger_color'  => '#ef4444', // red-500
            'warning_color' => '#f59e0b', // amber-500
            'info_color'    => '#06b6d4', // cyan-500
            'dark_color'    => '#1e293b', // slate-800
            'light_color'   => '#f8fafc', // slate-50
            
            // Table Design
            'table_header_bg' => '#f1f5f9', // slate-100
            'table_border_color' => '#e2e8f0', // slate-200
            'table_font_size' => '13px',
            
            // Layout
            'sidebar_width' => '240px',
            'border_radius' => '0.75rem',
            'dashboard_bg'  => '#f0f9ff', // Default: sky-50
            'bg_options'    => [
                'Default' => '#f0f9ff',
                'White'   => '#ffffff',
                'Soft Gray' => '#f8fafc',
                'Soft Mint' => '#f0fdf4',
                'Soft Rose' => '#fff1f2',
                'Soft Amber' => '#fffbeb',
            ],
        ];

        if ($key) {
            return $settings[$key] ?? null;
        }

        return $settings;
    }
}

if (!function_exists('ld')) {
    /**
     * Language shortcut (Language Data)
     */
    function ld($key, array $args = [])
    {
        return lang($key, $args);
    }
}

if (!function_exists('pms_is_id')) {
    /**
     * Check whether the active UI locale is Indonesian.
     */
    function pms_is_id(): bool
    {
        return service('request')->getLocale() === 'id';
    }
}

if (!function_exists('pms_t')) {
    /**
     * Bilingual inline translation helper (Indonesian / English) respecting active locale.
     */
    function pms_t(string $idText, string $enText): string
    {
        return pms_is_id() ? $idText : $enText;
    }
}

if (!function_exists('pms_is_image_icon')) {
    /**
     * Cek apakah nilai icon adalah path/URL gambar (PNG, SVG, WebP, JPG, GIF, ICO).
     */
    function pms_is_image_icon(?string $icon): bool
    {
        if (!$icon) {
            return false;
        }
        $trimmed = trim($icon);
        return str_contains($trimmed, '/')
            || (bool) preg_match('/\.(png|svg|webp|jpe?g|gif|ico)(\?.*)?$/i', $trimmed);
    }
}

if (!function_exists('pms_render_icon')) {
    /**
     * Render ikon menu secara otomatis — mendukung gambar (PNG/SVG/WebP/JPG) maupun kelas ikon CSS (cil-* / fa-*).
     */
    function pms_render_icon(?string $icon, string $imgClass = 'w-4 h-4', string $iconClass = ''): string
    {
        $icon = trim((string) ($icon ?: 'cil-menu'));
        if (pms_is_image_icon($icon)) {
            $src = preg_match('#^https?://#i', $icon) ? $icon : base_url(ltrim($icon, '/'));
            return '<img src="' . esc($src) . '" alt="icon" class="' . esc($imgClass) . ' object-contain inline-block flex-shrink-0">';
        }

        $cls = trim($icon . ' ' . $iconClass);
        return '<i class="' . esc($cls) . '"></i>';
    }
}

if (!function_exists('pms_resolve_active_nav')) {
    /**
     * Resolve active top module, sub-menu ribbon, and left sidebar items server-side
     * so the initial HTML paints immediately without JS re-injection or menu flicker.
     */
    function pms_resolve_active_nav(array $authorizedMenu, ?string $locale = null): array
    {
        $locale    = $locale ?: (service('request')->getLocale() ?: 'id');
        $nameField = $locale === 'id' ? 'name_id' : 'name_en';
        $baseUrl   = rtrim(base_url(), '/') . '/';

        $currPath  = trim((string) uri_string(), '/');
        $currQuery = trim((string) ($_SERVER['QUERY_STRING'] ?? ''), '?');
        $currFull  = $currQuery !== '' ? ($currPath . '?' . $currQuery) : $currPath;

        $activeModuleKey = '';
        $activeSubKey    = '';
        $activeItemIndex = -1;

        // Default fallback module: dashboard if authorized, else first module
        foreach ($authorizedMenu as $m) {
            if (($m['module_key'] ?? '') === 'dashboard') {
                $activeModuleKey = 'dashboard';
                break;
            }
        }
        if ($activeModuleKey === '' && ! empty($authorizedMenu)) {
            $activeModuleKey = (string) ($authorizedMenu[0]['module_key'] ?? '');
        }

        // Pass 1: Exact full (path+query) -> exact path -> prefix path match
        $bestScore = 0; // 3 = exact full, 2 = exact path, 1 = prefix path
        foreach ($authorizedMenu as $mod) {
            $modKey = (string) ($mod['module_key'] ?? '');
            foreach ($mod['sub_menus'] ?? [] as $sub) {
                $subUid = $modKey . '::' . ($sub['sub_key'] ?? $sub['id']);
                foreach ($sub['items'] ?? [] as $idx => $item) {
                    $route = trim((string) ($item['route'] ?? ''), '/');
                    if ($route === '' || $route === '#') {
                        continue;
                    }
                    $routePath = explode('?', $route, 2)[0];
                    $score     = 0;
                    if ($route === $currFull && $currQuery !== '') {
                        $score = 3;
                    } elseif ($routePath === $currPath) {
                        $score = 2;
                    } elseif ($routePath !== '' && str_starts_with($currPath, $routePath . '/')) {
                        $score = 1;
                    }

                    if ($score > $bestScore) {
                        $bestScore       = $score;
                        $activeModuleKey = $modKey;
                        $activeSubKey    = $subUid;
                        $activeItemIndex = $idx;
                    }
                }
            }
        }

        // Pass 2: Fallback by first URL segment matching module_key slug
        if ($bestScore === 0 && $currPath !== '') {
            $firstSeg = strtolower(explode('/', $currPath, 2)[0]);
            foreach ($authorizedMenu as $mod) {
                $modKey = (string) ($mod['module_key'] ?? '');
                $slug   = strtolower(str_replace('_', '-', $modKey));
                if ($firstSeg === $slug) {
                    $activeModuleKey = $modKey;
                    break;
                }
            }
        }

        // Collect sub_menus & sidebar_items for the resolved active module
        $subMenus      = [];
        $sidebarItems  = [];
        $activeSubLbl  = '';

        foreach ($authorizedMenu as $mod) {
            $modKey = (string) ($mod['module_key'] ?? '');
            if ($modKey !== $activeModuleKey) {
                continue;
            }
            $rawSubs = $mod['sub_menus'] ?? [];
            if ($activeSubKey === '' && ! empty($rawSubs)) {
                $firstSub     = $rawSubs[0];
                $activeSubKey = $modKey . '::' . ($firstSub['sub_key'] ?? $firstSub['id']);
            }

            foreach ($rawSubs as $sub) {
                $subUid   = $modKey . '::' . ($sub['sub_key'] ?? $sub['id']);
                $subLabel = (string) ($sub[$nameField] ?? $sub['name_en'] ?? '');
                $isActive = ($subUid === $activeSubKey);

                $subMenus[] = [
                    'key'       => $subUid,
                    'label'     => $subLabel,
                    'icon'      => (string) ($sub['icon'] ?? 'cil-menu'),
                    'color'     => (string) ($sub['color'] ?? 'blue'),
                    'is_active' => $isActive,
                ];

                if ($isActive) {
                    $activeSubLbl = $subLabel;
                    foreach ($sub['items'] ?? [] as $idx => $item) {
                        $rawRoute = (string) ($item['route'] ?? '');
                        $url      = $rawRoute !== ''
                            ? (str_starts_with($rawRoute, 'http') ? $rawRoute : $baseUrl . ltrim($rawRoute, '/'))
                            : '#';
                        $sidebarItems[] = [
                            'label'     => (string) ($item[$nameField] ?? $item['name_en'] ?? ''),
                            'icon'      => (string) ($item['icon'] ?? 'cil-menu'),
                            'url'       => $url,
                            'is_active' => ($idx === $activeItemIndex),
                        ];
                    }
                }
            }
            break;
        }

        $sidebarTitle = $activeSubLbl !== ''
            ? ($locale === 'id' ? 'Menu ' . $activeSubLbl : $activeSubLbl . ' Menu')
            : ($locale === 'id' ? 'Menu ' . ld('App.dashboard') : ld('App.dashboard') . ' Menu');

        return [
            'module_key'       => $activeModuleKey,
            'active_sub_key'   => $activeSubKey,
            'active_sub_label' => $activeSubLbl,
            'sidebar_title'    => $sidebarTitle,
            'sub_menus'        => $subMenus,
            'sidebar_items'    => $sidebarItems,
        ];
    }
}
