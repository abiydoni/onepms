<?php

namespace App\Models;

use CodeIgniter\Model;

class FloorWingModel extends Model
{
    protected $table            = 'pms_floors_wings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'branch_id',
        'code',
        'floor_number',
        'wing_name',
        'name',
        'description',
        'sort_order',
        'is_active',
    ];

    public function getAllWithUsage(): array
    {
        $rows = $this->db->table('pms_floors_wings fw')
            ->select('fw.*, b.code AS branch_code, b.name AS branch_name')
            ->join('pms_branches b', 'b.id = fw.branch_id AND b.deleted_at IS NULL', 'left')
            ->where('fw.deleted_at', null)
            ->orderBy('fw.sort_order', 'ASC')
            ->orderBy('fw.floor_number', 'ASC')
            ->orderBy('fw.name', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return [];
        }

        $counts = $this->db->table('pms_rooms')
            ->select('floor_wing_id, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->where('floor_wing_id IS NOT NULL', null, false)
            ->groupBy('floor_wing_id')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($counts as $c) {
            $map[(int) $c['floor_wing_id']] = (int) $c['cnt'];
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
            ->orderBy('floor_number', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();
    }
}
