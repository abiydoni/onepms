<?php

namespace App\Models;

use CodeIgniter\Model;

class PmsMenuItemModel extends PmsBaseModel
{
    protected $table         = 'pms_menu_items';
    protected $primaryKey    = 'id';
    protected $useAutoIncrement = true;
    protected $returnType    = 'array';
    protected $useSoftDeletes = true;

    protected $allowedFields = [
        'sub_menu_id', 'item_key', 'name_id', 'name_en',
        'icon', 'route', 'sort_order', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];

    protected $beforeInsert = ['setCreatedBy'];
    protected $beforeUpdate = ['setUpdatedBy'];

    // -------------------------------------------------------------------
    // Helper Methods
    // -------------------------------------------------------------------

    /**
     * Ambil semua item aktif untuk suatu sub_menu_id.
     */
    public function getBySubMenu(int $subMenuId): array
    {
        return $this->where('sub_menu_id', $subMenuId)
                    ->where('is_active', 1)
                    ->orderBy('sort_order', 'ASC')
                    ->findAll();
    }

    /**
     * Ambil item berdasarkan item_key.
     */
    public function getByKey(string $key): ?array
    {
        return $this->where('item_key', $key)->first();
    }

    /**
     * Ambil item lengkap dengan info sub-menu dan module.
     */
    public function getFullHierarchy(): array
    {
        return $this->select('
                pms_menu_items.*,
                pms_sub_menus.sub_key, pms_sub_menus.name_id as sub_name_id,
                pms_modules.module_key, pms_modules.name_id as module_name_id
            ')
            ->join('pms_sub_menus', 'pms_sub_menus.id = pms_menu_items.sub_menu_id')
            ->join('pms_modules',   'pms_modules.id = pms_sub_menus.module_id')
            ->where('pms_menu_items.is_active', 1)
            ->orderBy('pms_modules.sort_order', 'ASC')
            ->orderBy('pms_sub_menus.sort_order', 'ASC')
            ->orderBy('pms_menu_items.sort_order', 'ASC')
            ->findAll();
    }
}
