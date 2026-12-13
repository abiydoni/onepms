<?php

namespace App\Models;

class HkLinenLaundryItemModel extends PmsBaseModel
{
    protected $table            = 'pms_hk_linen_laundry_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'laundry_id', 'linen_item_id', 'qty_sent', 'qty_returned', 'qty_damaged', 'notes',
    ];
}
