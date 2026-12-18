<?php

namespace App\Models;

class SalesAllotmentModel extends PmsBaseModel
{
    protected $table          = 'pms_sales_allotments';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $skipValidation = true;

    protected $allowedFields = [
        'fo_company_id', 'room_type_id', 'start_date', 'end_date',
        'allotted_rooms', 'picked_up_rooms', 'cutoff_days', 'release_type',
        'status', 'notes', 'created_by', 'updated_by', 'deleted_by',
    ];
}
