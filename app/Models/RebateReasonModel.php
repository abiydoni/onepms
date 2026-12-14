<?php

namespace App\Models;

class RebateReasonModel extends PmsBaseModel
{
    protected $table            = 'pms_rebate_reasons';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'code',
        'name_id',
        'name_en',
        'sort_order',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];
}
