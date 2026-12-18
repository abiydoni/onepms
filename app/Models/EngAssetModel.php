<?php

namespace App\Models;

class EngAssetModel extends PmsBaseModel
{
    protected $table          = 'pms_eng_assets';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $skipValidation = true;

    protected $allowedFields = [
        'asset_code', 'name', 'category', 'brand', 'model_no', 'serial_no',
        'location_type', 'room_id', 'venue_id', 'location_detail', 'department_id',
        'purchase_date', 'purchase_cost', 'vendor_name', 'vendor_phone',
        'warranty_expiry', 'condition_status', 'last_maintenance_date', 'notes',
        'created_by', 'updated_by', 'deleted_by',
    ];

    public function generateCode(): string
    {
        $prefix = 'AST-';
        $last   = $this->withDeleted()->like('asset_code', $prefix, 'after')->orderBy('id', 'DESC')->first();
        $num    = $last ? ((int) substr((string) $last['asset_code'], strlen($prefix)) + 1) : 1;
        return $prefix . str_pad((string) $num, 4, '0', STR_PAD_LEFT);
    }
}
