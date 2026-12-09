<?php

namespace App\Models;

use CodeIgniter\Model;

class PmsSubMenuModel extends PmsBaseModel
{
    protected $table         = 'pms_sub_menus';
    protected $primaryKey    = 'id';
    protected $useAutoIncrement = true;
    protected $returnType    = 'array';
    protected $useSoftDeletes = true;

    protected $allowedFields = [
        'module_id', 'sub_key', 'name_id', 'name_en',
        'icon', 'color', 'route', 'sort_order', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];

    protected $beforeInsert = ['setCreatedBy'];
    protected $beforeUpdate = ['setUpdatedBy'];

    // -------------------------------------------------------------------
    // Helper Methods
    // -------------------------------------------------------------------

    /**
     * Ambil semua sub-menu aktif untuk suatu module_id.
     */
    public function getByModule(int $moduleId): array
    {
        return $this->where('module_id', $moduleId)
                    ->where('is_active', 1)
                    ->orderBy('sort_order', 'ASC')
                    ->findAll();
    }

    /**
     * Ambil sub-menu berdasarkan sub_key.
     */
    public function getByKey(string $key): ?array
    {
        return $this->where('sub_key', $key)->first();
    }

    /**
     * Ambil sub-menu lengkap beserta nama module-nya.
     */
    public function getWithModule(): array
    {
        return $this->select('pms_sub_menus.*, pms_modules.module_key, pms_modules.name_id as module_name_id, pms_modules.name_en as module_name_en')
                    ->join('pms_modules', 'pms_modules.id = pms_sub_menus.module_id')
                    ->where('pms_sub_menus.is_active', 1)
                    ->orderBy('pms_modules.sort_order', 'ASC')
                    ->orderBy('pms_sub_menus.sort_order', 'ASC')
                    ->findAll();
    }
}
