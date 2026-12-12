<?php

namespace App\Models;


class ReservationModel extends PmsBaseModel
{
    public const BOOKING_SOURCES = [
        'Walk-in',
        'Direct',
        'Phone',
        'WhatsApp',
        'Traveloka',
        'Agoda',
        'Booking.com',
        'Tiket.com',
        'Trip.com',
        'Expedia',
        'Corporate',
        'Travel Agent',
        'Website',
    ];

    protected $table            = 'pms_reservations';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'branch_id',
        'booking_code',
        'guest_id',
        'is_group',
        'group_name',
        'company_name',
        'fo_company_id',
        'source',
        'status',
        'check_in_date',
        'check_out_date',
        'actual_check_in',
        'actual_check_out',
        'adults',
        'children',
        'special_requests',
        'checkin_remark',
        'cashier_remark',
        'cancel_reason',
        'cancelled_at',
        'promo_id',
        'tax_rate',
        'tax_amount',
        'discount_amount',
        'extra_beds',
        'total_amount',
        'paid_amount',
        'balance_amount',
        'created_by',
    ];

    /**
     * Filtered reservations with guest details, branch, and room summary.
     */
    public function getDetailedReservations(array $filters = []): array
    {
        $builder = $this->db->table('pms_reservations r')
            ->select('r.*, g.title AS guest_title, g.first_name, g.last_name, g.phone, g.email, g.guest_type, g.is_blacklisted, g.notes AS guest_notes, g.nationality, g.member_code, b.code AS branch_code, b.name AS branch_name')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->join('pms_branches b', 'b.id = r.branch_id AND b.deleted_at IS NULL', 'left')
            ->where('r.deleted_at', null);

        $tab    = $filters['tab'] ?? 'list';
        $status = trim((string) ($filters['status'] ?? ''));

        if ($tab === 'cancelled') {
            $builder->whereIn('r.status', ['Cancelled', 'No-Show']);
        } elseif ($tab === 'group') {
            $builder->where('r.is_group', 1);
            if ($status === 'all') {
                $builder->whereNotIn('r.status', ['Cancelled', 'No-Show']);
            } elseif ($status !== '') {
                $builder->where('r.status', $status);
            } else {
                // Default Group Bookings: hanya tampilkan yang belum Check-In (Reserved)
                $builder->where('r.status', 'Reserved');
            }
        } else {
            // Active / list tab: default hanya tampilkan Reserved (yang sudah CI masuk ke In-House)
            if ($status === 'all') {
                $builder->whereNotIn('r.status', ['Cancelled', 'No-Show']);
            } elseif ($status !== '') {
                $builder->where('r.status', $status);
            } else {
                $builder->where('r.status', 'Reserved');
            }
        }

        if (! empty($filters['source'])) {
            $builder->where('r.source', $filters['source']);
        }
        if ($tab !== 'group' && ! empty($filters['booking_type'])) {
            if ($filters['booking_type'] === 'personal') {
                $builder->where('r.is_group', 0);
            } elseif ($filters['booking_type'] === 'group') {
                $builder->where('r.is_group', 1);
            }
        }
        if (! empty($filters['date_from'])) {
            $builder->where('r.check_in_date >=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $builder->where('r.check_in_date <=', $filters['date_to']);
        }
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('r.booking_code', $q)
                ->orLike('g.first_name', $q)
                ->orLike('g.last_name', $q)
                ->orLike('g.phone', $q)
                ->orLike('r.group_name', $q)
                ->orLike('r.company_name', $q)
                ->groupEnd();
        }

        $rows = $builder->orderBy('r.id', 'DESC')->get()->getResultArray();
        if (empty($rows)) {
            return [];
        }

        $resIds    = array_map('intval', array_column($rows, 'id'));
        $ledgerMap = (new FolioModel())->getLedgerTotalsByReservations($resIds);
        $roomRows = $this->db->table('pms_reservation_rooms rr')
            ->select('rr.reservation_id, rr.room_id, rr.price_per_night, rm.room_number, rs.code AS room_status_code, rs.color AS room_status_color, rt.code AS rt_code, rt.name AS rt_name, rate.code AS rate_code')
            ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
            ->join('pms_room_statuses rs', 'rs.id = rm.status_id', 'left')
            ->join('pms_room_types rt', 'rt.id = rr.room_type_id', 'left')
            ->join('pms_room_rates rate', 'rate.id = rr.room_rate_id', 'left')
            ->where('rr.deleted_at', null)
            ->whereIn('rr.reservation_id', $resIds)
            ->get()
            ->getResultArray();

        $roomMap = [];
        foreach ($roomRows as $rm) {
            $rid = (int) $rm['reservation_id'];
            $roomMap[$rid]['count'] = ($roomMap[$rid]['count'] ?? 0) + 1;
            if (! empty($rm['room_number'])) {
                $roomMap[$rid]['numbers'][] = $rm['room_number'];
            }
            if (! empty($rm['rt_code'])) {
                $roomMap[$rid]['types'][$rm['rt_code']] = ($roomMap[$rid]['types'][$rm['rt_code']] ?? 0) + 1;
                $roomMap[$rid]['type_codes'][$rm['rt_code']] = true;
            }
            if (! empty($rm['room_status_code']) && empty($roomMap[$rid]['room_status_code'])) {
                $roomMap[$rid]['room_status_code']  = $rm['room_status_code'];
                $roomMap[$rid]['room_status_color'] = $rm['room_status_color'] ?? 'slate';
            }
            if (! empty($rm['rate_code'])) {
                $roomMap[$rid]['rate_codes'][$rm['rate_code']] = true;
            }
            if ((float) ($rm['price_per_night'] ?? 0) > 0) {
                $roomMap[$rid]['prices'][] = (float) $rm['price_per_night'];
            }
        }

        foreach ($rows as &$r) {
            $id = (int) $r['id'];
            $r['room_count']          = $roomMap[$id]['count'] ?? 0;
            $r['room_numbers']        = $roomMap[$id]['numbers'] ?? [];
            $r['room_type_codes']     = implode(', ', array_keys($roomMap[$id]['type_codes'] ?? []));
            $r['room_status_code']    = $roomMap[$id]['room_status_code'] ?? null;
            $r['room_status_color']   = $roomMap[$id]['room_status_color'] ?? 'slate';
            $r['rate_codes']          = implode(', ', array_keys($roomMap[$id]['rate_codes'] ?? []));
            $prices                   = $roomMap[$id]['prices'] ?? [];
            $r['avg_price_per_night'] = ! empty($prices) ? (array_sum($prices) / count($prices)) : 0.0;
            $typeParts                = [];
            foreach ($roomMap[$id]['types'] ?? [] as $code => $cnt) {
                $typeParts[] = $cnt > 1 ? "{$cnt}× {$code}" : $code;
            }
            $r['room_types_summary'] = implode(', ', $typeParts);

            $ci = strtotime($r['check_in_date']);
            $co = strtotime($r['check_out_date']);
            $r['nights'] = max(1, (int) round(($co - $ci) / 86400));

            $r['folio_debits']  = (float) ($ledgerMap[$id]['debits'] ?? 0.0);
            $r['folio_credits'] = (float) ($ledgerMap[$id]['credits'] ?? 0.0);
            $r['folio_balance'] = round($r['folio_debits'] - $r['folio_credits'], 2);

            $totalRoomNights = max(1, $r['nights'] * max(1, (int) $r['room_count']));
            $discPerNight    = ((float) ($r['discount_amount'] ?? 0)) / $totalRoomNights;
            $r['rate_after_disc'] = $r['avg_price_per_night'] > 0
                ? max(0.0, round($r['avg_price_per_night'] - $discPerNight, 2))
                : 0.0;
        }
        unset($r);

        return $rows;
    }

    /**
     * Pricing Engine: calculate weekday/weekend room subtotal from a pms_room_rates row.
     * Friday (5) & Saturday (6) nights use weekend_rate; Sun-Thu use weekday_rate.
     */
    public function calculateStayPrice(array $roomRate, string $checkIn, string $checkOut): array
    {
        $start = strtotime($checkIn);
        $end   = strtotime($checkOut);
        $nights = max(1, (int) round(($end - $start) / 86400));

        $wdRate = (float) ($roomRate['weekday_rate'] ?? 0);
        $weRate = (float) ($roomRate['weekend_rate'] ?? $wdRate);
        if ($weRate <= 0) {
            $weRate = $wdRate;
        }

        $weekdayNights = 0;
        $weekendNights = 0;
        $subtotal      = 0.0;

        for ($i = 0; $i < $nights; $i++) {
            $dow = (int) date('N', strtotime("+{$i} day", $start)); // 1=Mon .. 5=Fri, 6=Sat, 7=Sun
            if ($dow === 5 || $dow === 6) {
                $weekendNights++;
                $subtotal += $weRate;
            } else {
                $weekdayNights++;
                $subtotal += $wdRate;
            }
        }

        $isEffectiveNett = (new TaxServiceModel())->isEffectiveTaxInclusive(! empty($roomRate['is_tax_inclusive']));
        $isTaxable       = array_key_exists('is_taxable', $roomRate) ? ((int) $roomRate['is_taxable'] === 1) : true;
        $isServiceable   = array_key_exists('is_serviceable', $roomRate) ? ((int) $roomRate['is_serviceable'] === 1) : $isTaxable;

        return [
            'nights'           => $nights,
            'weekday_nights'   => $weekdayNights,
            'weekend_nights'   => $weekendNights,
            'subtotal'         => round($subtotal, 2),
            'avg_per_night'    => round($subtotal / $nights, 2),
            'is_taxable'       => $isTaxable,
            'is_serviceable'   => $isServiceable,
            'is_tax_inclusive' => $isEffectiveNett,
        ];
    }

    /**
     * Compute inventory availability per active room type for [checkIn, checkOut).
     */
    public function computeRoomTypeAvailability(string $checkIn, string $checkOut, int $excludeReservationId = 0): array
    {
        $roomTypes = $this->db->table('pms_room_types')
            ->where('is_active', 1)
            ->where('deleted_at', null)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($roomTypes as $rt) {
            $tid       = (int) $rt['id'];
            $map[$tid] = [
                'room_type_id'   => $tid,
                'room_type_code' => $rt['code'],
                'room_type_name' => $rt['name'],
                'total_rooms'    => 0,
                'ooo_rooms'      => 0,
                'booked_rooms'   => 0,
                'available'      => 0,
                'vr_ready'       => 0,
                'vc_vd_rooms'    => 0,
                'physical_rooms' => [],
            ];
        }

        $rooms = $this->db->table('pms_rooms rm')
            ->select('rm.id, rm.room_number, rm.floor, rm.view_type, rm.room_type_id, rs.code AS status_code, rs.name AS status_name, rs.color AS status_color')
            ->join('pms_room_statuses rs', 'rs.id = rm.status_id', 'left')
            ->where('rm.is_active', 1)
            ->where('rm.deleted_at', null)
            ->orderBy('rm.room_number', 'ASC')
            ->get()
            ->getResultArray();

        $overlapRoomQb = $this->db->table('pms_reservation_rooms rr')
            ->select('rr.room_id, r.booking_code, r.status AS res_status')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('rr.room_id IS NOT NULL', null, false)
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In'])
            ->where('r.check_in_date <', $checkOut)
            ->where('r.check_out_date >', $checkIn);
        if ($excludeReservationId > 0) {
            $overlapRoomQb->where('r.id !=', $excludeReservationId);
        }
        $overlapByRoomId = [];
        foreach ($overlapRoomQb->get()->getResultArray() as $ov) {
            $overlapByRoomId[(int) $ov['room_id']] = [
                'booking_code' => $ov['booking_code'],
                'res_status'   => $ov['res_status'],
            ];
        }

        $busySub = $this->db->table('pms_reservation_rooms rr')
            ->select('rr.room_id')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('rr.room_id IS NOT NULL', null, false)
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In']);
        if ($excludeReservationId > 0) {
            $busySub->where('r.id !=', $excludeReservationId);
        }
        $busyRoomIds = array_map('intval', array_column($busySub->get()->getResultArray(), 'room_id'));
        $isSameDay   = ($checkIn <= \App\Models\JournalEntryModel::getActiveBusinessDate());

        foreach ($rooms as $rm) {
            $tid = (int) $rm['room_type_id'];
            if (! isset($map[$tid])) {
                continue;
            }
            $rid       = (int) $rm['id'];
            $st        = (string) ($rm['status_code'] ?? '');
            $isOoo     = in_array($st, ['OOO', 'OOI'], true);
            $overlap   = $overlapByRoomId[$rid] ?? null;
            $isBooked  = ($overlap !== null);
            $isVrReady = ($st === 'VR' && ! $isOoo && ! $isBooked && ! in_array($rid, $busyRoomIds, true));

            if ($isOoo) {
                $map[$tid]['ooo_rooms']++;
            } else {
                $map[$tid]['total_rooms']++;
                if ($isVrReady) {
                    $map[$tid]['vr_ready']++;
                } elseif (in_array($st, ['VC', 'VD'], true)) {
                    $map[$tid]['vc_vd_rooms']++;
                }
            }

            $canSelect = ! $isOoo && ! $isBooked && (! $isSameDay || $st === 'VR');

            $map[$tid]['physical_rooms'][] = [
                'id'           => $rid,
                'room_number'  => (string) $rm['room_number'],
                'floor'        => (string) ($rm['floor'] ?? ''),
                'view_type'    => (string) ($rm['view_type'] ?? ''),
                'status_code'  => $st,
                'status_name'  => (string) ($rm['status_name'] ?? $st),
                'is_ooo'       => $isOoo,
                'is_booked'    => $isBooked,
                'booked_code'  => $overlap['booking_code'] ?? null,
                'can_select'   => $canSelect,
                'is_vr_ready'  => $isVrReady,
            ];
        }

        $bookedQb = $this->db->table('pms_reservation_rooms rr')
            ->select('rr.room_type_id, COUNT(rr.id) AS cnt')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In'])
            ->where('r.check_in_date <', $checkOut)
            ->where('r.check_out_date >', $checkIn);

        if ($excludeReservationId > 0) {
            $bookedQb->where('r.id !=', $excludeReservationId);
        }

        foreach ($bookedQb->groupBy('rr.room_type_id')->get()->getResultArray() as $br) {
            $tid = (int) $br['room_type_id'];
            if (isset($map[$tid])) {
                $map[$tid]['booked_rooms'] = (int) $br['cnt'];
            }
        }

        foreach ($map as &$entry) {
            $entry['available'] = max(0, $entry['total_rooms'] - $entry['booked_rooms']);
        }
        unset($entry);

        return $map;
    }
}
