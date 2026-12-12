<?php

namespace App\Models;

class PackageBreakdownModel extends PmsBaseModel
{
    public const CATEGORIES = [
        'fnb'     => 'Food & Beverage',
        'banquet' => 'Banquet & Coffee Break',
        'meeting' => 'Meeting Room & MICE',
        'laundry' => 'Laundry',
        'spa'     => 'Spa & Wellness',
        'other'   => 'Other Package',
    ];

    protected $table            = 'pms_package_breakdowns';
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
        'transaction_type_id',
        'coa_id',
        'default_amount',
        'is_percentage',
        'is_taxable',
        'is_serviceable',
        'is_tax_inclusive',
        'notes',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public function getAllWithRelations(?string $category = null, bool $onlyActive = false): array
    {
        $qb = $this->db->table('pms_package_breakdowns pb')
            ->select('pb.*, tt.code AS tx_code, tt.name AS tx_name, tt.coa_id AS tt_coa_id, tt.credit_coa_id AS tt_credit_coa_id,
                c.code AS coa_code, c.name AS coa_name')
            ->join('pms_transaction_types tt', 'tt.id = pb.transaction_type_id AND tt.deleted_at IS NULL', 'left')
            ->join('pms_coa c', 'c.id = pb.coa_id', 'left')
            ->where('pb.deleted_at', null);

        if ($category !== null && $category !== '') {
            $qb->where('pb.category', $category);
        }
        if ($onlyActive) {
            $qb->where('pb.is_active', 1);
        }

        return $qb->orderBy('pb.category', 'ASC')
            ->orderBy('pb.code', 'ASC')
            ->get()
            ->getResultArray();
    }
}
