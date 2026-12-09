<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentTypeModel extends Model
{
    protected $table            = 'pms_payment_types';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'coa_id',
        'is_active',
    ];

    public function getAllWithCoa(): array
    {
        return $this->db->table('pms_payment_types pt')
            ->select('pt.*, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_coa c', 'c.id = pt.coa_id', 'left')
            ->where('pt.deleted_at', null)
            ->orderBy('pt.code', 'ASC')
            ->get()
            ->getResultArray();
    }
}
