<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Libraries\SecurityGuard;
use App\Models\IpWhitelistModel;
use App\Models\PmsUserModel;
use App\Models\RegisteredDeviceModel;
use App\Models\SecurityEventModel;
use App\Models\SecuritySettingModel;

class SecurityController extends BaseController
{
    protected SecuritySettingModel $settingModel;
    protected RegisteredDeviceModel $deviceModel;
    protected IpWhitelistModel $ipModel;
    protected SecurityEventModel $eventModel;

    public function __construct()
    {
        $this->settingModel = new SecuritySettingModel();
        $this->deviceModel  = new RegisteredDeviceModel();
        $this->ipModel      = new IpWhitelistModel();
        $this->eventModel   = new SecurityEventModel();
    }

    public function index()
    {
        $db     = \Config\Database::connect();
        $tab    = (string) ($this->request->getGet('tab') ?: 'devices');
        $policy = SecurityGuard::getPolicy(true);
        $curIp  = SecurityGuard::getClientIp($this->request);
        $curDev = SecurityGuard::getCurrentRegisteredDevice();

        $devices = $db->table('pms_registered_devices d')
            ->select('d.*, u.username AS user_username, u.full_name AS user_full_name, u2.full_name AS approver_name')
            ->join('pms_users u', 'u.id = d.user_id', 'left')
            ->join('pms_users u2', 'u2.id = d.approved_by', 'left')
            ->where('d.deleted_at', null)
            ->orderBy("FIELD(d.status, 'Pending', 'Approved', 'Blocked')", '', false)
            ->orderBy('d.last_seen_at', 'DESC')
            ->get()->getResultArray();

        $ipRules = $this->ipModel->orderBy('id', 'DESC')->findAll();
        $events  = $this->eventModel->orderBy('id', 'DESC')->limit(150)->get()->getResultArray();

        $kpi = ['pending_dev' => 0, 'approved_dev' => 0, 'blocked_dev' => 0, 'ip_rules' => 0, 'alerts_24h' => 0];
        foreach ($devices as $dv) {
            if ($dv['status'] === 'Pending') $kpi['pending_dev']++;
            elseif ($dv['status'] === 'Approved') $kpi['approved_dev']++;
            elseif ($dv['status'] === 'Blocked') $kpi['blocked_dev']++;
        }
        foreach ($ipRules as $ir) {
            if (! empty($ir['is_active'])) $kpi['ip_rules']++;
        }
        $since24 = date('Y-m-d H:i:s', time() - 86400);
        $kpi['alerts_24h'] = (int) $db->table('pms_security_events')
            ->whereIn('severity', ['WARN', 'CRITICAL'])
            ->where('created_at >=', $since24)
            ->countAllResults();

        $curUserId = (int) (session('pms_user_id') ?? session('user_id') ?? 0);
        $curUser   = $curUserId > 0 ? (new PmsUserModel())->find($curUserId) : null;
        $totpUri   = ($curUser && ! empty($curUser['twofa_secret']))
            ? SecurityGuard::getTotpOtpAuthUri((string) $curUser['twofa_secret'], (string) $curUser['username'])
            : '';

        $this->viewData['title']          = ld('App.sec_page_title');
        $this->viewData['tab']            = in_array($tab, ['devices', 'ip', 'policy', 'logs'], true) ? $tab : 'devices';
        $this->viewData['policy']         = $policy;
        $this->viewData['devices']        = $devices;
        $this->viewData['ip_rules']       = $ipRules;
        $this->viewData['events']         = $events;
        $this->viewData['kpi']            = $kpi;
        $this->viewData['current_ip']     = $curIp;
        $this->viewData['current_device'] = $curDev;
        $this->viewData['current_user']   = $curUser;
        $this->viewData['totp_uri']       = $totpUri;

        return view('setup/security', $this->viewData);
    }

    // =========================================================================
    // 1. DEVICE APPROVAL / BLOCK / RENAME / DELETE
    // =========================================================================
    public function approveDevice(int $id)
    {
        $dev = $this->deviceModel->find($id);
        if (! $dev) {
            return redirect()->back()->with('error', ld('App.no_data'));
        }
        $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $this->deviceModel->update($id, [
            'status'      => 'Approved',
            'approved_by' => $uid,
            'approved_at' => date('Y-m-d H:i:s'),
        ]);
        SecurityGuard::logEvent('DEVICE_APPROVED', 'INFO', null, $uid, $id, SecurityGuard::getClientIp($this->request), null, "Approved device {$dev['device_code']} ({$dev['device_name']})");
        return redirect()->to('setup/security?tab=devices')->with('success', ld('App.sec_msg_device_approved'));
    }

    public function blockDevice(int $id)
    {
        $dev = $this->deviceModel->find($id);
        if (! $dev) {
            return redirect()->back()->with('error', ld('App.no_data'));
        }
        $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;
        $this->deviceModel->update($id, ['status' => 'Blocked']);
        SecurityGuard::logEvent('DEVICE_BLOCKED', 'WARN', null, $uid, $id, SecurityGuard::getClientIp($this->request), null, "Blocked/Revoked device {$dev['device_code']}");
        return redirect()->to('setup/security?tab=devices')->with('success', ld('App.sec_msg_device_blocked'));
    }

    public function renameDevice(int $id)
    {
        $dev  = $this->deviceModel->find($id);
        $name = trim((string) $this->request->getPost('device_name'));
        if (! $dev || $name === '') {
            return redirect()->back()->with('error', ld('App.fnb_err_required_fields'));
        }
        $this->deviceModel->update($id, [
            'device_name' => $name,
            'notes'       => trim((string) $this->request->getPost('notes')) ?: null,
        ]);
        return redirect()->to('setup/security?tab=devices')->with('success', ld('App.sec_msg_device_updated'));
    }

    public function deleteDevice(int $id)
    {
        if (! $this->deviceModel->find($id)) {
            return redirect()->back()->with('error', ld('App.no_data'));
        }
        $this->deviceModel->delete($id);
        return redirect()->to('setup/security?tab=devices')->with('success', ld('App.msg_deleted'));
    }

    // =========================================================================
    // 2. IP WHITELIST CRUD
    // =========================================================================
    public function storeIp()
    {
        $label = trim((string) $this->request->getPost('label'));
        $cidr  = trim((string) $this->request->getPost('ip_or_cidr'));
        $notes = trim((string) $this->request->getPost('notes'));

        if ($label === '' || $cidr === '') {
            return redirect()->back()->with('error', ld('App.fnb_err_required_fields'));
        }

        // Validate IP or IP/CIDR
        $ipPart = explode('/', $cidr, 2)[0];
        if (! filter_var($ipPart, FILTER_VALIDATE_IP)) {
            return redirect()->back()->with('error', ld('App.sec_err_invalid_ip'));
        }

        $this->ipModel->insert([
            'label'      => $label,
            'ip_or_cidr' => $cidr,
            'notes'      => $notes !== '' ? $notes : null,
            'is_active'  => 1,
        ]);

        return redirect()->to('setup/security?tab=ip')->with('success', ld('App.sec_msg_ip_saved'));
    }

    public function toggleIp(int $id)
    {
        $row = $this->ipModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', ld('App.no_data'));
        }
        $this->ipModel->update($id, ['is_active' => empty($row['is_active']) ? 1 : 0]);
        return redirect()->to('setup/security?tab=ip')->with('success', ld('App.sec_msg_ip_updated'));
    }

    public function deleteIp(int $id)
    {
        if (! $this->ipModel->find($id)) {
            return redirect()->back()->with('error', ld('App.no_data'));
        }
        $this->ipModel->delete($id);
        return redirect()->to('setup/security?tab=ip')->with('success', ld('App.msg_deleted'));
    }

    // =========================================================================
    // 3. SECURITY POLICY & PERSONAL 2FA TOTP
    // =========================================================================
    public function savePolicy()
    {
        $row = $this->settingModel->orderBy('id', 'ASC')->first();
        $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0) ?: null;

        $data = [
            'enforce_ip_whitelist'    => $this->request->getPost('enforce_ip_whitelist') ? 1 : 0,
            'allow_localhost'         => $this->request->getPost('allow_localhost') ? 1 : 0,
            'enforce_device_approval' => $this->request->getPost('enforce_device_approval') ? 1 : 0,
            'single_session_per_user' => $this->request->getPost('single_session_per_user') ? 1 : 0,
            'require_2fa_privileged'  => $this->request->getPost('require_2fa_privileged') ? 1 : 0,
            'max_login_attempts'      => max(3, min(20, (int) ($this->request->getPost('max_login_attempts') ?: 5))),
            'lockout_minutes'         => max(1, min(1440, (int) ($this->request->getPost('lockout_minutes') ?: 15))),
            'session_idle_minutes'    => max(0, min(1440, (int) ($this->request->getPost('session_idle_minutes') ?: 30))),
            'updated_by'              => $uid,
        ];

        // Safety guard: if enforcing IP whitelist, auto-whitelist admin's current IP so admin never locks out self!
        if ($data['enforce_ip_whitelist'] === 1) {
            $curIp = SecurityGuard::getClientIp($this->request);
            if (! SecurityGuard::isLocalhostIp($curIp) && $this->ipModel->where('ip_or_cidr', $curIp)->where('is_active', 1)->countAllResults() === 0) {
                $this->ipModel->insert([
                    'label'      => 'Admin Setup IP (Auto-Added)',
                    'ip_or_cidr' => $curIp,
                    'notes'      => 'Auto-whitelisted when enabling IP Whitelist',
                    'is_active'  => 1,
                ]);
            }
        }

        if ($row) {
            $this->settingModel->update((int) $row['id'], $data);
        } else {
            $this->settingModel->insert($data);
        }
        SecurityGuard::clearPolicyCache();
        SecurityGuard::logEvent('POLICY_UPDATED', 'INFO', null, $uid, null, SecurityGuard::getClientIp($this->request), null, 'Updated Zero-Trust security policy');

        return redirect()->to('setup/security?tab=policy')->with('success', ld('App.sec_msg_policy_saved'));
    }

    public function enable2fa()
    {
        $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0);
        if ($uid <= 0) {
            return redirect()->to('/');
        }
        $secret = SecurityGuard::generateTotpSecret();
        \Config\Database::connect()->table('pms_users')->where('id', $uid)->update([
            'twofa_secret'  => $secret,
            'twofa_enabled' => 1,
        ]);
        SecurityGuard::logEvent('2FA_ENABLED', 'INFO', null, $uid, null, SecurityGuard::getClientIp($this->request), null, 'Enabled TOTP 2FA on account');
        return redirect()->to('setup/security?tab=policy')->with('success', ld('App.sec_msg_2fa_enabled'));
    }

    public function disable2fa()
    {
        $uid = (int) (session('pms_user_id') ?? session('user_id') ?? 0);
        if ($uid <= 0) {
            return redirect()->to('/');
        }
        \Config\Database::connect()->table('pms_users')->where('id', $uid)->update([
            'twofa_secret'  => null,
            'twofa_enabled' => 0,
        ]);
        SecurityGuard::logEvent('2FA_DISABLED', 'WARN', null, $uid, null, SecurityGuard::getClientIp($this->request), null, 'Disabled TOTP 2FA on account');
        return redirect()->to('setup/security?tab=policy')->with('success', ld('App.sec_msg_2fa_disabled'));
    }
}
