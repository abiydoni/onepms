<?php

namespace App\Models;

class FnbMenuModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_menus';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code', 'name', 'outlet_id', 'category_id', 'item_type', 'kitchen_station',
        'selling_price', 'cost_price', 'coa_id', 'is_taxable', 'is_serviceable',
        'is_tax_inclusive', 'is_available', 'description', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
