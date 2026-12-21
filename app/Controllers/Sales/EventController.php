<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Models\BanquetPackageModel;
use App\Models\EngWorkOrderModel;
use App\Models\FoCompanyModel;
use App\Models\SalesBanquetBookingModel;
use App\Models\SalesBeoModel;
use App\Models\SalesLeadModel;
use App\Models\VenueModel;

class EventController extends BaseController
{
    protected SalesBanquetBookingModel $bookingModel;
    protected SalesBeoModel $beoModel;

    public function __construct()
    {
        $this->bookingModel = new SalesBanquetBookingModel();
        $this->beoModel     = new SalesBeoModel();
    }

    /** GET /sales/banquet-booking */
    public function banquetBooking()
    {
        $db     = \Config\Database::connect();
        $status = trim((string) $this->request->getGet('status'));

        $builder = $db->table('pms_sales_banquet_bookings b')
            ->select('b.*, v.name AS venue_name, v.code AS venue_code, pkg.name AS package_name, c.name AS company_name,
                (SELECT id FROM pms_sales_beos beo WHERE beo.banquet_booking_id = b.id AND beo.deleted_at IS NULL LIMIT 1) AS beo_id')
            ->join('pms_venues v', 'v.id = b.venue_id', 'left')
            ->join('pms_banquet_packages pkg', 'pkg.id = b.banquet_package_id', 'left')
            ->join('pms_fo_companies c', 'c.id = b.fo_company_id', 'left')
            ->where('b.deleted_at', null);

        if ($status !== '') {
            $builder->where('b.status', $status);
        }

        $bookings  = $builder->orderBy('b.event_date', 'DESC')->orderBy('b.id', 'DESC')->get()->getResultArray();
        $venues    = (new VenueModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $packages  = (new BanquetPackageModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $companies = (new FoCompanyModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
        $leads     = (new SalesLeadModel())->whereNotIn('stage', ['LOST'])->orderBy('id', 'DESC')->findAll();

        return view('sales/events/banquet_booking', array_merge($this->viewData, [
            'title'        => pms_t('Booking Banquet & Meeting', 'Banquet & Meeting Bookings'),
            'bookings'     => $bookings,
            'venues'       => $venues,
            'packages'     => $packages,
            'companies'    => $companies,
            'leads'        => $leads,
            'status'       => $status,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /sales/banquet-booking/store */
    public function storeBooking()
    {
        $eventName  = trim((string) $this->request->getPost('event_name'));
        $venueId    = (int) $this->request->getPost('venue_id');
        $clientName = trim((string) $this->request->getPost('client_name'));
        $eventDate  = (string) ($this->request->getPost('event_date') ?: $this->getBusinessDate());

        if ($eventName === '' || $venueId <= 0 || $clientName === '') {
            return redirect()->back()->withInput()->with('error', pms_t('Nama Event, Venue, dan Nama Klien wajib diisi.', 'Event Name, Venue, and Client Name are required.'));
        }

        $startTime = substr((string) ($this->request->getPost('start_time') ?: '08:00'), 0, 5) . ':00';
        $endTime   = substr((string) ($this->request->getPost('end_time') ?: '17:00'), 0, 5) . ':00';

        // Check venue overlap on same date (for non-cancelled bookings)
        $conflict = \Config\Database::connect()->table('pms_sales_banquet_bookings')
            ->where('deleted_at', null)
            ->where('venue_id', $venueId)
            ->where('event_date', $eventDate)
            ->whereNotIn('status', ['CANCELLED'])
            ->where('start_time <', $endTime)
            ->where('end_time >', $startTime)
            ->get()->getRowArray();

        if ($conflict) {
            return redirect()->back()->withInput()->with('error', pms_t("Jadwal bentrok dengan event '{$conflict['event_name']}' ({$conflict['start_time']} - {$conflict['end_time']}) di ruang tersebut.", "Schedule conflicts with event '{$conflict['event_name']}' ({$conflict['start_time']} - {$conflict['end_time']}) in that venue."));
        }

        $pkgId  = trim((string) $this->request->getPost('banquet_package_id'));
        $compId = trim((string) $this->request->getPost('fo_company_id'));
        $leadId = trim((string) $this->request->getPost('lead_id'));
        $pax    = max(1, (int) ($this->request->getPost('guaranteed_pax') ?: 20));
        $total  = max(0, (float) $this->request->getPost('total_amount'));

        // Auto-estimate total from package if left 0
        if ($total <= 0 && $pkgId !== '') {
            $pkg = (new BanquetPackageModel())->find((int) $pkgId);
            if ($pkg) {
                $total = ((float) $pkg['flat_price'] > 0)
                    ? (float) $pkg['flat_price']
                    : ((float) $pkg['price_per_pax'] * $pax);
            }
        }

        $this->bookingModel->insert([
            'booking_no'         => $this->bookingModel->generateCode(),
            'event_name'         => $eventName,
            'event_type'         => (string) ($this->request->getPost('event_type') ?: 'MEETING'),
            'venue_id'           => $venueId,
            'banquet_package_id' => $pkgId !== '' ? (int) $pkgId : null,
            'fo_company_id'      => $compId !== '' ? (int) $compId : null,
            'lead_id'            => $leadId !== '' ? (int) $leadId : null,
            'client_name'        => $clientName,
            'client_phone'       => trim((string) $this->request->getPost('client_phone')) ?: null,
            'client_email'       => trim((string) $this->request->getPost('client_email')) ?: null,
            'event_date'         => $eventDate,
            'start_time'         => $startTime,
            'end_time'           => $endTime,
            'setup_style'        => (string) ($this->request->getPost('setup_style') ?: 'THEATER'),
            'guaranteed_pax'     => $pax,
            'expected_pax'       => max($pax, (int) ($this->request->getPost('expected_pax') ?: $pax)),
            'total_amount'       => $total,
            'deposit_amount'     => max(0, (float) $this->request->getPost('deposit_amount')),
            'status'             => (string) ($this->request->getPost('status') ?: 'CONFIRMED'),
            'sales_pic_id'       => session('pms_user_id') ?: null,
            'notes'              => trim((string) $this->request->getPost('notes')) ?: null,
        ]);

        return redirect()->to('sales/banquet-booking')->with('success', pms_t("Booking event '{$eventName}' berhasil dibuat (tampil di Function Calendar & Dashboard Agenda).", "Event booking '{$eventName}' created successfully (shown in Function Calendar & Agenda Dashboard)."));
    }

    /** POST /sales/banquet-booking/update/(:num) */
    public function updateBooking(int $id)
    {
        $status = (string) ($this->request->getPost('status') ?: 'CONFIRMED');
        $this->bookingModel->update($id, ['status' => $status]);
        return redirect()->to('sales/banquet-booking')->with('success', pms_t("Status booking diubah menjadi {$status}.", "Booking status changed to {$status}."));
    }

    /** POST /sales/banquet-booking/delete/(:num) */
    public function deleteBooking(int $id)
    {
        $this->bookingModel->delete($id);
        return redirect()->to('sales/banquet-booking')->with('success', pms_t('Booking banquet dihapus.', 'Banquet booking deleted.'));
    }

    /** GET /sales/beo-list */
    public function beoList()
    {
        $db   = \Config\Database::connect();
        $beos = $db->table('pms_sales_beos beo')
            ->select('beo.*, b.booking_no, b.event_name, b.event_date, b.start_time, b.end_time, b.setup_style, b.guaranteed_pax, b.client_name, v.name AS venue_name, wo.wo_no, wo.status AS wo_status')
            ->join('pms_sales_banquet_bookings b', 'b.id = beo.banquet_booking_id', 'left')
            ->join('pms_venues v', 'v.id = b.venue_id', 'left')
            ->join('pms_eng_work_orders wo', 'wo.id = beo.engineering_wo_id', 'left')
            ->where('beo.deleted_at', null)
            ->orderBy('beo.id', 'DESC')
            ->get()->getResultArray();

        $bookings = $db->table('pms_sales_banquet_bookings b')
            ->select('b.id, b.booking_no, b.event_name, b.event_date, v.name AS venue_name')
            ->join('pms_venues v', 'v.id = b.venue_id', 'left')
            ->where('b.deleted_at', null)
            ->whereNotIn('b.status', ['CANCELLED'])
            ->orderBy('b.event_date', 'DESC')
            ->get()->getResultArray();

        return view('sales/events/beo_list', array_merge($this->viewData, [
            'title'       => pms_t('Banquet Event Order (BEO)', 'Banquet Event Orders (BEO)'),
            'beos'        => $beos,
            'bookings'    => $bookings,
            'preselectId' => (int) ($this->request->getGet('booking_id') ?: 0),
        ]));
    }

    /** POST /sales/beo-list/store */
    public function storeBeo()
    {
        $bookingId = (int) $this->request->getPost('banquet_booking_id');
        if ($bookingId <= 0) {
            return redirect()->back()->with('error', pms_t('Booking Banquet wajib dipilih.', 'Banquet Booking is required.'));
        }

        $beoId = $this->beoModel->insert([
            'beo_no'               => $this->beoModel->generateCode(),
            'banquet_booking_id'   => $bookingId,
            'status'               => (string) ($this->request->getPost('status') ?: 'ISSUED'),
            'room_setup_notes'     => trim((string) $this->request->getPost('room_setup_notes')) ?: null,
            'fnb_menu_notes'       => trim((string) $this->request->getPost('fnb_menu_notes')) ?: null,
            'av_engineering_notes' => trim((string) $this->request->getPost('av_engineering_notes')) ?: null,
            'front_office_notes'   => trim((string) $this->request->getPost('front_office_notes')) ?: null,
            'issued_at'            => date('Y-m-d H:i:s'),
            'issued_by'            => session('pms_user_id') ?: null,
        ], true);

        // Optional: auto-create linked Engineering Work Order for AV/Lighting/AC Event Setup
        if ($this->request->getPost('auto_create_eng_wo') === '1') {
            $this->spawnEngineeringWoForBeo((int) $beoId);
        }

        return redirect()->to('sales/beo-list')->with('success', pms_t('Banquet Event Order (BEO) berhasil diterbitkan.', 'Banquet Event Order (BEO) issued successfully.'));
    }

    /** POST /sales/beo-list/create-wo/(:num) — Kirim Work Order setup event ke modul Engineering */
    public function createEngineeringWo(int $id)
    {
        $woNo = $this->spawnEngineeringWoForBeo($id);
        if (! $woNo) {
            return redirect()->to('sales/beo-list')->with('error', pms_t('BEO tidak ditemukan atau sudah memiliki Work Order Engineering.', 'BEO not found or already has an Engineering Work Order.'));
        }

        return redirect()->to('sales/beo-list')->with('success', pms_t("Work Order Engineering ({$woNo}) berhasil dibuat dan terhubung ke BEO ini.", "Engineering Work Order ({$woNo}) created and linked to this BEO."));
    }

    private function spawnEngineeringWoForBeo(int $beoId): ?string
    {
        $db  = \Config\Database::connect();
        $beo = $db->table('pms_sales_beos beo')
            ->select('beo.*, b.event_name, b.event_date, b.start_time, b.end_time, b.venue_id, v.name AS venue_name')
            ->join('pms_sales_banquet_bookings b', 'b.id = beo.banquet_booking_id', 'left')
            ->join('pms_venues v', 'v.id = b.venue_id', 'left')
            ->where('beo.id', $beoId)
            ->get()->getRowArray();

        if (! $beo || ! empty($beo['engineering_wo_id'])) {
            return null;
        }

        $woModel = new EngWorkOrderModel();
        $woNo    = $woModel->generateCode();
        $woId    = $woModel->insert([
            'wo_no'            => $woNo,
            'title'            => pms_t('Setup AV/AC Event: ', 'Event AV/AC Setup: ') . ($beo['event_name'] ?? $beo['beo_no']),
            'category'         => 'EVENT_SETUP',
            'priority'         => 'HIGH',
            'source_module'    => 'SALES_BEO',
            'location_type'    => 'VENUE',
            'venue_id'         => $beo['venue_id'] ?: null,
            'location_detail'  => ($beo['venue_name'] ?? 'Function Room') . ' (' . ($beo['event_date'] ?? '') . ' ' . substr((string) ($beo['start_time'] ?? ''), 0, 5) . ')',
            'beo_id'           => $beoId,
            'reported_by_name' => session('pms_user_name') ?: 'Sales Banquet',
            'status'           => 'OPEN',
            'description'      => trim((string) ($beo['av_engineering_notes'] ?: pms_t('Persiapan sound system, lighting, AC, dan kelistrikan sesuai BEO ', 'Sound system, lighting, AC, and electrical setup per BEO ') . $beo['beo_no'])),
            'due_date'         => $beo['event_date'] ?: $this->getBusinessDate(),
        ], true);

        $this->beoModel->update($beoId, ['engineering_wo_id' => $woId]);

        return $woNo;
    }

    /** GET /sales/beo-list/print/(:num) */
    public function printBeo(int $id)
    {
        $db  = \Config\Database::connect();
        $beo = $db->table('pms_sales_beos beo')
            ->select('beo.*, b.booking_no, b.event_name, b.event_type, b.event_date, b.start_time, b.end_time, b.setup_style, b.guaranteed_pax, b.expected_pax, b.client_name, b.client_phone, b.total_amount, b.deposit_amount, v.name AS venue_name, v.floor_location, pkg.name AS package_name, c.name AS company_name, wo.wo_no')
            ->join('pms_sales_banquet_bookings b', 'b.id = beo.banquet_booking_id', 'left')
            ->join('pms_venues v', 'v.id = b.venue_id', 'left')
            ->join('pms_banquet_packages pkg', 'pkg.id = b.banquet_package_id', 'left')
            ->join('pms_fo_companies c', 'c.id = b.fo_company_id', 'left')
            ->join('pms_eng_work_orders wo', 'wo.id = beo.engineering_wo_id', 'left')
            ->where('beo.id', $id)
            ->get()->getRowArray();

        if (! $beo) {
            return redirect()->to('sales/beo-list')->with('error', pms_t('BEO tidak ditemukan.', 'BEO not found.'));
        }

        $company = $db->table('pms_companies')->where('deleted_at', null)->orderBy('is_default', 'DESC')->get()->getRowArray();

        return view('sales/events/beo_print', [
            'beo'     => $beo,
            'company' => $company,
        ]);
    }

    /** GET /sales/function-calendar */
    public function functionCalendar()
    {
        $month  = trim((string) ($this->request->getGet('month') ?: substr($this->getBusinessDate(), 0, 7)));
        if (! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = date('Y-m');
        }

        $startDate = $month . '-01';
        $endDate   = date('Y-m-t', strtotime($startDate));
        $db        = \Config\Database::connect();

        $venues   = (new VenueModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $bookings = $db->table('pms_sales_banquet_bookings b')
            ->select('b.*, v.name AS venue_name')
            ->join('pms_venues v', 'v.id = b.venue_id', 'left')
            ->where('b.deleted_at', null)
            ->whereNotIn('b.status', ['CANCELLED'])
            ->where('b.event_date >=', $startDate)
            ->where('b.event_date <=', $endDate)
            ->orderBy('b.event_date', 'ASC')
            ->orderBy('b.start_time', 'ASC')
            ->get()->getResultArray();

        $byDate = [];
        foreach ($bookings as $bk) {
            $byDate[$bk['event_date']][] = $bk;
        }

        return view('sales/events/function_calendar', array_merge($this->viewData, [
            'title'     => pms_t('Kalender Ruang Function', 'Function Room Calendar'),
            'month'     => $month,
            'startDate' => $startDate,
            'venues'    => $venues,
            'bookings'  => $bookings,
            'byDate'    => $byDate,
        ]));
    }
}
