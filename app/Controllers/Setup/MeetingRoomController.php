<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\BanquetPackageModel;
use App\Models\BranchModel;
use App\Models\TaxServiceModel;
use App\Models\VenueModel;

class MeetingRoomController extends BaseController
{
    protected VenueModel $venueModel;
    protected BanquetPackageModel $packageModel;
    protected BranchModel $branchModel;

    public function __construct()
    {
        $this->venueModel   = new VenueModel();
        $this->packageModel = new BanquetPackageModel();
        $this->branchModel  = new BranchModel();
    }

    // =========================================================================
    // 1. VENUES & BALLROOMS (setup/venues)
    // =========================================================================

    public function venues()
    {
        $type = $this->request->getGet('type');

        $coas = \Config\Database::connect()->table('pms_coa')
            ->where('is_active', 1)
            ->orderBy('code', 'ASC')
            ->get()->getResultArray();

        return view('setup/meeting_room/venues', array_merge($this->viewData, [
            'title'                => ld('App.venue_list'),
            'venues'               => $this->venueModel->getAllWithDetails($type ?: null),
            'active_type'          => $type ?: '',
            'branches'             => $this->branchModel->where('is_active', 1)->orderBy('is_main', 'DESC')->orderBy('name', 'ASC')->findAll(),
            'coas'                 => $coas,
            'global_tax_inclusive' => (new TaxServiceModel())->isGlobalTaxInclusive(),
        ]));
    }

    public function storeVenue()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->venueModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildVenuePayload($code, $name);

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->venueModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->venueModel->insert($payload);
        }

        return redirect()->to('setup/venues')->with('success', ld('App.venue_created'));
    }

    public function updateVenue($id)
    {
        $id       = (int) $id;
        $existing = $this->venueModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/venues')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->venueModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $this->venueModel->update($id, $this->buildVenuePayload($code, $name, $existing));

        return redirect()->to('setup/venues')->with('success', ld('App.venue_updated'));
    }

    public function toggleVenue($id)
    {
        $id   = (int) $id;
        $item = $this->venueModel->find($id);
        if (! $item) {
            return redirect()->to('setup/venues')->with('error', ld('App.no_data'));
        }

        $this->venueModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/venues')->with('success', ld('App.status_updated'));
    }

    public function deleteVenue($id)
    {
        $id   = (int) $id;
        $item = $this->venueModel->find($id);
        if (! $item) {
            return redirect()->to('setup/venues')->with('error', ld('App.no_data'));
        }

        $used = \Config\Database::connect()->table('pms_banquet_packages')
            ->where('venue_id', $id)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($used > 0) {
            return redirect()->to('setup/venues')->with('error', ld('App.err_venue_in_use'));
        }

        $this->venueModel->delete($id);

        return redirect()->to('setup/venues')->with('success', ld('App.venue_deleted'));
    }

    private function buildVenuePayload(string $code, string $name, ?array $existing = null): array
    {
        $venueType = (string) ($this->request->getPost('venue_type') ?: 'meeting_room');
        if (! in_array($venueType, ['ballroom', 'meeting_room', 'boardroom', 'outdoor', 'lounge'], true)) {
            $venueType = 'meeting_room';
        }

        $branchId = (int) ($this->request->getPost('branch_id') ?: 0);
        $coaId    = (int) ($this->request->getPost('coa_id') ?: 0);
        $rawArea  = trim((string) ($this->request->getPost('area_sqm') ?? ''));

        return [
            'branch_id'      => $branchId > 0 ? $branchId : null,
            'coa_id'         => $coaId > 0 ? $coaId : null,
            'code'           => $code,
            'name'           => $name,
            'venue_type'     => $venueType,
            'floor_location' => trim((string) ($this->request->getPost('floor_location') ?? '')) ?: null,
            'area_sqm'       => ($rawArea !== '' && is_numeric($rawArea)) ? (float) $rawArea : null,
            'cap_theater'    => max(0, (int) ($this->request->getPost('cap_theater') ?? 0)),
            'cap_classroom'  => max(0, (int) ($this->request->getPost('cap_classroom') ?? 0)),
            'cap_roundtable' => max(0, (int) ($this->request->getPost('cap_roundtable') ?? 0)),
            'cap_ushape'     => max(0, (int) ($this->request->getPost('cap_ushape') ?? 0)),
            'cap_cocktail'   => max(0, (int) ($this->request->getPost('cap_cocktail') ?? 0)),
            'half_day_rate'    => $this->parseMoney($this->request->getPost('half_day_rate')),
            'full_day_rate'    => $this->parseMoney($this->request->getPost('full_day_rate')),
            'hourly_rate'      => $this->parseMoney($this->request->getPost('hourly_rate')),
            'is_taxable'       => $this->request->getPost('is_taxable') ? 1 : 0,
            'is_serviceable'   => $this->request->getPost('is_serviceable') ? 1 : 0,
            'is_tax_inclusive' => $this->request->getPost('is_tax_inclusive') ? 1 : 0,
            'facilities'       => trim((string) ($this->request->getPost('facilities') ?? '')) ?: null,
            'description'    => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'     => (int) ($this->request->getPost('sort_order') ?? ($existing['sort_order'] ?? 0)),
            'is_active'      => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) ($existing['is_active'] ?? 1),
        ];
    }

    // =========================================================================
    // 2. BANQUET & MEETING PACKAGES (setup/banquet-packages)
    // =========================================================================

    public function packages()
    {
        $type = $this->request->getGet('type');

        $coas = \Config\Database::connect()->table('pms_coa')
            ->where('is_active', 1)
            ->orderBy('code', 'ASC')
            ->get()->getResultArray();

        return view('setup/meeting_room/packages', array_merge($this->viewData, [
            'title'                => ld('App.banquet_packages'),
            'packages'             => $this->packageModel->getAllWithVenue($type ?: null),
            'active_type'          => $type ?: '',
            'venues'               => $this->venueModel->getActiveList(),
            'coas'                 => $coas,
            'global_tax_inclusive' => (new TaxServiceModel())->isGlobalTaxInclusive(),
        ]));
    }

    public function storePackage()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->packageModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildPackagePayload($code, $name);

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->packageModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->packageModel->insert($payload);
        }

        return redirect()->to('setup/banquet-packages')->with('success', ld('App.package_created'));
    }

    public function updatePackage($id)
    {
        $id       = (int) $id;
        $existing = $this->packageModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/banquet-packages')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->packageModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $this->packageModel->update($id, $this->buildPackagePayload($code, $name, $existing));

        return redirect()->to('setup/banquet-packages')->with('success', ld('App.package_updated'));
    }

    public function togglePackage($id)
    {
        $id   = (int) $id;
        $item = $this->packageModel->find($id);
        if (! $item) {
            return redirect()->to('setup/banquet-packages')->with('error', ld('App.no_data'));
        }

        $this->packageModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/banquet-packages')->with('success', ld('App.status_updated'));
    }

    public function deletePackage($id)
    {
        $id   = (int) $id;
        $item = $this->packageModel->find($id);
        if (! $item) {
            return redirect()->to('setup/banquet-packages')->with('error', ld('App.no_data'));
        }

        $this->packageModel->delete($id);

        return redirect()->to('setup/banquet-packages')->with('success', ld('App.package_deleted'));
    }

    private function buildPackagePayload(string $code, string $name, ?array $existing = null): array
    {
        $pkgType = (string) ($this->request->getPost('package_type') ?: 'full_day');
        if (! in_array($pkgType, ['half_day', 'full_day', 'fullboard', 'wedding', 'social_event', 'custom'], true)) {
            $pkgType = 'full_day';
        }

        $venueId = (int) ($this->request->getPost('venue_id') ?: 0);
        $coaId   = (int) ($this->request->getPost('coa_id') ?: 0);

        return [
            'code'           => $code,
            'name'           => $name,
            'package_type'   => $pkgType,
            'venue_id'       => $venueId > 0 ? $venueId : null,
            'coa_id'         => $coaId > 0 ? $coaId : null,
            'price_per_pax'    => $this->parseMoney($this->request->getPost('price_per_pax')),
            'flat_price'       => $this->parseMoney($this->request->getPost('flat_price')),
            'is_taxable'       => $this->request->getPost('is_taxable') ? 1 : 0,
            'is_serviceable'   => $this->request->getPost('is_serviceable') ? 1 : 0,
            'is_tax_inclusive' => $this->request->getPost('is_tax_inclusive') ? 1 : 0,
            'min_pax'          => max(1, (int) ($this->request->getPost('min_pax') ?? 10)),
            'duration_hours' => max(0.5, (float) ($this->request->getPost('duration_hours') ?? 4.0)),
            'inclusions'     => trim((string) ($this->request->getPost('inclusions') ?? '')) ?: null,
            'terms_notes'    => trim((string) ($this->request->getPost('terms_notes') ?? '')) ?: null,
            'sort_order'     => (int) ($this->request->getPost('sort_order') ?? ($existing['sort_order'] ?? 0)),
            'is_active'      => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) ($existing['is_active'] ?? 1),
        ];
    }

    private function parseMoney($value): float
    {
        $clean = preg_replace('/[^0-9.]/', '', str_replace(',', '', (string) ($value ?? '0')));
        return is_numeric($clean) ? (float) $clean : 0.00;
    }
}
