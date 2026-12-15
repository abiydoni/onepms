<?php

namespace App\Models;

class RegisteredDeviceModel extends PmsBaseModel
{
    protected $table            = 'pms_registered_devices';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'device_code',
        'device_token_hash',
        'device_name',
        'user_id',
        'browser_os',
        'user_agent',
        'last_ip',
        'status',
        'approved_by',
        'approved_at',
        'last_seen_at',
        'notes',
        'created_by',
        'updated_by',
        'deleted_by',
    ];
}
