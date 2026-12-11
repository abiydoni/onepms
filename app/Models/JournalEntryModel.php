<?php

namespace App\Models;

class JournalEntryModel extends PmsBaseModel
{
    protected $table            = 'pms_journal_entries';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    public const STATUS_DRAFT  = 'DRAFT';  // Jurnal Sementara (belum Running Sistem / Night Audit)
    public const STATUS_POSTED = 'POSTED'; // Jurnal Resmi (sudah diakui setelah Running Sistem / Night Audit)
    public const STATUS_VOIDED = 'VOIDED'; // Jurnal Sementara yang dibatalkan sebelum Running Sistem

    protected $allowedFields = [
        'audit_date',
        'coa_id',
        'reference_id',
        'reference_type',
        'description',
        'debit',
        'credit',
        'status',
        'posted_at',
        'posted_by',
        'created_at',
        'updated_at',
        'created_by',
        'updated_by',
    ];

    /**
     * Active hotel business date from property settings (fallback to server date).
     */
    public static function getActiveBusinessDate(): string
    {
        $db  = \Config\Database::connect();
        $row = $db->table('pms_property_settings')->select('business_date')->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();

        return ! empty($row['business_date']) ? (string) $row['business_date'] : date('Y-m-d');
    }

    /**
     * Resolve COA id by exact code, with optional ordered fallback codes.
     */
    public static function resolveCoaId(array $codes): ?int
    {
        $db = \Config\Database::connect();
        foreach ($codes as $code) {
            $row = $db->table('pms_coa')->select('id')->where('code', $code)->get()->getRowArray();
            if ($row && ! empty($row['id'])) {
                return (int) $row['id'];
            }
        }
        $any = $db->table('pms_coa')->select('id')->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();

        return $any ? (int) $any['id'] : null;
    }

    /**
     * Automatically post balanced double-entry journals for a Folio charge/credit.
     * Defaults to STATUS_DRAFT (Jurnal Sementara) until Running Sistem / Night Audit finalizes revenue.
     * Idempotent: will never duplicate if an active (non-VOIDED) reference_type='FOLIO' & reference_id=$folioId exists.
     */
    public static function postForFolio(int $folioId, ?int $overrideCoaId = null, ?string $auditDate = null, string $status = self::STATUS_DRAFT): int
    {
        if ($folioId <= 0) {
            return 0;
        }

        $db     = \Config\Database::connect();
        $status = in_array($status, [self::STATUS_DRAFT, self::STATUS_POSTED], true) ? $status : self::STATUS_DRAFT;

        // Idempotency guard (ignore VOIDED rows)
        $exists = $db->table('pms_journal_entries')
            ->where('reference_type', 'FOLIO')
            ->where('reference_id', $folioId)
            ->where('status !=', self::STATUS_VOIDED)
            ->countAllResults();
        if ($exists > 0) {
            return 0;
        }

        $folio = $db->table('pms_folios f')
            ->select('f.*, tt.code AS tx_code, tt.name AS tx_name, tt.type AS tx_type, tt.coa_id AS tt_coa_id,
                tt.debit_coa_id AS tt_debit_coa_id, tt.credit_coa_id AS tt_credit_coa_id,
                ec.code AS ec_code, ec.category AS ec_category, ec.coa_id AS ec_coa_id,
                r.booking_code, r.is_group,
                rm.room_number')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->join('pms_extra_charges ec', 'ec.id = f.extra_charge_id', 'left')
            ->join('pms_reservations r', 'r.id = f.reservation_id', 'left')
            ->join('pms_rooms rm', 'rm.id = f.room_id', 'left')
            ->where('f.id', $folioId)
            ->where('f.deleted_at', null)
            ->get()
            ->getRowArray();

        if (! $folio) {
            return 0;
        }

        $txCode = strtoupper((string) ($folio['tx_code'] ?? ''));
        $txType = strtoupper((string) ($folio['tx_type'] ?? 'DEBIT'));
        $total  = round((float) ($folio['total_amount'] ?? 0), 2);

        // Payment credit rows are journalized by postForPayment()
        if ($txCode === 'PAYMENT' || $total <= 0) {
            return 0;
        }

        $arCoaId = self::resolveCoaId(['11020', '11010']);
        if (! $arCoaId) {
            return 0;
        }

        // Resolve Debit & Credit COA pair following exact priority:
        // - For DEBIT charges:
        //     * Debit COA  = Transaction Type debit_coa_id -> fallback 11020 (AR Guest Ledger)
        //     * Credit COA = Item Charge / Rate Code override ($overrideCoaId -> f.coa_id -> ec.coa_id)
        //                    -> Transaction Type credit_coa_id -> tt.coa_id -> smart USALI default
        // - For CREDIT non-payment (Discount / Allowance / Rebate):
        //     * Debit COA  = Item override -> Transaction Type debit_coa_id -> tt.coa_id -> 41019 / 42099
        //     * Credit COA = Transaction Type credit_coa_id -> fallback 11020 (AR Guest Ledger)
        $debitSideCoaId  = ! empty($folio['tt_debit_coa_id']) ? (int) $folio['tt_debit_coa_id'] : $arCoaId;
        $creditSideCoaId = ! empty($folio['tt_credit_coa_id']) ? (int) $folio['tt_credit_coa_id'] : $arCoaId;

        $revCoaId = null;
        $revCandidates = ($txType === 'CREDIT')
            ? [$overrideCoaId, (int) ($folio['coa_id'] ?? 0), (int) ($folio['ec_coa_id'] ?? 0), (int) ($folio['tt_debit_coa_id'] ?? 0), (int) ($folio['tt_coa_id'] ?? 0)]
            : [$overrideCoaId, (int) ($folio['coa_id'] ?? 0), (int) ($folio['ec_coa_id'] ?? 0), (int) ($folio['tt_credit_coa_id'] ?? 0), (int) ($folio['tt_coa_id'] ?? 0)];

        foreach ($revCandidates as $cand) {
            if ($cand && $cand > 0) {
                $revCoaId = (int) $cand;
                break;
            }
        }

        $isGroup = (int) ($folio['is_group'] ?? 0) === 1;
        if (! $revCoaId) {
            if ($txType === 'CREDIT') {
                // USALI Contra-Revenue Allowances & Discounts
                $scopeHint = self::detectTaxScope($folio);
                $revCoaId  = $scopeHint === 'FNB'
                    ? self::resolveCoaId(['42099', '41019', '41010'])
                    : self::resolveCoaId(['41019', '41010']);
            } elseif ($txCode === 'ROOM_GROUP' || ($txCode === 'ROOM_CHARGE' && $isGroup)) {
                $revCoaId = self::resolveCoaId(['41012', '41010']);
            } elseif (in_array($txCode, ['ROOM_CHARGE', 'ROOM_TRANSIENT'], true)) {
                $revCoaId = self::resolveCoaId(['41011', '41010']);
            } elseif (in_array($txCode, ['EXTRA_BED', 'LATE_CHECKOUT'], true)) {
                $revCoaId = self::resolveCoaId(['41013', '41010']);
            } elseif (in_array($txCode, ['FNB', 'RESTAURANT', 'BAR', 'MINIBAR', 'ROOM_SERVICE'], true) || ($folio['ec_category'] ?? '') === 'fnb') {
                $revCoaId = self::resolveCoaId(['42011', '41020']);
            } elseif ($txCode === 'LAUNDRY' || ($folio['ec_category'] ?? '') === 'laundry') {
                $revCoaId = self::resolveCoaId(['43011', '41030']);
            } elseif ($txCode === 'SPA') {
                $revCoaId = self::resolveCoaId(['43012', '41030']);
            } else {
                $revCoaId = self::resolveCoaId(['43013', '41030']);
            }
        }

        // Persist resolved COA back to folio row for fast audit/reporting lookup
        if ($revCoaId && empty($folio['coa_id'])) {
            $db->table('pms_folios')->where('id', $folioId)->update(['coa_id' => $revCoaId]);
        }

        $postDate = $auditDate ?: self::getActiveBusinessDate();
        $now      = date('Y-m-d H:i:s');
        $userId   = (int) (session('pms_user_id') ?? ($folio['created_by'] ?? 0)) ?: null;
        $postedAt = ($status === self::STATUS_POSTED) ? $now : null;
        $postedBy = ($status === self::STATUS_POSTED) ? $userId : null;
        $refTag   = trim(($folio['booking_code'] ?? ('RES#' . $folio['reservation_id']))
            . (! empty($folio['room_number']) ? ' RM ' . $folio['room_number'] : ''));
        $descBase = trim((string) ($folio['description'] ?? $folio['tx_name'] ?? 'Folio Charge'));

        $model   = new self();
        $created = 0;

        if ($txType === 'CREDIT') {
            // Non-payment credit (Discount / Allowance / Rebate): DEBIT Revenue/Discount, CREDIT AR Guest Ledger
            $model->insert([
                'audit_date'     => $postDate,
                'coa_id'         => $revCoaId,
                'reference_id'   => $folioId,
                'reference_type' => 'FOLIO',
                'description'    => 'Allowance/Discount: ' . $descBase . ' (' . $refTag . ')',
                'debit'          => $total,
                'credit'         => 0,
                'status'         => $status,
                'posted_at'      => $postedAt,
                'posted_by'      => $postedBy,
                'created_at'     => $now,
                'created_by'     => $userId,
            ]);
            $model->insert([
                'audit_date'     => $postDate,
                'coa_id'         => $creditSideCoaId,
                'reference_id'   => $folioId,
                'reference_type' => 'FOLIO',
                'description'    => 'AR Guest Ledger Credit: ' . $refTag,
                'debit'          => 0,
                'credit'         => $total,
                'status'         => $status,
                'posted_at'      => $postedAt,
                'posted_by'      => $postedBy,
                'created_at'     => $now,
                'created_by'     => $userId,
            ]);

            return 2;
        }

        // Standard DEBIT charge: DEBIT Configured Debit COA (default 11020 AR Guest Ledger), CREDIT Revenue COA + CREDIT Service/Tax COA(s)
        $taxTotal = min($total, max(0.0, round((float) ($folio['tax_amount'] ?? 0), 2)));
        $netRev   = round($total - $taxTotal, 2);

        // 1. DEBIT: Configured Debit COA (from Transaction Type debit_coa_id, default 11020 AR Guest Ledger)
        $model->insert([
            'audit_date'     => $postDate,
            'coa_id'         => $debitSideCoaId,
            'reference_id'   => $folioId,
            'reference_type' => 'FOLIO',
            'description'    => 'AR Guest Ledger: ' . $refTag . ' — ' . $descBase,
            'debit'          => $total,
            'credit'         => 0,
            'status'         => $status,
            'posted_at'      => $postedAt,
            'posted_by'      => $postedBy,
            'created_at'     => $now,
            'created_by'     => $userId,
        ]);
        $created++;

        // 2. CREDIT: Revenue COA (net of tax & service)
        if ($netRev > 0) {
            $model->insert([
                'audit_date'     => $postDate,
                'coa_id'         => $revCoaId,
                'reference_id'   => $folioId,
                'reference_type' => 'FOLIO',
                'description'    => $descBase . ' (' . $refTag . ')',
                'debit'          => 0,
                'credit'         => $netRev,
                'status'         => $status,
                'posted_at'      => $postedAt,
                'posted_by'      => $postedBy,
                'created_at'     => $now,
                'created_by'     => $userId,
            ]);
            $created++;
        }

        // 3. CREDIT: Split Tax & Service Payable proportionally by active pms_tax_services rules & their COA
        if ($taxTotal > 0) {
            $scope = self::detectTaxScope($folio);
            $splits = self::splitTaxAndService($taxTotal, $netRev > 0 ? $netRev : $total, $scope);
            foreach ($splits as $sp) {
                if ($sp['amount'] <= 0 || empty($sp['coa_id'])) {
                    continue;
                }
                $model->insert([
                    'audit_date'     => $postDate,
                    'coa_id'         => (int) $sp['coa_id'],
                    'reference_id'   => $folioId,
                    'reference_type' => 'FOLIO',
                    'description'    => $sp['label'] . ': ' . $refTag,
                    'debit'          => 0,
                    'credit'         => round($sp['amount'], 2),
                    'status'         => $status,
                    'posted_at'      => $postedAt,
                    'posted_by'      => $postedBy,
                    'created_at'     => $now,
                    'created_by'     => $userId,
                ]);
                $created++;
            }
        }

        return $created;
    }

    /**
     * Automatically post balanced double-entry journals for a Cashier / Deposit Payment.
     * Defaults to STATUS_DRAFT (Jurnal Sementara) until Running Sistem / Night Audit finalizes.
     * Idempotent: will never duplicate if an active reference_type='PAYMENT' & reference_id=$paymentId exists.
     */
    public static function postForPayment(int $paymentId, ?string $auditDate = null, string $status = self::STATUS_DRAFT): int
    {
        if ($paymentId <= 0) {
            return 0;
        }

        $db     = \Config\Database::connect();
        $status = in_array($status, [self::STATUS_DRAFT, self::STATUS_POSTED], true) ? $status : self::STATUS_DRAFT;

        $exists = $db->table('pms_journal_entries')
            ->where('reference_type', 'PAYMENT')
            ->where('reference_id', $paymentId)
            ->where('status !=', self::STATUS_VOIDED)
            ->countAllResults();
        if ($exists > 0) {
            return 0;
        }

        $pay = $db->table('pms_payments p')
            ->select('p.*, pt.code AS pt_code, pt.name AS pt_name, pt.coa_id AS pt_coa_id, r.booking_code, r.status AS res_status')
            ->join('pms_payment_types pt', 'pt.id = p.payment_type_id', 'left')
            ->join('pms_reservations r', 'r.id = p.reservation_id', 'left')
            ->where('p.id', $paymentId)
            ->where('p.deleted_at', null)
            ->get()
            ->getRowArray();

        if (! $pay) {
            return 0;
        }

        $amt = round((float) ($pay['amount'] ?? 0), 2);
        if (abs($amt) < 0.01) {
            return 0;
        }

        // Strict USALI Accrual:
        // - If reservation is still Reserved (pre-Check-In deposit): Credit 21040 Advance Deposits / Unearned Revenue
        // - Once Checked-In / Checked-Out (In-House settlement): Credit 11020 AR - Guest Ledger
        $isPreCheckIn = strcasecmp((string) ($pay['res_status'] ?? ''), 'Reserved') === 0;
        $offsetCoaId  = $isPreCheckIn
            ? self::resolveCoaId(['21040', '11020', '11010'])
            : self::resolveCoaId(['11020', '11010']);
        $offsetLabel  = $isPreCheckIn ? 'Advance Deposit / Unearned' : 'AR Guest Ledger Settlement';

        $payCoaId = ! empty($pay['pt_coa_id']) ? (int) $pay['pt_coa_id'] : self::resolveCoaId(['11010', '11020']);
        if (! $offsetCoaId || ! $payCoaId) {
            return 0;
        }

        if (! empty($pay['folio_id'])) {
            $db->table('pms_folios')
                ->where('id', (int) $pay['folio_id'])
                ->where('coa_id', null)
                ->update(['coa_id' => $payCoaId]);
        }

        $postDate = $auditDate ?: self::getActiveBusinessDate();
        $now      = date('Y-m-d H:i:s');
        $userId   = (int) (session('pms_user_id') ?? ($pay['created_by'] ?? 0)) ?: null;
        $postedAt = ($status === self::STATUS_POSTED) ? $now : null;
        $postedBy = ($status === self::STATUS_POSTED) ? $userId : null;
        $refTag   = trim(($pay['booking_code'] ?? ('RES#' . $pay['reservation_id']))
            . (! empty($pay['ref_number']) ? ' [' . $pay['ref_number'] . ']' : ''));
        $ptName   = (string) ($pay['pt_name'] ?? 'Cashier Payment');

        $model  = new self();
        $absAmt = abs($amt);

        if ($amt > 0) {
            $model->insert([
                'audit_date'     => $postDate,
                'coa_id'         => $payCoaId,
                'reference_id'   => $paymentId,
                'reference_type' => 'PAYMENT',
                'description'    => ($isPreCheckIn ? 'Advance Deposit Received' : 'Payment Received') . ' (' . $ptName . '): ' . $refTag,
                'debit'          => $absAmt,
                'credit'         => 0,
                'status'         => $status,
                'posted_at'      => $postedAt,
                'posted_by'      => $postedBy,
                'created_at'     => $now,
                'created_by'     => $userId,
            ]);
            $model->insert([
                'audit_date'     => $postDate,
                'coa_id'         => $offsetCoaId,
                'reference_id'   => $paymentId,
                'reference_type' => 'PAYMENT',
                'description'    => $offsetLabel . ' (' . $ptName . '): ' . $refTag,
                'debit'          => 0,
                'credit'         => $absAmt,
                'status'         => $status,
                'posted_at'      => $postedAt,
                'posted_by'      => $postedBy,
                'created_at'     => $now,
                'created_by'     => $userId,
            ]);
        } else {
            // Refund / Paid-Out
            $model->insert([
                'audit_date'     => $postDate,
                'coa_id'         => $offsetCoaId,
                'reference_id'   => $paymentId,
                'reference_type' => 'PAYMENT',
                'description'    => ($isPreCheckIn ? 'Advance Deposit Refund' : 'Refund / Paid-Out') . ' (' . $ptName . '): ' . $refTag,
                'debit'          => $absAmt,
                'credit'         => 0,
                'status'         => $status,
                'posted_at'      => $postedAt,
                'posted_by'      => $postedBy,
                'created_at'     => $now,
                'created_by'     => $userId,
            ]);
            $model->insert([
                'audit_date'     => $postDate,
                'coa_id'         => $payCoaId,
                'reference_id'   => $paymentId,
                'reference_type' => 'PAYMENT',
                'description'    => 'Refund Disbursement (' . $ptName . '): ' . $refTag,
                'debit'          => 0,
                'credit'         => $absAmt,
                'status'         => $status,
                'posted_at'      => $postedAt,
                'posted_by'      => $postedBy,
                'created_at'     => $now,
                'created_by'     => $userId,
            ]);
        }

        return 2;
    }

    /**
     * Reclassify any Advance Deposits held in 21040 (Unearned Revenue) into 11020 (AR - Guest Ledger)
     * when a reservation Checks In (or during Running Sistem / Night Audit sweep).
     * Fully idempotent: computes exact remaining un-reclassed 21040 balance for $reservationId.
     */
    public static function reclassAdvanceDepositsOnCheckIn(int $reservationId, ?string $auditDate = null, string $status = self::STATUS_DRAFT): int
    {
        if ($reservationId <= 0) {
            return 0;
        }

        $db       = \Config\Database::connect();
        $advCoaId = self::resolveCoaId(['21040']);
        $arCoaId  = self::resolveCoaId(['11020', '11010']);
        if (! $advCoaId || ! $arCoaId || $advCoaId === $arCoaId) {
            return 0;
        }

        $payIds = array_map('intval', array_column(
            $db->table('pms_payments')->select('id')->where('reservation_id', $reservationId)->get()->getResultArray(),
            'id'
        ));
        if (empty($payIds)) {
            return 0;
        }

        // Net balance currently sitting in 21040 from this reservation's payments
        $payAdvRow = $db->table('pms_journal_entries')
            ->select('COALESCE(SUM(credit - debit), 0) AS net_adv')
            ->where('coa_id', $advCoaId)
            ->where('status !=', self::STATUS_VOIDED)
            ->whereIn('reference_type', ['PAYMENT', 'PAYMENT_VOID'])
            ->whereIn('reference_id', $payIds)
            ->get()
            ->getRowArray();

        // Any prior reclass already done for this reservation
        $reclassRow = $db->table('pms_journal_entries')
            ->select('COALESCE(SUM(debit - credit), 0) AS already_reclassed')
            ->where('coa_id', $advCoaId)
            ->where('status !=', self::STATUS_VOIDED)
            ->whereIn('reference_type', ['DEPOSIT_RECLASS', 'DEPOSIT_RECLASS_VOID'])
            ->where('reference_id', $reservationId)
            ->get()
            ->getRowArray();

        $remaining = round((float) ($payAdvRow['net_adv'] ?? 0) - (float) ($reclassRow['already_reclassed'] ?? 0), 2);
        if ($remaining < 0.01) {
            return 0;
        }

        $res     = $db->table('pms_reservations')->select('booking_code')->where('id', $reservationId)->get()->getRowArray();
        $refTag  = $res['booking_code'] ?? ('RES#' . $reservationId);
        $postDt  = $auditDate ?: self::getActiveBusinessDate();
        $now     = date('Y-m-d H:i:s');
        $userId  = (int) (session('pms_user_id') ?? 0) ?: null;
        $status  = in_array($status, [self::STATUS_DRAFT, self::STATUS_POSTED], true) ? $status : self::STATUS_DRAFT;
        $postAt  = ($status === self::STATUS_POSTED) ? $now : null;
        $postBy  = ($status === self::STATUS_POSTED) ? $userId : null;
        $model   = new self();

        // DR 21040 Advance Deposits / Unearned Revenue
        $model->insert([
            'audit_date'     => $postDt,
            'coa_id'         => $advCoaId,
            'reference_id'   => $reservationId,
            'reference_type' => 'DEPOSIT_RECLASS',
            'description'    => 'Reclass Advance Deposit on Check-In: ' . $refTag,
            'debit'          => $remaining,
            'credit'         => 0,
            'status'         => $status,
            'posted_at'      => $postAt,
            'posted_by'      => $postBy,
            'created_at'     => $now,
            'created_by'     => $userId,
        ]);

        // CR 11020 AR - Guest Ledger
        $model->insert([
            'audit_date'     => $postDt,
            'coa_id'         => $arCoaId,
            'reference_id'   => $reservationId,
            'reference_type' => 'DEPOSIT_RECLASS',
            'description'    => 'Apply Advance Deposit to Guest Ledger: ' . $refTag,
            'debit'          => 0,
            'credit'         => $remaining,
            'status'         => $status,
            'posted_at'      => $postAt,
            'posted_by'      => $postBy,
            'created_at'     => $now,
            'created_by'     => $userId,
        ]);

        return 2;
    }

    /**
     * Sweep all Checked-In / Checked-Out reservations for any un-reclassed 21040 Advance Deposits.
     */
    public static function reclassAllCheckedInDeposits(?string $auditDate = null): int
    {
        $db       = \Config\Database::connect();
        $advCoaId = self::resolveCoaId(['21040']);
        if (! $advCoaId) {
            return 0;
        }

        $resRows = $db->table('pms_reservations r')
            ->distinct()
            ->select('r.id')
            ->join('pms_payments p', 'p.reservation_id = r.id AND p.deleted_at IS NULL', 'inner')
            ->join('pms_journal_entries j', "j.reference_type = 'PAYMENT' AND j.reference_id = p.id AND j.coa_id = " . $advCoaId . " AND j.status != 'VOIDED'", 'inner')
            ->where('r.deleted_at', null)
            ->whereIn('r.status', ['Checked-In', 'Checked-Out'])
            ->get()
            ->getResultArray();

        $created = 0;
        foreach ($resRows as $rr) {
            $created += self::reclassAdvanceDepositsOnCheckIn((int) $rr['id'], $auditDate);
        }

        return $created;
    }

    /**
     * Reverse or cancel journal entries linked to a voided Folio item (and any linked Payment).
     * - If entries are still DRAFT (Jurnal Sementara before Running Sistem): mark them VOIDED cleanly.
     * - If entries are already POSTED (after Running Sistem): keep originals immutable and post formal reversing entries (DRAFT).
     */
    public static function reverseForFolio(int $folioId, ?string $reason = null, ?string $auditDate = null): int
    {
        if ($folioId <= 0) {
            return 0;
        }

        $db       = \Config\Database::connect();
        $postDate = $auditDate ?: self::getActiveBusinessDate();
        $now      = date('Y-m-d H:i:s');
        $userId   = (int) (session('pms_user_id') ?? 0) ?: null;
        $model    = new self();
        $affected = 0;
        $prefix   = 'VOID' . ($reason ? ' (' . $reason . ')' : '') . ': ';

        // 1. Handle FOLIO entries
        $origEntries = $db->table('pms_journal_entries')
            ->where('reference_type', 'FOLIO')
            ->where('reference_id', $folioId)
            ->where('status !=', self::STATUS_VOIDED)
            ->get()
            ->getResultArray();

        $draftIds      = [];
        $postedEntries = [];
        foreach ($origEntries as $orig) {
            if (($orig['status'] ?? self::STATUS_DRAFT) === self::STATUS_DRAFT) {
                $draftIds[] = (int) $orig['id'];
            } else {
                $postedEntries[] = $orig;
            }
        }

        // Cancel DRAFT temporary journals directly
        if (! empty($draftIds)) {
            $db->table('pms_journal_entries')
                ->whereIn('id', $draftIds)
                ->update([
                    'status'     => self::STATUS_VOIDED,
                    'updated_at' => $now,
                    'updated_by' => $userId,
                ]);
            $affected += count($draftIds);
        }

        // For already-POSTED official journals, insert formal reversing entries (idempotent)
        if (! empty($postedEntries)) {
            $alreadyVoided = $db->table('pms_journal_entries')
                ->where('reference_type', 'FOLIO_VOID')
                ->where('reference_id', $folioId)
                ->where('status !=', self::STATUS_VOIDED)
                ->countAllResults();

            if ($alreadyVoided === 0) {
                foreach ($postedEntries as $orig) {
                    $model->insert([
                        'audit_date'     => $postDate,
                        'coa_id'         => (int) $orig['coa_id'],
                        'reference_id'   => $folioId,
                        'reference_type' => 'FOLIO_VOID',
                        'description'    => $prefix . ($orig['description'] ?? ''),
                        'debit'          => (float) ($orig['credit'] ?? 0),
                        'credit'         => (float) ($orig['debit'] ?? 0),
                        'status'         => self::STATUS_DRAFT,
                        'created_at'     => $now,
                        'created_by'     => $userId,
                    ]);
                    $affected++;
                }
            }
        }

        // 2. Handle linked PAYMENT journal entries
        $linkedPayments = $db->table('pms_payments')
            ->select('id')
            ->where('folio_id', $folioId)
            ->get()
            ->getResultArray();

        foreach ($linkedPayments as $lp) {
            $pid = (int) $lp['id'];
            $origPayEntries = $db->table('pms_journal_entries')
                ->where('reference_type', 'PAYMENT')
                ->where('reference_id', $pid)
                ->where('status !=', self::STATUS_VOIDED)
                ->get()
                ->getResultArray();

            $payDraftIds = [];
            $payPosted   = [];
            foreach ($origPayEntries as $orig) {
                if (($orig['status'] ?? self::STATUS_DRAFT) === self::STATUS_DRAFT) {
                    $payDraftIds[] = (int) $orig['id'];
                } else {
                    $payPosted[] = $orig;
                }
            }

            if (! empty($payDraftIds)) {
                $db->table('pms_journal_entries')
                    ->whereIn('id', $payDraftIds)
                    ->update([
                        'status'     => self::STATUS_VOIDED,
                        'updated_at' => $now,
                        'updated_by' => $userId,
                    ]);
                $affected += count($payDraftIds);
            }

            if (! empty($payPosted)) {
                $payVoided = $db->table('pms_journal_entries')
                    ->where('reference_type', 'PAYMENT_VOID')
                    ->where('reference_id', $pid)
                    ->where('status !=', self::STATUS_VOIDED)
                    ->countAllResults();
                if ($payVoided > 0) {
                    continue;
                }

                foreach ($payPosted as $orig) {
                    $model->insert([
                        'audit_date'     => $postDate,
                        'coa_id'         => (int) $orig['coa_id'],
                        'reference_id'   => $pid,
                        'reference_type' => 'PAYMENT_VOID',
                        'description'    => $prefix . ($orig['description'] ?? ''),
                        'debit'          => (float) ($orig['credit'] ?? 0),
                        'credit'         => (float) ($orig['debit'] ?? 0),
                        'status'         => self::STATUS_DRAFT,
                        'created_at'     => $now,
                        'created_by'     => $userId,
                    ]);
                    $affected++;
                }
            }
        }

        return $affected;
    }

    /**
     * Running Sistem / Night Audit Finalization:
     * Officially posts all DRAFT (Jurnal Sementara) entries up to $auditDate into POSTED GL
     * so revenue, liabilities, and settlements are formally recognized in General Ledger & DRR.
     */
    public static function finalizeDraftJournals(string $auditDate, ?int $userId = null): array
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        $summary = $db->table('pms_journal_entries')
            ->select('COUNT(*) AS cnt, COALESCE(SUM(debit), 0) AS tot_debit, COALESCE(SUM(credit), 0) AS tot_credit')
            ->where('status', self::STATUS_DRAFT)
            ->where('audit_date <=', $auditDate)
            ->get()
            ->getRowArray();

        $cnt = (int) ($summary['cnt'] ?? 0);
        if ($cnt > 0) {
            $db->table('pms_journal_entries')
                ->where('status', self::STATUS_DRAFT)
                ->where('audit_date <=', $auditDate)
                ->update([
                    'status'     => self::STATUS_POSTED,
                    'posted_at'  => $now,
                    'posted_by'  => $userId,
                    'updated_at' => $now,
                    'updated_by' => $userId,
                ]);
        }

        return [
            'posted_count' => $cnt,
            'total_debit'  => round((float) ($summary['tot_debit'] ?? 0), 2),
            'total_credit' => round((float) ($summary['tot_credit'] ?? 0), 2),
        ];
    }

    /**
     * Sweep any active folios & payments missing journal entries (Night Audit safety net / backfill).
     */
    public static function backfillMissingJournals(?string $onlyDate = null): array
    {
        $db = \Config\Database::connect();

        $fQb = $db->table('pms_folios f')
            ->select('f.id, f.coa_id, f.created_at, tt.code AS tx_code')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->where('f.deleted_at', null)
            ->where('f.total_amount >', 0);
        if ($onlyDate !== null && $onlyDate !== '') {
            $fQb->where('DATE(f.created_at)', $onlyDate);
        }
        $folios = $fQb->orderBy('f.id', 'ASC')->get()->getResultArray();

        $folioJournals = 0;
        foreach ($folios as $f) {
            if (strtoupper((string) ($f['tx_code'] ?? '')) === 'PAYMENT') {
                continue;
            }
            $dt = $onlyDate ?: (! empty($f['created_at']) ? substr((string) $f['created_at'], 0, 10) : self::getActiveBusinessDate());
            $folioJournals += self::postForFolio((int) $f['id'], ! empty($f['coa_id']) ? (int) $f['coa_id'] : null, $dt);
        }

        $pQb = $db->table('pms_payments p')
            ->select('p.id, p.payment_date, p.created_at')
            ->where('p.deleted_at', null);
        if ($onlyDate !== null && $onlyDate !== '') {
            $pQb->where('DATE(p.payment_date)', $onlyDate);
        }
        $payments = $pQb->orderBy('p.id', 'ASC')->get()->getResultArray();

        $paymentJournals = 0;
        foreach ($payments as $p) {
            $rawDt = ! empty($p['payment_date']) ? (string) $p['payment_date'] : (string) ($p['created_at'] ?? '');
            $dt    = $onlyDate ?: ($rawDt !== '' ? substr($rawDt, 0, 10) : self::getActiveBusinessDate());
            $paymentJournals += self::postForPayment((int) $p['id'], $dt);
        }

        return [
            'folio_journals'   => $folioJournals,
            'payment_journals' => $paymentJournals,
            'total_journals'   => $folioJournals + $paymentJournals,
        ];
    }

    private static function detectTaxScope(array $folio): string
    {
        if (! empty($folio['ec_category'])) {
            return TaxServiceModel::mapCategoryToScope((string) $folio['ec_category']);
        }
        $code = strtoupper((string) ($folio['tx_code'] ?? ''));
        if (in_array($code, ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP', 'EXTRA_BED', 'LATE_CHECKOUT'], true)) {
            return 'ROOM';
        }
        if (in_array($code, ['FNB', 'RESTAURANT', 'BAR', 'MINIBAR', 'ROOM_SERVICE'], true)) {
            return 'FNB';
        }
        if ($code === 'LAUNDRY') {
            return 'LAUNDRY';
        }

        return 'OTHER';
    }

    /**
     * Split total tax+service amount across active pms_tax_services rules & their COA accounts.
     * Guarantees sum of splits === $taxTotal exactly.
     */
    private static function splitTaxAndService(float $taxTotal, float $baseAmount, string $scope): array
    {
        $db    = \Config\Database::connect();
        $rules = $db->table('pms_tax_services')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->whereIn('applies_to', ['ALL', $scope])
            ->orderBy('is_compound', 'ASC')
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();

        $simItems = [];
        $running  = $baseAmount;
        $simSum   = 0.0;

        foreach ($rules as $rule) {
            $basis = ! empty($rule['is_compound']) ? $running : $baseAmount;
            $amt   = ($rule['calculation_type'] ?? 'PERCENTAGE') === 'FIXED'
                ? (float) ($rule['rate'] ?? 0)
                : round($basis * ((float) ($rule['rate'] ?? 0) / 100), 4);
            if ($amt <= 0) {
                continue;
            }
            $running += $amt;
            $simSum  += $amt;

            $cat   = strtoupper((string) ($rule['category'] ?? 'TAX'));
            $coaId = ! empty($rule['coa_id']) ? (int) $rule['coa_id'] : null;

            // Smart departmental Tax & Service COA routing:
            // When an ALL-scope rule defaults to Room Tax (21010) / Room Service (21020),
            // automatically route F&B transactions to FB Tax (21011) / FB Service Charge (21021).
            if ($scope === 'FNB') {
                if ($cat === 'SERVICE') {
                    $coaId = self::resolveCoaId(['21021', '21020', '21010']) ?: $coaId;
                } else {
                    $coaId = self::resolveCoaId(['21011', '21010']) ?: $coaId;
                }
            } elseif (! $coaId) {
                if ($cat === 'SERVICE') {
                    $coaId = self::resolveCoaId(['21020', '21010']);
                } else {
                    $coaId = self::resolveCoaId(['21010']);
                }
            }

            $simItems[] = [
                'label'  => (string) ($rule['name'] ?? ($cat === 'SERVICE' ? 'Service Charge' : 'Tax')),
                'coa_id' => $coaId,
                'weight' => $amt,
            ];
        }

        if (empty($simItems) || $simSum <= 0) {
            $fallbackCoa = $scope === 'FNB'
                ? self::resolveCoaId(['21011', '21010'])
                : self::resolveCoaId(['21010']);

            return [[
                'label'  => 'Tax & Service Payable',
                'coa_id' => $fallbackCoa,
                'amount' => round($taxTotal, 2),
            ]];
        }

        // Normalize proportionally so sum of splits === $taxTotal to the exact cent
        $out       = [];
        $remaining = round($taxTotal, 2);
        $count     = count($simItems);
        foreach ($simItems as $idx => $si) {
            if ($idx === $count - 1) {
                $alloc = round($remaining, 2);
            } else {
                $alloc     = round($taxTotal * ($si['weight'] / $simSum), 2);
                $alloc     = min($remaining, max(0.0, $alloc));
                $remaining = round($remaining - $alloc, 2);
            }
            $out[] = [
                'label'  => $si['label'],
                'coa_id' => $si['coa_id'],
                'amount' => $alloc,
            ];
        }

        return $out;
    }
}
