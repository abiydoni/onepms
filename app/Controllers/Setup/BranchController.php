<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\BranchModel;
use App\Models\CompanyModel;
use App\Models\PropertySettingModel;

class BranchController extends BaseController
{
    protected BranchModel          $branchModel;
    protected CompanyModel         $companyModel;
    protected PropertySettingModel $settingModel;

    public function __construct()
    {
        $this->branchModel  = new BranchModel();
        $this->companyModel = new CompanyModel();
        $this->settingModel = new PropertySettingModel();
    }

    // =====================================================================
    // 1. DAFTAR CABANG / PROPERTI (setup/branch-list)
    // =====================================================================

    public function index(): string
    {
        $branches  = $this->branchModel->getAllDetailed();
        $companies = $this->companyModel->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        return view('setup/branch/index', array_merge($this->viewData, [
            'title'     => 'Daftar Cabang / Properti',
            'branches'  => $branches,
            'companies' => $companies,
        ]));
    }

    public function store()
    {
        $rules = [
            'code'        => 'required|max_length[30]|alpha_dash|is_unique[pms_branches.code]',
            'name'        => 'required|max_length[150]',
            'branch_type' => 'required|in_list[HEAD_OFFICE,HOTEL,RESORT,VILLA,BOUTIQUE]',
            'email'       => 'permit_empty|valid_email|max_length[100]',
            'total_rooms' => 'permit_empty|integer|greater_than_equal_to[0]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $code      = strtoupper(trim((string) $this->request->getPost('code')));
        $companyId = $this->request->getPost('company_id');
        $isMain    = (int) $this->request->getPost('is_main');
        if ($this->branchModel->countAllResults() === 0) {
            $isMain = 1;
        }

        $branchId = $this->branchModel->insert([
            'company_id'   => ($companyId !== '' && $companyId !== null) ? (int) $companyId : null,
            'code'         => $code,
            'name'         => trim((string) $this->request->getPost('name')),
            'branch_type'  => (string) $this->request->getPost('branch_type'),
            'phone'        => trim((string) $this->request->getPost('phone')) ?: null,
            'email'        => trim((string) $this->request->getPost('email')) ?: null,
            'manager_name' => trim((string) $this->request->getPost('manager_name')) ?: null,
            'address'      => trim((string) $this->request->getPost('address')) ?: null,
            'city'         => trim((string) $this->request->getPost('city')) ?: null,
            'province'     => trim((string) $this->request->getPost('province')) ?: null,
            'timezone'     => trim((string) $this->request->getPost('timezone')) ?: 'Asia/Jakarta',
            'total_rooms'  => (int) ($this->request->getPost('total_rooms') ?: 0),
            'is_main'      => $isMain,
            'is_active'    => 1,
        ], true);

        if ($branchId) {
            if ($isMain) {
                $this->branchModel->setAsMain((int) $branchId);
            }
            // Otomatis buatkan pengaturan properti default untuk cabang baru
            $this->settingModel->ensureForBranch((int) $branchId, $code);
        }

        return redirect()->to('setup/branch-list')->with('success', 'Cabang / properti berhasil ditambahkan.');
    }

    public function update(int $id)
    {
        $branch = $this->branchModel->find($id);
        if (! $branch) {
            return redirect()->back()->with('error', 'Cabang tidak ditemukan.');
        }

        $rules = [
            'code'        => "required|max_length[30]|alpha_dash|is_unique[pms_branches.code,id,{$id}]",
            'name'        => 'required|max_length[150]',
            'branch_type' => 'required|in_list[HEAD_OFFICE,HOTEL,RESORT,VILLA,BOUTIQUE]',
            'email'       => 'permit_empty|valid_email|max_length[100]',
            'total_rooms' => 'permit_empty|integer|greater_than_equal_to[0]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $companyId = $this->request->getPost('company_id');
        $isMain    = (int) $this->request->getPost('is_main');
        $isActive  = (int) $this->request->getPost('is_active');
        if (! empty($branch['is_main'])) {
            $isActive = 1;
        }

        $this->branchModel->update($id, [
            'company_id'   => ($companyId !== '' && $companyId !== null) ? (int) $companyId : null,
            'code'         => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'         => trim((string) $this->request->getPost('name')),
            'branch_type'  => (string) $this->request->getPost('branch_type'),
            'phone'        => trim((string) $this->request->getPost('phone')) ?: null,
            'email'        => trim((string) $this->request->getPost('email')) ?: null,
            'manager_name' => trim((string) $this->request->getPost('manager_name')) ?: null,
            'address'      => trim((string) $this->request->getPost('address')) ?: null,
            'city'         => trim((string) $this->request->getPost('city')) ?: null,
            'province'     => trim((string) $this->request->getPost('province')) ?: null,
            'timezone'     => trim((string) $this->request->getPost('timezone')) ?: 'Asia/Jakarta',
            'total_rooms'  => (int) ($this->request->getPost('total_rooms') ?: 0),
            'is_main'      => $isMain,
            'is_active'    => $isActive,
        ]);

        if ($isMain) {
            $this->branchModel->setAsMain($id);
        }

        return redirect()->to('setup/branch-list')->with('success', 'Data cabang berhasil diperbarui.');
    }

    public function setMain(int $id)
    {
        if (! $this->branchModel->find($id)) {
            return redirect()->back()->with('error', 'Cabang tidak ditemukan.');
        }

        $this->branchModel->setAsMain($id);
        return redirect()->to('setup/branch-list')->with('success', 'Cabang utama berhasil diperbarui.');
    }

    public function toggle(int $id)
    {
        $branch = $this->branchModel->find($id);
        if (! $branch) {
            return redirect()->back()->with('error', 'Cabang tidak ditemukan.');
        }

        if (! empty($branch['is_main']) && ! empty($branch['is_active'])) {
            return redirect()->back()->with('error', 'Cabang utama tidak dapat dinonaktifkan.');
        }

        $this->branchModel->update($id, ['is_active' => $branch['is_active'] ? 0 : 1]);
        return redirect()->to('setup/branch-list')->with('success', 'Status cabang berhasil diubah.');
    }

    public function delete(int $id)
    {
        $branch = $this->branchModel->find($id);
        if (! $branch) {
            return redirect()->back()->with('error', 'Cabang tidak ditemukan.');
        }

        if (! empty($branch['is_main'])) {
            return redirect()->back()->with('error', 'Cabang utama tidak boleh dihapus. Pindahkan status cabang utama terlebih dahulu.');
        }

        $assignedUsers = db_connect()->table('pms_users')
                                     ->where('branch_id', $id)
                                     ->where('deleted_at', null)
                                     ->countAllResults();
        if ($assignedUsers > 0) {
            return redirect()->back()->with('error', "Cabang masih memiliki {$assignedUsers} user aktif. Pindahkan user ke cabang lain terlebih dahulu.");
        }

        $this->branchModel->update($id, ['deleted_by' => session('pms_user_id')]);
        $this->branchModel->delete($id);

        return redirect()->to('setup/branch-list')->with('success', 'Cabang berhasil dihapus.');
    }

    // =====================================================================
    // 2. PENGATURAN PROPERTI PER CABANG (setup/property-settings)
    // =====================================================================

    public function propertySettings(): string
    {
        $settings = $this->settingModel->getAllBranchSettings();

        return view('setup/branch/property_settings', array_merge($this->viewData, [
            'title'    => 'Pengaturan Properti',
            'settings' => $settings,
        ]));
    }

    public function savePropertySetting(int $branchId)
    {
        $branch = $this->branchModel->find($branchId);
        if (! $branch) {
            return redirect()->back()->with('error', 'Cabang tidak ditemukan.');
        }

        $rules = [
            'business_date'            => 'required|valid_date',
            'late_checkout_grace_mins' => 'required|integer|greater_than_equal_to[0]',
            'min_deposit_percent'      => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[100]',
            'currency_code'            => 'required|max_length[10]',
            'invoice_prefix'           => 'required|max_length[20]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $payload = [
            'branch_id'                => $branchId,
            'business_date'            => (string) $this->request->getPost('business_date'),
            'check_in_time'            => $this->normalizeTime((string) $this->request->getPost('check_in_time'), '14:00:00'),
            'check_out_time'           => $this->normalizeTime((string) $this->request->getPost('check_out_time'), '12:00:00'),
            'late_checkout_grace_mins' => (int) $this->request->getPost('late_checkout_grace_mins'),
            'night_audit_time'         => $this->normalizeTime((string) $this->request->getPost('night_audit_time'), '23:59:00'),
            'auto_night_audit'         => (int) $this->request->getPost('auto_night_audit'),
            'require_deposit'          => (int) $this->request->getPost('require_deposit'),
            'min_deposit_percent'      => (float) $this->request->getPost('min_deposit_percent'),
            'allow_overbooking'        => (int) $this->request->getPost('allow_overbooking'),
            'auto_dirty_on_checkout'   => (int) $this->request->getPost('auto_dirty_on_checkout'),
            'currency_code'            => strtoupper(trim((string) $this->request->getPost('currency_code'))),
            'invoice_prefix'           => trim((string) $this->request->getPost('invoice_prefix')),
        ];

        $existing = $this->settingModel->where('branch_id', $branchId)->first();
        if ($existing) {
            $this->settingModel->update($existing['id'], $payload);
        } else {
            $this->settingModel->insert($payload);
        }

        return redirect()->to('setup/property-settings')->with('success', "Pengaturan properti untuk {$branch['name']} berhasil disimpan.");
    }

    private function normalizeTime(string $value, string $fallback): string
    {
        $value = trim($value);
        if ($value === '') {
            return $fallback;
        }
        return strlen($value) === 5 ? $value . ':00' : $value;
    }
}
