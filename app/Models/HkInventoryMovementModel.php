<?php

namespace App\Models;

class HkInventoryMovementModel extends PmsBaseModel
{
    protected $table            = 'pms_hk_inventory_movements';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'item_id', 'movement_type', 'qty', 'stock_before', 'stock_after',
        'room_id', 'reservation_id', 'folio_id', 'reference_no', 'notes',
        'moved_by', 'moved_at', 'created_by', 'updated_by', 'deleted_by',
    ];
}
