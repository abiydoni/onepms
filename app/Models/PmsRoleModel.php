<?php

namespace App\Models;

use CodeIgniter\Model;

class PmsRoleModel extends PmsBaseModel
{
    protected $table         = 'pms_roles';
    protected $primaryKey    = 'id';
    protected $useAutoIncrement = true;
    protected $returnType    = 'array';
    protected $useSoftDeletes = true;

    protected $allowedFields = [
        'role_key', 'name', 'description', 'is_superadmin', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];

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
