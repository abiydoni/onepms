<?php

namespace App\Controllers;

class DashboardController extends BaseController
{
    public function hotelNews()
    {
        return view('dashboard/hotel_news', $this->viewData);
    }

    public function globalEvent()
    {
        return view('dashboard/global_event', $this->viewData);
    }

    public function policyUpdate()
    {
        return view('dashboard/policy_update', $this->viewData);
    }

    public function roomStatistics()
    {
        return view('dashboard/room_statistics', $this->viewData);
    }

    public function revenueStats()
    {
        return view('dashboard/revenue_stats', $this->viewData);
    }

    public function occupancyRate()
    {
        return view('dashboard/occupancy_rate', $this->viewData);
    }

    public function dailyChart()
    {
        return view('dashboard/daily_chart', $this->viewData);
    }

    public function monthlyTrend()
    {
        return view('dashboard/monthly_trend', $this->viewData);
    }
}
