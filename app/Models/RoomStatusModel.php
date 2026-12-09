<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomStatusModel extends Model
{
    protected $table            = 'pms_room_statuses';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'color',
        'description',
        'is_sellable',
        'sort_order',
        'is_active',
    ];

    public function getAllWithUsage(): array
    {
        $rows = $this->orderBy('sort_order', 'ASC')
            ->orderBy('code', 'ASC')
            ->findAll();

        if (empty($rows)) {
            return [];
        }

        $counts = $this->db->table('pms_rooms')
            ->select('status_id, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->groupBy('status_id')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($counts as $c) {
            $map[(int) $c['status_id']] = (int) $c['cnt'];
        }

        foreach ($rows as &$r) {
            $r['room_count'] = $map[(int) $r['id']] ?? 0;
        }
        unset($r);

        return $rows;
    }

    public function getActiveList(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('code', 'ASC')
            ->findAll();
    }
}
