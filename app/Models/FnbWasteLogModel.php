<?php

namespace App\Models;

class FnbWasteLogModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_waste_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'waste_no', 'waste_date', 'outlet_id', 'ingredient_id', 'qty', 'unit',
        'unit_cost', 'total_cost', 'reason', 'notes', 'logged_by',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
