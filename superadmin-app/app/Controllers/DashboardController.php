<?php

namespace App\Controllers;

class DashboardController extends BaseController
{
    public function index()
    {
        $res = $this->api->get('dashboard');
        if (! $res['ok']) {
            $this->session->setFlashdata('error', $res['message'] ?? 'Gagal memuat data dashboard dari Main PMS API.');
        }

        $d = $res['data'];

        return view('super_admin/dashboard', array_merge($this->viewData, [
            'sa_nav_active'     => 'dashboard',
            'page_title'        => lang('SuperAdmin.title_dashboard'),
            'server'            => $d['server'] ?? [
                'php_version' => '-', 'ci_version' => '-', 'os' => '-', 'sapi' => '-', 'env' => '-',
                'memory_usage_mb' => 0, 'memory_peak_mb' => 0, 'memory_limit' => '-',
                'disk_used_pct' => 0, 'disk_free_gb' => 0, 'disk_total_gb' => 0, 'writable_ok' => false,
            ],
            'os_posture'        => $d['os_posture'] ?? ['warnings' => []],
            'uptime_stats'      => $d['uptime_stats'] ?? ['current_status' => 'DOWN', 'sla_pct' => 0, 'total_checks' => 0, 'avg_latency_ms' => 0],
            'database'          => $d['database'] ?? [
                'name' => '-', 'version' => '-', 'latency_ms' => 0, 'uptime' => '-',
                'connections' => 0, 'running' => 0, 'max_connections' => 1, 'max_used_conn' => 0,
                'conn_usage_pct' => 0, 'buffer_hit_rate' => 0, 'aborted_connects' => 0,
                'questions' => 0, 'slow_queries' => 0, 'table_count' => 0, 'total_mb' => 0, 'est_rows' => 0,
            ],
            'deep_db'           => $d['deep_db'] ?? ['long_queries' => [], 'fragmented_tables' => [], 'pending_migrations' => [], 'migrations_total' => 0, 'migrations_applied' => 0, 'activity_log_rows' => 0, 'activity_log_kb' => 0],
            'app_errors'        => $d['app_errors'] ?? ['today_errors' => 0, 'total_size_kb' => 0, 'file_count' => 0, 'recent_errors' => []],
            'night_audit'       => $d['night_audit'] ?? ['items' => [], 'lagging_count' => 0, 'system_date' => date('Y-m-d')],
            'backup_health'     => $d['backup_health'] ?? ['count' => 0, 'total_mb' => 0, 'total_kb' => 0, 'last' => null, 'age_hours' => null, 'is_stale' => true, 'backups' => []],
            'failed_logins'     => $d['failed_logins'] ?? ['failed_24h' => 0, 'suspicious_ips' => [], 'brute_force' => false],
            'sessions'          => $d['sessions'] ?? ['active_sessions' => 0, 'unique_users' => 0, 'by_property' => [], 'users' => []],
            'ext_checks'        => $d['ext_checks'] ?? [],
            'top_tables'        => $d['top_tables'] ?? [],
            'tenants'           => $d['tenants'] ?? [],
            'total_menu_items'  => $d['total_menu_items'] ?? 0,
            'active_tenants'    => $d['active_tenants'] ?? 0,
            'total_tenants'     => $d['total_tenants'] ?? 0,
            'trial_tenants'     => $d['trial_tenants'] ?? 0,
            'grace_tenants'     => $d['grace_tenants'] ?? 0,
            'int_connected'     => $d['int_connected'] ?? 0,
            'int_total'         => $d['int_total'] ?? 0,
            'int_alerts'        => $d['int_alerts'] ?? [],
            'overdue_invoices'  => $d['overdue_invoices'] ?? [],
            'subscription_paid' => $d['subscription_paid'] ?? 0.0,
            'recent_logs'       => $d['recent_logs'] ?? [],
        ]));
    }
}

