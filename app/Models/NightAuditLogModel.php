<?php

namespace App\Models;


class NightAuditLogModel extends PmsBaseModel
{
    protected $table            = 'pms_night_audit_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'branch_id',
        'business_date',
        'next_business_date',
        'occupied_rooms',
        'total_rooms',
        'occupancy_rate',
        'rooms_charged',
        'room_revenue',
        'tax_posted',
        'payments_journalized',
        'journals_created',
        'notes',
        'run_by',
        'created_at',
    ];
}
