<?php

namespace App\Models;

use CodeIgniter\Model;

class RatePlanBreakdownModel extends Model
{
    protected $table            = 'pms_rate_plan_breakdowns';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'rate_plan_id',
        'transaction_type_id',
        'amount',
        'is_percentage',
    ];
}
