<?php

namespace App\Models;

use CodeIgniter\Model;

class SecurityEventModel extends Model
{
    protected $table            = 'pms_security_events';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'event_type',
        'severity',
        'username',
        'user_id',
        'device_id',
        'ip_address',
        'user_agent',
        'details',
        'created_at',
    ];
}
