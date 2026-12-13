<?php

namespace App\Models;

class FnbShiftClosingModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_shift_closings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'closing_no', 'outlet_id', 'shift_id', 'business_date', 'cashier_id',
        'orders_count', 'total_food', 'total_beverage', 'total_other', 'total_discount',
        'total_service', 'total_tax', 'grand_total', 'cash_expected', 'card_total',
        'room_charge_total', 'cash_actual', 'cash_variance', 'notes', 'status',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
