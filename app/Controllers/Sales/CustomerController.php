<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Models\FoCompanyModel;
use App\Models\GuestModel;

class CustomerController extends BaseController
{
    protected FoCompanyModel $companyModel;
    protected GuestModel $guestModel;

    public function __construct()
    {
        $this->companyModel = new FoCompanyModel();
        $this->guestModel   = new GuestModel();
    }

    /** GET /sales/corporate-accounts */
    public function corporateAccounts()
    {
        return $this->renderAccountList(
            pms_t('Akun Corporate & Government', 'Corporate & Government Accounts'),
            ['Corporate', 'Government', 'Association', 'Other'],
            'sales/corporate-accounts',
            'Corporate'
        );
    }

    /** GET /sales/travel-agents */
    public function travelAgents()
    {
        return $this->renderAccountList(
            pms_t('Travel Agent & OTA', 'Travel Agents & OTAs'),
            ['Travel Agent', 'OTA'],
            'sales/travel-agents',
            'Travel Agent'
        );
    }

    private function renderAccountList(string $title, array $segments, string $routeBase, string $defaultSegment)
    {
        $db = \Config\Database::connect();
        $q  = trim((string) $this->request->getGet('q'));

        $builder = $db->table('pms_fo_companies c')
            ->select('c.*,
                (SELECT COUNT(*) FROM pms_reservations r WHERE r.fo_company_id = c.id AND r.deleted_at IS NULL) AS res_count,
                (SELECT COALESCE(SUM(r.total_amount), 0) FROM pms_reservations r WHERE r.fo_company_id = c.id AND r.deleted_at IS NULL AND r.status IN ("Checked-In","Checked-Out")) AS res_revenue,
                (SELECT COUNT(*) FROM pms_sales_corporate_rates cr WHERE cr.fo_company_id = c.id AND cr.deleted_at IS NULL AND cr.status = "ACTIVE") AS active_contracts,
                (SELECT COUNT(*) FROM pms_sales_allotments al WHERE al.fo_company_id = c.id AND al.deleted_at IS NULL AND al.status = "ACTIVE") AS active_allotments')
            ->where('c.deleted_at', null)
            ->whereIn('c.segment', $segments);

        if ($q !== '') {
            $builder->groupStart()
                ->like('c.code', $q)
                ->orLike('c.name', $q)
                ->orLike('c.contact_person', $q)
                ->orLike('c.city', $q)
                ->groupEnd();
        }

        $accounts = $builder->orderBy('c.is_active', 'DESC')->orderBy('c.name', 'ASC')->get()->getResultArray();

        return view('sales/customers/accounts', array_merge($this->viewData, [
            'title'          => $title,
            'accounts'       => $accounts,
            'segments'       => $segments,
            'defaultSegment' => $defaultSegment,
            'routeBase'      => $routeBase,
            'q'              => $q,
        ]));
    }

    /** POST /sales/corporate-accounts/store & /sales/travel-agents/store */
    public function storeAccount()
    {
        $redirectTo = (string) ($this->request->getPost('redirect_to') ?: 'sales/corporate-accounts');
        $name       = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->to($redirectTo)->with('error', pms_t('Nama perusahaan/agen wajib diisi.', 'Company/agent name is required.'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        if ($code === '') {
            $code = 'ACC-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        }

        $this->companyModel->insert([
            'code'           => $code,
            'name'           => $name,
            'segment'        => (string) ($this->request->getPost('segment') ?: 'Corporate'),
            'contact_person' => trim((string) $this->request->getPost('contact_person')) ?: null,
            'phone'          => trim((string) $this->request->getPost('phone')) ?: null,
            'email'          => trim((string) $this->request->getPost('email')) ?: null,
            'npwp'           => trim((string) $this->request->getPost('npwp')) ?: null,
            'address'        => trim((string) $this->request->getPost('address')) ?: null,
            'city'           => trim((string) $this->request->getPost('city')) ?: null,
            'credit_limit'   => max(0, (float) $this->request->getPost('credit_limit')),
            'notes'          => trim((string) $this->request->getPost('notes')) ?: null,
            'is_active'      => 1,
        ]);

        return redirect()->to($redirectTo)->with('success', pms_t("Akun '{$name}' berhasil ditambahkan dan langsung terhubung ke Front Office.", "Account '{$name}' added successfully and synced with Front Office."));
    }

    /** POST /sales/corporate-accounts/update/(:num) & /sales/travel-agents/update/(:num) */
    public function updateAccount(int $id)
    {
        $redirectTo = (string) ($this->request->getPost('redirect_to') ?: 'sales/corporate-accounts');
        $existing   = $this->companyModel->find($id);
        if (! $existing) {
            return redirect()->to($redirectTo)->with('error', pms_t('Akun tidak ditemukan.', 'Account not found.'));
        }

        $this->companyModel->update($id, [
            'name'           => trim((string) $this->request->getPost('name')) ?: $existing['name'],
            'segment'        => (string) ($this->request->getPost('segment') ?: $existing['segment']),
            'contact_person' => trim((string) $this->request->getPost('contact_person')) ?: null,
            'phone'          => trim((string) $this->request->getPost('phone')) ?: null,
            'email'          => trim((string) $this->request->getPost('email')) ?: null,
            'city'           => trim((string) $this->request->getPost('city')) ?: null,
            'credit_limit'   => max(0, (float) $this->request->getPost('credit_limit')),
            'notes'          => trim((string) $this->request->getPost('notes')) ?: null,
            'is_active'      => (int) ($this->request->getPost('is_active') ?? 1),
        ]);

        return redirect()->to($redirectTo)->with('success', pms_t('Data akun berhasil diperbarui.', 'Account data updated successfully.'));
    }

    /** GET /sales/vip-members */
    public function vipMembers()
    {
        $db   = \Config\Database::connect();
        $q    = trim((string) $this->request->getGet('q'));
        $only = (string) ($this->request->getGet('only') ?: 'vip');

        $builder = $db->table('pms_guests g')
            ->select('g.*,
                (SELECT COUNT(*) FROM pms_reservations r WHERE r.guest_id = g.id AND r.deleted_at IS NULL) AS stay_count,
                (SELECT COALESCE(SUM(r.total_amount), 0) FROM pms_reservations r WHERE r.guest_id = g.id AND r.deleted_at IS NULL AND r.status IN ("Checked-In","Checked-Out")) AS total_spend')
            ->where('g.deleted_at', null);

        if ($only === 'vip') {
            $builder->groupStart()
                ->where('g.is_member', 1)
                ->orLike('g.guest_type', 'VIP')
                ->groupEnd();
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('g.first_name', $q)
                ->orLike('g.last_name', $q)
                ->orLike('g.member_code', $q)
                ->orLike('g.phone', $q)
                ->orLike('g.company_name', $q)
                ->groupEnd();
        }

        $members = $builder->orderBy('g.is_member', 'DESC')->orderBy('g.id', 'DESC')->limit(100)->get()->getResultArray();

        return view('sales/customers/vip_members', array_merge($this->viewData, [
            'title'   => pms_t('Member & VIP Loyalty', 'VIP & Loyalty Members'),
            'members' => $members,
            'q'       => $q,
            'only'    => $only,
        ]));
    }

    /** POST /sales/vip-members/update/(:num) */
    public function updateVip(int $id)
    {
        $guest = $this->guestModel->find($id);
        if (! $guest) {
            return redirect()->to('sales/vip-members')->with('error', pms_t('Data tamu tidak ditemukan.', 'Guest record not found.'));
        }

        $isMember   = (int) ($this->request->getPost('is_member') ?? 1);
        $level      = trim((string) $this->request->getPost('membership_level'));
        $memberCode = strtoupper(trim((string) $this->request->getPost('member_code')));
        if ($isMember && $memberCode === '') {
            $memberCode = 'VIP-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
        }

        $this->guestModel->update($id, [
            'is_member'        => $isMember,
            'member_code'      => $memberCode ?: null,
            'membership_level' => $level ?: null,
            'guest_type'       => trim((string) $this->request->getPost('guest_type')) ?: $guest['guest_type'],
            'notes'            => trim((string) $this->request->getPost('notes')) ?: $guest['notes'],
        ]);

        return redirect()->to('sales/vip-members')->with('success', pms_t('Status Member/VIP tamu diperbarui (sinkron dengan Front Office & Dashboard VIP).', 'Guest Member/VIP status updated (synced with Front Office & VIP Dashboard).'));
    }
}
