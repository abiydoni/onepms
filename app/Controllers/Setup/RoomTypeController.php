<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\BedTypeModel;
use App\Models\RoomFeatureModel;
use App\Models\RoomTypeModel;

class RoomTypeController extends BaseController
{
    protected RoomTypeModel $roomTypeModel;
    protected BedTypeModel $bedTypeModel;
    protected RoomFeatureModel $featureModel;

    public function __construct()
    {
        $this->roomTypeModel = new RoomTypeModel();
        $this->bedTypeModel  = new BedTypeModel();
        $this->featureModel  = new RoomFeatureModel();
    }

    // =========================================================================
    // 1. ROOM TYPES (setup/type-list & setup/room/types)
    // =========================================================================

    public function index()
    {
        $roomTypes = $this->roomTypeModel->getAllWithDetails();
        $bedTypes  = $this->bedTypeModel->getActiveList();
        $features  = $this->featureModel->getActiveList();

        return view('setup/room_type/index', array_merge($this->viewData, [
            'title'      => ld('App.room_type_list'),
            'room_types' => $roomTypes,
            'bed_types'  => $bedTypes,
            'features'   => $features,
        ]));
    }

    public function store()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->roomTypeModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildRoomTypePayload($code, $name);

        if ($exists && ! empty($exists['deleted_at'])) {
            // Reactivate soft-deleted record with same code
            $payload['deleted_at'] = null;
            $this->roomTypeModel->withDeleted()->update((int) $exists['id'], $payload);
            $newId = (int) $exists['id'];
        } else {
            $newId = (int) $this->roomTypeModel->insert($payload, true);
        }

        if ($newId > 0) {
            $featureIds = (array) ($this->request->getPost('feature_ids') ?? []);
            $this->roomTypeModel->syncFeatures($newId, $featureIds);

            return redirect()->to($this->resolveRoomTypeRedirect())->with('success', ld('App.room_type_created'));
        }

        return redirect()->back()->withInput()->with('error', ld('App.save_error'));
    }

    public function update($id)
    {
        $id       = (int) $id;
        $existing = $this->roomTypeModel->find($id);
        if (! $existing) {
            return redirect()->to($this->resolveRoomTypeRedirect())->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->roomTypeModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = $this->buildRoomTypePayload($code, $name, $existing);
        $this->roomTypeModel->update($id, $payload);

        $featureIds = (array) ($this->request->getPost('feature_ids') ?? []);
        $this->roomTypeModel->syncFeatures($id, $featureIds);

        return redirect()->to($this->resolveRoomTypeRedirect())->with('success', ld('App.room_type_updated'));
    }

    public function toggle($id)
    {
        $id   = (int) $id;
        $item = $this->roomTypeModel->find($id);
        if (! $item) {
            return redirect()->to($this->resolveRoomTypeRedirect())->with('error', ld('App.no_data'));
        }

        $newStatus = empty($item['is_active']) ? 1 : 0;
        $this->roomTypeModel->update($id, ['is_active' => $newStatus]);

        return redirect()->to($this->resolveRoomTypeRedirect())->with('success', ld('App.status_updated'));
    }

    public function delete($id)
    {
        $id   = (int) $id;
        $item = $this->roomTypeModel->find($id);
        if (! $item) {
            return redirect()->to($this->resolveRoomTypeRedirect())->with('error', ld('App.no_data'));
        }

        $db = \Config\Database::connect();
        $usedRooms = $db->table('pms_rooms')
            ->where('room_type_id', $id)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($usedRooms > 0) {
            return redirect()->to($this->resolveRoomTypeRedirect())->with('error', ld('App.err_room_type_in_use'));
        }

        $usedRes = $db->table('pms_reservation_rooms')
            ->where('room_type_id', $id)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($usedRes > 0) {
            return redirect()->to($this->resolveRoomTypeRedirect())->with('error', ld('App.err_room_type_in_use'));
        }

        $this->roomTypeModel->delete($id);

        return redirect()->to($this->resolveRoomTypeRedirect())->with('success', ld('App.room_type_deleted'));
    }

    private function buildRoomTypePayload(string $code, string $name, ?array $existing = null): array
    {
        $bedTypeId   = (int) ($this->request->getPost('bed_type_id') ?: 0);
        $bedTypeName = null;
        if ($bedTypeId > 0) {
            $bed = $this->bedTypeModel->find($bedTypeId);
            if ($bed) {
                $bedTypeName = $bed['name'];
            } else {
                $bedTypeId = 0;
            }
        }

        $extraAllowed = $this->request->getPost('extra_bed_allowed') ? 1 : 0;
        $maxExtra     = $extraAllowed ? max(1, (int) ($this->request->getPost('max_extra_beds') ?? 1)) : 0;
        $rawSqm       = trim((string) ($this->request->getPost('room_size_sqm') ?? ''));

        $payload = [
            'code'              => $code,
            'name'              => $name,
            'description'       => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'capacity_adults'   => max(1, (int) ($this->request->getPost('capacity_adults') ?? 2)),
            'capacity_children' => max(0, (int) ($this->request->getPost('capacity_children') ?? 0)),
            'bed_type_id'       => $bedTypeId > 0 ? $bedTypeId : null,
            'bed_type'          => $bedTypeName,
            'room_size_sqm'     => ($rawSqm !== '' && is_numeric($rawSqm)) ? (float) $rawSqm : null,
            'extra_bed_allowed' => $extraAllowed,
            'max_extra_beds'    => $maxExtra,
            'sort_order'        => (int) ($this->request->getPost('sort_order') ?? ($existing['sort_order'] ?? 0)),
            'is_active'         => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) ($existing['is_active'] ?? 1),
        ];

        if ($existing === null) {
            $payload['base_price'] = 0.00;
        }

        return $payload;
    }

    private function resolveRoomTypeRedirect(): string
    {
        $ref = (string) ($this->request->getHeaderLine('Referer') ?: '');
        if (str_contains($ref, 'setup/room/types')) {
            return 'setup/room/types';
        }
        return 'setup/type-list';
    }

    // =========================================================================
    // 2. BED TYPES (setup/bed-type)
    // =========================================================================

    public function bedTypes()
    {
        return view('setup/room_type/bed_types', array_merge($this->viewData, [
            'title'     => ld('App.bed_type_master'),
            'bed_types' => $this->bedTypeModel->getAllWithUsage(),
        ]));
    }

    public function storeBedType()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->bedTypeModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = [
            'code'        => $code,
            'name'        => $name,
            'size_label'  => trim((string) ($this->request->getPost('size_label') ?? '')) ?: null,
            'max_guests'  => max(1, (int) ($this->request->getPost('max_guests') ?? 2)),
            'description' => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'   => $this->request->getPost('is_active') !== null ? (int) ((bool) $this->request->getPost('is_active')) : 1,
        ];

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->bedTypeModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->bedTypeModel->insert($payload);
        }

        return redirect()->to('setup/bed-type')->with('success', ld('App.bed_type_created'));
    }

    public function updateBedType($id)
    {
        $id       = (int) $id;
        $existing = $this->bedTypeModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/bed-type')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->bedTypeModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $this->bedTypeModel->update($id, [
            'code'        => $code,
            'name'        => $name,
            'size_label'  => trim((string) ($this->request->getPost('size_label') ?? '')) ?: null,
            'max_guests'  => max(1, (int) ($this->request->getPost('max_guests') ?? 2)),
            'description' => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?? $existing['sort_order']),
            'is_active'   => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) $existing['is_active'],
        ]);

        // Keep denormalized bed_type text in pms_room_types synced
        \Config\Database::connect()->table('pms_room_types')
            ->where('bed_type_id', $id)
            ->update(['bed_type' => $name]);

        return redirect()->to('setup/bed-type')->with('success', ld('App.bed_type_updated'));
    }

    public function toggleBedType($id)
    {
        $id   = (int) $id;
        $item = $this->bedTypeModel->find($id);
        if (! $item) {
            return redirect()->to('setup/bed-type')->with('error', ld('App.no_data'));
        }

        $this->bedTypeModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/bed-type')->with('success', ld('App.status_updated'));
    }

    public function deleteBedType($id)
    {
        $id   = (int) $id;
        $item = $this->bedTypeModel->find($id);
        if (! $item) {
            return redirect()->to('setup/bed-type')->with('error', ld('App.no_data'));
        }

        $used = \Config\Database::connect()->table('pms_room_types')
            ->where('bed_type_id', $id)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($used > 0) {
            return redirect()->to('setup/bed-type')->with('error', ld('App.err_bed_type_in_use'));
        }

        $this->bedTypeModel->delete($id);

        return redirect()->to('setup/bed-type')->with('success', ld('App.bed_type_deleted'));
    }

    // =========================================================================
    // 3. ROOM FEATURES (setup/features)
    // =========================================================================

    public function features()
    {
        $cat = $this->request->getGet('category');

        return view('setup/room_type/features', array_merge($this->viewData, [
            'title'           => ld('App.room_features_master'),
            'features'        => $this->featureModel->getAllWithUsage($cat ?: null),
            'active_category' => $cat ?: '',
        ]));
    }

    public function storeFeature()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->featureModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $category = (string) ($this->request->getPost('category') ?: 'amenity');
        if (! in_array($category, ['amenity', 'facility', 'view', 'policy'], true)) {
            $category = 'amenity';
        }

        $icon = trim((string) ($this->request->getPost('icon') ?: 'cil-check-circle'));

        $payload = [
            'code'        => $code,
            'name'        => $name,
            'category'    => $category,
            'icon'        => $icon,
            'description' => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'   => $this->request->getPost('is_active') !== null ? (int) ((bool) $this->request->getPost('is_active')) : 1,
        ];

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->featureModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->featureModel->insert($payload);
        }

        return redirect()->to('setup/features')->with('success', ld('App.feature_created'));
    }

    public function updateFeature($id)
    {
        $id       = (int) $id;
        $existing = $this->featureModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/features')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->featureModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $category = (string) ($this->request->getPost('category') ?: $existing['category']);
        if (! in_array($category, ['amenity', 'facility', 'view', 'policy'], true)) {
            $category = 'amenity';
        }

        $this->featureModel->update($id, [
            'code'        => $code,
            'name'        => $name,
            'category'    => $category,
            'icon'        => trim((string) ($this->request->getPost('icon') ?: 'cil-check-circle')),
            'description' => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'  => (int) ($this->request->getPost('sort_order') ?? $existing['sort_order']),
            'is_active'   => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) $existing['is_active'],
        ]);

        return redirect()->to('setup/features')->with('success', ld('App.feature_updated'));
    }

    public function toggleFeature($id)
    {
        $id   = (int) $id;
        $item = $this->featureModel->find($id);
        if (! $item) {
            return redirect()->to('setup/features')->with('error', ld('App.no_data'));
        }

        $this->featureModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/features')->with('success', ld('App.status_updated'));
    }

    public function deleteFeature($id)
    {
        $id   = (int) $id;
        $item = $this->featureModel->find($id);
        if (! $item) {
            return redirect()->to('setup/features')->with('error', ld('App.no_data'));
        }

        // Clean pivot links before soft-deleting feature
        \Config\Database::connect()->table('pms_room_type_features')
            ->where('feature_id', $id)
            ->delete();

        $this->featureModel->delete($id);

        return redirect()->to('setup/features')->with('success', ld('App.feature_deleted'));
    }
}
