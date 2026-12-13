<?php

namespace App\Models;

class HkInventoryItemModel extends PmsBaseModel
{
    protected $table            = 'pms_hk_inventory_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code', 'name', 'category', 'unit', 'current_stock', 'min_stock', 'par_stock',
        'unit_cost', 'selling_price', 'coa_id', 'extra_charge_id', 'is_taxable', 'is_serviceable',
        'is_tax_inclusive', 'location', 'notes', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
