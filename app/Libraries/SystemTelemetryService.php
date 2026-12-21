<?php

namespace App\Libraries;

class SystemTelemetryService
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    /**
     * Record a health ping (throttled to at most 1 DB insert per 60 seconds unless status != UP).
     */
    public function recordHealthPing(string $source = 'dashboard'): array
    {
        $start       = microtime(true);
        $dbOk        = false;
        $writableOk  = is_writable(WRITEPATH);
        $notes       = [];

        try {
            $row  = $this->db->query('SELECT 1 AS ok')->getRowArray();
            $dbOk = ! empty($row['ok']);
        } catch (\Throwable $e) {
            $dbOk    = false;
            $notes[] = 'DB error: ' . substr($e->getMessage(), 0, 120);
        }

        $latencyMs = round((microtime(true) - $start) * 1000, 2);
        if (! $writableOk) {
            $notes[] = 'WRITEPATH not writable';
        }

        $status = 'UP';
        if (! $dbOk) {
            $status = 'DOWN';
        } elseif (! $writableOk || $latencyMs > 1000) {
            $status = 'DEGRADED';
        }

        $now = date('Y-m-d H:i:s');
        $payload = [
            'status'      => $status,
            'db_ok'       => $dbOk ? 1 : 0,
            'writable_ok' => $writableOk ? 1 : 0,
            'latency_ms'  => $latencyMs,
            'source'      => substr($source, 0, 30),
            'notes'       => ! empty($notes) ? implode('; ', $notes) : null,
            'checked_at'  => $now,
        ];

        try {
            if ($dbOk && $this->db->tableExists('sa_health_pings')) {
                $last = $this->db->table('sa_health_pings')
                    ->select('checked_at, status')
                    ->orderBy('id', 'DESC')
                    ->limit(1)
                    ->get()->getRowArray();

                $shouldInsert = true;
                if ($last && $last['status'] === $status) {
                    $elapsed = time() - strtotime((string) $last['checked_at']);
                    if ($elapsed < 60 && $source === 'dashboard') {
                        $shouldInsert = false;
                    }
                }

                if ($shouldInsert) {
                    $this->db->table('sa_health_pings')->insert($payload);
                }
            }
        } catch (\Throwable $e) {
            // Safe fallback before migration runs
        }

        return $payload;
    }

    /**
     * Collect measured uptime & SLA statistics from sa_health_pings (30-day window).
     */
    public function getUptimeStats(): array
    {
        $stats = [
            'current_status' => 'UP',
            'sla_pct'        => null,
            'total_checks'   => 0,
            'up_checks'      => 0,
            'down_checks'    => 0,
            'avg_latency_ms' => 0.0,
            'since'          => null,
            'external_pings' => 0,
        ];

        try {
            $ping = $this->recordHealthPing('dashboard');
            $stats['current_status'] = $ping['status'];

            if ($this->db->tableExists('sa_health_pings')) {
                $sinceDate = date('Y-m-d H:i:s', strtotime('-30 days'));
                $row = $this->db->query(
                    "SELECT COUNT(*) AS total_checks,
                            SUM(CASE WHEN status = 'UP' THEN 1 ELSE 0 END) AS up_checks,
                            SUM(CASE WHEN status = 'DOWN' THEN 1 ELSE 0 END) AS down_checks,
                            SUM(CASE WHEN source = 'external_endpoint' THEN 1 ELSE 0 END) AS external_pings,
                            ROUND(AVG(latency_ms), 1) AS avg_latency,
                            MIN(checked_at) AS first_check
                     FROM sa_health_pings
                     WHERE checked_at >= ?",
                    [$sinceDate]
                )->getRowArray();

                $total = (int) ($row['total_checks'] ?? 0);
                $up    = (int) ($row['up_checks'] ?? 0);

                $stats['total_checks']   = $total;
                $stats['up_checks']      = $up;
                $stats['down_checks']    = (int) ($row['down_checks'] ?? 0);
                $stats['external_pings'] = (int) ($row['external_pings'] ?? 0);
                $stats['avg_latency_ms'] = (float) ($row['avg_latency'] ?? $ping['latency_ms']);
                $stats['since']          = $row['first_check'] ?? null;
                $stats['sla_pct']        = $total > 0 ? round(($up / $total) * 100, 2) : 100.0;
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }

        return $stats;
    }

    /**
     * 1. Application Error Logs (writable/logs/log-*.{log,php})
     */
    public function getAppErrorLogs(): array
    {
        $logDir      = WRITEPATH . 'logs';
        $todayPrefix = 'log-' . date('Y-m-d');
        $todayErrors = 0;
        $totalSizeKb = 0.0;
        $recentErrors = [];

        if (! is_dir($logDir)) {
            return [
                'today_errors'  => 0,
                'total_size_kb' => 0,
                'file_count'    => 0,
                'recent_errors' => [],
            ];
        }

        $files = array_merge(
            glob($logDir . '/log-*.log') ?: [],
            glob($logDir . '/log-*.php') ?: []
        );
        $files = array_values(array_unique($files));
        rsort($files);

        foreach ($files as $f) {
            $totalSizeKb += (filesize($f) ?: 0) / 1024;
        }

        // Parse up to the 3 most recent log files for latest 5 errors & today's error count
        $inspected = array_slice($files, 0, 3);
        foreach ($inspected as $file) {
            $isToday = str_starts_with(basename($file), $todayPrefix);
            $content = @file_get_contents($file);
            if ($content === false || $content === '') {
                continue;
            }

            $lines = preg_split('/\r\n|\r|\n/', $content);
            $fileErrors = [];
            foreach ($lines as $line) {
                if (preg_match('/^(CRITICAL|ERROR|ALERT|EMERGENCY)\s*-\s*(\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2})\s*-->\s*(.+)$/i', trim($line), $m)) {
                    if ($isToday) {
                        $todayErrors++;
                    }
                    $fileErrors[] = [
                        'level'   => strtoupper($m[1]),
                        'time'    => $m[2],
                        'message' => mb_substr(trim($m[3]), 0, 220),
                        'file'    => basename($file),
                    ];
                }
            }

            // Latest first
            $fileErrors = array_reverse($fileErrors);
            foreach ($fileErrors as $err) {
                if (count($recentErrors) < 5) {
                    $recentErrors[] = $err;
                }
            }
        }

        return [
            'today_errors'  => $todayErrors,
            'total_size_kb' => round($totalSizeKb, 1),
            'file_count'    => count($files),
            'recent_errors' => $recentErrors,
        ];
    }

    /**
     * 2. Night Audit & Business Date Status per Property/Branch
     */
    public function getNightAuditStatus(): array
    {
        $today = date('Y-m-d');
        $items = [];
        $laggingCount = 0;

        try {
            if (! $this->db->tableExists('pms_branches')) {
                return ['items' => [], 'lagging_count' => 0, 'system_date' => $today];
            }

            $rows = $this->db->query(
                "SELECT b.id AS branch_id,
                        b.code AS branch_code,
                        b.name AS branch_name,
                        b.is_main,
                        ps.business_date,
                        ps.auto_night_audit,
                        (SELECT MAX(na.created_at)
                         FROM pms_night_audit_logs na
                         WHERE na.branch_id = b.id OR (na.branch_id IS NULL AND b.is_main = 1)
                        ) AS last_audit_at
                 FROM pms_branches b
                 LEFT JOIN pms_property_settings ps ON ps.branch_id = b.id
                 WHERE b.deleted_at IS NULL AND b.is_active = 1
                 ORDER BY b.is_main DESC, b.id ASC"
            )->getResultArray();

            foreach ($rows as $r) {
                $bDate = $r['business_date'] ?: null;
                $daysBehind = null;
                $status = 'UNCONFIGURED';

                if ($bDate) {
                    $diffSec    = strtotime($today) - strtotime($bDate);
                    $daysBehind = (int) floor($diffSec / 86400);
                    if ($daysBehind <= 0) {
                        $status = 'ON_TIME';
                        $daysBehind = 0;
                    } else {
                        $status = 'LAGGING';
                        $laggingCount++;
                    }
                }

                $items[] = [
                    'branch_id'     => (int) $r['branch_id'],
                    'branch_code'   => $r['branch_code'],
                    'branch_name'   => $r['branch_name'],
                    'business_date' => $bDate,
                    'days_behind'   => $daysBehind,
                    'last_audit_at' => $r['last_audit_at'],
                    'status'        => $status,
                ];
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }

        return [
            'items'         => $items,
            'lagging_count' => $laggingCount,
            'system_date'   => $today,
        ];
    }

    /**
     * 3. Backup Age, Size & Staleness (>24 hours warning)
     */
    public function getBackupHealth(): array
    {
        $backupDir = WRITEPATH . 'backups';
        $files     = is_dir($backupDir) ? (glob($backupDir . '/*.sql') ?: []) : [];
        rsort($files);

        $totalBytes = 0;
        $list       = [];
        foreach ($files as $path) {
            $sz = filesize($path) ?: 0;
            $totalBytes += $sz;
            $list[] = [
                'name'       => basename($path),
                'size_kb'    => round($sz / 1024, 1),
                'created_at' => date('Y-m-d H:i:s', filemtime($path)),
                'mtime'      => filemtime($path),
            ];
        }

        $last = $list[0] ?? null;
        $ageHours = $last ? round((time() - $last['mtime']) / 3600, 1) : null;
        $isStale  = ($last === null) || ($ageHours > 24.0);

        return [
            'count'         => count($list),
            'total_mb'      => round($totalBytes / 1048576, 2),
            'total_kb'      => round($totalBytes / 1024, 1),
            'last'          => $last,
            'age_hours'     => $ageHours,
            'is_stale'      => $isStale,
            'backups'       => $list,
        ];
    }

    /**
     * 4. Failed Logins & Suspicious IPs (last 24 hours)
     */
    public function getFailedLoginStats(): array
    {
        $result = [
            'failed_24h'     => 0,
            'suspicious_ips' => [],
            'brute_force'    => false,
        ];

        try {
            if (! $this->db->tableExists('pms_activity_logs')) {
                return $result;
            }

            $since = date('Y-m-d H:i:s', strtotime('-24 hours'));

            $result['failed_24h'] = (int) $this->db->table('pms_activity_logs')
                ->where('action', 'LOGIN_FAILED')
                ->where('created_at >=', $since)
                ->countAllResults();

            $ips = $this->db->query(
                "SELECT COALESCE(ip_address, 'unknown') AS ip_address,
                        COUNT(*) AS attempts,
                        MAX(created_at) AS last_attempt
                 FROM pms_activity_logs
                 WHERE action = 'LOGIN_FAILED' AND created_at >= ?
                 GROUP BY ip_address
                 ORDER BY attempts DESC
                 LIMIT 5",
                [$since]
            )->getResultArray();

            foreach ($ips as &$ipRow) {
                $ipRow['attempts'] = (int) $ipRow['attempts'];
                $ipRow['is_brute'] = $ipRow['attempts'] >= 5;
                if ($ipRow['is_brute']) {
                    $result['brute_force'] = true;
                }
            }
            unset($ipRow);

            $result['suspicious_ips'] = $ips;
        } catch (\Throwable $e) {
            // Safe fallback
        }

        return $result;
    }

    /**
     * 5. Active Sessions & Online Users per Property
     */
    public function getActiveSessions(): array
    {
        $sessionConfig = config('Session');
        $savePath      = $sessionConfig->savePath ?? (WRITEPATH . 'sessions');
        $expiration    = (int) ($sessionConfig->expiration ?? 7200);
        if ($expiration <= 0) {
            $expiration = 7200;
        }

        $cutoff         = time() - $expiration;
        $sessionFiles   = is_dir($savePath) ? (glob(rtrim($savePath, '/\\') . '/ci_session*') ?: []) : [];
        $activeSessions = 0;
        $onlineUserIds  = [];

        foreach ($sessionFiles as $sf) {
            if (! is_file($sf) || filemtime($sf) < $cutoff) {
                continue;
            }
            $raw = @file_get_contents($sf);
            if ($raw === false || ! str_contains($raw, 'logged_in|b:1;')) {
                continue;
            }
            $activeSessions++;
            if (preg_match('/pms_user_id\|i:(\d+);/', $raw, $m)) {
                $uid = (int) $m[1];
                if ($uid > 0) {
                    $onlineUserIds[$uid] = max($onlineUserIds[$uid] ?? 0, filemtime($sf));
                }
            }
        }

        $byProperty = [];
        $onlineUsers = [];

        if (! empty($onlineUserIds) && $this->db->tableExists('pms_users')) {
            $uRows = $this->db->table('pms_users u')
                ->select('u.id, u.username, u.full_name, b.name AS branch_name')
                ->join('pms_branches b', 'b.id = u.branch_id', 'left')
                ->whereIn('u.id', array_keys($onlineUserIds))
                ->get()->getResultArray();

            foreach ($uRows as $u) {
                $propName = $u['branch_name'] ?: 'Global / Super Admin';
                $byProperty[$propName] = ($byProperty[$propName] ?? 0) + 1;
                $onlineUsers[] = [
                    'username'    => $u['username'],
                    'full_name'   => $u['full_name'],
                    'branch_name' => $propName,
                    'last_seen'   => date('H:i:s', $onlineUserIds[(int) $u['id']] ?? time()),
                ];
            }
        }

        arsort($byProperty);

        return [
            'active_sessions' => $activeSessions,
            'unique_users'    => count($onlineUserIds),
            'by_property'     => $byProperty,
            'users'           => array_slice($onlineUsers, 0, 8),
        ];
    }

    /**
     * 6-9. Deep Database Health (Buffer Pool, Max Connections, Long Queries, Fragmentation, Migrations)
     */
    public function getDeepDatabaseMetrics(string $dbName): array
    {
        // Global status & variables
        $statusRows = $this->db->query(
            "SHOW GLOBAL STATUS WHERE Variable_name IN (
                'Uptime','Threads_connected','Threads_running','Max_used_connections',
                'Questions','Slow_queries','Innodb_buffer_pool_read_requests','Innodb_buffer_pool_reads',
                'Aborted_connects'
            )"
        )->getResultArray();
        $st = [];
        foreach ($statusRows as $r) {
            $st[$r['Variable_name']] = $r['Value'];
        }

        $maxConnRow = $this->db->query("SHOW GLOBAL VARIABLES LIKE 'max_connections'")->getRowArray();
        $maxConnections = max(1, (int) ($maxConnRow['Value'] ?? 151));
        $threadsConn    = (int) ($st['Threads_connected'] ?? 1);
        $maxUsedConn    = (int) ($st['Max_used_connections'] ?? $threadsConn);
        $connUsagePct   = round(($threadsConn / $maxConnections) * 100, 1);

        $readReq   = (float) ($st['Innodb_buffer_pool_read_requests'] ?? 0);
        $diskReads = (float) ($st['Innodb_buffer_pool_reads'] ?? 0);
        $bufferHitRate = $readReq > 0 ? round((1 - ($diskReads / $readReq)) * 100, 2) : 100.0;

        // Long-running queries (>= 5s)
        $longQueries = [];
        try {
            $procs = $this->db->query('SHOW FULL PROCESSLIST')->getResultArray();
            foreach ($procs as $p) {
                $cmd  = (string) ($p['Command'] ?? '');
                $time = (int) ($p['Time'] ?? 0);
                $info = trim((string) ($p['Info'] ?? ''));
                if (in_array($cmd, ['Sleep', 'Daemon'], true)) {
                    continue;
                }
                if ($time >= 5 && stripos($info, 'PROCESSLIST') === false) {
                    $longQueries[] = [
                        'id'    => $p['Id'] ?? 0,
                        'user'  => $p['User'] ?? '',
                        'time'  => $time,
                        'state' => $p['State'] ?? '',
                        'query' => mb_substr($info, 0, 160),
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Ignore if privilege restricted
        }

        // Fragmented tables (data_free > 0) & log table growth
        $fragmented = $this->db->query(
            "SELECT table_name,
                    ROUND((data_length + index_length) / 1024, 1) AS size_kb,
                    ROUND(data_free / 1024, 1) AS free_kb
             FROM information_schema.TABLES
             WHERE table_schema = ? AND data_free > 0
             ORDER BY data_free DESC
             LIMIT 5",
            [$dbName]
        )->getResultArray();

        $activityLogSize = $this->db->query(
            "SELECT table_rows,
                    ROUND((data_length + index_length) / 1024, 1) AS size_kb
             FROM information_schema.TABLES
             WHERE table_schema = ? AND table_name = 'pms_activity_logs'
             LIMIT 1",
            [$dbName]
        )->getRowArray();

        // Migration status check
        $migFiles = glob(APPPATH . 'Database/Migrations/*.php') ?: [];
        $totalMigFiles = count($migFiles);
        $appliedCount  = 0;
        $appliedNames  = [];

        if ($this->db->tableExists('migrations')) {
            $mRows = $this->db->table('migrations')->select('version, class')->get()->getResultArray();
            $appliedCount = count($mRows);
            foreach ($mRows as $mr) {
                $appliedNames[$mr['version']] = true;
            }
        }

        $pendingMigrations = [];
        foreach ($migFiles as $mf) {
            $base = basename($mf, '.php');
            if (preg_match('/^(\d{4}-\d{2}-\d{2}-\d{6})_(.+)$/', $base, $mm)) {
                if (! isset($appliedNames[$mm[1]])) {
                    $pendingMigrations[] = $base;
                }
            }
        }

        return [
            'status_map'          => $st,
            'max_connections'     => $maxConnections,
            'max_used_conn'       => $maxUsedConn,
            'conn_usage_pct'      => $connUsagePct,
            'buffer_hit_rate'     => $bufferHitRate,
            'aborted_connects'    => (int) ($st['Aborted_connects'] ?? 0),
            'long_queries'        => $longQueries,
            'fragmented_tables'   => $fragmented,
            'activity_log_rows'   => (int) ($activityLogSize['table_rows'] ?? 0),
            'activity_log_kb'     => (float) ($activityLogSize['size_kb'] ?? 0),
            'migrations_total'    => $totalMigFiles,
            'migrations_applied'  => $appliedCount,
            'pending_migrations'  => $pendingMigrations,
        ];
    }

    /**
     * 10-13. OS CPU & Server RAM (cached 15s) + Config, SSL & PHP Lifecycle Audit
     */
    public function getOsAndSecurityPosture(): array
    {
        $osMetrics = $this->readOsCpuAndRam();

        // Security & Configuration Audit
        $baseUrl      = (string) config('App')->baseURL;
        $isHttps      = str_starts_with(strtolower($baseUrl), 'https://');
        $sslDaysLeft  = null;
        $sslValidTo   = null;

        if ($isHttps) {
            $host = parse_url($baseUrl, PHP_URL_HOST);
            if ($host && ! in_array($host, ['localhost', '127.0.0.1'], true)) {
                $ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => false, 'verify_peer_name' => false]]);
                $client = @stream_socket_client("ssl://{$host}:443", $errno, $errstr, 1.5, STREAM_CLIENT_CONNECT, $ctx);
                if ($client) {
                    $params = stream_context_get_params($client);
                    if (! empty($params['options']['ssl']['peer_certificate'])) {
                        $cert = openssl_x509_parse($params['options']['ssl']['peer_certificate']);
                        if (! empty($cert['validTo_time_t'])) {
                            $sslValidTo  = date('Y-m-d', (int) $cert['validTo_time_t']);
                            $sslDaysLeft = (int) floor(((int) $cert['validTo_time_t'] - time()) / 86400);
                        }
                    }
                    fclose($client);
                }
            }
        }

        // PHP EOL lifecycle check
        $phpMinor = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
        $eolMap = [
            '8.1' => '2025-12-31',
            '8.2' => '2026-12-31',
            '8.3' => '2027-12-31',
            '8.4' => '2028-12-31',
        ];
        $phpEolDate = $eolMap[$phpMinor] ?? null;
        $phpDaysToEol = $phpEolDate ? (int) floor((strtotime($phpEolDate) - time()) / 86400) : null;

        $displayErrors = in_array(strtolower((string) ini_get('display_errors')), ['1', 'on', 'true'], true);
        $isDevEnv      = ENVIRONMENT !== 'production';
        $isDebugOn     = defined('CI_DEBUG') && CI_DEBUG;

        $warnings = [];
        if ($isDevEnv) {
            $warnings[] = ['code' => 'ENV_DEV', 'severity' => 'amber', 'label' => 'CI_ENVIRONMENT = ' . ENVIRONMENT];
        }
        if ($isDebugOn) {
            $warnings[] = ['code' => 'CI_DEBUG', 'severity' => 'amber', 'label' => 'CI_DEBUG = ON'];
        }
        if ($displayErrors) {
            $warnings[] = ['code' => 'DISPLAY_ERRORS', 'severity' => 'rose', 'label' => 'PHP display_errors = ON'];
        }
        if (! $isHttps) {
            $warnings[] = ['code' => 'NO_HTTPS', 'severity' => 'amber', 'label' => 'HTTP Non-SSL (' . $baseUrl . ')'];
        } elseif ($sslDaysLeft !== null && $sslDaysLeft <= 14) {
            $warnings[] = ['code' => 'SSL_EXPIRING', 'severity' => 'rose', 'label' => "SSL expires in {$sslDaysLeft}d"];
        }
        if ($phpDaysToEol !== null && $phpDaysToEol <= 60) {
            $warnings[] = [
                'code'     => 'PHP_EOL',
                'severity' => $phpDaysToEol <= 0 ? 'rose' : 'amber',
                'label'    => "PHP {$phpMinor} EOL {$phpEolDate} (" . ($phpDaysToEol <= 0 ? 'EOL' : "{$phpDaysToEol}d left") . ')',
            ];
        }

        return [
            'cpu_pct'        => $osMetrics['cpu_pct'],
            'ram_total_gb'   => $osMetrics['ram_total_gb'],
            'ram_used_gb'    => $osMetrics['ram_used_gb'],
            'ram_used_pct'   => $osMetrics['ram_used_pct'],
            'is_https'       => $isHttps,
            'ssl_days_left'  => $sslDaysLeft,
            'ssl_valid_to'   => $sslValidTo,
            'php_eol_date'   => $phpEolDate,
            'php_days_eol'   => $phpDaysToEol,
            'display_errors' => $displayErrors,
            'is_dev_env'     => $isDevEnv,
            'is_debug_on'    => $isDebugOn,
            'warnings'       => $warnings,
        ];
    }

    /**
     * Read host CPU & Physical RAM across Linux and Windows (cached 15 seconds).
     */
    private function readOsCpuAndRam(): array
    {
        $cacheFile = WRITEPATH . 'cache/sa_os_metrics.json';
        if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < 15) {
            $cached = json_decode((string) @file_get_contents($cacheFile), true);
            if (is_array($cached) && isset($cached['ram_total_gb'])) {
                return $cached;
            }
        }

        $cpuPct     = null;
        $ramTotalGb = null;
        $ramUsedGb  = null;
        $ramUsedPct = null;

        if (PHP_OS_FAMILY === 'Windows') {
            if (function_exists('shell_exec')) {
                $memOut = @shell_exec('wmic OS get FreePhysicalMemory,TotalVisibleMemorySize /Value 2>NUL');
                if ($memOut && preg_match('/TotalVisibleMemorySize=(\d+)/i', $memOut, $mTot) && preg_match('/FreePhysicalMemory=(\d+)/i', $memOut, $mFree)) {
                    $totKb  = (float) $mTot[1];
                    $freeKb = (float) $mFree[1];
                    if ($totKb > 0) {
                        $ramTotalGb = round($totKb / 1048576, 1);
                        $ramUsedGb  = round(($totKb - $freeKb) / 1048576, 1);
                        $ramUsedPct = round((($totKb - $freeKb) / $totKb) * 100, 1);
                    }
                }
                $cpuOut = @shell_exec('wmic cpu get LoadPercentage /Value 2>NUL');
                if ($cpuOut && preg_match('/LoadPercentage=(\d+)/i', $cpuOut, $mCpu)) {
                    $cpuPct = (float) $mCpu[1];
                }
            }
        } else {
            if (function_exists('sys_getloadavg')) {
                $load = sys_getloadavg();
                if (is_array($load) && isset($load[0])) {
                    $cores  = max(1, (int) (@shell_exec('nproc 2>/dev/null') ?: 1));
                    $cpuPct = min(100, round(($load[0] / $cores) * 100, 1));
                }
            }
            if (is_readable('/proc/meminfo')) {
                $memInfo = (string) @file_get_contents('/proc/meminfo');
                if (preg_match('/MemTotal:\s+(\d+)\s+kB/i', $memInfo, $mTot) && preg_match('/MemAvailable:\s+(\d+)\s+kB/i', $memInfo, $mAvail)) {
                    $totKb   = (float) $mTot[1];
                    $availKb = (float) $mAvail[1];
                    if ($totKb > 0) {
                        $ramTotalGb = round($totKb / 1048576, 1);
                        $ramUsedGb  = round(($totKb - $availKb) / 1048576, 1);
                        $ramUsedPct = round((($totKb - $availKb) / $totKb) * 100, 1);
                    }
                }
            }
        }

        $data = [
            'cpu_pct'      => $cpuPct,
            'ram_total_gb' => $ramTotalGb,
            'ram_used_gb'  => $ramUsedGb,
            'ram_used_pct' => $ramUsedPct,
        ];

        if (is_dir(WRITEPATH . 'cache') && is_writable(WRITEPATH . 'cache')) {
            @file_put_contents($cacheFile, json_encode($data));
        }

        return $data;
    }
}

