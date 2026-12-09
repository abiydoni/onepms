<?php

namespace App\Models;

use CodeIgniter\Model;

class TransactionTypeModel extends Model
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
    ];

    public function getAllWithCoa(?string $type = null): array
    {
        $builder = $this->db->table('pms_transaction_types tt')
            ->select('tt.*, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_coa c', 'c.id = tt.coa_id', 'left')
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
