<?php

namespace App\Models;

class PromoModel extends PmsBaseModel
{
    protected $table            = 'pms_promos';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code', 'name', 'discount_type', 'discount_value',
        'start_date', 'end_date', 'min_nights', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
