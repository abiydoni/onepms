<?php

namespace App\Models;

class EngSparepartMovementModel extends PmsBaseModel
{
    protected $table          = 'pms_eng_sparepart_movements';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = false;
    protected $skipValidation = true;

    protected $allowedFields = [
        'sparepart_id', 'movement_type', 'qty', 'unit_cost', 'wo_id',
        'reference_no', 'notes', 'created_by', 'updated_by',
    ];
}
