<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\PmsPermissionModel;
use App\Models\PmsRoleModel;
use App\Models\PmsModuleModel;
use App\Models\PmsSubMenuModel;
use App\Models\PmsMenuItemModel;

class PermissionController extends BaseController
{
    protected PmsPermissionModel $permModel;
    protected PmsRoleModel       $roleModel;
    protected PmsModuleModel     $moduleModel;
    protected PmsSubMenuModel    $subMenuModel;
    protected PmsMenuItemModel   $itemModel;

    public function __construct()
    {
        $this->permModel    = new PmsPermissionModel();
        $this->roleModel    = new PmsRoleModel();
        $this->moduleModel  = new PmsModuleModel();
        $this->subMenuModel = new PmsSubMenuModel();
        $this->itemModel    = new PmsMenuItemModel();
    }

    /** GET /setup/users/permissions — Daftar Role (Tabel Baris) */
    public function index(): string
    {
        $db    = db_connect();
        $roles = $this->roleModel->withDeleted(false)->orderBy('name', 'ASC')->findAll();
        $roles = array_values(array_filter($roles, fn ($r) => $this->canManageRole($r)));

        // Hitung jumlah user aktif per role (1 query)
        $userCounts = $db->table('pms_user_roles ur')
                         ->select('ur.role_id, COUNT(DISTINCT ur.user_id) as total')
                         ->join('pms_users u', 'u.id = ur.user_id')
                         ->where('ur.revoked_at', null)
                         ->where('u.deleted_at', null)
                         ->groupBy('ur.role_id')
                         ->get()->getResultArray();
        $userCountMap = array_column($userCounts, 'total', 'role_id');

        // Hitung jumlah izin aktif (menu item / sub-menu leaf) per role (1 query)
        $permCounts = $db->table('pms_permissions')
                         ->select('role_id, COUNT(*) as total')
                         ->where('can_view', 1)
                         ->groupStart()
                             ->where('menu_item_id IS NOT NULL', null, false)
                             ->orWhere('sub_menu_id IS NOT NULL', null, false)
                         ->groupEnd()
                         ->groupBy('role_id')
                         ->get()->getResultArray();
        $permCountMap = array_column($permCounts, 'total', 'role_id');

        foreach ($roles as &$role) {
            $role['user_count'] = (int) ($userCountMap[$role['id']] ?? 0);
            $role['perm_count'] = (int) ($permCountMap[$role['id']] ?? 0);
        }

        return view('setup/users/permissions/index', array_merge($this->viewData, [
            'roles' => $roles,
        ]));
    }

    /** POST /setup/users/permissions/store-role */
    public function storeRole()
    {
        $rules = [
            'role_key' => 'required|max_length[50]|alpha_dash|is_unique[pms_roles.role_key]',
            'name'     => 'required|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $isSuperActor = ! empty($this->viewData['is_superadmin']);
        $isSuperFlag  = $isSuperActor ? (int) $this->request->getPost('is_superadmin') : 0;
        $newRoleLevel = $isSuperFlag ? PmsRoleModel::LEVEL_SUPERADMIN : PmsRoleModel::LEVEL_STAFF;

        $insertData = [
            'role_key'      => strtolower(trim((string) $this->request->getPost('role_key'))),
            'name'          => trim((string) $this->request->getPost('name')),
            'description'   => trim((string) $this->request->getPost('description')),
            'is_superadmin' => $isSuperFlag,
            'is_active'     => 1,
            'created_by'    => session('pms_user_id'),
            'updated_by'    => session('pms_user_id'),
        ];
        if (db_connect()->fieldExists('role_level', 'pms_roles')) {
            $insertData['role_level'] = $newRoleLevel;
        }

        $this->roleModel->insert($insertData);

        return redirect()->to('setup/users/permissions')->with('success', ld('App.role_added'));
    }

    /** POST /setup/users/permissions/update-role/(:num) */
    public function updateRole(int $id)
    {
        $role = $this->roleModel->find($id);
        if (! $role) {
            return redirect()->back()->with('error', 'Role tidak ditemukan.');
        }

        if (! $this->canManageRole($role)) {
            return redirect()->to('setup/users/permissions')->with('error', pms_t('Anda tidak memiliki izin mengubah role ini.', 'You do not have permission to edit this role.'));
        }

        $rules = [
            'role_key' => "required|max_length[50]|alpha_dash|is_unique[pms_roles.role_key,id,{$id}]",
            'name'     => 'required|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $isSuperActor = ! empty($this->viewData['is_superadmin']);
        $isSuper      = $isSuperActor ? (int) $this->request->getPost('is_superadmin') : 0;
        $isActive     = (int) $this->request->getPost('is_active');

        // Lindungi role superadmin terakhir agar tidak dinonaktifkan / dicabut status superadmin-nya
        if (! empty($role['is_superadmin']) && ($isSuper === 0 || $isActive === 0)) {
            $otherSuperCount = $this->roleModel
                ->where('is_superadmin', 1)
                ->where('is_active', 1)
                ->where('id !=', $id)
                ->countAllResults();

            if ($otherSuperCount === 0) {
                return redirect()->back()->with('error', 'Role Superadmin terakhir harus tetap aktif sebagai Superadmin.');
            }
        }

        $this->roleModel->update($id, [
            'role_key'      => strtolower(trim((string) $this->request->getPost('role_key'))),
            'name'          => trim((string) $this->request->getPost('name')),
            'description'   => trim((string) $this->request->getPost('description')),
            'is_superadmin' => $isSuper,
            'is_active'     => $isActive,
            'updated_by'    => session('pms_user_id'),
        ]);

        return redirect()->to('setup/users/permissions')->with('success', ld('App.role_updated'));
    }

    /** POST /setup/users/permissions/delete-role/(:num) */
    public function deleteRole(int $id)
    {
        $role = $this->roleModel->find($id);
        if (! $role) {
            return redirect()->back()->with('error', 'Role tidak ditemukan.');
        }

        if (! $this->canManageRole($role)) {
            return redirect()->to('setup/users/permissions')->with('error', pms_t('Anda tidak memiliki izin menghapus role ini.', 'You do not have permission to delete this role.'));
        }

        if (! empty($role['is_superadmin']) || PmsRoleModel::resolveRoleLevel($role) >= PmsRoleModel::LEVEL_ADMIN_PROPERTY) {
            return redirect()->back()->with('error', pms_t('Role sistem bawaan (Super Admin, Admin OnePMS, Admin Property) tidak boleh dihapus.', 'Built-in system admin roles cannot be deleted.'));
        }

        $activeUsers = db_connect()->table('pms_user_roles ur')
                                   ->join('pms_users u', 'u.id = ur.user_id')
                                   ->where('ur.role_id', $id)
                                   ->where('ur.revoked_at', null)
                                   ->where('u.deleted_at', null)
                                   ->countAllResults();

        if ($activeUsers > 0) {
            return redirect()->back()->with('error', "Role masih digunakan oleh {$activeUsers} user aktif. Ubah role user terlebih dahulu.");
        }

        $this->roleModel->update($id, ['deleted_by' => session('pms_user_id')]);
        $this->roleModel->delete($id);

        return redirect()->to('setup/users/permissions')->with('success', ld('App.role_deleted'));
    }

    /** GET /setup/users/permissions/show — Redirect ke role pertama */
    public function showDefault()
    {
        $roles     = $this->roleModel->withDeleted(false)->orderBy('name', 'ASC')->findAll();
        $allowed   = array_values(array_filter($roles, fn ($r) => $this->canManageRole($r)));
        $firstRole = $allowed[0] ?? null;
        if (! $firstRole) {
            return redirect()->to('setup/users/permissions')->with('error', 'Belum ada role tersedia.');
        }

        return redirect()->to('setup/users/permissions/show/' . $firstRole['id']);
    }

    /** POST /setup/users/permissions/apply-default/{role_id} — Terapkan standar role */
    public function applyDefault(int $roleId)
    {
        $role = $this->roleModel->find($roleId);
        if (! $role) {
            return redirect()->to('setup/users/permissions')->with('error', 'Role tidak ditemukan.');
        }

        if (! $this->canManageRole($role)) {
            return redirect()->to('setup/users/permissions')->with('error', pms_t('Anda tidak memiliki izin mengubah hak akses role ini.', 'You do not have permission to configure access rights for this role.'));
        }

        $actorId = session('pms_user_id') ? (int) session('pms_user_id') : null;
        $count   = $this->permModel->applyStandardPreset($roleId, $actorId);

        if ($count === 0) {
            return redirect()->to("setup/users/permissions/show/{$roleId}")
                             ->with('error', 'Role kustom ini belum memiliki template standar. Silakan centang secara manual.');
        }

        return redirect()->to("setup/users/permissions/show/{$roleId}")
                         ->with('success', "Standar hak akses untuk role {$role['name']} berhasil diterapkan ({$count} entri).");
    }

    /** GET /setup/users/permissions/show/{role_id} — Matrix permission untuk 1 role */
    public function show(int $roleId)
    {
        $role = $this->roleModel->find($roleId);
        if (! $role) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Role ID $roleId not found");
        }

        if (! $this->canManageRole($role)) {
            return redirect()->to('setup/users/permissions')->with('error', pms_t('Anda tidak memiliki izin membuka pengaturan hak akses untuk role ini.', 'You do not have permission to view/edit access rights for this role.'));
        }

        $allRoles = $this->roleModel->withDeleted(false)
                                    ->orderBy('name', 'ASC')
                                    ->findAll();
        $allRoles = array_values(array_filter($allRoles, fn ($r) => $this->canManageRole($r)));

        $hideSystemMenu = $this->mustHideSystemMenu($role);
        $modules        = $this->moduleModel->getActiveModules();
        $tree           = [];

        foreach ($modules as $mod) {
            $subs     = $this->subMenuModel->getByModule($mod['id']);
            $keptSubs = [];
            foreach ($subs as $sub) {
                if ($hideSystemMenu && in_array((string) ($sub['sub_key'] ?? ''), ['system', 'system_log'], true)) {
                    continue;
                }
                $items     = $this->itemModel->getBySubMenu($sub['id']);
                $keptItems = [];
                foreach ($items as $it) {
                    $route = ltrim((string) ($it['route'] ?? ''), '/');
                    if ($hideSystemMenu && str_starts_with($route, 'setup/system')) {
                        continue;
                    }
                    $keptItems[] = $it;
                }
                $sub['items'] = $keptItems;
                $keptSubs[]   = $sub;
            }
            $mod['sub_menus'] = $keptSubs;
            $tree[] = $mod;
        }

        $existing = $this->permModel->getPermissionsByRole($roleId);
        $permMap  = [];
        foreach ($existing as $p) {
            $key = 'mod_' . ($p['module_id'] ?? 0)
                 . '_sub_' . ($p['sub_menu_id'] ?? 0)
                 . '_item_' . ($p['menu_item_id'] ?? 0);
            $permMap[$key] = $p;
        }

        $presets   = PmsPermissionModel::getStandardRolePresets();
        $hasPreset = ! empty($role['is_superadmin']) || isset($presets[$role['role_key']]);

        return view('setup/users/permissions/show', array_merge($this->viewData, [
            'role'      => $role,
            'allRoles'  => $allRoles,
            'hasPreset' => $hasPreset,
            'tree'      => $tree,
            'permMap'   => $permMap,
        ]));
    }

    /** POST /setup/users/permissions/sync — Simpan permission matrix */
    public function sync()
    {
        $roleId = (int) $this->request->getPost('role_id');
        $perms  = $this->request->getPost('perms') ?? [];
        $role   = $roleId > 0 ? $this->roleModel->find($roleId) : null;

        if (! $role) {
            return redirect()->to('setup/users/permissions')->with('error', 'Role tidak ditemukan.');
        }

        if (! $this->canManageRole($role)) {
            return redirect()->to('setup/users/permissions')->with('error', pms_t('Anda tidak memiliki izin mengubah hak akses role ini.', 'You do not have permission to modify access rights for this role.'));
        }

        $hideSystemMenu = $this->mustHideSystemMenu($role);
        $blockedSubIds  = [];
        $blockedItemIds = [];
        $blockedModIds  = [];
        if ($hideSystemMenu) {
            [$blockedModIds, $blockedSubIds, $blockedItemIds] = $this->getSystemRestrictedIds();
        }

        $actorId     = session('pms_user_id') ? (int) session('pms_user_id') : null;
        $permissions = [];

        foreach ($perms as $key => $flags) {
            if (! is_array($flags) || ! str_contains((string) $key, '_')) {
                continue;
            }
            [$type, $id] = explode('_', (string) $key, 2);
            $intId = (int) $id;

            // Server-side guard: never allow saving Settings -> System permissions when restricted
            if ($hideSystemMenu) {
                if ($type === 'mod' && isset($blockedModIds[$intId])) {
                    continue;
                }
                if ($type === 'sub' && isset($blockedSubIds[$intId])) {
                    continue;
                }
                if ($type === 'item' && isset($blockedItemIds[$intId])) {
                    continue;
                }
            }

            $canCreate = (int) ($flags['can_create'] ?? 0);
            $canEdit   = (int) ($flags['can_edit']   ?? 0);
            $canDelete = (int) ($flags['can_delete'] ?? 0);
            $canExport = (int) ($flags['can_export'] ?? 0);
            // Jika punya izin aksi (C/E/D/X), otomatis izinkan can_view agar menu terlihat
            $canView   = (int) ($flags['can_view']   ?? 0) || $canCreate || $canEdit || $canDelete || $canExport ? 1 : 0;

            $row = [
                'module_id'    => null,
                'sub_menu_id'  => null,
                'menu_item_id' => null,
                'can_view'     => $canView,
                'can_create'   => $canCreate,
                'can_edit'     => $canEdit,
                'can_delete'   => $canDelete,
                'can_export'   => $canExport,
            ];

            match ($type) {
                'mod'  => $row['module_id']    = $intId,
                'sub'  => $row['sub_menu_id']  = $intId,
                'item' => $row['menu_item_id'] = $intId,
                default => null,
            };

            $permissions[] = $row;
        }

        $this->permModel->syncPermissions($roleId, $permissions, $actorId);

        return redirect()->to("setup/users/permissions/show/{$roleId}")->with('success', ld('App.permissions_saved'));
    }

    /**
     * Check whether the logged-in user can view/edit a role on the Access Rights pages:
     * - SuperAdmin (100): can manage all roles.
     * - Admin OnePMS (80): can manage all roles strictly below SuperAdmin (< 100).
     * - Admin Property (50): can manage ONLY staff roles strictly below Admin Property (< 50),
     *   so Admin Property cannot see/edit SuperAdmin, Admin OnePMS, or self-escalate Admin Property.
     * - Staff (< 50): can manage only roles strictly below Admin Property (< 50).
     */
    private function canManageRole(array $role): bool
    {
        if (! empty($this->viewData['is_superadmin'])) {
            return true;
        }
        $targetLvl = PmsRoleModel::resolveRoleLevel($role);
        if (! empty($role['is_superadmin']) || $targetLvl >= PmsRoleModel::LEVEL_SUPERADMIN) {
            return false;
        }

        $actorLvl = $this->getActorRoleLevel();
        if ($actorLvl >= PmsRoleModel::LEVEL_ADMIN_ONEPMS) {
            return $targetLvl < PmsRoleModel::LEVEL_SUPERADMIN;
        }

        return $targetLvl < PmsRoleModel::LEVEL_ADMIN_PROPERTY;
    }

    /**
     * Hide Settings > System & System Log in Access Rights when:
     * - The logged-in actor is below Admin OnePMS (e.g., Admin Property or Staff), OR
     * - The target role being configured is admin_property itself.
     */
    private function mustHideSystemMenu(array $targetRole): bool
    {
        if (strtolower((string) ($targetRole['role_key'] ?? '')) === 'admin_property') {
            return true;
        }

        return empty($this->viewData['is_superadmin'])
            && $this->getActorRoleLevel() < PmsRoleModel::LEVEL_ADMIN_ONEPMS;
    }

    /**
     * Return maps of [moduleIdsContainingSystem, systemSubMenuIds, systemMenuItemIds] for server-side stripping.
     */
    private function getSystemRestrictedIds(): array
    {
        $db      = db_connect();
        $modIds  = [];
        $subIds  = [];
        $itemIds = [];

        $subs = $db->table('pms_sub_menus')
            ->select('id, module_id')
            ->whereIn('sub_key', ['system', 'system_log'])
            ->get()->getResultArray();
        foreach ($subs as $s) {
            $subIds[(int) $s['id']]    = true;
            $modIds[(int) $s['module_id']] = true;
        }

        $items = $db->table('pms_menu_items')
            ->select('id, sub_menu_id')
            ->groupStart()
                ->like('route', 'setup/system', 'after')
                ->orWhereIn('sub_menu_id', ! empty($subIds) ? array_keys($subIds) : [0])
            ->groupEnd()
            ->get()->getResultArray();
        foreach ($items as $it) {
            $itemIds[(int) $it['id']] = true;
        }

        return [$modIds, $subIds, $itemIds];
    }
}
