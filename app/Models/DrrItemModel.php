<?php

namespace App\Models;

class DrrItemModel extends PmsBaseModel
{
    protected $table            = 'pms_drr_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $useTimestamps    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'code',
        'name',
        'section',
        'row_type',
        'source_type',
        'source_codes',
        'formula',
        'indent_level',
        'is_bold',
        'highlight_color',
        'budget_mtd',
        'budget_ytd',
        'forecast_mtd',
        'forecast_ytd',
        'sort_order',
        'is_active',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    public const SOURCE_TYPES = [
        'NONE'          => 'None (Header / Formula)',
        'COA_ACCOUNT'   => 'COA Account — Auto-Journal GL (by COA Code, e.g. 41011, 42011, 21010)',
        'EXTRA_CHARGE'  => 'Item Charge Master (by Extra Charge Code & COA)',
        'FOLIO_DEBIT'   => 'Folio Debit — Net Revenue (by Transaction Type)',
        'FOLIO_CREDIT'  => 'Folio Credit — Discount / Rebate (by Transaction Type)',
        'SERVICE_DEPT'  => 'Service Charge Collection (by Dept: ROOM / FB / OOD / MISC)',
        'TAX_DEPT'      => 'Tax Collection (by Dept: ROOM / FB / OOD / MISC)',
        'PAYMENT_TYPE'  => 'Payment / Settlement (by Payment Type Code)',
        'PAID_OUT'      => 'Paid Out / Refund Deposit (Negative Payments)',
        'PRIOR_BALANCE' => 'Prior Guest Ledger Balance (Yesterday Balance)',
    ];

    public function getOrderedItems(bool $activeOnly = false): array
    {
        $qb = $this->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC');
        if ($activeOnly) {
            $qb->where('is_active', 1);
        }
        return $qb->findAll();
    }

    /**
     * Pastikan tabel DRR terisi template standar hotel jika masih kosong.
     */
    public function ensureDefaultTemplate(?int $actorId = null): int
    {
        if ($this->countAllResults() > 0) {
            return 0;
        }
        return $this->resetToDefaultTemplate($actorId);
    }

    /**
     * Reset & isi ulang template standar DRR Hotel (VHP style) beserta kode & rumus dinamisnya.
     */
    public function resetToDefaultTemplate(?int $actorId = null): int
    {
        $db = \Config\Database::connect();
        $paymentTypes = $db->table('pms_payment_types')
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $rows = [
            // === REVENUE (Auto-Journalized via COA from Rate Codes & Item Charges) ===
            ['HDR_REVENUE', 'Revenue', 'REVENUE', 'HEADER', 'NONE', null, null, 0, 1, 'slate'],
            ['HDR_ROOM', 'Room Revenue', 'REVENUE', 'HEADER', 'NONE', null, null, 0, 1, null],
            ['ROOM_TRANS', 'Transient Room Revenue', 'REVENUE', 'LINE', 'COA_ACCOUNT', '41011,41010', null, 1, 0, null],
            ['ROOM_GROUP', 'Group Room Revenue', 'REVENUE', 'LINE', 'COA_ACCOUNT', '41012', null, 1, 0, null],
            ['ROOM_CONTRACT', 'Contract Room', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'ROOM_CONTRACT', null, 1, 0, null],
            ['ROOM_OTHER', 'Other Room Revenue', 'REVENUE', 'LINE', 'COA_ACCOUNT', '41013', null, 1, 0, null],
            ['ROOM_SHARE', 'Room Share', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'ROOM_SHARE', null, 1, 0, null],
            ['TOT_ROOM_REV', 'Total Room Revenue', 'REVENUE', 'SUBTOTAL', 'NONE', null, 'SUM(ROOM_TRANS, ROOM_GROUP, ROOM_CONTRACT, ROOM_OTHER, ROOM_SHARE)', 0, 1, 'slate'],

            ['HDR_FOOD', 'Food Revenue', 'REVENUE', 'HEADER', 'NONE', null, null, 0, 1, null],
            ['FOOD_RESTO', 'Restaurant Food', 'REVENUE', 'LINE', 'COA_ACCOUNT', '42011,41020', null, 1, 0, null],
            ['FOOD_LOUNGE', 'Lounge Food', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'FNB_LOUNGE', null, 1, 0, null],
            ['FOOD_RS', 'Room Service Food', 'REVENUE', 'LINE', 'COA_ACCOUNT', '42012', null, 1, 0, null],
            ['FOOD_BANQUET', 'Banquet & Meeting', 'REVENUE', 'LINE', 'COA_ACCOUNT', '42013', null, 1, 0, null],
            ['FOOD_MINIBAR', 'Minibar Food', 'REVENUE', 'LINE', 'EXTRA_CHARGE', 'MINIBAR', null, 1, 0, null],
            ['TOT_FOOD_REV', 'Total Food Revenue', 'REVENUE', 'SUBTOTAL', 'NONE', null, 'SUM(FOOD_RESTO, FOOD_LOUNGE, FOOD_RS, FOOD_BANQUET, FOOD_MINIBAR)', 0, 1, 'slate'],

            ['HDR_BEV', 'Beverage Revenue', 'REVENUE', 'HEADER', 'NONE', null, null, 0, 1, null],
            ['BEV_RESTO', 'Restaurant Beverage', 'REVENUE', 'LINE', 'COA_ACCOUNT', '42021', null, 1, 0, null],
            ['BEV_LOUNGE', 'Lounge Beverage', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'BEV_LOUNGE', null, 1, 0, null],
            ['BEV_RS', 'Room Service Beverage', 'REVENUE', 'LINE', 'COA_ACCOUNT', '42022', null, 1, 0, null],
            ['BEV_BANQUET', 'Banquet Beverage', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'BEV_BANQUET', null, 1, 0, null],
            ['BEV_MINIBAR', 'Minibar Beverage', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'MINIBAR_BEV', null, 1, 0, null],
            ['TOT_BEV_REV', 'Total Beverage Revenue', 'REVENUE', 'SUBTOTAL', 'NONE', null, 'SUM(BEV_RESTO, BEV_LOUNGE, BEV_RS, BEV_BANQUET, BEV_MINIBAR)', 0, 1, 'slate'],

            ['HDR_FB_OTHER', 'F & B Other Revenue', 'REVENUE', 'HEADER', 'NONE', null, null, 0, 1, null],
            ['FB_AV', 'Audiovisual', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'FB_AV', null, 1, 0, null],
            ['FB_FUNCTION', 'Function Room Charge', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'FB_FUNCTION', null, 1, 0, null],
            ['FB_COVER', 'Cover Charge', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'FB_COVER', null, 1, 0, null],
            ['FB_MISC', 'F&B Misc Other', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'FB_MISC', null, 1, 0, null],
            ['TOT_FB_MISC', 'Total Miscellaneous FB', 'REVENUE', 'SUBTOTAL', 'NONE', null, 'SUM(FB_AV, FB_FUNCTION, FB_COVER, FB_MISC)', 0, 1, 'slate'],
            ['TOT_FB_REV', 'Total F & B Revenue', 'REVENUE', 'FORMULA', 'NONE', null, 'TOT_FOOD_REV + TOT_BEV_REV + TOT_FB_MISC', 0, 1, 'blue'],

            ['HDR_OOD', 'Other Operated Department', 'REVENUE', 'HEADER', 'NONE', null, null, 0, 1, null],
            ['OOD_LAUNDRY_IN', 'In House Laundry', 'REVENUE', 'LINE', 'COA_ACCOUNT', '43011', null, 1, 0, null],
            ['OOD_LAUNDRY_OUT', 'Outside Laundry', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'LAUNDRY_OUT', null, 1, 0, null],
            ['OOD_TOBACCO', 'MOD - Tobacco', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'TOBACCO', null, 1, 0, null],
            ['OOD_DRUGSTORE', 'MOD - Drugstore', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'DRUGSTORE', null, 1, 0, null],
            ['TOT_OOD_REV', 'Total OOD', 'REVENUE', 'SUBTOTAL', 'NONE', null, 'SUM(OOD_LAUNDRY_IN, OOD_LAUNDRY_OUT, OOD_TOBACCO, OOD_DRUGSTORE)', 0, 1, 'slate'],

            ['HDR_MISC', 'Miscellaneous Income', 'REVENUE', 'HEADER', 'NONE', null, null, 0, 1, null],
            ['MISC_SPA', 'Spa & Massage', 'REVENUE', 'LINE', 'COA_ACCOUNT', '43012', null, 1, 0, null],
            ['MISC_BC', 'Business Center', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'BUSINESS_CENTER', null, 1, 0, null],
            ['MISC_RENTAL', 'Space Rental & Concessions', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'SPACE_RENTAL', null, 1, 0, null],
            ['MISC_TEL', 'Telephone / Internet', 'REVENUE', 'LINE', 'FOLIO_DEBIT', 'TELEPHONE', null, 1, 0, null],
            ['MISC_OTHER', 'Miscellaneous Revenue', 'REVENUE', 'LINE', 'COA_ACCOUNT', '43013,41030', null, 1, 0, null],
            ['TOT_MISC_REV', 'Total Miscellaneous Income', 'REVENUE', 'SUBTOTAL', 'NONE', null, 'SUM(MISC_SPA, MISC_BC, MISC_RENTAL, MISC_TEL, MISC_OTHER)', 0, 1, 'slate'],

            ['TOT_HOTEL_REV', 'Total Hotel Revenue', 'REVENUE', 'FORMULA', 'NONE', null, 'TOT_ROOM_REV + TOT_FB_REV + TOT_OOD_REV + TOT_MISC_REV', 0, 1, 'blue'],

            // === LIABILITIES (Auto-Journalized Tax & Service Payable COA) ===
            ['HDR_LIAB', 'Liabilities & Payable Share', 'LIABILITIES', 'HEADER', 'NONE', null, null, 0, 1, 'slate'],
            ['SVC_ROOM', 'Rooms Service Charge', 'LIABILITIES', 'LINE', 'COA_ACCOUNT', '21020', null, 1, 0, null],
            ['SVC_FB', 'FB Service Charge', 'LIABILITIES', 'LINE', 'COA_ACCOUNT', '21021', null, 1, 0, null],
            ['SVC_OOD', 'MOD Service Charge', 'LIABILITIES', 'LINE', 'COA_ACCOUNT', '21022', null, 1, 0, null],
            ['SVC_MISC', 'Miscellaneous Service Charge', 'LIABILITIES', 'LINE', 'COA_ACCOUNT', '21023', null, 1, 0, null],
            ['TOT_SVC', 'Service Collection', 'LIABILITIES', 'SUBTOTAL', 'NONE', null, 'SUM(SVC_ROOM, SVC_FB, SVC_OOD, SVC_MISC)', 0, 1, 'slate'],

            ['TAX_ROOM', 'Room Tax (PB1)', 'LIABILITIES', 'LINE', 'COA_ACCOUNT', '21010', null, 1, 0, null],
            ['TAX_FB', 'FB Tax (PB1)', 'LIABILITIES', 'LINE', 'COA_ACCOUNT', '21011', null, 1, 0, null],
            ['TAX_OOD', 'MOD Tax', 'LIABILITIES', 'LINE', 'COA_ACCOUNT', '21013', null, 1, 0, null],
            ['TAX_MISC', 'Miscellaneous Tax', 'LIABILITIES', 'LINE', 'COA_ACCOUNT', '21014', null, 1, 0, null],
            ['TOT_TAX', 'Tax Collection', 'LIABILITIES', 'SUBTOTAL', 'NONE', null, 'SUM(TAX_ROOM, TAX_FB, TAX_OOD, TAX_MISC)', 0, 1, 'slate'],

            ['TOT_LIAB', 'Total Liabilities', 'LIABILITIES', 'FORMULA', 'NONE', null, 'TOT_SVC + TOT_TAX', 0, 1, 'slate'],
            ['TOT_REV_LIAB', 'Total Revenue & Liabilities', 'LIABILITIES', 'FORMULA', 'NONE', null, 'TOT_HOTEL_REV + TOT_LIAB', 0, 1, 'indigo'],

            // === CREDIT / PAYMENTS ===
            ['HDR_CREDIT', 'Credit', 'CREDIT', 'HEADER', 'NONE', null, null, 0, 1, 'slate'],
            ['HDR_CASH', 'Cash Payment', 'CREDIT', 'HEADER', 'NONE', null, null, 0, 1, null],
            ['PAY_CASH_FO', 'Cash FO', 'CREDIT', 'LINE', 'PAYMENT_TYPE', 'CASH', null, 1, 0, null],
            ['PAY_CASH_OUTLET', 'Cash Outlet', 'CREDIT', 'LINE', 'PAYMENT_TYPE', 'CASH_OUTLET', null, 1, 0, null],
            ['PAY_ADVANCE', 'Advance Payment', 'CREDIT', 'LINE', 'PAYMENT_TYPE', 'ADVANCE_DEPOSIT', null, 1, 0, null],
            ['PAY_PAID_OUT', 'Paid Out / Refund Deposit', 'CREDIT', 'LINE', 'PAID_OUT', null, null, 1, 0, null],
            ['TOT_CASH_PAY', 'Total Cash Payment', 'CREDIT', 'SUBTOTAL', 'NONE', null, 'SUM(PAY_CASH_FO, PAY_CASH_OUTLET, PAY_ADVANCE, PAY_PAID_OUT)', 0, 1, 'slate'],

            ['HDR_CC_CL', 'Credit Card / City Ledger', 'CREDIT', 'HEADER', 'NONE', null, null, 0, 1, null],
        ];

        $nonCashCodes = [];
        foreach ($paymentTypes as $pt) {
            $ptCode = strtoupper(trim((string) ($pt['code'] ?? '')));
            if ($ptCode === '' || $ptCode === 'CASH' || str_starts_with($ptCode, 'CASH_')) {
                continue;
            }
            $rowCode = 'PAY_' . preg_replace('/[^A-Z0-9_]/', '_', $ptCode);
            $rowCode = substr($rowCode, 0, 38);
            if (! in_array($rowCode, $nonCashCodes, true)) {
                $nonCashCodes[] = $rowCode;
                $rows[] = [$rowCode, (string) $pt['name'], 'CREDIT', 'LINE', 'PAYMENT_TYPE', $ptCode, null, 1, 0, null];
            }
        }
        $nonCashCodes[] = 'CRD_DISCOUNT';
        $rows[] = ['CRD_DISCOUNT', 'Discount / Rebate Credit', 'CREDIT', 'LINE', 'FOLIO_CREDIT', 'DISCOUNT', null, 1, 0, null];
        $rows[] = ['TOT_CC_CL', 'Total Credit Card / City Ledger', 'CREDIT', 'SUBTOTAL', 'NONE', null, 'SUM(' . implode(', ', $nonCashCodes) . ')', 0, 1, 'slate'];
        $rows[] = ['TOT_CREDITS', 'Total Cash & Credit Card', 'CREDIT', 'FORMULA', 'NONE', null, 'TOT_CASH_PAY + TOT_CC_CL', 0, 1, 'slate'];

            // === BALANCE RECONCILIATION ===
        $rows[] = ['NET_TODAY', 'Net Today', 'BALANCE', 'FORMULA', 'NONE', null, 'TOT_REV_LIAB + TOT_CREDITS', 0, 1, 'blue'];
        $rows[] = ['YESTERDAY_BAL', 'Yesterday Balance', 'BALANCE', 'LINE', 'PRIOR_BALANCE', null, null, 0, 1, null];
        $rows[] = ['TODAY_BAL', 'Today Balance', 'BALANCE', 'FORMULA', 'NONE', null, 'YESTERDAY_BAL + NET_TODAY', 0, 1, 'yellow'];

        $db->transStart();
        $db->table($this->table)->emptyTable();

        $now   = date('Y-m-d H:i:s');
        $batch = [];
        $order = 10;
        foreach ($rows as $r) {
            $batch[] = [
                'code'            => $r[0],
                'name'            => $r[1],
                'section'         => $r[2],
                'row_type'        => $r[3],
                'source_type'     => $r[4],
                'source_codes'    => $r[5],
                'formula'         => $r[6],
                'indent_level'    => $r[7],
                'is_bold'         => $r[8],
                'highlight_color' => $r[9],
                'budget_mtd'      => 0.00,
                'budget_ytd'      => 0.00,
                'forecast_mtd'    => 0.00,
                'forecast_ytd'    => 0.00,
                'sort_order'      => $order,
                'is_active'       => 1,
                'created_by'      => $actorId,
                'updated_by'      => $actorId,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
            $order += 10;
        }

        if (! empty($batch)) {
            $db->table($this->table)->insertBatch($batch);
        }
        $db->transComplete();

        return count($batch);
    }

    /**
     * Evaluator rumus aritmatika aman (tanpa eval() berbahaya!).
     * Mendukung:
     *   - Kode baris (A-Z0-9_), contoh: TOT_ROOM_REV + TOT_FB_REV - CRD_DISCOUNT
     *   - SUM(CODE1, CODE2, ...) dan SUM(CODE_START:CODE_END)
     *   - Operator +, -, *, /, kurung (...) dan angka desimal
     *
     * @param string                $expr         Ekspresi rumus
     * @param array<string, float>  $valuesByCode Map CODE => nilai float
     * @param list<string>          $orderedCodes Urutan kode untuk evaluasi range A:B
     */
    public static function evaluateFormula(string $expr, array $valuesByCode, array $orderedCodes = []): float
    {
        $expr = trim($expr);
        if ($expr === '') {
            return 0.0;
        }
        if (str_starts_with($expr, '=')) {
            $expr = trim(substr($expr, 1));
        }

        // Expand SUM(...) functions (supporting comma lists and START:END ranges)
        $expr = preg_replace_callback('/\bSUM\s*\(([^()]*)\)/i', static function ($m) use ($valuesByCode, $orderedCodes) {
            $args = array_filter(array_map('trim', explode(',', $m[1])));
            $sum  = 0.0;
            foreach ($args as $arg) {
                if (str_contains($arg, ':')) {
                    [$start, $end] = array_map(static fn ($s) => strtoupper(trim($s)), explode(':', $arg, 2));
                    $i1 = array_search($start, $orderedCodes, true);
                    $i2 = array_search($end, $orderedCodes, true);
                    if ($i1 !== false && $i2 !== false) {
                        $lo = min($i1, $i2);
                        $hi = max($i1, $i2);
                        for ($i = $lo; $i <= $hi; $i++) {
                            $sum += (float) ($valuesByCode[$orderedCodes[$i]] ?? 0.0);
                        }
                    }
                } else {
                    $code = strtoupper($arg);
                    if (is_numeric($code)) {
                        $sum += (float) $code;
                    } else {
                        $sum += (float) ($valuesByCode[$code] ?? 0.0);
                    }
                }
            }
            return '(' . number_format($sum, 6, '.', '') . ')';
        }, $expr);

        // Replace remaining identifier codes with numeric literals
        $expr = preg_replace_callback('/\b[A-Z][A-Z0-9_]*\b/i', static function ($m) use ($valuesByCode) {
            $code = strtoupper($m[0]);
            $val  = (float) ($valuesByCode[$code] ?? 0.0);
            return '(' . number_format($val, 6, '.', '') . ')';
        }, $expr);

        // Parse with safe recursive-descent arithmetic evaluator (digits, ., +, -, *, /, (, ), whitespace ONLY)
        return self::safeEvalArithmetic($expr);
    }

    /**
     * Recursive descent arithmetic parser (+, -, *, /, unary -, parentheses).
     */
    private static function safeEvalArithmetic(string $expr): float
    {
        $clean = preg_replace('/\s+/', '', $expr);
        if ($clean === '' || ! preg_match('/^[0-9\.\+\-\*\/\(\)]+$/', $clean)) {
            return 0.0;
        }

        $pos = 0;
        $len = strlen($clean);

        $parseExpr = null;
        $parseTerm = null;
        $parseFactor = null;

        $parseFactor = static function () use (&$clean, &$pos, $len, &$parseExpr, &$parseFactor): float {
            if ($pos >= $len) {
                return 0.0;
            }
            if ($clean[$pos] === '+') {
                $pos++;
                return $parseFactor();
            }
            if ($clean[$pos] === '-') {
                $pos++;
                return -$parseFactor();
            }
            if ($clean[$pos] === '(') {
                $pos++;
                $val = $parseExpr();
                if ($pos < $len && $clean[$pos] === ')') {
                    $pos++;
                }
                return $val;
            }
            $start = $pos;
            while ($pos < $len && (ctype_digit($clean[$pos]) || $clean[$pos] === '.')) {
                $pos++;
            }
            $numStr = substr($clean, $start, $pos - $start);
            return is_numeric($numStr) ? (float) $numStr : 0.0;
        };

        $parseTerm = static function () use (&$clean, &$pos, $len, &$parseFactor): float {
            $val = $parseFactor();
            while ($pos < $len && ($clean[$pos] === '*' || $clean[$pos] === '/')) {
                $op = $clean[$pos++];
                $rhs = $parseFactor();
                if ($op === '*') {
                    $val *= $rhs;
                } else {
                    $val = abs($rhs) > 1e-12 ? ($val / $rhs) : 0.0;
                }
            }
            return $val;
        };

        $parseExpr = static function () use (&$clean, &$pos, $len, &$parseTerm): float {
            $val = $parseTerm();
            while ($pos < $len && ($clean[$pos] === '+' || $clean[$pos] === '-')) {
                $op = $clean[$pos++];
                $rhs = $parseTerm();
                $val = ($op === '+') ? ($val + $rhs) : ($val - $rhs);
            }
            return $val;
        };

        return round($parseExpr(), 2);
    }
}
