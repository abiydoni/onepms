<?php

namespace App\Models;

class SalesBeoModel extends PmsBaseModel
{
    protected $table          = 'pms_sales_beos';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $skipValidation = true;

    protected $allowedFields = [
        'beo_no', 'banquet_booking_id', 'status', 'room_setup_notes',
        'fnb_menu_notes', 'av_engineering_notes', 'front_office_notes',
        'engineering_wo_id', 'issued_at', 'issued_by',
        'created_by', 'updated_by', 'deleted_by',
    ];

    public function generateCode(): string
    {
        $prefix = 'BEO-' . date('Ym') . '-';
        $last   = $this->withDeleted()->like('beo_no', $prefix, 'after')->orderBy('id', 'DESC')->first();
        $num    = $last ? ((int) substr((string) $last['beo_no'], strlen($prefix)) + 1) : 1;
        return $prefix . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
    }
}
