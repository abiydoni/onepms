<?php

namespace App\Models;

class TransactionTypeModel extends PmsBaseModel
{
    protected $table            = 'pms_transaction_types';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'type',
        'coa_id',
        'debit_coa_id',
        'credit_coa_id',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public function getAllWithCoa(?string $type = null): array
    {
        $builder = $this->db->table('pms_transaction_types tt')
            ->select('tt.*,
                c.code AS coa_code, c.name AS coa_name, c.name_id AS coa_name_id, c.name_en AS coa_name_en,
                dr.code AS debit_coa_code, dr.name AS debit_coa_name, dr.name_id AS debit_coa_name_id, dr.name_en AS debit_coa_name_en,
                cr.code AS credit_coa_code, cr.name AS credit_coa_name, cr.name_id AS credit_coa_name_id, cr.name_en AS credit_coa_name_en')
            ->join('pms_coa c', 'c.id = tt.coa_id AND c.deleted_at IS NULL', 'left')
            ->join('pms_coa dr', 'dr.id = tt.debit_coa_id AND dr.deleted_at IS NULL', 'left')
            ->join('pms_coa cr', 'cr.id = tt.credit_coa_id AND cr.deleted_at IS NULL', 'left')
            ->where('tt.deleted_at', null);

        if ($type && in_array($type, ['DEBIT', 'CREDIT'], true)) {
            $builder->where('tt.type', $type);
        }

        return $builder->orderBy('tt.type', 'ASC')
            ->orderBy('tt.code', 'ASC')
            ->get()
            ->getResultArray();
    }
}
