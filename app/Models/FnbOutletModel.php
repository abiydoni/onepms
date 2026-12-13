<?php

namespace App\Models;

class FnbOutletModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_outlets';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code', 'name', 'outlet_type', 'branch_id', 'food_coa_id', 'bev_coa_id', 'cash_coa_id',
        'open_time', 'close_time', 'description', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
