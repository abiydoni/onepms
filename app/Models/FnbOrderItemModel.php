<?php

namespace App\Models;

class FnbOrderItemModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_order_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'order_id', 'menu_id', 'item_name', 'item_type', 'kitchen_station', 'coa_id',
        'qty', 'unit_price', 'line_total', 'is_taxable', 'is_serviceable', 'is_tax_inclusive',
        'kitchen_status', 'notes',
    ];
}
