<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index()
    {
        // Debug: Cek apakah session tersimpan
        $userId = session('pms_user_id');
        
        if (! $userId) {
            $company     = [];
            $propSetting = [];
            $roomCount   = 0;

            try {
                $db      = \Config\Database::connect();
                $company = $db->table('pms_companies')
                    ->where('deleted_at', null)
                    ->where('is_active', 1)
                    ->orderBy('is_default', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->limit(1)
                    ->get()
                    ->getRowArray() ?: [];

                $propSetting = $db->table('pms_property_settings ps')
                    ->select('ps.business_date, ps.check_in_time, ps.check_out_time, b.name AS branch_name')
                    ->join('pms_branches b', 'b.id = ps.branch_id', 'left')
                    ->orderBy('b.is_main', 'DESC')
                    ->orderBy('ps.id', 'ASC')
                    ->limit(1)
                    ->get()
                    ->getRowArray() ?: [];

                $roomCount = (int) $db->table('pms_rooms')
                    ->where('deleted_at', null)
                    ->where('is_active', 1)
                    ->countAllResults();
            } catch (\Throwable $e) {
                // Keep login screen accessible even before setup/DB readiness
            }

            return view('welcome_message', [
                'company'       => $company,
                'branch_name'   => $propSetting['branch_name'] ?? 'Main Property',
                'business_date' => $propSetting['business_date'] ?? date('Y-m-d'),
                'ci_time'       => $propSetting['check_in_time'] ?? ($company['check_in_time'] ?? '14:00:00'),
                'co_time'       => $propSetting['check_out_time'] ?? ($company['check_out_time'] ?? '12:00:00'),
                'room_count'    => $roomCount,
            ]);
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
            $activeRoles = $userDetails['roles'] ?? [];
            $roleNames   = array_values(array_filter(array_column($activeRoles, 'name')));
            $roleIds     = array_values(array_map('intval', array_column($activeRoles, 'id')));
            session()->regenerate(true);
            session()->set([
                'pms_user_id'       => (int) $admin['id'],
                'pms_user_name'     => $admin['full_name'],
                'pms_user_role'     => ! empty($roleNames) ? implode(' · ', $roleNames) : 'Administrator',
                'pms_user_role_ids' => $roleIds,
                'pms_is_superadmin' => ! empty($userDetails['is_superadmin']),
                'logged_in'         => true,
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
