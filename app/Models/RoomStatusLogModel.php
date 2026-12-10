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
     * Cek apakah ada kamar dalam daftar $roomIds yang sedang diblokir OOO / OOI.
     *
     * @param int[] $roomIds
     * @return array<int, array{id:int, room_number:string, status_code:string}>
     */
    public static function findBlockedRooms(array $roomIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $roomIds))));
        if (empty($ids)) {
            return [];
        }

        $db = \Config\Database::connect();
        $rows = $db->table('pms_rooms r')
            ->select('r.id, r.room_number, rs.code AS status_code')
            ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
            ->whereIn('r.id', $ids)
            ->whereIn('rs.code', ['OOO', 'OOI'])
            ->get()
            ->getResultArray();

        return array_map(static fn (array $r): array => [
            'id'          => (int) $r['id'],
            'room_number' => (string) ($r['room_number'] ?? $r['id']),
            'status_code' => strtoupper((string) ($r['status_code'] ?? '')),
        ], $rows);
    }

    /**
     * Transisi status kamar otomatis saat Check-In (Reservasi, Walk-In, Group CI, atau Room Move):
     * - VR / VC -> OC (Occupied Clean)
     * - VD      -> OD (Occupied Dirty, agar Housekeeping tetap tahu kamar kotor)
     * - Status blokir OOO / OOI tidak ditimpa.
     *
     * @return array{room_id:int, room_number:string, old_code:string, new_code:string}|null
     */
    public static function transitionRoomOnCheckIn(
        int $roomId,
        string $source = 'FO_CHECKIN',
        ?string $notes = null,
        ?int $userId = null
    ): ?array {
        if ($roomId <= 0) {
            return null;
        }

        $db   = \Config\Database::connect();
        $room = $db->table('pms_rooms r')
            ->select('r.id, r.room_number, r.status_id, rs.code AS status_code')
            ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
            ->where('r.id', $roomId)
            ->get()
            ->getRowArray();

        if (! $room) {
            return null;
        }

        $curCode = strtoupper((string) ($room['status_code'] ?? ''));

        if (in_array($curCode, ['OOO', 'OOI'], true)) {
            return [
                'room_id'     => $roomId,
                'room_number' => (string) ($room['room_number'] ?? $roomId),
                'old_code'    => $curCode,
                'new_code'    => $curCode,
            ];
        }

        // Jika kamar kotor (VD/OD) tetap menjadi OD (Occupied Dirty); selain itu -> OC (Occupied Clean)
        $preferredCodes = in_array($curCode, ['VD', 'OD'], true)
            ? ['OD', 'OC', 'OR']
            : ['OC', 'OR', 'OD'];

        $statusRows = $db->table('pms_room_statuses')
            ->select('id, code')
            ->whereIn('code', $preferredCodes)
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        $byCode = [];
        foreach ($statusRows as $sr) {
            $byCode[strtoupper((string) $sr['code'])] = (int) $sr['id'];
        }

        $targetCode = null;
        $targetId   = null;
        foreach ($preferredCodes as $cand) {
            if (isset($byCode[$cand])) {
                $targetCode = $cand;
                $targetId   = $byCode[$cand];
                break;
            }
        }

        if (! $targetId || ! $targetCode) {
            return null;
        }

        self::transitionRoom($roomId, $targetId, $source, $notes, false, $userId);

        return [
            'room_id'     => $roomId,
            'room_number' => (string) ($room['room_number'] ?? $roomId),
            'old_code'    => $curCode ?: '-',
            'new_code'    => $targetCode,
        ];
    }

    /**
     * Transisi status kamar otomatis saat Check-Out berdasarkan Property Settings (`auto_dirty_on_checkout`):
     * - Jika `auto_dirty_on_checkout` = 1: ubah ke VD (Vacant Dirty) + buat tugas HK Checkout Cleaning.
     * - Jika `auto_dirty_on_checkout` = 0: lepas status Occupied ke Vacant sesuai kondisi kebersihan
     *   (OD -> VD + tugas HK, OR -> VR, OC/lainnya -> VC dengan fallback VR).
     * Status blokir Engineering (OOO/OOI) tidak ditimpa.
     *
     * @return array{room_id:int, room_number:string, old_code:string, new_code:string}|null
     */
    public static function transitionRoomOnCheckOut(
        int $roomId,
        ?int $branchId = null,
        string $source = 'FO_CHECKOUT',
        ?string $notes = null,
        ?int $userId = null
    ): ?array {
        if ($roomId <= 0) {
            return null;
        }

        $db   = \Config\Database::connect();
        $room = $db->table('pms_rooms r')
            ->select('r.id, r.room_number, r.branch_id, r.status_id, rs.code AS status_code')
            ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
            ->where('r.id', $roomId)
            ->get()
            ->getRowArray();

        if (! $room) {
            return null;
        }

        $curCode = strtoupper((string) ($room['status_code'] ?? ''));

        // Jangan timpa blokir Out of Order / Out of Inventory yang aktif
        if (in_array($curCode, ['OOO', 'OOI'], true)) {
            return [
                'room_id'     => $roomId,
                'room_number' => (string) ($room['room_number'] ?? $roomId),
                'old_code'    => $curCode,
                'new_code'    => $curCode,
            ];
        }

        $effectiveBranchId = ($branchId !== null && $branchId > 0)
            ? $branchId
            : (! empty($room['branch_id']) ? (int) $room['branch_id'] : null);

        $autoDirty = (new PropertySettingModel())->isAutoDirtyOnCheckout($effectiveBranchId);

        if ($autoDirty) {
            $preferredCodes     = ['VD', 'VC', 'VR'];
            $createCheckoutTask = true;
        } elseif ($curCode === 'OD') {
            $preferredCodes     = ['VD', 'VC', 'VR'];
            $createCheckoutTask = true;
        } elseif ($curCode === 'OR') {
            $preferredCodes     = ['VR', 'VC', 'VD'];
            $createCheckoutTask = false;
        } else {
            // OC atau status lainnya saat auto_dirty_on_checkout nonaktif -> Vacant Clean (fallback VR)
            $preferredCodes     = ['VC', 'VR', 'VD'];
            $createCheckoutTask = false;
        }

        $statusRows = $db->table('pms_room_statuses')
            ->select('id, code')
            ->whereIn('code', $preferredCodes)
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        $byCode = [];
        foreach ($statusRows as $sr) {
            $byCode[strtoupper((string) $sr['code'])] = (int) $sr['id'];
        }

        $targetCode = null;
        $targetId   = null;
        foreach ($preferredCodes as $cand) {
            if (isset($byCode[$cand])) {
                $targetCode = $cand;
                $targetId   = $byCode[$cand];
                break;
            }
        }

        if (! $targetId || ! $targetCode) {
            return null;
        }

        self::transitionRoom($roomId, $targetId, $source, $notes, $createCheckoutTask, $userId);

        return [
            'room_id'     => $roomId,
            'room_number' => (string) ($room['room_number'] ?? $roomId),
            'old_code'    => $curCode ?: '-',
            'new_code'    => $targetCode,
        ];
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
