<?php

namespace App\Models;


class RoomRateModel extends PmsBaseModel
{
    protected $table            = 'pms_room_rates';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'room_type_id',
        'rate_plan_id',
        'season_type',
        'weekday_rate',
        'weekend_rate',
        'extra_bed_rate',
        'valid_from',
        'valid_to',
        'is_tax_inclusive',
        'coa_id',
        'notes',
        'is_active',
    ];

    public function getFilteredRates(array $filters = []): array
    {
        $builder = $this->db->table('pms_room_rates rr')
            ->select('rr.*, rt.code AS rt_code, rt.name AS rt_name, rp.code AS rp_code, rp.name AS rp_name, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_room_types rt', 'rt.id = rr.room_type_id AND rt.deleted_at IS NULL', 'left')
            ->join('pms_rate_plans rp', 'rp.id = rr.rate_plan_id AND rp.deleted_at IS NULL', 'left')
            ->join('pms_coa c', 'c.id = rr.coa_id', 'left')
            ->where('rr.deleted_at', null);

        if (! empty($filters['room_type_id'])) {
            $builder->where('rr.room_type_id', (int) $filters['room_type_id']);
        }
        if (! empty($filters['rate_plan_id'])) {
            $builder->where('rr.rate_plan_id', (int) $filters['rate_plan_id']);
        }
        if (! empty($filters['season_type'])) {
            $builder->where('rr.season_type', $filters['season_type']);
        }

        return $builder->orderBy('rt.sort_order', 'ASC')
            ->orderBy('rr.code', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Keep pms_room_types.base_price automatically synced with the lowest active
     * weekday_rate in pms_room_rates (single source of truth for pricing).
     */
    public function syncBasePriceToRoomType(int $roomTypeId): void
    {
        if ($roomTypeId <= 0) {
            return;
        }

        $row = $this->db->table('pms_room_rates')
            ->select('MIN(weekday_rate) AS min_price')
            ->where('room_type_id', $roomTypeId)
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        $minPrice = isset($row['min_price']) && $row['min_price'] !== null ? (float) $row['min_price'] : 0.00;

        $this->db->table('pms_room_types')
            ->where('id', $roomTypeId)
            ->update(['base_price' => $minPrice]);
    }
}
