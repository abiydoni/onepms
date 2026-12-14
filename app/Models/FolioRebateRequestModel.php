<?php

namespace App\Models;

class FolioRebateRequestModel extends PmsBaseModel
{
    protected $table            = 'pms_folio_rebate_requests';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $protectFields    = true;

    public const STATUS_PENDING_L1    = 'Pending L1';
    public const STATUS_PENDING_FINAL = 'Pending Final';
    public const STATUS_APPROVED      = 'Approved';
    public const STATUS_REJECTED      = 'Rejected';

    protected $allowedFields = [
        'voucher_no',
        'business_date',
        'reservation_id',
        'original_folio_id',
        'room_id',
        'reason_id',
        'reason_category',
        'reason_detail',
        'supporting_ref',
        'original_description',
        'original_amount',
        'rebate_amount',
        'contra_coa_id',
        'status',
        'requested_by',
        'requested_at',
        'verified_l1_by',
        'verified_l1_at',
        'verified_l1_notes',
        'approved_final_by',
        'approved_final_at',
        'approved_final_notes',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'posted_folio_id',
        'created_by',
        'updated_by',
        'deleted_by',
    ];
}
