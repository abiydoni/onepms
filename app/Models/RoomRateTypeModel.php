<?php

namespace App\Models;

class RoomRateTypeModel extends PmsBaseModel
{
    protected $table            = 'pms_room_rate_room_types';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'room_rate_id',
        'room_type_id',
        'weekday_rate',
        'weekend_rate',
        'extra_bed_rate',
    ];

    /**
     * Fetch room-type price rows for one or more room_rate_ids, grouped by room_rate_id.
     */
    public function getGroupedByRoomRateIds(array $roomRateIds = []): array
    {
        if (! $this->db->tableExists($this->table)) {
            return [];
        }

        $qb = $this->db->table('pms_room_rate_room_types rrt')
            ->select('rrt.*, rt.code AS rt_code, rt.name AS rt_name, rt.sort_order AS rt_sort')
            ->join('pms_room_types rt', 'rt.id = rrt.room_type_id AND rt.deleted_at IS NULL', 'left')
            ->orderBy('rt.sort_order', 'ASC')
            ->orderBy('rt.name', 'ASC')
            ->orderBy('rrt.id', 'ASC');

        if (! empty($roomRateIds)) {
            $qb->whereIn('rrt.room_rate_id', array_map('intval', $roomRateIds));
        }

        $rows = $qb->get()->getResultArray();
        $out  = [];
        foreach ($rows as $row) {
            $rrId = (int) ($row['room_rate_id'] ?? 0);
            if ($rrId > 0) {
                $out[$rrId][] = $row;
            }
        }

        return $out;
    }

    /**
     * Replace all room-type price rows attached to a given room_rate_id.
     * Returns list of affected room_type_ids (old + new) so base_price sync stays accurate.
     *
     * @param array<int, array<string, mixed>> $items
     * @return int[]
     */
    public function syncForRoomRate(int $roomRateId, array $items): array
    {
        if ($roomRateId <= 0 || ! $this->db->tableExists($this->table)) {
            return [];
        }

        $oldRows = $this->db->table($this->table)
            ->select('room_type_id')
            ->where('room_rate_id', $roomRateId)
            ->get()
            ->getResultArray();
        $touchedTypes = [];
        foreach ($oldRows as $or) {
            $touchedTypes[(int) $or['room_type_id']] = true;
        }

        $this->db->table($this->table)->where('room_rate_id', $roomRateId)->delete();

        $validTypes = [];
        foreach ($this->db->table('pms_room_types')->select('id')->where('deleted_at', null)->get()->getResultArray() as $t) {
            $validTypes[(int) $t['id']] = true;
        }

        $now  = date('Y-m-d H:i:s');
        $seen = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $rtId = (int) ($item['room_type_id'] ?? 0);
            if ($rtId <= 0 || ! isset($validTypes[$rtId]) || isset($seen[$rtId])) {
                continue;
            }
            $seen[$rtId]         = true;
            $touchedTypes[$rtId] = true;

            $wd = $this->cleanMoney($item['weekday_rate'] ?? 0);
            $we = isset($item['weekend_rate']) && trim((string) $item['weekend_rate']) !== ''
                ? $this->cleanMoney($item['weekend_rate'])
                : $wd;
            $eb = $this->cleanMoney($item['extra_bed_rate'] ?? 0);

            $this->db->table($this->table)->insert([
                'room_rate_id'   => $roomRateId,
                'room_type_id'   => $rtId,
                'weekday_rate'   => $wd,
                'weekend_rate'   => $we,
                'extra_bed_rate' => $eb,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
        }

        return array_keys($touchedTypes);
    }

    private function cleanMoney($val): float
    {
        $clean = preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) ($val ?? '0')));
        return is_numeric($clean) ? max(0.0, round((float) $clean, 2)) : 0.00;
    }
}
