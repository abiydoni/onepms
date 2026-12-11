<?php

namespace App\Controllers\FrontOffice;

use App\Controllers\BaseController;
use App\Models\FolioModel;
use App\Models\ReservationModel;
use App\Models\ReservationRoomModel;
use App\Models\RoomModel;
use App\Models\RoomStatusModel;

class GroupCiController extends BaseController
{
    protected ReservationModel $reservationModel;
    protected ReservationRoomModel $resRoomModel;

    public function __construct()
    {
        $this->reservationModel = new ReservationModel();
        $this->resRoomModel     = new ReservationRoomModel();
    }

    public function arrival()
    {
        return $this->renderHub('arrival');
    }

    public function roomingList()
    {
        return $this->renderHub('rooming');
    }

    public function groupCheckIn()
    {
        return $this->renderHub('checkin');
    }

    public function groupCheckOut()
    {
        return $this->renderHub('checkout');
    }

    private function renderHub(string $tab)
    {
        $db     = \Config\Database::connect();
        $search = trim((string) $this->request->getGet('q'));
        $scope  = (string) ($this->request->getGet('scope') ?: 'all');
        $today  = date('Y-m-d');

        $counts = [
            'arrival'  => $db->table('pms_reservations')->where('deleted_at', null)->where('is_group', 1)->where('status', 'Reserved')->countAllResults(),
            'inhouse'  => $db->table('pms_reservations')->where('deleted_at', null)->where('is_group', 1)->where('status', 'Checked-In')->countAllResults(),
            'out'      => $db->table('pms_reservations')->where('deleted_at', null)->where('is_group', 1)->where('status', 'Checked-Out')->countAllResults(),
            'all_grp'  => $db->table('pms_reservations')->where('deleted_at', null)->whereIn('status', ['Reserved', 'Checked-In'])->where('is_group', 1)->countAllResults(),
        ];

        $groups         = [];
        $selectedGroup  = null;
        $roomingRows    = [];
        $availVrByType  = [];
        $groupList      = [];

        if ($tab === 'rooming') {
            // Dropdown of all active Group Bookings (Reserved or Checked-In)
            $groupList = $db->table('pms_reservations r')
                ->select('r.id, r.booking_code, r.group_name, r.company_name, r.status, r.check_in_date, r.check_out_date, g.first_name, g.last_name,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr0 WHERE rr0.reservation_id = r.id AND rr0.deleted_at IS NULL) AS room_count,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr1 WHERE rr1.reservation_id = r.id AND rr1.deleted_at IS NULL AND rr1.room_id IS NOT NULL) AS assigned_count')
                ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                ->where('r.deleted_at', null)
                ->where('r.is_group', 1)
                ->whereIn('r.status', ['Reserved', 'Checked-In'])
                ->orderBy('r.check_in_date', 'ASC')
                ->orderBy('r.id', 'DESC')
                ->get()
                ->getResultArray();

            $selectedId = (int) ($this->request->getGet('reservation_id') ?: ($groupList[0]['id'] ?? 0));
            if ($selectedId > 0) {
                $selectedGroup = $this->reservationModel->find($selectedId);
                if ($selectedGroup && (int) ($selectedGroup['is_group'] ?? 0) === 1) {
                    $roomingRows   = $this->resRoomModel->getRoomsForReservation($selectedId);
                    $availVrByType = $this->getVrRoomsGroupedByType($selectedId);
                } else {
                    $selectedGroup = null;
                }
            }
        } else {
            $qb = $db->table('pms_reservations r')
                ->select('r.*, g.first_name, g.last_name, g.phone AS guest_phone,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr0 WHERE rr0.reservation_id = r.id AND rr0.deleted_at IS NULL) AS room_count,
                    (SELECT COUNT(*) FROM pms_reservation_rooms rr1 WHERE rr1.reservation_id = r.id AND rr1.deleted_at IS NULL AND rr1.room_id IS NOT NULL) AS assigned_count,
                    (SELECT GROUP_CONCAT(DISTINCT rm.room_number ORDER BY rm.room_number SEPARATOR ", ")
                        FROM pms_reservation_rooms rr2
                        JOIN pms_rooms rm ON rm.id = rr2.room_id
                        WHERE rr2.reservation_id = r.id AND rr2.deleted_at IS NULL) AS room_numbers,
                    (SELECT GROUP_CONCAT(DISTINCT rt.code ORDER BY rt.code SEPARATOR ", ")
                        FROM pms_reservation_rooms rr3
                        JOIN pms_room_types rt ON rt.id = rr3.room_type_id
                        WHERE rr3.reservation_id = r.id AND rr3.deleted_at IS NULL) AS room_type_codes')
                ->join('pms_guests g', 'g.id = r.guest_id', 'left')
                ->where('r.deleted_at', null)
                ->where('r.is_group', 1);

            if ($tab === 'arrival' || $tab === 'checkin') {
                $qb->where('r.status', 'Reserved');
                if ($scope === 'today') {
                    $qb->where('r.check_in_date', $today);
                } elseif ($scope === 'upcoming') {
                    $qb->where('r.check_in_date >', $today);
                }
            } elseif ($tab === 'checkout') {
                if ($scope === 'out') {
                    $qb->where('r.status', 'Checked-Out');
                } else {
                    $qb->where('r.status', 'Checked-In');
                }
            }

            if ($search !== '') {
                $qb->groupStart()
                    ->like('r.booking_code', $search)
                    ->orLike('r.group_name', $search)
                    ->orLike('r.company_name', $search)
                    ->orLike('g.first_name', $search)
                    ->orLike('g.last_name', $search)
                ->groupEnd();
            }

            $groups = $qb->orderBy('r.check_in_date', 'ASC')->orderBy('r.id', 'DESC')->get()->getResultArray();

            $resIds    = array_map('intval', array_column($groups, 'id'));
            $ledgerMap = (new FolioModel())->getLedgerTotalsByReservations($resIds);
            foreach ($groups as &$grp) {
                $rid                 = (int) $grp['id'];
                $grp['nights']       = max(1, (int) round((strtotime($grp['check_out_date']) - strtotime($grp['check_in_date'])) / 86400));
                $debits               = (float) ($ledgerMap[$rid]['debits'] ?? 0.0);
                $credits              = (float) ($ledgerMap[$rid]['credits'] ?? 0.0);
                $txCount              = (int) ($ledgerMap[$rid]['tx_count'] ?? 0);
                $grp['live_balance']  = round($debits - $credits, 2);
                $grp['can_checkout']  = FolioModel::isFolioReadyForCheckOut($debits, $credits, $txCount, (float) ($grp['total_amount'] ?? 0));
            }
            unset($grp);
        }

        $titles = [
            'arrival'  => ld('App.gci_tab_arrival'),
            'rooming'  => ld('App.gci_tab_rooming'),
            'checkin'  => ld('App.gci_tab_checkin'),
            'checkout' => ld('App.gci_tab_checkout'),
        ];

        return view('front_office/group_ci/index', array_merge($this->viewData, [
            'title'          => ld('App.gci_page_title') . ' — ' . ($titles[$tab] ?? ''),
            'tab'            => $tab,
            'counts'         => $counts,
            'groups'         => $groups,
            'group_list'     => $groupList,
            'selected_group' => $selectedGroup,
            'rooming_rows'   => $roomingRows,
            'avail_vr'       => $availVrByType,
            'filters'        => ['q' => $search, 'scope' => $scope],
            'today'          => $today,
        ]));
    }

    /**
     * Save batch updates to a Group's Rooming List (occupant names, pax, VR room assignment).
     */
    public function saveRoomingList()
    {
        $reservationId = (int) $this->request->getPost('reservation_id');
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation || (int) ($reservation['is_group'] ?? 0) !== 1) {
            return redirect()->to('front-office/group-rooming-list')->with('error', ld('App.no_data'));
        }

        $items      = (array) ($this->request->getPost('items') ?? []);
        $isReserved = ($reservation['status'] === 'Reserved');

        // Build allowed VR room IDs for this reservation
        $vrGrouped = $this->getVrRoomsGroupedByType($reservationId);
        $validVrIdsByType = [];
        foreach ($vrGrouped as $tid => $list) {
            $validVrIdsByType[(int) $tid] = array_map('intval', array_column($list, 'id'));
        }

        $usedRoomsInBatch = [];
        $totalAdults      = 0;
        $totalChildren    = 0;

        $db = \Config\Database::connect();
        $db->transStart();

        foreach ($items as $rrId => $row) {
            $rrId   = (int) $rrId;
            $rrOrig = $this->resRoomModel->find($rrId);
            if (! $rrOrig || (int) $rrOrig['reservation_id'] !== $reservationId) {
                continue;
            }

            $adults     = max(1, (int) ($row['adults'] ?? 1));
            $children   = max(0, (int) ($row['children'] ?? 0));
            $guestNames = trim((string) ($row['guest_names'] ?? ''));

            $totalAdults   += $adults;
            $totalChildren += $children;

            $upd = [
                'adults'      => $adults,
                'children'    => $children,
                'guest_names' => $guestNames !== '' ? $guestNames : null,
            ];

            if ($isReserved && array_key_exists('room_id', $row)) {
                $pickedRoom = (int) ($row['room_id'] ?: 0);
                if ($pickedRoom <= 0) {
                    $upd['room_id'] = null;
                } else {
                    $tid     = (int) $rrOrig['room_type_id'];
                    $allowed = $validVrIdsByType[$tid] ?? [];
                    $isOwn   = ((int) ($rrOrig['room_id'] ?? 0) === $pickedRoom);
                    if (($isOwn || in_array($pickedRoom, $allowed, true)) && ! in_array($pickedRoom, $usedRoomsInBatch, true)) {
                        $upd['room_id']     = $pickedRoom;
                        $usedRoomsInBatch[] = $pickedRoom;
                    }
                }
            }

            $this->resRoomModel->update($rrId, $upd);
        }

        if ($totalAdults > 0) {
            $this->reservationModel->update($reservationId, [
                'adults'   => $totalAdults,
                'children' => $totalChildren,
            ]);
        }

        $db->transComplete();

        return redirect()->to('front-office/group-rooming-list?reservation_id=' . $reservationId)
            ->with('success', ld('App.gci_rooming_saved_ok'));
    }

    /**
     * Automatically assign available VR rooms to unassigned room lines of a Group Booking.
     */
    public function autoAssignVr($reservationId)
    {
        $reservationId = (int) $reservationId;
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation || $reservation['status'] !== 'Reserved') {
            return redirect()->to('front-office/group-rooming-list')->with('error', ld('App.no_data'));
        }

        $rooms     = $this->resRoomModel->where('reservation_id', $reservationId)->orderBy('id', 'ASC')->findAll();
        $vrByType  = $this->getVrRoomsGroupedByType($reservationId);
        $alreadyUsed = [];
        foreach ($rooms as $rm) {
            if (! empty($rm['room_id'])) {
                $alreadyUsed[(int) $rm['room_id']] = true;
            }
        }

        $assignedNow = 0;
        foreach ($rooms as $rm) {
            if (! empty($rm['room_id'])) {
                continue;
            }
            $tid  = (int) $rm['room_type_id'];
            $pool = $vrByType[$tid] ?? [];
            foreach ($pool as $cand) {
                $cid = (int) $cand['id'];
                if (! isset($alreadyUsed[$cid])) {
                    $this->resRoomModel->update((int) $rm['id'], ['room_id' => $cid]);
                    $alreadyUsed[$cid] = true;
                    $assignedNow++;
                    break;
                }
            }
        }

        $msg = str_replace('{count}', (string) $assignedNow, ld('App.gci_auto_assigned_ok'));
        return redirect()->to('front-office/group-rooming-list?reservation_id=' . $reservationId)
            ->with($assignedNow > 0 ? 'success' : 'error', $msg);
    }

    /**
     * Batch Check-In all rooms of a Group Booking (all rooms must have VR room numbers assigned).
     */
    public function processCheckIn($reservationId)
    {
        $reservationId = (int) $reservationId;
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation || $reservation['status'] !== 'Reserved') {
            return redirect()->to('front-office/group-check-in')->with('error', ld('App.err_res_cannot_checkin'));
        }

        $rooms = $this->resRoomModel->where('reservation_id', $reservationId)->findAll();
        if (empty($rooms)) {
            return redirect()->to('front-office/group-check-in')->with('error', ld('App.err_res_assign_first'));
        }

        foreach ($rooms as $rm) {
            if (empty($rm['room_id'])) {
                return redirect()->to('front-office/group-rooming-list?reservation_id=' . $reservationId)
                    ->with('error', ld('App.err_res_assign_first'));
            }
        }

        $blocked = \App\Models\RoomStatusLogModel::findBlockedRooms(array_column($rooms, 'room_id'));
        if (! empty($blocked)) {
            $list = implode(', ', array_map(static fn ($b) => $b['room_number'] . ' (' . $b['status_code'] . ')', $blocked));
            $errMsg = service('request')->getLocale() === 'id'
                ? 'Group Check-In ditolak: kamar sedang diblokir — ' . $list
                : 'Group Check-In blocked: room is currently out of service — ' . $list;
            return redirect()->to('front-office/group-check-in')->with('error', $errMsg);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $this->reservationModel->update($reservationId, [
            'status'          => 'Checked-In',
            'actual_check_in' => date('Y-m-d H:i:s'),
        ]);

        $transitions = [];
        foreach ($rooms as $rm) {
            $this->resRoomModel->update((int) $rm['id'], ['status' => 'Checked-In']);
            if (! empty($rm['room_id'])) {
                $tr = \App\Models\RoomStatusLogModel::transitionRoomOnCheckIn(
                    (int) $rm['room_id'],
                    'FO_GROUP_CI',
                    'Group Check-In ' . ($reservation['booking_code'] ?? '')
                );
                if ($tr) {
                    $transitions[] = $tr['room_number'] . ' (' . $tr['old_code'] . ' → ' . $tr['new_code'] . ')';
                }
            }
        }

        // Reclassify any pre-Check-In Group Advance Deposits (21040) -> AR Guest Ledger (11020)
        \App\Models\JournalEntryModel::reclassAdvanceDepositsOnCheckIn($reservationId);

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('front-office/group-check-in')->with('error', ld('App.save_error'));
        }

        $msg = ld('App.gci_checked_in_ok') . ' (' . $reservation['booking_code'] . ')';
        if (! empty($transitions)) {
            $msg .= ' — ' . implode(', ', $transitions);
        }

        return redirect()->to('front-office/group-check-in')
            ->with('success', $msg);
    }

    /**
     * Batch Check-Out all rooms of an In-House Group Booking (requires 0 folio balance).
     */
    public function processCheckOut($reservationId)
    {
        $reservationId = (int) $reservationId;
        $reservation   = $this->reservationModel->find($reservationId);
        if (! $reservation || $reservation['status'] !== 'Checked-In') {
            return redirect()->to('front-office/group-check-out')->with('error', ld('App.err_res_cannot_checkout'));
        }

        $folioModel = new FolioModel();
        $coCheck    = $folioModel->checkOutEligibility($reservationId, $reservation);
        if (! $coCheck['allowed']) {
            return redirect()->to('front-office/folio/' . $reservationId)
                ->with('error', $coCheck['reason']);
        }

        $rooms = $this->resRoomModel->where('reservation_id', $reservationId)->findAll();

        $db = \Config\Database::connect();
        $db->transStart();

        $this->reservationModel->update($reservationId, [
            'status'           => 'Checked-Out',
            'actual_check_out' => date('Y-m-d H:i:s'),
        ]);

        $branchId    = ! empty($reservation['branch_id']) ? (int) $reservation['branch_id'] : null;
        $transitions = [];

        foreach ($rooms as $rm) {
            $this->resRoomModel->update((int) $rm['id'], ['status' => 'Checked-Out']);
            if (! empty($rm['room_id'])) {
                $tr = \App\Models\RoomStatusLogModel::transitionRoomOnCheckOut(
                    (int) $rm['room_id'],
                    $branchId,
                    'FO_GROUP_CO',
                    'Group Check-Out ' . ($reservation['booking_code'] ?? '')
                );
                if ($tr) {
                    $transitions[] = $tr['room_number'] . ' (' . $tr['old_code'] . ' → ' . $tr['new_code'] . ')';
                }
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->to('front-office/group-check-out')->with('error', ld('App.save_error'));
        }

        $msg = ld('App.gci_checked_out_ok') . ' (' . $reservation['booking_code'] . ')';
        if (! empty($transitions)) {
            $msg .= ' — ' . implode(', ', $transitions);
        }

        return redirect()->to('front-office/group-check-out')
            ->with('success', $msg);
    }

    private function getVrRoomsGroupedByType(int $excludeReservationId = 0): array
    {
        $db = \Config\Database::connect();

        $busySub = $db->table('pms_reservation_rooms rr')
            ->select('rr.room_id')
            ->join('pms_reservations r', 'r.id = rr.reservation_id')
            ->where('rr.room_id IS NOT NULL', null, false)
            ->where('rr.deleted_at', null)
            ->where('r.deleted_at', null)
            ->whereIn('r.status', ['Reserved', 'Checked-In']);
        if ($excludeReservationId > 0) {
            $busySub->where('r.id !=', $excludeReservationId);
        }
        $busyIds = array_map('intval', array_column($busySub->get()->getResultArray(), 'room_id'));

        $qb = $db->table('pms_rooms rm')
            ->select('rm.id, rm.room_number, rm.floor, rm.room_type_id, rs.code AS status_code')
            ->join('pms_room_statuses rs', 'rs.id = rm.status_id')
            ->where('rm.is_active', 1)
            ->where('rm.deleted_at', null)
            ->where('rs.code', 'VR');

        if (! empty($busyIds)) {
            $qb->whereNotIn('rm.id', $busyIds);
        }

        $rows    = $qb->orderBy('rm.room_number', 'ASC')->get()->getResultArray();
        $grouped = [];
        foreach ($rows as $r) {
            $grouped[(int) $r['room_type_id']][] = $r;
        }
        return $grouped;
    }
}
