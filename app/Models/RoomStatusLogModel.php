<?php

namespace App\Models;

class RoomStatusLogModel extends PmsBaseModel
{
    protected $table            = 'pms_room_status_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = false;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'room_id',
        'old_status_id',
        'new_status_id',
        'old_status_code',
        'new_status_code',
        'source',
        'notes',
        'changed_by',
        'created_at',
    ];

    /**
     * Ubah status kamar sekaligus catat log perubahan (+ opsional auto-create tugas HK Checkout Cleaning).
     */
    public static function transitionRoom(
        int $roomId,
        int $newStatusId,
        string $source = 'FRONT_OFFICE',
        ?string $notes = null,
        bool $createCheckoutTask = false,
        ?int $userId = null
    ): void {
        if ($roomId <= 0 || $newStatusId <= 0) {
            return;
        }

        $db   = \Config\Database::connect();
        $room = $db->table('pms_rooms')->select('id, status_id')->where('id', $roomId)->get()->getRowArray();
        if (! $room) {
            return;
        }

        $uid         = $userId ?: ((int) (session('pms_user_id') ?? 0) ?: null);
        $oldStatusId = ! empty($room['status_id']) ? (int) $room['status_id'] : null;

        if ($oldStatusId !== $newStatusId) {
            $db->table('pms_rooms')->where('id', $roomId)->update([
                'status_id'  => $newStatusId,
                'updated_by' => $uid,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            self::recordChange($roomId, $oldStatusId, $newStatusId, $source, $notes, $uid);
        }

        if ($createCheckoutTask) {
            $openExists = $db->table('pms_hk_tasks')
                ->where('room_id', $roomId)
                ->where('task_type', 'Checkout Cleaning')
                ->whereIn('status', ['Pending', 'In Progress'])
                ->where('deleted_at', null)
                ->countAllResults() > 0;

            if (! $openExists) {
                $db->table('pms_hk_tasks')->insert([
                    'room_id'    => $roomId,
                    'task_type'  => 'Checkout Cleaning',
                    'status'     => 'Pending',
                    'notes'      => $notes ?: 'Auto-generated from Front Office Check-Out',
                    'created_by' => $uid,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    /**
     * Catat perubahan status kamar secara atomik dari HK maupun FO.
     */
    public static function recordChange(
        int $roomId,
        ?int $oldStatusId,
        int $newStatusId,
        string $source = 'HOUSEKEEPING',
        ?string $notes = null,
        ?int $userId = null
    ): void {
        if ($roomId <= 0 || $newStatusId <= 0) {
            return;
        }

        $db     = \Config\Database::connect();
        $stRows = $db->table('pms_room_statuses')
            ->select('id, code')
            ->whereIn('id', array_values(array_filter([$oldStatusId, $newStatusId])))
            ->get()
            ->getResultArray();
        $codeMap = [];
        foreach ($stRows as $s) {
            $codeMap[(int) $s['id']] = $s['code'];
        }

        $uid = $userId ?: ((int) (session('pms_user_id') ?? 0) ?: null);

        $db->table('pms_room_status_logs')->insert([
            'room_id'         => $roomId,
            'old_status_id'   => $oldStatusId,
            'new_status_id'   => $newStatusId,
            'old_status_code' => $oldStatusId ? ($codeMap[$oldStatusId] ?? null) : null,
            'new_status_code' => $codeMap[$newStatusId] ?? 'UNK',
            'source'          => strtoupper(substr(trim($source), 0, 30)),
            'notes'           => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
            'changed_by'      => $uid,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);
    }

    public function getRecentLogs(array $filters = [], int $limit = 150): array
    {
        $qb = $this->db->table('pms_room_status_logs l')
            ->select('l.*, r.room_number, rt.code AS room_type_code, rt.name AS room_type_name, u.full_name AS changed_by_name, u.username AS changed_by_username')
            ->join('pms_rooms r', 'r.id = l.room_id', 'left')
            ->join('pms_room_types rt', 'rt.id = r.room_type_id', 'left')
            ->join('pms_users u', 'u.id = l.changed_by', 'left');

        if (! empty($filters['room_id'])) {
            $qb->where('l.room_id', (int) $filters['room_id']);
        }
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $qb->groupStart()
                ->like('r.room_number', $q)
                ->orLike('l.old_status_code', $q)
                ->orLike('l.new_status_code', $q)
                ->orLike('l.notes', $q)
                ->orLike('u.full_name', $q)
                ->groupEnd();
        }
        if (! empty($filters['date'])) {
            $qb->where('DATE(l.created_at)', $filters['date']);
        }

        return $qb->orderBy('l.created_at', 'DESC')
            ->orderBy('l.id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }
}
