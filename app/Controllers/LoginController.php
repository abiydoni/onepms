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

        if (!$user) {
            log_message('error', "Login failed for username: $username. User not found or password mismatch.");
        }

        if ($user) {
            // Ambil detail user dengan role
            $userDetails = $userModel->getUserWithRoles($user['id']);
            
            // Set Session secara eksplisit
            session()->set('pms_user_id', $user['id']);
            session()->set('pms_user_name', $user['full_name']);
            session()->set('pms_user_role', !empty($userDetails['roles']) ? $userDetails['roles'][0]['name'] : 'Guest');
            session()->set('logged_in', true);

            ActivityLogModel::record('LOGIN', 'pms_users', $user['id'], 'Login: ' . $user['username']);
            
            // Pastikan session tersimpan ke disk/database
            session_write_close();

            return redirect()->to(base_url())->with('success', 'Selamat datang kembali, ' . $user['full_name']);
        }

        return redirect()->back()->withInput()->with('error', 'Username atau Password salah.');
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
