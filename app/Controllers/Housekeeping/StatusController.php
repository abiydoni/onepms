<?php

namespace App\Controllers\Housekeeping;

use App\Controllers\BaseController;
use App\Models\RoomModel;
use App\Models\RoomStatusModel;

class StatusController extends BaseController
{
    protected $roomModel;
    protected $roomStatusModel;

    public function __construct()
    {
        $this->roomModel = new RoomModel();
        $this->roomStatusModel = new RoomStatusModel();
    }

    public function index()
    {
        // Get all rooms with detailed relationships
        $rooms = $this->roomModel->getDetailedRooms();
        $statuses = $this->roomStatusModel->findAll();

        // Calculate statistics
        $stats = [
            'total_dirty' => 0,
            'total_clean' => 0,
            'total_clean_ready' => 0,
            'total_occupied' => 0,
            'total_vacant' => 0,
            
            'vd' => 0, 'vc' => 0, 'vr' => 0,
            'od' => 0, 'oc' => 0, 'or' => 0,
            'ooo' => 0, 'ooi' => 0,
            
            'in_house_pax' => 0,
            'expected_arrival' => 0,
            'expected_departure' => 0,
            'extra_bed' => 0,
            
            // Mock data for some complex stats that need deeper reservation joins for now
            'check_in_pax' => 0,
            'check_out_pax' => 0,
            'group_in_house' => 0,
            'house_use' => 0
        ];

        foreach ($rooms as &$room) {
            $code = strtolower($room['status_code']);
            if (isset($stats[$code])) {
                $stats[$code]++;
            }

            if (in_array($code, ['vd', 'od'])) $stats['total_dirty']++;
            if (in_array($code, ['vc', 'oc'])) $stats['total_clean']++;
            if (in_array($code, ['vr', 'or'])) $stats['total_clean_ready']++;
            if (in_array($code, ['od', 'oc', 'or'])) $stats['total_occupied']++;
            if (in_array($code, ['vd', 'vc', 'vr'])) $stats['total_vacant']++;

            // We mock the guest data for the view since we don't have active reservations mapped perfectly yet
            // In a real scenario, this would come from a complex JOIN with pms_reservation_rooms WHERE status='Checked-In'
            $room['hk'] = in_array($code, ['od', 'oc', 'or']) ? 'O' : 'V';
            $room['guest_name'] = ''; 
            $room['pax'] = '';
            $room['child'] = '';
            $room['remark'] = '';
            $room['room_info'] = '';
            $room['ea'] = '';
            $room['ed'] = '';
            $room['xbed'] = '';
            $room['legend'] = '';
            $room['nights'] = '';
        }

        return view('housekeeping/status', array_merge($this->viewData, [
            'title' => 'Housekeeping Room Status',
            'rooms' => $rooms,
            'statuses' => $statuses,
            'stats' => $stats
        ]));
    }

    public function updateAjax()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Invalid request']);
        }

        $roomId = $this->request->getPost('room_id');
        $statusId = $this->request->getPost('status_id');

        if (empty($roomId) || empty($statusId)) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Missing data']);
        }

        // Update room status
        $this->roomModel->update($roomId, ['status_id' => $statusId]);

        return $this->response->setJSON(['status' => 'success', 'message' => 'Room status updated']);
    }
}
