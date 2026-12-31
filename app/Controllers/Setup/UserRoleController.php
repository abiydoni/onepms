<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\PmsUserModel;
use App\Models\PmsRoleModel;

class UserRoleController extends BaseController
{
    protected PmsUserModel $userModel;
    protected PmsRoleModel $roleModel;

    public function __construct()
    {
        $this->userModel = new PmsUserModel();
        $this->roleModel = new PmsRoleModel();
    }

    /** GET /setup/users/roles — Daftar semua user + role-nya */
    public function index(): string
    {
        $canAllBranches = $this->canAccessAllBranches();
        $scopedBranch   = $this->getScopedBranchId();
        $maxManageLevel = $this->getMaxManageableRoleLevel();

        $builder = $this->userModel->select('id, full_name, username, email, shift, branch_id, is_active')
                                   ->orderBy('full_name', 'ASC');

        if (! $canAllBranches) {
            if ($scopedBranch !== null) {
                $builder->where('branch_id', $scopedBranch);
            } else {
                $builder->where('id', (int) session('pms_user_id'));
            }
        }

        if ($maxManageLevel < PmsRoleModel::LEVEL_SUPERADMIN) {
            $hasRoleLevel = \Config\Database::connect()->fieldExists('role_level', 'pms_roles');
            if ($hasRoleLevel) {
                $builder->where(
                    "id NOT IN (SELECT ur_hi.user_id FROM pms_user_roles ur_hi JOIN pms_roles r_hi ON r_hi.id = ur_hi.role_id WHERE ur_hi.revoked_at IS NULL AND r_hi.deleted_at IS NULL AND (r_hi.role_level > {$maxManageLevel} OR r_hi.is_superadmin = 1))",
                    null,
                    false
                );
            } else {
                $builder->where(
                    'id NOT IN (SELECT ur_hi.user_id FROM pms_user_roles ur_hi JOIN pms_roles r_hi ON r_hi.id = ur_hi.role_id WHERE ur_hi.revoked_at IS NULL AND r_hi.is_superadmin = 1)',
                    null,
                    false
                );
            }
        }

        $users = $builder->findAll();

        // Batch attach roles (termasuk pivot_id untuk tombol revoke!)
        $users = $this->userModel->attachRolesToUsers($users);
        $roles = $this->roleModel->getActiveRoles();
        if (empty($this->viewData['is_superadmin'])) {
            $roles = array_values(array_filter($roles, static function ($r) use ($maxManageLevel) {
                return empty($r['is_superadmin']) && PmsRoleModel::resolveRoleLevel($r) <= $maxManageLevel;
            }));
        }

        return view('setup/users/roles', array_merge($this->viewData, [
            'users' => $users,
            'roles' => $roles,
        ]));
    }

    /** GET /setup/users/roles/{user_id} — Detail role 1 user (JSON) */
    public function show(int $userId)
    {
        if (! $this->canManageTargetUser($userId)) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses ditolak untuk user dari properti lain.']);
        }

        $roles = db_connect()->table('pms_user_roles ur')
                     ->select('r.id, r.role_key, r.name, r.is_superadmin, ur.id as pivot_id, ur.assigned_at')
                     ->join('pms_roles r', 'r.id = ur.role_id')
                     ->where('ur.user_id', $userId)
                     ->where('ur.revoked_at', null)
                     ->where('r.deleted_at', null)
                     ->get()->getResultArray();

        return $this->response->setJSON(['status' => 'ok', 'data' => $roles]);
    }

    /** POST /setup/users/roles/assign */
    public function assign()
    {
        $userId = (int) $this->request->getPost('user_id');
        $roleId = (int) $this->request->getPost('role_id');

        if ($userId <= 0 || $roleId <= 0) {
            return redirect()->back()->with('error', 'Pilih user dan role terlebih dahulu.');
        }

        if ($this->isLockedAccount($userId)) {
            return redirect()->back()->with('error', pms_t(
                'Akun Super Administrator dan akun yang sedang aktif login tidak dapat diubah rolenya.',
                'Super Administrator accounts and the currently logged-in account cannot have their roles modified.'
            ));
        }

        if (! $this->canManageTargetUser($userId)) {
            return redirect()->back()->with('error', pms_t('Anda tidak dapat mengatur role user dari properti lain.', 'You cannot manage roles for users from another property.'));
        }

        if (empty($this->viewData['is_superadmin'])) {
            $roleRow = $this->roleModel->find($roleId);
            if (! $roleRow || ! empty($roleRow['is_superadmin']) || PmsRoleModel::resolveRoleLevel($roleRow) > $this->getMaxManageableRoleLevel()) {
                return redirect()->back()->with('error', pms_t('Anda tidak memiliki izin memberikan role yang lebih tinggi dari level Anda.', 'You cannot assign a role above your privilege tier.'));
            }
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        // Cek apakah kombinasi (user_id, role_id) sudah pernah ada (aktif ataupun revoked)
        $existing = $db->table('pms_user_roles')
                       ->where('user_id', $userId)
                       ->where('role_id', $roleId)
                       ->get()->getRowArray();

        if ($existing) {
            if ($existing['revoked_at'] === null) {
                return redirect()->back()->with('error', 'Role sudah dimiliki user ini.');
            }

            // Re-aktifkan baris yang sebelumnya pernah dicabut (menghindari duplicate key error)
            $db->table('pms_user_roles')->where('id', $existing['id'])->update([
                'assigned_by' => session('pms_user_id'),
                'assigned_at' => $now,
                'revoked_by'  => null,
                'revoked_at'  => null,
                'updated_at'  => $now,
            ]);
        } else {
            $db->table('pms_user_roles')->insert([
                'user_id'     => $userId,
                'role_id'     => $roleId,
                'assigned_by' => session('pms_user_id'),
                'assigned_at' => $now,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        return redirect()->to('setup/users/roles')->with('success', 'Role berhasil diberikan.');
    }

    /** POST /setup/users/roles/revoke */
    public function revoke()
    {
        $pivotId = (int) $this->request->getPost('pivot_id');
        if ($pivotId <= 0) {
            return redirect()->back()->with('error', 'Data role tidak valid.');
        }

        $db    = db_connect();
        $hasRl = $db->fieldExists('role_level', 'pms_roles');
        $pivot = $db->table('pms_user_roles ur')
                    ->select('ur.id, ur.user_id, ur.role_id, r.role_key, r.is_superadmin' . ($hasRl ? ', r.role_level' : ''))
                    ->join('pms_roles r', 'r.id = ur.role_id')
                    ->where('ur.id', $pivotId)
                    ->where('ur.revoked_at', null)
                    ->get()->getRowArray();

        if (! $pivot) {
            return redirect()->back()->with('error', 'Role sudah dicabut atau tidak ditemukan.');
        }

        if ($this->isLockedAccount((int) $pivot['user_id']) || ! empty($pivot['is_superadmin'])) {
            return redirect()->back()->with('error', pms_t(
                'Role milik Super Administrator dan akun yang sedang aktif login tidak dapat dicabut.',
                'Roles belonging to Super Administrator or the currently logged-in account cannot be revoked.'
            ));
        }

        $pivotLvl = PmsRoleModel::resolveRoleLevel($pivot);
        if (! $this->canManageTargetUser((int) $pivot['user_id']) || (empty($this->viewData['is_superadmin']) && (! empty($pivot['is_superadmin']) || $pivotLvl > $this->getMaxManageableRoleLevel()))) {
            return redirect()->back()->with('error', pms_t('Anda tidak memiliki izin mencabut role user ini.', 'You do not have permission to revoke this user role.'));
        }

        // Cegah mencabut role superadmin terakhir
        if (! empty($pivot['is_superadmin']) && $this->userModel->countActiveSuperadmins((int) $pivot['user_id']) === 0) {
            return redirect()->back()->with('error', 'Tidak dapat mencabut role Superadmin dari satu-satunya Superadmin aktif.');
        }

        $db->table('pms_user_roles')->where('id', $pivotId)->update([
            'revoked_by' => session('pms_user_id'),
            'revoked_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('setup/users/roles')->with('success', 'Role berhasil dicabut.');
    }

    private function canManageTargetUser(int $userId): bool
    {
        if (! empty($this->viewData['is_superadmin'])) {
            return true;
        }
        $target = $this->userModel->getUserWithRoles($userId);
        if (! $target) {
            return false;
        }
        $maxManage   = $this->getMaxManageableRoleLevel();
        $targetLevel = (int) ($target['role_level'] ?? PmsRoleModel::LEVEL_STAFF);
        if (! empty($target['is_superadmin']) || $targetLevel > $maxManage) {
            return false;
        }
        if (! $this->canAccessAllBranches()) {
            $scopedBranch = $this->getScopedBranchId();
            if ($scopedBranch === null) {
                return $userId === (int) session('pms_user_id');
            }
            return (int) ($target['branch_id'] ?? 0) === $scopedBranch;
        }

        return true;
    }

    /**
     * SuperAdmin accounts and the currently logged-in user account are protected from role changes.
     */
    private function isLockedAccount(int $userId): bool
    {
        if ($userId === (int) session('pms_user_id')) {
            return true;
        }
        $target = $this->userModel->getUserWithRoles($userId);

        return $target !== null && ! empty($target['is_superadmin']);
    }
}
