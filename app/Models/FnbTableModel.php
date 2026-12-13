<?php

namespace App\Models;

class FnbTableModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_tables';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'outlet_id', 'table_no', 'table_name', 'capacity', 'area', 'status', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
