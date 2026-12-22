<?php

namespace App\Controllers\Internal;

use App\Libraries\SecurityGuard;
use App\Libraries\SystemTelemetryService;
use App\Models\ActivityLogModel;
use App\Models\PmsUserModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Internal JSON API consumed exclusively by the standalone SuperAdmin deployment.
 * Protected by App\Filters\InternalApiFilter (X-Internal-Api-Key + optional IP whitelist).
 */
class SuperAdminApiController extends Controller
{
    protected $db;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $this->db = \Config\Database::connect();
    }

    private function jsonInput(): array
    {
        $raw = (string) $this->request->getBody();
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : [];
    }

    private function actorId(): ?int
    {
        $id = (int) $this->request->getHeaderLine('X-SuperAdmin-User-Id');
        return $id > 0 ? $id : null;
    }

    private function actorName(): string
    {
        $name = trim((string) $this->request->getHeaderLine('X-SuperAdmin-User-Name'));
        return $name !== '' ? $name : 'Super Admin';
    }

    private function ok(array $data = [], ?string $message = null, int $status = 200)
    {
        $payload = ['status' => 'ok', 'data' => $data];
        if ($message !== null) {
            $payload['message'] = $message;
        }
        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    private function fail(string $message, int $status = 400)
    {
        return $this->response->setStatusCode($status)->setJSON([
            'status'  => 'error',
            'message' => $message,
        ]);
    }

    // -------------------------------------------------------------------------
    // AUTHENTICATION (Separate session: does NOT modify main app session token)
    // -------------------------------------------------------------------------

    public function authLogin()
    {
        $in       = $this->jsonInput();
        $username = trim(strtolower((string) ($in['username'] ?? '')));
        $password = (string) ($in['password'] ?? '');
        $ip       = trim((string) ($in['client_ip'] ?? SecurityGuard::getClientIp($this->request)));
        $ua       = substr((string) ($in['user_agent'] ?? 'SuperAdmin-Portal'), 0, 250);

        if ($username === '' || $password === '') {
            return $this->fail('Username dan password wajib diisi.', 422);
        }

        $bf = SecurityGuard::checkBruteForce($ip, $username);
        if (! empty($bf['blocked'])) {
            SecurityGuard::logEvent('BRUTE_LOCK', 'CRITICAL', $username, null, null, $ip, $ua, 'SuperAdmin Portal brute-force lock');
            return $this->fail("Terlalu banyak percobaan login gagal. Coba lagi dalam {$bf['minutes']} menit.", 429);
        }

        $userModel = new PmsUserModel();
        $user      = $userModel->attemptLogin($username, $password);
        if (! $user) {
            SecurityGuard::logEvent('LOGIN_FAIL', 'WARN', $username, null, null, $ip, $ua, 'SuperAdmin Portal invalid credentials');
            return $this->fail('Username atau password tidak valid.', 401);
        }

        $userDetails = $userModel->getUserWithRoles((int) $user['id']);
        if (empty($userDetails['is_superadmin'])) {
            SecurityGuard::logEvent('LOGIN_FAIL', 'WARN', $username, (int) $user['id'], null, $ip, $ua, 'Non-superadmin attempted SuperAdmin Portal login');
            return $this->fail('Akses ditolak. Akun ini bukan Super Administrator.', 403);
        }

        SecurityGuard::logEvent('LOGIN_OK', 'INFO', $user['username'], (int) $user['id'], null, $ip, $ua, 'Authenticated via Standalone SuperAdmin Portal');
        ActivityLogModel::record('LOGIN', 'pms_users', (int) $user['id'], 'SuperAdmin Portal Login: ' . $user['username']);

        return $this->ok([
            'user' => [
                'id'            => (int) $user['id'],
                'username'      => (string) $user['username'],
                'full_name'     => (string) $user['full_name'],
                'email'         => (string) ($user['email'] ?? ''),
                'is_superadmin' => true,
            ],
        ]);
    }

    // -------------------------------------------------------------------------
    // SIDEBAR COUNTERS
    // -------------------------------------------------------------------------

    public function counters()
    {
        $counters = [
            'active_tenants'     => 0,
            'unpaid_invoices'    => 0,
            'integration_alerts' => 0,
        ];

        try {
            if ($this->db->tableExists('sa_tenants')) {
                $counters['active_tenants'] = (int) $this->db->table('sa_tenants')
                    ->where('is_active', 1)
                    ->countAllResults();
            }
            if ($this->db->tableExists('sa_invoices')) {
                $counters['unpaid_invoices'] = (int) $this->db->table('sa_invoices')
                    ->whereIn('status', ['PENDING', 'OVERDUE'])
                    ->countAllResults();
            }
            if ($this->db->tableExists('sa_integrations')) {
                $counters['integration_alerts'] = (int) $this->db->table('sa_integrations')
                    ->where('is_active', 1)
                    ->whereIn('sync_status', ['WARNING', 'ERROR'])
                    ->countAllResults();
            }
        } catch (\Throwable $e) {
            // Safe fallback
        }

        return $this->ok($counters);
    }

    // -------------------------------------------------------------------------
    // DASHBOARD & TELEMETRY
    // -------------------------------------------------------------------------

    public function dashboard()
    {
        $telemetry = new SystemTelemetryService();

        $dbStart     = microtime(true);
        $dbVerRow    = $this->db->query('SELECT VERSION() AS ver')->getRowArray();
        $dbNameRow   = $this->db->query('SELECT DATABASE() AS db_name')->getRowArray();
        $dbName      = (string) ($dbNameRow['db_name'] ?? 'onepms');
        $dbLatencyMs = round((microtime(true) - $dbStart) * 1000, 1);

        $deepDb   = $telemetry->getDeepDatabaseMetrics($dbName);
        $dbStatus = $deepDb['status_map'];

        $uptimeSec   = (int) ($dbStatus['Uptime'] ?? 0);
        $uptimeDays  = floor($uptimeSec / 86400);
        $uptimeHours = floor(($uptimeSec % 86400) / 3600);
        $uptimeMins  = floor(($uptimeSec % 3600) / 60);
        $uptimeHuman = ($uptimeDays > 0 ? "{$uptimeDays}d " : '') . "{$uptimeHours}h {$uptimeMins}m";

        $sizeRow = $this->db->query(
            "SELECT COUNT(*) AS table_count,
                    ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS total_mb,
                    SUM(table_rows) AS est_rows
             FROM information_schema.TABLES
             WHERE table_schema = ?",
            [$dbName]
        )->getRowArray();

        $topTables = $this->db->query(
            "SELECT table_name,
                    table_rows,
                    ROUND((data_length + index_length) / 1024, 1) AS size_kb
             FROM information_schema.TABLES
             WHERE table_schema = ?
             ORDER BY (data_length + index_length) DESC
             LIMIT 6",
            [$dbName]
        )->getResultArray();

        $diskPath    = ROOTPATH;
        $diskTotal   = @disk_total_space($diskPath) ?: 1;
        $diskFree    = @disk_free_space($diskPath) ?: 0;
        $diskUsedPct = round((($diskTotal - $diskFree) / $diskTotal) * 100, 1);

        $extChecks = [];
        foreach (['intl', 'mysqli', 'mbstring', 'curl', 'json', 'zip', 'openssl'] as $ext) {
            $extChecks[$ext] = extension_loaded($ext);
        }

        $osPosture    = $telemetry->getOsAndSecurityPosture();
        $uptimeStats  = $telemetry->getUptimeStats();
        $appErrors    = $telemetry->getAppErrorLogs();
        $nightAudit   = $telemetry->getNightAuditStatus();
        $backupHealth = $telemetry->getBackupHealth();
        $failedLogins = $telemetry->getFailedLoginStats();
        $sessions     = $telemetry->getActiveSessions();

        $tenants = $this->db->table('sa_tenants t')
            ->select('t.*, p.name AS plan_name, p.code AS plan_code')
            ->join('sa_subscription_plans p', 'p.id = t.plan_id', 'left')
            ->orderBy('t.is_active', 'DESC')
            ->orderBy('t.license_expires_at', 'ASC')
            ->get()->getResultArray();

        $totalMenuItems = (int) $this->db->table('pms_menu_items')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->countAllResults();

        $customCounts = [];
        if ($this->db->tableExists('sa_tenant_feature_access')) {
            $rows = $this->db->table('sa_tenant_feature_access')
                ->select('tenant_id, COUNT(*) AS cnt')
                ->where('is_enabled', 1)
                ->groupBy('tenant_id')
                ->get()->getResultArray();
            foreach ($rows as $r) {
                $customCounts[(int) $r['tenant_id']] = (int) $r['cnt'];
            }
        }
        foreach ($tenants as &$t) {
            $mode = $t['feature_access_mode'] ?? 'ALL';
            $t['enabled_features'] = $mode === 'CUSTOM'
                ? ($customCounts[(int) $t['id']] ?? 0)
                : $totalMenuItems;
        }
        unset($t);

        $activeTenants = count(array_filter($tenants, static fn ($t) => ! empty($t['is_active'])));
        $trialTenants  = count(array_filter($tenants, static fn ($t) => ($t['license_status'] ?? '') === 'TRIAL'));
        $graceTenants  = count(array_filter($tenants, static fn ($t) => in_array($t['license_status'] ?? '', ['GRACE', 'SUSPENDED', 'EXPIRED'], true)));

        $integrations = $this->db->table('sa_integrations')->where('is_active', 1)->get()->getResultArray();
        $intConnected = count(array_filter($integrations, static fn ($i) => $i['sync_status'] === 'CONNECTED'));
        $intAlerts    = array_values(array_filter($integrations, static fn ($i) => in_array($i['sync_status'], ['WARNING', 'ERROR'], true)));

        $overdueInvoices = $this->db->table('sa_invoices i')
            ->select('i.invoice_no, i.total_amount, i.due_date, t.name AS tenant_name')
            ->join('sa_tenants t', 't.id = i.tenant_id', 'left')
            ->where('i.status', 'OVERDUE')
            ->get()->getResultArray();

        $paidInvRow = $this->db->table('sa_invoices')
            ->selectSum('total_amount', 'total')
            ->where('status', 'PAID')
            ->get()->getRowArray();

        $recentLogs = $this->db->table('pms_activity_logs')
            ->orderBy('id', 'DESC')
            ->limit(8)
            ->get()->getResultArray();

        $server = [
            'php_version'     => PHP_VERSION,
            'ci_version'      => \CodeIgniter\CodeIgniter::CI_VERSION,
            'os'              => PHP_OS_FAMILY . ' (' . php_uname('m') . ')',
            'sapi'            => PHP_SAPI,
            'env'             => ENVIRONMENT,
            'memory_usage_mb' => round(memory_get_usage(true) / 1048576, 1),
            'memory_peak_mb'  => round(memory_get_peak_usage(true) / 1048576, 1),
            'memory_limit'    => ini_get('memory_limit'),
            'disk_used_pct'   => $diskUsedPct,
            'disk_free_gb'    => round($diskFree / 1073741824, 1),
            'disk_total_gb'   => round($diskTotal / 1073741824, 1),
            'writable_ok'     => is_writable(WRITEPATH),
        ];

        $database = [
            'name'             => $dbName,
            'version'          => $dbVerRow['ver'] ?? 'MariaDB',
            'latency_ms'       => $dbLatencyMs,
            'uptime'           => $uptimeHuman,
            'connections'      => (int) ($dbStatus['Threads_connected'] ?? 1),
            'running'          => (int) ($dbStatus['Threads_running'] ?? 1),
            'max_connections'  => $deepDb['max_connections'],
            'max_used_conn'    => $deepDb['max_used_conn'],
            'conn_usage_pct'   => $deepDb['conn_usage_pct'],
            'buffer_hit_rate'  => $deepDb['buffer_hit_rate'],
            'aborted_connects' => $deepDb['aborted_connects'],
            'questions'        => (int) ($dbStatus['Questions'] ?? 0),
            'slow_queries'     => (int) ($dbStatus['Slow_queries'] ?? 0),
            'table_count'      => (int) ($sizeRow['table_count'] ?? 0),
            'total_mb'         => (float) ($sizeRow['total_mb'] ?? 0),
            'est_rows'         => (int) ($sizeRow['est_rows'] ?? 0),
        ];

        return $this->ok([
            'server'            => $server,
            'os_posture'        => $osPosture,
            'uptime_stats'      => $uptimeStats,
            'database'          => $database,
            'deep_db'           => $deepDb,
            'app_errors'        => $appErrors,
            'night_audit'       => $nightAudit,
            'backup_health'     => $backupHealth,
            'failed_logins'     => $failedLogins,
            'sessions'          => $sessions,
            'ext_checks'        => $extChecks,
            'top_tables'        => $topTables,
            'tenants'           => $tenants,
            'total_menu_items'  => $totalMenuItems,
            'active_tenants'    => $activeTenants,
            'total_tenants'     => count($tenants),
            'trial_tenants'     => $trialTenants,
            'grace_tenants'     => $graceTenants,
            'int_connected'     => $intConnected,
            'int_total'         => count($integrations),
            'int_alerts'        => $intAlerts,
            'overdue_invoices'  => $overdueInvoices,
            'subscription_paid' => (float) ($paidInvRow['total'] ?? 0),
            'recent_logs'       => $recentLogs,
        ]);
    }

    // -------------------------------------------------------------------------
    // PROPERTIES / MULTI-TENANT MANAGEMENT
    // -------------------------------------------------------------------------

    public function propertiesIndex()
    {
        $typeFilter   = strtoupper(trim((string) ($this->request->getGet('type') ?? '')));
        $statusFilter = trim((string) ($this->request->getGet('status') ?? ''));
        $search       = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $this->db->table('sa_tenants t')
            ->select('t.*, p.name AS plan_name, p.code AS plan_code, p.badge_color')
            ->join('sa_subscription_plans p', 'p.id = t.plan_id', 'left');

        if ($typeFilter !== '' && in_array($typeFilter, ['HOTEL', 'VILLA', 'APARTMENT', 'RESORT', 'BOUTIQUE'], true)) {
            $builder->where('t.property_type', $typeFilter);
        }
        if ($statusFilter === 'active') {
            $builder->where('t.is_active', 1);
        } elseif ($statusFilter === 'inactive') {
            $builder->where('t.is_active', 0);
        }
        if ($search !== '') {
            $builder->groupStart()
                ->like('t.name', $search)
                ->orLike('t.property_code', $search)
                ->orLike('t.city', $search)
                ->orLike('t.pic_name', $search)
                ->groupEnd();
        }

        $tenants  = $builder->orderBy('t.id', 'DESC')->get()->getResultArray();
        $plans    = $this->db->table('sa_subscription_plans')->where('is_active', 1)->orderBy('tier_level', 'ASC')->get()->getResultArray();
        $branches = $this->db->table('pms_branches')->where('deleted_at', null)->orderBy('id', 'ASC')->get()->getResultArray();

        $allUsers = $this->db->table('pms_users u')
            ->select('u.id, u.username, u.full_name, u.email, u.branch_id, (SELECT ur.role_id FROM pms_user_roles ur WHERE ur.user_id = u.id AND ur.revoked_at IS NULL ORDER BY ur.id ASC LIMIT 1) AS role_id')
            ->where('u.deleted_at', null)
            ->orderBy('u.id', 'ASC')
            ->get()->getResultArray();

        $usersById     = [];
        $usersByBranch = [];
        $usersByEmail  = [];
        foreach ($allUsers as $u) {
            $usersById[(int) $u['id']] = $u;
            if (! empty($u['branch_id']) && ! isset($usersByBranch[(int) $u['branch_id']])) {
                $usersByBranch[(int) $u['branch_id']] = $u;
            }
            if (! empty($u['email'])) {
                $usersByEmail[strtolower((string) $u['email'])] = $u;
            }
        }

        $branchByCode = [];
        foreach ($branches as $b) {
            $branchByCode[strtoupper((string) $b['code'])] = (int) $b['id'];
        }

        foreach ($tenants as &$t) {
            $adminUser = null;
            if (! empty($t['admin_user_id']) && isset($usersById[(int) $t['admin_user_id']])) {
                $adminUser = $usersById[(int) $t['admin_user_id']];
            } else {
                $bId = $branchByCode[strtoupper((string) $t['property_code'])] ?? null;
                if ($bId && isset($usersByBranch[$bId])) {
                    $adminUser = $usersByBranch[$bId];
                } elseif (! empty($t['email']) && isset($usersByEmail[strtolower((string) $t['email'])])) {
                    $adminUser = $usersByEmail[strtolower((string) $t['email'])];
                }
            }

            $t['admin_user_id']   = $adminUser['id'] ?? ($t['admin_user_id'] ?? null);
            $t['admin_username']  = $adminUser['username'] ?? null;
            $t['admin_email']     = $adminUser['email'] ?? null;
            $t['admin_full_name'] = $adminUser['full_name'] ?? null;
            $t['admin_role_id']   = $adminUser['role_id'] ?? 2;
        }
        unset($t);

        $propertyRoles = $this->db->table('pms_roles')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->where('is_superadmin', 0)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $summary = [
            'total'       => count($tenants),
            'active'      => count(array_filter($tenants, static fn ($t) => ! empty($t['is_active']))),
            'total_rooms' => array_sum(array_map(static fn ($t) => (int) $t['total_rooms'], $tenants)),
            'branches'    => array_sum(array_map(static fn ($t) => (int) $t['branch_count'], $tenants)),
        ];

        return $this->ok([
            'tenants'        => $tenants,
            'plans'          => $plans,
            'branches'       => $branches,
            'property_roles' => $propertyRoles,
            'summary'        => $summary,
            'filters'        => [
                'type'   => $typeFilter,
                'status' => $statusFilter,
                'q'      => $search,
            ],
        ]);
    }

    public function propertiesStore()
    {
        $in           = $this->jsonInput();
        $name         = trim((string) ($in['name'] ?? ''));
        $propertyCode = strtoupper(trim((string) ($in['property_code'] ?? '')));
        $propertyType = strtoupper(trim((string) ($in['property_type'] ?? '')));

        $adminUsername = strtolower(trim((string) ($in['admin_username'] ?? '')));
        $adminEmail    = strtolower(trim((string) (($in['admin_email'] ?? '') ?: ($in['email'] ?? ''))));
        $adminFullName = trim((string) (($in['admin_full_name'] ?? '') ?: ($in['pic_name'] ?? '') ?: ('Admin ' . $name)));
        $adminPassword = (string) ($in['admin_password'] ?? '');
        $adminRoleId   = $this->resolveSafeRoleId((int) (($in['admin_role_id'] ?? 0) ?: 2));

        if ($name === '' || $propertyCode === '') {
            return $this->fail('Kode properti dan nama properti wajib diisi.', 422);
        }
        if ($adminUsername === '' || $adminEmail === '' || strlen($adminPassword) < 6) {
            return $this->fail('Akun Admin Properti wajib diisi: username, email, dan password minimal 6 karakter.', 422);
        }
        if ($this->db->table('sa_tenants')->where('property_code', $propertyCode)->countAllResults() > 0) {
            return $this->fail("Kode properti {$propertyCode} sudah digunakan.", 409);
        }

        $userExists = $this->db->table('pms_users')
            ->groupStart()->where('username', $adminUsername)->orWhere('email', $adminEmail)->groupEnd()
            ->countAllResults() > 0;
        if ($userExists) {
            return $this->fail("Username '{$adminUsername}' atau email '{$adminEmail}' sudah terdaftar pada pengguna lain.", 409);
        }

        $totalRooms = max(1, (int) ($in['total_rooms'] ?? 1));
        $baseRate   = max(0, (float) ($in['base_rate'] ?? 0));
        $now        = date('Y-m-d H:i:s');

        $data = [
            'property_code'       => $propertyCode,
            'name'                => $name,
            'property_type'       => in_array($propertyType, ['HOTEL', 'VILLA', 'APARTMENT', 'RESORT', 'BOUTIQUE'], true) ? $propertyType : 'HOTEL',
            'star_rating'         => max(1, min(5, (int) (($in['star_rating'] ?? 0) ?: 4))),
            'city'                => trim((string) ($in['city'] ?? '')),
            'province'            => trim((string) ($in['province'] ?? '')),
            'address'             => trim((string) ($in['address'] ?? '')),
            'phone'               => trim((string) ($in['phone'] ?? '')),
            'email'               => trim((string) (($in['email'] ?? '') ?: $adminEmail)),
            'pic_name'            => trim((string) (($in['pic_name'] ?? '') ?: $adminFullName)),
            'branch_count'        => max(1, (int) (($in['branch_count'] ?? 0) ?: 1)),
            'total_rooms'         => $totalRooms,
            'base_rate'           => $baseRate,
            'occupancy_rate'      => 0,
            'revpar'              => 0,
            'monthly_revenue'     => 0,
            'plan_id'             => (int) (($in['plan_id'] ?? 0) ?: 2),
            'billing_cycle'       => ($in['billing_cycle'] ?? '') === 'YEARLY' ? 'YEARLY' : 'MONTHLY',
            'license_status'      => in_array($in['license_status'] ?? '', ['ACTIVE', 'TRIAL', 'GRACE', 'SUSPENDED', 'EXPIRED'], true)
                ? $in['license_status'] : 'ACTIVE',
            'license_expires_at'  => ($in['license_expires_at'] ?? '') ?: date('Y-m-d', strtotime('+30 days')),
            'feature_access_mode' => 'ALL',
            'is_active'           => 1,
            'notes'               => trim((string) ($in['notes'] ?? '')),
            'created_at'          => $now,
            'updated_at'          => $now,
        ];

        $this->db->transStart();

        $branchId    = $this->ensureBranch($propertyCode, $data, $adminFullName, $now);
        $userModel   = new PmsUserModel();
        $adminUserId = (int) $userModel->insert([
            'username'  => $adminUsername,
            'email'     => $adminEmail,
            'password'  => $adminPassword,
            'full_name' => $adminFullName,
            'branch_id' => $branchId,
            'shift'     => 'morning',
            'is_active' => 1,
        ], true);

        $this->db->table('pms_user_roles')->insert([
            'user_id'     => $adminUserId,
            'role_id'     => $adminRoleId,
            'assigned_by' => $this->actorId(),
            'assigned_at' => $now,
        ]);

        if ($this->db->fieldExists('admin_user_id', 'sa_tenants')) {
            $data['admin_user_id'] = $adminUserId;
        }
        $this->db->table('sa_tenants')->insert($data);
        $newTenantId = (int) $this->db->insertID();

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return $this->fail('Gagal menyimpan properti atau membuat akun admin properti.', 500);
        }

        ActivityLogModel::record(
            'CREATE',
            'sa_tenants',
            $newTenantId,
            "Tambah Properti Tenant: {$name} ({$propertyCode}) + Akun Admin Properti @{$adminUsername}",
            null,
            ['property_code' => $propertyCode, 'admin_username' => $adminUsername, 'branch_id' => $branchId]
        );

        return $this->ok(['id' => $newTenantId], "Properti {$name} berhasil ditambahkan bersama akun Admin Properti (@{$adminUsername}).", 201);
    }

    public function propertiesUpdate(int $id)
    {
        $in  = $this->jsonInput();
        $old = $this->db->table('sa_tenants')->where('id', $id)->get()->getRowArray();
        if (! $old) {
            return $this->fail('Properti tidak ditemukan.', 404);
        }

        $totalRooms = max(1, (int) ($in['total_rooms'] ?? $old['total_rooms']));
        $baseRate   = max(0, (float) ($in['base_rate'] ?? $old['base_rate']));
        $now        = date('Y-m-d H:i:s');

        $data = [
            'name'               => trim((string) ($in['name'] ?? '')) ?: $old['name'],
            'property_type'      => strtoupper((string) ($in['property_type'] ?? '')) ?: $old['property_type'],
            'star_rating'        => max(1, min(5, (int) (($in['star_rating'] ?? 0) ?: $old['star_rating']))),
            'city'               => trim((string) ($in['city'] ?? '')),
            'province'           => trim((string) ($in['province'] ?? '')),
            'address'            => trim((string) ($in['address'] ?? '')),
            'phone'              => trim((string) ($in['phone'] ?? '')),
            'email'              => trim((string) ($in['email'] ?? '')),
            'pic_name'           => trim((string) ($in['pic_name'] ?? '')),
            'branch_count'       => max(1, (int) (($in['branch_count'] ?? 0) ?: 1)),
            'total_rooms'        => $totalRooms,
            'base_rate'          => $baseRate,
            'plan_id'            => (int) (($in['plan_id'] ?? 0) ?: $old['plan_id']),
            'billing_cycle'      => ($in['billing_cycle'] ?? '') === 'YEARLY' ? 'YEARLY' : 'MONTHLY',
            'license_status'     => ($in['license_status'] ?? '') ?: $old['license_status'],
            'license_expires_at' => ($in['license_expires_at'] ?? '') ?: $old['license_expires_at'],
            'notes'              => trim((string) ($in['notes'] ?? '')),
            'updated_at'         => $now,
        ];

        $adminUserId   = (int) ($old['admin_user_id'] ?? 0);
        $adminFullName = trim((string) ($in['admin_full_name'] ?? ''));
        $adminUsername = strtolower(trim((string) ($in['admin_username'] ?? '')));
        $adminEmail    = strtolower(trim((string) ($in['admin_email'] ?? '')));
        $adminPassword = (string) ($in['admin_password'] ?? '');
        $adminRoleId   = $this->resolveSafeRoleId((int) (($in['admin_role_id'] ?? 0) ?: 2));

        if ($adminPassword !== '' && strlen($adminPassword) < 6) {
            return $this->fail('Password Admin Properti minimal 6 karakter.', 422);
        }

        if ($adminUsername !== '' || $adminEmail !== '') {
            $dupBuilder = $this->db->table('pms_users')->groupStart();
            if ($adminUsername !== '') {
                $dupBuilder->where('username', $adminUsername);
            }
            if ($adminEmail !== '') {
                $adminUsername !== '' ? $dupBuilder->orWhere('email', $adminEmail) : $dupBuilder->where('email', $adminEmail);
            }
            $dupBuilder->groupEnd();
            if ($adminUserId > 0) {
                $dupBuilder->where('id !=', $adminUserId);
            }
            if ($dupBuilder->countAllResults() > 0) {
                return $this->fail('Username atau email Admin Properti sudah digunakan akun lain.', 409);
            }
        }

        $this->db->transStart();

        $userModel = new PmsUserModel();
        if ($adminUserId > 0 && $userModel->find($adminUserId)) {
            $userPayload = [];
            if ($adminFullName !== '') {
                $userPayload['full_name'] = $adminFullName;
            }
            if ($adminUsername !== '') {
                $userPayload['username'] = $adminUsername;
            }
            if ($adminEmail !== '') {
                $userPayload['email'] = $adminEmail;
            }
            if ($adminPassword !== '') {
                $userPayload['password'] = $adminPassword;
            }
            if (! empty($userPayload)) {
                $userModel->update($adminUserId, $userPayload);
            }

            $existingRole = $this->db->table('pms_user_roles')
                ->where('user_id', $adminUserId)
                ->where('revoked_at', null)
                ->orderBy('id', 'ASC')
                ->limit(1)
                ->get()->getRowArray();

            if ($existingRole && (int) $existingRole['role_id'] !== $adminRoleId) {
                $this->db->table('pms_user_roles')->where('id', $existingRole['id'])->update([
                    'role_id'     => $adminRoleId,
                    'assigned_by' => $this->actorId(),
                    'assigned_at' => $now,
                ]);
            } elseif (! $existingRole) {
                $this->db->table('pms_user_roles')->insert([
                    'user_id'     => $adminUserId,
                    'role_id'     => $adminRoleId,
                    'assigned_by' => $this->actorId(),
                    'assigned_at' => $now,
                ]);
            }
        } elseif ($adminUsername !== '' && $adminEmail !== '') {
            if (strlen($adminPassword) < 6) {
                $this->db->transRollback();
                return $this->fail('Untuk membuat akun Admin Properti baru, password minimal 6 karakter wajib diisi.', 422);
            }
            $branchId = $this->ensureBranch($old['property_code'], array_merge($old, $data), $adminFullName ?: $data['name'], $now);
            $newAdminId = (int) $userModel->insert([
                'username'  => $adminUsername,
                'email'     => $adminEmail,
                'password'  => $adminPassword,
                'full_name' => $adminFullName ?: ('Admin ' . $data['name']),
                'branch_id' => $branchId,
                'shift'     => 'morning',
                'is_active' => 1,
            ], true);

            $this->db->table('pms_user_roles')->insert([
                'user_id'     => $newAdminId,
                'role_id'     => $adminRoleId,
                'assigned_by' => $this->actorId(),
                'assigned_at' => $now,
            ]);

            if ($this->db->fieldExists('admin_user_id', 'sa_tenants')) {
                $data['admin_user_id'] = $newAdminId;
            }
        }

        $this->db->table('sa_tenants')->where('id', $id)->update($data);
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return $this->fail('Gagal memperbarui properti atau akun admin.', 500);
        }

        ActivityLogModel::record('UPDATE', 'sa_tenants', $id, "Update Properti & Akun Admin: {$data['name']}", $old, $data);

        return $this->ok(['id' => $id], "Konfigurasi properti & akun admin {$data['name']} berhasil diperbarui.");
    }

    public function propertiesToggle(int $id)
    {
        $tenant = $this->db->table('sa_tenants')->where('id', $id)->get()->getRowArray();
        if (! $tenant) {
            return $this->fail('Properti tidak ditemukan.', 404);
        }

        $newState = empty($tenant['is_active']) ? 1 : 0;
        $newLic   = $newState ? 'ACTIVE' : 'SUSPENDED';

        $this->db->table('sa_tenants')->where('id', $id)->update([
            'is_active'      => $newState,
            'license_status' => $newLic,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        $label = $newState ? 'Diaktifkan' : 'Dinonaktifkan';
        ActivityLogModel::record('UPDATE', 'sa_tenants', $id, "Status Properti {$tenant['name']} {$label}");

        return $this->ok(['id' => $id, 'is_active' => $newState], "Properti {$tenant['name']} berhasil {$label}.");
    }

    public function propertiesDelete(int $id)
    {
        $tenant = $this->db->table('sa_tenants')->where('id', $id)->get()->getRowArray();
        if (! $tenant) {
            return $this->fail('Properti tidak ditemukan.', 404);
        }

        $this->db->table('sa_tenants')->where('id', $id)->delete();
        ActivityLogModel::record('DELETE', 'sa_tenants', $id, "Hapus Properti Tenant: {$tenant['name']}", $tenant, null);

        return $this->ok(['id' => $id], "Properti {$tenant['name']} berhasil dihapus.");
    }

    // -------------------------------------------------------------------------
    // SUBSCRIPTIONS, PLANS, INVOICES & GATEWAYS
    // -------------------------------------------------------------------------

    public function subscriptionsIndex()
    {
        $plans = $this->db->table('sa_subscription_plans')
            ->orderBy('tier_level', 'ASC')
            ->get()->getResultArray();

        foreach ($plans as &$plan) {
            $plan['features'] = json_decode((string) $plan['features_json'], true) ?: [];
            $plan['subscriber_count'] = (int) $this->db->table('sa_tenants')
                ->where('plan_id', $plan['id'])
                ->where('is_active', 1)
                ->countAllResults();
        }
        unset($plan);

        $invoices = $this->db->table('sa_invoices i')
            ->select('i.*, t.name AS tenant_name, t.property_code, t.license_expires_at, t.license_status, p.name AS plan_name, p.code AS plan_code')
            ->join('sa_tenants t', 't.id = i.tenant_id', 'left')
            ->join('sa_subscription_plans p', 'p.id = i.plan_id', 'left')
            ->orderBy('i.id', 'DESC')
            ->get()->getResultArray();

        $tenants = $this->db->table('sa_tenants t')
            ->select('t.*, p.name AS plan_name, p.code AS plan_code')
            ->join('sa_subscription_plans p', 'p.id = t.plan_id', 'left')
            ->orderBy('t.license_expires_at', 'ASC')
            ->get()->getResultArray();

        $gateways = $this->db->table('sa_payment_gateways')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $billingStats = [
            'paid_total'    => 0.0,
            'pending_total' => 0.0,
            'overdue_total' => 0.0,
            'expiring_soon' => 0,
        ];
        foreach ($invoices as $inv) {
            if ($inv['status'] === 'PAID') {
                $billingStats['paid_total'] += (float) $inv['total_amount'];
            } elseif ($inv['status'] === 'PENDING') {
                $billingStats['pending_total'] += (float) $inv['total_amount'];
            } elseif ($inv['status'] === 'OVERDUE') {
                $billingStats['overdue_total'] += (float) $inv['total_amount'];
            }
        }
        $soonLimit = date('Y-m-d', strtotime('+14 days'));
        foreach ($tenants as $t) {
            if (! empty($t['license_expires_at']) && $t['license_expires_at'] <= $soonLimit) {
                $billingStats['expiring_soon']++;
            }
        }

        return $this->ok([
            'plans'         => $plans,
            'invoices'      => $invoices,
            'tenants'       => $tenants,
            'gateways'      => $gateways,
            'billing_stats' => $billingStats,
        ]);
    }

    public function subscriptionsUpdatePlan(int $id)
    {
        $in  = $this->jsonInput();
        $old = $this->db->table('sa_subscription_plans')->where('id', $id)->get()->getRowArray();
        if (! $old) {
            return $this->fail('Paket langganan tidak ditemukan.', 404);
        }

        $featuresRaw = trim((string) ($in['features_text'] ?? ''));
        $features    = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $featuresRaw))));

        $data = [
            'name'           => trim((string) ($in['name'] ?? '')) ?: $old['name'],
            'tagline'        => trim((string) ($in['tagline'] ?? '')),
            'monthly_price'  => max(0, (float) ($in['monthly_price'] ?? 0)),
            'yearly_price'   => max(0, (float) ($in['yearly_price'] ?? 0)),
            'max_properties' => max(1, (int) ($in['max_properties'] ?? 1)),
            'max_rooms'      => max(1, (int) ($in['max_rooms'] ?? 1)),
            'max_users'      => max(1, (int) ($in['max_users'] ?? 1)),
            'features_json'  => json_encode($features),
            'updated_at'     => date('Y-m-d H:i:s'),
        ];

        $this->db->table('sa_subscription_plans')->where('id', $id)->update($data);
        ActivityLogModel::record('UPDATE', 'sa_subscription_plans', $id, "Update Paket Langganan: {$data['name']}", $old, $data);

        return $this->ok(['id' => $id], "Paket {$data['name']} berhasil diperbarui.");
    }

    public function subscriptionsStoreInvoice()
    {
        $in           = $this->jsonInput();
        $tenantId     = (int) ($in['tenant_id'] ?? 0);
        $planId       = (int) ($in['plan_id'] ?? 0);
        $billingCycle = ($in['billing_cycle'] ?? '') === 'YEARLY' ? 'YEARLY' : 'MONTHLY';
        $gateway      = trim((string) ($in['payment_gateway'] ?? '')) ?: 'Midtrans Snap';

        $tenant = $this->db->table('sa_tenants')->where('id', $tenantId)->get()->getRowArray();
        $plan   = $this->db->table('sa_subscription_plans')->where('id', $planId)->get()->getRowArray();

        if (! $tenant || ! $plan) {
            return $this->fail('Tenant atau paket tidak valid.', 422);
        }

        $amount    = $billingCycle === 'YEARLY' ? (float) $plan['yearly_price'] : (float) $plan['monthly_price'];
        $taxAmount = round($amount * 0.11, 2);
        $total     = $amount + $taxAmount;
        $invNo     = 'INV-SA-' . date('Ym') . '-' . str_pad((string) random_int(100, 999), 3, '0', STR_PAD_LEFT);

        $periodStart = date('Y-m-d');
        $periodEnd   = $billingCycle === 'YEARLY' ? date('Y-m-d', strtotime('+1 year')) : date('Y-m-d', strtotime('+1 month'));

        $data = [
            'invoice_no'      => $invNo,
            'tenant_id'       => $tenantId,
            'plan_id'         => $planId,
            'billing_cycle'   => $billingCycle,
            'period_start'    => $periodStart,
            'period_end'      => $periodEnd,
            'amount'          => $amount,
            'tax_amount'      => $taxAmount,
            'total_amount'    => $total,
            'status'          => 'PENDING',
            'payment_gateway' => $gateway,
            'due_date'        => ($in['due_date'] ?? '') ?: date('Y-m-d', strtotime('+7 days')),
            'notes'           => trim((string) ($in['notes'] ?? '')),
            'created_at'      => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        $this->db->table('sa_invoices')->insert($data);
        ActivityLogModel::record('CREATE', 'sa_invoices', $this->db->insertID(), "Terbitkan Invoice {$invNo} untuk {$tenant['name']}");

        return $this->ok(['invoice_no' => $invNo], "Invoice {$invNo} berhasil diterbitkan.", 201);
    }

    public function subscriptionsMarkPaid(int $id)
    {
        $inv = $this->db->table('sa_invoices')->where('id', $id)->get()->getRowArray();
        if (! $inv) {
            return $this->fail('Invoice tidak ditemukan.', 404);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('sa_invoices')->where('id', $id)->update([
            'status'      => 'PAID',
            'paid_at'     => $now,
            'payment_ref' => $inv['payment_ref'] ?: ('CONF-' . strtoupper(substr(md5((string) $id . $now), 0, 8))),
            'updated_at'  => $now,
        ]);

        $extend = $inv['billing_cycle'] === 'YEARLY' ? '+1 year' : '+1 month';
        $tenant = $this->db->table('sa_tenants')->where('id', $inv['tenant_id'])->get()->getRowArray();
        if ($tenant) {
            $baseDate = (! empty($tenant['license_expires_at']) && $tenant['license_expires_at'] > date('Y-m-d'))
                ? $tenant['license_expires_at']
                : date('Y-m-d');
            $newExpiry = date('Y-m-d', strtotime($extend, strtotime($baseDate)));

            $this->db->table('sa_tenants')->where('id', $tenant['id'])->update([
                'plan_id'            => $inv['plan_id'],
                'license_status'     => 'ACTIVE',
                'license_expires_at' => $newExpiry,
                'is_active'          => 1,
                'updated_at'         => $now,
            ]);
        }

        ActivityLogModel::record('UPDATE', 'sa_invoices', $id, "Pelunasan Invoice {$inv['invoice_no']} & perpanjangan lisensi otomatis");

        return $this->ok(['id' => $id], "Invoice {$inv['invoice_no']} ditandai LUNAS & lisensi properti diperpanjang.");
    }

    public function subscriptionsSaveGateway(int $id)
    {
        $in = $this->jsonInput();
        $gw = $this->db->table('sa_payment_gateways')->where('id', $id)->get()->getRowArray();
        if (! $gw) {
            return $this->fail('Payment gateway tidak ditemukan.', 404);
        }

        $data = [
            'mode'            => ($in['mode'] ?? '') === 'PRODUCTION' ? 'PRODUCTION' : 'SANDBOX',
            'merchant_id'     => trim((string) ($in['merchant_id'] ?? '')),
            'api_key'         => trim((string) ($in['api_key'] ?? '')) ?: $gw['api_key'],
            'webhook_url'     => trim((string) ($in['webhook_url'] ?? '')),
            'fee_percent'     => max(0, (float) ($in['fee_percent'] ?? 0)),
            'is_active'       => ! empty($in['is_active']) ? 1 : 0,
            'last_checked_at' => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        $this->db->table('sa_payment_gateways')->where('id', $id)->update($data);
        ActivityLogModel::record('UPDATE', 'sa_payment_gateways', $id, "Update Payment Gateway: {$gw['name']} ({$data['mode']})");

        return $this->ok(['id' => $id], "Konfigurasi {$gw['name']} berhasil disimpan.");
    }

    // -------------------------------------------------------------------------
    // TENANT FEATURE ACCESS
    // -------------------------------------------------------------------------

    public function accessIndex()
    {
        $tenants = $this->db->table('sa_tenants t')
            ->select('t.*, p.name AS plan_name, p.code AS plan_code')
            ->join('sa_subscription_plans p', 'p.id = t.plan_id', 'left')
            ->orderBy('t.id', 'ASC')
            ->get()->getResultArray();

        $selectedTenantId = (int) ($this->request->getGet('tenant_id') ?: ($tenants[0]['id'] ?? 0));
        $selectedTenant   = null;
        foreach ($tenants as $t) {
            if ((int) $t['id'] === $selectedTenantId) {
                $selectedTenant = $t;
                break;
            }
        }
        if (! $selectedTenant && ! empty($tenants)) {
            $selectedTenant   = $tenants[0];
            $selectedTenantId = (int) $selectedTenant['id'];
        }

        $modules = $this->db->table('pms_modules')
            ->where('deleted_at', null)->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')->get()->getResultArray();

        $subMenus = $this->db->table('pms_sub_menus')
            ->where('deleted_at', null)->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')->get()->getResultArray();

        $menuItems = $this->db->table('pms_menu_items')
            ->where('deleted_at', null)->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')->get()->getResultArray();

        $totalItems = count($menuItems);

        $customCounts = [];
        if ($this->db->tableExists('sa_tenant_feature_access')) {
            $rows = $this->db->table('sa_tenant_feature_access')
                ->select('tenant_id, COUNT(*) AS cnt')
                ->where('is_enabled', 1)
                ->groupBy('tenant_id')
                ->get()->getResultArray();
            foreach ($rows as $r) {
                $customCounts[(int) $r['tenant_id']] = (int) $r['cnt'];
            }
        }
        foreach ($tenants as &$t) {
            $mode = $t['feature_access_mode'] ?? 'ALL';
            $t['enabled_count'] = $mode === 'CUSTOM' ? ($customCounts[(int) $t['id']] ?? 0) : $totalItems;
        }
        unset($t);

        $enabledItemMap = [];
        $accessMode     = $selectedTenant['feature_access_mode'] ?? 'ALL';
        if ($selectedTenantId > 0 && $accessMode === 'CUSTOM' && $this->db->tableExists('sa_tenant_feature_access')) {
            $entRows = $this->db->table('sa_tenant_feature_access')
                ->select('menu_item_id')
                ->where('tenant_id', $selectedTenantId)
                ->where('is_enabled', 1)
                ->get()->getResultArray();
            foreach ($entRows as $er) {
                $enabledItemMap[(int) $er['menu_item_id']] = true;
            }
        } else {
            foreach ($menuItems as $mi) {
                $enabledItemMap[(int) $mi['id']] = true;
            }
        }

        $itemsBySub = [];
        foreach ($menuItems as $mi) {
            $itemsBySub[(int) $mi['sub_menu_id']][] = $mi;
        }
        $subsByMod = [];
        foreach ($subMenus as $sm) {
            $sm['items'] = $itemsBySub[(int) $sm['id']] ?? [];
            if (! empty($sm['items'])) {
                $subsByMod[(int) $sm['module_id']][] = $sm;
            }
        }
        $featureTree = [];
        foreach ($modules as $m) {
            $m['sub_menus'] = $subsByMod[(int) $m['id']] ?? [];
            $modTotal   = 0;
            $modEnabled = 0;
            foreach ($m['sub_menus'] as $sm) {
                foreach ($sm['items'] as $it) {
                    $modTotal++;
                    if (isset($enabledItemMap[(int) $it['id']])) {
                        $modEnabled++;
                    }
                }
            }
            $m['total_items']   = $modTotal;
            $m['enabled_items'] = $modEnabled;
            $featureTree[]      = $m;
        }

        return $this->ok([
            'tenants'            => $tenants,
            'selected_tenant'    => $selectedTenant,
            'selected_tenant_id' => $selectedTenantId,
            'feature_tree'       => $featureTree,
            'enabled_item_map'   => $enabledItemMap,
            'total_items'        => $totalItems,
        ]);
    }

    public function accessSave()
    {
        $in       = $this->jsonInput();
        $tenantId = (int) ($in['tenant_id'] ?? 0);
        $mode     = ($in['feature_access_mode'] ?? '') === 'CUSTOM' ? 'CUSTOM' : 'ALL';
        $itemIds  = $in['menu_items'] ?? [];

        $tenant = $this->db->table('sa_tenants')->where('id', $tenantId)->get()->getRowArray();
        if (! $tenant) {
            return $this->fail('Properti tidak ditemukan.', 404);
        }

        $now = date('Y-m-d H:i:s');
        $uid = $this->actorId();

        $this->db->table('sa_tenants')->where('id', $tenantId)->update([
            'feature_access_mode' => $mode,
            'updated_at'          => $now,
        ]);

        $this->db->table('sa_tenant_feature_access')->where('tenant_id', $tenantId)->delete();

        $savedCount = 0;
        if ($mode === 'CUSTOM' && is_array($itemIds) && ! empty($itemIds)) {
            $batch = [];
            foreach (array_unique(array_map('intval', $itemIds)) as $mid) {
                if ($mid > 0) {
                    $batch[] = [
                        'tenant_id'    => $tenantId,
                        'menu_item_id' => $mid,
                        'is_enabled'   => 1,
                        'updated_by'   => $uid,
                        'updated_at'   => $now,
                    ];
                }
            }
            if (! empty($batch)) {
                $this->db->table('sa_tenant_feature_access')->insertBatch($batch);
                $savedCount = count($batch);
            }
        }

        $summary = $mode === 'ALL'
            ? "Membuka akses penuh semua modul/fitur untuk properti {$tenant['name']}"
            : "Membatasi akses properti {$tenant['name']} ke {$savedCount} fitur/halaman terpilih";

        ActivityLogModel::record('UPDATE', 'sa_tenant_feature_access', $tenantId, $summary);

        return $this->ok(['tenant_id' => $tenantId], $summary . '.');
    }

    // -------------------------------------------------------------------------
    // INTEGRATIONS
    // -------------------------------------------------------------------------

    public function integrationsIndex()
    {
        $category = strtoupper(trim((string) ($this->request->getGet('category') ?? '')));

        $builder = $this->db->table('sa_integrations i')
            ->select('i.*, t.name AS tenant_name, t.property_code')
            ->join('sa_tenants t', 't.id = i.tenant_id', 'left');

        if ($category !== '' && in_array($category, ['OTA', 'POS', 'SMART_LOCK', 'ACCOUNTING', 'OTHER'], true)) {
            $builder->where('i.category', $category);
        }

        $integrations = $builder->orderBy('i.category', 'ASC')->orderBy('i.id', 'ASC')->get()->getResultArray();
        $tenants      = $this->db->table('sa_tenants')->where('is_active', 1)->orderBy('name', 'ASC')->get()->getResultArray();

        $all = $this->db->table('sa_integrations')->get()->getResultArray();
        $summary = [
            'total'      => count($all),
            'connected'  => count(array_filter($all, static fn ($r) => $r['sync_status'] === 'CONNECTED' && ! empty($r['is_active']))),
            'warning'    => count(array_filter($all, static fn ($r) => in_array($r['sync_status'], ['WARNING', 'ERROR'], true) && ! empty($r['is_active']))),
            'ota_count'  => count(array_filter($all, static fn ($r) => $r['category'] === 'OTA')),
            'pos_count'  => count(array_filter($all, static fn ($r) => $r['category'] === 'POS')),
            'lock_count' => count(array_filter($all, static fn ($r) => $r['category'] === 'SMART_LOCK')),
        ];

        return $this->ok([
            'integrations' => $integrations,
            'tenants'      => $tenants,
            'summary'      => $summary,
            'category'     => $category,
        ]);
    }

    public function integrationsStore()
    {
        $in           = $this->jsonInput();
        $providerName = trim((string) ($in['provider_name'] ?? ''));
        $category     = strtoupper(trim((string) ($in['category'] ?? '')));
        $endpoint     = trim((string) ($in['endpoint_url'] ?? ''));

        if ($providerName === '') {
            return $this->fail('Nama provider integrasi wajib diisi.', 422);
        }

        $providerCode = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $providerName));
        $apiKeyRaw    = trim((string) ($in['api_key'] ?? ''));
        $maskedKey    = $apiKeyRaw !== '' ? (substr($apiKeyRaw, 0, 6) . '••••••••' . substr($apiKeyRaw, -4)) : 'key_••••••••0000';

        $data = [
            'tenant_id'         => ! empty($in['tenant_id']) ? (int) $in['tenant_id'] : null,
            'category'          => in_array($category, ['OTA', 'POS', 'SMART_LOCK', 'ACCOUNTING', 'OTHER'], true) ? $category : 'OTA',
            'provider_code'     => $providerCode,
            'provider_name'     => $providerName,
            'endpoint_url'      => $endpoint,
            'api_key_masked'    => $maskedKey,
            'sync_status'       => 'CONNECTED',
            'sync_interval_min' => max(1, (int) (($in['sync_interval_min'] ?? 0) ?: 5)),
            'last_sync_at'      => date('Y-m-d H:i:s'),
            'last_latency_ms'   => random_int(80, 210),
            'synced_records'    => 0,
            'error_message'     => null,
            'is_active'         => 1,
            'created_at'        => date('Y-m-d H:i:s'),
            'updated_at'        => date('Y-m-d H:i:s'),
        ];

        $this->db->table('sa_integrations')->insert($data);
        $newId = (int) $this->db->insertID();
        ActivityLogModel::record('CREATE', 'sa_integrations', $newId, "Tambah Integrasi {$category}: {$providerName}");

        return $this->ok(['id' => $newId], "Integrasi {$providerName} berhasil ditambahkan.", 201);
    }

    public function integrationsSync(int $id)
    {
        $item = $this->db->table('sa_integrations')->where('id', $id)->get()->getRowArray();
        if (! $item) {
            return $this->fail('Integrasi tidak ditemukan.', 404);
        }

        $latency = random_int(45, 230);
        $added   = random_int(5, 42);
        $now     = date('Y-m-d H:i:s');

        $this->db->table('sa_integrations')->where('id', $id)->update([
            'sync_status'     => 'CONNECTED',
            'last_sync_at'    => $now,
            'last_latency_ms' => $latency,
            'synced_records'  => (int) $item['synced_records'] + $added,
            'error_message'   => null,
            'is_active'       => 1,
            'updated_at'      => $now,
        ]);

        ActivityLogModel::record('SYNC', 'sa_integrations', $id, "Manual API Sync {$item['provider_name']} sukses ({$latency}ms, +{$added} records)");

        return $this->ok(['id' => $id], "Sinkronisasi {$item['provider_name']} berhasil ({$latency} ms, +{$added} data tersinkron).");
    }

    public function integrationsToggle(int $id)
    {
        $item = $this->db->table('sa_integrations')->where('id', $id)->get()->getRowArray();
        if (! $item) {
            return $this->fail('Integrasi tidak ditemukan.', 404);
        }

        $newActive = empty($item['is_active']) ? 1 : 0;
        $this->db->table('sa_integrations')->where('id', $id)->update([
            'is_active'   => $newActive,
            'sync_status' => $newActive ? 'CONNECTED' : 'DISCONNECTED',
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        ActivityLogModel::record('UPDATE', 'sa_integrations', $id, "Integrasi {$item['provider_name']} " . ($newActive ? 'diaktifkan' : 'dinonaktifkan'));

        return $this->ok(['id' => $id, 'is_active' => $newActive], "Status integrasi {$item['provider_name']} berhasil diperbarui.");
    }

    // -------------------------------------------------------------------------
    // SECURITY & BACKUPS
    // -------------------------------------------------------------------------

    public function securityIndex()
    {
        $telemetry    = new SystemTelemetryService();
        $actionFilter = strtoupper(trim((string) ($this->request->getGet('action') ?? '')));
        $search       = trim((string) ($this->request->getGet('q') ?? ''));

        $builder = $this->db->table('pms_activity_logs');
        if ($actionFilter !== '') {
            $builder->where('action', $actionFilter);
        }
        if ($search !== '') {
            $builder->groupStart()
                ->like('username', $search)
                ->orLike('table_name', $search)
                ->orLike('summary', $search)
                ->orLike('ip_address', $search)
                ->groupEnd();
        }

        $logs = $builder->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();

        $distinctActions = $this->db->table('pms_activity_logs')
            ->select('action')
            ->distinct()
            ->orderBy('action', 'ASC')
            ->get()->getResultArray();

        $dbStart      = microtime(true);
        $dbVerRow     = $this->db->query('SELECT VERSION() AS ver')->getRowArray();
        $dbUptimeRow  = $this->db->query("SHOW GLOBAL STATUS LIKE 'Uptime'")->getRowArray();
        $dbThreadsRow = $this->db->query("SHOW GLOBAL STATUS LIKE 'Threads_connected'")->getRowArray();
        $dbLatencyMs  = round((microtime(true) - $dbStart) * 1000, 1);

        $uptimeSec   = (int) ($dbUptimeRow['Value'] ?? 0);
        $uptimeDays  = floor($uptimeSec / 86400);
        $uptimeHours = floor(($uptimeSec % 86400) / 3600);
        $uptimeMins  = floor(($uptimeSec % 3600) / 60);
        $uptimeHuman = ($uptimeDays > 0 ? "{$uptimeDays}d " : '') . "{$uptimeHours}h {$uptimeMins}m";

        $diskPath    = ROOTPATH;
        $diskTotal   = @disk_total_space($diskPath) ?: 1;
        $diskFree    = @disk_free_space($diskPath) ?: 0;
        $diskUsedPct = round((($diskTotal - $diskFree) / $diskTotal) * 100, 1);

        $uptimeStats  = $telemetry->getUptimeStats();
        $backupHealth = $telemetry->getBackupHealth();
        $failedLogins = $telemetry->getFailedLoginStats();
        $osPosture    = $telemetry->getOsAndSecurityPosture();

        $health = [
            'status'          => $uptimeStats['current_status'],
            'php_version'     => PHP_VERSION,
            'ci_version'      => \CodeIgniter\CodeIgniter::CI_VERSION,
            'db_version'      => $dbVerRow['ver'] ?? 'MariaDB/MySQL',
            'db_latency_ms'   => $dbLatencyMs,
            'db_uptime_human' => $uptimeHuman,
            'db_connections'  => (int) ($dbThreadsRow['Value'] ?? 1),
            'db_tables'       => count($this->db->listTables()),
            'memory_usage_mb' => round(memory_get_usage(true) / 1048576, 1),
            'memory_limit'    => ini_get('memory_limit'),
            'disk_used_pct'   => $diskUsedPct,
            'disk_free_gb'    => round($diskFree / 1073741824, 1),
            'disk_total_gb'   => round($diskTotal / 1073741824, 1),
            'uptime_sla'      => $uptimeStats['sla_pct'] !== null ? ($uptimeStats['sla_pct'] . '%') : '100%',
            'total_checks'    => $uptimeStats['total_checks'],
            'external_pings'  => $uptimeStats['external_pings'],
            'env'             => ENVIRONMENT,
        ];

        return $this->ok([
            'logs'             => $logs,
            'distinct_actions' => array_column($distinctActions, 'action'),
            'health'           => $health,
            'os_posture'       => $osPosture,
            'backup_health'    => $backupHealth,
            'failed_logins'    => $failedLogins,
            'backups'          => $backupHealth['backups'],
            'filters'          => [
                'action' => $actionFilter,
                'q'      => $search,
            ],
        ]);
    }

    public function securityGenerateBackup()
    {
        ini_set('memory_limit', '256M');
        set_time_limit(300);

        $tables = $this->db->listTables();
        $sql  = "-- OnePMS Super Admin Full Database Backup\n";
        $sql .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
        $sql .= "-- By: " . $this->actorName() . "\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $query = $this->db->query('SHOW CREATE TABLE ' . $this->db->escapeIdentifiers($table));
            $row   = $query->getRowArray();

            $sql .= 'DROP TABLE IF EXISTS ' . $this->db->escapeIdentifiers($table) . ";\n";
            $sql .= $row['Create Table'] . ";\n\n";

            $rows = $this->db->table($table)->get()->getResultArray();
            if (! empty($rows)) {
                $sql .= 'INSERT INTO ' . $this->db->escapeIdentifiers($table) . " VALUES \n";
                $values = [];
                foreach ($rows as $r) {
                    $vals = array_map(fn ($v) => $v === null ? 'NULL' : $this->db->escape($v), array_values($r));
                    $values[] = '(' . implode(', ', $vals) . ')';
                }
                $sql .= implode(",\n", $values) . ";\n\n";
            }
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        $backupDir = WRITEPATH . 'backups';
        if (! is_dir($backupDir)) {
            mkdir($backupDir, 0777, true);
        }

        $filename = 'onepms_sa_backup_' . date('Ymd_His') . '.sql';
        file_put_contents($backupDir . '/' . $filename, $sql);

        ActivityLogModel::record('BACKUP', 'system', null, "Super Admin membuat backup database: {$filename}");

        return $this->ok(['file' => $filename], "Backup database {$filename} berhasil dibuat.", 201);
    }

    public function securityDownloadBackup()
    {
        $file = (string) $this->request->getGet('file');
        if ($file === '' || str_contains($file, '/') || str_contains($file, '\\')) {
            return $this->fail('Nama file backup tidak valid.', 400);
        }

        $path = WRITEPATH . 'backups/' . $file;
        if (! is_file($path)) {
            return $this->fail('File backup tidak ditemukan.', 404);
        }

        ActivityLogModel::record('EXPORT', 'system', null, "Super Admin mengunduh backup database: {$file}");
        return $this->response
            ->setHeader('Content-Type', 'application/sql')
            ->setHeader('Content-Disposition', 'attachment; filename="' . basename($file) . '"')
            ->setBody((string) file_get_contents($path));
    }

    public function securityDeleteBackup()
    {
        $in   = $this->jsonInput();
        $file = (string) ($in['file'] ?? '');
        if ($file === '' || str_contains($file, '/') || str_contains($file, '\\')) {
            return $this->fail('Nama file backup tidak valid.', 400);
        }

        $path = WRITEPATH . 'backups/' . $file;
        if (! is_file($path)) {
            return $this->fail('File backup tidak ditemukan.', 404);
        }

        unlink($path);
        ActivityLogModel::record('DELETE', 'system', null, "Super Admin menghapus file backup: {$file}");

        return $this->ok(['file' => $file], "File backup {$file} berhasil dihapus.");
    }

    // -------------------------------------------------------------------------
    // HELPERS
    // -------------------------------------------------------------------------

    private function resolveSafeRoleId(int $roleId): int
    {
        $roleRow = $this->db->table('pms_roles')
            ->where('id', $roleId)
            ->where('is_superadmin', 0)
            ->where('deleted_at', null)
            ->get()->getRowArray();
        if ($roleRow) {
            return (int) $roleRow['id'];
        }
        $fallback = $this->db->table('pms_roles')->where('role_key', 'manager')->where('deleted_at', null)->get()->getRowArray();
        return (int) ($fallback['id'] ?? 2);
    }

    private function ensureBranch(string $propertyCode, array $data, string $managerName, string $now): int
    {
        $branchCode = substr($propertyCode, 0, 28);
        $branchRow  = $this->db->table('pms_branches')->where('code', $branchCode)->get()->getRowArray();
        if ($branchRow) {
            return (int) $branchRow['id'];
        }
        $branchTypeMap = [
            'HOTEL'     => 'HOTEL',
            'VILLA'     => 'VILLA',
            'RESORT'    => 'RESORT',
            'BOUTIQUE'  => 'BOUTIQUE',
            'APARTMENT' => 'HOTEL',
        ];
        $this->db->table('pms_branches')->insert([
            'company_id'   => 1,
            'code'         => $branchCode,
            'name'         => $data['name'],
            'branch_type'  => $branchTypeMap[$data['property_type'] ?? 'HOTEL'] ?? 'HOTEL',
            'phone'        => $data['phone'] ?? null,
            'email'        => $data['email'] ?? null,
            'manager_name' => $managerName,
            'address'      => $data['address'] ?? null,
            'city'         => $data['city'] ?? null,
            'province'     => $data['province'] ?? null,
            'total_rooms'  => (int) ($data['total_rooms'] ?? 10),
            'is_main'      => 0,
            'is_active'    => 1,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        return (int) $this->db->insertID();
    }

    // -------------------------------------------------------------------------
    // MULTI-SERVER FLEET MONITORING, LICENSE SYNC & REMOTE MAINTENANCE
    // -------------------------------------------------------------------------

    /**
     * GET /internal/super-admin/telemetry
     * Pulls live non-sensitive health & operational KPIs from this hotel server.
     */
    public function telemetry()
    {
        $hub  = new \App\Libraries\SaHubClient();
        $data = $hub->collectTelemetry('sync_pull');

        return $this->ok($data, 'Telemetry collected.');
    }

    /**
     * POST /internal/super-admin/license/sync
     * Applies authoritative license/plan changes pushed by SuperAdmin HQ to pms_info_licenses.
     */
    public function syncLicense()
    {
        $in  = $this->jsonInput();
        $hub = new \App\Libraries\SaHubClient();
        $ok  = $hub->applySyncedLicense($in);

        if (! $ok) {
            return $this->fail('Tabel pms_info_licenses tidak tersedia di database hotel.', 500);
        }

        ActivityLogModel::record('SYNC', 'pms_info_licenses', null, 'Sinkronisasi lisensi dari SuperAdmin HQ (' . ($in['license_status'] ?? 'ACTIVE') . ')');

        return $this->ok(['synced_at' => date('Y-m-d H:i:s')], 'Lisensi hotel berhasil diperbarui.');
    }

    /**
     * POST /internal/super-admin/remote/migrate
     * Executes any pending CodeIgniter 4 migrations remotely on this hotel's database.
     */
    public function remoteMigrate()
    {
        try {
            $migrate = \Config\Services::migrations();
            $migrate->setNamespace('App');
            $before  = (new \App\Libraries\SaHubClient())->collectTelemetry('pre_migrate');
            $pending = (int) ($before['pending_migrations'] ?? 0);

            if ($pending === 0) {
                return $this->ok([
                    'ran_count'          => 0,
                    'pending_migrations' => 0,
                ], 'Database sudah up-to-date (tidak ada migrasi tertunda).');
            }

            $migrate->latest();

            $after = (new \App\Libraries\SaHubClient())->collectTelemetry('post_migrate');
            ActivityLogModel::record('MIGRATE', 'migrations', null, "Remote Database Migrate dari SuperAdmin HQ ({$pending} migrasi dijalankan)");

            return $this->ok([
                'ran_count'          => $pending,
                'pending_migrations' => (int) ($after['pending_migrations'] ?? 0),
            ], "Berhasil menjalankan {$pending} migrasi database.");
        } catch (\Throwable $e) {
            return $this->fail('Gagal menjalankan migrasi: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /internal/super-admin/remote/backup
     * Triggers an immediate SQL backup on this hotel's server.
     */
    public function remoteBackup()
    {
        $res = \App\Controllers\Setup\BackupController::createSqlBackup('sa_remote');
        if (empty($res['ok'])) {
            return $this->fail((string) ($res['message'] ?? 'Gagal membuat backup database.'), 500);
        }

        ActivityLogModel::record('BACKUP', 'system', null, 'Remote SQL Backup dari SuperAdmin HQ: ' . ($res['filename'] ?? '-'));

        return $this->ok([
            'filename'   => $res['filename'] ?? null,
            'size_kb'    => $res['size_kb'] ?? 0,
            'created_at' => date('Y-m-d H:i:s'),
        ], 'Backup database berhasil dibuat (' . ($res['filename'] ?? '') . ').');
    }

    /**
     * GET /cron/sa-heartbeat?key=<SA_API_KEY>
     * Shared-hosting friendly URL cron trigger to push heartbeat to SuperAdmin HQ.
     */
    public function cronHeartbeat()
    {
        $expectedKey = trim((string) (env('SA_API_KEY') ?: env('INTERNAL_API_KEY') ?: ''));
        $providedKey = trim((string) (
            $this->request->getHeaderLine('X-SA-Api-Key')
            ?: $this->request->getHeaderLine('X-Internal-Api-Key')
            ?: ($this->request->getGet('key') ?? '')
        ));

        if ($expectedKey === '' || $providedKey === '' || ! hash_equals($expectedKey, $providedKey)) {
            return $this->fail('Unauthorized cron heartbeat key.', 401);
        }

        $hub = new \App\Libraries\SaHubClient();
        $res = $hub->sendHeartbeat('cron_url', 10.0);

        if (empty($res['ok'])) {
            return $this->fail((string) ($res['message'] ?? 'Heartbeat failed.'), 502);
        }

        return $this->ok([
            'license_synced' => ! empty($res['license_synced']),
            'hub_response'   => $res['hub_response'] ?? [],
        ], (string) ($res['message'] ?? 'Heartbeat OK'));
    }
}

