<?php

namespace App\Libraries;

use App\Models\RegisteredDeviceModel;
use App\Models\SecurityEventModel;
use App\Models\SecuritySettingModel;
use CodeIgniter\HTTP\RequestInterface;

class SecurityGuard
{
    public const DEVICE_COOKIE_NAME = 'onepms_dev_id';
    private static ?array $cachedPolicy = null;

    public static function getPolicy(bool $fresh = false): array
    {
        if (self::$cachedPolicy !== null && ! $fresh) {
            return self::$cachedPolicy;
        }

        $defaults = [
            'enforce_ip_whitelist'    => 0,
            'allow_localhost'         => 1,
            'enforce_device_approval' => 1,
            'single_session_per_user' => 1,
            'require_2fa_privileged'  => 0,
            'max_login_attempts'      => 5,
            'lockout_minutes'         => 15,
            'session_idle_minutes'    => 30,
        ];

        try {
            $db = \Config\Database::connect();
            if ($db->tableExists('pms_security_settings')) {
                $row = $db->table('pms_security_settings')->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();
                if ($row) {
                    self::$cachedPolicy = array_merge($defaults, $row);
                    return self::$cachedPolicy;
                }
            }
        } catch (\Throwable $e) {
            // Fallback to safe defaults
        }

        self::$cachedPolicy = $defaults;
        return self::$cachedPolicy;
    }

    public static function clearPolicyCache(): void
    {
        self::$cachedPolicy = null;
    }

    /**
     * Secret key for HMAC-signing device cookies (never exposed to browser JS).
     */
    private static function getSigningKey(): string
    {
        $envKey = (string) (env('encryption.key') ?: '');
        if ($envKey !== '') {
            return hash('sha256', 'onepms-device-hmac|' . $envKey, true);
        }
        return hash('sha256', 'onepms-device-hmac|' . APPPATH . '|' . FCPATH, true);
    }

    public static function getClientIp(?RequestInterface $request = null): string
    {
        if ($request && method_exists($request, 'getIPAddress')) {
            return (string) $request->getIPAddress();
        }
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
    }

    public static function isLocalhostIp(string $ip): bool
    {
        return in_array(trim($ip), ['127.0.0.1', '::1', 'localhost'], true);
    }

    /**
     * Check whether IP matches active pms_ip_whitelist entries (supports exact IP and IPv4/IPv6 CIDR).
     */
    public static function isIpAllowed(string $ip): bool
    {
        $policy = self::getPolicy();
        if (empty($policy['enforce_ip_whitelist'])) {
            return true;
        }
        if (! empty($policy['allow_localhost']) && self::isLocalhostIp($ip)) {
            return true;
        }

        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('pms_ip_whitelist')) {
                return true;
            }
            $rows = $db->table('pms_ip_whitelist')
                ->where('deleted_at', null)
                ->where('is_active', 1)
                ->get()->getResultArray();

            foreach ($rows as $r) {
                $rule = trim((string) ($r['ip_or_cidr'] ?? ''));
                if ($rule !== '' && self::ipMatchesRule($ip, $rule)) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            return false;
        }

        return false;
    }

    public static function ipMatchesRule(string $ip, string $rule): bool
    {
        if ($ip === $rule) {
            return true;
        }
        if (! str_contains($rule, '/')) {
            return false;
        }

        [$subnet, $bits] = explode('/', $rule, 2);
        $bits = (int) $bits;

        $ipBin  = @inet_pton($ip);
        $subBin = @inet_pton($subnet);
        if ($ipBin === false || $subBin === false || strlen($ipBin) !== strlen($subBin)) {
            return false;
        }

        $maxBits = strlen($ipBin) * 8;
        if ($bits < 0 || $bits > $maxBits) {
            return false;
        }

        $fullBytes = intdiv($bits, 8);
        $remBits   = $bits % 8;

        if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($subBin, 0, $fullBytes)) {
            return false;
        }
        if ($remBits > 0) {
            $mask = (0xFF << (8 - $remBits)) & 0xFF;
            if ((ord($ipBin[$fullBytes]) & $mask) !== (ord($subBin[$fullBytes]) & $mask)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Brute-force protection: check failed login count within lockout window by IP or username.
     */
    public static function checkBruteForce(string $ip, string $username): array
    {
        $policy  = self::getPolicy();
        $maxTry  = max(3, (int) ($policy['max_login_attempts'] ?? 5));
        $winMins = max(1, (int) ($policy['lockout_minutes'] ?? 15));
        $since   = date('Y-m-d H:i:s', time() - ($winMins * 60));

        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('pms_security_events')) {
                return ['blocked' => false, 'attempts' => 0, 'minutes' => $winMins];
            }

            $ipFails = (int) $db->table('pms_security_events')
                ->where('event_type', 'LOGIN_FAIL')
                ->where('ip_address', $ip)
                ->where('created_at >=', $since)
                ->countAllResults();

            $userFails = $username !== '' ? (int) $db->table('pms_security_events')
                ->where('event_type', 'LOGIN_FAIL')
                ->where('username', $username)
                ->where('created_at >=', $since)
                ->countAllResults() : 0;

            $attempts = max($ipFails, $userFails);
            return [
                'blocked'  => $attempts >= $maxTry,
                'attempts' => $attempts,
                'max'      => $maxTry,
                'minutes'  => $winMins,
            ];
        } catch (\Throwable $e) {
            return ['blocked' => false, 'attempts' => 0, 'minutes' => $winMins];
        }
    }

    /**
     * Extract and HMAC-verify raw token from HttpOnly device cookie.
     */
    public static function readVerifiedDeviceTokenHash(): ?string
    {
        $rawCookie = (string) ($_COOKIE[self::DEVICE_COOKIE_NAME] ?? '');
        if ($rawCookie === '' || ! str_contains($rawCookie, '.')) {
            return null;
        }
        [$token, $sig] = explode('.', $rawCookie, 2);
        if (strlen($token) < 32 || $sig === '') {
            return null;
        }
        $expected = hash_hmac('sha256', $token, self::getSigningKey());
        if (! hash_equals($expected, $sig)) {
            return null;
        }
        return hash('sha256', $token);
    }

    public static function setDeviceCookie(string $rawToken): void
    {
        $sig     = hash_hmac('sha256', $rawToken, self::getSigningKey());
        $value   = $rawToken . '.' . $sig;
        $isHttps = (! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

        setcookie(self::DEVICE_COOKIE_NAME, $value, [
            'expires'  => time() + (365 * 86400),
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::DEVICE_COOKIE_NAME] = $value;
    }

    public static function parseBrowserOs(string $ua): string
    {
        $browser = 'Browser';
        if (str_contains($ua, 'Edg/')) $browser = 'Edge';
        elseif (str_contains($ua, 'Chrome/')) $browser = 'Chrome';
        elseif (str_contains($ua, 'Firefox/')) $browser = 'Firefox';
        elseif (str_contains($ua, 'Safari/')) $browser = 'Safari';

        $os = 'Unknown OS';
        if (str_contains($ua, 'Windows NT 10')) $os = 'Windows 10/11';
        elseif (str_contains($ua, 'Windows')) $os = 'Windows';
        elseif (str_contains($ua, 'Mac OS X')) $os = 'macOS';
        elseif (str_contains($ua, 'Android')) $os = 'Android';
        elseif (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad')) $os = 'iOS';
        elseif (str_contains($ua, 'Linux')) $os = 'Linux';

        return $browser . ' / ' . $os;
    }

    /**
     * Verify current device cookie against pms_registered_devices (used on login & every request).
     */
    public static function getCurrentRegisteredDevice(): ?array
    {
        $hash = self::readVerifiedDeviceTokenHash();
        if (! $hash) {
            return null;
        }
        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('pms_registered_devices')) {
                return null;
            }
            return $db->table('pms_registered_devices')
                ->where('device_token_hash', $hash)
                ->where('deleted_at', null)
                ->get()->getRowArray() ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Resolve existing device or register a new one on login.
     * Bootstrap Rule: if ZERO Approved devices exist yet and user is Superadmin, auto-approve the first admin device
     * so the admin can access Security & Devices to approve staff devices. Every other device starts as Pending.
     */
    public static function resolveOrRegisterDevice(RequestInterface $request, int $userId, string $fullName, bool $isSuperAdmin): array
    {
        $ip       = self::getClientIp($request);
        $ua       = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'), 0, 250);
        $now      = date('Y-m-d H:i:s');
        $devModel = new RegisteredDeviceModel();

        $existing = self::getCurrentRegisteredDevice();
        if ($existing) {
            $devModel->update((int) $existing['id'], [
                'last_ip'      => $ip,
                'last_seen_at' => $now,
                'user_id'      => $existing['user_id'] ?: $userId,
            ]);
            return $devModel->find((int) $existing['id']) ?: $existing;
        }

        // Issue new cryptographically strong device token
        $rawToken  = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        self::setDeviceCookie($rawToken);

        $approvedCnt = $devModel->where('status', 'Approved')->countAllResults();
        $autoApprove = ($approvedCnt === 0 && $isSuperAdmin);
        $browserOs   = self::parseBrowserOs($ua);
        $devCode     = 'DEV-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

        $newId = (int) $devModel->insert([
            'device_code'       => $devCode,
            'device_token_hash' => $tokenHash,
            'device_name'       => ($autoApprove ? 'Primary Admin' : $fullName) . ' (' . $browserOs . ')',
            'user_id'           => $userId,
            'browser_os'        => $browserOs,
            'user_agent'        => $ua,
            'last_ip'           => $ip,
            'status'            => $autoApprove ? 'Approved' : 'Pending',
            'approved_by'       => $autoApprove ? $userId : null,
            'approved_at'       => $autoApprove ? $now : null,
            'last_seen_at'      => $now,
            'notes'             => $autoApprove ? 'Auto-trusted initial Superadmin workstation' : 'Awaiting IT / Superadmin approval',
            'created_by'        => $userId,
        ], true);

        return $devModel->find($newId) ?: [
            'id'          => $newId,
            'device_code' => $devCode,
            'status'      => $autoApprove ? 'Approved' : 'Pending',
        ];
    }

    public static function logEvent(
        string $eventType,
        string $severity = 'INFO',
        ?string $username = null,
        ?int $userId = null,
        ?int $deviceId = null,
        ?string $ip = null,
        ?string $ua = null,
        string $details = ''
    ): void {
        try {
            $db = \Config\Database::connect();
            if (! $db->tableExists('pms_security_events')) {
                return;
            }
            (new SecurityEventModel())->insert([
                'event_type' => $eventType,
                'severity'   => in_array($severity, ['INFO', 'WARN', 'CRITICAL'], true) ? $severity : 'INFO',
                'username'   => $username ? substr($username, 0, 100) : null,
                'user_id'    => $userId ?: null,
                'device_id'  => $deviceId ?: null,
                'ip_address' => $ip ? substr($ip, 0, 64) : self::getClientIp(),
                'user_agent' => substr((string) ($ua ?? ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 250) ?: null,
                'details'    => $details !== '' ? $details : null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            // Never crash application flow if audit log write fails
        }
    }

    // =========================================================================
    // RFC 6238 TOTP (Google Authenticator / Authy compatible, zero dependencies)
    // =========================================================================
    public static function generateTotpSecret(int $length = 16): string
    {
        $chars  = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= $chars[random_int(0, 31)];
        }
        return $secret;
    }

    private static function base32Decode(string $input): string
    {
        $map    = array_flip(str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'));
        $input  = strtoupper(preg_replace('/[^A-Z2-7]/', '', $input));
        $buffer = 0;
        $bits   = 0;
        $out    = '';

        foreach (str_split($input) as $ch) {
            if (! isset($map[$ch])) continue;
            $buffer = ($buffer << 5) | $map[$ch];
            $bits  += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $out  .= chr(($buffer >> $bits) & 0xFF);
            }
        }
        return $out;
    }

    public static function computeTotpCode(string $secret, ?int $timeSlice = null): string
    {
        $timeSlice ??= (int) floor(time() / 30);
        $key         = self::base32Decode($secret);
        $timeBytes   = pack('N*', 0) . pack('N*', $timeSlice);
        $hmac        = hash_hmac('sha1', $timeBytes, $key, true);
        $offset      = ord(substr($hmac, -1)) & 0x0F;
        $value       = (
            ((ord($hmac[$offset]) & 0x7F) << 24) |
            ((ord($hmac[$offset + 1]) & 0xFF) << 16) |
            ((ord($hmac[$offset + 2]) & 0xFF) << 8) |
            (ord($hmac[$offset + 3]) & 0xFF)
        ) % 1000000;

        return str_pad((string) $value, 6, '0', STR_PAD_LEFT);
    }

    public static function verifyTotpCode(string $secret, string $code, int $window = 1): bool
    {
        $clean = preg_replace('/\D/', '', $code);
        if (strlen($clean) !== 6 || $secret === '') {
            return false;
        }
        $nowSlice = (int) floor(time() / 30);
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals(self::computeTotpCode($secret, $nowSlice + $i), $clean)) {
                return true;
            }
        }
        return false;
    }

    public static function getTotpOtpAuthUri(string $secret, string $username, string $issuer = 'OnePMS'): string
    {
        $label = rawurlencode($issuer . ':' . $username);
        return 'otpauth://totp/' . $label . '?secret=' . rawurlencode($secret) . '&issuer=' . rawurlencode($issuer);
    }
}
