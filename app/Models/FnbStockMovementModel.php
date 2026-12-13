<?php

namespace App\Models;

class FnbStockMovementModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_stock_movements';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'ingredient_id', 'movement_type', 'qty', 'stock_before', 'stock_after',
        'unit_cost', 'reference_type', 'reference_id', 'reference_no', 'notes',
        'moved_by', 'moved_at', 'created_by', 'updated_by', 'deleted_by',
    ];
}
