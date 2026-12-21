<?php

namespace App\Controllers;

class DashboardController extends BaseController
{
    public function hotelNews()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();

        $company = $db->table('pms_companies')
            ->where('deleted_at', null)->where('is_active', 1)
            ->orderBy('is_default', 'DESC')->get()->getRowArray();

        $recentLogs = $db->table('pms_activity_logs')
            ->orderBy('id', 'DESC')->limit(12)->get()->getResultArray();

        $activePromos = $db->table('pms_promos')
            ->where('deleted_at', null)->where('is_active', 1)
            ->orderBy('id', 'DESC')->limit(6)->get()->getResultArray();

        return view('dashboard/hotel_news', array_merge($this->viewData, [
            'businessDate' => $businessDate,
            'company'      => $company,
            'recentLogs'   => $recentLogs,
            'activePromos' => $activePromos,
        ]));
    }

    public function globalEvent()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();

        $upcomingGroup = $db->query(
            "SELECT booking_code, group_name, company_name, status, check_in_date, check_out_date, adults, special_requests
             FROM pms_reservations
             WHERE deleted_at IS NULL AND status IN ('Reserved', 'Checked-In')
             ORDER BY check_in_date ASC
             LIMIT 15"
        )->getResultArray();

        return view('dashboard/global_event', array_merge($this->viewData, [
            'businessDate'  => $businessDate,
            'upcomingGroup' => $upcomingGroup,
        ]));
    }

    public function policyUpdate()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();

        $setting = $db->table('pms_property_settings')->orderBy('id', 'ASC')->get()->getRowArray();
        $taxes   = $db->table('pms_tax_services')->where('deleted_at', null)->where('is_active', 1)->get()->getResultArray();

        return view('dashboard/policy_update', array_merge($this->viewData, [
            'businessDate' => $businessDate,
            'setting'      => $setting,
            'taxes'        => $taxes,
        ]));
    }

    public function roomStatistics()
    {
        return view('dashboard/room_statistics', $this->viewData);
    }

    public function revenueStats()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();
        $monthPrefix  = substr($businessDate, 0, 7);

        $totalRevenue = (float) ($db->query(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM pms_payments WHERE deleted_at IS NULL"
        )->getRowArray()['total'] ?? 0);

        $monthRevenue = (float) ($db->query(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM pms_payments WHERE deleted_at IS NULL AND DATE_FORMAT(payment_date, '%Y-%m') = ?",
            [$monthPrefix]
        )->getRowArray()['total'] ?? 0);

        $todayRevenue = (float) ($db->query(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM pms_payments WHERE deleted_at IS NULL AND DATE(payment_date) = ?",
            [$businessDate]
        )->getRowArray()['total'] ?? 0);

        $otherLabel = pms_t('Lainnya', 'Other');
        $byMethod = $db->query(
            "SELECT COALESCE(pt.name, ?) AS method_name, COUNT(p.id) AS trx_count, COALESCE(SUM(p.amount), 0) AS total_amount
             FROM pms_payments p
             LEFT JOIN pms_payment_types pt ON pt.id = p.payment_type_id
             WHERE p.deleted_at IS NULL
             GROUP BY pt.id, pt.name
             ORDER BY total_amount DESC",
            [$otherLabel]
        )->getResultArray();

        return view('dashboard/revenue_stats', array_merge($this->viewData, [
            'businessDate' => $businessDate,
            'totalRevenue' => $totalRevenue,
            'monthRevenue' => $monthRevenue,
            'todayRevenue' => $todayRevenue,
            'byMethod'     => $byMethod,
        ]));
    }

    public function occupancyRate()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();

        $byStatus = $db->query(
            "SELECT rs.code, rs.name, COUNT(r.id) AS total
             FROM pms_room_statuses rs
             LEFT JOIN pms_rooms r ON r.status_id = rs.id AND r.deleted_at IS NULL AND r.is_active = 1
             GROUP BY rs.id, rs.code, rs.name
             ORDER BY rs.id ASC"
        )->getResultArray();

        $byType = $db->query(
            "SELECT rt.name AS room_type,
                    COUNT(r.id) AS total_rooms,
                    SUM(CASE WHEN rs.code IN ('OD','OC','OR') THEN 1 ELSE 0 END) AS occupied_rooms
             FROM pms_room_types rt
             LEFT JOIN pms_rooms r ON r.room_type_id = rt.id AND r.deleted_at IS NULL AND r.is_active = 1
             LEFT JOIN pms_room_statuses rs ON rs.id = r.status_id
             WHERE rt.deleted_at IS NULL
             GROUP BY rt.id, rt.name
             ORDER BY rt.name ASC"
        )->getResultArray();

        return view('dashboard/occupancy_rate', array_merge($this->viewData, [
            'businessDate' => $businessDate,
            'byStatus'     => $byStatus,
            'byType'       => $byType,
        ]));
    }

    public function dailyChart()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();

        $dailyPayments = $db->query(
            "SELECT DATE(payment_date) AS dt, COALESCE(SUM(amount), 0) AS total
             FROM pms_payments
             WHERE deleted_at IS NULL
             GROUP BY DATE(payment_date)
             ORDER BY dt DESC
             LIMIT 14"
        )->getResultArray();
        $dailyPayments = array_reverse($dailyPayments);

        $dailyCheckins = $db->query(
            "SELECT check_in_date AS dt, COUNT(*) AS total
             FROM pms_reservations
             WHERE deleted_at IS NULL
             GROUP BY check_in_date
             ORDER BY check_in_date DESC
             LIMIT 14"
        )->getResultArray();
        $dailyCheckins = array_reverse($dailyCheckins);

        return view('dashboard/daily_chart', array_merge($this->viewData, [
            'businessDate'  => $businessDate,
            'dailyPayments' => $dailyPayments,
            'dailyCheckins' => $dailyCheckins,
        ]));
    }

    public function monthlyTrend()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();

        $monthlyRevenue = $db->query(
            "SELECT DATE_FORMAT(payment_date, '%Y-%m') AS ym, COALESCE(SUM(amount), 0) AS total
             FROM pms_payments
             WHERE deleted_at IS NULL
             GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
             ORDER BY ym ASC
             LIMIT 12"
        )->getResultArray();

        $monthlyRes = $db->query(
            "SELECT DATE_FORMAT(check_in_date, '%Y-%m') AS ym,
                    COUNT(*) AS total_res,
                    COALESCE(SUM(total_amount), 0) AS total_amount
             FROM pms_reservations
             WHERE deleted_at IS NULL
             GROUP BY DATE_FORMAT(check_in_date, '%Y-%m')
             ORDER BY ym ASC
             LIMIT 12"
        )->getResultArray();

        return view('dashboard/monthly_trend', array_merge($this->viewData, [
            'businessDate'   => $businessDate,
            'monthlyRevenue' => $monthlyRevenue,
            'monthlyRes'     => $monthlyRes,
        ]));
    }

    public function kpiSummary()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();
        $monthPrefix  = substr($businessDate, 0, 7);

        $totalRooms = (int) $db->table('pms_rooms')
            ->where('deleted_at', null)->where('is_active', 1)->countAllResults();

        $occupiedRooms = (int) $db->table('pms_rooms r')
            ->join('pms_room_statuses rs', 'rs.id = r.status_id')
            ->where('r.deleted_at', null)->where('r.is_active', 1)
            ->whereIn('rs.code', ['OD', 'OC', 'OR'])->countAllResults();

        $inHouse = (int) $db->table('pms_reservations')
            ->where('deleted_at', null)->where('status', 'Checked-In')->countAllResults();

        $todayArrivals = (int) $db->table('pms_reservations')
            ->where('deleted_at', null)->where('check_in_date', $businessDate)
            ->whereIn('status', ['Reserved', 'Checked-In'])->countAllResults();

        $todayDepartures = (int) $db->table('pms_reservations')
            ->where('deleted_at', null)->where('check_out_date', $businessDate)
            ->whereIn('status', ['Checked-In', 'Checked-Out'])->countAllResults();

        $monthRevenue = (float) ($db->query(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM pms_payments WHERE deleted_at IS NULL AND DATE_FORMAT(payment_date, '%Y-%m') = ?",
            [$monthPrefix]
        )->getRowArray()['total'] ?? 0);

        $occRate = $totalRooms > 0 ? round(($occupiedRooms / $totalRooms) * 100, 1) : 0.0;
        $adr     = $occupiedRooms > 0 ? round($monthRevenue / max(1, $occupiedRooms), 0) : 0.0;
        $revpar  = $totalRooms > 0 ? round(($adr * $occRate) / 100, 0) : 0.0;

        return view('dashboard/kpi_summary', array_merge($this->viewData, [
            'businessDate'    => $businessDate,
            'totalRooms'      => $totalRooms,
            'occupiedRooms'   => $occupiedRooms,
            'occRate'         => $occRate,
            'inHouse'         => $inHouse,
            'todayArrivals'   => $todayArrivals,
            'todayDepartures' => $todayDepartures,
            'monthRevenue'    => $monthRevenue,
            'adr'             => $adr,
            'revpar'          => $revpar,
        ]));
    }

    public function revenueTarget()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();
        $monthPrefix  = substr($businessDate, 0, 7);

        $roomRev = (float) ($db->query(
            "SELECT COALESCE(SUM(total_amount), 0) AS total FROM pms_reservations WHERE deleted_at IS NULL AND status IN ('Checked-In', 'Checked-Out') AND DATE_FORMAT(check_in_date, '%Y-%m') = ?",
            [$monthPrefix]
        )->getRowArray()['total'] ?? 0);

        $fnbRev = (float) ($db->query(
            "SELECT COALESCE(SUM(total_amount), 0) AS total FROM pms_fnb_orders WHERE deleted_at IS NULL AND payment_status = 'PAID' AND DATE_FORMAT(order_date, '%Y-%m') = ?",
            [$monthPrefix]
        )->getRowArray()['total'] ?? 0);

        $totalCollected = (float) ($db->query(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM pms_payments WHERE deleted_at IS NULL AND DATE_FORMAT(payment_date, '%Y-%m') = ?",
            [$monthPrefix]
        )->getRowArray()['total'] ?? 0);

        $dailyRows = $db->query(
            "SELECT DATE(payment_date) AS dt, COALESCE(SUM(amount), 0) AS total
             FROM pms_payments
             WHERE deleted_at IS NULL AND DATE_FORMAT(payment_date, '%Y-%m') = ?
             GROUP BY DATE(payment_date)
             ORDER BY dt ASC",
            [$monthPrefix]
        )->getResultArray();

        $monthlyTarget = 150000000.0; // Default target Rp 150 Juta / bulan

        return view('dashboard/revenue_target', array_merge($this->viewData, [
            'businessDate'   => $businessDate,
            'monthPrefix'    => $monthPrefix,
            'roomRev'        => $roomRev,
            'fnbRev'         => $fnbRev,
            'totalCollected' => $totalCollected,
            'monthlyTarget'  => $monthlyTarget,
            'dailyRows'      => $dailyRows,
        ]));
    }

    public function departmentScore()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();

        $departments = $db->table('pms_departments')
            ->where('deleted_at', null)->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')->get()->getResultArray();

        $hkTotal = (int) $db->table('pms_hk_tasks')->where('deleted_at', null)->countAllResults();
        $hkDone  = (int) $db->table('pms_hk_tasks')->where('deleted_at', null)->where('status', 'Completed')->countAllResults();

        $fnbTotal = (int) $db->table('pms_fnb_orders')->where('deleted_at', null)->countAllResults();
        $fnbPaid  = (int) $db->table('pms_fnb_orders')->where('deleted_at', null)->where('payment_status', 'PAID')->countAllResults();

        $foTotal = (int) $db->table('pms_reservations')->where('deleted_at', null)->countAllResults();
        $foCi    = (int) $db->table('pms_reservations')->where('deleted_at', null)->whereIn('status', ['Checked-In', 'Checked-Out'])->countAllResults();

        $salesTotal = $db->tableExists('pms_sales_leads')
            ? (int) $db->table('pms_sales_leads')->where('deleted_at', null)->countAllResults() : 0;
        $salesWon   = $db->tableExists('pms_sales_leads')
            ? (int) $db->table('pms_sales_leads')->where('deleted_at', null)->where('stage', 'WON')->countAllResults() : 0;

        $engTotal = $db->tableExists('pms_eng_work_orders')
            ? (int) $db->table('pms_eng_work_orders')->where('deleted_at', null)->countAllResults() : 0;
        $engDone  = $db->tableExists('pms_eng_work_orders')
            ? (int) $db->table('pms_eng_work_orders')->where('deleted_at', null)->where('status', 'COMPLETED')->countAllResults() : 0;

        $hrTotal = $db->tableExists('pms_hr_employees')
            ? (int) $db->table('pms_hr_employees')->where('deleted_at', null)->where('employment_status', 'ACTIVE')->countAllResults() : 0;
        $hrPresent = $db->tableExists('pms_hr_attendances')
            ? (int) $db->table('pms_hr_attendances')->where('attendance_date', $businessDate)->whereIn('status', ['PRESENT', 'LATE'])->countAllResults() : 0;

        $acctTotal = $db->tableExists('pms_journal_entries')
            ? (int) $db->table('pms_journal_entries')->where('status !=', 'VOIDED')->countAllResults() : 0;
        $acctPosted = $db->tableExists('pms_journal_entries')
            ? (int) $db->table('pms_journal_entries')->where('status', 'POSTED')->countAllResults() : 0;

        return view('dashboard/department_score', array_merge($this->viewData, [
            'businessDate' => $businessDate,
            'departments'  => $departments,
            'metrics'      => [
                'hk'    => ['total' => $hkTotal, 'done' => $hkDone],
                'fnb'   => ['total' => $fnbTotal, 'done' => $fnbPaid],
                'fo'    => ['total' => $foTotal, 'done' => $foCi],
                'sales' => ['total' => $salesTotal, 'done' => $salesWon],
                'eng'   => ['total' => $engTotal, 'done' => $engDone],
                'hrd'   => ['total' => $hrTotal, 'done' => $hrPresent],
                'acct'  => ['total' => $acctTotal, 'done' => $acctPosted],
            ],
        ]));
    }

    public function todayEvents()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();

        $arrivals = $db->query(
            "SELECT r.booking_code, r.status, r.check_in_date, r.check_out_date, r.adults, r.children, r.special_requests,
                    TRIM(CONCAT(COALESCE(g.title,''), ' ', COALESCE(g.first_name,''), ' ', COALESCE(g.last_name,''))) AS guest_name,
                    g.phone
             FROM pms_reservations r
             LEFT JOIN pms_guests g ON g.id = r.guest_id
             WHERE r.deleted_at IS NULL AND r.check_in_date = ?
             ORDER BY r.id DESC",
            [$businessDate]
        )->getResultArray();

        $departures = $db->query(
            "SELECT r.booking_code, r.status, r.check_in_date, r.check_out_date, r.balance_amount,
                    TRIM(CONCAT(COALESCE(g.title,''), ' ', COALESCE(g.first_name,''), ' ', COALESCE(g.last_name,''))) AS guest_name,
                    g.phone
             FROM pms_reservations r
             LEFT JOIN pms_guests g ON g.id = r.guest_id
             WHERE r.deleted_at IS NULL AND r.check_out_date = ?
             ORDER BY r.id DESC",
            [$businessDate]
        )->getResultArray();

        return view('dashboard/today_events', array_merge($this->viewData, [
            'businessDate' => $businessDate,
            'arrivals'     => $arrivals,
            'departures'   => $departures,
        ]));
    }

    public function vipArrivals()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();

        $vipReservations = $db->query(
            "SELECT r.booking_code, r.status, r.check_in_date, r.check_out_date, r.special_requests, r.checkin_remark,
                    TRIM(CONCAT(COALESCE(g.title,''), ' ', COALESCE(g.first_name,''), ' ', COALESCE(g.last_name,''))) AS guest_name,
                    g.guest_type, g.is_member, g.membership_level, g.company_name, g.phone
             FROM pms_reservations r
             JOIN pms_guests g ON g.id = r.guest_id
             WHERE r.deleted_at IS NULL
               AND r.status IN ('Reserved', 'Checked-In')
               AND (g.guest_type LIKE '%VIP%' OR g.is_member = 1 OR r.special_requests IS NOT NULL)
             ORDER BY r.check_in_date ASC
             LIMIT 30"
        )->getResultArray();

        return view('dashboard/vip_arrivals', array_merge($this->viewData, [
            'businessDate'    => $businessDate,
            'vipReservations' => $vipReservations,
        ]));
    }

    public function meetingSchedule()
    {
        $db           = \Config\Database::connect();
        $businessDate = $this->getBusinessDate();

        $venues = $db->table('pms_venues')
            ->where('deleted_at', null)->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')->get()->getResultArray();

        $groupBookings = $db->query(
            "SELECT r.booking_code, r.group_name, r.company_name, r.status, r.check_in_date, r.check_out_date, r.adults, r.special_requests
             FROM pms_reservations r
             WHERE r.deleted_at IS NULL AND (r.is_group = 1 OR r.group_name IS NOT NULL)
             ORDER BY r.check_in_date DESC
             LIMIT 20"
        )->getResultArray();

        $banquetBookings = $db->tableExists('pms_sales_banquet_bookings')
            ? $db->table('pms_sales_banquet_bookings b')
                ->select('b.*, v.name AS venue_name, beo.beo_no, beo.id AS beo_id')
                ->join('pms_venues v', 'v.id = b.venue_id', 'left')
                ->join('pms_sales_beos beo', 'beo.banquet_booking_id = b.id AND beo.deleted_at IS NULL', 'left')
                ->where('b.deleted_at', null)
                ->whereNotIn('b.status', ['CANCELLED'])
                ->orderBy('b.event_date', 'ASC')
                ->limit(20)
                ->get()->getResultArray()
            : [];

        return view('dashboard/meeting_schedule', array_merge($this->viewData, [
            'businessDate'    => $businessDate,
            'venues'          => $venues,
            'groupBookings'   => $groupBookings,
            'banquetBookings' => $banquetBookings,
        ]));
    }
}
