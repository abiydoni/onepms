<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomModel extends Model
{
    protected $table            = 'pms_rooms';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'branch_id',
        'room_number',
        'room_type_id',
        'floor_wing_id',
        'floor',
        'status_id',
        'connecting_room',
        'view_type',
        'notes',
        'is_smoking',
        'is_active',
    ];

    public function getDetailedRooms(array $filters = []): array
    {
        $builder = $this->db->table('pms_rooms r')
            ->select('r.*, rt.code AS type_code, rt.name AS type_name, rt.base_price, rs.code AS status_code, rs.name AS status_name, rs.color AS status_color, fw.code AS floor_code, fw.name AS floor_wing_name, fw.wing_name, b.code AS branch_code, b.name AS branch_name')
            ->join('pms_room_types rt', 'rt.id = r.room_type_id', 'left')
            ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
            ->join('pms_floors_wings fw', 'fw.id = r.floor_wing_id AND fw.deleted_at IS NULL', 'left')
            ->join('pms_branches b', 'b.id = r.branch_id AND b.deleted_at IS NULL', 'left')
            ->where('r.deleted_at', null);

        if (! empty($filters['room_type_id'])) {
            $builder->where('r.room_type_id', (int) $filters['room_type_id']);
        }
        if (! empty($filters['floor_wing_id'])) {
            $builder->where('r.floor_wing_id', (int) $filters['floor_wing_id']);
        }
        if (! empty($filters['status_id'])) {
            $builder->where('r.status_id', (int) $filters['status_id']);
        }
        if (! empty($filters['branch_id'])) {
            $builder->where('r.branch_id', (int) $filters['branch_id']);
        }
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('r.room_number', $q)
                ->orLike('rt.name', $q)
                ->orLike('r.view_type', $q)
                ->orLike('r.notes', $q)
                ->groupEnd();
        }

        return $builder->orderBy('r.floor', 'ASC')
            ->orderBy('r.room_number', 'ASC')
            ->get()
            ->getResultArray();
    }
}
