<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table            = 'pms_activity_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = false;
    protected $protectFields    = true;
    protected $skipValidation   = true;

    protected $allowedFields = [
        'user_id',
        'username',
        'action',
        'table_name',
        'record_id',
        'summary',
        'old_data',
        'new_data',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    /**
     * Record an audit trail entry safely (never interrupts primary database transactions).
     */
    public static function record(
        string $action,
        string $tableName,
        $recordId = null,
        ?string $summary = null,
        ?array $oldData = null,
        ?array $newData = null
    ): void {
        if ($tableName === 'pms_activity_logs') {
            return;
        }

        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('pms_activity_logs')) {
                return;
            }

            $userId   = null;
            $username = 'System';
            $ip       = null;
            $ua       = null;

            try {
                $session = service('session');
                if ($session) {
                    $uid = $session->get('pms_user_id');
                    if (! empty($uid)) {
                        $userId = (int) $uid;
                    }
                    $uName = $session->get('pms_user_name') ?: $session->get('pms_full_name') ?: $session->get('pms_username');
                    if (! empty($uName)) {
                        $username = (string) $uName;
                    }
                }
            } catch (\Throwable $e) {
                // CLI or session unavailable
            }

            if ($userId !== null && $username === 'System') {
                $uRow = $db->table('pms_users')->select('username, full_name')->where('id', $userId)->get()->getRowArray();
                if ($uRow) {
                    $username = (string) ($uRow['full_name'] ?: $uRow['username'] ?: ('User #' . $userId));
                }
            }

            try {
                $request = service('request');
                if ($request && method_exists($request, 'getUri')) {
                    $path = trim(str_replace('index.php', '', $request->getUri()->getPath()), '/');
                    if ($userId === null && str_starts_with($path, 'internal/super-admin/')) {
                        $hdrUid  = (int) $request->getHeaderLine('X-SuperAdmin-User-Id');
                        $hdrName = trim((string) $request->getHeaderLine('X-SuperAdmin-User-Name'));
                        if ($hdrUid > 0) {
                            $userId = $hdrUid;
                        }
                        if ($hdrName !== '') {
                            $username = $hdrName;
                        }
                    }
                }
                if ($request && method_exists($request, 'getIPAddress')) {
                    $ip = substr((string) $request->getIPAddress(), 0, 45);
                    if (method_exists($request, 'getUserAgent')) {
                        $ua = substr((string) $request->getUserAgent()->getAgentString(), 0, 255);
                    }
                }
            } catch (\Throwable $e) {
                // Ignore in CLI
            }

            $oldClean = $oldData !== null ? self::sanitizePayload($oldData) : null;
            $newClean = $newData !== null ? self::sanitizePayload($newData) : null;

            if ($summary === null || $summary === '') {
                $summary = strtoupper($action) . ' ' . $tableName . ($recordId !== null ? ' #' . $recordId : '');
            }

            $db->table('pms_activity_logs')->insert([
                'user_id'    => $userId,
                'username'   => substr($username, 0, 100),
                'action'     => substr(strtoupper($action), 0, 20),
                'table_name' => substr($tableName, 0, 64),
                'record_id'  => $recordId !== null ? substr((string) $recordId, 0, 64) : null,
                'summary'    => substr($summary, 0, 255),
                'old_data'   => $oldClean !== null ? json_encode($oldClean, JSON_UNESCAPED_UNICODE) : null,
                'new_data'   => $newClean !== null ? json_encode($newClean, JSON_UNESCAPED_UNICODE) : null,
                'ip_address' => $ip,
                'user_agent' => $ua,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // Silently ignore logging failures so business operations always succeed
        }
    }

    private static function sanitizePayload(array $data): array
    {
        $sensitiveKeys = ['password', 'password_hash', 'remember_token', 'token', 'secret', 'api_key'];
        $clean         = [];
        foreach ($data as $k => $v) {
            if (in_array(strtolower((string) $k), $sensitiveKeys, true)) {
                $clean[$k] = '***';
            } else {
                $clean[$k] = $v;
            }
        }
        return $clean;
    }
}
