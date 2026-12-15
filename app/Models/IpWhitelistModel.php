<?php

namespace App\Models;

class IpWhitelistModel extends PmsBaseModel
{
    protected $table            = 'pms_ip_whitelist';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'label',
        'ip_or_cidr',
        'notes',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];
}
