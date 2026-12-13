<?php

namespace App\Models;

class FnbOrderModel extends PmsBaseModel
{
    protected $table            = 'pms_fnb_orders';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'order_no', 'outlet_id', 'table_id', 'order_type', 'reservation_id', 'room_id', 'guest_id',
        'customer_name', 'pax', 'order_date', 'subtotal', 'discount_amount', 'service_amount',
        'tax_amount', 'total_amount', 'payment_status', 'payment_type_id', 'folio_id', 'paid_at',
        'kitchen_status', 'notes', 'created_by', 'updated_by', 'deleted_by',
    ];
}
