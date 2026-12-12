<?php

namespace App\Models;


class ExtraChargeModel extends PmsBaseModel
{
    protected $table            = 'pms_extra_charges';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'category',
        'price',
        'charge_unit',
        'transaction_type_id',
        'coa_id',
        'is_taxable',
        'is_serviceable',
        'is_tax_inclusive',
        'description',
        'sort_order',
        'is_active',
    ];

    public function getAllWithTxType(?string $category = null): array
    {
        $builder = $this->db->table('pms_extra_charges ec')
            ->select('ec.*, tt.code AS tx_code, tt.name AS tx_name, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_transaction_types tt', 'tt.id = ec.transaction_type_id AND tt.deleted_at IS NULL', 'left')
            ->join('pms_coa c', 'c.id = ec.coa_id', 'left')
            ->where('ec.deleted_at', null);

        if ($category && in_array($category, ['room', 'fnb', 'transport', 'laundry', 'facility', 'other'], true)) {
            $builder->where('ec.category', $category);
        }

        return $builder->orderBy('ec.sort_order', 'ASC')
            ->orderBy('ec.name', 'ASC')
            ->get()
            ->getResultArray();
    }
}
