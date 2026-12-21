<?php

namespace App\Controllers\Engineering;

use App\Controllers\BaseController;
use App\Models\DepartmentModel;
use App\Models\EngAssetModel;
use App\Models\EngSparepartModel;
use App\Models\EngSparepartMovementModel;
use App\Models\EngWorkOrderModel;
use App\Models\RoomModel;
use App\Models\VenueModel;

class AssetController extends BaseController
{
    protected EngAssetModel $assetModel;
    protected EngSparepartModel $partModel;

    public function __construct()
    {
        $this->assetModel = new EngAssetModel();
        $this->partModel  = new EngSparepartModel();
    }

    /** GET /engineering/asset-register */
    public function register()
    {
        $db       = \Config\Database::connect();
        $q        = trim((string) $this->request->getGet('q'));
        $category = trim((string) $this->request->getGet('category'));

        $builder = $db->table('pms_eng_assets a')
            ->select('a.*, r.room_number, v.name AS venue_name, d.name AS dept_name,
                (SELECT COUNT(*) FROM pms_eng_work_orders wo WHERE wo.asset_id = a.id AND wo.deleted_at IS NULL AND wo.status IN ("OPEN","IN_PROGRESS","WAITING_PART")) AS open_wo_count')
            ->join('pms_rooms r', 'r.id = a.room_id', 'left')
            ->join('pms_venues v', 'v.id = a.venue_id', 'left')
            ->join('pms_departments d', 'd.id = a.department_id', 'left')
            ->where('a.deleted_at', null);

        if ($q !== '') {
            $builder->groupStart()
                ->like('a.asset_code', $q)
                ->orLike('a.name', $q)
                ->orLike('a.brand', $q)
                ->orLike('a.serial_no', $q)
                ->groupEnd();
        }
        if ($category !== '') {
            $builder->where('a.category', $category);
        }

        $assets      = $builder->orderBy('a.id', 'DESC')->get()->getResultArray();
        $rooms       = (new RoomModel())->where('is_active', 1)->orderBy('room_number', 'ASC')->findAll();
        $venues      = (new VenueModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $departments = (new DepartmentModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();

        return view('engineering/assets/register', array_merge($this->viewData, [
            'title'       => pms_t('Daftar Aset & Peralatan', 'Asset & Equipment Register'),
            'assets'      => $assets,
            'rooms'       => $rooms,
            'venues'      => $venues,
            'departments' => $departments,
            'filters'     => ['q' => $q, 'category' => $category],
        ]));
    }

    /** POST /engineering/asset-register/store */
    public function storeAsset()
    {
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', pms_t('Nama aset wajib diisi.', 'Asset name is required.'));
        }

        $roomId  = trim((string) $this->request->getPost('room_id'));
        $venueId = trim((string) $this->request->getPost('venue_id'));
        $deptId  = trim((string) $this->request->getPost('department_id'));

        $this->assetModel->insert([
            'asset_code'       => strtoupper(trim((string) $this->request->getPost('asset_code'))) ?: $this->assetModel->generateCode(),
            'name'             => $name,
            'category'         => (string) ($this->request->getPost('category') ?: 'HVAC'),
            'brand'            => trim((string) $this->request->getPost('brand')) ?: null,
            'model_no'         => trim((string) $this->request->getPost('model_no')) ?: null,
            'serial_no'        => trim((string) $this->request->getPost('serial_no')) ?: null,
            'location_type'    => (string) ($this->request->getPost('location_type') ?: 'PUBLIC_AREA'),
            'room_id'          => $roomId !== '' ? (int) $roomId : null,
            'venue_id'         => $venueId !== '' ? (int) $venueId : null,
            'location_detail'  => trim((string) $this->request->getPost('location_detail')) ?: null,
            'department_id'    => $deptId !== '' ? (int) $deptId : null,
            'purchase_date'    => trim((string) $this->request->getPost('purchase_date')) ?: null,
            'purchase_cost'    => max(0, (float) $this->request->getPost('purchase_cost')),
            'vendor_name'      => trim((string) $this->request->getPost('vendor_name')) ?: null,
            'vendor_phone'     => trim((string) $this->request->getPost('vendor_phone')) ?: null,
            'warranty_expiry'  => trim((string) $this->request->getPost('warranty_expiry')) ?: null,
            'condition_status' => (string) ($this->request->getPost('condition_status') ?: 'GOOD'),
            'notes'            => trim((string) $this->request->getPost('notes')) ?: null,
        ]);

        return redirect()->to('engineering/asset-register')->with('success', pms_t("Aset '{$name}' berhasil didaftarkan.", "Asset '{$name}' has been registered."));
    }

    /** POST /engineering/asset-register/delete/(:num) */
    public function deleteAsset(int $id)
    {
        $this->assetModel->delete($id);
        return redirect()->to('engineering/asset-register')->with('success', pms_t('Aset dihapus.', 'Asset deleted.'));
    }

    /** GET /engineering/sparepart-stock */
    public function spareparts()
    {
        $db    = \Config\Database::connect();
        $parts = $this->partModel->orderBy('name', 'ASC')->findAll();

        $movements = $db->table('pms_eng_sparepart_movements m')
            ->select('m.*, p.part_code, p.name AS part_name, p.unit, wo.wo_no')
            ->join('pms_eng_spareparts p', 'p.id = m.sparepart_id', 'left')
            ->join('pms_eng_work_orders wo', 'wo.id = m.wo_id', 'left')
            ->orderBy('m.id', 'DESC')
            ->limit(30)
            ->get()->getResultArray();

        $openWos = (new EngWorkOrderModel())
            ->whereIn('status', ['OPEN', 'IN_PROGRESS', 'WAITING_PART'])
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('engineering/assets/spareparts', array_merge($this->viewData, [
            'title'     => pms_t('Stok Sparepart Engineering', 'Engineering Sparepart Stock'),
            'parts'     => $parts,
            'movements' => $movements,
            'openWos'   => $openWos,
        ]));
    }

    /** POST /engineering/sparepart-stock/store */
    public function storeSparepart()
    {
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', pms_t('Nama sparepart wajib diisi.', 'Sparepart name is required.'));
        }

        $this->partModel->insert([
            'part_code'     => strtoupper(trim((string) $this->request->getPost('part_code'))) ?: $this->partModel->generateCode(),
            'name'          => $name,
            'category'      => trim((string) $this->request->getPost('category')) ?: 'General',
            'unit'          => trim((string) $this->request->getPost('unit')) ?: 'pcs',
            'current_stock' => max(0, (float) $this->request->getPost('current_stock')),
            'min_stock'     => max(0, (float) ($this->request->getPost('min_stock') ?? 5)),
            'unit_cost'     => max(0, (float) $this->request->getPost('unit_cost')),
            'location_rack' => trim((string) $this->request->getPost('location_rack')) ?: null,
            'supplier_name' => trim((string) $this->request->getPost('supplier_name')) ?: null,
            'is_active'     => 1,
        ]);

        return redirect()->to('engineering/sparepart-stock')->with('success', pms_t("Sparepart '{$name}' berhasil ditambahkan.", "Sparepart '{$name}' has been added."));
    }

    /** POST /engineering/sparepart-stock/update/(:num) — Mutasi Stok IN / OUT (terhubung ke Work Order!) */
    public function stockMovement(int $id)
    {
        $part = $this->partModel->find($id);
        if (! $part) {
            return redirect()->to('engineering/sparepart-stock')->with('error', pms_t('Sparepart tidak ditemukan.', 'Sparepart not found.'));
        }

        $type  = strtoupper((string) ($this->request->getPost('movement_type') ?: 'OUT'));
        $qty   = max(0.01, (float) $this->request->getPost('qty'));
        $woId  = trim((string) $this->request->getPost('wo_id'));
        $notes = trim((string) $this->request->getPost('notes')) ?: null;

        $curr = (float) $part['current_stock'];
        if ($type === 'IN') {
            $next = $curr + $qty;
        } elseif ($type === 'OUT') {
            $next = max(0, $curr - $qty);
        } else {
            $next = $qty;
        }

        $this->partModel->update($id, ['current_stock' => $next]);

        (new EngSparepartMovementModel())->insert([
            'sparepart_id'  => $id,
            'movement_type' => in_array($type, ['IN', 'OUT', 'ADJUST'], true) ? $type : 'OUT',
            'qty'           => $qty,
            'unit_cost'     => (float) $part['unit_cost'],
            'wo_id'         => $woId !== '' ? (int) $woId : null,
            'reference_no'  => trim((string) $this->request->getPost('reference_no')) ?: null,
            'notes'         => $notes,
        ]);

        // Auto-add sparepart cost to linked Work Order actual_cost on OUT
        if ($type === 'OUT' && $woId !== '') {
            $woModel = new EngWorkOrderModel();
            $wo      = $woModel->find((int) $woId);
            if ($wo) {
                $added = round($qty * (float) $part['unit_cost'], 2);
                $woModel->update((int) $woId, ['actual_cost' => (float) $wo['actual_cost'] + $added]);
            }
        }

        return redirect()->to('engineering/sparepart-stock')->with('success', pms_t(
            "Stok '{$part['name']}' diperbarui ({$type} {$qty} {$part['unit']}).",
            "Stock for '{$part['name']}' updated ({$type} {$qty} {$part['unit']})."
        ));
    }

    /** GET /engineering/asset-warranty */
    public function warranty()
    {
        $db     = \Config\Database::connect();
        $today  = $this->getBusinessDate();
        $filter = trim((string) $this->request->getGet('filter'));

        $assets = $db->table('pms_eng_assets a')
            ->select('a.*, r.room_number, v.name AS venue_name')
            ->join('pms_rooms r', 'r.id = a.room_id', 'left')
            ->join('pms_venues v', 'v.id = a.venue_id', 'left')
            ->where('a.deleted_at', null)
            ->orderBy('a.warranty_expiry', 'ASC')
            ->get()->getResultArray();

        $soonLimit = date('Y-m-d', strtotime($today . ' +60 days'));
        $kpi       = ['active' => 0, 'expiring' => 0, 'expired' => 0, 'needs_repair' => 0];
        $filtered  = [];

        foreach ($assets as $a) {
            $exp   = $a['warranty_expiry'];
            $wStat = 'NO_WARRANTY';
            if ($exp) {
                if ($exp < $today) {
                    $wStat = 'EXPIRED';
                    $kpi['expired']++;
                } elseif ($exp <= $soonLimit) {
                    $wStat = 'EXPIRING';
                    $kpi['expiring']++;
                } else {
                    $wStat = 'ACTIVE';
                    $kpi['active']++;
                }
            }
            if (in_array($a['condition_status'], ['NEEDS_REPAIR', 'UNDER_MAINTENANCE'], true)) {
                $kpi['needs_repair']++;
            }
            $a['warranty_state'] = $wStat;

            if ($filter === '' || ($filter === 'repair' && in_array($a['condition_status'], ['NEEDS_REPAIR', 'UNDER_MAINTENANCE'], true)) || strtoupper($filter) === $wStat) {
                $filtered[] = $a;
            }
        }

        return view('engineering/assets/warranty', array_merge($this->viewData, [
            'title'  => pms_t('Kondisi & Garansi Aset', 'Asset Condition & Warranty'),
            'assets' => $filtered,
            'kpi'    => $kpi,
            'filter' => $filter,
            'today'  => $today,
        ]));
    }

    /** POST /engineering/asset-warranty/update/(:num) */
    public function updateCondition(int $id)
    {
        $cond = (string) ($this->request->getPost('condition_status') ?: 'GOOD');
        $exp  = trim((string) $this->request->getPost('warranty_expiry'));
        $data = ['condition_status' => $cond];
        if ($exp !== '') {
            $data['warranty_expiry'] = $exp;
        }
        $this->assetModel->update($id, $data);
        return redirect()->to('engineering/asset-warranty')->with('success', pms_t('Kondisi & garansi aset diperbarui.', 'Asset condition & warranty updated.'));
    }
}
