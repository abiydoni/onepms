<?php

namespace App\Controllers;

use App\Libraries\SecurityGuard;
use App\Models\ActivityLogModel;
use App\Models\PmsUserModel;

class LoginController extends BaseController
{
    /** POST /login/auth */
    public function auth()
    {
        $session   = service('session');
        $userModel = new PmsUserModel();
        $ip        = SecurityGuard::getClientIp($this->request);
        $ua        = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
        $policy    = SecurityGuard::getPolicy();

        $username = trim(strtolower((string) $this->request->getPost('username')));
        $password = (string) $this->request->getPost('password');

        // 1. IP Whitelist Gate (if enabled)
        if (! SecurityGuard::isIpAllowed($ip)) {
            SecurityGuard::logEvent('IP_BLOCKED', 'CRITICAL', $username, null, null, $ip, $ua, 'Access denied: IP not on hotel whitelist');
            return redirect()->to('/')->with('error', ld('App.sec_err_ip_blocked') . " ({$ip})");
        }

        // 2. Brute-Force Rate Limit Gate
        $bf = SecurityGuard::checkBruteForce($ip, $username);
        if (! empty($bf['blocked'])) {
            SecurityGuard::logEvent('BRUTE_LOCK', 'CRITICAL', $username, null, null, $ip, $ua, "Blocked after {$bf['attempts']} failed attempts");
            return redirect()->to('/')->with('error', str_replace(['{max}', '{min}'], [(string) $bf['max'], (string) $bf['minutes']], ld('App.sec_err_brute_locked')));
        }

        // 3. Verify Credentials
        $user = $userModel->attemptLogin($username, $password);
        if (! $user) {
            SecurityGuard::logEvent('LOGIN_FAIL', 'WARN', $username, null, null, $ip, $ua, 'Invalid username or password');
            log_message('error', "Login failed for username: $username from IP: $ip");
            return redirect()->back()->withInput()->with('error', ld('App.sec_err_invalid_creds'));
        }

        // 4. Verify Active Roles
        $userDetails = $userModel->getUserWithRoles((int) $user['id']);
        $activeRoles = $userDetails['roles'] ?? [];
        $isSuper     = ! empty($userDetails['is_superadmin']);

        if (empty($activeRoles)) {
            SecurityGuard::logEvent('LOGIN_FAIL', 'WARN', $username, (int) $user['id'], null, $ip, $ua, 'No active role assigned');
            return redirect()->back()->withInput()->with('error', ld('App.sec_err_no_active_role'));
        }

        // 5. Device Registration & Approval Gate
        $device   = SecurityGuard::resolveOrRegisterDevice($this->request, (int) $user['id'], (string) $user['full_name'], $isSuper);
        $deviceId = (int) ($device['id'] ?? 0);
        $devStat  = (string) ($device['status'] ?? 'Pending');

        if (! empty($policy['enforce_device_approval']) && $devStat !== 'Approved') {
            $sev = $devStat === 'Blocked' ? 'CRITICAL' : 'WARN';
            SecurityGuard::logEvent(
                $devStat === 'Blocked' ? 'DEVICE_BLOCKED' : 'DEVICE_PENDING',
                $sev,
                $username,
                (int) $user['id'],
                $deviceId,
                $ip,
                $ua,
                "Device {$device['device_code']} status={$devStat}"
            );

            $session->setFlashdata('sec_device_info', [
                'device_code' => $device['device_code'] ?? '-',
                'device_name' => $device['device_name'] ?? '-',
                'status'      => $devStat,
                'ip'          => $ip,
                'username'    => $username,
            ]);

            return redirect()->to(base_url('security/device-pending'));
        }

        // 6. Optional 2FA TOTP Gate (when enabled on user)
        if (! empty($user['twofa_enabled']) && ! empty($user['twofa_secret'])) {
            $session->regenerate(true);
            $session->set([
                'pms_2fa_pending_user_id'   => (int) $user['id'],
                'pms_2fa_pending_device_id' => $deviceId,
            ]);
            session_write_close();
            return redirect()->to(base_url('login/2fa'));
        }

        return $this->completeLogin($user, $userDetails, $deviceId, $ip, $ua);
    }

    /** GET /login/2fa */
    public function twoFaForm()
    {
        $pendingUid = (int) session('pms_2fa_pending_user_id');
        if ($pendingUid <= 0) {
            return redirect()->to('/');
        }
        return view('security/verify_2fa');
    }

    /** POST /login/2fa/verify */
    public function verifyTwoFa()
    {
        $session    = service('session');
        $pendingUid = (int) $session->get('pms_2fa_pending_user_id');
        $deviceId   = (int) $session->get('pms_2fa_pending_device_id');
        $code       = trim((string) $this->request->getPost('totp_code'));
        $ip         = SecurityGuard::getClientIp($this->request);
        $ua         = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);

        if ($pendingUid <= 0) {
            return redirect()->to('/');
        }

        $userModel = new PmsUserModel();
        $user      = $userModel->find($pendingUid);
        if (! $user || empty($user['is_active']) || empty($user['twofa_secret'])) {
            $session->remove(['pms_2fa_pending_user_id', 'pms_2fa_pending_device_id']);
            return redirect()->to('/')->with('error', ld('App.sec_err_invalid_creds'));
        }

        if (! SecurityGuard::verifyTotpCode((string) $user['twofa_secret'], $code)) {
            SecurityGuard::logEvent('2FA_FAIL', 'WARN', $user['username'], $pendingUid, $deviceId, $ip, $ua, 'Invalid 6-digit TOTP code');
            return redirect()->back()->with('error', ld('App.sec_err_2fa_invalid'));
        }

        $userDetails = $userModel->getUserWithRoles($pendingUid);
        $session->remove(['pms_2fa_pending_user_id', 'pms_2fa_pending_device_id']);

        return $this->completeLogin($user, $userDetails, $deviceId, $ip, $ua);
    }

    /** GET /security/device-pending */
    public function devicePending()
    {
        $info = session()->getFlashdata('sec_device_info');
        if (! $info) {
            $dev = SecurityGuard::getCurrentRegisteredDevice();
            $info = $dev ? [
                'device_code' => $dev['device_code'],
                'device_name' => $dev['device_name'],
                'status'      => $dev['status'],
                'ip'          => SecurityGuard::getClientIp($this->request),
                'username'    => '-',
            ] : [
                'device_code' => 'UNKNOWN',
                'device_name' => SecurityGuard::parseBrowserOs((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')),
                'status'      => 'Pending',
                'ip'          => SecurityGuard::getClientIp($this->request),
                'username'    => '-',
            ];
        }

        return view('security/device_pending', ['info' => $info]);
    }

    private function completeLogin(array $user, array $userDetails, int $deviceId, string $ip, string $ua)
    {
        $session     = service('session');
        $activeRoles = $userDetails['roles'] ?? [];
        $roleNames   = array_values(array_filter(array_column($activeRoles, 'name')));
        $roleIds     = array_values(array_map('intval', array_column($activeRoles, 'id')));
        $sessToken   = bin2hex(random_bytes(32));

        $isSuper        = ! empty($userDetails['is_superadmin']);
        $roleLevel      = (int) ($userDetails['role_level'] ?? \App\Models\PmsRoleModel::LEVEL_STAFF);
        $canAllBranches = ! empty($userDetails['can_access_all_branches']) || $isSuper;
        $branchId       = ! empty($user['branch_id']) ? (int) $user['branch_id'] : null;
        $branch         = null;
        $db             = \Config\Database::connect();

        if ($db->tableExists('pms_branches')) {
            if ($branchId) {
                $branch = $db->table('pms_branches')
                    ->select('id, code, name')
                    ->where('id', $branchId)
                    ->where('deleted_at', null)
                    ->get()->getRowArray();
            }
            // Property-scoped users (Admin Property & Staff) without explicit branch_id auto-bind to the main active property
            if (! $branch && ! $canAllBranches) {
                $branch = $db->table('pms_branches')
                    ->select('id, code, name')
                    ->where('is_active', 1)
                    ->where('deleted_at', null)
                    ->orderBy('is_main', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->limit(1)
                    ->get()->getRowArray();
                if ($branch) {
                    $branchId = (int) $branch['id'];
                }
            }
        }

        // Persist single active session token on pms_users
        $db->table('pms_users')
            ->where('id', (int) $user['id'])
            ->update(['active_session_token' => $sessToken]);

        $session->regenerate(true);
        $session->set([
            'pms_user_id'          => (int) $user['id'],
            'pms_user_name'        => $user['full_name'],
            'pms_user_role'        => ! empty($roleNames) ? implode(' · ', $roleNames) : 'Staff',
            'pms_user_role_ids'    => $roleIds,
            'pms_is_superadmin'    => $isSuper,
            'pms_role_level'       => $roleLevel,
            'pms_can_all_branches' => $canAllBranches,
            'pms_branch_id'        => $branchId,
            'pms_branch_code'      => $branch['code'] ?? null,
            'pms_branch_name'      => $branch['name'] ?? null,
            'pms_session_token'    => $sessToken,
            'pms_device_id'        => $deviceId,
            'pms_last_activity'    => time(),
            'logged_in'            => true,
        ]);

        SecurityGuard::logEvent('LOGIN_OK', 'INFO', $user['username'], (int) $user['id'], $deviceId ?: null, $ip, $ua, 'Authenticated [' . implode(', ', $roleNames) . ']');
        ActivityLogModel::record('LOGIN', 'pms_users', $user['id'], 'Login: ' . $user['username'] . ' [' . implode(', ', $roleNames) . ']');

        session_write_close();

        return redirect()->to(base_url())->with('success', 'Selamat datang kembali, ' . $user['full_name']);
    }

    public function logout()
    {
        $uid = session('pms_user_id');
        if ($uid) {
            \Config\Database::connect()->table('pms_users')
                ->where('id', (int) $uid)
                ->update(['active_session_token' => null]);
            ActivityLogModel::record('LOGOUT', 'pms_users', $uid, 'Logout user #' . $uid);
        }
        service('session')->destroy();
        return redirect()->to('/');
    }
}
