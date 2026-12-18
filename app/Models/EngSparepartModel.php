<?php

namespace App\Models;

class EngSparepartModel extends PmsBaseModel
{
    protected $table          = 'pms_eng_spareparts';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $skipValidation = true;

    protected $allowedFields = [
        'part_code', 'name', 'category', 'unit', 'current_stock', 'min_stock',
        'unit_cost', 'location_rack', 'supplier_name', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];

    public function generateCode(): string
    {
        $prefix = 'SP-';
        $last   = $this->withDeleted()->like('part_code', $prefix, 'after')->orderBy('id', 'DESC')->first();
        $num    = $last ? ((int) substr((string) $last['part_code'], strlen($prefix)) + 1) : 1;
        return $prefix . str_pad((string) $num, 4, '0', STR_PAD_LEFT);
    }
}
