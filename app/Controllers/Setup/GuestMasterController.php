<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\GuestModel;
use App\Models\GuestTypeModel;

class GuestMasterController extends BaseController
{
    protected GuestTypeModel $guestTypeModel;
    protected GuestModel $guestModel;

    public function __construct()
    {
        $this->guestTypeModel = new GuestTypeModel();
        $this->guestModel     = new GuestModel();
    }

    // =========================================================================
    // 1. GUEST TYPES & VIP LEVELS (setup/guest-types)
    // =========================================================================

    public function guestTypes()
    {
        return view('setup/guest/types', array_merge($this->viewData, [
            'title'       => ld('App.guest_type_vip'),
            'guest_types' => $this->guestTypeModel->getAllWithUsage(),
        ]));
    }

    public function storeGuestType()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->guestTypeModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = [
            'code'             => substr($code, 0, 30),
            'name'             => $name,
            'vip_level'        => max(0, min(5, (int) ($this->request->getPost('vip_level') ?? 0))),
            'discount_percent' => max(0, min(100, (float) ($this->request->getPost('discount_percent') ?? 0))),
            'badge_color'      => trim((string) ($this->request->getPost('badge_color') ?: 'slate')),
            'amenities_note'   => trim((string) ($this->request->getPost('amenities_note') ?? '')) ?: null,
            'description'      => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'       => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'        => $this->request->getPost('is_active') !== null ? (int) ((bool) $this->request->getPost('is_active')) : 1,
        ];

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->guestTypeModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->guestTypeModel->insert($payload);
        }

        return redirect()->to('setup/guest-types')->with('success', ld('App.guest_type_created'));
    }

    public function updateGuestType($id)
    {
        $id       = (int) $id;
        $existing = $this->guestTypeModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/guest-types')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->guestTypeModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $this->guestTypeModel->update($id, [
            'code'             => substr($code, 0, 30),
            'name'             => $name,
            'vip_level'        => max(0, min(5, (int) ($this->request->getPost('vip_level') ?? 0))),
            'discount_percent' => max(0, min(100, (float) ($this->request->getPost('discount_percent') ?? 0))),
            'badge_color'      => trim((string) ($this->request->getPost('badge_color') ?: 'slate')),
            'amenities_note'   => trim((string) ($this->request->getPost('amenities_note') ?? '')) ?: null,
            'description'      => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'       => (int) ($this->request->getPost('sort_order') ?? $existing['sort_order']),
            'is_active'        => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) $existing['is_active'],
        ]);

        // Keep denormalized guest_type label in pms_guests synced
        \Config\Database::connect()->table('pms_guests')
            ->where('guest_type_id', $id)
            ->update(['guest_type' => $name]);

        return redirect()->to('setup/guest-types')->with('success', ld('App.guest_type_updated'));
    }

    public function toggleGuestType($id)
    {
        $id   = (int) $id;
        $item = $this->guestTypeModel->find($id);
        if (! $item) {
            return redirect()->to('setup/guest-types')->with('error', ld('App.no_data'));
        }

        $this->guestTypeModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/guest-types')->with('success', ld('App.status_updated'));
    }

    public function deleteGuestType($id)
    {
        $id   = (int) $id;
        $item = $this->guestTypeModel->find($id);
        if (! $item) {
            return redirect()->to('setup/guest-types')->with('error', ld('App.no_data'));
        }

        $used = \Config\Database::connect()->table('pms_guests')
            ->where('guest_type_id', $id)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($used > 0) {
            return redirect()->to('setup/guest-types')->with('error', ld('App.err_guest_type_in_use'));
        }

        $this->guestTypeModel->delete($id);

        return redirect()->to('setup/guest-types')->with('success', ld('App.guest_type_deleted'));
    }

    // =========================================================================
    // 2. BLACKLISTED GUESTS (setup/guest-blacklist)
    // =========================================================================

    public function blacklist()
    {
        $q = $this->request->getGet('q');

        $candidates = $this->guestModel
            ->where('is_blacklisted', 0)
            ->orderBy('first_name', 'ASC')
            ->findAll();

        return view('setup/guest/blacklist', array_merge($this->viewData, [
            'title'       => ld('App.blacklist_guests'),
            'blacklisted' => $this->guestModel->getBlacklistedGuests($q ?: null),
            'candidates'  => $candidates,
            'search'      => $q ?? '',
        ]));
    }

    public function addToBlacklist()
    {
        $guestId = (int) $this->request->getPost('guest_id');
        $reason  = trim((string) ($this->request->getPost('blacklist_reason') ?? ''));

        if ($guestId <= 0) {
            return redirect()->to('setup/guest-blacklist')->with('error', ld('App.no_data'));
        }

        $guest = $this->guestModel->find($guestId);
        if (! $guest) {
            return redirect()->to('setup/guest-blacklist')->with('error', ld('App.no_data'));
        }

        $this->guestModel->update($guestId, [
            'is_blacklisted'   => 1,
            'blacklist_reason' => $reason ?: null,
            'blacklisted_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('setup/guest-blacklist')->with('success', ld('App.guest_blacklisted'));
    }

    public function removeFromBlacklist($id)
    {
        $id    = (int) $id;
        $guest = $this->guestModel->find($id);
        if (! $guest) {
            return redirect()->to('setup/guest-blacklist')->with('error', ld('App.no_data'));
        }

        $this->guestModel->update($id, [
            'is_blacklisted'   => 0,
            'blacklist_reason' => null,
            'blacklisted_at'   => null,
        ]);

        return redirect()->to('setup/guest-blacklist')->with('success', ld('App.guest_unblacklisted'));
    }
}
