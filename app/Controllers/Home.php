<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        // Debug: Cek apakah session tersimpan
        $userId = session('pms_user_id');
        
        if (!$userId) {
            return view('welcome_message');
        }
        return view('dashboard', $this->viewData);
    }

    /**
     * Fitur Quick Login untuk testing
     */
    public function loginAsAdmin()
    {
        if (ENVIRONMENT !== 'development') {
            return redirect()->to('/')->with('error', 'Quick login hanya tersedia di mode development.');
        }

        $userModel = new \App\Models\PmsUserModel();
        $admin     = $userModel->where('username', 'admin')->where('is_active', 1)->first();

        if ($admin) {
            $userDetails = $userModel->getUserWithRoles((int) $admin['id']);
            session()->set([
                'pms_user_id'   => $admin['id'],
                'pms_user_name' => $admin['full_name'],
                'pms_user_role' => ! empty($userDetails['roles']) ? $userDetails['roles'][0]['name'] : 'Administrator',
                'logged_in'     => true,
            ]);
            return redirect()->to('/')->with('success', 'Logged in as Admin');
        }

        return redirect()->to('/')->with('error', 'Admin user not found. Please run seeder.');
    }

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/');
    }

    public function setLang($locale)
    {
        $session = service('session');
        $session->set('lang', $locale);
        return redirect()->back();
    }
}
