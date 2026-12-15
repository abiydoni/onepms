<?php

namespace App\Models;

class SecuritySettingModel extends PmsBaseModel
{
    protected $table            = 'pms_security_settings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $protectFields    = true;

    protected $allowedFields = [
        'enforce_ip_whitelist',
        'allow_localhost',
        'enforce_device_approval',
        'single_session_per_user',
        'require_2fa_privileged',
        'max_login_attempts',
        'lockout_minutes',
        'session_idle_minutes',
        'updated_by',
    ];
}
