<?php

namespace App\Models;

use CodeIgniter\Model;

class RatePlanModel extends Model
{
    protected $table            = 'pms_rate_plans';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'description',
        'is_active',
    ];
}
