<?php

namespace App\Controllers;

class AccessController extends BaseController
{
    public function index()
    {
        $query = [];
        $tid   = (int) ($this->request->getGet('tenant_id') ?? 0);
        if ($tid > 0) {
            $query['tenant_id'] = $tid;
        }

        $res = $this->api->get('access', $query);
        if (! $res['ok']) {
            $this->session->setFlashdata('error', $res['message'] ?? 'Gagal memuat matriks akses fitur.');
        }

        $d = $res['data'];

        // Convert JSON string keys back to int keys for enabled_item_map
        $enabledMap = [];
        foreach (($d['enabled_item_map'] ?? []) as $k => $v) {
            if ($v) {
                $enabledMap[(int) $k] = true;
            }
        }

        return view('super_admin/access', array_merge($this->viewData, [
            'sa_nav_active'      => 'access',
            'page_title'         => lang('SuperAdmin.title_access'),
            'tenants'            => $d['tenants'] ?? [],
            'selected_tenant'    => $d['selected_tenant'] ?? null,
            'selected_tenant_id' => (int) ($d['selected_tenant_id'] ?? 0),
            'feature_tree'       => $d['feature_tree'] ?? [],
            'enabled_item_map'   => $enabledMap,
            'total_items'        => (int) ($d['total_items'] ?? 0),
        ]));
    }

    public function savePropertyAccess()
    {
        $tenantId = (int) $this->request->getPost('tenant_id');
        $res      = $this->api->post('access/save', (array) $this->request->getPost());
        if (! $res['ok']) {
            return redirect()->to('/access?tenant_id=' . $tenantId)->with('error', $res['message'] ?? 'Gagal menyimpan akses fitur.');
        }
        return redirect()->to('/access?tenant_id=' . $tenantId)->with('success', $res['message'] ?? 'Akses fitur berhasil disimpan.');
    }
}

