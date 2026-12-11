<?php

namespace App\Models;

class CoaGroupModel extends PmsBaseModel
{
    protected $table            = 'pms_coa_groups';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'name_id',
        'name_en',
        'category',
        'normal_balance',
        'usali_schedule',
        'report_type',
        'department_code',
        'sort_order',
        'description',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    /**
     * Ambil seluruh kelompok akun beserta jumlah akun COA di dalamnya.
     */
    public function getAllWithCounts(?string $category = null): array
    {
        $db = \Config\Database::connect();
        $qb = $db->table('pms_coa_groups g')
            ->select('g.*,
                (SELECT COUNT(*) FROM pms_coa c WHERE c.group_id = g.id AND c.deleted_at IS NULL) AS account_count,
                (SELECT COUNT(*) FROM pms_coa c2 WHERE c2.group_id = g.id AND c2.deleted_at IS NULL AND c2.is_active = 1) AS active_account_count')
            ->where('g.deleted_at', null);

        if ($category !== null && $category !== '') {
            $qb->where('g.category', strtoupper($category));
        }

        return $qb->orderBy('g.sort_order', 'ASC')
            ->orderBy('g.code', 'ASC')
            ->get()
            ->getResultArray();
    }
}
