<?php

namespace App\Models;


class PmsRoleModel extends PmsBaseModel
{
    public const LEVEL_SUPERADMIN     = 100;
    public const LEVEL_ADMIN_ONEPMS   = 80;
    public const LEVEL_ADMIN_PROPERTY = 50;
    public const LEVEL_STAFF          = 10;

    protected $table         = 'pms_roles';
    protected $primaryKey    = 'id';
    protected $useAutoIncrement = true;
    protected $returnType    = 'array';
    protected $useSoftDeletes = true;

    protected $allowedFields = [
        'role_key', 'name', 'description', 'is_superadmin', 'role_level', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];

    /**
     * Resolve effective numeric tier level for a role row (backward-compatible if role_level column missing).
     */
    public static function resolveRoleLevel(array $role): int
    {
        if (isset($role['role_level']) && is_numeric($role['role_level']) && (int) $role['role_level'] > 0) {
            return (int) $role['role_level'];
        }
        $key = strtolower((string) ($role['role_key'] ?? ''));
        if (! empty($role['is_superadmin']) || $key === 'superadmin') {
            return self::LEVEL_SUPERADMIN;
        }
        if (in_array($key, ['admin_onepms', 'admin'], true)) {
            return self::LEVEL_ADMIN_ONEPMS;
        }
        if ($key === 'admin_property') {
            return self::LEVEL_ADMIN_PROPERTY;
        }

        return self::LEVEL_STAFF;
    }

    protected $beforeInsert = ['setCreatedBy'];
    protected $beforeUpdate = ['setUpdatedBy'];

    // -------------------------------------------------------------------
    // Helper Methods
    // -------------------------------------------------------------------

    /**
     * Ambil semua role aktif.
     */
    public function getActiveRoles(): array
    {
        return $this->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
    }

    /**
     * Cek apakah role adalah superadmin.
     */
    public function isSuperAdmin(int $roleId): bool
    {
        $role = $this->find($roleId);
        return $role && (bool) $role['is_superadmin'];
    }

    /**
     * Ambil role berdasarkan role_key.
     */
    public function getByKey(string $key): ?array
    {
        return $this->where('role_key', $key)->first();
    }
}
