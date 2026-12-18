<?php

namespace App\Models;

class SalesCorporateRateModel extends PmsBaseModel
{
    protected $table          = 'pms_sales_corporate_rates';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $skipValidation = true;

    protected $allowedFields = [
        'contract_no', 'fo_company_id', 'room_type_id', 'rate_plan_id',
        'contract_rate', 'discount_percent', 'min_nights', 'valid_from', 'valid_to',
        'status', 'inclusions', 'terms', 'created_by', 'updated_by', 'deleted_by',
    ];

    public function generateCode(): string
    {
        $prefix = 'CTR-' . date('Ym') . '-';
        $last   = $this->withDeleted()->like('contract_no', $prefix, 'after')->orderBy('id', 'DESC')->first();
        $num    = $last ? ((int) substr((string) $last['contract_no'], strlen($prefix)) + 1) : 1;
        return $prefix . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
    }
}
