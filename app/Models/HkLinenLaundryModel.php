<?php

namespace App\Models;

class HkLinenLaundryModel extends PmsBaseModel
{
    protected $table            = 'pms_hk_linen_laundry';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'batch_no', 'laundry_type', 'vendor_name', 'sent_date', 'expected_return_date',
        'returned_date', 'status', 'total_qty_sent', 'total_qty_returned', 'total_qty_damaged',
        'laundry_cost', 'notes', 'created_by', 'updated_by', 'deleted_by',
    ];
}
