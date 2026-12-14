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
     * Defaults to STATUS_DRAFT (Jurnal Sementara) as a single Room Revenue line until Running Sistem / Night Audit
     * finalizes revenue via finalizeDraftJournals() — at which point Room Charges with Multi-Package / Rate Plan
     * Breakdowns are split into departmental Revenue COAs (inclusive split, never additive).
     * Idempotent: will never duplicate if an active (non-VOIDED) reference_type='FOLIO' & reference_id=$folioId exists.
     */
    public static function postForFolio(int $folioId, ?int $overrideCoaId = null, ?string $auditDate = null, string $status = self::STATUS_DRAFT, ?int $ratePlanId = null, ?int $roomRateId = null): int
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
                ec.is_taxable AS ec_is_taxable, ec.is_serviceable AS ec_is_serviceable,
                rr.is_taxable AS rr_is_taxable, rr.is_serviceable AS rr_is_serviceable,
                r.booking_code, r.is_group,
                rm.room_number')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->join('pms_extra_charges ec', 'ec.id = f.extra_charge_id', 'left')
            ->join('pms_room_rates rr', 'rr.id = f.room_rate_id', 'left')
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

        // Payment & Refund rows are journalized by postForPayment()
        if (in_array($txCode, ['PAYMENT', 'REFUND', 'PAID_OUT'], true) || $total <= 0) {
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
        //    - While STATUS_DRAFT (Jurnal Sementara during the day): always record 1 unsplit Room Revenue line.
        //    - Package Breakdown split only runs during Night Audit Running (finalizeDraftJournals) or direct STATUS_POSTED.
        if ($netRev > 0) {
            $isRoomChargeTx = in_array($txCode, ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP'], true);
            $breakdowns     = ($status === self::STATUS_POSTED && $isRoomChargeTx)
                ? self::resolveBreakdownsForFolio($folio, $roomRateId, $ratePlanId)
                : [];

            if (! empty($breakdowns)) {
                $folioQty        = max(1, (int) ($folio['qty'] ?? 1));
                $remainingNetRev = $netRev;

                foreach ($breakdowns as $br) {
                    if ($remainingNetRev <= 0) {
                        break;
                    }
                    $rawAmt = (float) ($br['amount'] ?? 0);
                    $pkgQty = max(1, (int) ($br['qty'] ?? 1));
                    if ($rawAmt <= 0) {
                        continue;
                    }
                    $alloc = ! empty($br['is_percentage'])
                        ? round($netRev * (($rawAmt * $pkgQty) / 100), 2)
                        : round($rawAmt * $pkgQty * $folioQty, 2);

                    $alloc = min($remainingNetRev, max(0.0, $alloc));
                    if ($alloc <= 0) {
                        continue;
                    }

                    $bCoaId   = self::resolveBreakdownCoaId($br, $revCoaId);
                    $baseName = trim((string) ($br['pkg_name'] ?? $br['tx_name'] ?? $br['pkg_code'] ?? $br['tx_code'] ?? 'Package Component'));
                    $bLabel   = $pkgQty > 1 ? ($pkgQty . 'x ' . $baseName) : $baseName;

                    $model->insert([
                        'audit_date'     => $postDate,
                        'coa_id'         => $bCoaId,
                        'reference_id'   => $folioId,
                        'reference_type' => 'FOLIO',
                        'description'    => 'Breakdown [' . $bLabel . ']: ' . $descBase . ' (' . $refTag . ')',
                        'debit'          => 0,
                        'credit'         => $alloc,
                        'status'         => $status,
                        'posted_at'      => $postedAt,
                        'posted_by'      => $postedBy,
                        'created_at'     => $now,
                        'created_by'     => $userId,
                    ]);
                    $created++;
                    $remainingNetRev = round($remainingNetRev - $alloc, 2);
                }

                // Remainder after package breakdown allocations goes to Room Revenue COA
                if ($remainingNetRev > 0) {
                    $model->insert([
                        'audit_date'     => $postDate,
                        'coa_id'         => $revCoaId,
                        'reference_id'   => $folioId,
                        'reference_type' => 'FOLIO',
                        'description'    => $descBase . ' — Room Net (' . $refTag . ')',
                        'debit'          => 0,
                        'credit'         => $remainingNetRev,
                        'status'         => $status,
                        'posted_at'      => $postedAt,
                        'posted_by'      => $postedBy,
                        'created_at'     => $now,
                        'created_by'     => $userId,
                    ]);
                    $created++;
                }
            } else {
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
        }

        // 3. CREDIT: Split Tax & Service Payable proportionally by active pms_tax_services rules & their COA
        if ($taxTotal > 0) {
            $scope  = self::detectTaxScope($folio);
            $flags  = self::resolveFolioTaxServiceFlags($folio);
            $splits = self::splitTaxAndService($taxTotal, $netRev > 0 ? $netRev : $total, $scope, $flags['apply_tax'], $flags['apply_service']);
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
     * 1. Extracts Tax & Service Payable (21010/21020/21011/21021) out of Nett (Inclusive) DRAFT journals
     *    when General Include Tax & Service (Nett), item Nett, or inclusive tax rules are active.
     * 2. Automatically splits DRAFT Room Charge journals that have Room Rate Multi-Package Breakdowns
     *    (or Rate Plan Breakdowns) into departmental USALI Revenue COAs + remaining Room Net Revenue.
     * 3. Officially posts all DRAFT (Jurnal Sementara) entries up to $auditDate into POSTED GL
     *    so revenue, liabilities, and settlements are formally recognized in General Ledger & DRR.
     */
    public static function finalizeDraftJournals(string $auditDate, ?int $userId = null): array
    {
        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');

        // Step 1: Split DRAFT Room Charge package breakdowns FIRST so Room & every Breakdown post
        //         (Breakfast, Lunch, Dinner, Coffee Break, Laundry, Spa, etc.) are separated into their own revenue rows.
        $splitCount = self::splitDraftPackageBreakdowns($auditDate, $userId);

        // Step 2: Extract Inclusive Tax & Service SEPARATELY for Room AND for each Breakdown post
        //         into each department's own Service Charge & Tax (PB1) COA (21020/21010 Room, 21021/21011 F&B, 21022/21013 OOD, 21023/21014 Misc).
        $taxExtractedCount = self::extractDraftInclusiveTaxAndService($auditDate, $userId);

        // Step 2.5: Trial Balance Guard — verify all DRAFT journals <= $auditDate are balanced before promoting to POSTED GL
        $balCheck = self::checkDraftBalance($auditDate);
        if (! $balCheck['balanced']) {
            return [
                'balanced'            => false,
                'posted_count'        => 0,
                'tax_extracted_count' => $taxExtractedCount,
                'split_count'         => $splitCount,
                'total_debit'         => $balCheck['total_debit'],
                'total_credit'        => $balCheck['total_credit'],
                'diff'                => $balCheck['diff'],
                'unbalanced_groups'   => $balCheck['unbalanced_groups'],
            ];
        }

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
            'balanced'            => true,
            'posted_count'        => $cnt,
            'tax_extracted_count' => $taxExtractedCount,
            'split_count'         => $splitCount,
            'total_debit'         => round((float) ($summary['tot_debit'] ?? 0), 2),
            'total_credit'        => round((float) ($summary['tot_credit'] ?? 0), 2),
            'diff'                => 0.0,
            'unbalanced_groups'   => [],
        ];
    }

    /**
     * Check whether all DRAFT journals up to $auditDate are balanced overall and per voucher reference.
     */
    public static function checkDraftBalance(string $auditDate): array
    {
        $db = \Config\Database::connect();

        $summary = $db->table('pms_journal_entries')
            ->select('COALESCE(SUM(debit), 0) AS tot_debit, COALESCE(SUM(credit), 0) AS tot_credit')
            ->where('status', self::STATUS_DRAFT)
            ->where('audit_date <=', $auditDate)
            ->get()
            ->getRowArray();

        $totDebit  = round((float) ($summary['tot_debit'] ?? 0), 2);
        $totCredit = round((float) ($summary['tot_credit'] ?? 0), 2);
        $diff      = round($totDebit - $totCredit, 2);

        $groups = $db->table('pms_journal_entries')
            ->select('reference_type, reference_id, COALESCE(SUM(debit), 0) AS sum_dr, COALESCE(SUM(credit), 0) AS sum_cr')
            ->where('status', self::STATUS_DRAFT)
            ->where('audit_date <=', $auditDate)
            ->groupBy('reference_type, reference_id')
            ->having('ABS(COALESCE(SUM(debit), 0) - COALESCE(SUM(credit), 0)) >', 0.01)
            ->get()
            ->getResultArray();

        $unbalanced = [];
        foreach ($groups as $g) {
            $dr = round((float) ($g['sum_dr'] ?? 0), 2);
            $cr = round((float) ($g['sum_cr'] ?? 0), 2);
            $unbalanced[] = [
                'reference_type' => (string) ($g['reference_type'] ?? 'MANUAL'),
                'reference_id'   => (int) ($g['reference_id'] ?? 0),
                'debit'          => $dr,
                'credit'         => $cr,
                'diff'           => round($dr - $cr, 2),
            ];
        }

        $isBalanced = (abs($diff) <= 0.01) && empty($unbalanced);

        return [
            'balanced'          => $isBalanced,
            'total_debit'       => $totDebit,
            'total_credit'      => $totCredit,
            'diff'              => $diff,
            'unbalanced_groups' => $unbalanced,
        ];
    }

    /**
     * Count active folios and payments that do not yet have an active (non-VOIDED) journal entry.
     */
    public static function countMissingJournals(): array
    {
        $db = \Config\Database::connect();

        $missingFolios = $db->table('pms_folios f')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->where('f.deleted_at', null)
            ->where('f.total_amount >', 0)
            ->where("(tt.code IS NULL OR UPPER(tt.code) != 'PAYMENT')", null, false)
            ->where("NOT EXISTS (SELECT 1 FROM pms_journal_entries j WHERE j.reference_type = 'FOLIO' AND j.reference_id = f.id AND j.status != 'VOIDED')", null, false)
            ->countAllResults();

        $missingPayments = $db->table('pms_payments p')
            ->where('p.deleted_at', null)
            ->where('p.amount >', 0)
            ->where("NOT EXISTS (SELECT 1 FROM pms_journal_entries j WHERE j.reference_type = 'PAYMENT' AND j.reference_id = p.id AND j.status != 'VOIDED')", null, false)
            ->countAllResults();

        return [
            'missing_folios'   => (int) $missingFolios,
            'missing_payments' => (int) $missingPayments,
            'total'            => (int) $missingFolios + (int) $missingPayments,
        ];
    }

    /**
     * Night Audit Inclusive Tax & Service Extraction:
     * When General Include Tax & Service (Nett) is enabled (or item/rate/tax rule is Inclusive),
     * Guest Folio stays Nett (tax_amount = 0), while at Night Audit Running this back-calculates
     * DPP Net Revenue + Service Charge Payable + Tax (PB1) Payable so liabilities are properly posted.
     * Skips non-taxable items, CREDIT/PAYMENT rows, and any folio that already has tax posted.
     * Idempotent: skips any folio that already has a DRAFT LIABILITY credit journal line.
     */
    public static function extractDraftInclusiveTaxAndService(string $auditDate, ?int $userId = null): int
    {
        $db       = \Config\Database::connect();
        $now      = date('Y-m-d H:i:s');
        $model    = new self();
        $taxModel = new TaxServiceModel();

        $globalNett = $taxModel->isGlobalTaxInclusive();

        $draftFolioIds = $db->table('pms_journal_entries')
            ->select('DISTINCT reference_id', false)
            ->where('status', self::STATUS_DRAFT)
            ->where('reference_type', 'FOLIO')
            ->where('audit_date <=', $auditDate)
            ->get()
            ->getResultArray();

        if (empty($draftFolioIds)) {
            return 0;
        }

        $extractedFolios = 0;

        foreach ($draftFolioIds as $row) {
            $folioId = (int) ($row['reference_id'] ?? 0);
            if ($folioId <= 0) {
                continue;
            }

            $folio = $db->table('pms_folios f')
                ->select('f.*, tt.code AS tx_code, tt.name AS tx_name, tt.type AS tx_type,
                    ec.category AS ec_category, ec.is_taxable AS ec_is_taxable, ec.is_serviceable AS ec_is_serviceable, ec.is_tax_inclusive AS ec_is_tax_inclusive,
                    rr.is_taxable AS rr_is_taxable, rr.is_serviceable AS rr_is_serviceable, rr.is_tax_inclusive AS rr_is_tax_inclusive,
                    r.booking_code, r.branch_id,
                    rm.room_number')
                ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
                ->join('pms_extra_charges ec', 'ec.id = f.extra_charge_id', 'left')
                ->join('pms_room_rates rr', 'rr.id = f.room_rate_id', 'left')
                ->join('pms_reservations r', 'r.id = f.reservation_id', 'left')
                ->join('pms_rooms rm', 'rm.id = f.room_id', 'left')
                ->where('f.id', $folioId)
                ->where('f.deleted_at', null)
                ->get()
                ->getRowArray();

            if (! $folio) {
                continue;
            }

            $txCode = strtoupper((string) ($folio['tx_code'] ?? ''));
            $txType = strtoupper((string) ($folio['tx_type'] ?? 'DEBIT'));

            // Skip payments, credits/discounts, or folios that already had exclusive tax posted
            if ($txCode === 'PAYMENT' || $txType === 'CREDIT') {
                continue;
            }
            if ((float) ($folio['tax_amount'] ?? 0) > 0.0) {
                continue;
            }

            $folioFlags = self::resolveFolioTaxServiceFlags($folio);
            // For non-room (single-item) folios where BOTH Tax and Service are disabled, skip completely
            if (! empty($folio['extra_charge_id']) && ! $folioFlags['apply_tax'] && ! $folioFlags['apply_service']) {
                continue;
            }

            // Idempotency guard: skip if a Tax/Service Liability credit entry already exists for this folio
            $hasTaxLine = $db->table('pms_journal_entries j')
                ->join('pms_coa c', 'c.id = j.coa_id', 'left')
                ->where('j.reference_type', 'FOLIO')
                ->where('j.reference_id', $folioId)
                ->where('j.status', self::STATUS_DRAFT)
                ->where('j.credit >', 0)
                ->where('c.category', 'LIABILITY')
                ->countAllResults();
            if ($hasTaxLine > 0) {
                continue;
            }

            // Find ALL DRAFT Revenue Credit journal rows for this folio (Room + each Breakdown post separately)
            $revEntries = $db->table('pms_journal_entries j')
                ->select('j.*, c.code AS coa_code, c.name AS coa_name')
                ->join('pms_coa c', 'c.id = j.coa_id', 'left')
                ->where('j.reference_type', 'FOLIO')
                ->where('j.reference_id', $folioId)
                ->where('j.status', self::STATUS_DRAFT)
                ->where('j.credit >', 0)
                ->where('c.category', 'REVENUE')
                ->orderBy('j.id', 'ASC')
                ->get()
                ->getResultArray();

            if (empty($revEntries)) {
                continue;
            }

            $branchNett = ! empty($folio['branch_id'])
                ? $taxModel->isGlobalTaxInclusive((int) $folio['branch_id'])
                : $globalNett;
            $itemNett   = ! empty($folio['rr_is_tax_inclusive']) || ! empty($folio['ec_is_tax_inclusive']);
            $refTag     = trim(($folio['booking_code'] ?? ('RES#' . $folio['reservation_id']))
                . (! empty($folio['room_number']) ? ' RM ' . $folio['room_number'] : ''));
            $hasMulti   = count($revEntries) > 1;
            $folioHadExtract = false;

            // Map Package Breakdown tax/service flags by label so Night Audit honors per-breakdown settings
            $breakdownTaxMap = [];
            if ($hasMulti) {
                $brRules = self::resolveBreakdownsForFolio(
                    $folio,
                    ! empty($folio['room_rate_id']) ? (int) $folio['room_rate_id'] : null,
                    ! empty($folio['rate_plan_id']) ? (int) $folio['rate_plan_id'] : null
                );
                foreach ($brRules as $brRule) {
                    $pQty  = max(1, (int) ($brRule['qty'] ?? 1));
                    $bName = trim((string) ($brRule['pkg_name'] ?? $brRule['tx_name'] ?? $brRule['pkg_code'] ?? $brRule['tx_code'] ?? 'Package Component'));
                    $bLbl  = $pQty > 1 ? ($pQty . 'x ' . $bName) : $bName;
                    $pbTax = array_key_exists('pb_is_taxable', $brRule) && $brRule['pb_is_taxable'] !== null ? ((int) $brRule['pb_is_taxable'] === 1) : true;
                    $pbSvc = array_key_exists('pb_is_serviceable', $brRule) && $brRule['pb_is_serviceable'] !== null ? ((int) $brRule['pb_is_serviceable'] === 1) : $pbTax;
                    $breakdownTaxMap[$bLbl] = [
                        'is_taxable'       => $pbTax,
                        'is_serviceable'   => $pbSvc,
                        'is_tax_inclusive' => ! empty($brRule['pb_is_tax_inclusive']),
                    ];
                }
            }

            foreach ($revEntries as $revEntry) {
                $grossRev = round((float) ($revEntry['credit'] ?? 0), 2);
                if ($grossRev <= 0) {
                    continue;
                }

                // Extract readable post label so each SC & PB1 line clearly identifies its own post ([Room], [2x Breakfast], etc.)
                $postTag         = '';
                $lineApplyTax    = $folioFlags['apply_tax'];
                $lineApplySvc    = $folioFlags['apply_service'];
                $lineInclusive   = false;
                if (preg_match('/^Breakdown \[([^\]]+)\]/', (string) ($revEntry['description'] ?? ''), $m)) {
                    $postTag = trim($m[1]);
                    if (isset($breakdownTaxMap[$postTag])) {
                        $lineApplyTax  = (bool) $breakdownTaxMap[$postTag]['is_taxable'];
                        $lineApplySvc  = (bool) $breakdownTaxMap[$postTag]['is_serviceable'];
                        $lineInclusive = (bool) $breakdownTaxMap[$postTag]['is_tax_inclusive'];
                    }
                } elseif ($hasMulti && str_starts_with((string) ($revEntry['coa_code'] ?? ''), '41')) {
                    $postTag = 'Room';
                } elseif ($hasMulti && ! empty($revEntry['coa_name'])) {
                    $postTag = trim((string) $revEntry['coa_name']);
                }

                if (! $lineApplyTax && ! $lineApplySvc) {
                    continue;
                }

                $coaCode   = (string) ($revEntry['coa_code'] ?? '');
                $lineScope = self::detectTaxScopeByCoaCode($coaCode, $folio);
                $extract   = $taxModel->extractInclusiveTax($grossRev, $lineScope, $lineApplyTax, $lineApplySvc);
                $shouldExtract = $branchNett || $itemNett || $lineInclusive || ! empty($extract['has_inclusive_rule']);

                if (! $shouldExtract || (float) ($extract['total_tax'] ?? 0) <= 0) {
                    continue;
                }

                $dppBase    = (float) $extract['dpp_base'];
                $taxTotal   = (float) $extract['total_tax'];
                $entryDate  = (string) ($revEntry['audit_date'] ?: $auditDate);
                $postSuffix = $postTag !== '' ? (' [' . $postTag . ']') : '';

                $splits       = self::splitTaxAndService($taxTotal, $dppBase > 0 ? $dppBase : $grossRev, $lineScope, $lineApplyTax, $lineApplySvc);
                $allocatedTax = 0.0;

                foreach ($splits as $sp) {
                    $spAmt = round((float) ($sp['amount'] ?? 0), 2);
                    if ($spAmt <= 0 || empty($sp['coa_id'])) {
                        continue;
                    }
                    $model->insert([
                        'audit_date'     => $entryDate,
                        'coa_id'         => (int) $sp['coa_id'],
                        'reference_id'   => $folioId,
                        'reference_type' => 'FOLIO',
                        'description'    => $sp['label'] . $postSuffix . ' (Nett Extract): ' . $refTag,
                        'debit'          => 0,
                        'credit'         => $spAmt,
                        'status'         => self::STATUS_DRAFT,
                        'created_at'     => $now,
                        'created_by'     => $userId ?: ($revEntry['created_by'] ?? null),
                    ]);
                    $allocatedTax = round($allocatedTax + $spAmt, 2);
                }

                if ($allocatedTax > 0) {
                    $newRevCredit = max(0.0, round($grossRev - $allocatedTax, 2));
                    $db->table('pms_journal_entries')
                        ->where('id', (int) $revEntry['id'])
                        ->update([
                            'credit'     => $newRevCredit,
                            'updated_at' => $now,
                            'updated_by' => $userId,
                        ]);
                    $folioHadExtract = true;
                }
            }

            if ($folioHadExtract) {
                $extractedFolios++;
            }
        }

        return $extractedFolios;
    }

    /**
     * Split DRAFT Room Charge temporary journals (<= $auditDate) according to Room Rate Multi-Package
     * Breakdowns (priority 1) or Rate Plan Breakdowns (priority 2) right before Night Audit posts them.
     * Idempotent: skips any folio whose DRAFT journal already contains 'Breakdown [' rows.
     */
    public static function splitDraftPackageBreakdowns(string $auditDate, ?int $userId = null): int
    {
        $db    = \Config\Database::connect();
        $now   = date('Y-m-d H:i:s');
        $model = new self();

        // Collect all DRAFT FOLIO revenue credit lines up to $auditDate
        $draftFolioIds = $db->table('pms_journal_entries')
            ->select('DISTINCT reference_id', false)
            ->where('status', self::STATUS_DRAFT)
            ->where('reference_type', 'FOLIO')
            ->where('audit_date <=', $auditDate)
            ->get()
            ->getResultArray();

        if (empty($draftFolioIds)) {
            return 0;
        }

        $splitFolios = 0;

        foreach ($draftFolioIds as $row) {
            $folioId = (int) ($row['reference_id'] ?? 0);
            if ($folioId <= 0) {
                continue;
            }

            // Idempotency guard: skip if already split
            $alreadySplit = $db->table('pms_journal_entries')
                ->where('reference_type', 'FOLIO')
                ->where('reference_id', $folioId)
                ->where('status', self::STATUS_DRAFT)
                ->like('description', 'Breakdown [', 'after')
                ->countAllResults();
            if ($alreadySplit > 0) {
                continue;
            }

            $folio = $db->table('pms_folios f')
                ->select('f.*, tt.code AS tx_code, tt.name AS tx_name,
                    rr.is_taxable AS rr_is_taxable, rr.is_serviceable AS rr_is_serviceable,
                    r.booking_code, rm.room_number')
                ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
                ->join('pms_room_rates rr', 'rr.id = f.room_rate_id', 'left')
                ->join('pms_reservations r', 'r.id = f.reservation_id', 'left')
                ->join('pms_rooms rm', 'rm.id = f.room_id', 'left')
                ->where('f.id', $folioId)
                ->where('f.deleted_at', null)
                ->get()
                ->getRowArray();

            if (! $folio) {
                continue;
            }

            $txCode = strtoupper((string) ($folio['tx_code'] ?? ''));
            if (! in_array($txCode, ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP'], true)) {
                continue;
            }

            $breakdowns = self::resolveBreakdownsForFolio(
                $folio,
                ! empty($folio['room_rate_id']) ? (int) $folio['room_rate_id'] : null,
                ! empty($folio['rate_plan_id']) ? (int) $folio['rate_plan_id'] : null
            );
            if (empty($breakdowns)) {
                continue;
            }

            // Find the single unsplit DRAFT Revenue Credit journal row for this folio
            $revEntry = $db->table('pms_journal_entries j')
                ->select('j.*, c.code AS coa_code')
                ->join('pms_coa c', 'c.id = j.coa_id', 'left')
                ->where('j.reference_type', 'FOLIO')
                ->where('j.reference_id', $folioId)
                ->where('j.status', self::STATUS_DRAFT)
                ->where('j.credit >', 0)
                ->where('c.category', 'REVENUE')
                ->orderBy('j.id', 'ASC')
                ->get()
                ->getRowArray();

            if (! $revEntry) {
                continue;
            }

            $netRev          = round((float) ($revEntry['credit'] ?? 0), 2);
            $revCoaId        = (int) ($revEntry['coa_id'] ?? 0);
            $revCoaCode      = (string) ($revEntry['coa_code'] ?? '41010');
            $entryDate       = (string) ($revEntry['audit_date'] ?: $auditDate);
            $folioQty        = max(1, (int) ($folio['qty'] ?? 1));
            $remainingNetRev = $netRev;

            $refTag   = trim(($folio['booking_code'] ?? ('RES#' . $folio['reservation_id']))
                . (! empty($folio['room_number']) ? ' RM ' . $folio['room_number'] : ''));
            $descBase = trim((string) ($folio['description'] ?? $folio['tx_name'] ?? 'Room Charge'));

            $insertedAny     = false;
            $splitComponents = [];

            foreach ($breakdowns as $br) {
                if ($remainingNetRev <= 0) {
                    break;
                }
                $rawAmt = (float) ($br['amount'] ?? 0);
                $pkgQty = max(1, (int) ($br['qty'] ?? 1));
                if ($rawAmt <= 0) {
                    continue;
                }
                $alloc = ! empty($br['is_percentage'])
                    ? round($netRev * (($rawAmt * $pkgQty) / 100), 2)
                    : round($rawAmt * $pkgQty * $folioQty, 2);

                $alloc = min($remainingNetRev, max(0.0, $alloc));
                if ($alloc <= 0) {
                    continue;
                }

                $bCoaId   = self::resolveBreakdownCoaId($br, $revCoaId);
                $bCoaRow  = $db->table('pms_coa')->select('code')->where('id', $bCoaId)->get()->getRowArray();
                $bCoaCode = (string) ($bCoaRow['code'] ?? '42011');
                $baseName = trim((string) ($br['pkg_name'] ?? $br['tx_name'] ?? $br['pkg_code'] ?? $br['tx_code'] ?? 'Package Component'));
                $bLabel   = $pkgQty > 1 ? ($pkgQty . 'x ' . $baseName) : $baseName;

                $model->insert([
                    'audit_date'     => $entryDate,
                    'coa_id'         => $bCoaId,
                    'reference_id'   => $folioId,
                    'reference_type' => 'FOLIO',
                    'description'    => 'Breakdown [' . $bLabel . ']: ' . $descBase . ' (' . $refTag . ')',
                    'debit'          => 0,
                    'credit'         => $alloc,
                    'status'         => self::STATUS_DRAFT,
                    'created_at'     => $now,
                    'created_by'     => $userId ?: ($revEntry['created_by'] ?? null),
                ]);

                $pbTax = array_key_exists('pb_is_taxable', $br) && $br['pb_is_taxable'] !== null ? ((int) $br['pb_is_taxable'] === 1) : true;
                $pbSvc = array_key_exists('pb_is_serviceable', $br) && $br['pb_is_serviceable'] !== null ? ((int) $br['pb_is_serviceable'] === 1) : $pbTax;
                $splitComponents[] = [
                    'label'          => $bLabel,
                    'coa_code'       => $bCoaCode,
                    'amount'         => $alloc,
                    'is_taxable'     => $pbTax,
                    'is_serviceable' => $pbSvc,
                ];

                $remainingNetRev = round($remainingNetRev - $alloc, 2);
                $insertedAny     = true;
            }

            if ($insertedAny) {
                $roomFlags = self::resolveFolioTaxServiceFlags($folio);
                if ($remainingNetRev > 0) {
                    $db->table('pms_journal_entries')
                        ->where('id', (int) $revEntry['id'])
                        ->update([
                            'credit'      => $remainingNetRev,
                            'description' => $descBase . ' — Room Net (' . $refTag . ')',
                            'updated_at'  => $now,
                            'updated_by'  => $userId,
                        ]);
                    array_unshift($splitComponents, [
                        'label'          => 'Room',
                        'coa_code'       => $revCoaCode,
                        'amount'         => $remainingNetRev,
                        'is_taxable'     => $roomFlags['apply_tax'],
                        'is_serviceable' => $roomFlags['apply_service'],
                    ]);
                } else {
                    $db->table('pms_journal_entries')
                        ->where('id', (int) $revEntry['id'])
                        ->delete();
                }

                // For Exclude-Tax (++) room packages that already have DRAFT Tax/Service liability rows,
                // reallocate those liability rows proportionally across Room + each Breakdown's departmental Tax & Service COA!
                if ((float) ($folio['tax_amount'] ?? 0) > 0 && $netRev > 0 && ! empty($splitComponents)) {
                    $existingLiab = $db->table('pms_journal_entries j')
                        ->select('j.id, j.credit')
                        ->join('pms_coa c', 'c.id = j.coa_id', 'left')
                        ->where('j.reference_type', 'FOLIO')
                        ->where('j.reference_id', $folioId)
                        ->where('j.status', self::STATUS_DRAFT)
                        ->where('j.credit >', 0)
                        ->where('c.category', 'LIABILITY')
                        ->get()
                        ->getResultArray();

                    $totalExclTax = 0.0;
                    $liabIds      = [];
                    foreach ($existingLiab as $el) {
                        $totalExclTax = round($totalExclTax + (float) $el['credit'], 2);
                        $liabIds[]    = (int) $el['id'];
                    }

                    if ($totalExclTax > 0 && ! empty($liabIds)) {
                        $db->table('pms_journal_entries')->whereIn('id', $liabIds)->delete();

                        $taxModel     = new TaxServiceModel();
                        $weighted     = [];
                        $totalWeight  = 0.0;
                        foreach ($splitComponents as $comp) {
                            $cTax = (bool) ($comp['is_taxable'] ?? true);
                            $cSvc = (bool) ($comp['is_serviceable'] ?? $cTax);
                            if (! $cTax && ! $cSvc) {
                                continue;
                            }
                            $cScope = self::detectTaxScopeByCoaCode($comp['coa_code'], $folio);
                            $simC   = $taxModel->simulateAmount((float) $comp['amount'], $cScope, true, $cTax, $cSvc);
                            $w      = round((float) ($simC['total_added'] ?? 0.0), 4);
                            if ($w <= 0) {
                                continue;
                            }
                            $comp['scope']  = $cScope;
                            $comp['weight'] = $w;
                            $weighted[]     = $comp;
                            $totalWeight   += $w;
                        }
                        if (empty($weighted) || $totalWeight <= 0) {
                            foreach ($splitComponents as $comp) {
                                $comp['scope']  = self::detectTaxScopeByCoaCode($comp['coa_code'], $folio);
                                $comp['weight'] = (float) $comp['amount'];
                                $weighted[]     = $comp;
                                $totalWeight   += (float) $comp['amount'];
                            }
                        }

                        $remTax    = $totalExclTax;
                        $compCount = count($weighted);
                        foreach ($weighted as $cIdx => $comp) {
                            $compTax = ($cIdx === $compCount - 1)
                                ? round($remTax, 2)
                                : round($totalExclTax * ($comp['weight'] / $totalWeight), 2);
                            $compTax = min($remTax, max(0.0, $compTax));
                            $remTax  = round($remTax - $compTax, 2);
                            if ($compTax <= 0) {
                                continue;
                            }

                            $cTax      = (bool) ($comp['is_taxable'] ?? true);
                            $cSvc      = (bool) ($comp['is_serviceable'] ?? $cTax);
                            $taxSplits = self::splitTaxAndService($compTax, $comp['amount'], $comp['scope'], $cTax, $cSvc);
                            foreach ($taxSplits as $sp) {
                                $spAmt = round((float) ($sp['amount'] ?? 0), 2);
                                if ($spAmt <= 0 || empty($sp['coa_id'])) {
                                    continue;
                                }
                                $model->insert([
                                    'audit_date'     => $entryDate,
                                    'coa_id'         => (int) $sp['coa_id'],
                                    'reference_id'   => $folioId,
                                    'reference_type' => 'FOLIO',
                                    'description'    => $sp['label'] . ' [' . $comp['label'] . ']: ' . $refTag,
                                    'debit'          => 0,
                                    'credit'         => $spAmt,
                                    'status'         => self::STATUS_DRAFT,
                                    'created_at'     => $now,
                                    'created_by'     => $userId ?: ($revEntry['created_by'] ?? null),
                                ]);
                            }
                        }
                    }
                }

                $splitFolios++;
            }
        }

        return $splitFolios;
    }

    /**
     * Sweep any active folios & payments missing journal entries (Night Audit safety net / backfill).
     * When $includeAllMissing is true (used by Night Audit), sweeps ALL unjournalized active folios & payments
     * regardless of server calendar date vs business_date, stamping them with $onlyDate (active business_date).
     */
    public static function backfillMissingJournals(?string $onlyDate = null, bool $includeAllMissing = false): array
    {
        $db = \Config\Database::connect();

        $fQb = $db->table('pms_folios f')
            ->select('f.id, f.coa_id, f.rate_plan_id, f.room_rate_id, f.created_at, tt.code AS tx_code')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->where('f.deleted_at', null)
            ->where('f.total_amount >', 0)
            ->where("NOT EXISTS (SELECT 1 FROM pms_journal_entries j WHERE j.reference_type = 'FOLIO' AND j.reference_id = f.id AND j.status != 'VOIDED')", null, false);
        if (! $includeAllMissing && $onlyDate !== null && $onlyDate !== '') {
            $fQb->where('DATE(f.created_at)', $onlyDate);
        }
        $folios = $fQb->orderBy('f.id', 'ASC')->get()->getResultArray();

        $folioJournals = 0;
        foreach ($folios as $f) {
            if (strtoupper((string) ($f['tx_code'] ?? '')) === 'PAYMENT') {
                continue;
            }
            $dt   = ($onlyDate !== null && $onlyDate !== '') ? $onlyDate : (! empty($f['created_at']) ? substr((string) $f['created_at'], 0, 10) : self::getActiveBusinessDate());
            $rpId = ! empty($f['rate_plan_id']) ? (int) $f['rate_plan_id'] : null;
            $rrId = ! empty($f['room_rate_id']) ? (int) $f['room_rate_id'] : null;
            $folioJournals += self::postForFolio((int) $f['id'], ! empty($f['coa_id']) ? (int) $f['coa_id'] : null, $dt, self::STATUS_DRAFT, $rpId, $rrId);
        }

        $pQb = $db->table('pms_payments p')
            ->select('p.id, p.payment_date, p.created_at')
            ->where('p.deleted_at', null)
            ->where('p.amount >', 0)
            ->where("NOT EXISTS (SELECT 1 FROM pms_journal_entries j WHERE j.reference_type = 'PAYMENT' AND j.reference_id = p.id AND j.status != 'VOIDED')", null, false);
        if (! $includeAllMissing && $onlyDate !== null && $onlyDate !== '') {
            $pQb->where('DATE(p.payment_date)', $onlyDate);
        }
        $payments = $pQb->orderBy('p.id', 'ASC')->get()->getResultArray();

        $paymentJournals = 0;
        foreach ($payments as $p) {
            $rawDt = ! empty($p['payment_date']) ? (string) $p['payment_date'] : (string) ($p['created_at'] ?? '');
            $dt    = ($onlyDate !== null && $onlyDate !== '') ? $onlyDate : ($rawDt !== '' ? substr($rawDt, 0, 10) : self::getActiveBusinessDate());
            $paymentJournals += self::postForPayment((int) $p['id'], $dt);
        }

        return [
            'folio_journals'   => $folioJournals,
            'payment_journals' => $paymentJournals,
            'total_journals'   => $folioJournals + $paymentJournals,
        ];
    }

    /**
     * Sort journal lines INSIDE a single voucher into clean double-entry accounting order:
     * 1. Debit lines first (sorted by id ASC)
     * 2. Credit lines second: Primary Revenue -> Breakdown Split -> Service Charge (2102x) -> Tax PB1 (2101x) -> Other Credit.
     */
    public static function sortVoucherLinesPaired(array $lines): array
    {
        usort($lines, static function (array $a, array $b): int {
            $rank = static function (array $ln): int {
                $dr   = (float) ($ln['debit'] ?? 0);
                $cr   = (float) ($ln['credit'] ?? 0);
                $coa  = (string) ($ln['coa_code'] ?? '');
                $desc = (string) ($ln['description'] ?? '');

                // 0: Debit lines always come first
                if ($dr > 0 && $cr <= 0) {
                    return 0;
                }
                // Credit lines ordered logically for fast audit readability
                if (str_starts_with($desc, 'Breakdown [')) {
                    return 20; // Package breakdown splits right after primary room net revenue
                }
                if (str_starts_with($coa, '2102')) {
                    return 30; // Service Charge Payable
                }
                if (str_starts_with($coa, '2101')) {
                    return 40; // Tax Payable (PB1)
                }
                if (str_starts_with($coa, '4')) {
                    return 10; // Primary Revenue (41xxx / 42xxx / 43xxx)
                }
                return 25; // Other credit lines (AR Guest Ledger credit on payment, etc.)
            };

            $ra = $rank($a);
            $rb = $rank($b);
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }
            $ca = strcmp((string) ($a['coa_code'] ?? ''), (string) ($b['coa_code'] ?? ''));
            if ($ca !== 0) {
                return $ca;
            }
            return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
        });

        return $lines;
    }

    /**
     * Group a flat list of journal rows into consecutive paired vouchers by (audit_date, reference_type, reference_id),
     * ordering lines Debit-first then Credit inside every pair, and attaching pair metadata (_pair_idx, _pair_first, _pair_balanced).
     */
    public static function orderLinesAsPairedVouchers(array $rows, bool $newestFirst = true): array
    {
        if (empty($rows)) {
            return [];
        }

        $groups = [];
        foreach ($rows as $r) {
            $refType = strtoupper((string) ($r['reference_type'] ?? 'MANUAL'));
            $refId   = (int) ($r['reference_id'] ?? 0);
            $vKey    = ($r['audit_date'] ?? '') . '|' . $refType . '|' . ($refId > 0 ? $refId : ('ROW' . ($r['id'] ?? 0)));
            if (! isset($groups[$vKey])) {
                $groups[$vKey] = [
                    'audit_date' => (string) ($r['audit_date'] ?? ''),
                    'min_id'     => (int) ($r['id'] ?? 0),
                    'debit'      => 0.0,
                    'credit'     => 0.0,
                    'lines'      => [],
                ];
            }
            $groups[$vKey]['min_id']  = min($groups[$vKey]['min_id'], (int) ($r['id'] ?? 0));
            $groups[$vKey]['debit']  += (float) ($r['debit'] ?? 0);
            $groups[$vKey]['credit'] += (float) ($r['credit'] ?? 0);
            $groups[$vKey]['lines'][] = $r;
        }

        $groupList = array_values($groups);
        usort($groupList, static function (array $a, array $b) use ($newestFirst): int {
            $cmp = $newestFirst
                ? strcmp($b['audit_date'], $a['audit_date'])
                : strcmp($a['audit_date'], $b['audit_date']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return $newestFirst ? ($b['min_id'] <=> $a['min_id']) : ($a['min_id'] <=> $b['min_id']);
        });

        $out     = [];
        $pairIdx = 0;
        foreach ($groupList as $g) {
            $pairIdx++;
            $sortedLines = self::sortVoucherLinesPaired($g['lines']);
            $lineCount   = count($sortedLines);
            $drTot       = round($g['debit'], 2);
            $crTot       = round($g['credit'], 2);
            $isBal       = abs($drTot - $crTot) < 0.01;

            foreach ($sortedLines as $i => $ln) {
                $ln['_pair_idx']      = $pairIdx;
                $ln['_pair_first']    = ($i === 0);
                $ln['_pair_last']     = ($i === $lineCount - 1);
                $ln['_pair_size']     = $lineCount;
                $ln['_pair_debit']    = $drTot;
                $ln['_pair_credit']   = $crTot;
                $ln['_pair_balanced'] = $isBal;
                $out[] = $ln;
            }
        }

        return $out;
    }

    /**
     * Resolve Package Breakdown components for a Room Charge folio row.
     * Priority 1: Room Rate Multi-Package Breakdowns (pms_room_rate_breakdowns) via room_rate_id.
     * Priority 2: Legacy Rate Plan Breakdowns (pms_rate_plan_breakdowns) via rate_plan_id.
     */
    private static function resolveBreakdownsForFolio(array $folio, ?int $roomRateId = null, ?int $ratePlanId = null): array
    {
        $db   = \Config\Database::connect();
        $rrId = (int) ($roomRateId ?: ($folio['room_rate_id'] ?? 0));
        $rpId = (int) ($ratePlanId ?: ($folio['rate_plan_id'] ?? 0));

        // Fallback lookup from pms_reservation_rooms if room_rate_id or rate_plan_id not passed/stored
        if (($rrId <= 0 || $rpId <= 0) && ! empty($folio['reservation_id'])) {
            $resId  = (int) $folio['reservation_id'];
            $roomId = ! empty($folio['room_id']) ? (int) $folio['room_id'] : 0;

            if ($roomId > 0) {
                $rr = $db->table('pms_reservation_rooms rr')
                    ->select('rr.room_rate_id, rr.rate_plan_id, rate.rate_plan_id AS rate_rp_id')
                    ->join('pms_room_rates rate', 'rate.id = rr.room_rate_id', 'left')
                    ->where('rr.reservation_id', $resId)
                    ->where('rr.room_id', $roomId)
                    ->where('rr.deleted_at', null)
                    ->get()
                    ->getRowArray();
                if ($rr) {
                    if ($rrId <= 0 && ! empty($rr['room_rate_id'])) {
                        $rrId = (int) $rr['room_rate_id'];
                    }
                    if ($rpId <= 0) {
                        $rpId = (int) ($rr['rate_plan_id'] ?: ($rr['rate_rp_id'] ?? 0));
                    }
                }
            } else {
                $rrList = $db->table('pms_reservation_rooms rr')
                    ->select('rr.room_rate_id, rr.rate_plan_id, rate.rate_plan_id AS rate_rp_id')
                    ->join('pms_room_rates rate', 'rate.id = rr.room_rate_id', 'left')
                    ->where('rr.reservation_id', $resId)
                    ->where('rr.deleted_at', null)
                    ->get()
                    ->getResultArray();
                $distinctRr = [];
                $distinctRp = [];
                foreach ($rrList as $rr) {
                    if (! empty($rr['room_rate_id'])) {
                        $distinctRr[(int) $rr['room_rate_id']] = true;
                    }
                    $candRp = (int) ($rr['rate_plan_id'] ?: ($rr['rate_rp_id'] ?? 0));
                    if ($candRp > 0) {
                        $distinctRp[$candRp] = true;
                    }
                }
                if ($rrId <= 0 && count($distinctRr) === 1) {
                    $rrId = (int) array_key_first($distinctRr);
                }
                if ($rpId <= 0 && count($distinctRp) === 1) {
                    $rpId = (int) array_key_first($distinctRp);
                }
            }
        }

        // Priority 1: Room Rate Multi-Package Breakdowns (pms_room_rate_breakdowns)
        if ($rrId > 0 && $db->tableExists('pms_room_rate_breakdowns')) {
            $hasPbTax = $db->fieldExists('is_taxable', 'pms_package_breakdowns');
            $hasPbSvc = $db->fieldExists('is_serviceable', 'pms_package_breakdowns');
            $pbTaxSel = ($hasPbTax ? ', pb.is_taxable AS pb_is_taxable, pb.is_tax_inclusive AS pb_is_tax_inclusive' : '')
                      . ($hasPbSvc ? ', pb.is_serviceable AS pb_is_serviceable' : '');
            $roomRatePkgRows = $db->table('pms_room_rate_breakdowns rrb')
                ->select('rrb.qty, rrb.amount, rrb.is_percentage,
                    pb.code AS pkg_code, pb.name AS pkg_name, pb.category AS pkg_category, pb.coa_id AS pb_coa_id' . $pbTaxSel . ',
                    tt.code AS tx_code, tt.name AS tx_name, tt.coa_id AS tt_coa_id, tt.credit_coa_id AS tt_credit_coa_id')
                ->join('pms_package_breakdowns pb', 'pb.id = rrb.package_breakdown_id', 'left')
                ->join('pms_transaction_types tt', 'tt.id = pb.transaction_type_id', 'left')
                ->where('rrb.room_rate_id', $rrId)
                ->orderBy('rrb.id', 'ASC')
                ->get()
                ->getResultArray();

            if (! empty($roomRatePkgRows)) {
                return $roomRatePkgRows;
            }
        }

        // Priority 2: Fallback to Rate Plan Breakdowns (pms_rate_plan_breakdowns)
        if ($rpId <= 0) {
            return [];
        }

        return $db->table('pms_rate_plan_breakdowns b')
            ->select('1 AS qty, b.amount, b.is_percentage, tt.code AS tx_code, tt.name AS tx_name, tt.coa_id AS tt_coa_id, tt.credit_coa_id AS tt_credit_coa_id')
            ->join('pms_transaction_types tt', 'tt.id = b.transaction_type_id', 'left')
            ->where('b.rate_plan_id', $rpId)
            ->orderBy('b.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Resolve revenue COA for a single Room Rate / Rate Plan Breakdown item.
     */
    private static function resolveBreakdownCoaId(array $br, int $fallbackCoaId): int
    {
        if (! empty($br['pb_coa_id'])) {
            return (int) $br['pb_coa_id'];
        }
        if (! empty($br['tt_credit_coa_id'])) {
            return (int) $br['tt_credit_coa_id'];
        }
        if (! empty($br['tt_coa_id'])) {
            return (int) $br['tt_coa_id'];
        }

        $cat  = strtolower((string) ($br['pkg_category'] ?? ''));
        $code = strtoupper((string) (($br['pkg_code'] ?? '') . ' ' . ($br['tx_code'] ?? '') . ' ' . ($br['pkg_name'] ?? '')));

        if ($cat === 'meeting' || str_contains($code, 'MEETING') || str_contains($code, 'VENUE')) {
            return self::resolveCoaId(['42031', '42013', '41030']) ?: $fallbackCoaId;
        }
        if ($cat === 'banquet' || str_contains($code, 'COFFEE') || str_contains($code, 'BANQUET')) {
            return self::resolveCoaId(['42013', '42023', '42011', '41020']) ?: $fallbackCoaId;
        }
        if ($cat === 'fnb' || str_contains($code, 'BREAKFAST') || str_contains($code, 'LUNCH') || str_contains($code, 'DINNER') || str_contains($code, 'FNB') || str_contains($code, 'FOOD')) {
            return self::resolveCoaId(['42011', '41020']) ?: $fallbackCoaId;
        }
        if (str_contains($code, 'BEV') || str_contains($code, 'DRINK') || str_contains($code, 'BAR')) {
            return self::resolveCoaId(['42021', '41020']) ?: $fallbackCoaId;
        }
        if ($cat === 'laundry' || str_contains($code, 'LAUNDRY')) {
            return self::resolveCoaId(['43011', '41030']) ?: $fallbackCoaId;
        }
        if ($cat === 'spa' || str_contains($code, 'SPA')) {
            return self::resolveCoaId(['43012', '41030']) ?: $fallbackCoaId;
        }

        return $fallbackCoaId;
    }

    private static function detectTaxScopeByCoaCode(string $coaCode, array $folio): string
    {
        $c = trim($coaCode);
        if (str_starts_with($c, '41')) {
            return 'ROOM';
        }
        if (str_starts_with($c, '42')) {
            return 'FNB';
        }
        if ($c === '43011') {
            return 'LAUNDRY';
        }
        if (str_starts_with($c, '43')) {
            return 'OTHER';
        }
        return self::detectTaxScope($folio);
    }

    private static function detectTaxScope(array $folio): string
    {
        if (! empty($folio['ec_category'])) {
            return TaxServiceModel::mapCategoryToScope((string) $folio['ec_category']);
        }
        $code = strtoupper((string) ($folio['tx_code'] ?? ''));
        if (in_array($code, ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP', 'EXTRA_BED', 'LATE_CHECKOUT', 'LATE_CO', 'EARLY_CI'], true)) {
            return 'ROOM';
        }
        if (str_starts_with($code, 'FNB') || in_array($code, ['RESTAURANT', 'BAR', 'MINIBAR', 'ROOM_SERVICE'], true)) {
            return 'FNB';
        }
        if ($code === 'LAUNDRY') {
            return 'LAUNDRY';
        }

        return 'OTHER';
    }

    /**
     * Resolve separate apply_tax (TAX/PB1) and apply_service (SERVICE) flags for a folio row
     * from its Master Extra Charge or Master Room Rate (defaults to true/true for legacy rows).
     */
    private static function resolveFolioTaxServiceFlags(array $folio): array
    {
        if (! empty($folio['extra_charge_id'])) {
            $tax = array_key_exists('ec_is_taxable', $folio) && $folio['ec_is_taxable'] !== null
                ? ((int) $folio['ec_is_taxable'] === 1)
                : true;
            $svc = array_key_exists('ec_is_serviceable', $folio) && $folio['ec_is_serviceable'] !== null
                ? ((int) $folio['ec_is_serviceable'] === 1)
                : $tax;
            return ['apply_tax' => $tax, 'apply_service' => $svc];
        }
        if (! empty($folio['room_rate_id'])) {
            $tax = array_key_exists('rr_is_taxable', $folio) && $folio['rr_is_taxable'] !== null
                ? ((int) $folio['rr_is_taxable'] === 1)
                : true;
            $svc = array_key_exists('rr_is_serviceable', $folio) && $folio['rr_is_serviceable'] !== null
                ? ((int) $folio['rr_is_serviceable'] === 1)
                : $tax;
            return ['apply_tax' => $tax, 'apply_service' => $svc];
        }
        return ['apply_tax' => true, 'apply_service' => true];
    }

    /**
     * Split total tax+service amount across active pms_tax_services rules & their COA accounts,
     * respecting independent $applyTax (TAX/FEE) and $applyService (SERVICE) flags.
     * Guarantees sum of splits === $taxTotal exactly.
     */
    private static function splitTaxAndService(float $taxTotal, float $baseAmount, string $scope, bool $applyTax = true, bool $applyService = true): array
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
            if (! TaxServiceModel::ruleMatchesFlags($rule, $applyTax, $applyService)) {
                continue;
            }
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
            // Separate Service Charge & Tax (PB1) per USALI department so DRR immediately shows SC & Tax per post:
            //   ROOM         -> 21020 (Room SC) / 21010 (Room PB1)
            //   FNB          -> 21021 (F&B SC)  / 21011 (F&B PB1)
            //   LAUNDRY/OOD  -> 21022 (OOD SC)  / 21013 (OOD PB1)
            //   OTHER/MISC   -> 21023 (Misc SC) / 21014 (Misc PB1)
            $upperScope = strtoupper($scope);
            if ($upperScope === 'FNB') {
                $coaId = $cat === 'SERVICE'
                    ? (self::resolveCoaId(['21021', '21020', '21010']) ?: $coaId)
                    : (self::resolveCoaId(['21011', '21010']) ?: $coaId);
            } elseif (in_array($upperScope, ['LAUNDRY', 'OOD', 'MOD'], true)) {
                $coaId = $cat === 'SERVICE'
                    ? (self::resolveCoaId(['21022', '21020', '21010']) ?: $coaId)
                    : (self::resolveCoaId(['21013', '21010']) ?: $coaId);
            } elseif (in_array($upperScope, ['OTHER', 'MISC', 'SPA'], true)) {
                $coaId = $cat === 'SERVICE'
                    ? (self::resolveCoaId(['21023', '21020', '21010']) ?: $coaId)
                    : (self::resolveCoaId(['21014', '21010']) ?: $coaId);
            } elseif (! $coaId) {
                $coaId = $cat === 'SERVICE'
                    ? self::resolveCoaId(['21020', '21010'])
                    : self::resolveCoaId(['21010']);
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
