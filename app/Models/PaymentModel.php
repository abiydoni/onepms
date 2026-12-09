<?php

namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table            = 'pms_payments';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'reservation_id',
        'folio_id',
        'payment_type_id',
        'amount',
        'payment_date',
        'ref_number',
        'remarks',
        'created_by',
    ];

    /**
     * Get detailed payments for a reservation.
     */
    public function getDetailedByReservation(int $reservationId): array
    {
        return $this->db->table('pms_payments p')
            ->select('p.*, pt.code AS payment_code, pt.name AS payment_method_name, u.username AS received_by')
            ->join('pms_payment_types pt', 'pt.id = p.payment_type_id', 'left')
            ->join('pms_users u', 'u.id = p.created_by', 'left')
            ->where('p.reservation_id', $reservationId)
            ->where('p.deleted_at', null)
            ->orderBy('p.payment_date', 'DESC')
            ->get()
            ->getResultArray();
    }
}
