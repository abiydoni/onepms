<?php

namespace App\Libraries;

/**
 * SuperAdmin HQ Hub Client running on each hotel's OnePMS server.
 *
 * Responsibilities:
 * 1. Collects live, non-sensitive system & operational KPI telemetry from THIS hotel's DB.
 * 2. Pushes periodic heartbeats (POST {SA_HUB_URL}/api/v1/heartbeat) via Cron or after Night Audit.
 * 3. Applies self-healing license/plan updates returned by SuperAdmin HQ into pms_info_licenses.
 */
class SaHubClient
{
    protected $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    public function getHubUrl(): string
    {
        return rtrim(trim((string) (env('SA_HUB_URL') ?? '')), '/');
    }

    public function getPropertyCode(): string
    {
        $code = strtoupper(trim((string) (env('SA_PROPERTY_CODE') ?? '')));
        if ($code !== '') {
            return $code;
        }
        try {
            if ($this->db->tableExists('pms_companies')) {
                $row = $this->db->table('pms_companies')->select('code')->orderBy('id', 'ASC')->get()->getRowArray();
                if (! empty($row['code'])) {
                    return strtoupper(trim((string) $row['code']));
                }
            }
        } catch (\Throwable $e) {
        }

        return 'ONEPMS-LOCAL';
    }

    public function getApiKey(): string
    {
        return trim((string) (env('SA_API_KEY') ?: env('INTERNAL_API_KEY') ?: ''));
    }

    public function isConfigured(): bool
    {
        return $this->getHubUrl() !== '' && $this->getApiKey() !== '';
    }

    /**
     * Collect live system health & operational KPIs from this hotel's own database & server.
     * Deliberately excludes any guest PII (names, emails, ID numbers, folios).
     */
    public function collectTelemetry(string $trigger = 'telemetry'): array
    {
        $start      = microtime(true);
        $dbOk       = false;
        $dbName     = '';
        $dbVersion  = '';
        $writableOk = is_writable(WRITEPATH);

        try {
            $row       = $this->db->query('SELECT DATABASE() AS db_name, VERSION() AS ver')->getRowArray();
            $dbOk      = ! empty($row);
            $dbName    = (string) ($row['db_name'] ?? '');
            $dbVersion = (string) ($row['ver'] ?? '');
        } catch (\Throwable $e) {
            $dbOk = false;
        }
        $dbLatencyMs = round((microtime(true) - $start) * 1000, 2);

        // Disk usage
        $diskTotal   = @disk_total_space(ROOTPATH) ?: 1;
        $diskFree    = @disk_free_space(ROOTPATH) ?: 0;
        $diskUsedPct = round((($diskTotal - $diskFree) / $diskTotal) * 100, 1);

        // Pending migrations (using version/class comparison)
        $migInfo = $this->getPendingMigrationInfo();

        // Latest backup timestamp
        $lastBackupAt = $this->getLatestBackupTimestamp();

        // App version & company info
        $appVersion  = '1.4.0';
        $companyName = '';
        $branchCount = 1;
        $bizDate     = date('Y-m-d');
        $lastNaAt    = null;

        if ($dbOk) {
            try {
                if ($this->db->tableExists('pms_info_licenses')) {
                    $lic = $this->db->table('pms_info_licenses')->select('app_version')->orderBy('id', 'ASC')->get()->getRowArray();
                    if (! empty($lic['app_version'])) {
                        $appVersion = (string) $lic['app_version'];
                    }
                }
                if ($this->db->tableExists('pms_companies')) {
                    $comp        = $this->db->table('pms_companies')->select('name')->orderBy('id', 'ASC')->get()->getRowArray();
                    $companyName = (string) ($comp['name'] ?? '');
                }
                if ($this->db->tableExists('pms_branches')) {
                    $bCnt = (int) $this->db->table('pms_branches')->where('is_active', 1)->countAllResults();
                    if ($bCnt > 0) {
                        $branchCount = $bCnt;
                    }
                }
                if ($this->db->tableExists('pms_property_settings')) {
                    $set = $this->db->table('pms_property_settings')->select('business_date')->orderBy('id', 'ASC')->get()->getRowArray();
                    if (! empty($set['business_date'])) {
                        $bizDate = (string) $set['business_date'];
                    }
                }
                if ($this->db->tableExists('pms_night_audit_logs')) {
                    $na = $this->db->table('pms_night_audit_logs')
                        ->select('created_at, business_date')
                        ->orderBy('id', 'DESC')
                        ->limit(1)
                        ->get()->getRowArray();
                    if (! empty($na['created_at'])) {
                        $lastNaAt = (string) $na['created_at'];
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        // Room & Occupancy KPIs
        $totalRooms    = 0;
        $occupiedRooms = 0;
        $occupancyRate = 0.0;
        $todayRevenue  = 0.0;
        $mtdRevenue    = 0.0;
        $adr           = 0.0;
        $revpar        = 0.0;
        $activeUsers   = 0;

        if ($dbOk) {
            try {
                if ($this->db->tableExists('pms_rooms')) {
                    $roomBuilder = $this->db->table('pms_rooms')->where('deleted_at', null);
                    if ($this->db->fieldExists('is_active', 'pms_rooms')) {
                        $roomBuilder->where('is_active', 1);
                    }
                    $totalRooms = (int) $roomBuilder->countAllResults();
                }

                // Count occupied rooms from active in-house reservation rooms (or occupied room statuses)
                if ($this->db->tableExists('pms_reservation_rooms')) {
                    $occResRow = $this->db->query(
                        "SELECT COUNT(*) AS cnt
                         FROM pms_reservation_rooms
                         WHERE deleted_at IS NULL
                           AND UPPER(status) IN ('CHECKED-IN','CHECKED_IN','IN_HOUSE','IN-HOUSE')"
                    )->getRowArray();
                    $occupiedRooms = (int) ($occResRow['cnt'] ?? 0);
                }
                if ($occupiedRooms === 0 && $this->db->tableExists('pms_rooms') && $this->db->tableExists('pms_room_statuses')) {
                    $statusCol = $this->db->fieldExists('status_id', 'pms_rooms') ? 'status_id' : 'room_status_id';
                    if ($this->db->fieldExists($statusCol, 'pms_rooms')) {
                        $occRow = $this->db->query(
                            "SELECT COUNT(*) AS cnt
                             FROM pms_rooms r
                             JOIN pms_room_statuses rs ON rs.id = r.`{$statusCol}`
                             WHERE r.deleted_at IS NULL AND UPPER(rs.code) IN ('OC','OD','OCC','OCCUPIED')"
                        )->getRowArray();
                        $occupiedRooms = (int) ($occRow['cnt'] ?? 0);
                    }
                }

                if ($totalRooms > 0) {
                    $occupancyRate = round(($occupiedRooms / $totalRooms) * 100, 2);
                }

                // Revenue KPIs (today & month-to-date from folios)
                $monthStart = date('Y-m-01', strtotime($bizDate));
                if ($this->db->tableExists('pms_folios')) {
                    $amtCol  = $this->db->fieldExists('total_amount', 'pms_folios') ? 'total_amount' : 'amount';
                    $dateCol = $this->db->fieldExists('transaction_date', 'pms_folios') ? 'transaction_date' : 'DATE(created_at)';

                    $todayRow = $this->db->query(
                        "SELECT COALESCE(SUM(`{$amtCol}`), 0) AS total
                         FROM pms_folios
                         WHERE deleted_at IS NULL AND {$dateCol} = ? AND `{$amtCol}` > 0",
                        [$bizDate]
                    )->getRowArray();
                    $todayRevenue = round((float) ($todayRow['total'] ?? 0), 2);

                    $mtdRow = $this->db->query(
                        "SELECT COALESCE(SUM(`{$amtCol}`), 0) AS total
                         FROM pms_folios
                         WHERE deleted_at IS NULL AND {$dateCol} >= ? AND {$dateCol} <= ? AND `{$amtCol}` > 0",
                        [$monthStart, $bizDate]
                    )->getRowArray();
                    $mtdRevenue = round((float) ($mtdRow['total'] ?? 0), 2);
                }

                if ($occupiedRooms > 0 && $todayRevenue > 0) {
                    $adr = round($todayRevenue / $occupiedRooms, 2);
                }
                if ($totalRooms > 0 && $todayRevenue > 0) {
                    $revpar = round($todayRevenue / $totalRooms, 2);
                }

                // Active users
                if ($this->db->tableExists('pms_users')) {
                    $uBuilder = $this->db->table('pms_users')->where('deleted_at', null);
                    if ($this->db->fieldExists('is_active', 'pms_users')) {
                        $uBuilder->where('is_active', 1);
                    }
                    $activeUsers = (int) $uBuilder->countAllResults();
                }
            } catch (\Throwable $e) {
            }
        }

        $status = 'UP';
        if (! $dbOk) {
            $status = 'DOWN';
        } elseif (! $writableOk || $dbLatencyMs > 1000 || $migInfo['pending_count'] > 0) {
            $status = 'DEGRADED';
        }

        return [
            'property_code'         => $this->getPropertyCode(),
            'company_name'          => $companyName,
            'app_url'               => rtrim((string) config('App')->baseURL, '/'),
            'status'                => $status,
            'trigger'               => $trigger,
            'db_ok'                 => $dbOk ? 1 : 0,
            'db_name'               => $dbName,
            'db_version'            => $dbVersion,
            'db_latency_ms'         => $dbLatencyMs,
            'writable_ok'           => $writableOk ? 1 : 0,
            'disk_used_pct'         => $diskUsedPct,
            'disk_free_gb'          => round($diskFree / 1073741824, 2),
            'php_version'           => PHP_VERSION,
            'ci_version'            => \CodeIgniter\CodeIgniter::CI_VERSION,
            'app_version'           => $appVersion,
            'pending_migrations'    => $migInfo['pending_count'],
            'pending_migration_list'=> $migInfo['pending_files'],
            'business_date'         => $bizDate,
            'last_night_audit_at'   => $lastNaAt,
            'last_backup_at'        => $lastBackupAt,
            'branch_count'          => $branchCount,
            'total_rooms'           => $totalRooms,
            'occupied_rooms'        => $occupiedRooms,
            'occupancy_rate'        => $occupancyRate,
            'adr'                   => $adr,
            'revpar'                => $revpar,
            'today_revenue'         => $todayRevenue,
            'monthly_revenue'       => $mtdRevenue,
            'active_users'          => $activeUsers,
            'collected_at'          => date('Y-m-d H:i:s'),
        ];
    }

    /**
     * Push live telemetry to SuperAdmin HQ (POST {SA_HUB_URL}/api/v1/heartbeat)
     * and apply returned authoritative license info to pms_info_licenses.
     */
    public function sendHeartbeat(string $trigger = 'cron', float $timeout = 8.0): array
    {
        if (! $this->isConfigured()) {
            return [
                'ok'      => false,
                'skipped' => true,
                'message' => 'SA_HUB_URL atau SA_API_KEY belum diisi di .env.',
            ];
        }

        $payload = $this->collectTelemetry($trigger);
        $url     = $this->getHubUrl() . '/api/v1/heartbeat';

        try {
            $client = \Config\Services::curlrequest([
                'timeout'     => max(2.0, $timeout),
                'http_errors' => false,
                'verify'      => ENVIRONMENT === 'production',
            ]);

            $response = $client->request('POST', $url, [
                'headers' => [
                    'Accept'             => 'application/json',
                    'X-SA-Api-Key'       => $this->getApiKey(),
                    'X-SA-Property-Code' => $this->getPropertyCode(),
                ],
                'json' => $payload,
            ]);

            $status  = $response->getStatusCode();
            $decoded = json_decode((string) $response->getBody(), true);

            if ($status >= 200 && $status < 300 && is_array($decoded) && ($decoded['status'] ?? '') === 'ok') {
                $licenseSynced = false;
                if (! empty($decoded['data']['tenant']) && is_array($decoded['data']['tenant'])) {
                    $licenseSynced = $this->applySyncedLicense($decoded['data']['tenant']);
                }

                return [
                    'ok'             => true,
                    'status'         => $status,
                    'message'        => (string) ($decoded['message'] ?? 'Heartbeat OK'),
                    'license_synced' => $licenseSynced,
                    'hub_response'   => $decoded['data'] ?? [],
                    'sent_payload'   => $payload,
                ];
            }

            $errMsg = is_array($decoded)
                ? (string) ($decoded['message'] ?? "HTTP {$status}")
                : "HTTP {$status}";

            return [
                'ok'      => false,
                'status'  => $status,
                'message' => "SuperAdmin HQ menolak heartbeat: {$errMsg}",
            ];
        } catch (\Throwable $e) {
            log_message('warning', 'SaHubClient heartbeat error: ' . $e->getMessage());
            return [
                'ok'      => false,
                'status'  => 503,
                'message' => 'Gagal menghubungi SuperAdmin HQ: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Synchronize authoritative license data from SuperAdmin HQ into pms_info_licenses.
     */
    public function applySyncedLicense(array $licenseData): bool
    {
        if (! $this->db->tableExists('pms_info_licenses')) {
            return false;
        }

        $now  = date('Y-m-d H:i:s');
        $row  = $this->db->table('pms_info_licenses')->orderBy('id', 'ASC')->get()->getRowArray();
        $data = [
            'updated_at' => $now,
        ];

        if (! empty($licenseData['license_status'])) {
            $data['license_status'] = strtoupper(substr(trim((string) $licenseData['license_status']), 0, 20));
        }
        if (! empty($licenseData['license_edition'])) {
            $data['license_edition'] = substr(trim((string) $licenseData['license_edition']), 0, 80);
        }
        if (! empty($licenseData['licensed_to'])) {
            $data['licensed_to'] = substr(trim((string) $licenseData['licensed_to']), 0, 180);
        }
        if (array_key_exists('expiry_date', $licenseData)) {
            $data['expiry_date'] = $licenseData['expiry_date'] ?: null;
        }
        if (isset($licenseData['max_rooms'])) {
            $data['max_rooms'] = max(0, (int) $licenseData['max_rooms']);
        }
        if (isset($licenseData['max_users'])) {
            $data['max_users'] = max(0, (int) $licenseData['max_users']);
        }
        if (isset($licenseData['max_branches'])) {
            $data['max_branches'] = max(0, (int) $licenseData['max_branches']);
        }

        if ($row) {
            $this->db->table('pms_info_licenses')->where('id', (int) $row['id'])->update($data);
        } else {
            $data['created_at'] = $now;
            $this->db->table('pms_info_licenses')->insert($data);
        }

        return true;
    }

    private function getPendingMigrationInfo(): array
    {
        try {
            $migrate = \Config\Services::migrations();
            $migrate->setNamespace('App');
            $all     = $migrate->findMigrations();
            $history = $migrate->getHistory('default');

            $appliedVersions = [];
            $appliedClasses  = [];
            foreach ($history as $h) {
                $ver = is_object($h) ? ($h->version ?? '') : ($h['version'] ?? '');
                $cls = is_object($h) ? ($h->class ?? '') : ($h['class'] ?? '');
                if ($ver !== '') {
                    $appliedVersions[(string) $ver] = true;
                }
                if ($cls !== '') {
                    $appliedClasses[(string) $cls] = true;
                }
            }

            $pending = [];
            foreach ($all as $uid => $mig) {
                $migVersion = (string) ($mig->version ?? '');
                $migClass   = (string) ($mig->class ?? '');
                $isApplied  = ($migVersion !== '' && isset($appliedVersions[$migVersion]))
                    || ($migClass !== '' && isset($appliedClasses[$migClass]));
                if (! $isApplied) {
                    $pending[] = basename((string) ($mig->path ?? $uid));
                }
            }

            return [
                'pending_count' => count($pending),
                'pending_files' => $pending,
            ];
        } catch (\Throwable $e) {
            return ['pending_count' => 0, 'pending_files' => []];
        }
    }

    private function getLatestBackupTimestamp(): ?string
    {
        $dir = rtrim(WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'backups';
        if (! is_dir($dir)) {
            return null;
        }

        $files  = array_merge(glob($dir . DIRECTORY_SEPARATOR . '*.sql') ?: [], glob($dir . DIRECTORY_SEPARATOR . '*.gz') ?: []);
        $newest = 0;
        foreach ($files as $f) {
            $mt = @filemtime($f);
            if ($mt && $mt > $newest) {
                $newest = $mt;
            }
        }

        return $newest > 0 ? date('Y-m-d H:i:s', $newest) : null;
    }
}
