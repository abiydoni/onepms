<?php

namespace App\Models;

class FnbRecipeModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_recipes';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'menu_id', 'ingredient_id', 'qty', 'unit', 'notes', 'created_by', 'updated_by',
    ];
}
