<?php

namespace App\Models;


class FolioModel extends PmsBaseModel
{
    protected $table            = 'pms_folios';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'reservation_id',
        'room_id',
        'transaction_type_id',
        'extra_charge_id',
        'rate_plan_id',
        'room_rate_id',
        'coa_id',
        'description',
        'amount',
        'qty',
        'subtotal',
        'discount_amount',
        'tax_rate',
        'tax_amount',
        'total_amount',
        'is_paid',
        'created_by',
    ];

    /**
     * Get detailed folio transactions for a single reservation.
     */
    public function getDetailedByReservation(int $reservationId): array
    {
        return $this->db->table('pms_folios f')
            ->select('f.*, tt.code AS type_code, tt.name AS type_name, tt.type AS debit_credit, rm.room_number, u.username AS posted_by, p.payment_type_id, p.ref_number, p.remarks AS payment_remarks, pt.name AS payment_method_name')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->join('pms_rooms rm', 'rm.id = f.room_id', 'left')
            ->join('pms_users u', 'u.id = f.created_by', 'left')
            ->join('pms_payments p', 'p.folio_id = f.id AND p.deleted_at IS NULL', 'left')
            ->join('pms_payment_types pt', 'pt.id = p.payment_type_id', 'left')
            ->where('f.reservation_id', $reservationId)
            ->where('f.deleted_at', null)
            ->orderBy('f.created_at', 'ASC')
            ->orderBy('f.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Recalculate reservation paid_amount & balance_amount based on active folio entries.
     * - If DEBIT charges have been posted to folio, balance = totalDebits - totalCredits.
     * - If no DEBIT charges are posted yet (e.g., advance deposit before Night Audit),
     *   balance = reservation.total_amount - totalCredits.
     */
    public function recalculateReservationFinancials(int $reservationId): array
    {
        $resModel    = new ReservationModel();
        $reservation = $resModel->find($reservationId);
        if (! $reservation) {
            return ['debits' => 0.0, 'credits' => 0.0, 'balance' => 0.0];
        }

        $rows = $this->db->table('pms_folios f')
            ->select('f.total_amount, tt.type AS debit_credit')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->where('f.reservation_id', $reservationId)
            ->where('f.deleted_at', null)
            ->get()
            ->getResultArray();

        $totalDebits  = 0.0;
        $totalCredits = 0.0;
        foreach ($rows as $row) {
            $amt = (float) ($row['total_amount'] ?? 0);
            if (($row['debit_credit'] ?? 'DEBIT') === 'CREDIT') {
                $totalCredits += $amt;
            } else {
                $totalDebits += $amt;
            }
        }

        $estimatedTotal = (float) ($reservation['total_amount'] ?? 0);
        $balance        = $totalDebits > 0
            ? round($totalDebits - $totalCredits, 2)
            : round($estimatedTotal - $totalCredits, 2);

        $resModel->update($reservationId, [
            'paid_amount'    => round($totalCredits, 2),
            'balance_amount' => $balance,
        ]);

        return [
            'debits'  => round($totalDebits, 2),
            'credits' => round($totalCredits, 2),
            'balance' => $balance,
        ];
    }

    /**
     * Bulk ledger summary (debits, credits, tx_count) keyed by reservation_id.
     */
    public function getLedgerTotalsByReservations(array $reservationIds): array
    {
        if (empty($reservationIds)) {
            return [];
        }

        $rows = $this->db->table('pms_folios f')
            ->select('f.reservation_id, tt.type AS debit_credit, SUM(f.total_amount) AS sum_amount, COUNT(f.id) AS tx_count')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->whereIn('f.reservation_id', $reservationIds)
            ->where('f.deleted_at', null)
            ->groupBy('f.reservation_id, tt.type')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $rid = (int) $r['reservation_id'];
            if (! isset($map[$rid])) {
                $map[$rid] = ['debits' => 0.0, 'credits' => 0.0, 'tx_count' => 0];
            }
            if (($r['debit_credit'] ?? 'DEBIT') === 'CREDIT') {
                $map[$rid]['credits'] += (float) $r['sum_amount'];
            } else {
                $map[$rid]['debits'] += (float) $r['sum_amount'];
            }
            $map[$rid]['tx_count'] += (int) $r['tx_count'];
        }

        return $map;
    }

    /**
     * Determine whether a reservation's Folio is balanced at 0 and eligible for Check-Out.
     */
    public static function isFolioReadyForCheckOut(float $debits, float $credits, int $txCount, float $resTotal): bool
    {
        $balance = round($debits - $credits, 2);
        if (abs($balance) > 0.01) {
            return false;
        }
        if ($txCount === 0 && $resTotal > 0.01) {
            return false;
        }

        return true;
    }

    /**
     * Server-side Folio Check-Out validation for a single reservation.
     */
    public function checkOutEligibility(int $reservationId, ?array $reservation = null): array
    {
        if (! function_exists('ld')) {
            helper('setting');
        }

        $reservation ??= (new ReservationModel())->find($reservationId);
        $ledger        = $this->getLedgerTotalsByReservations([$reservationId])[$reservationId]
            ?? ['debits' => 0.0, 'credits' => 0.0, 'tx_count' => 0];

        $debits   = (float) $ledger['debits'];
        $credits  = (float) $ledger['credits'];
        $txCount  = (int) $ledger['tx_count'];
        $resTotal = (float) ($reservation['total_amount'] ?? 0);
        $balance  = round($debits - $credits, 2);

        if (abs($balance) > 0.01) {
            return [
                'allowed' => false,
                'balance' => $balance,
                'reason'  => ld('App.err_res_unpaid_balance') . ' Rp ' . number_format($balance, 0, ',', '.'),
            ];
        }

        if ($txCount === 0 && $resTotal > 0.01) {
            return [
                'allowed' => false,
                'balance' => $balance,
                'reason'  => ld('App.err_res_folio_unposted'),
            ];
        }

        return [
            'allowed' => true,
            'balance' => 0.0,
            'reason'  => '',
        ];
    }
}
