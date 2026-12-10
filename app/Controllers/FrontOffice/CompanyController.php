<?php

namespace App\Controllers\FrontOffice;

use App\Controllers\BaseController;
use App\Models\FoCompanyModel;

class CompanyController extends BaseController
{
    protected FoCompanyModel $companyModel;

    public function __construct()
    {
        $this->companyModel = new FoCompanyModel();
    }

    public function index()
    {
        $filters = [
            'q'       => $this->request->getGet('q'),
            'segment' => $this->request->getGet('segment'),
            'status'  => $this->request->getGet('status'),
        ];

        return view('front_office/company/index', array_merge($this->viewData, [
            'title'     => ld('App.fo_company_directory'),
            'companies' => $this->companyModel->getFiltered($filters),
            'segments'  => FoCompanyModel::SEGMENTS,
            'filters'   => $filters,
            'open_new'  => (string) $this->request->getGet('new') === '1',
        ]));
    }

    public function store()
    {
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_fo_company_required'));
        }

        $payload = $this->buildPayload($name);
        $this->companyModel->insert($payload);

        return redirect()->to('front-office/company')->with('success', ld('App.fo_company_created'));
    }

    public function update($id)
    {
        $id       = (int) $id;
        $existing = $this->companyModel->find($id);
        if (! $existing) {
            return redirect()->to('front-office/company')->with('error', ld('App.no_data'));
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_fo_company_required'));
        }

        $payload = $this->buildPayload($name, $existing);
        $this->companyModel->update($id, $payload);

        return redirect()->to('front-office/company')->with('success', ld('App.fo_company_updated'));
    }

    public function toggle($id)
    {
        $id       = (int) $id;
        $existing = $this->companyModel->find($id);
        if (! $existing) {
            return redirect()->to('front-office/company')->with('error', ld('App.no_data'));
        }

        $this->companyModel->update($id, [
            'is_active' => empty($existing['is_active']) ? 1 : 0,
        ]);

        return redirect()->to('front-office/company')->with('success', ld('App.fo_company_toggled'));
    }

    public function delete($id)
    {
        $id       = (int) $id;
        $existing = $this->companyModel->find($id);
        if (! $existing) {
            return redirect()->to('front-office/company')->with('error', ld('App.no_data'));
        }

        $used = \Config\Database::connect()->table('pms_reservations')
            ->where('fo_company_id', $id)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($used > 0) {
            return redirect()->to('front-office/company')->with('error', ld('App.err_fo_company_in_use'));
        }

        $this->companyModel->delete($id);

        return redirect()->to('front-office/company')->with('success', ld('App.fo_company_deleted'));
    }

    /**
     * Live AJAX search for Reservation Create, Walk-In & Reservation Detail pickers.
     */
    public function searchAjax()
    {
        $q  = trim((string) $this->request->getGet('q'));
        $db = \Config\Database::connect();

        $qb = $db->table('pms_fo_companies c')
            ->select('c.id, c.code, c.name, c.segment, c.contact_person, c.phone, c.email, c.city')
            ->where('c.deleted_at', null)
            ->where('c.is_active', 1);

        if ($q !== '') {
            $qb->groupStart()
                ->like('c.name', $q)
                ->orLike('c.code', $q)
                ->orLike('c.contact_person', $q)
                ->orLike('c.phone', $q)
                ->orLike('c.city', $q)
            ->groupEnd();
        }

        $rows = $qb->orderBy('c.name', 'ASC')->limit(15)->get()->getResultArray();

        return $this->response->setJSON([
            'status'    => 'success',
            'companies' => array_map(static fn ($r) => [
                'id'             => (int) $r['id'],
                'code'           => (string) ($r['code'] ?? ''),
                'name'           => (string) $r['name'],
                'segment'        => (string) ($r['segment'] ?? ''),
                'contact_person' => (string) ($r['contact_person'] ?? ''),
                'phone'          => (string) ($r['phone'] ?? ''),
                'email'          => (string) ($r['email'] ?? ''),
                'city'           => (string) ($r['city'] ?? ''),
            ], $rows),
        ]);
    }

    /**
     * Quick AJAX registration used directly from Reservation & Walk-In forms.
     */
    public function storeAjax()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Invalid request']);
        }

        $name = trim((string) ($this->request->getPost('name') ?? ''));
        if ($name === '') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => ld('App.err_fo_company_required'),
            ]);
        }

        $payload   = $this->buildPayload($name);
        $companyId = (int) $this->companyModel->insert($payload, true);

        if ($companyId > 0) {
            $payload['id'] = $companyId;

            return $this->response->setJSON([
                'status'  => 'success',
                'message' => ld('App.fo_company_created'),
                'company' => $payload,
            ]);
        }

        return $this->response->setJSON([
            'status'  => 'error',
            'message' => ld('App.save_error'),
        ]);
    }

    private function buildPayload(string $name, ?array $existing = null): array
    {
        $code = strtoupper(trim((string) ($this->request->getPost('code') ?? '')));
        if ($code === '') {
            $code = $existing ? (string) $existing['code'] : $this->companyModel->generateCode();
        }

        $segment = trim((string) ($this->request->getPost('segment') ?? ''));
        if (! in_array($segment, FoCompanyModel::SEGMENTS, true)) {
            $segment = 'Corporate';
        }

        $creditRaw   = preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) ($this->request->getPost('credit_limit') ?? '0')));
        $creditLimit = max(0.0, (float) $creditRaw);

        return [
            'code'           => $code,
            'name'           => $name,
            'segment'        => $segment,
            'contact_person' => trim((string) ($this->request->getPost('contact_person') ?? '')) ?: null,
            'phone'          => trim((string) ($this->request->getPost('phone') ?? '')) ?: null,
            'email'          => trim((string) ($this->request->getPost('email') ?? '')) ?: null,
            'npwp'           => trim((string) ($this->request->getPost('npwp') ?? '')) ?: null,
            'address'        => trim((string) ($this->request->getPost('address') ?? '')) ?: null,
            'city'           => trim((string) ($this->request->getPost('city') ?? '')) ?: null,
            'credit_limit'   => round($creditLimit, 2),
            'notes'          => trim((string) ($this->request->getPost('notes') ?? '')) ?: null,
            'is_active'      => $existing ? (int) ($existing['is_active'] ?? 1) : 1,
        ];
    }
}
