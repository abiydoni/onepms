<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\CompanyModel;
use App\Models\TaxServiceModel;
use App\Models\InvoiceTemplateModel;
use App\Models\PaymentTypeModel;
use App\Models\COAModel;

class CompanyController extends BaseController
{
    protected CompanyModel         $companyModel;
    protected TaxServiceModel      $taxModel;
    protected InvoiceTemplateModel $templateModel;
    protected COAModel             $coaModel;

    public function __construct()
    {
        $this->companyModel  = new CompanyModel();
        $this->taxModel      = new TaxServiceModel();
        $this->templateModel = new InvoiceTemplateModel();
        $this->coaModel      = new COAModel();
    }

    // =====================================================================
    // 1. PROFIL HOTEL (setup/hotel-profile)
    // =====================================================================

    public function hotelProfile(): string
    {
        $companies = $this->companyModel
            ->orderBy('is_default', 'DESC')
            ->orderBy('name', 'ASC')
            ->findAll();

        return view('setup/company/hotel_profile', array_merge($this->viewData, [
            'title'     => 'Profil Hotel',
            'companies' => $companies,
        ]));
    }

    public function storeCompany()
    {
        $rules = [
            'code'            => 'required|max_length[30]|alpha_dash|is_unique[pms_companies.code]',
            'name'            => 'required|max_length[150]',
            'email'           => 'permit_empty|valid_email|max_length[100]',
            'star_rating'     => 'permit_empty|integer|greater_than_equal_to[1]|less_than_equal_to[5]',
            'currency_code'   => 'required|max_length[10]',
            'currency_symbol' => 'required|max_length[10]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $logoPath = $this->handleLogoUpload();
        if ($logoPath === false) {
            return redirect()->back()->withInput()->with('error', 'Format logo harus PNG/JPG/WEBP dengan ukuran maksimal 2MB.');
        }

        $isDefault = (int) $this->request->getPost('is_default');
        $hasAny    = $this->companyModel->countAllResults() > 0;
        if (! $hasAny) {
            $isDefault = 1;
        }

        $id = $this->companyModel->insert([
            'code'            => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'            => trim((string) $this->request->getPost('name')),
            'legal_name'      => trim((string) $this->request->getPost('legal_name')) ?: null,
            'star_rating'     => (int) ($this->request->getPost('star_rating') ?: 3),
            'npwp'            => trim((string) $this->request->getPost('npwp')) ?: null,
            'phone'           => trim((string) $this->request->getPost('phone')) ?: null,
            'email'           => trim((string) $this->request->getPost('email')) ?: null,
            'website'         => trim((string) $this->request->getPost('website')) ?: null,
            'address'         => trim((string) $this->request->getPost('address')) ?: null,
            'city'            => trim((string) $this->request->getPost('city')) ?: null,
            'province'        => trim((string) $this->request->getPost('province')) ?: null,
            'postal_code'     => trim((string) $this->request->getPost('postal_code')) ?: null,
            'country'         => trim((string) $this->request->getPost('country')) ?: 'Indonesia',
            'currency_code'   => strtoupper(trim((string) $this->request->getPost('currency_code'))),
            'currency_symbol' => trim((string) $this->request->getPost('currency_symbol')),
            'timezone'        => trim((string) $this->request->getPost('timezone')) ?: 'Asia/Jakarta',
            'check_in_time'   => $this->normalizeTime((string) $this->request->getPost('check_in_time'), '14:00:00'),
            'check_out_time'  => $this->normalizeTime((string) $this->request->getPost('check_out_time'), '12:00:00'),
            'logo_path'       => $logoPath,
            'is_default'      => $isDefault,
            'is_active'       => 1,
        ], true);

        if ($isDefault && $id) {
            $this->companyModel->setAsDefault((int) $id);
        }

        return redirect()->to('setup/hotel-profile')->with('success', 'Profil hotel berhasil ditambahkan.');
    }

    public function updateCompany(int $id)
    {
        $company = $this->companyModel->find($id);
        if (! $company) {
            return redirect()->back()->with('error', 'Profil hotel tidak ditemukan.');
        }

        $rules = [
            'code'            => "required|max_length[30]|alpha_dash|is_unique[pms_companies.code,id,{$id}]",
            'name'            => 'required|max_length[150]',
            'email'           => 'permit_empty|valid_email|max_length[100]',
            'star_rating'     => 'permit_empty|integer|greater_than_equal_to[1]|less_than_equal_to[5]',
            'currency_code'   => 'required|max_length[10]',
            'currency_symbol' => 'required|max_length[10]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $logoPath = $this->handleLogoUpload();
        if ($logoPath === false) {
            return redirect()->back()->withInput()->with('error', 'Format logo harus PNG/JPG/WEBP dengan ukuran maksimal 2MB.');
        }

        $isDefault = (int) $this->request->getPost('is_default');
        $isActive  = (int) $this->request->getPost('is_active');
        if (! empty($company['is_default'])) {
            $isActive = 1; // Profil utama harus tetap aktif
        }

        $data = [
            'code'            => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'            => trim((string) $this->request->getPost('name')),
            'legal_name'      => trim((string) $this->request->getPost('legal_name')) ?: null,
            'star_rating'     => (int) ($this->request->getPost('star_rating') ?: 3),
            'npwp'            => trim((string) $this->request->getPost('npwp')) ?: null,
            'phone'           => trim((string) $this->request->getPost('phone')) ?: null,
            'email'           => trim((string) $this->request->getPost('email')) ?: null,
            'website'         => trim((string) $this->request->getPost('website')) ?: null,
            'address'         => trim((string) $this->request->getPost('address')) ?: null,
            'city'            => trim((string) $this->request->getPost('city')) ?: null,
            'province'        => trim((string) $this->request->getPost('province')) ?: null,
            'postal_code'     => trim((string) $this->request->getPost('postal_code')) ?: null,
            'country'         => trim((string) $this->request->getPost('country')) ?: 'Indonesia',
            'currency_code'   => strtoupper(trim((string) $this->request->getPost('currency_code'))),
            'currency_symbol' => trim((string) $this->request->getPost('currency_symbol')),
            'timezone'        => trim((string) $this->request->getPost('timezone')) ?: 'Asia/Jakarta',
            'check_in_time'   => $this->normalizeTime((string) $this->request->getPost('check_in_time'), '14:00:00'),
            'check_out_time'  => $this->normalizeTime((string) $this->request->getPost('check_out_time'), '12:00:00'),
            'is_default'      => $isDefault,
            'is_active'       => $isActive,
        ];

        if ($logoPath !== null) {
            $data['logo_path'] = $logoPath;
        }

        $this->companyModel->update($id, $data);

        if ($isDefault) {
            $this->companyModel->setAsDefault($id);
        }

        return redirect()->to('setup/hotel-profile')->with('success', 'Profil hotel berhasil diperbarui.');
    }

    public function setDefaultCompany(int $id)
    {
        if (! $this->companyModel->find($id)) {
            return redirect()->back()->with('error', 'Profil hotel tidak ditemukan.');
        }

        $this->companyModel->setAsDefault($id);
        return redirect()->to('setup/hotel-profile')->with('success', 'Profil hotel utama berhasil diubah.');
    }

    public function deleteCompany(int $id)
    {
        $company = $this->companyModel->find($id);
        if (! $company) {
            return redirect()->back()->with('error', 'Profil hotel tidak ditemukan.');
        }

        if (! empty($company['is_default'])) {
            return redirect()->back()->with('error', 'Profil hotel utama (Default) tidak boleh dihapus. Pindahkan status utama ke profil lain terlebih dahulu.');
        }

        $this->companyModel->update($id, ['deleted_by' => session('pms_user_id')]);
        $this->companyModel->delete($id);

        return redirect()->to('setup/hotel-profile')->with('success', 'Profil hotel berhasil dihapus.');
    }

    // =====================================================================
    // 2. PENGATURAN PAJAK & SERVICE (setup/tax-service)
    // =====================================================================

    public function taxService(): string
    {
        $taxes        = $this->taxModel->getAllWithCoa();
        $coas         = $this->coaModel->where('is_active', 1)->orderBy('code', 'ASC')->findAll();
        $globalIncl   = $this->taxModel->isGlobalTaxInclusive();
        $simulation   = $globalIncl
            ? $this->taxModel->calculateChargeTax(1000000, 'ROOM', true, true)
            : $this->taxModel->simulateAmount(1000000, 'ROOM');

        return view('setup/company/tax_service', array_merge($this->viewData, [
            'title'                => 'Pengaturan Pajak & Service',
            'taxes'                => $taxes,
            'coas'                 => $coas,
            'simulation'           => $simulation,
            'global_tax_inclusive' => $globalIncl,
        ]));
    }

    public function saveGlobalTaxMode()
    {
        $globalIncl = (int) ((bool) $this->request->getPost('global_tax_inclusive'));
        $syncItems  = (int) ((bool) $this->request->getPost('sync_all_items'));

        $db     = \Config\Database::connect();
        $userId = (int) (session('pms_user_id') ?? 0) ?: null;

        // Ensure every active branch has a property setting row
        $branches = $db->table('pms_branches')->where('deleted_at', null)->get()->getResultArray();
        $psModel  = new \App\Models\PropertySettingModel();
        foreach ($branches as $br) {
            $psModel->ensureForBranch((int) $br['id'], (string) ($br['code'] ?? ''));
        }

        $db->table('pms_property_settings')->update([
            'global_tax_inclusive' => $globalIncl,
            'updated_by'           => $userId,
            'updated_at'           => date('Y-m-d H:i:s'),
        ]);

        if ($syncItems === 1) {
            $db->table('pms_room_rates')->where('deleted_at', null)->update(['is_tax_inclusive' => $globalIncl]);
            $db->table('pms_extra_charges')->where('deleted_at', null)->update(['is_tax_inclusive' => $globalIncl]);
            $db->table('pms_venues')->where('deleted_at', null)->update(['is_tax_inclusive' => $globalIncl]);
            $db->table('pms_banquet_packages')->where('deleted_at', null)->update(['is_tax_inclusive' => $globalIncl]);
            if ($db->fieldExists('is_tax_inclusive', 'pms_package_breakdowns')) {
                $db->table('pms_package_breakdowns')->where('deleted_at', null)->update(['is_tax_inclusive' => $globalIncl]);
            }
        }

        return redirect()->to('setup/tax-service')->with(
            'success',
            $globalIncl === 1 ? ld('App.global_tax_saved_nett') : ld('App.global_tax_saved_per_item')
        );
    }

    public function storeTaxService()
    {
        $rules = [
            'code'             => 'required|max_length[30]|alpha_dash|is_unique[pms_tax_services.code]',
            'name'             => 'required|max_length[100]',
            'category'         => 'required|in_list[TAX,SERVICE,FEE]',
            'rate'             => 'required|numeric|greater_than_equal_to[0]',
            'calculation_type' => 'required|in_list[PERCENTAGE,FIXED]',
            'applies_to'       => 'required|in_list[ALL,ROOM,FNB,LAUNDRY,OTHER]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $coaId = $this->request->getPost('coa_id');

        $this->taxModel->insert([
            'code'             => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'             => trim((string) $this->request->getPost('name')),
            'category'         => (string) $this->request->getPost('category'),
            'rate'             => (float) $this->request->getPost('rate'),
            'calculation_type' => (string) $this->request->getPost('calculation_type'),
            'applies_to'       => (string) $this->request->getPost('applies_to'),
            'is_inclusive'     => (int) $this->request->getPost('is_inclusive'),
            'is_compound'      => (int) $this->request->getPost('is_compound'),
            'coa_id'           => ($coaId !== '' && $coaId !== null) ? (int) $coaId : null,
            'sort_order'       => (int) ($this->request->getPost('sort_order') ?: 1),
            'is_active'        => 1,
        ]);

        return redirect()->to('setup/tax-service')->with('success', 'Pajak / Service berhasil ditambahkan.');
    }

    public function updateTaxService(int $id)
    {
        if (! $this->taxModel->find($id)) {
            return redirect()->back()->with('error', 'Data pajak/service tidak ditemukan.');
        }

        $rules = [
            'code'             => "required|max_length[30]|alpha_dash|is_unique[pms_tax_services.code,id,{$id}]",
            'name'             => 'required|max_length[100]',
            'category'         => 'required|in_list[TAX,SERVICE,FEE]',
            'rate'             => 'required|numeric|greater_than_equal_to[0]',
            'calculation_type' => 'required|in_list[PERCENTAGE,FIXED]',
            'applies_to'       => 'required|in_list[ALL,ROOM,FNB,LAUNDRY,OTHER]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $coaId = $this->request->getPost('coa_id');

        $this->taxModel->update($id, [
            'code'             => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'             => trim((string) $this->request->getPost('name')),
            'category'         => (string) $this->request->getPost('category'),
            'rate'             => (float) $this->request->getPost('rate'),
            'calculation_type' => (string) $this->request->getPost('calculation_type'),
            'applies_to'       => (string) $this->request->getPost('applies_to'),
            'is_inclusive'     => (int) $this->request->getPost('is_inclusive'),
            'is_compound'      => (int) $this->request->getPost('is_compound'),
            'coa_id'           => ($coaId !== '' && $coaId !== null) ? (int) $coaId : null,
            'sort_order'       => (int) ($this->request->getPost('sort_order') ?: 1),
            'is_active'        => (int) $this->request->getPost('is_active'),
        ]);

        return redirect()->to('setup/tax-service')->with('success', 'Pajak / Service berhasil diperbarui.');
    }

    public function toggleTaxService(int $id)
    {
        $row = $this->taxModel->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Data pajak/service tidak ditemukan.');
        }

        $this->taxModel->update($id, ['is_active' => $row['is_active'] ? 0 : 1]);
        return redirect()->to('setup/tax-service')->with('success', 'Status pajak/service diperbarui.');
    }

    public function deleteTaxService(int $id)
    {
        if (! $this->taxModel->find($id)) {
            return redirect()->back()->with('error', 'Data pajak/service tidak ditemukan.');
        }

        $this->taxModel->update($id, ['deleted_by' => session('pms_user_id')]);
        $this->taxModel->delete($id);

        return redirect()->to('setup/tax-service')->with('success', 'Data pajak/service berhasil dihapus.');
    }

    // =====================================================================
    // 3. TEMPLATE INVOICE & KOP (setup/invoice-template)
    // =====================================================================

    public function invoiceTemplate(): string
    {
        $templates = $this->templateModel
            ->orderBy('document_type', 'ASC')
            ->orderBy('is_default', 'DESC')
            ->orderBy('name', 'ASC')
            ->findAll();

        $company      = $this->companyModel->getDefaultCompany();
        $paymentTypes = (new PaymentTypeModel())
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();

        return view('setup/company/invoice_template', array_merge($this->viewData, [
            'title'        => 'Template Invoice & Kop',
            'templates'    => $templates,
            'company'      => $company,
            'paymentTypes' => $paymentTypes,
        ]));
    }

    public function storeInvoiceTemplate()
    {
        $rules = [
            'code'          => 'required|max_length[30]|alpha_dash|is_unique[pms_invoice_templates.code]',
            'name'          => 'required|max_length[100]',
            'document_type' => 'required|in_list[FOLIO,RESERVATION,POS_RECEIPT,AR_INVOICE]',
            'prefix'        => 'required|max_length[20]',
            'paper_size'    => 'required|in_list[A4,A5,LETTER,THERMAL_80MM,THERMAL_58MM]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $docType   = (string) $this->request->getPost('document_type');
        $isDefault = (int) $this->request->getPost('is_default');

        $id = $this->templateModel->insert([
            'code'             => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'             => trim((string) $this->request->getPost('name')),
            'document_type'    => $docType,
            'prefix'           => trim((string) $this->request->getPost('prefix')),
            'paper_size'       => (string) $this->request->getPost('paper_size'),
            'header_title'     => trim((string) $this->request->getPost('header_title')) ?: null,
            'header_subtitle'  => trim((string) $this->request->getPost('header_subtitle')) ?: null,
            'show_logo'          => (int) $this->request->getPost('show_logo'),
            'show_npwp'          => (int) $this->request->getPost('show_npwp'),
            'show_bank_info'     => (int) $this->request->getPost('show_bank_info'),
            'show_payment_types' => (int) $this->request->getPost('show_payment_types'),
            'payment_types_note' => trim((string) $this->request->getPost('payment_types_note')) ?: null,
            'bank_info'          => trim((string) $this->request->getPost('bank_info')) ?: null,
            'terms_conditions' => trim((string) $this->request->getPost('terms_conditions')) ?: null,
            'footer_note'      => trim((string) $this->request->getPost('footer_note')) ?: null,
            'signature_label'  => trim((string) $this->request->getPost('signature_label')) ?: null,
            'is_default'       => $isDefault,
            'is_active'        => 1,
        ], true);

        if ($isDefault && $id) {
            $this->templateModel->setDefaultForType((int) $id, $docType);
        }

        return redirect()->to('setup/invoice-template')->with('success', 'Template invoice berhasil ditambahkan.');
    }

    public function updateInvoiceTemplate(int $id)
    {
        $tpl = $this->templateModel->find($id);
        if (! $tpl) {
            return redirect()->back()->with('error', 'Template invoice tidak ditemukan.');
        }

        $rules = [
            'code'          => "required|max_length[30]|alpha_dash|is_unique[pms_invoice_templates.code,id,{$id}]",
            'name'          => 'required|max_length[100]',
            'document_type' => 'required|in_list[FOLIO,RESERVATION,POS_RECEIPT,AR_INVOICE]',
            'prefix'        => 'required|max_length[20]',
            'paper_size'    => 'required|in_list[A4,A5,LETTER,THERMAL_80MM,THERMAL_58MM]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $docType   = (string) $this->request->getPost('document_type');
        $isDefault = (int) $this->request->getPost('is_default');

        $this->templateModel->update($id, [
            'code'             => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'             => trim((string) $this->request->getPost('name')),
            'document_type'    => $docType,
            'prefix'           => trim((string) $this->request->getPost('prefix')),
            'paper_size'       => (string) $this->request->getPost('paper_size'),
            'header_title'     => trim((string) $this->request->getPost('header_title')) ?: null,
            'header_subtitle'  => trim((string) $this->request->getPost('header_subtitle')) ?: null,
            'show_logo'          => (int) $this->request->getPost('show_logo'),
            'show_npwp'          => (int) $this->request->getPost('show_npwp'),
            'show_bank_info'     => (int) $this->request->getPost('show_bank_info'),
            'show_payment_types' => (int) $this->request->getPost('show_payment_types'),
            'payment_types_note' => trim((string) $this->request->getPost('payment_types_note')) ?: null,
            'bank_info'          => trim((string) $this->request->getPost('bank_info')) ?: null,
            'terms_conditions' => trim((string) $this->request->getPost('terms_conditions')) ?: null,
            'footer_note'      => trim((string) $this->request->getPost('footer_note')) ?: null,
            'signature_label'  => trim((string) $this->request->getPost('signature_label')) ?: null,
            'is_default'       => $isDefault,
            'is_active'        => (int) $this->request->getPost('is_active'),
        ]);

        if ($isDefault) {
            $this->templateModel->setDefaultForType($id, $docType);
        }

        return redirect()->to('setup/invoice-template')->with('success', 'Template invoice berhasil diperbarui.');
    }

    public function setDefaultTemplate(int $id)
    {
        $tpl = $this->templateModel->find($id);
        if (! $tpl) {
            return redirect()->back()->with('error', 'Template invoice tidak ditemukan.');
        }

        $this->templateModel->setDefaultForType($id, $tpl['document_type']);
        return redirect()->to('setup/invoice-template')->with('success', 'Template default berhasil diperbarui.');
    }

    public function deleteInvoiceTemplate(int $id)
    {
        $tpl = $this->templateModel->find($id);
        if (! $tpl) {
            return redirect()->back()->with('error', 'Template invoice tidak ditemukan.');
        }

        $wasDefault = ! empty($tpl['is_default']);
        $docType    = $tpl['document_type'];

        $this->templateModel->update($id, [
            'is_default' => 0,
            'deleted_by' => session('pms_user_id'),
        ]);
        $this->templateModel->delete($id);

        // Jika template default dihapus, otomatis jadikan template lain di tipe yang sama sebagai default
        if ($wasDefault) {
            $next = $this->templateModel
                ->where('document_type', $docType)
                ->where('is_active', 1)
                ->orderBy('id', 'ASC')
                ->first();
            if ($next) {
                $this->templateModel->setDefaultForType((int) $next['id'], $docType);
            }
        }

        return redirect()->to('setup/invoice-template')->with('success', 'Template invoice berhasil dihapus.');
    }

    // =====================================================================
    // Helpers
    // =====================================================================

    /**
     * @return string|null|false  Path relatif jika upload sukses, null jika tidak ada file, false jika tidak valid.
     */
    private function handleLogoUpload()
    {
        $file = $this->request->getFile('logo');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (! $file->isValid() || $file->hasMoved()) {
            return false;
        }

        $mime = $file->getMimeType();
        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            return false;
        }

        if ($file->getSizeByUnit('mb') > 2) {
            return false;
        }

        $uploadDir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'company';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $newName = $file->getRandomName();
        $file->move($uploadDir, $newName);

        return 'uploads/company/' . $newName;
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
