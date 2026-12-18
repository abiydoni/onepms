<?php

namespace App\Models;

class SalesLeadModel extends PmsBaseModel
{
    protected $table          = 'pms_sales_leads';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $skipValidation = true;

    public const STAGES = ['NEW', 'QUALIFIED', 'PROPOSAL', 'NEGOTIATION', 'WON', 'LOST'];

    protected $allowedFields = [
        'lead_code', 'title', 'company_name', 'fo_company_id', 'contact_name',
        'contact_phone', 'contact_email', 'segment', 'source', 'stage',
        'estimated_value', 'expected_close_date', 'probability', 'assigned_to',
        'lost_reason', 'notes', 'created_by', 'updated_by', 'deleted_by',
    ];

    public function generateCode(): string
    {
        $prefix = 'LD-' . date('Ym') . '-';
        $last   = $this->withDeleted()->like('lead_code', $prefix, 'after')->orderBy('id', 'DESC')->first();
        $num    = $last ? ((int) substr((string) $last['lead_code'], strlen($prefix)) + 1) : 1;
        return $prefix . str_pad((string) $num, 3, '0', STR_PAD_LEFT);
    }
}
