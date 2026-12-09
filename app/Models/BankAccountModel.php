<?php

namespace App\Models;

use CodeIgniter\Model;

class BankAccountModel extends Model
{
    protected $table            = 'pms_bank_accounts';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'branch_id',
        'code',
        'bank_name',
        'account_number',
        'account_holder',
        'bank_branch',
        'currency_code',
        'coa_id',
        'swift_code',
        'is_default',
        'show_on_invoice',
        'is_active',
        'notes',
    ];

    public function getAllWithDetails(): array
    {
        return $this->db->table('pms_bank_accounts ba')
            ->select('ba.*, b.code AS branch_code, b.name AS branch_name, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_branches b', 'b.id = ba.branch_id AND b.deleted_at IS NULL', 'left')
            ->join('pms_coa c', 'c.id = ba.coa_id', 'left')
            ->where('ba.deleted_at', null)
            ->orderBy('ba.is_default', 'DESC')
            ->orderBy('ba.bank_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function setAsDefault(int $id): void
    {
        $this->db->table($this->table)->update(['is_default' => 0]);
        $this->db->table($this->table)->where('id', $id)->update(['is_default' => 1, 'is_active' => 1]);
    }
}
