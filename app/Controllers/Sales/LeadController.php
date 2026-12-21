<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Models\FoCompanyModel;
use App\Models\PmsUserModel;
use App\Models\SalesActivityModel;
use App\Models\SalesLeadModel;

class LeadController extends BaseController
{
    protected SalesLeadModel $leadModel;
    protected SalesActivityModel $activityModel;

    public function __construct()
    {
        $this->leadModel     = new SalesLeadModel();
        $this->activityModel = new SalesActivityModel();
    }

    /** GET /sales/lead-list */
    public function index()
    {
        $db    = \Config\Database::connect();
        $q     = trim((string) $this->request->getGet('q'));
        $stage = trim((string) $this->request->getGet('stage'));

        $builder = $db->table('pms_sales_leads l')
            ->select('l.*, u.full_name AS assigned_name, c.name AS linked_company_name')
            ->join('pms_users u', 'u.id = l.assigned_to', 'left')
            ->join('pms_fo_companies c', 'c.id = l.fo_company_id', 'left')
            ->where('l.deleted_at', null);

        if ($q !== '') {
            $builder->groupStart()
                ->like('l.lead_code', $q)
                ->orLike('l.title', $q)
                ->orLike('l.company_name', $q)
                ->orLike('l.contact_name', $q)
                ->groupEnd();
        }
        if ($stage !== '' && in_array($stage, SalesLeadModel::STAGES, true)) {
            $builder->where('l.stage', $stage);
        }

        $leads     = $builder->orderBy('l.id', 'DESC')->get()->getResultArray();
        $companies = (new FoCompanyModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $users     = (new PmsUserModel())->where('is_active', 1)->orderBy('full_name', 'ASC')->findAll();

        $kpi = ['total' => count($leads), 'open_value' => 0.0, 'won_value' => 0.0, 'won_count' => 0];
        foreach ($leads as $l) {
            if ($l['stage'] === 'WON') {
                $kpi['won_count']++;
                $kpi['won_value'] += (float) $l['estimated_value'];
            } elseif ($l['stage'] !== 'LOST') {
                $kpi['open_value'] += (float) $l['estimated_value'];
            }
        }

        return view('sales/leads/index', array_merge($this->viewData, [
            'title'     => pms_t('Daftar Prospek (Leads)', 'Sales Leads List'),
            'leads'     => $leads,
            'companies' => $companies,
            'users'     => $users,
            'kpi'       => $kpi,
            'filters'   => ['q' => $q, 'stage' => $stage],
        ]));
    }

    /** POST /sales/lead-list/store */
    public function store()
    {
        $title       = trim((string) $this->request->getPost('title'));
        $contactName = trim((string) $this->request->getPost('contact_name'));

        if ($title === '' || $contactName === '') {
            return redirect()->back()->withInput()->with('error', pms_t('Judul prospek dan nama kontak wajib diisi.', 'Lead title and contact name are required.'));
        }

        $foCompanyId = trim((string) $this->request->getPost('fo_company_id'));
        $assignedTo  = trim((string) $this->request->getPost('assigned_to'));
        $stage       = (string) ($this->request->getPost('stage') ?: 'NEW');

        $this->leadModel->insert([
            'lead_code'           => $this->leadModel->generateCode(),
            'title'               => $title,
            'company_name'        => trim((string) $this->request->getPost('company_name')) ?: null,
            'fo_company_id'       => $foCompanyId !== '' ? (int) $foCompanyId : null,
            'contact_name'        => $contactName,
            'contact_phone'       => trim((string) $this->request->getPost('contact_phone')) ?: null,
            'contact_email'       => trim((string) $this->request->getPost('contact_email')) ?: null,
            'segment'             => trim((string) $this->request->getPost('segment')) ?: 'Corporate',
            'source'              => trim((string) $this->request->getPost('source')) ?: 'Inbound',
            'stage'               => in_array($stage, SalesLeadModel::STAGES, true) ? $stage : 'NEW',
            'estimated_value'     => max(0, (float) $this->request->getPost('estimated_value')),
            'expected_close_date' => trim((string) $this->request->getPost('expected_close_date')) ?: null,
            'probability'         => max(0, min(100, (int) ($this->request->getPost('probability') ?? 20))),
            'assigned_to'         => $assignedTo !== '' ? (int) $assignedTo : (session('pms_user_id') ?: null),
            'notes'               => trim((string) $this->request->getPost('notes')) ?: null,
        ]);

        return redirect()->to('sales/lead-list')->with('success', pms_t('Prospek baru berhasil ditambahkan.', 'New lead added successfully.'));
    }

    /** POST /sales/lead-list/update/(:num) */
    public function update(int $id)
    {
        $lead = $this->leadModel->find($id);
        if (! $lead) {
            return redirect()->to('sales/lead-list')->with('error', pms_t('Prospek tidak ditemukan.', 'Lead not found.'));
        }

        $foCompanyId = trim((string) $this->request->getPost('fo_company_id'));
        $assignedTo  = trim((string) $this->request->getPost('assigned_to'));
        $stage       = (string) ($this->request->getPost('stage') ?: $lead['stage']);

        $this->leadModel->update($id, [
            'title'               => trim((string) $this->request->getPost('title')) ?: $lead['title'],
            'company_name'        => trim((string) $this->request->getPost('company_name')) ?: null,
            'fo_company_id'       => $foCompanyId !== '' ? (int) $foCompanyId : null,
            'contact_name'        => trim((string) $this->request->getPost('contact_name')) ?: $lead['contact_name'],
            'contact_phone'       => trim((string) $this->request->getPost('contact_phone')) ?: null,
            'contact_email'       => trim((string) $this->request->getPost('contact_email')) ?: null,
            'segment'             => trim((string) $this->request->getPost('segment')) ?: 'Corporate',
            'source'              => trim((string) $this->request->getPost('source')) ?: 'Inbound',
            'stage'               => in_array($stage, SalesLeadModel::STAGES, true) ? $stage : $lead['stage'],
            'estimated_value'     => max(0, (float) $this->request->getPost('estimated_value')),
            'expected_close_date' => trim((string) $this->request->getPost('expected_close_date')) ?: null,
            'probability'         => max(0, min(100, (int) ($this->request->getPost('probability') ?? $lead['probability']))),
            'assigned_to'         => $assignedTo !== '' ? (int) $assignedTo : null,
            'lost_reason'         => trim((string) $this->request->getPost('lost_reason')) ?: null,
            'notes'               => trim((string) $this->request->getPost('notes')) ?: null,
        ]);

        return redirect()->to('sales/lead-list')->with('success', pms_t('Data prospek berhasil diperbarui.', 'Lead data updated successfully.'));
    }

    /** POST /sales/lead-list/delete/(:num) */
    public function delete(int $id)
    {
        $this->leadModel->delete($id);
        return redirect()->to('sales/lead-list')->with('success', pms_t('Prospek berhasil dihapus.', 'Lead deleted successfully.'));
    }

    /** POST /sales/lead-list/convert/(:num) — Konversi prospek ke akun Corporate/TA (pms_fo_companies) */
    public function convertToCompany(int $id)
    {
        $lead = $this->leadModel->find($id);
        if (! $lead) {
            return redirect()->to('sales/lead-list')->with('error', pms_t('Prospek tidak ditemukan.', 'Lead not found.'));
        }

        if (! empty($lead['fo_company_id'])) {
            return redirect()->to('sales/lead-list')->with('error', pms_t('Prospek ini sudah terhubung dengan Akun Perusahaan.', 'This lead is already linked to a Company Account.'));
        }

        $compModel = new FoCompanyModel();
        $seg       = in_array($lead['segment'], FoCompanyModel::SEGMENTS, true) ? $lead['segment'] : 'Corporate';
        $code      = 'ACC-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $compId = $compModel->insert([
            'code'           => $code,
            'name'           => $lead['company_name'] ?: $lead['title'],
            'segment'        => $seg,
            'contact_person' => $lead['contact_name'],
            'phone'          => $lead['contact_phone'],
            'email'          => $lead['contact_email'],
            'notes'          => pms_t('Konversi dari Sales Lead ', 'Converted from Sales Lead ') . $lead['lead_code'],
            'is_active'      => 1,
        ], true);

        $this->leadModel->update($id, [
            'fo_company_id' => $compId,
            'stage'         => 'WON',
            'probability'   => 100,
        ]);

        return redirect()->to('sales/corporate-accounts')->with('success', pms_t('Prospek berhasil dikonversi ke Akun Perusahaan (juga tersedia di Front Office).', 'Lead successfully converted to a Company Account (also available in Front Office).'));
    }

    /** GET /sales/pipeline */
    public function pipeline()
    {
        $db    = \Config\Database::connect();
        $leads = $db->table('pms_sales_leads l')
            ->select('l.*, u.full_name AS assigned_name')
            ->join('pms_users u', 'u.id = l.assigned_to', 'left')
            ->where('l.deleted_at', null)
            ->orderBy('l.expected_close_date', 'ASC')
            ->get()->getResultArray();

        $grouped = [];
        $totals  = [];
        foreach (SalesLeadModel::STAGES as $st) {
            $grouped[$st] = [];
            $totals[$st]  = 0.0;
        }
        foreach ($leads as $l) {
            $st = $l['stage'] ?? 'NEW';
            $grouped[$st][] = $l;
            $totals[$st]   += (float) $l['estimated_value'];
        }

        return view('sales/leads/pipeline', array_merge($this->viewData, [
            'title'   => pms_t('Pipeline Penjualan', 'Sales Pipeline'),
            'stages'  => SalesLeadModel::STAGES,
            'grouped' => $grouped,
            'totals'  => $totals,
        ]));
    }

    /** POST /sales/pipeline/update/(:num) */
    public function moveStage(int $id)
    {
        $stage = strtoupper(trim((string) $this->request->getPost('stage')));
        if (! in_array($stage, SalesLeadModel::STAGES, true)) {
            return redirect()->to('sales/pipeline')->with('error', pms_t('Stage tidak valid.', 'Invalid stage.'));
        }

        $probMap = ['NEW' => 15, 'QUALIFIED' => 35, 'PROPOSAL' => 60, 'NEGOTIATION' => 80, 'WON' => 100, 'LOST' => 0];
        $this->leadModel->update($id, [
            'stage'       => $stage,
            'probability' => $probMap[$stage] ?? 50,
        ]);

        return redirect()->to('sales/pipeline')->with('success', pms_t("Stage prospek dipindahkan ke {$stage}.", "Lead stage moved to {$stage}."));
    }

    /** GET /sales/activity */
    public function activity()
    {
        $db     = \Config\Database::connect();
        $status = trim((string) $this->request->getGet('status'));

        $builder = $db->table('pms_sales_activities a')
            ->select('a.*, l.lead_code, l.title AS lead_title, c.name AS company_name, u.full_name AS assigned_name')
            ->join('pms_sales_leads l', 'l.id = a.lead_id', 'left')
            ->join('pms_fo_companies c', 'c.id = a.fo_company_id', 'left')
            ->join('pms_users u', 'u.id = a.assigned_to', 'left')
            ->where('a.deleted_at', null);

        if ($status !== '') {
            $builder->where('a.status', $status);
        }

        $activities = $builder->orderBy('a.activity_date', 'DESC')->get()->getResultArray();
        $leads      = $this->leadModel->whereNotIn('stage', ['LOST'])->orderBy('id', 'DESC')->findAll();
        $companies  = (new FoCompanyModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $users      = (new PmsUserModel())->where('is_active', 1)->orderBy('full_name', 'ASC')->findAll();

        return view('sales/leads/activity', array_merge($this->viewData, [
            'title'      => pms_t('Aktivitas & Follow Up Sales', 'Sales Activities & Follow-Up'),
            'activities' => $activities,
            'leads'      => $leads,
            'companies'  => $companies,
            'users'      => $users,
            'status'     => $status,
        ]));
    }

    /** POST /sales/activity/store */
    public function storeActivity()
    {
        $subject = trim((string) $this->request->getPost('subject'));
        if ($subject === '') {
            return redirect()->back()->with('error', pms_t('Subjek aktivitas wajib diisi.', 'Activity subject is required.'));
        }

        $leadId     = trim((string) $this->request->getPost('lead_id'));
        $companyId  = trim((string) $this->request->getPost('fo_company_id'));
        $assignedTo = trim((string) $this->request->getPost('assigned_to'));
        $actDate    = trim((string) $this->request->getPost('activity_date')) ?: date('Y-m-d H:i:s');

        $this->activityModel->insert([
            'lead_id'        => $leadId !== '' ? (int) $leadId : null,
            'fo_company_id'  => $companyId !== '' ? (int) $companyId : null,
            'activity_type'  => (string) ($this->request->getPost('activity_type') ?: 'CALL'),
            'subject'        => $subject,
            'activity_date'  => str_replace('T', ' ', $actDate),
            'next_follow_up' => trim((string) $this->request->getPost('next_follow_up')) ?: null,
            'status'         => (string) ($this->request->getPost('status') ?: 'PLANNED'),
            'assigned_to'    => $assignedTo !== '' ? (int) $assignedTo : (session('pms_user_id') ?: null),
            'outcome'        => trim((string) $this->request->getPost('outcome')) ?: null,
            'notes'          => trim((string) $this->request->getPost('notes')) ?: null,
        ]);

        return redirect()->to('sales/activity')->with('success', pms_t('Aktivitas sales berhasil dicatat.', 'Sales activity logged successfully.'));
    }

    /** POST /sales/activity/update/(:num) */
    public function completeActivity(int $id)
    {
        $status  = (string) ($this->request->getPost('status') ?: 'DONE');
        $outcome = trim((string) $this->request->getPost('outcome'));
        $data    = ['status' => $status];
        if ($outcome !== '') {
            $data['outcome'] = $outcome;
        }
        $this->activityModel->update($id, $data);
        return redirect()->to('sales/activity')->with('success', pms_t('Status aktivitas diperbarui.', 'Activity status updated.'));
    }

    /** POST /sales/activity/delete/(:num) */
    public function deleteActivity(int $id)
    {
        $this->activityModel->delete($id);
        return redirect()->to('sales/activity')->with('success', pms_t('Aktivitas dihapus.', 'Activity deleted.'));
    }
}
