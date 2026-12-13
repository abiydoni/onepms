<?php

namespace App\Models;

class FnbIngredientModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_ingredients';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code', 'name', 'category', 'unit', 'current_stock', 'min_stock', 'par_stock',
        'unit_cost', 'storage_location', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
