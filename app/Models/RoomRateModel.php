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
        'is_taxable',
        'is_serviceable',
        'is_tax_inclusive',
        'coa_id',
        'notes',
        'is_active',
    ];

    /**
     * Fetch Master Room Rates (1 row per Rate Code) with attached room_type_prices array.
     */
    public function getFilteredRates(array $filters = []): array
    {
        $hasPivot = $this->db->tableExists('pms_room_rate_room_types');

        $builder = $this->db->table('pms_room_rates rr')
            ->select('rr.*, rt.code AS rt_code, rt.name AS rt_name, rp.code AS rp_code, rp.name AS rp_name, c.code AS coa_code, c.name AS coa_name')
            ->join('pms_room_types rt', 'rt.id = rr.room_type_id AND rt.deleted_at IS NULL', 'left')
            ->join('pms_rate_plans rp', 'rp.id = rr.rate_plan_id AND rp.deleted_at IS NULL', 'left')
            ->join('pms_coa c', 'c.id = rr.coa_id', 'left')
            ->where('rr.deleted_at', null);

        if (! empty($filters['room_type_id'])) {
            $rtId = (int) $filters['room_type_id'];
            if ($hasPivot) {
                $builder->groupStart()
                    ->where('rr.room_type_id', $rtId)
                    ->orWhere("EXISTS (SELECT 1 FROM pms_room_rate_room_types rrt WHERE rrt.room_rate_id = rr.id AND rrt.room_type_id = {$rtId})", null, false)
                ->groupEnd();
            } else {
                $builder->where('rr.room_type_id', $rtId);
            }
        }
        if (! empty($filters['rate_plan_id'])) {
            $builder->where('rr.rate_plan_id', (int) $filters['rate_plan_id']);
        }
        if (! empty($filters['season_type'])) {
            $builder->where('rr.season_type', $filters['season_type']);
        }

        $rates = $builder->orderBy('rr.code', 'ASC')->get()->getResultArray();

        if ($hasPivot && ! empty($rates)) {
            $ids        = array_map('intval', array_column($rates, 'id'));
            $typePrices = (new RoomRateTypeModel())->getGroupedByRoomRateIds($ids);
            foreach ($rates as &$r) {
                $r['room_type_prices'] = $typePrices[(int) $r['id']] ?? [];
                // Legacy fallback if rate has room_type_id but no pivot row yet
                if (empty($r['room_type_prices']) && ! empty($r['room_type_id'])) {
                    $r['room_type_prices'] = [[
                        'room_rate_id'   => (int) $r['id'],
                        'room_type_id'   => (int) $r['room_type_id'],
                        'rt_code'        => (string) ($r['rt_code'] ?? ''),
                        'rt_name'        => (string) ($r['rt_name'] ?? ''),
                        'weekday_rate'   => (float) ($r['weekday_rate'] ?? 0),
                        'weekend_rate'   => (float) ($r['weekend_rate'] ?? 0),
                        'extra_bed_rate' => (float) ($r['extra_bed_rate'] ?? 0),
                    ]];
                }
            }
            unset($r);
        }

        return $rates;
    }

    /**
     * Expanded list of active (room_rate_id, room_type_id) entries for Reservation / Walk-In / Express Group pickers.
     * A multi-type Room Rate (e.g. CORP-KEMENKES covering STD, DLX, SUT) yields 1 entry per covered room_type_id
     * with that exact room type's weekday_rate, weekend_rate, and extra_bed_rate.
     */
    public function getActiveRatesForBooking(): array
    {
        $rates = $this->getFilteredRates([]);
        $out   = [];

        foreach ($rates as $r) {
            if (empty($r['is_active'])) {
                continue;
            }
            $prices = $r['room_type_prices'] ?? [];
            if (! empty($prices)) {
                foreach ($prices as $tp) {
                    $entry = $r;
                    unset($entry['room_type_prices']);
                    $entry['room_type_id']   = (int) $tp['room_type_id'];
                    $entry['rt_code']        = (string) ($tp['rt_code'] ?? $r['rt_code'] ?? '');
                    $entry['rt_name']        = (string) ($tp['rt_name'] ?? $r['rt_name'] ?? '');
                    $entry['weekday_rate']   = (float) ($tp['weekday_rate'] ?? 0);
                    $entry['weekend_rate']   = (float) ($tp['weekend_rate'] ?? 0);
                    $entry['extra_bed_rate'] = (float) ($tp['extra_bed_rate'] ?? 0);
                    $out[] = $entry;
                }
            } elseif (! empty($r['room_type_id'])) {
                $entry = $r;
                unset($entry['room_type_prices']);
                $out[] = $entry;
            }
        }

        return $out;
    }

    /**
     * Find a Room Rate and resolve its exact weekday/weekend/extra_bed price for a specific room_type_id.
     */
    public function findRateForRoomType(int $roomRateId, int $roomTypeId = 0): ?array
    {
        if ($roomRateId <= 0) {
            return null;
        }

        $rate = $this->find($roomRateId);
        if (! $rate) {
            return null;
        }

        if ($roomTypeId > 0 && $this->db->tableExists('pms_room_rate_room_types')) {
            $tp = $this->db->table('pms_room_rate_room_types')
                ->where('room_rate_id', $roomRateId)
                ->where('room_type_id', $roomTypeId)
                ->get()
                ->getRowArray();

            if ($tp) {
                $rate['room_type_id']   = $roomTypeId;
                $rate['weekday_rate']   = (float) ($tp['weekday_rate'] ?? 0);
                $rate['weekend_rate']   = (float) ($tp['weekend_rate'] ?? 0);
                $rate['extra_bed_rate'] = (float) ($tp['extra_bed_rate'] ?? 0);
                return $rate;
            }

            // If this rate has explicit room-type prices and does NOT include $roomTypeId, return null when strict check desired
            $hasAnyPivot = $this->db->table('pms_room_rate_room_types')
                ->where('room_rate_id', $roomRateId)
                ->countAllResults();
            if ($hasAnyPivot > 0 && (int) ($rate['room_type_id'] ?? 0) !== $roomTypeId) {
                return null;
            }
        }

        return $rate;
    }

    /**
     * Find the first active Room Rate that covers $roomTypeId (optionally matching $ratePlanId).
     */
    public function findDefaultRateForRoomType(int $roomTypeId, ?int $ratePlanId = null): ?array
    {
        if ($roomTypeId <= 0) {
            return null;
        }

        $all = $this->getActiveRatesForBooking();
        foreach ($all as $r) {
            if ((int) $r['room_type_id'] !== $roomTypeId) {
                continue;
            }
            if ($ratePlanId !== null && $ratePlanId > 0 && (int) ($r['rate_plan_id'] ?? 0) !== $ratePlanId) {
                continue;
            }
            return $r;
        }

        return null;
    }

    /**
     * Keep pms_room_types.base_price automatically synced with the lowest active
     * weekday_rate across both pms_room_rate_room_types and pms_room_rates.
     */
    public function syncBasePriceToRoomType(int $roomTypeId): void
    {
        if ($roomTypeId <= 0) {
            return;
        }

        $minPrice = null;
        if ($this->db->tableExists('pms_room_rate_room_types')) {
            $row = $this->db->table('pms_room_rate_room_types rrt')
                ->select('MIN(rrt.weekday_rate) AS min_price')
                ->join('pms_room_rates rr', 'rr.id = rrt.room_rate_id')
                ->where('rrt.room_type_id', $roomTypeId)
                ->where('rr.deleted_at', null)
                ->where('rr.is_active', 1)
                ->get()
                ->getRowArray();
            if ($row && $row['min_price'] !== null) {
                $minPrice = (float) $row['min_price'];
            }
        }

        if ($minPrice === null) {
            $row = $this->db->table('pms_room_rates')
                ->select('MIN(weekday_rate) AS min_price')
                ->where('room_type_id', $roomTypeId)
                ->where('deleted_at', null)
                ->where('is_active', 1)
                ->get()
                ->getRowArray();
            $minPrice = ($row && $row['min_price'] !== null) ? (float) $row['min_price'] : 0.00;
        }

        $this->db->table('pms_room_types')
            ->where('id', $roomTypeId)
            ->update(['base_price' => $minPrice]);
    }
}
