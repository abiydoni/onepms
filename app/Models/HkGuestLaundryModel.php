<?php

namespace App\Models;

class HkGuestLaundryModel extends PmsBaseModel
{
    protected $table            = 'pms_hk_guest_laundry';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'order_no', 'reservation_id', 'room_id', 'guest_id', 'guest_name',
        'service_type', 'order_date', 'delivery_date', 'items_json', 'total_pcs',
        'subtotal', 'tax_amount', 'service_amount', 'total_amount',
        'is_taxable', 'is_serviceable', 'is_tax_inclusive', 'charge_to_folio',
        'folio_id', 'status', 'notes', 'created_by', 'updated_by', 'deleted_by',
    ];
}
