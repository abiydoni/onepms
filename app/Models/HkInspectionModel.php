<?php

namespace App\Models;

class HkInspectionModel extends PmsBaseModel
{
    protected $table            = 'pms_hk_inspections';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'room_id', 'task_id', 'inspector_id', 'attendant_id', 'inspection_date',
        'checklist_json', 'score', 'result', 'room_status_before', 'room_status_after',
        'notes', 'created_by', 'updated_by', 'deleted_by',
    ];
}
