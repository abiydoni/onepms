<?php

namespace App\Models;

class FoCompanyModel extends PmsBaseModel
{
    public const SEGMENTS = [
        'Corporate',
        'Government',
        'Travel Agent',
        'OTA',
        'Association',
        'Other',
    ];

    protected $table            = 'pms_fo_companies';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'segment',
        'contact_person',
        'phone',
        'email',
        'npwp',
        'address',
        'city',
        'credit_limit',
        'notes',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    /**
     * Filter corporate / agent companies by search keyword, segment, or status.
     */
    public function getFiltered(array $filters = []): array
    {
        $builder = $this->db->table($this->table)
            ->where('deleted_at', null);

        if (! empty($filters['segment'])) {
            $builder->where('segment', $filters['segment']);
        }

        if (isset($filters['status']) && $filters['status'] !== '') {
            $builder->where('is_active', $filters['status'] === 'active' ? 1 : 0);
        }

        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('code', $q)
                ->orLike('name', $q)
                ->orLike('contact_person', $q)
                ->orLike('phone', $q)
                ->orLike('email', $q)
                ->orLike('city', $q)
            ->groupEnd();
        }

        return $builder->orderBy('name', 'ASC')->get()->getResultArray();
    }

    /**
     * Generate the next sequential unique company code (CMP-001, CMP-002, ...).
     */
    public function generateCode(): string
    {
        $count = (int) $this->withDeleted()->countAllResults();
        $seq   = $count + 1;
        do {
            $candidate = 'CMP-' . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $exists    = $this->withDeleted()->where('code', $candidate)->countAllResults() > 0;
            $seq++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Resolve fo_company_id and canonical company_name cleanly from reservation/walk-in POST data.
     */
    public function resolveFromPost(int $companyId, string $companyName = ''): array
    {
        if ($companyId > 0) {
            $row = $this->find($companyId);
            if ($row) {
                return [
                    'fo_company_id' => (int) $row['id'],
                    'company_name'  => (string) $row['name'],
                ];
            }
        }

        $cleanName = trim($companyName);

        return [
            'fo_company_id' => null,
            'company_name'  => $cleanName !== '' ? $cleanName : null,
        ];
    }
}
