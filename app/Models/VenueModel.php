<?php

namespace App\Models;


class VenueModel extends PmsBaseModel
{
    protected $table            = 'pms_venues';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'branch_id',
        'code',
        'name',
        'venue_type',
        'floor_location',
        'area_sqm',
        'cap_theater',
        'cap_classroom',
        'cap_roundtable',
        'cap_ushape',
        'cap_cocktail',
        'half_day_rate',
        'full_day_rate',
        'hourly_rate',
        'is_taxable',
        'is_serviceable',
        'is_tax_inclusive',
        'coa_id',
        'facilities',
        'description',
        'sort_order',
        'is_active',
    ];

    public function getAllWithDetails(?string $type = null): array
    {
        $builder = $this->db->table('pms_venues v')
            ->select('v.*, b.code AS branch_code, b.name AS branch_name, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_branches b', 'b.id = v.branch_id AND b.deleted_at IS NULL', 'left')
            ->join('pms_coa c', 'c.id = v.coa_id', 'left')
            ->where('v.deleted_at', null);

        if ($type && in_array($type, ['ballroom', 'meeting_room', 'boardroom', 'outdoor', 'lounge'], true)) {
            $builder->where('v.venue_type', $type);
        }

        $rows = $builder->orderBy('v.sort_order', 'ASC')
            ->orderBy('v.name', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return [];
        }

        $pkgCounts = $this->db->table('pms_banquet_packages')
            ->select('venue_id, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->where('venue_id IS NOT NULL', null, false)
            ->groupBy('venue_id')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($pkgCounts as $pc) {
            $map[(int) $pc['venue_id']] = (int) $pc['cnt'];
        }

        foreach ($rows as &$r) {
            $r['package_count'] = $map[(int) $r['id']] ?? 0;
        }
        unset($r);

        return $rows;
    }

    public function getActiveList(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();
    }
}
