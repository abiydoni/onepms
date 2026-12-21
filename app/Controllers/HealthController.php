<?php

namespace App\Controllers;

use App\Libraries\SystemTelemetryService;
use CodeIgniter\Controller;

class HealthController extends Controller
{
    /**
     * Public JSON health check endpoint (GET /health)
     * Can be polled by external monitors (UptimeRobot, Cloudflare, Cron) to record real SLA history.
     */
    public function index()
    {
        $telemetry = new SystemTelemetryService();
        $ping      = $telemetry->recordHealthPing('external_endpoint');

        $httpCode = $ping['status'] === 'DOWN' ? 503 : 200;

        return $this->response
            ->setStatusCode($httpCode)
            ->setJSON([
                'status'      => $ping['status'],
                'db_ok'       => $ping['db_ok'],
                'writable_ok' => $ping['writable_ok'],
                'latency_ms'  => $ping['latency_ms'],
                'checked_at'  => $ping['checked_at'],
            ]);
    }
}

