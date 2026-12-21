<?php

namespace App\Controllers;

class SubscriptionController extends BaseController
{
    public function index()
    {
        $res = $this->api->get('subscriptions');
        if (! $res['ok']) {
            $this->session->setFlashdata('error', $res['message'] ?? 'Gagal memuat data langganan.');
        }

        $d = $res['data'];

        return view('super_admin/subscriptions', array_merge($this->viewData, [
            'sa_nav_active' => 'subscriptions',
            'page_title'    => lang('SuperAdmin.title_subscriptions'),
            'plans'         => $d['plans'] ?? [],
            'invoices'      => $d['invoices'] ?? [],
            'tenants'       => $d['tenants'] ?? [],
            'gateways'      => $d['gateways'] ?? [],
            'billing_stats' => $d['billing_stats'] ?? [
                'paid_total' => 0.0, 'pending_total' => 0.0, 'overdue_total' => 0.0, 'expiring_soon' => 0,
            ],
        ]));
    }

    public function updatePlan(int $id)
    {
        $res = $this->api->post("subscriptions/plan/update/{$id}", (array) $this->request->getPost());
        if (! $res['ok']) {
            return redirect()->to('/subscriptions')->with('error', $res['message'] ?? 'Gagal memperbarui paket.');
        }
        return redirect()->to('/subscriptions')->with('success', $res['message'] ?? 'Paket berhasil diperbarui.');
    }

    public function storeInvoice()
    {
        $res = $this->api->post('subscriptions/invoice/store', (array) $this->request->getPost());
        if (! $res['ok']) {
            return redirect()->to('/subscriptions')->with('error', $res['message'] ?? 'Gagal menerbitkan invoice.');
        }
        return redirect()->to('/subscriptions')->with('success', $res['message'] ?? 'Invoice berhasil diterbitkan.');
    }

    public function markPaid(int $id)
    {
        $res = $this->api->post("subscriptions/invoice/pay/{$id}");
        if (! $res['ok']) {
            return redirect()->to('/subscriptions')->with('error', $res['message'] ?? 'Gagal menandai lunas.');
        }
        return redirect()->to('/subscriptions')->with('success', $res['message'] ?? 'Invoice ditandai lunas.');
    }

    public function saveGateway(int $id)
    {
        $res = $this->api->post("subscriptions/gateway/save/{$id}", (array) $this->request->getPost());
        if (! $res['ok']) {
            return redirect()->to('/subscriptions')->with('error', $res['message'] ?? 'Gagal menyimpan payment gateway.');
        }
        return redirect()->to('/subscriptions')->with('success', $res['message'] ?? 'Konfigurasi payment gateway disimpan.');
    }
}

