<?php

namespace App\Filters;

use App\Libraries\SecurityGuard;
use App\Models\PmsUserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PmsAuthFilter implements FilterInterface
{
    /**
     * Alias URI controller agar sub-endpoint tanpa kesamaan prefix persis
     * tetap terikat ke permission menu item masing-masing.
     */
    private const ROUTE_ALIASES = [
        'setup/room/types'               => 'setup/type-list',
        'front-office/reservation/create'=> 'front-office/reservation?tab=new',
        'front-office/reservation/store' => 'front-office/reservation?tab=new',
        'front-office/group-ci/save-rooming-list' => 'front-office/group-rooming-list',
        'front-office/group-ci/process-checkin'   => 'front-office/group-check-in',
        'front-office/group-ci/process-checkout'  => 'front-office/group-check-out',
        'front-office/group-ci'                   => 'front-office/group-arrival',
    ];

    /**
     * Cek autentikasi & otorisasi sebelum request diproses.
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = service('session');
        $userId  = $session->get('pms_user_id');

        $uri      = $request->getUri()->getPath();
        $cleanUri = trim(str_replace('index.php', '', $uri), '/');
        $ip       = SecurityGuard::getClientIp($request);
        $ua       = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
        $policy   = SecurityGuard::getPolicy();

        // 0. Zero-Trust IP Whitelist Check on every request (when enabled)
        if (! SecurityGuard::isIpAllowed($ip)) {
            if (! in_array($cleanUri, ['home/setLang'], true) && ! str_starts_with($cleanUri, 'home/setLang/')) {
                SecurityGuard::logEvent('IP_BLOCKED', 'CRITICAL', null, $userId ? (int) $userId : null, null, $ip, $ua, "Blocked request to /{$cleanUri}");
                return $this->deny($request, '/', 'Akses ditolak: IP Anda (' . $ip . ') tidak terdaftar di IP Whitelist hotel.', 403);
            }
        }

        // 0b. Keep CI4 _ci_previous_url in sync with the actual submitting page on form POSTs & language switch
        //     (prevents redirect()->back() from jumping back to /dashboard after SPA navigation or multi-tab usage)
        if (in_array(strtolower($request->getMethod()), ['post', 'put', 'patch', 'delete'], true) || str_starts_with($cleanUri, 'home/setLang')) {
            $referer = trim((string) ($request->getHeaderLine('Referer') ?: ($_SERVER['HTTP_REFERER'] ?? '')));
            if ($referer !== '') {
                $refHost  = strtolower((string) (parse_url($referer, PHP_URL_HOST) ?? ''));
                $baseHost = strtolower((string) ($request->getUri()->getHost() ?: (parse_url((string) config('App')->baseURL, PHP_URL_HOST) ?? '')));
                $refPath  = trim((string) (parse_url($referer, PHP_URL_PATH) ?? ''), '/');
                if ($refHost !== '' && $refHost === $baseHost && ! str_starts_with($refPath, 'login') && ! str_starts_with($refPath, 'logout')) {
                    $session->set('_ci_previous_url', $referer);
                }
            }
        }

        // 0c. Internal SuperAdmin API & Cron Heartbeat use their own API-key verification (stateless, no browser session)
        if (str_starts_with($cleanUri, 'internal/super-admin/') || $cleanUri === 'cron/sa-heartbeat') {
            return;
        }

        // 1. Halaman publik yang boleh diakses tanpa login
        $excludedRoutes = ['', 'login-as-admin', 'logout', 'home/setLang', 'login/auth', 'login/2fa', 'login/2fa/verify', 'security/device-pending'];
        if (in_array($cleanUri, $excludedRoutes, true) || str_starts_with($cleanUri, 'home/setLang/')) {
            return;
        }

        if (! $userId) {
            return $this->deny($request, '/', 'Silahkan login terlebih dahulu.', 401);
        }

        // 1b. Idle Session Timeout Check
        $idleMins = (int) ($policy['session_idle_minutes'] ?? 0);
        $lastAct  = (int) ($session->get('pms_last_activity') ?? 0);
        if ($idleMins > 0 && $lastAct > 0 && (time() - $lastAct) > ($idleMins * 60)) {
            SecurityGuard::logEvent('IDLE_TIMEOUT', 'INFO', null, (int) $userId, null, $ip, $ua, "Session expired after {$idleMins}m idle");
            $session->destroy();
            return $this->deny($request, '/', "Sesi berakhir otomatis karena tidak aktif selama {$idleMins} menit. Silahkan login kembali.", 401);
        }
        $session->set('pms_last_activity', time());

        $userModel = new PmsUserModel();
        $userData  = $userModel->getUserWithRoles((int) $userId);

        if (! $userData || empty($userData['is_active'])) {
            $session->destroy();
            return $this->deny($request, '/', 'Akun tidak aktif atau sesi tidak valid.', 401);
        }

        // 1c. Single Active Session Enforcement (prevents stolen/duplicate session cookie hijack)
        $sessToken = (string) ($session->get('pms_session_token') ?? '');
        if (! empty($policy['single_session_per_user']) && $sessToken !== '' && ! empty($userData['active_session_token']) && ! hash_equals((string) $userData['active_session_token'], $sessToken)) {
            SecurityGuard::logEvent('SESSION_HIJACK_PREVENTED', 'CRITICAL', $userData['username'] ?? null, (int) $userId, null, $ip, $ua, 'Session invalidated: newer login or token mismatch');
            $session->destroy();
            return $this->deny($request, '/', 'Sesi Anda dihentikan karena akun login dari perangkat/sesi lain.', 401);
        }

        // 1d. Live Device Trust Enforcement (if Admin revokes/blocks a device, kick out immediately)
        if (! empty($policy['enforce_device_approval'])) {
            $sessDevId = (int) ($session->get('pms_device_id') ?? 0);
            $curDev    = SecurityGuard::getCurrentRegisteredDevice();
            if ($sessDevId > 0 && (! $curDev || (int) $curDev['id'] !== $sessDevId || $curDev['status'] !== 'Approved')) {
                SecurityGuard::logEvent('DEVICE_BLOCKED', 'CRITICAL', $userData['username'] ?? null, (int) $userId, $sessDevId, $ip, $ua, 'Active session terminated: device not Approved');
                $session->destroy();
                return $this->deny($request, '/security/device-pending', 'Perangkat ini belum disetujui atau telah diblokir oleh Administrator.', 403);
            }
        }

        // 2. Bypass Superadmin (role aktif & tidak terhapus)
        if (! empty($userData['is_superadmin'])) {
            return;
        }

        // 2b. Role Property Owner: Full akses sesuai paket properti aktif
        if (! empty($userData['is_owner'])) {
            try {
                $db = \Config\Database::connect();
                if ($db->tableExists('sa_tenants') && $db->tableExists('sa_tenant_feature_access')) {
                    $tenant = $db->table('sa_tenants')
                        ->where('deleted_at', null)
                        ->orderBy('id', 'ASC')
                        ->get()
                        ->getRowArray();

                    if ($tenant && strtoupper((string) ($tenant['feature_access_mode'] ?? 'ALL')) === 'CUSTOM') {
                        // Cek apakah route terikat ke menu item tertentu yang tidak aktif di paket
                        $matchedItem = $db->table('pms_menu_items')
                            ->select('id')
                            ->where('deleted_at', null)
                            ->where('is_active', 1)
                            ->groupStart()
                                ->where('route', $cleanUri)
                                ->orWhere('route', '/' . $cleanUri)
                            ->groupEnd()
                            ->get()
                            ->getRowArray();

                        if ($matchedItem) {
                            $enabledInPkg = $db->table('sa_tenant_feature_access')
                                ->where('tenant_id', (int) $tenant['id'])
                                ->where('menu_item_id', (int) $matchedItem['id'])
                                ->where('is_enabled', 1)
                                ->countAllResults();

                            if ($enabledInPkg === 0) {
                                return $this->deny($request, '/dashboard', 'Fitur ini tidak termasuk dalam paket properti Anda.', 403);
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                // Fallback allow if tenant package tables are not present
            }
            return;
        }

        $roleIds = array_column($userData['roles'] ?? [], 'id');
        if (empty($roleIds)) {
            return $this->deny($request, '/', 'Akun Anda belum memiliki role aktif. Hubungi Administrator.', 403);
        }

        // 3. Normalisasi alias URI jika ada (mempertahankan ?tab=... asli jika tidak di-override alias)
        $targetUri = $cleanUri;
        $reqTab    = '';
        if (method_exists($request, 'getGet')) {
            $reqTab = strtolower(trim((string) ($request->getGet('tab') ?? '')));
        }

        foreach (self::ROUTE_ALIASES as $aliasPrefix => $mappedRoute) {
            if ($cleanUri === $aliasPrefix || str_starts_with($cleanUri, $aliasPrefix . '/')) {
                if (str_contains($mappedRoute, '?tab=')) {
                    [$targetUri, $aliasQuery] = explode('?', $mappedRoute, 2);
                    parse_str($aliasQuery, $aq);
                    $reqTab = strtolower((string) ($aq['tab'] ?? $reqTab));
                } else {
                    $targetUri = $mappedRoute;
                }
                break;
            }
        }

        // 4. Cocokkan URI dengan route menu item aktif (pilih prefix terpanjang, hormati ?tab= jika ada)
        $db    = \Config\Database::connect();
        $items = $db->table('pms_menu_items mi')
                    ->select('mi.id, mi.sub_menu_id, mi.route, sm.module_id')
                    ->join('pms_sub_menus sm', 'sm.id = mi.sub_menu_id')
                    ->where('mi.is_active', 1)
                    ->where('mi.deleted_at', null)
                    ->where('mi.route IS NOT NULL', null, false)
                    ->where('mi.route !=', '')
                    ->get()->getResultArray();

        $matchedItems = [];
        $bestLength   = 0;

        foreach ($items as $item) {
            $routeParts = explode('?', (string) $item['route'], 2);
            $baseRoute  = trim($routeParts[0], '/');
            if ($baseRoute === '' || $baseRoute === '#') {
                continue;
            }

            if ($targetUri === $baseRoute || str_starts_with($targetUri, $baseRoute . '/')) {
                $item['route_tab'] = '';
                if (isset($routeParts[1])) {
                    parse_str($routeParts[1], $rq);
                    $item['route_tab'] = strtolower((string) ($rq['tab'] ?? ''));
                }

                $len = strlen($baseRoute);
                if ($len > $bestLength) {
                    $bestLength   = $len;
                    $matchedItems = [$item];
                } elseif ($len === $bestLength) {
                    $matchedItems[] = $item;
                }
            }
        }

        // Jika request membawa ?tab=... dan menu item memiliki variasi ?tab=..., persempit kecocokan ke tab tsb
        if ($reqTab !== '' && ! empty($matchedItems)) {
            $tabMatched = array_values(array_filter(
                $matchedItems,
                static fn ($m) => ($m['route_tab'] ?? '') === $reqTab
            ));
            if (! empty($tabMatched)) {
                $matchedItems = $tabMatched;
            }
        }

        // Khusus membuka detail /front-office/folio/{id} (GET) boleh jika punya salah satu menu Kasir (Dalam Kamar/Sudah Keluar/Folio Grup/Cari Folio)
        if ($reqTab === '' && ($targetUri === 'front-office/folio' || str_starts_with($targetUri, 'front-office/folio/')) && strtolower($request->getMethod()) === 'get') {
            foreach ($items as $it) {
                $br = trim(explode('?', (string) $it['route'])[0], '/');
                if ($br === 'front-office/cashier' || $br === 'front-office/folio') {
                    $matchedItems[] = $it;
                }
            }
        }

        $action = $this->resolveAction($request, $cleanUri);

        if (! empty($matchedItems)) {
            $itemIds = array_values(array_unique(array_column($matchedItems, 'id')));

            $hasAccess = $db->table('pms_permissions')
                            ->whereIn('role_id', $roleIds)
                            ->where($action, 1)
                            ->whereIn('menu_item_id', $itemIds)
                            ->countAllResults() > 0;

            if (! $hasAccess) {
                return $this->deny($request, '/', 'Anda tidak memiliki izin untuk mengakses halaman atau aksi tersebut.', 403);
            }

            return;
        }

        // 5. Fallback proteksi tingkat modul jika route berada di dalam prefix modul PMS namun belum punya item menu spesifik
        $firstSegment = explode('/', $targetUri)[0] ?? '';
        $moduleKeyMap = [
            'dashboard'    => 'dashboard',
            'front-office' => 'front_office',
            'housekeeping' => 'housekeeping',
            'fnb'          => 'fnb',
            'sales'        => 'sales',
            'engineering'  => 'engineering',
            'hrd'          => 'hrd',
            'accounting'   => 'accounting',
            'reports'      => 'reports',
            'setup'        => 'setup',
            'info'         => 'info',
        ];

        if (isset($moduleKeyMap[$firstSegment])) {
            $modKey = $moduleKeyMap[$firstSegment];
            $modRow = $db->table('pms_modules')
                         ->select('id')
                         ->where('module_key', $modKey)
                         ->where('deleted_at', null)
                         ->get()->getRowArray();

            if (! $modRow) {
                return $this->deny($request, '/', 'Modul tidak ditemukan.', 403);
            }

            $modId = (int) $modRow['id'];
            $hasModuleAccess = $db->table('pms_permissions p')
                ->join('pms_menu_items mi', 'mi.id = p.menu_item_id', 'left')
                ->join('pms_sub_menus sm', 'sm.id = COALESCE(p.sub_menu_id, mi.sub_menu_id)', 'left')
                ->whereIn('p.role_id', $roleIds)
                ->where("p.{$action}", 1)
                ->groupStart()
                    ->where('p.module_id', $modId)
                    ->orWhere('sm.module_id', $modId)
                ->groupEnd()
                ->countAllResults() > 0;

            if (! $hasModuleAccess) {
                return $this->deny($request, '/', 'Anda tidak memiliki izin untuk mengakses modul tersebut.', 403);
            }
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Keep CI4 _ci_previous_url updated on SPA GET page navigations (which send X-Requested-With: XMLHttpRequest)
        // so redirect()->back() and language switch always stay on the current page instead of bouncing to /dashboard.
        if (strtolower($request->getMethod()) !== 'get') {
            return;
        }
        if ($response instanceof \CodeIgniter\HTTP\RedirectResponse || $response instanceof \CodeIgniter\HTTP\DownloadResponse) {
            return;
        }
        if ($response->getStatusCode() !== 200) {
            return;
        }
        $contentType = strtolower((string) $response->getHeaderLine('Content-Type'));
        if (! str_contains($contentType, 'text/html')) {
            return;
        }

        $isSpa = $request->getHeaderLine('X-PMS-SPA') === '1';
        $isAjax = method_exists($request, 'isAJAX') && $request->isAJAX();
        if ($isAjax && ! $isSpa) {
            return;
        }

        $cleanUri = trim(str_replace('index.php', '', $request->getUri()->getPath()), '/');
        if ($cleanUri === 'logout' || str_starts_with($cleanUri, 'home/setLang') || str_starts_with($cleanUri, 'login')) {
            return;
        }

        $session = service('session');
        if ($session->get('pms_user_id')) {
            $session->set('_ci_previous_url', (string) current_url(true));
        }
    }

    /**
     * Petakan URL/method menjadi kolom permission (can_view, can_create, can_edit, can_delete, can_export).
     */
    private function resolveAction(RequestInterface $request, string $cleanUri): string
    {
        $method = strtolower($request->getMethod());
        $lower  = strtolower($cleanUri);

        if (preg_match('#/(delete|delete-role|revoke|clear|void|cancel|noshow|remove)(/|$)#', $lower)) {
            return 'can_delete';
        }
        if (preg_match('#/(create|store|store-role|store-ajax|assign|generate|bulk-generate|add|post-charge|post-payment|post-room-charge)(/|$)#', $lower)) {
            return 'can_create';
        }
        if (preg_match('#/(edit|update|update-role|update-room|toggle|sync|restore|update-ajax|bulk-update|release|set-default|set-main|save|global-mode|apply-default|process|check-in|check-out)(/|$)#', $lower)) {
            return 'can_edit';
        }
        if (preg_match('#/(export|download|print)(/|$)#', $lower)) {
            return 'can_export';
        }

        return $method === 'post' ? 'can_edit' : 'can_view';
    }

    private function deny(RequestInterface $request, string $redirectTo, string $message, int $statusCode)
    {
        if (method_exists($request, 'isAJAX') && $request->isAJAX()) {
            return service('response')
                ->setStatusCode($statusCode)
                ->setJSON(['status' => 'error', 'message' => $message]);
        }

        return redirect()->to($redirectTo)->with('error', $message);
    }
}
