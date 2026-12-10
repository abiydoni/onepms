<?php

namespace App\Models;

class HkTaskModel extends PmsBaseModel
{
    protected $table            = 'pms_hk_tasks';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'room_id', 'assigned_to', 'task_type', 'priority', 'status',
        'notes', 'started_at', 'completed_at',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
