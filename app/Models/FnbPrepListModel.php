<?php

namespace App\Models;

class FnbPrepListModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_prep_lists';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'prep_date', 'outlet_id', 'station', 'item_name', 'ingredient_id',
        'target_qty', 'completed_qty', 'unit', 'assigned_to', 'status', 'notes',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
