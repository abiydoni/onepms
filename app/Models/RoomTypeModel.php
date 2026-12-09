<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomTypeModel extends Model
{
    protected $table            = 'pms_room_types';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'description',
        'base_price',
        'capacity_adults',
        'capacity_children',
        'bed_type_id',
        'bed_type',
        'room_size_sqm',
        'extra_bed_allowed',
        'max_extra_beds',
        'sort_order',
        'is_active',
    ];

    /**
     * Get all room types with bed type name, physical room count, and attached features.
     */
    public function getAllWithDetails(): array
    {
        $rows = $this->db->table('pms_room_types rt')
            ->select('rt.*, bt.code AS bed_type_code, bt.name AS bed_type_name, bt.size_label AS bed_size_label')
            ->join('pms_bed_types bt', 'bt.id = rt.bed_type_id AND bt.deleted_at IS NULL', 'left')
            ->where('rt.deleted_at', null)
            ->orderBy('rt.sort_order', 'ASC')
            ->orderBy('rt.name', 'ASC')
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return [];
        }

        $rtIds = array_column($rows, 'id');

        // Physical room count per room type
        $roomCounts = $this->db->table('pms_rooms')
            ->select('room_type_id, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->whereIn('room_type_id', $rtIds)
            ->groupBy('room_type_id')
            ->get()
            ->getResultArray();

        $roomCountMap = [];
        foreach ($roomCounts as $rc) {
            $roomCountMap[(int) $rc['room_type_id']] = (int) $rc['cnt'];
        }

        // Features per room type
        $featRows = $this->db->table('pms_room_type_features rtf')
            ->select('rtf.room_type_id, f.id, f.code, f.name, f.category, f.icon')
            ->join('pms_room_features f', 'f.id = rtf.feature_id AND f.deleted_at IS NULL', 'inner')
            ->whereIn('rtf.room_type_id', $rtIds)
            ->orderBy('f.sort_order', 'ASC')
            ->orderBy('f.name', 'ASC')
            ->get()
            ->getResultArray();

        $featMap = [];
        foreach ($featRows as $fr) {
            $featMap[(int) $fr['room_type_id']][] = [
                'id'       => (int) $fr['id'],
                'code'     => $fr['code'],
                'name'     => $fr['name'],
                'category' => $fr['category'],
                'icon'     => $fr['icon'],
            ];
        }

        // Active room rates summary per room type (Single Source of Truth: pms_room_rates)
        $rateRows = $this->db->table('pms_room_rates')
            ->select('room_type_id, COUNT(*) AS rate_count, MIN(weekday_rate) AS min_rate, MAX(GREATEST(weekday_rate, weekend_rate)) AS max_rate')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->whereIn('room_type_id', $rtIds)
            ->groupBy('room_type_id')
            ->get()
            ->getResultArray();

        $rateMap = [];
        foreach ($rateRows as $rr) {
            $rateMap[(int) $rr['room_type_id']] = [
                'rate_count' => (int) $rr['rate_count'],
                'min_rate'   => (float) $rr['min_rate'],
                'max_rate'   => (float) $rr['max_rate'],
            ];
        }

        foreach ($rows as &$r) {
            $id = (int) $r['id'];
            $r['room_count']  = $roomCountMap[$id] ?? 0;
            $r['features']    = $featMap[$id] ?? [];
            $r['feature_ids'] = array_column($r['features'], 'id');
            $r['rate_count']  = $rateMap[$id]['rate_count'] ?? 0;
            $r['min_rate']    = $rateMap[$id]['min_rate'] ?? null;
            $r['max_rate']    = $rateMap[$id]['max_rate'] ?? null;
        }
        unset($r);

        return $rows;
    }

    /**
     * Sync room type features pivot table.
     */
    public function syncFeatures(int $roomTypeId, array $featureIds): void
    {
        $this->db->table('pms_room_type_features')
            ->where('room_type_id', $roomTypeId)
            ->delete();

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $featureIds))));
        if (empty($cleanIds)) {
            return;
        }

        $now   = date('Y-m-d H:i:s');
        $batch = [];
        foreach ($cleanIds as $fid) {
            $batch[] = [
                'room_type_id' => $roomTypeId,
                'feature_id'   => $fid,
                'created_at'   => $now,
            ];
        }

        $this->db->table('pms_room_type_features')->insertBatch($batch);
    }
}
