<?php

namespace App\Models;

class RoomBlockModel extends PmsBaseModel
{
    protected $table            = 'pms_room_blocks';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'room_id',
        'block_type',
        'start_date',
        'end_date',
        'reason',
        'notes',
        'previous_status_id',
        'status',
        'released_at',
        'released_by',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public function getDetailedBlocks(?string $statusFilter = null): array
    {
        $qb = $this->db->table('pms_room_blocks b')
            ->select('b.*, r.room_number, r.floor, rt.code AS room_type_code, rt.name AS room_type_name, rs.code AS current_room_status, u.full_name AS created_by_name, ur.full_name AS released_by_name')
            ->join('pms_rooms r', 'r.id = b.room_id', 'left')
            ->join('pms_room_types rt', 'rt.id = r.room_type_id', 'left')
            ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
            ->join('pms_users u', 'u.id = b.created_by', 'left')
            ->join('pms_users ur', 'ur.id = b.released_by', 'left')
            ->where('b.deleted_at', null);

        if ($statusFilter && in_array($statusFilter, ['Active', 'Released', 'Cancelled'], true)) {
            $qb->where('b.status', $statusFilter);
        }

        return $qb->orderBy("FIELD(b.status, 'Active', 'Released', 'Cancelled')", '', false)
            ->orderBy('b.start_date', 'DESC')
            ->orderBy('b.id', 'DESC')
            ->get()
            ->getResultArray();
    }
}
