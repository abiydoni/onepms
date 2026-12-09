<?php

namespace App\Models;

use CodeIgniter\Model;

class GuestTypeModel extends Model
{
    protected $table            = 'pms_guest_types';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'vip_level',
        'discount_percent',
        'badge_color',
        'amenities_note',
        'description',
        'sort_order',
        'is_active',
    ];

    public function getAllWithUsage(): array
    {
        $rows = $this->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();

        if (empty($rows)) {
            return [];
        }

        $counts = $this->db->table('pms_guests')
            ->select('guest_type_id, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->where('guest_type_id IS NOT NULL', null, false)
            ->groupBy('guest_type_id')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($counts as $c) {
            $map[(int) $c['guest_type_id']] = (int) $c['cnt'];
        }

        foreach ($rows as &$r) {
            $r['guest_count'] = $map[(int) $r['id']] ?? 0;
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
