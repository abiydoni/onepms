<?php

namespace App\Models;

class EngEquipmentChecklistModel extends PmsBaseModel
{
    protected $table          = 'pms_eng_equipment_checklists';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $skipValidation = true;

    protected $allowedFields = [
        'check_date', 'shift', 'asset_id', 'equipment_name', 'area',
        'status', 'reading_value', 'notes', 'checked_by', 'wo_id',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
