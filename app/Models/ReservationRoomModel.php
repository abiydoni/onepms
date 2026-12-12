<?php

namespace App\Models;


class ReservationRoomModel extends PmsBaseModel
{
    protected $table            = 'pms_reservation_rooms';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'reservation_id',
        'room_id',
        'room_type_id',
        'rate_plan_id',
        'room_rate_id',
        'adults',
        'children',
        'price_per_night',
        'guest_names',
        'status',
    ];

    public function getRoomsForReservation(int $reservationId): array
    {
        return $this->db->table('pms_reservation_rooms rr')
            ->select('rr.*, rm.room_number, rm.floor, rt.code AS room_type_code, rt.name AS room_type_name, rp.code AS rate_plan_code, rp.name AS rate_plan_name, rate.code AS room_rate_code, rate.name AS room_rate_name, rate.is_taxable, rate.is_serviceable, rate.is_tax_inclusive')
            ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
            ->join('pms_room_types rt', 'rt.id = rr.room_type_id', 'left')
            ->join('pms_rate_plans rp', 'rp.id = rr.rate_plan_id', 'left')
            ->join('pms_room_rates rate', 'rate.id = rr.room_rate_id', 'left')
            ->where('rr.reservation_id', $reservationId)
            ->where('rr.deleted_at', null)
            ->orderBy('rr.id', 'ASC')
            ->get()
            ->getResultArray();
    }
}
