<?php

namespace App\Models;

use CodeIgniter\Model;

class BedTypeModel extends Model
{
    protected $table            = 'pms_bed_types';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'size_label',
        'max_guests',
        'description',
        'sort_order',
        'is_active',
    ];

    /**
     * All bed types ordered by sort_order, with count of active room types using each bed type.
     */
    public function getAllWithUsage(): array
    {
        $rows = $this->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();

        if (empty($rows)) {
            return [];
        }

        $counts = $this->db->table('pms_room_types')
            ->select('bed_type_id, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->where('bed_type_id IS NOT NULL', null, false)
            ->groupBy('bed_type_id')
            ->get()
            ->getResultArray();

        $countMap = [];
        foreach ($counts as $c) {
            $countMap[(int) $c['bed_type_id']] = (int) $c['cnt'];
        }

        foreach ($rows as &$r) {
            $r['usage_count'] = $countMap[(int) $r['id']] ?? 0;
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
