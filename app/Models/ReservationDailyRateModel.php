<?php

namespace App\Models;

class ReservationDailyRateModel extends PmsBaseModel
{
    protected $table            = 'pms_reservation_daily_rates';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'reservation_id',
        'reservation_room_id',
        'stay_date',
        'room_rate_id',
        'rate_plan_id',
        'price_per_night',
        'is_tax_inclusive',
        'notes',
    ];

    /**
     * Return ordered YYYY-MM-DD stay night dates (check_in <= d < check_out, minimum 1 night).
     *
     * @return string[]
     */
    public static function getStayDates(string $checkIn, string $checkOut): array
    {
        $start = strtotime($checkIn);
        $end   = strtotime($checkOut);
        if (! $start) {
            return [date('Y-m-d')];
        }
        if (! $end || $end <= $start) {
            return [date('Y-m-d', $start)];
        }

        $dates = [];
        $cur   = $start;
        $guard = 0;
        while ($cur < $end && $guard < 366) {
            $dates[] = date('Y-m-d', $cur);
            $cur     = strtotime('+1 day', $cur);
            $guard++;
        }

        return ! empty($dates) ? $dates : [date('Y-m-d', $start)];
    }

    /**
     * Fetch daily rate override rows keyed by [reservation_room_id][stay_date].
     */
    public function getGroupedByRoomIds(array $reservationRoomIds): array
    {
        if (empty($reservationRoomIds) || ! $this->db->tableExists($this->table)) {
            return [];
        }

        $rows = $this->db->table('pms_reservation_daily_rates dr')
            ->select('dr.*, rate.code AS room_rate_code, rate.name AS room_rate_name, rate.coa_id AS room_rate_coa_id,
                rate.rate_plan_id AS rate_default_rp_id, rate.is_taxable AS rate_is_taxable, rate.is_serviceable AS rate_is_serviceable, rate.is_tax_inclusive AS rate_is_tax_inclusive,
                rp.code AS rate_plan_code, rp.name AS rate_plan_name')
            ->join('pms_room_rates rate', 'rate.id = dr.room_rate_id', 'left')
            ->join('pms_rate_plans rp', 'rp.id = COALESCE(dr.rate_plan_id, rate.rate_plan_id)', 'left', false)
            ->whereIn('dr.reservation_room_id', array_map('intval', $reservationRoomIds))
            ->orderBy('dr.stay_date', 'ASC')
            ->get()
            ->getResultArray();

        $out = [];
        foreach ($rows as $row) {
            $rrId = (int) $row['reservation_room_id'];
            $dt   = (string) $row['stay_date'];
            $out[$rrId][$dt] = $row;
        }

        return $out;
    }

    /**
     * Fetch daily rate override rows for a specific business date keyed by reservation_room_id.
     */
    public function getForDateByRoomIds(string $stayDate, array $reservationRoomIds): array
    {
        if (empty($reservationRoomIds) || ! $this->db->tableExists($this->table)) {
            return [];
        }

        $rows = $this->db->table('pms_reservation_daily_rates dr')
            ->select('dr.*, rate.code AS room_rate_code, rate.name AS room_rate_name, rate.coa_id AS room_rate_coa_id,
                rate.rate_plan_id AS rate_default_rp_id, rate.is_taxable AS rate_is_taxable, rate.is_serviceable AS rate_is_serviceable, rate.is_tax_inclusive AS rate_is_tax_inclusive')
            ->join('pms_room_rates rate', 'rate.id = dr.room_rate_id', 'left')
            ->where('dr.stay_date', $stayDate)
            ->whereIn('dr.reservation_room_id', array_map('intval', $reservationRoomIds))
            ->get()
            ->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $out[(int) $r['reservation_room_id']] = $r;
        }

        return $out;
    }

    /**
     * Build complete night-by-night schedule for a single reservation room (merging saved daily overrides
     * with the room's default rate/price for non-overridden nights).
     */
    public function resolveNightlyScheduleForRoom(array $resRoom, string $checkIn, string $checkOut, ?array $preloadedByDate = null): array
    {
        $dates    = self::getStayDates($checkIn, $checkOut);
        $rrId     = (int) ($resRoom['id'] ?? 0);
        $rtId     = (int) ($resRoom['room_type_id'] ?? 0);
        $defRateId = ! empty($resRoom['room_rate_id']) ? (int) $resRoom['room_rate_id'] : null;

        if ($preloadedByDate === null && $rrId > 0) {
            $grouped         = $this->getGroupedByRoomIds([$rrId]);
            $preloadedByDate = $grouped[$rrId] ?? [];
        }
        $overrides = $preloadedByDate ?? [];

        $roomRateModel = new RoomRateModel();
        $taxModel      = new TaxServiceModel();
        $globalNett    = $taxModel->isGlobalTaxInclusive();
        $defRate       = $defRateId ? $roomRateModel->findRateForRoomType($defRateId, $rtId) : null;

        $schedule = [];
        foreach ($dates as $dt) {
            $dow      = (int) date('N', strtotime($dt));
            $isWknd   = ($dow === 5 || $dow === 6);
            $ov       = $overrides[$dt] ?? null;

            if ($ov) {
                $ovRateId = ! empty($ov['room_rate_id']) ? (int) $ov['room_rate_id'] : $defRateId;
                $ovRpId   = ! empty($ov['rate_plan_id']) ? (int) $ov['rate_plan_id'] : (! empty($ov['rate_default_rp_id']) ? (int) $ov['rate_default_rp_id'] : null);
                $isTax    = array_key_exists('rate_is_taxable', $ov) && $ov['rate_is_taxable'] !== null ? ((int) $ov['rate_is_taxable'] === 1) : true;
                $isSvc    = array_key_exists('rate_is_serviceable', $ov) && $ov['rate_is_serviceable'] !== null ? ((int) $ov['rate_is_serviceable'] === 1) : $isTax;
                $isNett   = $globalNett || ! empty($ov['is_tax_inclusive']) || ! empty($ov['rate_is_tax_inclusive']);
                $schedule[] = [
                    'stay_date'        => $dt,
                    'is_weekend'       => $isWknd,
                    'is_override'      => true,
                    'room_rate_id'     => $ovRateId,
                    'room_rate_code'   => (string) ($ov['room_rate_code'] ?? ''),
                    'room_rate_name'   => (string) ($ov['room_rate_name'] ?? ''),
                    'rate_plan_id'     => $ovRpId,
                    'coa_id'           => ! empty($ov['room_rate_coa_id']) ? (int) $ov['room_rate_coa_id'] : null,
                    'price_per_night'  => round((float) ($ov['price_per_night'] ?? 0), 2),
                    'is_taxable'       => $isTax,
                    'is_serviceable'   => $isSvc,
                    'is_tax_inclusive' => $isNett,
                    'notes'            => (string) ($ov['notes'] ?? ''),
                ];
            } else {
                if ($defRate) {
                    $wd     = (float) ($defRate['weekday_rate'] ?? 0);
                    $we     = (float) ($defRate['weekend_rate'] ?? $wd);
                    $price  = $isWknd ? ($we > 0 ? $we : $wd) : $wd;
                    $isTax  = array_key_exists('is_taxable', $defRate) ? ((int) $defRate['is_taxable'] === 1) : true;
                    $isSvc  = array_key_exists('is_serviceable', $defRate) ? ((int) $defRate['is_serviceable'] === 1) : $isTax;
                    $isNett = $globalNett || ! empty($defRate['is_tax_inclusive']);
                } else {
                    $price  = (float) ($resRoom['price_per_night'] ?? 0);
                    $isTax  = true;
                    $isSvc  = true;
                    $isNett = $globalNett;
                }

                $schedule[] = [
                    'stay_date'        => $dt,
                    'is_weekend'       => $isWknd,
                    'is_override'      => false,
                    'room_rate_id'     => $defRateId,
                    'room_rate_code'   => (string) ($defRate['code'] ?? ($resRoom['room_rate_code'] ?? '')),
                    'room_rate_name'   => (string) ($defRate['name'] ?? ($resRoom['room_rate_name'] ?? '')),
                    'rate_plan_id'     => ! empty($defRate['rate_plan_id']) ? (int) $defRate['rate_plan_id'] : (! empty($resRoom['rate_plan_id']) ? (int) $resRoom['rate_plan_id'] : null),
                    'coa_id'           => ! empty($defRate['coa_id']) ? (int) $defRate['coa_id'] : null,
                    'price_per_night'  => round($price, 2),
                    'is_taxable'       => $isTax,
                    'is_serviceable'   => $isSvc,
                    'is_tax_inclusive' => $isNett,
                    'notes'            => '',
                ];
            }
        }

        return $schedule;
    }

    /**
     * Save per-night Room Rate & Price schedule for 1 or many reservation_room_ids (e.g. entire group),
     * then sync each room's average price_per_night and recalculate reservation financial totals.
     *
     * @param int[]                             $targetResRoomIds
     * @param array<string, array<string,mixed>> $dailyInputs Keyed by YYYY-MM-DD
     */
    public function saveScheduleForRooms(int $reservationId, array $targetResRoomIds, array $dailyInputs, string $checkIn, string $checkOut, bool $useRatePriceAuto = false): bool
    {
        $targetResRoomIds = array_values(array_unique(array_filter(array_map('intval', $targetResRoomIds))));
        if ($reservationId <= 0 || empty($targetResRoomIds)) {
            return false;
        }

        $stayDates     = self::getStayDates($checkIn, $checkOut);
        $validDates    = array_flip($stayDates);
        $resRoomModel  = new ReservationRoomModel();
        $roomRateModel = new RoomRateModel();
        $taxModel      = new TaxServiceModel();
        $resModel      = new ReservationModel();
        $folioModel    = new FolioModel();

        $reservation = $resModel->find($reservationId);
        if (! $reservation) {
            return false;
        }

        $targetRooms = $resRoomModel
            ->where('reservation_id', $reservationId)
            ->whereIn('id', $targetResRoomIds)
            ->findAll();
        if (empty($targetRooms)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $db  = \Config\Database::connect();
        $db->transStart();

        foreach ($targetRooms as $rm) {
            $rrId = (int) $rm['id'];
            $rtId = (int) $rm['room_type_id'];

            // Replace daily rows for this room within this stay
            $db->table($this->table)->where('reservation_room_id', $rrId)->delete();

            foreach ($stayDates as $dt) {
                if (! isset($validDates[$dt])) {
                    continue;
                }
                $inp = $dailyInputs[$dt] ?? null;
                if (! is_array($inp)) {
                    continue;
                }

                $pickedRateId = (int) ($inp['room_rate_id'] ?? 0);
                $rawPrice     = isset($inp['price_per_night']) ? preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) $inp['price_per_night'])) : '';
                $notes        = trim((string) ($inp['notes'] ?? ''));
                $dow          = (int) date('N', strtotime($dt));
                $isWknd       = ($dow === 5 || $dow === 6);

                $rateRow = $pickedRateId > 0 ? $roomRateModel->findRateForRoomType($pickedRateId, $rtId) : null;
                // When applying across all group rooms of mixed room types, if picked rate doesn't cover this room type, skip override for this room
                if ($useRatePriceAuto && $pickedRateId > 0 && ! $rateRow) {
                    continue;
                }

                if ($rateRow) {
                    $wd        = (float) ($rateRow['weekday_rate'] ?? 0);
                    $we        = (float) ($rateRow['weekend_rate'] ?? $wd);
                    $ratePrice = $isWknd ? ($we > 0 ? $we : $wd) : $wd;
                    $effPrice  = (! $useRatePriceAuto && $rawPrice !== '' && is_numeric($rawPrice))
                        ? max(0.0, round((float) $rawPrice, 2))
                        : round($ratePrice, 2);
                    $effRpId   = ! empty($rateRow['rate_plan_id']) ? (int) $rateRow['rate_plan_id'] : null;
                    $effNett   = $taxModel->isEffectiveTaxInclusive(! empty($rateRow['is_tax_inclusive'])) ? 1 : 0;
                    $effRateId = (int) $rateRow['id'];
                } else {
                    if ($rawPrice === '' || ! is_numeric($rawPrice)) {
                        continue;
                    }
                    $effPrice  = max(0.0, round((float) $rawPrice, 2));
                    $effRpId   = ! empty($rm['rate_plan_id']) ? (int) $rm['rate_plan_id'] : null;
                    $effNett   = $taxModel->isGlobalTaxInclusive() ? 1 : 0;
                    $effRateId = ! empty($rm['room_rate_id']) ? (int) $rm['room_rate_id'] : null;
                }

                $db->table($this->table)->insert([
                    'reservation_id'      => $reservationId,
                    'reservation_room_id' => $rrId,
                    'stay_date'           => $dt,
                    'room_rate_id'        => $effRateId,
                    'rate_plan_id'        => $effRpId,
                    'price_per_night'     => $effPrice,
                    'is_tax_inclusive'    => $effNett,
                    'notes'               => $notes !== '' ? $notes : null,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ]);
            }

            // Recompute this room's average price_per_night from resolved schedule
            $sched = $this->resolveNightlyScheduleForRoom($rm, $checkIn, $checkOut);
            $sum   = array_sum(array_column($sched, 'price_per_night'));
            $avg   = count($sched) > 0 ? round($sum / count($sched), 2) : (float) ($rm['price_per_night'] ?? 0);
            $firstNight = $sched[0] ?? null;

            $updRoom = ['price_per_night' => $avg];
            if ($firstNight && ! empty($firstNight['room_rate_id'])) {
                $updRoom['room_rate_id'] = (int) $firstNight['room_rate_id'];
                $updRoom['rate_plan_id'] = $firstNight['rate_plan_id'];
            }
            $resRoomModel->update($rrId, $updRoom);
        }

        // Recalculate entire reservation total_amount across ALL rooms using nightly schedules
        $allRooms   = $resRoomModel->where('reservation_id', $reservationId)->findAll();
        $allGrouped = $this->getGroupedByRoomIds(array_map('intval', array_column($allRooms, 'id')));
        $subtotal   = 0.0;
        $taxAmt     = 0.0;

        foreach ($allRooms as $line) {
            $sched = $this->resolveNightlyScheduleForRoom($line, $checkIn, $checkOut, $allGrouped[(int) $line['id']] ?? []);
            foreach ($sched as $n) {
                $p     = (float) $n['price_per_night'];
                $isTax = (bool) ($n['is_taxable'] ?? true);
                $isSvc = (bool) ($n['is_serviceable'] ?? $isTax);
                $isNet = ! empty($n['is_tax_inclusive']);
                $subtotal += $p;
                if (! $isNet && ($isTax || $isSvc)) {
                    $tRes    = $taxModel->calculateChargeTax($p, 'ROOM', $isTax, false, null, $isSvc);
                    $taxAmt += (float) ($tRes['total_added'] ?? 0.0);
                }
            }
        }

        $taxAmt   = round($taxAmt, 2);
        $discount = max(0.0, (float) ($reservation['discount_amount'] ?? 0));
        $newTotal = max(0.0, round($subtotal + $taxAmt - $discount, 2));

        $resModel->update($reservationId, ['total_amount' => $newTotal]);
        $folioModel->recalculateReservationFinancials($reservationId);

        $db->transComplete();

        return $db->transStatus() !== false;
    }
}
