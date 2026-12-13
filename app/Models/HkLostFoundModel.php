<?php

namespace App\Models;

class HkLostFoundModel extends PmsBaseModel
{
    protected $table            = 'pms_hk_lost_found';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'report_no', 'report_type', 'item_name', 'category', 'description',
        'location_found', 'room_id', 'reservation_id', 'guest_name', 'found_date',
        'found_by', 'storage_location', 'status', 'claimed_by', 'claimed_id_no',
        'claimed_at', 'handover_notes', 'created_by', 'updated_by', 'deleted_by',
    ];
}
