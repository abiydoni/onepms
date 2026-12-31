<?php

namespace App\Models;

class EngEnergyLogModel extends PmsBaseModel
{
    protected $table          = 'pms_eng_energy_logs';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $skipValidation = true;

    protected $allowedFields = [
        'branch_id', 'log_date', 'meter_type', 'sub_type', 'meter_name',
        'prev_reading', 'curr_reading', 'ct_multiplier', 'raw_diff',
        'usage_amount', 'unit', 'unit_rate', 'total_cost', 'recorded_by', 'notes',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
