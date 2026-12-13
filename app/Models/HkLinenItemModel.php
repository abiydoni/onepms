<?php

namespace App\Models;

class HkLinenItemModel extends PmsBaseModel
{
    protected $table            = 'pms_hk_linen_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code', 'name', 'category', 'unit', 'par_per_room', 'target_par_level',
        'qty_clean', 'qty_dirty', 'qty_in_laundry', 'qty_damaged', 'unit_cost',
        'notes', 'is_active', 'created_by', 'updated_by', 'deleted_by',
    ];
}
