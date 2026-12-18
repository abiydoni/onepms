<?php

namespace App\Models;

class SalesBanquetBookingModel extends PmsBaseModel
{
    protected $table          = 'pms_sales_banquet_bookings';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $skipValidation = true;

    protected $allowedFields = [
        'booking_no', 'event_name', 'event_type', 'venue_id', 'banquet_package_id',
        'fo_company_id', 'lead_id', 'reservation_id', 'client_name', 'client_phone',
        'client_email', 'event_date', 'start_time', 'end_time', 'setup_style',
        'guaranteed_pax', 'expected_pax', 'total_amount', 'deposit_amount', 'status',
        'sales_pic_id', 'notes', 'created_by', 'updated_by', 'deleted_by',
    ];

    public function generateCode(): string
    {
        $prefix = 'BNQ-' . date('Ym') . '-';
        $last   = $this->withDeleted()->like('booking_no', $prefix, 'after')->orderBy('id', 'DESC')->first();
        $num    = $last ? ((int) substr((string) $last['booking_no'], strlen($prefix)) + 1) : 1;
        return $prefix . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
    }
}
