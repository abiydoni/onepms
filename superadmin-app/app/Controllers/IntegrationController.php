<?php

namespace App\Controllers;

class IntegrationController extends BaseController
{
    public function index()
    {
        $category = (string) ($this->request->getGet('category') ?? '');
        $res      = $this->api->get('integrations', $category !== '' ? ['category' => $category] : []);
        if (! $res['ok']) {
            $this->session->setFlashdata('error', $res['message'] ?? 'Gagal memuat daftar integrasi.');
        }

        $d = $res['data'];

        return view('super_admin/integrations', array_merge($this->viewData, [
            'sa_nav_active' => 'integrations',
            'page_title'    => lang('SuperAdmin.title_integrations'),
            'integrations'  => $d['integrations'] ?? [],
            'tenants'       => $d['tenants'] ?? [],
            'summary'       => $d['summary'] ?? ['total' => 0, 'connected' => 0, 'warning' => 0, 'ota_count' => 0, 'pos_count' => 0, 'lock_count' => 0],
            'category'      => $d['category'] ?? strtoupper($category),
        ]));
    }

    public function store()
    {
        $res = $this->api->post('integrations/store', (array) $this->request->getPost());
        if (! $res['ok']) {
            return redirect()->to('/integrations')->with('error', $res['message'] ?? 'Gagal menambah integrasi.');
        }
        return redirect()->to('/integrations')->with('success', $res['message'] ?? 'Integrasi berhasil ditambahkan.');
    }

    public function sync(int $id)
    {
        $res = $this->api->post("integrations/sync/{$id}");
        if (! $res['ok']) {
            return redirect()->to('/integrations')->with('error', $res['message'] ?? 'Gagal sinkronisasi integrasi.');
        }
        return redirect()->to('/integrations')->with('success', $res['message'] ?? 'Sinkronisasi berhasil.');
    }

    public function toggle(int $id)
    {
        $res = $this->api->post("integrations/toggle/{$id}");
        if (! $res['ok']) {
            return redirect()->to('/integrations')->with('error', $res['message'] ?? 'Gagal mengubah status integrasi.');
        }
        return redirect()->to('/integrations')->with('success', $res['message'] ?? 'Status integrasi diperbarui.');
    }
}

