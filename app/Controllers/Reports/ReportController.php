<?php

namespace App\Controllers\Reports;

use App\Controllers\BaseController;

class ReportController extends BaseController
{
    private function resolveBusinessDate(?string $inputDate = null): string
    {
        if ($inputDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $inputDate)) {
            return $inputDate;
        }

        $db = \Config\Database::connect();
        $ps = $db->table('pms_property_settings ps')
            ->select('ps.business_date')
            ->join('pms_branches b', 'b.id = ps.branch_id', 'left')
            ->orderBy('b.is_main', 'DESC')
            ->orderBy('ps.id', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();

        return ! empty($ps['business_date']) ? (string) $ps['business_date'] : date('Y-m-d');
    }

    // =========================================================================
    // 1. DAILY FLASH REPORT / DRR (reports/daily-flash)
    // =========================================================================

    public function dailyFlash(): string
    {
        $date      = $this->resolveBusinessDate($this->request->getGet('date'));
        $mtdStart  = date('Y-m-01', strtotime($date));
        $ytdStart  = date('Y-01-01', strtotime($date));
        $prevDate  = date('Y-m-d', strtotime($date . ' -1 day'));
        $nextDate  = date('Y-m-d', strtotime($date . ' +1 day'));
        $todayDate = $this->resolveBusinessDate(null);

        $db = \Config\Database::connect();

        // Active Tax vs Service ratio from pms_tax_services for splitting folio tax_amount accurately
        $taxRules = $db->table('pms_tax_services')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->get()
            ->getResultArray();

        $svcRateSum = 0.0;
        $taxRateSum = 0.0;
        foreach ($taxRules as $tr) {
            if (($tr['calculation_type'] ?? 'PERCENTAGE') !== 'PERCENTAGE') {
                continue;
            }
            if (($tr['category'] ?? '') === 'SERVICE') {
                $svcRateSum += (float) $tr['rate'];
            } else {
                $taxRateSum += (float) $tr['rate'];
            }
        }
        $totalPctRatio = $svcRateSum + $taxRateSum;
        $svcShare      = $totalPctRatio > 0 ? ($svcRateSum / $totalPctRatio) : 0.0;
        $taxShare      = $totalPctRatio > 0 ? ($taxRateSum / $totalPctRatio) : 1.0;

        // Fetch all YTD folio rows up to $date (covers Today, MTD, YTD in 1 fast query)
        $folioRows = $db->table('pms_folios f')
            ->select('f.id, f.reservation_id, f.subtotal, f.discount_amount, f.tax_amount, f.total_amount, DATE(f.created_at) AS tx_date,
                tt.code AS tx_code, tt.name AS tx_name, tt.type AS tx_type, r.is_group')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->join('pms_reservations r', 'r.id = f.reservation_id', 'left')
            ->where('f.deleted_at', null)
            ->where('DATE(f.created_at) >=', $ytdStart)
            ->where('DATE(f.created_at) <=', $date)
            ->get()
            ->getResultArray();

        // Fetch all YTD payments up to $date grouped by payment_type
        $paymentTypes = $db->table('pms_payment_types')
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $paymentRows = $db->table('pms_payments p')
            ->select('p.payment_type_id, p.amount, DATE(COALESCE(p.payment_date, p.created_at)) AS pay_date,
                pt.code AS pt_code, pt.name AS pt_name')
            ->join('pms_payment_types pt', 'pt.id = p.payment_type_id', 'left')
            ->where('p.deleted_at', null)
            ->where('DATE(COALESCE(p.payment_date, p.created_at)) >=', $ytdStart)
            ->where('DATE(COALESCE(p.payment_date, p.created_at)) <=', $date)
            ->get()
            ->getResultArray();

        // Helper initializer for 3-bucket totals: [today, mtd, ytd]
        $zero3 = static fn (): array => ['today' => 0.0, 'mtd' => 0.0, 'ytd' => 0.0];
        $add3  = static function (array &$bucket, string $txDate, float $val) use ($date, $mtdStart): void {
            $bucket['ytd'] += $val;
            if ($txDate >= $mtdStart) {
                $bucket['mtd'] += $val;
            }
            if ($txDate === $date) {
                $bucket['today'] += $val;
            }
        };

        // Revenue buckets matching Enterprise DRR layout
        $rev = [
            'room_transient'  => $zero3(),
            'room_group'      => $zero3(),
            'room_contract'   => $zero3(),
            'room_other'      => $zero3(),
            'room_share'      => $zero3(),

            'food_restaurant' => $zero3(),
            'food_lounge'     => $zero3(),
            'food_rs'         => $zero3(),
            'food_banquet'    => $zero3(),
            'food_minibar'    => $zero3(),

            'bev_restaurant'  => $zero3(),
            'bev_lounge'      => $zero3(),
            'bev_rs'          => $zero3(),
            'bev_banquet'     => $zero3(),
            'bev_minibar'     => $zero3(),

            'fb_av'           => $zero3(),
            'fb_function'     => $zero3(),
            'fb_cover'        => $zero3(),
            'fb_misc'         => $zero3(),

            'ood_laundry_in'  => $zero3(),
            'ood_laundry_out' => $zero3(),
            'ood_tobacco'     => $zero3(),
            'ood_drugstore'   => $zero3(),

            'misc_spa'        => $zero3(),
            'misc_bc'         => $zero3(),
            'misc_rental'     => $zero3(),
            'misc_tel'        => $zero3(),
            'misc_other'      => $zero3(),
        ];

        $liab = [
            'svc_room' => $zero3(),
            'svc_fb'   => $zero3(),
            'svc_ood'  => $zero3(),
            'svc_misc' => $zero3(),

            'tax_room' => $zero3(),
            'tax_fb'   => $zero3(),
            'tax_ood'  => $zero3(),
            'tax_misc' => $zero3(),
        ];

        $cashCredits = [
            'cash_fo'      => $zero3(),
            'cash_outlet'  => $zero3(),
            'advance_pay'  => $zero3(),
            'paid_out'     => $zero3(),
        ];

        $nonCashMap = [];
        foreach ($paymentTypes as $pt) {
            $code = strtoupper((string) ($pt['code'] ?? ''));
            if ($code === 'CASH' || str_starts_with($code, 'CASH_')) {
                continue;
            }
            $nonCashMap[(int) $pt['id']] = [
                'code'   => $code,
                'name'   => $pt['name'],
                'values' => $zero3(),
            ];
        }
        $nonCashDiscount = $zero3();

        // Aggregate Folio Debits (Revenue & Tax/Service Liabilities) and non-payment Credits (Discounts)
        foreach ($folioRows as $f) {
            $txDate = (string) ($f['tx_date'] ?? '');
            $txCode = strtoupper((string) ($f['tx_code'] ?? ''));
            $txType = strtoupper((string) ($f['tx_type'] ?? 'DEBIT'));
            $total  = (float) ($f['total_amount'] ?? 0);
            $taxAmt = (float) ($f['tax_amount'] ?? 0);
            $netRev = round($total - $taxAmt, 2);

            if ($txType === 'CREDIT') {
                if ($txCode === 'DISCOUNT') {
                    $add3($nonCashDiscount, $txDate, -$total);
                }
                continue;
            }

            // Classify DEBIT into DRR revenue line & liability department
            $dept = 'misc';
            if ($txCode === 'ROOM_TRANSIENT' || ($txCode === 'ROOM_CHARGE' && empty($f['is_group']))) {
                $add3($rev['room_transient'], $txDate, $netRev);
                $dept = 'room';
            } elseif ($txCode === 'ROOM_GROUP' || ($txCode === 'ROOM_CHARGE' && ! empty($f['is_group']))) {
                $add3($rev['room_group'], $txDate, $netRev);
                $dept = 'room';
            } elseif ($txCode === 'ROOM_CONTRACT') {
                $add3($rev['room_contract'], $txDate, $netRev);
                $dept = 'room';
            } elseif (in_array($txCode, ['EXTRA_BED', 'LATE_CO', 'EARLY_CI', 'ROOM_OTHER'], true)) {
                $add3($rev['room_other'], $txDate, $netRev);
                $dept = 'room';
            } elseif ($txCode === 'ROOM_SHARE') {
                $add3($rev['room_share'], $txDate, $netRev);
                $dept = 'room';
            } elseif (in_array($txCode, ['FNB', 'FNB_RESTAURANT', 'RESTAURANT'], true)) {
                $add3($rev['food_restaurant'], $txDate, $netRev);
                $dept = 'fb';
            } elseif ($txCode === 'FNB_LOUNGE') {
                $add3($rev['food_lounge'], $txDate, $netRev);
                $dept = 'fb';
            } elseif (in_array($txCode, ['FNB_RS', 'ROOM_SERVICE'], true)) {
                $add3($rev['food_rs'], $txDate, $netRev);
                $dept = 'fb';
            } elseif (in_array($txCode, ['FNB_BANQUET', 'BANQUET'], true)) {
                $add3($rev['food_banquet'], $txDate, $netRev);
                $dept = 'fb';
            } elseif (in_array($txCode, ['MINIBAR', 'MINIBAR_FOOD'], true)) {
                $add3($rev['food_minibar'], $txDate, $netRev);
                $dept = 'fb';
            } elseif ($txCode === 'BEV_RESTAURANT') {
                $add3($rev['bev_restaurant'], $txDate, $netRev);
                $dept = 'fb';
            } elseif ($txCode === 'BEV_LOUNGE') {
                $add3($rev['bev_lounge'], $txDate, $netRev);
                $dept = 'fb';
            } elseif ($txCode === 'BEV_RS') {
                $add3($rev['bev_rs'], $txDate, $netRev);
                $dept = 'fb';
            } elseif ($txCode === 'BEV_BANQUET') {
                $add3($rev['bev_banquet'], $txDate, $netRev);
                $dept = 'fb';
            } elseif ($txCode === 'MINIBAR_BEV') {
                $add3($rev['bev_minibar'], $txDate, $netRev);
                $dept = 'fb';
            } elseif ($txCode === 'FB_AV') {
                $add3($rev['fb_av'], $txDate, $netRev);
                $dept = 'fb';
            } elseif ($txCode === 'FB_FUNCTION') {
                $add3($rev['fb_function'], $txDate, $netRev);
                $dept = 'fb';
            } elseif ($txCode === 'FB_COVER') {
                $add3($rev['fb_cover'], $txDate, $netRev);
                $dept = 'fb';
            } elseif ($txCode === 'FB_MISC') {
                $add3($rev['fb_misc'], $txDate, $netRev);
                $dept = 'fb';
            } elseif (in_array($txCode, ['LAUNDRY', 'LAUNDRY_IN'], true)) {
                $add3($rev['ood_laundry_in'], $txDate, $netRev);
                $dept = 'ood';
            } elseif ($txCode === 'LAUNDRY_OUT') {
                $add3($rev['ood_laundry_out'], $txDate, $netRev);
                $dept = 'ood';
            } elseif ($txCode === 'TOBACCO') {
                $add3($rev['ood_tobacco'], $txDate, $netRev);
                $dept = 'ood';
            } elseif ($txCode === 'DRUGSTORE') {
                $add3($rev['ood_drugstore'], $txDate, $netRev);
                $dept = 'ood';
            } elseif ($txCode === 'SPA') {
                $add3($rev['misc_spa'], $txDate, $netRev);
                $dept = 'misc';
            } elseif ($txCode === 'BUSINESS_CENTER') {
                $add3($rev['misc_bc'], $txDate, $netRev);
                $dept = 'misc';
            } elseif ($txCode === 'SPACE_RENTAL') {
                $add3($rev['misc_rental'], $txDate, $netRev);
                $dept = 'misc';
            } elseif ($txCode === 'TELEPHONE') {
                $add3($rev['misc_tel'], $txDate, $netRev);
                $dept = 'misc';
            } else {
                $add3($rev['misc_other'], $txDate, $netRev);
                $dept = 'misc';
            }

            if ($taxAmt != 0.0) {
                $svcPart = round($taxAmt * $svcShare, 2);
                $taxPart = round($taxAmt - $svcPart, 2);
                $add3($liab['svc_' . $dept], $txDate, $svcPart);
                $add3($liab['tax_' . $dept], $txDate, $taxPart);
            }
        }

        // Aggregate Payments into Cash vs Credit Card / City Ledger (stored as negative credits in DRR)
        foreach ($paymentRows as $p) {
            $pDate  = (string) ($p['pay_date'] ?? '');
            $amt    = (float) ($p['amount'] ?? 0);
            $ptId   = (int) ($p['payment_type_id'] ?? 0);
            $ptCode = strtoupper((string) ($p['pt_code'] ?? ''));

            if ($amt < 0) {
                // Refund / Paid out increases Guest Ledger (positive)
                $add3($cashCredits['paid_out'], $pDate, abs($amt));
                continue;
            }

            if ($ptCode === 'CASH' || str_starts_with($ptCode, 'CASH_')) {
                $add3($cashCredits['cash_fo'], $pDate, -$amt);
            } elseif (isset($nonCashMap[$ptId])) {
                $add3($nonCashMap[$ptId]['values'], $pDate, -$amt);
            } else {
                $add3($cashCredits['cash_fo'], $pDate, -$amt);
            }
        }

        $sum3 = static function (array $list): array {
            $res = ['today' => 0.0, 'mtd' => 0.0, 'ytd' => 0.0];
            foreach ($list as $b) {
                $res['today'] += $b['today'];
                $res['mtd']   += $b['mtd'];
                $res['ytd']   += $b['ytd'];
            }
            return $res;
        };

        $totRoom = $sum3([$rev['room_transient'], $rev['room_group'], $rev['room_contract'], $rev['room_other'], $rev['room_share']]);
        $totFood = $sum3([$rev['food_restaurant'], $rev['food_lounge'], $rev['food_rs'], $rev['food_banquet'], $rev['food_minibar']]);
        $totBev  = $sum3([$rev['bev_restaurant'], $rev['bev_lounge'], $rev['bev_rs'], $rev['bev_banquet'], $rev['bev_minibar']]);
        $totFbM  = $sum3([$rev['fb_av'], $rev['fb_function'], $rev['fb_cover'], $rev['fb_misc']]);
        $totFb   = $sum3([$totFood, $totBev, $totFbM]);
        $totOod  = $sum3([$rev['ood_laundry_in'], $rev['ood_laundry_out'], $rev['ood_tobacco'], $rev['ood_drugstore']]);
        $totMisc = $sum3([$rev['misc_spa'], $rev['misc_bc'], $rev['misc_rental'], $rev['misc_tel'], $rev['misc_other']]);
        $totHotelRev = $sum3([$totRoom, $totFb, $totOod, $totMisc]);

        $totSvc  = $sum3([$liab['svc_room'], $liab['svc_fb'], $liab['svc_ood'], $liab['svc_misc']]);
        $totTax  = $sum3([$liab['tax_room'], $liab['tax_fb'], $liab['tax_ood'], $liab['tax_misc']]);
        $totLiab = $sum3([$totSvc, $totTax]);
        $totRevLiab = $sum3([$totHotelRev, $totLiab]);

        $totCash = $sum3([$cashCredits['cash_fo'], $cashCredits['cash_outlet'], $cashCredits['advance_pay'], $cashCredits['paid_out']]);
        $nonCashBuckets = array_map(static fn ($x) => $x['values'], $nonCashMap);
        $nonCashBuckets[] = $nonCashDiscount;
        $totNonCash = $sum3($nonCashBuckets);
        $totCredits = $sum3([$totCash, $totNonCash]);

        $netToday = $sum3([$totRevLiab, $totCredits]);

        // Cumulative Guest Ledger Balance strictly before each period start (Yesterday Balance)
        $calcPriorBalance = function (string $beforeDate) use ($db): float {
            $debit = (float) ($db->table('pms_folios f')
                ->select('COALESCE(SUM(f.total_amount), 0) AS s')
                ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
                ->where('f.deleted_at', null)
                ->where('tt.type', 'DEBIT')
                ->where('DATE(f.created_at) <', $beforeDate)
                ->get()->getRowArray()['s'] ?? 0);

            $disc = (float) ($db->table('pms_folios f')
                ->select('COALESCE(SUM(f.total_amount), 0) AS s')
                ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
                ->where('f.deleted_at', null)
                ->where('tt.type', 'CREDIT')
                ->where('tt.code', 'DISCOUNT')
                ->where('DATE(f.created_at) <', $beforeDate)
                ->get()->getRowArray()['s'] ?? 0);

            $pay = (float) ($db->table('pms_payments p')
                ->select('COALESCE(SUM(p.amount), 0) AS s')
                ->where('p.deleted_at', null)
                ->where('DATE(COALESCE(p.payment_date, p.created_at)) <', $beforeDate)
                ->get()->getRowArray()['s'] ?? 0);

            return round($debit - $disc - $pay, 2);
        };

        $yesterdayBal = [
            'today' => $calcPriorBalance($date),
            'mtd'   => $calcPriorBalance($mtdStart),
            'ytd'   => $calcPriorBalance($ytdStart),
        ];

        $todayBal = [
            'today' => round($yesterdayBal['today'] + $netToday['today'], 2),
            'mtd'   => round($yesterdayBal['mtd'] + $netToday['mtd'], 2),
            'ytd'   => round($yesterdayBal['ytd'] + $netToday['ytd'], 2),
        ];

        return view('reports/daily_flash', array_merge($this->viewData, [
            'title'           => ld('App.rpt_drr_title'),
            'date'            => $date,
            'today_date'      => $todayDate,
            'prev_date'       => $prevDate,
            'next_date'       => $nextDate,
            'rev'             => $rev,
            'liab'            => $liab,
            'cash_credits'    => $cashCredits,
            'non_cash_map'    => $nonCashMap,
            'non_cash_disc'   => $nonCashDiscount,
            'totals'          => [
                'room'         => $totRoom,
                'food'         => $totFood,
                'beverage'     => $totBev,
                'fb_misc'      => $totFbM,
                'fb'           => $totFb,
                'ood'          => $totOod,
                'misc'         => $totMisc,
                'hotel_rev'    => $totHotelRev,
                'service'      => $totSvc,
                'tax'          => $totTax,
                'liabilities'  => $totLiab,
                'rev_liab'     => $totRevLiab,
                'cash'         => $totCash,
                'non_cash'     => $totNonCash,
                'all_credits'  => $totCredits,
                'net_today'    => $netToday,
                'yesterday_bal'=> $yesterdayBal,
                'today_bal'    => $todayBal,
            ],
        ]));
    }

    // =========================================================================
    // 2. ROOM STATISTIC REPORT (reports/manager-daily & dashboard/room-statistics)
    // =========================================================================

    public function roomStatistics(): string
    {
        $date      = $this->resolveBusinessDate($this->request->getGet('date'));
        $mtdStart  = date('Y-m-01', strtotime($date));
        $ytdStart  = date('Y-01-01', strtotime($date));
        $prevDate  = date('Y-m-d', strtotime($date . ' -1 day'));
        $nextDate  = date('Y-m-d', strtotime($date . ' +1 day'));
        $todayDate = $this->resolveBusinessDate(null);

        // Last Month same day (e.g., 10 Nov 2026) & Last Year same date (e.g., 10 Dec 2025)
        $lmEnd   = date('Y-m-d', strtotime($date . ' -1 month'));
        $lmStart = date('Y-m-01', strtotime($lmEnd));
        $lyEnd   = date('Y-m-d', strtotime($date . ' -1 year'));
        $lyStart = date('Y-01-01', strtotime($lyEnd));

        $todayStats = $this->computeRoomPeriodStats($date, $date);
        $mtdStats   = $this->computeRoomPeriodStats($mtdStart, $date);
        $ytdStats   = $this->computeRoomPeriodStats($ytdStart, $date);
        $lmStats    = $this->computeRoomPeriodStats($lmStart, $lmEnd);
        $lyStats    = $this->computeRoomPeriodStats($lyStart, $lyEnd);

        return view('reports/room_statistics', array_merge($this->viewData, [
            'title'       => ld('App.rpt_room_stat_title'),
            'date'        => $date,
            'today_date'  => $todayDate,
            'prev_date'   => $prevDate,
            'next_date'   => $nextDate,
            'lm_label'    => date('d M Y', strtotime($lmEnd)),
            'ly_label'    => date('d M Y', strtotime($lyEnd)),
            'today_stats' => $todayStats,
            'mtd_stats'   => $mtdStats,
            'ytd_stats'   => $ytdStats,
            'lm_stats'    => $lmStats,
            'ly_stats'    => $lyStats,
        ]));
    }

    private function computeRoomPeriodStats(string $startDate, string $endDate): array
    {
        $db   = \Config\Database::connect();
        $days = max(1, (int) round((strtotime($endDate) - strtotime($startDate)) / 86400) + 1);

        $activeRooms = (int) $db->table('pms_rooms')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->countAllResults();

        $totalInventory = $activeRooms * $days;

        // OOO and OOI room-nights overlapping [startDate, endDate]
        $blocks = $db->table('pms_room_blocks')
            ->select('block_type, start_date, end_date')
            ->where('deleted_at', null)
            ->where('status !=', 'Cancelled')
            ->where('start_date <=', $endDate)
            ->where('end_date >=', $startDate)
            ->get()
            ->getResultArray();

        $ooiNights = 0;
        $oooNights = 0;
        foreach ($blocks as $b) {
            $oStart = max(strtotime($startDate), strtotime($b['start_date']));
            $oEnd   = min(strtotime($endDate), strtotime($b['end_date']));
            if ($oEnd >= $oStart) {
                $n = (int) round(($oEnd - $oStart) / 86400) + 1;
                if ($b['block_type'] === 'OOI') {
                    $ooiNights += $n;
                } else {
                    $oooNights += $n;
                }
            }
        }

        // Fallback: if rooms are currently OOO/OOI without a block record and range includes today
        $todayStr = date('Y-m-d');
        if ($ooiNights === 0 && $oooNights === 0 && $startDate <= $todayStr && $endDate >= $todayStr) {
            $stCounts = $db->table('pms_rooms r')
                ->select('rs.code, COUNT(*) AS cnt')
                ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
                ->where('r.deleted_at', null)
                ->where('r.is_active', 1)
                ->whereIn('rs.code', ['OOO', 'OOI'])
                ->groupBy('rs.code')
                ->get()->getResultArray();
            foreach ($stCounts as $sc) {
                if ($sc['code'] === 'OOI') {
                    $ooiNights += (int) $sc['cnt'];
                }
                if ($sc['code'] === 'OOO') {
                    $oooNights += (int) $sc['cnt'];
                }
            }
        }

        // Query reservation rooms overlapping period [startDate, endDate]
        $nextAfterEnd = date('Y-m-d', strtotime($endDate . ' +1 day'));
        $resRooms = $db->table('pms_reservation_rooms rr')
            ->select('rr.id, rr.reservation_id, rr.adults, rr.children, rr.price_per_night,
                r.booking_code, r.status, r.source, r.check_in_date, r.check_out_date, r.actual_check_out,
                rp.code AS rate_plan_code')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->join('pms_rate_plans rp', 'rp.id = rr.rate_plan_id', 'left')
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->where('r.check_in_date <=', $endDate)
            ->where('r.check_out_date >=', $startDate)
            ->get()
            ->getResultArray();

        $roomSold       = 0;
        $compOccupied   = 0;
        $houseUseNights = 0;
        $totalGuest     = 0;
        $noShowCnt      = 0;
        $cancelResIds   = [];
        $cancelNights   = 0;
        $arrivalRes     = 0;
        $arrivalWalkin  = 0;
        $earlyCo        = 0;
        $departureCnt   = 0;
        $dayUse         = 0;
        $losTotalNights = 0;
        $losStayCount   = 0;
        $bookedRoomRev  = 0.0;

        $seenArrivalRes = [];
        $seenNoShowRes  = [];

        foreach ($resRooms as $rr) {
            $status  = (string) ($rr['status'] ?? '');
            $ci      = (string) ($rr['check_in_date'] ?? '');
            $co      = (string) ($rr['check_out_date'] ?? '');
            $resId   = (int) $rr['reservation_id'];
            $rpCode  = strtoupper((string) ($rr['rate_plan_code'] ?? ''));
            $isComp  = str_contains($rpCode, 'COMP');
            $isHu    = str_contains($rpCode, 'HU') || str_contains($rpCode, 'HOUSE');

            // Compute nights of this room line overlapping [startDate, endDate] (checkout date is departure night, not occupied night, except day-use)
            $stayNights = max(1, (int) round((strtotime($co) - strtotime($ci)) / 86400));
            $oStart = max(strtotime($startDate), strtotime($ci));
            $oEnd   = min(strtotime($nextAfterEnd), strtotime($co));
            $overlapNights = ($oEnd > $oStart) ? (int) round(($oEnd - $oStart) / 86400) : 0;

            if ($status === 'No-Show') {
                if ($ci >= $startDate && $ci <= $endDate && ! isset($seenNoShowRes[$resId])) {
                    $seenNoShowRes[$resId] = true;
                    $noShowCnt++;
                }
                continue;
            }

            if ($status === 'Cancelled') {
                if ($ci >= $startDate && $ci <= $endDate) {
                    $cancelResIds[$resId] = true;
                    $cancelNights += $stayNights;
                }
                continue;
            }

            // Active/Completed stays (Checked-In, Checked-Out, or Reserved on future/same date)
            $isActualStay = in_array($status, ['Checked-In', 'Checked-Out'], true);

            if ($isActualStay && $overlapNights > 0) {
                if ($isHu) {
                    $houseUseNights += $overlapNights;
                } elseif ($isComp) {
                    $compOccupied += $overlapNights;
                } else {
                    $roomSold      += $overlapNights;
                    $bookedRoomRev += $overlapNights * (float) ($rr['price_per_night'] ?? 0);
                }
                $totalGuest += $overlapNights * ((int) ($rr['adults'] ?? 1) + (int) ($rr['children'] ?? 0));
            }

            // Arrivals within [startDate, endDate]
            if ($ci >= $startDate && $ci <= $endDate && $isActualStay) {
                $isWalkin = (strcasecmp((string) ($rr['source'] ?? ''), 'Walk-In') === 0)
                    || str_starts_with(strtoupper((string) ($rr['booking_code'] ?? '')), 'WLK-');
                if ($isWalkin) {
                    $arrivalWalkin++;
                } else {
                    $arrivalRes++;
                }
                $losTotalNights += $stayNights;
                $losStayCount++;

                if ($ci === $co) {
                    $dayUse++;
                }
            }

            // Departures within [startDate, endDate]
            if ($co >= $startDate && $co <= $endDate && $isActualStay) {
                $actCoDate = ! empty($rr['actual_check_out']) ? date('Y-m-d', strtotime($rr['actual_check_out'])) : '';
                if ($status === 'Checked-Out' && $actCoDate !== '' && $actCoDate < $co) {
                    $earlyCo++;
                } else {
                    $departureCnt++;
                }
            }
        }

        // Actual Room Revenue from posted Folio Room Transactions in [startDate, endDate]
        $folioRoomRevRow = $db->table('pms_folios f')
            ->select('COALESCE(SUM(f.total_amount - f.tax_amount), 0) AS net_rev')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->where('f.deleted_at', null)
            ->where('tt.type', 'DEBIT')
            ->whereIn('tt.code', ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP', 'ROOM_CONTRACT', 'EXTRA_BED', 'LATE_CO', 'EARLY_CI', 'ROOM_OTHER', 'ROOM_SHARE'])
            ->where('DATE(f.created_at) >=', $startDate)
            ->where('DATE(f.created_at) <=', $endDate)
            ->get()
            ->getRowArray();

        $roomRevenue = round((float) ($folioRoomRevRow['net_rev'] ?? 0.0), 2);
        if ($roomRevenue <= 0 && $bookedRoomRev > 0) {
            $roomRevenue = round($bookedRoomRev, 2);
        }

        $notAvailForSale = $ooiNights + $houseUseNights;
        $roomAvailable   = max(0, $totalInventory - $notAvailForSale);
        $roomOccupied    = $roomSold + $compOccupied;
        $vacantRoom      = max(0, $roomAvailable - $roomOccupied);
        $occPct          = $roomAvailable > 0 ? round(($roomSold / $roomAvailable) * 100, 2) : 0.0;
        $alos            = $losStayCount > 0 ? round($losTotalNights / $losStayCount, 2) : 0.0;
        $revPar          = $roomAvailable > 0 ? round($roomRevenue / $roomAvailable, 2) : 0.0;
        $adr             = $roomSold > 0 ? round($roomRevenue / $roomSold, 2) : 0.0;

        return [
            'total_inventory'  => $totalInventory,
            'not_available'    => $notAvailForSale,
            'ooi'              => $ooiNights,
            'house_use'        => $houseUseNights,
            'room_available'   => $roomAvailable,
            'room_sold'        => $roomSold,
            'occupancy_pct'    => $occPct,
            'comp_occupied'    => $compOccupied,
            'room_occupied'    => $roomOccupied,
            'vacant_room'      => $vacantRoom,
            'ooo'              => $oooNights,
            'unoccupied'       => $vacantRoom,
            'total_guest'      => $totalGuest,
            'cancellation_tot' => $noShowCnt + count($cancelResIds) + $cancelNights,
            'no_show'          => $noShowCnt,
            'cancelled_res'    => count($cancelResIds),
            'cancelled_nights' => $cancelNights,
            'arrival_tot'      => $arrivalRes + $arrivalWalkin,
            'arrival_res'      => $arrivalRes,
            'arrival_walkin'   => $arrivalWalkin,
            'departure_tot'    => $earlyCo + $departureCnt,
            'early_co'         => $earlyCo,
            'departure'        => $departureCnt,
            'day_use'          => $dayUse,
            'alos'             => $alos,
            'room_revenue'     => $roomRevenue,
            'revpar'           => $revPar,
            'adr'              => $adr,
        ];
    }

    // =========================================================================
    // 3. STATISTIC BY SEGMENT & MULTI-DIMENSION (reports/segment-production)
    // =========================================================================

    public function segmentProduction(): string
    {
        $bizDate = $this->resolveBusinessDate(null);
        $dim     = strtolower(trim((string) ($this->request->getGet('dim') ?: 'segment')));
        $allowedDims = ['segment', 'company', 'nationality', 'source', 'room_type', 'room', 'rate'];
        if (! in_array($dim, $allowedDims, true)) {
            $dim = 'segment';
        }

        $month = (int) ($this->request->getGet('month') ?: date('n', strtotime($bizDate)));
        $year  = (int) ($this->request->getGet('year') ?: date('Y', strtotime($bizDate)));
        if ($month < 1 || $month > 12) {
            $month = (int) date('n');
        }
        if ($year < 2000 || $year > 2100) {
            $year = (int) date('Y');
        }

        $mtdStart = sprintf('%04d-%02d-01', $year, $month);
        $mtdEnd   = date('Y-m-t', strtotime($mtdStart));
        $ytdStart = sprintf('%04d-01-01', $year);
        $ytdEnd   = $mtdEnd;

        $prevTs   = strtotime($mtdStart . ' -1 month');
        $nextTs   = strtotime($mtdStart . ' +1 month');

        $db = \Config\Database::connect();

        // Pull all YTD reservation room lines (excluding Cancelled / No-Show)
        $resRooms = $db->table('pms_reservation_rooms rr')
            ->select('rr.id, rr.reservation_id, rr.room_id, rr.room_type_id, rr.room_rate_id, rr.adults, rr.children, rr.price_per_night,
                r.booking_code, r.is_group, r.group_name, r.company_name, r.fo_company_id, r.source, r.status,
                r.check_in_date, r.check_out_date, r.discount_amount,
                g.nationality, g.company_name AS guest_company,
                fc.code AS fo_co_code, fc.name AS fo_co_name, fc.segment AS fo_co_segment,
                rt.code AS rt_code, rt.name AS rt_name,
                rm.room_number,
                rate.code AS rate_code, rate.name AS rate_name,
                rp.code AS rp_code, rp.name AS rp_name')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->join('pms_fo_companies fc', 'fc.id = r.fo_company_id', 'left')
            ->join('pms_room_types rt', 'rt.id = rr.room_type_id', 'left')
            ->join('pms_rooms rm', 'rm.id = rr.room_id', 'left')
            ->join('pms_room_rates rate', 'rate.id = rr.room_rate_id', 'left')
            ->join('pms_rate_plans rp', 'rp.id = rr.rate_plan_id', 'left')
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->whereNotIn('r.status', ['Cancelled', 'No-Show'])
            ->where('r.check_in_date <=', $ytdEnd)
            ->where('r.check_out_date >=', $ytdStart)
            ->get()
            ->getResultArray();

        // Pull YTD Folio transactions by reservation_id to compute actual Room, Food, Beverage, Laundry, Tax, Debit, Credit
        $folioRows = $db->table('pms_folios f')
            ->select('f.reservation_id, f.total_amount, f.tax_amount, f.discount_amount, DATE(f.created_at) AS tx_date,
                tt.code AS tx_code, tt.type AS tx_type')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->where('f.deleted_at', null)
            ->where('DATE(f.created_at) >=', $ytdStart)
            ->where('DATE(f.created_at) <=', $ytdEnd)
            ->get()
            ->getResultArray();

        $folioByRes = [];
        foreach ($folioRows as $f) {
            $rid    = (int) $f['reservation_id'];
            $txDate = (string) ($f['tx_date'] ?? '');
            $isMtd  = ($txDate >= $mtdStart && $txDate <= $mtdEnd);
            $txCode = strtoupper((string) ($f['tx_code'] ?? ''));
            $txType = strtoupper((string) ($f['tx_type'] ?? 'DEBIT'));
            $tot    = (float) ($f['total_amount'] ?? 0);
            $tax    = (float) ($f['tax_amount'] ?? 0);
            $net    = round($tot - $tax, 2);

            if (! isset($folioByRes[$rid])) {
                $folioByRes[$rid] = [
                    'mtd' => ['room' => 0.0, 'food' => 0.0, 'bev' => 0.0, 'laundry' => 0.0, 'tax' => 0.0, 'debit' => 0.0, 'credit' => 0.0],
                    'ytd' => ['room' => 0.0, 'food' => 0.0, 'bev' => 0.0, 'laundry' => 0.0, 'tax' => 0.0, 'debit' => 0.0, 'credit' => 0.0],
                ];
            }

            $scopes = $isMtd ? ['mtd', 'ytd'] : ['ytd'];
            foreach ($scopes as $sc) {
                if ($txType === 'CREDIT') {
                    $folioByRes[$rid][$sc]['credit'] += $tot;
                } else {
                    $folioByRes[$rid][$sc]['debit'] += $tot;
                    $folioByRes[$rid][$sc]['tax']   += $tax;
                    if (in_array($txCode, ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP', 'ROOM_CONTRACT', 'EXTRA_BED', 'LATE_CO', 'EARLY_CI', 'ROOM_OTHER'], true)) {
                        $folioByRes[$rid][$sc]['room'] += $net;
                    } elseif (str_starts_with($txCode, 'BEV_') || $txCode === 'MINIBAR_BEV') {
                        $folioByRes[$rid][$sc]['bev'] += $net;
                    } elseif (in_array($txCode, ['FNB', 'FNB_RESTAURANT', 'FNB_RS', 'FNB_LOUNGE', 'FNB_BANQUET', 'MINIBAR', 'MINIBAR_FOOD'], true)) {
                        $folioByRes[$rid][$sc]['food'] += $net;
                    } elseif (str_starts_with($txCode, 'LAUNDRY')) {
                        $folioByRes[$rid][$sc]['laundry'] += $net;
                    }
                }
            }
        }

        // Seed standard Segment catalog when dim === 'segment' (just like Screenshot 5)
        $rows = [];
        $makeBlankRow = static fn (string $code, string $name, string $group): array => [
            'code'       => $code,
            'name'       => $name,
            'group_name' => $group,
            'mtd'        => [
                'room_nights' => 0, 'room_count' => 0, 'pax' => 0, 'child' => 0, 'stays' => 0,
                'room_rev' => 0.0, 'total_rev' => 0.0, 'discount' => 0.0, 'tax_service' => 0.0,
                'debit' => 0.0, 'credit' => 0.0, 'food' => 0.0, 'beverage' => 0.0, 'laundry' => 0.0,
            ],
            'ytd'        => [
                'room_nights' => 0, 'room_count' => 0, 'pax' => 0, 'child' => 0, 'stays' => 0,
                'room_rev' => 0.0, 'total_rev' => 0.0, 'discount' => 0.0, 'tax_service' => 0.0,
                'debit' => 0.0, 'credit' => 0.0, 'food' => 0.0, 'beverage' => 0.0, 'laundry' => 0.0,
            ],
        ];

        if ($dim === 'segment') {
            $stdSegments = [
                'COM'  => ['Compliment', 'Compliment'],
                'FCOR' => ['TRA - Corporate', 'TRANSIENT'],
                'FGOV' => ['TRA - Government', 'TRANSIENT'],
                'FOTA' => ['TRA - Online Travel Agent', 'TRANSIENT'],
                'FOTH' => ['TRA - Others Transient', 'TRANSIENT'],
                'FRET' => ['TRA - Retail / Walk-In', 'TRANSIENT'],
                'FTAG' => ['TRA - Travel Agent', 'TRANSIENT'],
                'GCOR' => ['GRP - Corporate Segment', 'GROUP'],
                'GGOV' => ['GRP - Government Segment', 'GROUP'],
                'GOTH' => ['GRP - Others', 'GROUP'],
                'GTAG' => ['GRP - Travel Agent', 'GROUP'],
                'HU'   => ['HOUSE USE', 'HOUSE USE'],
                'IWEB' => ['TRA - Direct Website', 'TRANSIENT'],
            ];
            foreach ($stdSegments as $sCode => [$sName, $sGrp]) {
                $rows[$sCode] = $makeBlankRow($sCode, $sName, $sGrp);
            }
        }

        // Count rooms per reservation to allocate reservation-level folio totals cleanly
        $roomCountByRes = [];
        foreach ($resRooms as $rr) {
            $rid = (int) $rr['reservation_id'];
            $roomCountByRes[$rid] = ($roomCountByRes[$rid] ?? 0) + 1;
        }

        $nextAfterMtd = date('Y-m-d', strtotime($mtdEnd . ' +1 day'));
        $nextAfterYtd = date('Y-m-d', strtotime($ytdEnd . ' +1 day'));
        $resAllocatedMtd = [];
        $resAllocatedYtd = [];

        foreach ($resRooms as $rr) {
            [$dCode, $dName, $dGroup] = $this->resolveDimensionKey($dim, $rr);
            if (! isset($rows[$dCode])) {
                $rows[$dCode] = $makeBlankRow($dCode, $dName, $dGroup);
            }

            $ci  = (string) ($rr['check_in_date'] ?? '');
            $co  = (string) ($rr['check_out_date'] ?? '');
            $rid = (int) $rr['reservation_id'];
            $rDiv = max(1, (int) ($roomCountByRes[$rid] ?? 1));
            $ppn  = (float) ($rr['price_per_night'] ?? 0);
            $discShare = round(((float) ($rr['discount_amount'] ?? 0)) / $rDiv, 2);

            // Overlap nights for MTD and YTD
            $mtdOStart = max(strtotime($mtdStart), strtotime($ci));
            $mtdOEnd   = min(strtotime($nextAfterMtd), strtotime($co));
            $mtdNights = ($mtdOEnd > $mtdOStart) ? (int) round(($mtdOEnd - $mtdOStart) / 86400) : 0;

            $ytdOStart = max(strtotime($ytdStart), strtotime($ci));
            $ytdOEnd   = min(strtotime($nextAfterYtd), strtotime($co));
            $ytdNights = ($ytdOEnd > $ytdOStart) ? (int) round(($ytdOEnd - $ytdOStart) / 86400) : 0;

            $fMtd = $folioByRes[$rid]['mtd'] ?? null;
            $fYtd = $folioByRes[$rid]['ytd'] ?? null;

            if ($mtdNights > 0) {
                $rows[$dCode]['mtd']['room_nights'] += $mtdNights;
                $rows[$dCode]['mtd']['room_count']  += 1;
                $rows[$dCode]['mtd']['stays']       += 1;
                $rows[$dCode]['mtd']['pax']         += (int) ($rr['adults'] ?? 1);
                $rows[$dCode]['mtd']['child']       += (int) ($rr['children'] ?? 0);
                $rows[$dCode]['mtd']['discount']    += $discShare;

                if ($fMtd && $fMtd['room'] > 0) {
                    $rows[$dCode]['mtd']['room_rev']    += round($fMtd['room'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['food']        += round($fMtd['food'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['beverage']    += round($fMtd['bev'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['laundry']     += round($fMtd['laundry'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['tax_service'] += round($fMtd['tax'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['debit']       += round($fMtd['debit'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['credit']      += round($fMtd['credit'] / $rDiv, 2);
                    $rows[$dCode]['mtd']['total_rev']   += round(($fMtd['debit'] - $fMtd['tax']) / $rDiv, 2);
                } else {
                    $estRev = round($mtdNights * $ppn, 2);
                    $rows[$dCode]['mtd']['room_rev']  += $estRev;
                    $rows[$dCode]['mtd']['total_rev'] += $estRev;
                }
            }

            if ($ytdNights > 0) {
                $rows[$dCode]['ytd']['room_nights'] += $ytdNights;
                $rows[$dCode]['ytd']['room_count']  += 1;
                $rows[$dCode]['ytd']['stays']       += 1;
                $rows[$dCode]['ytd']['pax']         += (int) ($rr['adults'] ?? 1);
                $rows[$dCode]['ytd']['child']       += (int) ($rr['children'] ?? 0);
                $rows[$dCode]['ytd']['discount']    += $discShare;

                if ($fYtd && $fYtd['room'] > 0) {
                    $rows[$dCode]['ytd']['room_rev']    += round($fYtd['room'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['food']        += round($fYtd['food'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['beverage']    += round($fYtd['bev'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['laundry']     += round($fYtd['laundry'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['tax_service'] += round($fYtd['tax'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['debit']       += round($fYtd['debit'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['credit']      += round($fYtd['credit'] / $rDiv, 2);
                    $rows[$dCode]['ytd']['total_rev']   += round(($fYtd['debit'] - $fYtd['tax']) / $rDiv, 2);
                } else {
                    $estRev = round($ytdNights * $ppn, 2);
                    $rows[$dCode]['ytd']['room_rev']  += $estRev;
                    $rows[$dCode]['ytd']['total_rev'] += $estRev;
                }
            }
        }

        // Compute derived averages & Grand Total
        $grand = $makeBlankRow('TOTAL', 'Grand Total', '');
        ksort($rows);

        foreach ($rows as &$r) {
            foreach (['mtd', 'ytd'] as $p) {
                $rn = max(0, (int) $r[$p]['room_nights']);
                $st = max(0, (int) $r[$p]['stays']);
                $r[$p]['avg_room_rev']  = $rn > 0 ? round($r[$p]['room_rev'] / $rn, 2) : 0.0;
                $r[$p]['avg_room_rate'] = $rn > 0 ? round(($r[$p]['room_rev'] + $r[$p]['discount']) / $rn, 2) : 0.0;
                $r[$p]['los']           = $st > 0 ? round($rn / $st, 2) : 0.0;

                foreach (['room_nights', 'room_count', 'pax', 'child', 'stays', 'room_rev', 'total_rev', 'discount', 'tax_service', 'debit', 'credit', 'food', 'beverage', 'laundry'] as $k) {
                    $grand[$p][$k] += $r[$p][$k];
                }
            }
        }
        unset($r);

        foreach (['mtd', 'ytd'] as $p) {
            $rn = max(0, (int) $grand[$p]['room_nights']);
            $st = max(0, (int) $grand[$p]['stays']);
            $grand[$p]['avg_room_rev']  = $rn > 0 ? round($grand[$p]['room_rev'] / $rn, 2) : 0.0;
            $grand[$p]['avg_room_rate'] = $rn > 0 ? round(($grand[$p]['room_rev'] + $grand[$p]['discount']) / $rn, 2) : 0.0;
            $grand[$p]['los']           = $st > 0 ? round($rn / $st, 2) : 0.0;
        }

        return view('reports/segment_production', array_merge($this->viewData, [
            'title'      => ld('App.rpt_segment_title'),
            'dim'        => $dim,
            'month'      => $month,
            'year'       => $year,
            'prev_month' => (int) date('n', $prevTs),
            'prev_year'  => (int) date('Y', $prevTs),
            'next_month' => (int) date('n', $nextTs),
            'next_year'  => (int) date('Y', $nextTs),
            'cur_month'  => (int) date('n', strtotime($bizDate)),
            'cur_year'   => (int) date('Y', strtotime($bizDate)),
            'rows'       => array_values($rows),
            'grand'      => $grand,
        ]));
    }

    private function resolveDimensionKey(string $dim, array $rr): array
    {
        if ($dim === 'company') {
            $code = trim((string) ($rr['fo_co_code'] ?? ''));
            $name = trim((string) ($rr['fo_co_name'] ?: ($rr['company_name'] ?: ($rr['guest_company'] ?: 'Individual / Walk-In'))));
            $grp  = ! empty($rr['fo_co_segment']) ? strtoupper((string) $rr['fo_co_segment']) : (! empty($rr['is_group']) ? 'GROUP' : 'INDIVIDUAL');
            return [$code !== '' ? $code : strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 8) ?: 'INDV'), $name, $grp];
        }

        if ($dim === 'nationality') {
            $nat = trim((string) ($rr['nationality'] ?: 'Indonesia'));
            return [strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $nat), 0, 3) ?: 'UNK'), $nat, 'NATIONALITY'];
        }

        if ($dim === 'source') {
            $src = trim((string) ($rr['source'] ?: 'Direct'));
            return [strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $src), 0, 6) ?: 'SRC'), $src, ! empty($rr['is_group']) ? 'GROUP' : 'TRANSIENT'];
        }

        if ($dim === 'room_type') {
            $code = trim((string) ($rr['rt_code'] ?: 'RT'));
            $name = trim((string) ($rr['rt_name'] ?: 'Unknown Type'));
            return [$code, $name, 'ROOM TYPE'];
        }

        if ($dim === 'room') {
            $num  = trim((string) ($rr['room_number'] ?: 'UNASSIGNED'));
            $name = $num === 'UNASSIGNED' ? 'Unassigned Room' : ('Room ' . $num);
            return [$num, $name, (string) ($rr['rt_code'] ?: 'ROOM')];
        }

        if ($dim === 'rate') {
            $code = trim((string) ($rr['rate_code'] ?: ($rr['rp_code'] ?: 'CUSTOM')));
            $name = trim((string) ($rr['rate_name'] ?: ($rr['rp_name'] ?: 'Custom Rate')));
            return [$code, $name, (string) ($rr['rp_code'] ?: 'RATE')];
        }

        // Default: Market Segment (VHP Standard Codes)
        $rpCode  = strtoupper((string) ($rr['rp_code'] ?? ''));
        $isGroup = ! empty($rr['is_group']);
        $src     = strtolower((string) ($rr['source'] ?? ''));
        $coSeg   = strtolower((string) ($rr['fo_co_segment'] ?? ''));

        if (str_contains($rpCode, 'COMP')) {
            return ['COM', 'Compliment', 'Compliment'];
        }
        if (str_contains($rpCode, 'HU') || str_contains($rpCode, 'HOUSE')) {
            return ['HU', 'HOUSE USE', 'HOUSE USE'];
        }

        if ($isGroup) {
            if (str_contains($coSeg, 'gov') || str_contains($src, 'gov')) {
                return ['GGOV', 'GRP - Government Segment', 'GROUP'];
            }
            if (str_contains($coSeg, 'travel') || str_contains($coSeg, 'agent') || str_contains($src, 'agent')) {
                return ['GTAG', 'GRP - Travel Agent', 'GROUP'];
            }
            if (str_contains($coSeg, 'corp') || str_contains($src, 'corp') || ! empty($rr['company_name']) || ! empty($rr['fo_company_id'])) {
                return ['GCOR', 'GRP - Corporate Segment', 'GROUP'];
            }
            return ['GOTH', 'GRP - Others', 'GROUP'];
        }

        if (str_contains($src, 'ota') || str_contains($src, 'traveloka') || str_contains($src, 'agoda') || str_contains($src, 'booking') || str_contains($src, 'tiket') || str_contains($src, 'trip')) {
            return ['FOTA', 'TRA - Online Travel Agent', 'TRANSIENT'];
        }
        if (str_contains($coSeg, 'gov') || str_contains($src, 'gov')) {
            return ['FGOV', 'TRA - Government', 'TRANSIENT'];
        }
        if (str_contains($coSeg, 'travel') || str_contains($coSeg, 'agent') || str_contains($src, 'agent')) {
            return ['FTAG', 'TRA - Travel Agent', 'TRANSIENT'];
        }
        if (str_contains($coSeg, 'corp') || str_contains($src, 'corp') || ! empty($rr['company_name']) || ! empty($rr['fo_company_id'])) {
            return ['FCOR', 'TRA - Corporate', 'TRANSIENT'];
        }
        if (str_contains($src, 'web')) {
            return ['IWEB', 'TRA - Direct Website', 'TRANSIENT'];
        }
        if (str_contains($src, 'walk') || str_contains($src, 'phone') || str_contains($src, 'direct') || str_contains($src, 'whatsapp')) {
            return ['FRET', 'TRA - Retail / Walk-In', 'TRANSIENT'];
        }

        return ['FOTH', 'TRA - Others Transient', 'TRANSIENT'];
    }
}
