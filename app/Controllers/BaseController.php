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
        [$authTree, $authRoutes, $isSuper, $isOwner, $actorRoleLevel] = $this->buildAuthorizedAccess();
        $canAllBranches = $isSuper || $actorRoleLevel >= \App\Models\PmsRoleModel::LEVEL_ADMIN_ONEPMS;
        $activeBranch   = $this->resolveActiveBranch($canAllBranches);
        $this->viewData['authorized_menu']         = $authTree;
        $this->viewData['authorized_routes']       = $authRoutes;
        $this->viewData['is_superadmin']           = $isSuper;
        $this->viewData['is_owner']                = $isOwner;
        $this->viewData['actor_role_level']        = $actorRoleLevel;
        $this->viewData['can_access_all_branches'] = $canAllBranches;
        $this->viewData['active_branch_id']        = $activeBranch ? (int) $activeBranch['id'] : null;
        $this->viewData['active_branch']           = $activeBranch;
        $this->viewData['active_business_date']    = $this->getBusinessDate();
        $this->viewData['chat_unread_total']       = $this->getChatUnreadTotal();
    }

    /**
     * Resolve and cache the logged-in user's property/branch context.
     * Property-scoped users (Admin Property, Owner & Staff) always resolve to their assigned property (or main property fallback).
     */
    protected function resolveActiveBranch(bool $canAllBranches): ?array
    {
        $userId = (int) ($this->session->get('pms_user_id') ?? 0);
        if ($userId <= 0) {
            return null;
        }

        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('pms_branches')) {
                return null;
            }

            $userRow  = $db->table('pms_users')->select('branch_id')->where('id', $userId)->get()->getRowArray();
            $branchId = ! empty($userRow['branch_id']) ? (int) $userRow['branch_id'] : null;
            $branch   = null;

            if ($branchId) {
                $branch = $db->table('pms_branches')
                    ->select('id, code, name')
                    ->where('id', $branchId)
                    ->where('deleted_at', null)
                    ->get()->getRowArray();
            }

            if (! $branch && ! $canAllBranches) {
                $branch = $db->table('pms_branches')
                    ->select('id, code, name')
                    ->where('is_active', 1)
                    ->where('deleted_at', null)
                    ->orderBy('is_main', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->limit(1)
                    ->get()->getRowArray();
            }

            $this->session->set([
                'pms_branch_id'        => $branch ? (int) $branch['id'] : null,
                'pms_branch_code'      => $branch['code'] ?? null,
                'pms_branch_name'      => $branch['name'] ?? null,
                'pms_can_all_branches' => $canAllBranches,
            ]);

            return $branch ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Return numeric hierarchy level of the logged-in user (100=SuperAdmin, 80=Admin OnePMS, 50=Admin Property, 10=Staff).
     */
    protected function getActorRoleLevel(): int
    {
        return (int) ($this->viewData['actor_role_level'] ?? \App\Models\PmsRoleModel::LEVEL_STAFF);
    }

    /**
     * True for SuperAdmin (100) and Admin OnePMS (80); false for Admin Property (50) and Staff (10).
     */
    protected function canAccessAllBranches(): bool
    {
        return ! empty($this->viewData['can_access_all_branches']);
    }

    /**
     * Return the enforced branch/property ID for the current user.
     * SuperAdmin & Admin OnePMS return null (all properties); Admin Property & Staff return their locked property ID.
     */
    protected function getScopedBranchId(): ?int
    {
        if ($this->canAccessAllBranches()) {
            return null;
        }

        return ! empty($this->viewData['active_branch_id']) ? (int) $this->viewData['active_branch_id'] : null;
    }

    /**
     * Highest target role_level that the current actor is permitted to view, assign, or manage:
     * - SuperAdmin (100)     -> 100 (all roles & users)
     * - Admin OnePMS (80)    -> 80  (Admin OnePMS, Admin Property & Staff — CANNOT see/create/edit SuperAdmin)
     * - Admin Property (50)  -> 50  (Admin Property & Staff in own property — CANNOT see/touch Admin OnePMS or SuperAdmin)
     * - Staff (<50)          -> 49  (Staff in own property only — CANNOT see/touch any Admin tier)
     */
    protected function getMaxManageableRoleLevel(): int
    {
        $lvl = $this->getActorRoleLevel();
        if ($lvl >= \App\Models\PmsRoleModel::LEVEL_SUPERADMIN) {
            return \App\Models\PmsRoleModel::LEVEL_SUPERADMIN;
        }
        if ($lvl >= \App\Models\PmsRoleModel::LEVEL_ADMIN_ONEPMS) {
            return \App\Models\PmsRoleModel::LEVEL_ADMIN_ONEPMS;
        }
        if ($lvl >= \App\Models\PmsRoleModel::LEVEL_ADMIN_PROPERTY) {
            return \App\Models\PmsRoleModel::LEVEL_ADMIN_PROPERTY;
        }

        return \App\Models\PmsRoleModel::LEVEL_ADMIN_PROPERTY - 1;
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
     * Resolve allowed menu_item_id map based on the property's active package
     * (sa_tenants.feature_access_mode === 'CUSTOM' -> sa_tenant_feature_access).
     * Returns null when all active package modules/items are permitted.
     */
    protected function getPackageAllowedItemIds($db): ?array
    {
        try {
            if (! $db->tableExists('sa_tenants') || ! $db->tableExists('sa_tenant_feature_access')) {
                return null;
            }
            $tenant = $db->table('sa_tenants')
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();

            if (! $tenant || strtoupper((string) ($tenant['feature_access_mode'] ?? 'ALL')) !== 'CUSTOM') {
                return null;
            }

            $rows = $db->table('sa_tenant_feature_access')
                ->select('menu_item_id')
                ->where('tenant_id', (int) $tenant['id'])
                ->where('is_enabled', 1)
                ->get()
                ->getResultArray();

            $map = [];
            foreach ($rows as $r) {
                $map[(int) $r['menu_item_id']] = true;
            }
            return $map;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Build menu tree & route lookup map strictly from user role permissions.
     * Leaf menu items are ONLY shown when explicitly permitted (`menu_item_id` can_view=1),
     * preventing parent sub_menu/module flags from leaking unchecked child items.
     * Role 'owner' receives full access to all active modules/items within the property package.
     */
    protected function buildAuthorizedAccess(): array
    {
        $userId = session('pms_user_id');
        if (! $userId) {
            return [[], [], false, false, \App\Models\PmsRoleModel::LEVEL_STAFF];
        }

        $db        = \Config\Database::connect();
        $userModel = new \App\Models\PmsUserModel();
        $userData  = $userModel->getUserWithRoles((int) $userId);

        if (! $userData || empty($userData['is_active'])) {
            return [[], [], false, false, \App\Models\PmsRoleModel::LEVEL_STAFF];
        }

        $isSuper   = ! empty($userData['is_superadmin']);
        $isOwner   = ! empty($userData['is_owner']);
        $roleLevel = (int) ($userData['role_level'] ?? ($isSuper ? \App\Models\PmsRoleModel::LEVEL_SUPERADMIN : \App\Models\PmsRoleModel::LEVEL_STAFF));
        $roleIds   = array_column($userData['roles'] ?? [], 'id');

        if (! $isSuper && ! $isOwner && empty($roleIds)) {
            return [[], [], false, false, $roleLevel];
        }

        $packageAllowedItems  = $this->getPackageAllowedItemIds($db);
        $hasFullPackageAccess = $isSuper || $isOwner;
        $isPropertyAdminOnly  = ! $isSuper && ! $isOwner && ! empty($userData['is_admin_property']);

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

        // 2. Load permissions for all user roles in 1 query (skipped for superadmin & owner)
        $allowedModules = [];
        $allowedSubs    = [];
        $allowedItems   = [];

        if (! $hasFullPackageAccess) {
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
            $modAllowed = $hasFullPackageAccess || isset($allowedModules[$modId]);
            $childSubs  = $subsByModule[$modId] ?? [];
            $authSubs   = [];

            foreach ($childSubs as $sub) {
                // Admin Property is strictly prohibited from seeing Settings -> System
                if ($isPropertyAdminOnly && in_array((string) ($sub['sub_key'] ?? ''), ['system', 'system_log'], true)) {
                    continue;
                }

                $subId      = (int) $sub['id'];
                $subAllowed = $hasFullPackageAccess || isset($allowedSubs[$subId]);
                $childItems = $itemsBySub[$subId] ?? [];
                $authItems  = [];

                foreach ($childItems as $item) {
                    $itemRoute = ltrim((string) ($item['route'] ?? ''), '/');
                    if ($isPropertyAdminOnly && str_starts_with($itemRoute, 'setup/system')) {
                        continue;
                    }

                    $itemId = (int) $item['id'];
                    $inPackage = $isSuper || $packageAllowedItems === null || isset($packageAllowedItems[$itemId]);
                    if ($inPackage && ($hasFullPackageAccess || isset($allowedItems[$itemId]))) {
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

        return [$authorizedTree, $authorizedRoutes, $isSuper, $isOwner, $roleLevel];
    }
}
