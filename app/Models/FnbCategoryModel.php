<?php

namespace App\Models;

class FnbCategoryModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_categories';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code', 'name', 'item_type', 'coa_id', 'sort_order', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
