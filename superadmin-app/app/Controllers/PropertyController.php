<?php

namespace App\Controllers;

class PropertyController extends BaseController
{
    public function index()
    {
        $query = [
            'type'   => (string) ($this->request->getGet('type') ?? ''),
            'status' => (string) ($this->request->getGet('status') ?? ''),
            'q'      => (string) ($this->request->getGet('q') ?? ''),
        ];

        $res = $this->api->get('properties', $query);
        if (! $res['ok']) {
            $this->session->setFlashdata('error', $res['message'] ?? 'Gagal memuat daftar properti.');
        }

        $d = $res['data'];

        return view('super_admin/properties', array_merge($this->viewData, [
            'sa_nav_active'  => 'properties',
            'page_title'     => lang('SuperAdmin.title_properties'),
            'tenants'        => $d['tenants'] ?? [],
            'plans'          => $d['plans'] ?? [],
            'branches'       => $d['branches'] ?? [],
            'property_roles' => $d['property_roles'] ?? [],
            'summary'        => $d['summary'] ?? ['total' => 0, 'active' => 0, 'total_rooms' => 0, 'branches' => 0],
            'filters'        => $d['filters'] ?? $query,
        ]));
    }

    public function store()
    {
        $res = $this->api->post('properties/store', (array) $this->request->getPost());
        if (! $res['ok']) {
            return redirect()->back()->withInput()->with('error', $res['message'] ?? 'Gagal menyimpan properti.');
        }
        return redirect()->to('/properties')->with('success', $res['message'] ?? 'Properti berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $res = $this->api->post("properties/update/{$id}", (array) $this->request->getPost());
        if (! $res['ok']) {
            return redirect()->to('/properties')->with('error', $res['message'] ?? 'Gagal memperbarui properti.');
        }
        return redirect()->to('/properties')->with('success', $res['message'] ?? 'Properti berhasil diperbarui.');
    }

    public function toggle(int $id)
    {
        $res = $this->api->post("properties/toggle/{$id}");
        if (! $res['ok']) {
            return redirect()->to('/properties')->with('error', $res['message'] ?? 'Gagal mengubah status properti.');
        }
        return redirect()->to('/properties')->with('success', $res['message'] ?? 'Status properti diperbarui.');
    }

    public function delete(int $id)
    {
        $res = $this->api->post("properties/delete/{$id}");
        if (! $res['ok']) {
            return redirect()->to('/properties')->with('error', $res['message'] ?? 'Gagal menghapus properti.');
        }
        return redirect()->to('/properties')->with('success', $res['message'] ?? 'Properti berhasil dihapus.');
    }
}

