<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\PmsUserModel;

class PmsAuthFilter implements FilterInterface
{
    /**
     * Cek autentikasi & otorisasi sebelum request diproses.
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = service('session');
        $userId  = $session->get('pms_user_id');

        $uri      = $request->getUri()->getPath();
        $cleanUri = trim(str_replace('index.php', '', $uri), '/');

        // 1. Halaman publik yang boleh diakses tanpa login
        $excludedRoutes = ['', 'login-as-admin', 'logout', 'home/setLang', 'login/auth'];
        if (in_array($cleanUri, $excludedRoutes, true) || str_starts_with($cleanUri, 'home/setLang/')) {
            return;
        }

        if (! $userId) {
            return $this->deny($request, '/', 'Silahkan login terlebih dahulu.', 401);
        }

        $userModel = new PmsUserModel();
        $userData  = $userModel->getUserWithRoles((int) $userId);

        if (! $userData || empty($userData['is_active'])) {
            $session->destroy();
            return $this->deny($request, '/', 'Akun tidak aktif atau sesi tidak valid.', 401);
        }

        // 2. Bypass Superadmin (role aktif & tidak terhapus)
        if (! empty($userData['is_superadmin'])) {
            return;
        }

        $roleIds = array_column($userData['roles'] ?? [], 'id');
        if (empty($roleIds)) {
            return $this->deny($request, '/', 'Akun Anda belum memiliki role aktif. Hubungi Administrator.', 403);
        }

        // 3. Cocokkan URI dengan route menu item (abaikan query string, pilih prefix terpanjang)
        $db    = \Config\Database::connect();
        $items = $db->table('pms_menu_items mi')
                    ->select('mi.id, mi.sub_menu_id, mi.route, sm.module_id')
                    ->join('pms_sub_menus sm', 'sm.id = mi.sub_menu_id')
                    ->where('mi.deleted_at', null)
                    ->where('mi.route IS NOT NULL', null, false)
                    ->where('mi.route !=', '')
                    ->get()->getResultArray();

        $matchedItems = [];
        $bestLength   = 0;

        foreach ($items as $item) {
            $baseRoute = trim(explode('?', $item['route'])[0], '/');
            if ($baseRoute === '' || $baseRoute === '#') {
                continue;
            }

            if ($cleanUri === $baseRoute || str_starts_with($cleanUri, $baseRoute . '/')) {
                $len = strlen($baseRoute);
                if ($len > $bestLength) {
                    $bestLength   = $len;
                    $matchedItems = [$item];
                } elseif ($len === $bestLength) {
                    $matchedItems[] = $item;
                }
            }
        }

        if (empty($matchedItems)) {
            return;
        }

        // Tentukan action permission dari URI/method
        $action = $this->resolveAction($request, $cleanUri);

        // Cek apakah salah satu menu item yang cocok (atau induk sub-menu/module-nya) diizinkan
        $itemIds   = array_values(array_unique(array_column($matchedItems, 'id')));
        $subIds    = array_values(array_unique(array_column($matchedItems, 'sub_menu_id')));
        $moduleIds = array_values(array_unique(array_column($matchedItems, 'module_id')));

        $hasAccess = $db->table('pms_permissions')
                        ->whereIn('role_id', $roleIds)
                        ->where($action, 1)
                        ->groupStart()
                            ->whereIn('menu_item_id', $itemIds)
                            ->orWhereIn('sub_menu_id', $subIds)
                            ->orWhereIn('module_id', $moduleIds)
                        ->groupEnd()
                        ->countAllResults() > 0;

        if (! $hasAccess) {
            return $this->deny($request, '/', 'Anda tidak memiliki izin untuk mengakses halaman atau aksi tersebut.', 403);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    /**
     * Petakan URL/method menjadi kolom permission (can_view, can_create, can_edit, can_delete, can_export).
     */
    private function resolveAction(RequestInterface $request, string $cleanUri): string
    {
        $method = strtolower($request->getMethod());
        $lower  = strtolower($cleanUri);

        if (preg_match('#/(delete|delete-role|revoke|clear)(/|$)#', $lower)) {
            return 'can_delete';
        }
        if (preg_match('#/(create|store|store-role|store-ajax|assign|generate)(/|$)#', $lower)) {
            return 'can_create';
        }
        if (preg_match('#/(edit|update|update-role|toggle|sync|restore|update-ajax)(/|$)#', $lower)) {
            return 'can_edit';
        }
        if (preg_match('#/(export|download)(/|$)#', $lower)) {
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
