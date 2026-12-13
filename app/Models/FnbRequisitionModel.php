<?php

namespace App\Models;

class FnbRequisitionModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_requisitions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'req_no', 'outlet_id', 'req_date', 'requested_by', 'approved_by',
        'status', 'total_cost', 'notes', 'created_by', 'updated_by', 'deleted_by',
    ];
}
