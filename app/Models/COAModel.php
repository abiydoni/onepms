<?php

namespace App\Models;

class COAModel extends PmsBaseModel
{
    protected $table            = 'pms_coa';
    protected $primaryKey       = 'id';
    protected $allowedFields = [
        'code', 'name', 'category', 'is_active', 'created_by', 'updated_by', 'deleted_by'
    ];
}
