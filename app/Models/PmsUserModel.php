<?php

namespace App\Models;

class PmsUserModel extends PmsBaseModel
{
    protected $table            = 'pms_users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;

    protected $allowedFields = [
        'username', 'email', 'password', 'full_name', 'avatar',
        'shift', 'branch_id', 'is_active', 'last_login',
        'created_by', 'updated_by', 'deleted_by',
    ];

    protected $beforeInsert = ['hashPassword', 'setCreatedBy'];
    protected $beforeUpdate = ['hashPassword', 'setUpdatedBy'];

    // Validation is enforced explicitly in controllers so partial updates (toggle, update without password, soft delete) work reliably.
    protected $skipValidation = true;

    // -------------------------------------------------------------------
    // Callbacks
    // -------------------------------------------------------------------

    protected function hashPassword(array $data): array
    {
        if (isset($data['data']['password']) && $data['data']['password'] !== '') {
            $info = password_get_info($data['data']['password']);
            if (empty($info['algo'])) {
                $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_BCRYPT);
            }
        } else {
            unset($data['data']['password']);
        }

        return $data;
    }

    // -------------------------------------------------------------------
    // Authentication & Role Helpers
    // -------------------------------------------------------------------

    /**
     * Login — validasi username/email + password.
     */
    public function attemptLogin(string $identifier, string $password): ?array
    {
        $user = $this->groupStart()
                     ->where('username', $identifier)
                     ->orWhere('email', $identifier)
                     ->groupEnd()
                     ->where('is_active', 1)
                     ->first();

        if ($user && password_verify($password, $user['password'])) {
            $this->db->table($this->table)
                     ->where('id', $user['id'])
                     ->update(['last_login' => date('Y-m-d H:i:s')]);
            return $user;
        }

        return null;
    }

    /**
     * Ambil user beserta semua role aktifnya.
     */
    public function getUserWithRoles(int $userId): ?array
    {
        $user = $this->find($userId);
        if (! $user) {
            return null;
        }

        $hasRoleLevel = $this->db->fieldExists('role_level', 'pms_roles');
        $selectCols   = 'r.id, r.role_key, r.name, r.is_superadmin' . ($hasRoleLevel ? ', r.role_level' : '') . ', ur.id as pivot_id, ur.assigned_at';

        $roles = $this->db->table('pms_user_roles ur')
                          ->select($selectCols)
                          ->join('pms_roles r', 'r.id = ur.role_id')
                          ->where('ur.user_id', $userId)
                          ->where('ur.revoked_at', null)
                          ->where('r.deleted_at', null)
                          ->where('r.is_active', 1)
                          ->get()->getResultArray();

        $user['roles']          = $roles;
        $user['is_superadmin']  = false;
        $user['is_owner']       = false;
        $maxLevel               = PmsRoleModel::LEVEL_STAFF;

        foreach ($roles as &$r) {
            $lvl             = PmsRoleModel::resolveRoleLevel($r);
            $r['role_level'] = $lvl;
            if ($lvl > $maxLevel) {
                $maxLevel = $lvl;
            }
            if (! empty($r['is_superadmin']) || $lvl >= PmsRoleModel::LEVEL_SUPERADMIN) {
                $user['is_superadmin'] = true;
            }
            if (strtolower((string) ($r['role_key'] ?? '')) === 'owner') {
                $user['is_owner'] = true;
            }
        }
        unset($r);

        $user['role_level']              = $maxLevel;
        $user['is_admin_onepms']         = ! $user['is_superadmin'] && $maxLevel >= PmsRoleModel::LEVEL_ADMIN_ONEPMS;
        $user['is_admin_property']       = ! $user['is_superadmin'] && ! $user['is_admin_onepms'] && $maxLevel >= PmsRoleModel::LEVEL_ADMIN_PROPERTY;
        $user['can_access_all_branches'] = $maxLevel >= PmsRoleModel::LEVEL_ADMIN_ONEPMS;

        return $user;
    }

    /**
     * Attach role aktif ke daftar user sekaligus dalam 1 query (menghindari N+1).
     */
    public function attachRolesToUsers(array $users): array
    {
        if (empty($users)) {
            return [];
        }

        $userIds      = array_column($users, 'id');
        $hasRoleLevel = $this->db->fieldExists('role_level', 'pms_roles');
        $selectCols   = 'ur.id as pivot_id, ur.user_id, ur.assigned_at, r.id, r.role_key, r.name, r.is_superadmin' . ($hasRoleLevel ? ', r.role_level' : '') . ', r.is_active';

        $rows = $this->db->table('pms_user_roles ur')
                         ->select($selectCols)
                         ->join('pms_roles r', 'r.id = ur.role_id')
                         ->whereIn('ur.user_id', $userIds)
                         ->where('ur.revoked_at', null)
                         ->where('r.deleted_at', null)
                         ->orderBy('r.is_superadmin', 'DESC')
                         ->orderBy('r.name', 'ASC')
                         ->get()->getResultArray();

        $byUser = [];
        foreach ($rows as $row) {
            $row['role_level'] = PmsRoleModel::resolveRoleLevel($row);
            $byUser[$row['user_id']][] = $row;
        }

        foreach ($users as &$u) {
            $u['roles']      = $byUser[$u['id']] ?? [];
            $u['role_level'] = ! empty($u['roles'])
                ? max(array_map(static fn ($r) => (int) ($r['role_level'] ?? 10), $u['roles']))
                : PmsRoleModel::LEVEL_STAFF;
        }
        unset($u);

        return $users;
    }

    /**
     * Sinkronisasi role untuk 1 user secara aman terhadap UNIQUE (user_id, role_id).
     * - Role yang sudah pernah dicabut akan diaktifkan kembali (bukan duplicate insert).
     * - Role yang tidak ada di $roleIds akan dicabut (soft revoke).
     */
    public function syncRoles(int $userId, array $roleIds, ?int $actorId = null): void
    {
        $roleIds = array_values(array_unique(array_filter(array_map('intval', $roleIds))));
        $now     = date('Y-m-d H:i:s');

        $existingRows = $this->db->table('pms_user_roles')
                                 ->where('user_id', $userId)
                                 ->get()->getResultArray();

        $existingMap = [];
        foreach ($existingRows as $row) {
            $existingMap[(int) $row['role_id']] = $row;
        }

        // Aktifkan atau insert role yang dipilih
        foreach ($roleIds as $roleId) {
            if (isset($existingMap[$roleId])) {
                if ($existingMap[$roleId]['revoked_at'] !== null) {
                    $this->db->table('pms_user_roles')
                             ->where('id', $existingMap[$roleId]['id'])
                             ->update([
                                 'assigned_by' => $actorId,
                                 'assigned_at' => $now,
                                 'revoked_by'  => null,
                                 'revoked_at'  => null,
                                 'updated_at'  => $now,
                             ]);
                }
            } else {
                $this->db->table('pms_user_roles')->insert([
                    'user_id'     => $userId,
                    'role_id'     => $roleId,
                    'assigned_by' => $actorId,
                    'assigned_at' => $now,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }

        // Cabut role aktif yang tidak dipilih lagi
        foreach ($existingRows as $row) {
            if ($row['revoked_at'] === null && ! in_array((int) $row['role_id'], $roleIds, true)) {
                $this->db->table('pms_user_roles')
                         ->where('id', $row['id'])
                         ->update([
                             'revoked_by' => $actorId,
                             'revoked_at' => $now,
                             'updated_at' => $now,
                         ]);
            }
        }
    }

    /**
     * Hitung jumlah user aktif yang memiliki role superadmin aktif.
     */
    public function countActiveSuperadmins(?int $excludeUserId = null): int
    {
        $builder = $this->db->table('pms_user_roles ur')
                            ->select('ur.user_id')
                            ->distinct()
                            ->join('pms_roles r', 'r.id = ur.role_id')
                            ->join('pms_users u', 'u.id = ur.user_id')
                            ->where('r.is_superadmin', 1)
                            ->where('r.is_active', 1)
                            ->where('r.deleted_at', null)
                            ->where('ur.revoked_at', null)
                            ->where('u.is_active', 1)
                            ->where('u.deleted_at', null);

        if ($excludeUserId !== null) {
            $builder->where('u.id !=', $excludeUserId);
        }

        return $builder->countAllResults();
    }

    /**
     * Cek apakah user punya akses ke suatu module/sub_menu/menu_item.
     * Superadmin selalu return true.
     */
    public function canAccess(int $userId, string $type, int $id, string $action = 'can_view'): bool
    {
        $userData = $this->getUserWithRoles($userId);
        if (! $userData || empty($userData['is_active'])) {
            return false;
        }

        if ($userData['is_superadmin']) {
            return true;
        }

        if (empty($userData['roles'])) {
            return false;
        }

        $roleIds   = array_column($userData['roles'], 'id');
        $permModel = new PmsPermissionModel();

        $colMap = [
            'module'    => 'module_id',
            'sub_menu'  => 'sub_menu_id',
            'menu_item' => 'menu_item_id',
        ];
        $column = $colMap[$type] ?? null;
        if (! $column) {
            return false;
        }

        return $permModel->whereIn('role_id', $roleIds)
                         ->where($column, $id)
                         ->where($action, 1)
                         ->countAllResults() > 0;
    }
}
