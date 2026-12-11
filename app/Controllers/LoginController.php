<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\PmsUserModel;

class LoginController extends BaseController
{
    /** POST /login/auth */
    public function auth()
    {
        $session    = service('session');
        $userModel  = new PmsUserModel();
        
        $username = trim(strtolower($this->request->getPost('username')));
        $password = $this->request->getPost('password');

        $user = $userModel->attemptLogin($username, $password);

        if (! $user) {
            log_message('error', "Login failed for username: $username. User not found or password mismatch.");
            return redirect()->back()->withInput()->with('error', 'Username atau Password salah.');
        }

        // Ambil detail user dengan seluruh role aktifnya
        $userDetails = $userModel->getUserWithRoles((int) $user['id']);
        $activeRoles = $userDetails['roles'] ?? [];

        if (empty($activeRoles)) {
            log_message('warning', "Login blocked for user #{$user['id']} ($username): no active role assigned.");
            return redirect()->back()->withInput()->with('error', 'Akun Anda belum memiliki role/jabatan aktif. Hubungi Administrator.');
        }

        $roleNames = array_values(array_filter(array_column($activeRoles, 'name')));
        $roleIds   = array_values(array_map('intval', array_column($activeRoles, 'id')));

        // Regenerate session ID to prevent session fixation
        $session->regenerate(true);

        // Set Session secara eksplisit (mendukung multi-role)
        $session->set([
            'pms_user_id'       => (int) $user['id'],
            'pms_user_name'     => $user['full_name'],
            'pms_user_role'     => ! empty($roleNames) ? implode(' · ', $roleNames) : 'Staff',
            'pms_user_role_ids' => $roleIds,
            'pms_is_superadmin' => ! empty($userDetails['is_superadmin']),
            'logged_in'         => true,
        ]);

        ActivityLogModel::record('LOGIN', 'pms_users', $user['id'], 'Login: ' . $user['username'] . ' [' . implode(', ', $roleNames) . ']');

        // Pastikan session tersimpan ke disk/database
        session_write_close();

        return redirect()->to(base_url())->with('success', 'Selamat datang kembali, ' . $user['full_name']);
    }

    public function logout()
    {
        $uid = session('pms_user_id');
        if ($uid) {
            ActivityLogModel::record('LOGOUT', 'pms_users', $uid, 'Logout user #' . $uid);
        }
        service('session')->destroy();
        return redirect()->to('/');
    }
}
