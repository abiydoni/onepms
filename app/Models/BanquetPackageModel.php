<?php

namespace App\Models;


class BanquetPackageModel extends PmsBaseModel
{
    protected $table            = 'pms_banquet_packages';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'package_type',
        'venue_id',
        'price_per_pax',
        'flat_price',
        'is_taxable',
        'is_serviceable',
        'is_tax_inclusive',
        'coa_id',
        'min_pax',
        'duration_hours',
        'inclusions',
        'terms_notes',
        'sort_order',
        'is_active',
    ];

    public function getAllWithVenue(?string $type = null): array
    {
        $builder = $this->db->table('pms_banquet_packages p')
            ->select('p.*, v.code AS venue_code, v.name AS venue_name, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_venues v', 'v.id = p.venue_id AND v.deleted_at IS NULL', 'left')
            ->join('pms_coa c', 'c.id = p.coa_id', 'left')
            ->where('p.deleted_at', null);

        if ($type && in_array($type, ['half_day', 'full_day', 'fullboard', 'wedding', 'social_event', 'custom'], true)) {
            $builder->where('p.package_type', $type);
        }

        return $builder->orderBy('p.sort_order', 'ASC')
            ->orderBy('p.name', 'ASC')
            ->get()
            ->getResultArray();
    }
}
