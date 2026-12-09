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

        $this->roleModel->insert([
            'role_key'      => strtolower(trim((string) $this->request->getPost('role_key'))),
            'name'          => trim((string) $this->request->getPost('name')),
            'description'   => trim((string) $this->request->getPost('description')),
            'is_superadmin' => (int) $this->request->getPost('is_superadmin'),
            'is_active'     => 1,
            'created_by'    => session('pms_user_id'),
            'updated_by'    => session('pms_user_id'),
        ]);

        return redirect()->to('setup/users/permissions')->with('success', ld('App.role_added'));
    }

    /** POST /setup/users/permissions/update-role/(:num) */
    public function updateRole(int $id)
    {
        $role = $this->roleModel->find($id);
        if (! $role) {
            return redirect()->back()->with('error', 'Role tidak ditemukan.');
        }

        $rules = [
            'role_key' => "required|max_length[50]|alpha_dash|is_unique[pms_roles.role_key,id,{$id}]",
            'name'     => 'required|max_length[100]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $isSuper  = (int) $this->request->getPost('is_superadmin');
        $isActive = (int) $this->request->getPost('is_active');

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

        if (! empty($role['is_superadmin'])) {
            return redirect()->back()->with('error', 'Role Superadmin tidak boleh dihapus.');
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
        $firstRole = $this->roleModel->withDeleted(false)->orderBy('name', 'ASC')->first();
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
    public function show(int $roleId): string
    {
        $role = $this->roleModel->find($roleId);
        if (! $role) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("Role ID $roleId not found");
        }

        $allRoles = $this->roleModel->withDeleted(false)
                                    ->orderBy('name', 'ASC')
                                    ->findAll();

        $modules = $this->moduleModel->getActiveModules();
        $tree    = [];

        foreach ($modules as $mod) {
            $subs = $this->subMenuModel->getByModule($mod['id']);
            foreach ($subs as &$sub) {
                $sub['items'] = $this->itemModel->getBySubMenu($sub['id']);
            }
            $mod['sub_menus'] = $subs;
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

        if ($roleId <= 0 || ! $this->roleModel->find($roleId)) {
            return redirect()->to('setup/users/permissions')->with('error', 'Role tidak ditemukan.');
        }

        $actorId     = session('pms_user_id') ? (int) session('pms_user_id') : null;
        $permissions = [];

        foreach ($perms as $key => $flags) {
            if (! is_array($flags) || ! str_contains((string) $key, '_')) {
                continue;
            }
            [$type, $id] = explode('_', (string) $key, 2);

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
                'mod'  => $row['module_id']    = (int) $id,
                'sub'  => $row['sub_menu_id']  = (int) $id,
                'item' => $row['menu_item_id'] = (int) $id,
                default => null,
            };

            $permissions[] = $row;
        }

        $this->permModel->syncPermissions($roleId, $permissions, $actorId);

        return redirect()->to("setup/users/permissions/show/{$roleId}")->with('success', ld('App.permissions_saved'));
    }
}
