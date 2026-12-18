<?php

namespace App\Models;

class EngWorkOrderModel extends PmsBaseModel
{
    protected $table          = 'pms_eng_work_orders';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $skipValidation = true;

    protected $allowedFields = [
        'wo_no', 'title', 'category', 'priority', 'source_module', 'location_type',
        'room_id', 'venue_id', 'location_detail', 'asset_id', 'department_id',
        'room_block_id', 'beo_id', 'hk_task_id', 'reported_by_name', 'assigned_to',
        'status', 'description', 'resolution_notes', 'estimated_cost', 'actual_cost',
        'due_date', 'started_at', 'completed_at', 'created_by', 'updated_by', 'deleted_by',
    ];

    public function generateCode(): string
    {
        $prefix = 'WO-' . date('Ym') . '-';
        $last   = $this->withDeleted()->like('wo_no', $prefix, 'after')->orderBy('id', 'DESC')->first();
        $num    = $last ? ((int) substr((string) $last['wo_no'], strlen($prefix)) + 1) : 1;
        return $prefix . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
    }
}
