<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Models\FoCompanyModel;
use App\Models\PromoModel;
use App\Models\RatePlanModel;
use App\Models\RoomTypeModel;
use App\Models\SalesAllotmentModel;
use App\Models\SalesCorporateRateModel;

class ContractController extends BaseController
{
    protected SalesCorporateRateModel $rateModel;
    protected SalesAllotmentModel $allotmentModel;
    protected PromoModel $promoModel;

    public function __construct()
    {
        $this->rateModel      = new SalesCorporateRateModel();
        $this->allotmentModel = new SalesAllotmentModel();
        $this->promoModel     = new PromoModel();
    }

    /** GET /sales/corporate-rates */
    public function corporateRates()
    {
        $db    = \Config\Database::connect();
        $rates = $db->table('pms_sales_corporate_rates cr')
            ->select('cr.*, c.name AS company_name, c.segment, rt.name AS room_type_name, rp.name AS rate_plan_name')
            ->join('pms_fo_companies c', 'c.id = cr.fo_company_id', 'left')
            ->join('pms_room_types rt', 'rt.id = cr.room_type_id', 'left')
            ->join('pms_rate_plans rp', 'rp.id = cr.rate_plan_id', 'left')
            ->where('cr.deleted_at', null)
            ->orderBy('cr.id', 'DESC')
            ->get()->getResultArray();

        $companies = (new FoCompanyModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $roomTypes = (new RoomTypeModel())->orderBy('name', 'ASC')->findAll();
        $ratePlans = (new RatePlanModel())->orderBy('name', 'ASC')->findAll();

        return view('sales/contracts/corporate_rates', array_merge($this->viewData, [
            'title'     => pms_t('Kontrak Tarif Corporate', 'Corporate Rate Contracts'),
            'rates'     => $rates,
            'companies' => $companies,
            'roomTypes' => $roomTypes,
            'ratePlans' => $ratePlans,
        ]));
    }

    /** POST /sales/corporate-rates/store */
    public function storeRate()
    {
        $companyId = (int) $this->request->getPost('fo_company_id');
        if ($companyId <= 0) {
            return redirect()->back()->with('error', pms_t('Perusahaan / Travel Agent wajib dipilih.', 'Company / Travel Agent is required.'));
        }

        $rtId = trim((string) $this->request->getPost('room_type_id'));
        $rpId = trim((string) $this->request->getPost('rate_plan_id'));

        $this->rateModel->insert([
            'contract_no'      => $this->rateModel->generateCode(),
            'fo_company_id'    => $companyId,
            'room_type_id'     => $rtId !== '' ? (int) $rtId : null,
            'rate_plan_id'     => $rpId !== '' ? (int) $rpId : null,
            'contract_rate'    => max(0, (float) $this->request->getPost('contract_rate')),
            'discount_percent' => max(0, min(100, (float) $this->request->getPost('discount_percent'))),
            'min_nights'       => max(1, (int) ($this->request->getPost('min_nights') ?: 1)),
            'valid_from'       => (string) ($this->request->getPost('valid_from') ?: $this->getBusinessDate()),
            'valid_to'         => (string) ($this->request->getPost('valid_to') ?: date('Y-12-31')),
            'status'           => (string) ($this->request->getPost('status') ?: 'ACTIVE'),
            'inclusions'       => trim((string) $this->request->getPost('inclusions')) ?: null,
            'terms'            => trim((string) $this->request->getPost('terms')) ?: null,
        ]);

        return redirect()->to('sales/corporate-rates')->with('success', pms_t('Kontrak tarif corporate berhasil ditambahkan.', 'Corporate rate contract added successfully.'));
    }

    /** POST /sales/corporate-rates/update/(:num) */
    public function updateRate(int $id)
    {
        $status = (string) ($this->request->getPost('status') ?: 'ACTIVE');
        $this->rateModel->update($id, ['status' => $status]);
        return redirect()->to('sales/corporate-rates')->with('success', pms_t('Status kontrak tarif diperbarui.', 'Rate contract status updated.'));
    }

    /** POST /sales/corporate-rates/delete/(:num) */
    public function deleteRate(int $id)
    {
        $this->rateModel->delete($id);
        return redirect()->to('sales/corporate-rates')->with('success', pms_t('Kontrak tarif dihapus.', 'Rate contract deleted.'));
    }

    /** GET /sales/allotment */
    public function allotment()
    {
        $db         = \Config\Database::connect();
        $allotments = $db->table('pms_sales_allotments a')
            ->select('a.*, c.name AS company_name, c.segment, rt.name AS room_type_name')
            ->join('pms_fo_companies c', 'c.id = a.fo_company_id', 'left')
            ->join('pms_room_types rt', 'rt.id = a.room_type_id', 'left')
            ->where('a.deleted_at', null)
            ->orderBy('a.start_date', 'DESC')
            ->get()->getResultArray();

        $companies = (new FoCompanyModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $roomTypes = (new RoomTypeModel())->orderBy('name', 'ASC')->findAll();

        return view('sales/contracts/allotment', array_merge($this->viewData, [
            'title'      => pms_t('Manajemen Allotment', 'Allotment Management'),
            'allotments' => $allotments,
            'companies'  => $companies,
            'roomTypes'  => $roomTypes,
        ]));
    }

    /** POST /sales/allotment/store */
    public function storeAllotment()
    {
        $companyId  = (int) $this->request->getPost('fo_company_id');
        $roomTypeId = (int) $this->request->getPost('room_type_id');
        if ($companyId <= 0 || $roomTypeId <= 0) {
            return redirect()->back()->with('error', pms_t('Perusahaan/OTA dan Tipe Kamar wajib dipilih.', 'Company/OTA and Room Type are required.'));
        }

        $this->allotmentModel->insert([
            'fo_company_id'   => $companyId,
            'room_type_id'    => $roomTypeId,
            'start_date'      => (string) ($this->request->getPost('start_date') ?: $this->getBusinessDate()),
            'end_date'        => (string) ($this->request->getPost('end_date') ?: date('Y-m-d', strtotime('+30 days'))),
            'allotted_rooms'  => max(1, (int) ($this->request->getPost('allotted_rooms') ?: 5)),
            'picked_up_rooms' => max(0, (int) $this->request->getPost('picked_up_rooms')),
            'cutoff_days'     => max(0, (int) ($this->request->getPost('cutoff_days') ?? 3)),
            'release_type'    => (string) ($this->request->getPost('release_type') ?: 'COMMITTED'),
            'status'          => 'ACTIVE',
            'notes'           => trim((string) $this->request->getPost('notes')) ?: null,
        ]);

        return redirect()->to('sales/allotment')->with('success', pms_t('Allotment kamar berhasil ditambahkan.', 'Room allotment added successfully.'));
    }

    /** POST /sales/allotment/update/(:num) */
    public function updateAllotment(int $id)
    {
        $allot = $this->allotmentModel->find($id);
        if (! $allot) {
            return redirect()->to('sales/allotment')->with('error', pms_t('Allotment tidak ditemukan.', 'Allotment not found.'));
        }

        $data = [];
        if ($this->request->getPost('picked_up_rooms') !== null) {
            $data['picked_up_rooms'] = max(0, (int) $this->request->getPost('picked_up_rooms'));
        }
        if ($this->request->getPost('status') !== null) {
            $data['status'] = (string) $this->request->getPost('status');
        }
        if (! empty($data)) {
            $this->allotmentModel->update($id, $data);
        }

        return redirect()->to('sales/allotment')->with('success', pms_t('Allotment berhasil diperbarui.', 'Allotment updated successfully.'));
    }

    /** POST /sales/allotment/delete/(:num) */
    public function deleteAllotment(int $id)
    {
        $this->allotmentModel->delete($id);
        return redirect()->to('sales/allotment')->with('success', pms_t('Allotment dihapus.', 'Allotment deleted.'));
    }

    /** GET /sales/promos */
    public function promos()
    {
        $db     = \Config\Database::connect();
        $promos = $db->table('pms_promos p')
            ->select('p.*, (SELECT COUNT(*) FROM pms_reservations r WHERE r.promo_id = p.id AND r.deleted_at IS NULL) AS usage_count')
            ->where('p.deleted_at', null)
            ->orderBy('p.is_active', 'DESC')
            ->orderBy('p.id', 'DESC')
            ->get()->getResultArray();

        return view('sales/contracts/promos', array_merge($this->viewData, [
            'title'  => pms_t('Promo & Voucher', 'Promos & Vouchers'),
            'promos' => $promos,
        ]));
    }

    /** POST /sales/promos/store */
    public function storePromo()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));
        if ($code === '' || $name === '') {
            return redirect()->back()->with('error', pms_t('Kode dan Nama Promo wajib diisi.', 'Promo code and name are required.'));
        }

        $this->promoModel->insert([
            'code'           => $code,
            'name'           => $name,
            'discount_type'  => (string) ($this->request->getPost('discount_type') ?: 'percentage'),
            'discount_value' => max(0, (float) $this->request->getPost('discount_value')),
            'start_date'     => trim((string) $this->request->getPost('start_date')) ?: $this->getBusinessDate(),
            'end_date'       => trim((string) $this->request->getPost('end_date')) ?: date('Y-12-31'),
            'min_nights'     => max(1, (int) ($this->request->getPost('min_nights') ?: 1)),
            'is_active'      => 1,
        ]);

        return redirect()->to('sales/promos')->with('success', pms_t("Promo '{$code}' berhasil dibuat dan aktif di Front Office Reservasi.", "Promo '{$code}' created and active in Front Office Reservations."));
    }

    /** POST /sales/promos/toggle/(:num) */
    public function togglePromo(int $id)
    {
        $p = $this->promoModel->find($id);
        if ($p) {
            $this->promoModel->update($id, ['is_active' => empty($p['is_active']) ? 1 : 0]);
        }
        return redirect()->to('sales/promos')->with('success', pms_t('Status promo diperbarui.', 'Promo status updated.'));
    }

    /** POST /sales/promos/delete/(:num) */
    public function deletePromo(int $id)
    {
        $this->promoModel->delete($id);
        return redirect()->to('sales/promos')->with('success', pms_t('Promo dihapus.', 'Promo deleted.'));
    }
}
