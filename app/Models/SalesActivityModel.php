<?php

namespace App\Models;

class SalesActivityModel extends PmsBaseModel
{
    protected $table          = 'pms_sales_activities';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $skipValidation = true;

    protected $allowedFields = [
        'lead_id', 'fo_company_id', 'activity_type', 'subject', 'activity_date',
        'next_follow_up', 'status', 'assigned_to', 'outcome', 'notes',
        'created_by', 'updated_by', 'deleted_by',
    ];
}
