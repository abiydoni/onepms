<?php

namespace App\Models;

use CodeIgniter\Model;

class PmsModuleModel extends PmsBaseModel
{
    protected $table         = 'pms_modules';
    protected $primaryKey    = 'id';
    protected $useAutoIncrement = true;
    protected $returnType    = 'array';
    protected $useSoftDeletes = true;

    protected $allowedFields = [
        'module_key', 'name_id', 'name_en', 'icon',
        'sort_order', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];

    protected $beforeInsert = ['setCreatedBy'];
    protected $beforeUpdate = ['setUpdatedBy'];

    protected $validationRules = [
        'module_key' => 'required|max_length[50]|is_unique[pms_modules.module_key,id,{id}]',
        'name_id'    => 'required|max_length[100]',
        'name_en'    => 'required|max_length[100]',
    ];

    // -------------------------------------------------------------------
    // Helper Methods
    // -------------------------------------------------------------------

    /**
     * Ambil semua module yang aktif, urut berdasarkan sort_order.
     */
    public function getActiveModules(): array
    {
        return $this->where('is_active', 1)
                    ->orderBy('sort_order', 'ASC')
                    ->findAll();
    }

    /**
     * Ambil module berdasarkan module_key.
     */
    public function getByKey(string $key): ?array
    {
        return $this->where('module_key', $key)->first();
    }

    /**
     * Set audit user sebelum insert/update.
     */
    public function setAuditUser(int $userId): static
    {
        $this->set('created_by', $userId);
        $this->set('updated_by', $userId);
        return $this;
    }
}
