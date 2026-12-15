<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        // Debug: Cek apakah session tersimpan
        $userId = session('pms_user_id');
        
        if (! $userId) {
            $company     = [];
            $propSetting = [];
            $roomCount   = 0;

            try {
                $db      = \Config\Database::connect();
                $company = $db->table('pms_companies')
                    ->where('deleted_at', null)
                    ->where('is_active', 1)
                    ->orderBy('is_default', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->limit(1)
                    ->get()
                    ->getRowArray() ?: [];

                $propSetting = $db->table('pms_property_settings ps')
                    ->select('ps.business_date, ps.check_in_time, ps.check_out_time, b.name AS branch_name')
                    ->join('pms_branches b', 'b.id = ps.branch_id', 'left')
                    ->orderBy('b.is_main', 'DESC')
                    ->orderBy('ps.id', 'ASC')
                    ->limit(1)
                    ->get()
                    ->getRowArray() ?: [];

                $roomCount = (int) $db->table('pms_rooms')
                    ->where('deleted_at', null)
                    ->where('is_active', 1)
                    ->countAllResults();
            } catch (\Throwable $e) {
                // Keep login screen accessible even before setup/DB readiness
            }

            return view('welcome_message', [
                'company'       => $company,
                'branch_name'   => $propSetting['branch_name'] ?? 'Main Property',
                'business_date' => $propSetting['business_date'] ?? date('Y-m-d'),
                'ci_time'       => $propSetting['check_in_time'] ?? ($company['check_in_time'] ?? '14:00:00'),
                'co_time'       => $propSetting['check_out_time'] ?? ($company['check_out_time'] ?? '12:00:00'),
                'room_count'    => $roomCount,
            ]);
        }
        $this->viewData['dash'] = $this->buildDashboardData();
        return view('dashboard', $this->viewData);
    }

    /**
     * Build 100% live database-driven Executive Hotel Dashboard metrics,
     * room availability by type, meeting rooms, HK/F&B inventory alerts,
     * 14-day occupancy/ADR growth series, 7-day departmental revenue chart,
     * booking source mix, and today's FO movements anchored to Business Date.
     */
    private function buildDashboardData(): array
    {
        $db      = \Config\Database::connect();
        $bizDate = $this->getBusinessDate();
        $mtdFrom = date('Y-m-01', strtotime($bizDate));

        // ---------------------------------------------------------------------
        // 1. ROOM INVENTORY & STATUS BREAKDOWN
        // ---------------------------------------------------------------------
        $rooms = $db->table('pms_rooms r')
            ->select('r.id, r.room_number, r.room_type_id, r.floor, rs.code AS status_code, rs.name AS status_name, rs.color AS status_color, rs.is_sellable, rt.code AS type_code, rt.name AS type_name, rt.base_price')
            ->join('pms_room_statuses rs', 'rs.id = r.status_id', 'left')
            ->join('pms_room_types rt', 'rt.id = r.room_type_id', 'left')
            ->where('r.deleted_at', null)
            ->where('r.is_active', 1)
            ->orderBy('rt.sort_order', 'ASC')
            ->orderBy('r.room_number', 'ASC')
            ->get()->getResultArray();

        $totalRooms = count($rooms);
        $statusCounts = [
            'VR'  => 0, 'VC' => 0, 'VD' => 0,
            'OR'  => 0, 'OC' => 0, 'OD' => 0,
            'OOO' => 0, 'OOI' => 0,
        ];
        $byRoomType = [];

        foreach ($rooms as $rm) {
            $sc  = strtoupper((string) ($rm['status_code'] ?: 'VD'));
            $tid = (int) ($rm['room_type_id'] ?? 0);
            if (isset($statusCounts[$sc])) {
                $statusCounts[$sc]++;
            }
            if (! isset($byRoomType[$tid])) {
                $byRoomType[$tid] = [
                    'room_type_id' => $tid,
                    'code'         => (string) ($rm['type_code'] ?: 'RM'),
                    'name'         => (string) ($rm['type_name'] ?: 'Standard'),
                    'base_price'   => (float) ($rm['base_price'] ?? 0),
                    'total'        => 0,
                    'vr'           => 0,
                    'vc_vd'        => 0,
                    'occupied'     => 0,
                    'ooo_ooi'      => 0,
                    'arrivals'     => 0,
                ];
            }
            $byRoomType[$tid]['total']++;
            if ($sc === 'VR') {
                $byRoomType[$tid]['vr']++;
            } elseif (in_array($sc, ['VC', 'VD'], true)) {
                $byRoomType[$tid]['vc_vd']++;
            } elseif (in_array($sc, ['OR', 'OC', 'OD'], true)) {
                $byRoomType[$tid]['occupied']++;
            } elseif (in_array($sc, ['OOO', 'OOI'], true)) {
                $byRoomType[$tid]['ooo_ooi']++;
            }
        }

        // Active Checked-In rooms & guests (live In-House truth from reservations)
        $inHouseRows = $db->table('pms_reservation_rooms rr')
            ->select('rr.id, rr.room_id, rr.room_type_id, rr.price_per_night, rr.adults, rr.children, r.id AS reservation_id, r.booking_code, r.check_in_date, r.check_out_date, r.discount_amount')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('r.deleted_at', null)
            ->where('rr.deleted_at', null)
            ->where('r.status', 'Checked-In')
            ->get()->getResultArray();

        $inHouseRoomsCount = count($inHouseRows);
        $inHouseGuests     = 0;
        $inHouseRateSum    = 0.0;
        foreach ($inHouseRows as $ih) {
            $inHouseGuests  += (int) ($ih['adults'] ?? 1) + (int) ($ih['children'] ?? 0);
            $inHouseRateSum += (float) ($ih['price_per_night'] ?? 0);
        }

        // Expected Arrivals today by room_type_id
        $arrivalTodayRows = $db->table('pms_reservation_rooms rr')
            ->select('rr.room_type_id, COUNT(*) AS cnt')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('r.deleted_at', null)
            ->where('rr.deleted_at', null)
            ->where('r.status', 'Reserved')
            ->where('r.check_in_date', $bizDate)
            ->groupBy('rr.room_type_id')
            ->get()->getResultArray();
        $expArrivalsRooms = 0;
        foreach ($arrivalTodayRows as $ar) {
            $tid = (int) ($ar['room_type_id'] ?? 0);
            $cnt = (int) $ar['cnt'];
            $expArrivalsRooms += $cnt;
            if (isset($byRoomType[$tid])) {
                $byRoomType[$tid]['arrivals'] = $cnt;
            }
        }

        // Expected Departures today
        $expDeparturesRooms = (int) $db->table('pms_reservation_rooms rr')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('r.deleted_at', null)
            ->where('rr.deleted_at', null)
            ->where('r.status', 'Checked-In')
            ->where('r.check_out_date', $bizDate)
            ->countAllResults();

        $oooOoiCount    = $statusCounts['OOO'] + $statusCounts['OOI'];
        $sellableRooms  = max(1, $totalRooms - $oooOoiCount);
        $occupiedRooms  = max($inHouseRoomsCount, $statusCounts['OR'] + $statusCounts['OC'] + $statusCounts['OD']);
        $vacantReady    = $statusCounts['VR'];
        $dirtyRooms     = $statusCounts['VD'] + $statusCounts['OD'];
        $occupancyPct   = $totalRooms > 0 ? round(min(100.0, ($occupiedRooms / $sellableRooms) * 100), 1) : 0.0;

        // ---------------------------------------------------------------------
        // 2. TODAY & MTD REVENUE + ADR + REVPAR
        // ---------------------------------------------------------------------
        $revTodayRow = $db->table('pms_folios f')
            ->select('SUM(f.total_amount) AS gross_rev')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->where('f.deleted_at', null)
            ->where('tt.type', 'DEBIT')
            ->whereNotIn('tt.code', ['REFUND', 'PAID_OUT'])
            ->where('DATE(f.created_at)', $bizDate)
            ->get()->getRowArray();
        $folioRevToday = (float) ($revTodayRow['gross_rev'] ?? 0);

        $fnbDirectTodayRow = $db->table('pms_fnb_orders')
            ->select('SUM(total_amount) AS sum_amt, COUNT(*) AS cnt')
            ->where('deleted_at', null)
            ->where('order_date', $bizDate)
            ->where('payment_status !=', 'Void')
            ->where('payment_status !=', 'Room Charge') // Room Charge already in pms_folios
            ->get()->getRowArray();
        $fnbDirectToday = (float) ($fnbDirectTodayRow['sum_amt'] ?? 0);
        $totalRevToday  = round($folioRevToday + $fnbDirectToday, 2);

        $revMtdRow = $db->table('pms_folios f')
            ->select('SUM(f.total_amount) AS gross_rev')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->where('f.deleted_at', null)
            ->where('tt.type', 'DEBIT')
            ->whereNotIn('tt.code', ['REFUND', 'PAID_OUT'])
            ->where('DATE(f.created_at) >=', $mtdFrom)
            ->where('DATE(f.created_at) <=', $bizDate)
            ->get()->getRowArray();
        $fnbMtdRow = $db->table('pms_fnb_orders')
            ->select('SUM(total_amount) AS sum_amt')
            ->where('deleted_at', null)
            ->where('order_date >=', $mtdFrom)
            ->where('order_date <=', $bizDate)
            ->where('payment_status !=', 'Void')
            ->where('payment_status !=', 'Room Charge')
            ->get()->getRowArray();
        $totalRevMtd = round((float) ($revMtdRow['gross_rev'] ?? 0) + (float) ($fnbMtdRow['sum_amt'] ?? 0), 2);

        $adrToday    = $inHouseRoomsCount > 0 ? round($inHouseRateSum / $inHouseRoomsCount, 0) : 0.0;
        $revParToday = $sellableRooms > 0 ? round($inHouseRateSum / $sellableRooms, 0) : 0.0;

        // ---------------------------------------------------------------------
        // 3. CHART 1: 14-DAY OCCUPANCY % & ADR GROWTH (-7d to +6d Forecast)
        // ---------------------------------------------------------------------
        $occChartLabels = [];
        $occChartPct    = [];
        $occChartRooms  = [];
        $occChartAdr    = [];
        $occChartIsFcst = [];

        $rangeStart = date('Y-m-d', strtotime($bizDate . ' -7 days'));
        $rangeEnd   = date('Y-m-d', strtotime($bizDate . ' +6 days'));

        // Fetch all active reservations overlapping [rangeStart, rangeEnd]
        $overlapRes = $db->table('pms_reservation_rooms rr')
            ->select('r.check_in_date, r.check_out_date, r.status, rr.price_per_night')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('r.deleted_at', null)
            ->where('rr.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In', 'Checked-Out'])
            ->where('r.check_in_date <=', $rangeEnd)
            ->where('r.check_out_date >', $rangeStart)
            ->get()->getResultArray();

        $yesterdayOccPct = 0.0;
        for ($offset = -7; $offset <= 6; $offset++) {
            $d = date('Y-m-d', strtotime($bizDate . ($offset >= 0 ? " +{$offset} days" : " {$offset} days")));
            $cntRooms = 0;
            $sumRate  = 0.0;
            foreach ($overlapRes as $or) {
                if ($or['check_in_date'] <= $d && $or['check_out_date'] > $d) {
                    $cntRooms++;
                    $sumRate += (float) ($or['price_per_night'] ?? 0);
                }
            }
            // For today, align with live occupiedRooms if higher
            if ($offset === 0 && $occupiedRooms > $cntRooms) {
                $cntRooms = $occupiedRooms;
                if ($inHouseRateSum > $sumRate) {
                    $sumRate = $inHouseRateSum;
                }
            }
            $pct = $totalRooms > 0 ? round(min(100.0, ($cntRooms / $sellableRooms) * 100), 1) : 0.0;
            if ($offset === -1) {
                $yesterdayOccPct = $pct;
            }
            $occChartLabels[] = date('d M', strtotime($d)) . ($offset === 0 ? ' *' : '');
            $occChartPct[]    = $pct;
            $occChartRooms[]  = $cntRooms;
            $occChartAdr[]    = $cntRooms > 0 ? round($sumRate / $cntRooms, 0) : 0;
            $occChartIsFcst[] = $offset > 0 ? 1 : 0;
        }
        $occDelta = round($occupancyPct - $yesterdayOccPct, 1);

        // ---------------------------------------------------------------------
        // 4. CHART 2: 7-DAY DEPARTMENTAL REVENUE GROWTH (Room vs F&B vs Other)
        // ---------------------------------------------------------------------
        $revStart7   = date('Y-m-d', strtotime($bizDate . ' -6 days'));
        $revLabels   = [];
        $revRoomSer  = [];
        $revFnbSer   = [];
        $revOtherSer = [];

        $folio7Rows = $db->table('pms_folios f')
            ->select('DATE(f.created_at) AS d, tt.code AS tx_code, SUM(f.total_amount) AS sum_amt')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->where('f.deleted_at', null)
            ->where('tt.type', 'DEBIT')
            ->whereNotIn('tt.code', ['REFUND', 'PAID_OUT'])
            ->where('DATE(f.created_at) >=', $revStart7)
            ->where('DATE(f.created_at) <=', $bizDate)
            ->groupBy('DATE(f.created_at), tt.code')
            ->get()->getResultArray();

        $fnb7Rows = $db->table('pms_fnb_orders')
            ->select('order_date AS d, SUM(total_amount) AS sum_amt')
            ->where('deleted_at', null)
            ->where('payment_status !=', 'Void')
            ->where('payment_status !=', 'Room Charge')
            ->where('order_date >=', $revStart7)
            ->where('order_date <=', $bizDate)
            ->groupBy('order_date')
            ->get()->getResultArray();

        $revBucket = [];
        for ($i = -6; $i <= 0; $i++) {
            $d = date('Y-m-d', strtotime($bizDate . " {$i} days"));
            $revBucket[$d] = ['room' => 0.0, 'fnb' => 0.0, 'other' => 0.0];
        }
        foreach ($folio7Rows as $fr) {
            $d = (string) $fr['d'];
            if (! isset($revBucket[$d])) continue;
            $tc  = strtoupper((string) ($fr['tx_code'] ?? ''));
            $amt = (float) ($fr['sum_amt'] ?? 0);
            if (in_array($tc, ['ROOM_CHARGE', 'ROOM_TRANSIENT', 'ROOM_GROUP', 'EXTRA_BED', 'EARLY_CI', 'LATE_CO'], true)) {
                $revBucket[$d]['room'] += $amt;
            } elseif (in_array($tc, ['FNB', 'FNB_RESTAURANT', 'FNB_RS', 'ROOM_SERVICE'], true)) {
                $revBucket[$d]['fnb'] += $amt;
            } else {
                $revBucket[$d]['other'] += $amt;
            }
        }
        foreach ($fnb7Rows as $fnr) {
            $d = (string) $fnr['d'];
            if (isset($revBucket[$d])) {
                $revBucket[$d]['fnb'] += (float) ($fnr['sum_amt'] ?? 0);
            }
        }
        foreach ($revBucket as $d => $vals) {
            $revLabels[]   = date('d M', strtotime($d));
            $revRoomSer[]  = round($vals['room'], 0);
            $revFnbSer[]   = round($vals['fnb'], 0);
            $revOtherSer[] = round($vals['other'], 0);
        }

        // ---------------------------------------------------------------------
        // 5. CHART 3: BOOKING SOURCE / MARKET SEGMENT MIX (MTD / Active)
        // ---------------------------------------------------------------------
        $srcRows = $db->table('pms_reservations')
            ->select("COALESCE(NULLIF(source, ''), 'Direct') AS src, COUNT(*) AS cnt")
            ->where('deleted_at', null)
            ->whereIn('status', ['Reserved', 'Checked-In', 'Checked-Out'])
            ->groupBy('src')
            ->orderBy('cnt', 'DESC')
            ->limit(6)
            ->get()->getResultArray();
        $sourceLabels = array_map(fn($r) => (string) $r['src'], $srcRows);
        $sourceCounts = array_map(fn($r) => (int) $r['cnt'], $srcRows);

        // ---------------------------------------------------------------------
        // 6. MEETING ROOMS & BANQUET VENUES (pms_venues + pms_banquet_packages)
        // ---------------------------------------------------------------------
        $venues = [];
        if ($db->tableExists('pms_venues')) {
            $venues = $db->table('pms_venues')
                ->where('deleted_at', null)
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->orderBy('name', 'ASC')
                ->get()->getResultArray();
        }
        $pkgCount = $db->tableExists('pms_banquet_packages')
            ? (int) $db->table('pms_banquet_packages')->where('deleted_at', null)->where('is_active', 1)->countAllResults()
            : 0;

        // ---------------------------------------------------------------------
        // 7. HOUSEKEEPING, F&B STOCK, LINEN PAR & APPROVAL ALERTS
        // ---------------------------------------------------------------------
        $hkTasksOpen = $db->tableExists('pms_hk_tasks')
            ? (int) $db->table('pms_hk_tasks')->where('deleted_at', null)->whereIn('status', ['Pending', 'In Progress'])->countAllResults()
            : 0;

        $hkLowStockItems = $db->tableExists('pms_hk_inventory_items')
            ? $db->table('pms_hk_inventory_items')
                ->select('id, code, name, category, current_stock, min_stock, unit')
                ->where('deleted_at', null)
                ->where('is_active', 1)
                ->where('current_stock <= min_stock', null, false)
                ->orderBy('current_stock', 'ASC')
                ->limit(6)
                ->get()->getResultArray()
            : [];

        $linenShortageCount = $db->tableExists('pms_hk_linen_items')
            ? (int) $db->table('pms_hk_linen_items')
                ->where('deleted_at', null)
                ->where('is_active', 1)
                ->where('qty_clean < target_par_level', null, false)
                ->countAllResults()
            : 0;

        $activeBlocksCount = $db->tableExists('pms_room_blocks')
            ? (int) $db->table('pms_room_blocks')->where('deleted_at', null)->where('status', 'Active')->countAllResults()
            : 0;

        // F&B live pulse
        $fnbStats = ['orders_today' => 0, 'sales_today' => 0.0, 'open_bills' => 0, 'kds_active' => 0, 'low_stock' => []];
        if ($db->tableExists('pms_fnb_orders')) {
            $fnRow = $db->table('pms_fnb_orders')
                ->select('COUNT(*) AS cnt, SUM(total_amount) AS sum_amt')
                ->where('deleted_at', null)
                ->where('order_date', $bizDate)
                ->where('payment_status !=', 'Void')
                ->get()->getRowArray();
            $fnbStats['orders_today'] = (int) ($fnRow['cnt'] ?? 0);
            $fnbStats['sales_today']  = (float) ($fnRow['sum_amt'] ?? 0);
            $fnbStats['open_bills']   = (int) $db->table('pms_fnb_orders')->where('deleted_at', null)->where('payment_status', 'Unpaid')->countAllResults();
            $fnbStats['kds_active']   = (int) $db->table('pms_fnb_orders')->where('deleted_at', null)->where('payment_status !=', 'Void')->whereIn('kitchen_status', ['Pending', 'Preparing', 'Ready'])->countAllResults();
        }
        if ($db->tableExists('pms_fnb_ingredients')) {
            $fnbStats['low_stock'] = $db->table('pms_fnb_ingredients')
                ->select('id, code, name, current_stock, min_stock, unit')
                ->where('deleted_at', null)
                ->where('is_active', 1)
                ->where('current_stock <= min_stock', null, false)
                ->orderBy('current_stock', 'ASC')
                ->limit(6)
                ->get()->getResultArray();
        }

        // Pending Approvals & Accounting Watch
        $pendingRebatesL1    = 0;
        $pendingRebatesFinal = 0;
        if ($db->tableExists('pms_folio_rebate_requests')) {
            $pendingRebatesL1    = (int) $db->table('pms_folio_rebate_requests')->where('deleted_at', null)->where('status', 'Pending L1')->countAllResults();
            $pendingRebatesFinal = (int) $db->table('pms_folio_rebate_requests')->where('deleted_at', null)->where('status', 'Pending Final')->countAllResults();
        }
        $draftJournalsToday = $db->tableExists('pms_journal_entries')
            ? (int) $db->table('pms_journal_entries')->where('status', 'DRAFT')->countAllResults()
            : 0;

        // ---------------------------------------------------------------------
        // 8. TODAY'S ARRIVALS / DEPARTURES & RECENT LIVE TRANSACTIONS
        // ---------------------------------------------------------------------
        $todayMovements = $db->table('pms_reservations r')
            ->select("r.id, r.booking_code, r.status, r.check_in_date, r.check_out_date, r.source, r.company_name, r.total_amount, r.balance_amount,
                g.first_name, g.last_name,
                (SELECT GROUP_CONCAT(rm.room_number ORDER BY rm.room_number SEPARATOR ', ')
                    FROM pms_reservation_rooms rr
                    JOIN pms_rooms rm ON rm.id = rr.room_id
                    WHERE rr.reservation_id = r.id AND rr.deleted_at IS NULL) AS room_numbers")
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->where('r.deleted_at', null)
            ->groupStart()
                ->groupStart()->where('r.status', 'Reserved')->where('r.check_in_date <=', $bizDate)->groupEnd()
                ->orGroupStart()->where('r.status', 'Checked-In')->where('r.check_out_date <=', $bizDate)->groupEnd()
            ->groupEnd()
            ->orderBy('r.check_in_date', 'ASC')
            ->limit(10)
            ->get()->getResultArray();

        $recentTransactions = $db->table('pms_folios f')
            ->select('f.id, f.reservation_id, f.description, f.total_amount, f.created_at,
                r.booking_code, g.first_name, g.last_name, rm.room_number,
                tt.code AS tx_code, tt.name AS tx_name, tt.type AS tx_type, u.username AS posted_by')
            ->join('pms_reservations r', 'r.id = f.reservation_id', 'left')
            ->join('pms_guests g', 'g.id = r.guest_id', 'left')
            ->join('pms_rooms rm', 'rm.id = f.room_id', 'left')
            ->join('pms_transaction_types tt', 'tt.id = f.transaction_type_id', 'left')
            ->join('pms_users u', 'u.id = f.created_by', 'left')
            ->where('f.deleted_at', null)
            ->orderBy('f.id', 'DESC')
            ->limit(10)
            ->get()->getResultArray();

        return [
            'business_date'     => $bizDate,
            'kpi'               => [
                'total_rooms'      => $totalRooms,
                'sellable_rooms'   => $sellableRooms,
                'vacant_ready'     => $vacantReady,
                'vacant_dirty'     => $statusCounts['VD'],
                'vacant_clean'     => $statusCounts['VC'],
                'occupied_rooms'   => $occupiedRooms,
                'in_house_guests'  => $inHouseGuests,
                'ooo_ooi'          => $oooOoiCount,
                'dirty_rooms'      => $dirtyRooms,
                'occupancy_pct'    => $occupancyPct,
                'occupancy_delta'  => $occDelta,
                'adr_today'        => $adrToday,
                'revpar_today'     => $revParToday,
                'rev_today'        => $totalRevToday,
                'rev_mtd'          => $totalRevMtd,
                'exp_arrivals'     => $expArrivalsRooms,
                'exp_departures'   => $expDeparturesRooms,
                'pending_rebates'  => $pendingRebatesL1 + $pendingRebatesFinal,
                'pending_reb_l1'   => $pendingRebatesL1,
                'pending_reb_fin'  => $pendingRebatesFinal,
                'draft_journals'   => $draftJournalsToday,
                'hk_tasks_open'    => $hkTasksOpen,
                'linen_shortage'   => $linenShortageCount,
                'active_blocks'    => $activeBlocksCount,
            ],
            'status_counts'     => $statusCounts,
            'by_room_type'      => array_values($byRoomType),
            'venues'            => $venues,
            'banquet_pkg_count' => $pkgCount,
            'hk_low_stock'      => $hkLowStockItems,
            'fnb_stats'         => $fnbStats,
            'today_movements'   => $todayMovements,
            'recent_tx'         => $recentTransactions,
            'charts'            => [
                'occ_labels'    => $occChartLabels,
                'occ_pct'       => $occChartPct,
                'occ_rooms'     => $occChartRooms,
                'occ_adr'       => $occChartAdr,
                'occ_is_fcst'   => $occChartIsFcst,
                'rev_labels'    => $revLabels,
                'rev_room'      => $revRoomSer,
                'rev_fnb'       => $revFnbSer,
                'rev_other'     => $revOtherSer,
                'source_labels' => $sourceLabels,
                'source_counts' => $sourceCounts,
            ],
        ];
    }

    /**
     * Fitur Quick Login untuk testing
     */
    public function loginAsAdmin()
    {
        if (ENVIRONMENT !== 'development') {
            return redirect()->to('/')->with('error', 'Quick login hanya tersedia di mode development.');
        }

        $userModel = new \App\Models\PmsUserModel();
        $admin     = $userModel->where('username', 'admin')->where('is_active', 1)->first();

        if ($admin) {
            $userDetails = $userModel->getUserWithRoles((int) $admin['id']);
            $activeRoles = $userDetails['roles'] ?? [];
            $roleNames   = array_values(array_filter(array_column($activeRoles, 'name')));
            $roleIds     = array_values(array_map('intval', array_column($activeRoles, 'id')));
            session()->regenerate(true);
            session()->set([
                'pms_user_id'       => (int) $admin['id'],
                'pms_user_name'     => $admin['full_name'],
                'pms_user_role'     => ! empty($roleNames) ? implode(' · ', $roleNames) : 'Administrator',
                'pms_user_role_ids' => $roleIds,
                'pms_is_superadmin' => ! empty($userDetails['is_superadmin']),
                'logged_in'         => true,
            ]);
            return redirect()->to('/')->with('success', 'Logged in as Admin');
        }

        return redirect()->to('/')->with('error', 'Admin user not found. Please run seeder.');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/');
    }

    public function setLang($locale)
    {
        $session = service('session');
        $session->set('lang', $locale);
        return redirect()->back();
    }
}
