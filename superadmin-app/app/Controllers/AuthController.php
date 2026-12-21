<?php

namespace App\Controllers;

class AuthController extends BaseController
{
    public function loginForm()
    {
        if (session('sa_logged_in') && session('sa_user_id')) {
            return redirect()->to('/');
        }

        return view('super_admin/login', [
            'main_app_url' => $this->viewData['main_app_url'],
        ]);
    }

    public function authenticate()
    {
        $username = trim(strtolower((string) $this->request->getPost('username')));
        $password = (string) $this->request->getPost('password');

        if ($username === '' || $password === '') {
            return redirect()->to('/login')->withInput()->with('error', 'Username dan password wajib diisi.');
        }

        $res = $this->api->post('auth/login', [
            'username'   => $username,
            'password'   => $password,
            'client_ip'  => (string) $this->request->getIPAddress(),
            'user_agent' => (string) $this->request->getUserAgent()->getAgentString(),
        ]);

        if (! $res['ok'] || empty($res['data']['user'])) {
            return redirect()->to('/login')->withInput()->with('error', $res['message'] ?? 'Login gagal.');
        }

        $user = $res['data']['user'];
        $this->session->regenerate(true);
        $this->session->set([
            'sa_logged_in'  => true,
            'sa_user_id'    => (int) $user['id'],
            'sa_username'   => (string) $user['username'],
            'sa_user_name'  => (string) $user['full_name'],
            'sa_user_email' => (string) ($user['email'] ?? ''),
        ]);

        return redirect()->to('/')->with('success', 'Selamat datang di Super Admin Portal, ' . $user['full_name']);
    }

    public function logout()
    {
        $this->session->destroy();
        return redirect()->to('/login')->with('success', 'Anda telah keluar dari Super Admin Portal.');
    }

    public function setLang(string $locale)
    {
        if (in_array($locale, ['id', 'en'], true)) {
            $this->session->set('lang', $locale);
        }
        return redirect()->back();
    }
}

