<?php

namespace App\Models;

class FnbRequisitionItemModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_requisition_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'requisition_id', 'ingredient_id', 'qty_requested', 'qty_issued',
        'unit', 'unit_cost', 'line_cost', 'notes',
    ];
}
