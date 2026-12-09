<?php

namespace App\Models;

class BranchModel extends PmsBaseModel
{
    protected $table            = 'pms_branches';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'company_id', 'code', 'name', 'branch_type', 'phone', 'email',
        'manager_name', 'address', 'city', 'province', 'timezone',
        'total_rooms', 'is_main', 'is_active',
        'created_by', 'updated_by', 'deleted_by',
    ];

    /**
     * Ambil seluruh cabang beserta nama company dan jumlah user yang ditugaskan.
     */
    public function getAllDetailed(): array
    {
        $branches = $this->select('pms_branches.*, pms_companies.name as company_name, pms_companies.code as company_code')
                         ->join('pms_companies', 'pms_companies.id = pms_branches.company_id', 'left')
                         ->orderBy('pms_branches.is_main', 'DESC')
                         ->orderBy('pms_branches.name', 'ASC')
                         ->findAll();

        $userCounts = $this->db->table('pms_users')
                               ->select('branch_id, COUNT(*) as total')
                               ->where('branch_id IS NOT NULL', null, false)
                               ->where('deleted_at', null)
                               ->groupBy('branch_id')
                               ->get()->getResultArray();
        $countMap = array_column($userCounts, 'total', 'branch_id');

        foreach ($branches as &$b) {
            $b['user_count'] = (int) ($countMap[$b['id']] ?? 0);
        }

        return $branches;
    }

    /**
     * Ambil cabang aktif terurut A-Z untuk dropdown.
     */
    public function getActiveBranches(): array
    {
        return $this->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
    }

    /**
     * Jadikan 1 cabang sebagai cabang utama (is_main = 1).
     */
    public function setAsMain(int $id): void
    {
        $this->db->table($this->table)->where('id !=', $id)->update(['is_main' => 0]);
        $this->db->table($this->table)->where('id', $id)->update(['is_main' => 1, 'is_active' => 1]);
    }
}
