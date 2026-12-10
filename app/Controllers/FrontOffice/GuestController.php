<?php

namespace App\Controllers\FrontOffice;

use App\Controllers\BaseController;
use App\Models\GuestModel;
use App\Models\GuestTypeModel;

class GuestController extends BaseController
{
    protected GuestModel $guestModel;
    protected GuestTypeModel $guestTypeModel;

    public function __construct()
    {
        $this->guestModel     = new GuestModel();
        $this->guestTypeModel = new GuestTypeModel();
    }

    public function index()
    {
        $filters = [
            'q'             => $this->request->getGet('q'),
            'guest_type_id' => $this->request->getGet('guest_type_id'),
            'status'        => $this->request->getGet('status'),
        ];

        return view('front_office/guest/index', array_merge($this->viewData, [
            'title'       => ld('App.guest_directory'),
            'guests'      => $this->guestModel->getFilteredGuests($filters),
            'guest_types' => $this->guestTypeModel->getActiveList(),
            'filters'     => $filters,
        ]));
    }

    public function store()
    {
        $firstName = trim((string) $this->request->getPost('first_name'));
        $phone     = trim((string) $this->request->getPost('phone'));

        if ($firstName === '' || $phone === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_guest_required'));
        }

        $payload = $this->buildGuestPayload($firstName, $phone);
        $this->guestModel->insert($payload);

        return redirect()->to('front-office/guest')->with('success', ld('App.guest_created'));
    }

    public function update($id)
    {
        $id       = (int) $id;
        $existing = $this->guestModel->find($id);
        if (! $existing) {
            return redirect()->to('front-office/guest')->with('error', ld('App.no_data'));
        }

        $firstName = trim((string) $this->request->getPost('first_name'));
        $phone     = trim((string) $this->request->getPost('phone'));

        if ($firstName === '' || $phone === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_guest_required'));
        }

        $payload = $this->buildGuestPayload($firstName, $phone, $existing);
        $this->guestModel->update($id, $payload);

        return redirect()->to('front-office/guest')->with('success', ld('App.guest_updated'));
    }

    public function toggleBlacklist($id)
    {
        $id    = (int) $id;
        $guest = $this->guestModel->find($id);
        if (! $guest) {
            return redirect()->to('front-office/guest')->with('error', ld('App.no_data'));
        }

        $nowBlacklisted = empty($guest['is_blacklisted']) ? 1 : 0;
        $reason         = trim((string) ($this->request->getPost('blacklist_reason') ?? ''));

        $this->guestModel->update($id, [
            'is_blacklisted'   => $nowBlacklisted,
            'blacklist_reason' => $nowBlacklisted ? ($reason ?: ($guest['blacklist_reason'] ?? null)) : null,
            'blacklisted_at'   => $nowBlacklisted ? date('Y-m-d H:i:s') : null,
        ]);

        return redirect()->to('front-office/guest')->with(
            'success',
            $nowBlacklisted ? ld('App.guest_blacklisted') : ld('App.guest_unblacklisted')
        );
    }

    public function delete($id)
    {
        $id    = (int) $id;
        $guest = $this->guestModel->find($id);
        if (! $guest) {
            return redirect()->to('front-office/guest')->with('error', ld('App.no_data'));
        }

        $used = \Config\Database::connect()->table('pms_reservations')
            ->where('guest_id', $id)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($used > 0) {
            return redirect()->to('front-office/guest')->with('error', ld('App.err_guest_in_use'));
        }

        $this->guestModel->delete($id);

        return redirect()->to('front-office/guest')->with('success', ld('App.guest_deleted'));
    }

    /**
     * Quick AJAX registration used by Reservation Create modal.
     */
    public function storeAjax()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Invalid request']);
        }

        $firstName = trim((string) ($this->request->getPost('first_name') ?? ''));
        $phone     = trim((string) ($this->request->getPost('phone') ?? ''));

        if ($firstName === '' || $phone === '') {
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => ld('App.err_guest_required'),
            ]);
        }

        $data    = $this->buildGuestPayload($firstName, $phone);
        $guestId = $this->guestModel->insert($data, true);

        if ($guestId) {
            $data['id'] = $guestId;
            return $this->response->setJSON([
                'status'  => 'success',
                'message' => ld('App.guest_created'),
                'guest'   => $data,
            ]);
        }

        return $this->response->setJSON([
            'status'  => 'error',
            'message' => ld('App.save_error'),
        ]);
    }

    private function buildGuestPayload(string $firstName, string $phone, ?array $existing = null): array
    {
        $rawGender = strtoupper(trim((string) ($this->request->getPost('gender') ?? '')));
        $gender    = match ($rawGender) {
            'M', 'MALE'   => 'M',
            'F', 'FEMALE' => 'F',
            'O', 'OTHER'  => 'O',
            default       => null,
        };

        $guestTypeId   = (int) ($this->request->getPost('guest_type_id') ?: 0);
        $guestTypeName = trim((string) ($this->request->getPost('guest_type') ?? ''));
        if ($guestTypeId > 0) {
            $gt = $this->guestTypeModel->find($guestTypeId);
            if ($gt) {
                $guestTypeName = $gt['name'];
            } else {
                $guestTypeId = 0;
            }
        }
        if ($guestTypeName === '') {
            $guestTypeName = 'Regular Guest';
        }

        $isMember   = $this->request->getPost('is_member') ? 1 : 0;
        $memberCode = $isMember ? (trim((string) ($this->request->getPost('member_code') ?? '')) ?: null) : null;
        $memberLvl  = $isMember ? (trim((string) ($this->request->getPost('membership_level') ?? '')) ?: null) : null;

        $dob = trim((string) ($this->request->getPost('dob') ?? ''));

        return [
            'title'            => trim((string) ($this->request->getPost('title') ?? '')) ?: null,
            'first_name'       => $firstName,
            'last_name'        => trim((string) ($this->request->getPost('last_name') ?? '')) ?: null,
            'id_type'          => trim((string) ($this->request->getPost('id_type') ?? '')) ?: null,
            'id_number'        => trim((string) ($this->request->getPost('id_number') ?? '')) ?: null,
            'nationality'      => trim((string) ($this->request->getPost('nationality') ?? '')) ?: null,
            'gender'           => $gender,
            'dob'              => $dob !== '' ? $dob : null,
            'email'            => trim((string) ($this->request->getPost('email') ?? '')) ?: null,
            'phone'            => $phone,
            'address'          => trim((string) ($this->request->getPost('address') ?? '')) ?: null,
            'city'             => trim((string) ($this->request->getPost('city') ?? '')) ?: null,
            'country'          => trim((string) ($this->request->getPost('country') ?? '')) ?: null,
            'company_name'     => trim((string) ($this->request->getPost('company_name') ?? '')) ?: null,
            'guest_type_id'    => $guestTypeId > 0 ? $guestTypeId : null,
            'guest_type'       => $guestTypeName,
            'is_member'        => $isMember,
            'member_code'      => $memberCode,
            'membership_level' => $memberLvl,
            'notes'            => trim((string) ($this->request->getPost('notes') ?? '')) ?: null,
        ];
    }

    /**
     * Lightweight AJAX guest search for autocomplete inputs (scales to thousands of guests).
     */
    public function searchAjax()
    {
        $q                  = trim((string) $this->request->getGet('q'));
        $excludeBlacklisted = (int) $this->request->getGet('exclude_blacklisted') === 1;

        $db = \Config\Database::connect();
        $qb = $db->table('pms_guests g')
            ->select('g.id, g.title, g.first_name, g.last_name, g.phone, g.email, g.id_number, g.company_name, g.guest_type, g.is_member, g.membership_level, g.is_blacklisted, g.blacklist_reason')
            ->where('g.deleted_at', null);

        if ($excludeBlacklisted) {
            $qb->where('g.is_blacklisted', 0);
        }

        if ($q !== '') {
            $escaped = $db->escapeLikeString($q);
            $qb->groupStart()
                ->like('g.first_name', $q)
                ->orLike('g.last_name', $q)
                ->orWhere("CONCAT(COALESCE(g.first_name,''), ' ', COALESCE(g.last_name,'')) LIKE '%" . $escaped . "%'", null, false)
                ->orLike('g.phone', $q)
                ->orLike('g.email', $q)
                ->orLike('g.id_number', $q)
                ->orLike('g.member_code', $q)
                ->orLike('g.company_name', $q)
            ->groupEnd();
            $qb->orderBy('g.first_name', 'ASC')->limit(15);
        } else {
            $qb->orderBy('g.id', 'DESC')->limit(10);
        }

        $rows = $qb->get()->getResultArray();
        $out  = [];
        foreach ($rows as $r) {
            $fullName  = trim(($r['title'] ? $r['title'] . '. ' : '') . ($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
            $guestType = (string) ($r['guest_type'] ?? '');
            $isVip     = stripos($guestType, 'vip') !== false ? 1 : 0;
            $out[]     = [
                'id'               => (int) $r['id'],
                'full_name'        => $fullName,
                'phone'            => (string) ($r['phone'] ?? ''),
                'email'            => (string) ($r['email'] ?? ''),
                'id_number'        => (string) ($r['id_number'] ?? ''),
                'company_name'     => (string) ($r['company_name'] ?? ''),
                'guest_type'       => $guestType,
                'is_vip'           => $isVip,
                'is_blacklisted'   => (int) ($r['is_blacklisted'] ?? 0),
                'blacklist_reason' => (string) ($r['blacklist_reason'] ?? ''),
            ];
        }

        return $this->response->setJSON([
            'status' => 'success',
            'guests' => $out,
        ]);
    }
}
