<?php

namespace App\Models;

class EngPmScheduleModel extends PmsBaseModel
{
    protected $table          = 'pms_eng_pm_schedules';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $skipValidation = true;

    protected $allowedFields = [
        'pm_code', 'title', 'asset_id', 'room_id', 'venue_id', 'location_detail',
        'frequency', 'next_due_date', 'last_done_date', 'assigned_to',
        'checklist_items', 'status', 'last_wo_id',
        'created_by', 'updated_by', 'deleted_by',
    ];

    public function generateCode(): string
    {
        $prefix = 'PM-';
        $last   = $this->withDeleted()->like('pm_code', $prefix, 'after')->orderBy('id', 'DESC')->first();
        $num    = $last ? ((int) substr((string) $last['pm_code'], strlen($prefix)) + 1) : 1;
        return $prefix . str_pad((string) $num, 4, '0', STR_PAD_LEFT);
    }
}
