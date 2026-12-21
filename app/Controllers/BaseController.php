<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $session;

    /**
     * Data shared with views consistently.
     */
    protected array $viewData = [];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        $this->helpers = ['url', 'form', 'setting_helper'];

        parent::initController($request, $response, $logger);

        $this->session = service('session');

        // Load Authorized Menu & Routes for the UI (batched — 4 queries max instead of N+1)
        [$authTree, $authRoutes, $isSuper] = $this->buildAuthorizedAccess();
        $this->viewData['authorized_menu']      = $authTree;
        $this->viewData['authorized_routes']    = $authRoutes;
        $this->viewData['is_superadmin']        = $isSuper;
        $this->viewData['active_business_date'] = $this->getBusinessDate();
        $this->viewData['chat_unread_total']    = $this->getChatUnreadTotal();
    }

    /**
     * Hitung total pesan chat tim yang belum dibaca oleh user aktif (untuk SSR badge).
     */
    protected function getChatUnreadTotal(): int
    {
        $userId = (int) ($this->session->get('pms_user_id') ?? 0);
        if ($userId <= 0) {
            return 0;
        }
        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('pms_chat_messages') || !$db->tableExists('pms_chat_participants')) {
                return 0;
            }
            $row = $db->query(
                "SELECT COUNT(*) AS cnt
                 FROM pms_chat_messages m
                 JOIN pms_chat_participants cp
                   ON cp.conversation_id = m.conversation_id
                  AND cp.user_id = ?
                  AND cp.deleted_at IS NULL
                 WHERE m.deleted_at IS NULL
                   AND m.sender_id != ?
                   AND m.id > COALESCE(cp.last_read_message_id, 0)",
                [$userId, $userId]
            )->getRowArray();

            return (int) ($row['cnt'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Return the hotel's active Business Date (pms_property_settings.business_date),
     * falling back to system calendar date only if not configured yet.
     */
    protected function getBusinessDate(): string
    {
        try {
            return \App\Models\JournalEntryModel::getActiveBusinessDate();
        } catch (\Throwable $e) {
            return date('Y-m-d');
        }
    }

    /**
     * Return a DATETIME string anchored to the hotel's active Business Date
     * (so actual_check_in, actual_check_out, and payment_date follow backdated business_date).
     */
    protected function getBusinessTimestamp(): string
    {
        return $this->getBusinessDate() . ' ' . date('H:i:s');
    }

    /**
     * Legacy wrapper returning the authorized sidebar/module tree.
     */
    protected function getAuthorizedMenu(): array
    {
        return $this->viewData['authorized_menu'] ?? $this->buildAuthorizedAccess()[0];
    }

    /**
     * Build menu tree & route lookup map strictly from user role permissions.
     * Leaf menu items are ONLY shown when explicitly permitted (`menu_item_id` can_view=1),
     * preventing parent sub_menu/module flags from leaking unchecked child items.
     */
    protected function buildAuthorizedAccess(): array
    {
        $userId = session('pms_user_id');
        if (! $userId) {
            return [[], [], false];
        }

        $db        = \Config\Database::connect();
        $userModel = new \App\Models\PmsUserModel();
        $userData  = $userModel->getUserWithRoles((int) $userId);

        if (! $userData || empty($userData['is_active'])) {
            return [[], [], false];
        }

        $isSuper = ! empty($userData['is_superadmin']);
        $roleIds = array_column($userData['roles'] ?? [], 'id');

        if (! $isSuper && empty($roleIds)) {
            return [[], [], false];
        }

        // 1. Load active modules, sub-menus, and menu items in 3 queries
        $modules = $db->table('pms_modules')
                      ->where('is_active', 1)
                      ->where('deleted_at', null)
                      ->orderBy('sort_order', 'ASC')
                      ->get()->getResultArray();

        $subMenus = $db->table('pms_sub_menus')
                       ->where('is_active', 1)
                       ->where('deleted_at', null)
                       ->orderBy('sort_order', 'ASC')
                       ->get()->getResultArray();

        $menuItems = $db->table('pms_menu_items')
                        ->where('is_active', 1)
                        ->where('deleted_at', null)
                        ->orderBy('sort_order', 'ASC')
                        ->get()->getResultArray();

        // 2. Load permissions for all user roles in 1 query (skipped for superadmin)
        $allowedModules = [];
        $allowedSubs    = [];
        $allowedItems   = [];

        if (! $isSuper) {
            $perms = $db->table('pms_permissions')
                        ->whereIn('role_id', $roleIds)
                        ->where('can_view', 1)
                        ->get()->getResultArray();

            foreach ($perms as $p) {
                if (! empty($p['module_id'])) {
                    $allowedModules[(int) $p['module_id']] = true;
                }
                if (! empty($p['sub_menu_id'])) {
                    $allowedSubs[(int) $p['sub_menu_id']] = true;
                }
                if (! empty($p['menu_item_id'])) {
                    $allowedItems[(int) $p['menu_item_id']] = true;
                }
            }
        }

        // Group items by sub_menu_id
        $itemsBySub = [];
        foreach ($menuItems as $item) {
            $itemsBySub[(int) $item['sub_menu_id']][] = $item;
        }

        // Group sub-menus by module_id
        $subsByModule = [];
        foreach ($subMenus as $sub) {
            $subsByModule[(int) $sub['module_id']][] = $sub;
        }

        // 3. Assemble authorized tree with strict leaf checks & bottom-up parent visibility
        $authorizedTree   = [];
        $authorizedRoutes = [];

        foreach ($modules as $mod) {
            $modId      = (int) $mod['id'];
            $modAllowed = $isSuper || isset($allowedModules[$modId]);
            $childSubs  = $subsByModule[$modId] ?? [];
            $authSubs   = [];

            foreach ($childSubs as $sub) {
                $subId      = (int) $sub['id'];
                $subAllowed = $isSuper || isset($allowedSubs[$subId]);
                $childItems = $itemsBySub[$subId] ?? [];
                $authItems  = [];

                foreach ($childItems as $item) {
                    $itemId = (int) $item['id'];
                    if ($isSuper || isset($allowedItems[$itemId])) {
                        $authItems[] = $item;
                        if (! empty($item['route'])) {
                            $rClean = ltrim((string) $item['route'], '/');
                            $authorizedRoutes[$rClean] = true;
                            $baseOnly = trim(explode('?', $rClean)[0], '/');
                            if ($baseOnly !== '') {
                                $authorizedRoutes[$baseOnly] = true;
                            }
                        }
                    }
                }

                // Tampilkan sub-menu hanya jika punya item yang diizinkan, atau tidak punya item & sub-menu diizinkan
                if (! empty($authItems) || ($subAllowed && empty($childItems))) {
                    $sub['items'] = $authItems;
                    $authSubs[]   = $sub;
                }
            }

            // Tampilkan modul hanya jika punya sub-menu yang boleh dilihat, atau tidak punya sub-menu & modul diizinkan
            if (! empty($authSubs) || ($modAllowed && empty($childSubs))) {
                $mod['sub_menus'] = $authSubs;
                $authorizedTree[] = $mod;
            }
        }

        return [$authorizedTree, $authorizedRoutes, $isSuper];
    }
}
