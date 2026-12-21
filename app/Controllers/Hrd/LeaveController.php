<?php

namespace App\Controllers\Hrd;

use App\Controllers\BaseController;

class LeaveController extends BaseController
{
    /** GET /hrd/leave-requests */
    public function requests()
    {
        $db       = \Config\Database::connect();
        $requests = $db->table('pms_hr_leave_requests lr')
            ->select('lr.*, e.employee_no, e.full_name, d.name AS dept_name')
            ->join('pms_hr_employees e', 'e.id = lr.employee_id', 'left')
            ->join('pms_departments d', 'd.id = e.department_id', 'left')
            ->where('lr.deleted_at', null)
            ->orderBy('lr.id', 'DESC')
            ->get()->getResultArray();

        $employees = $db->table('pms_hr_employees')->where('deleted_at', null)->where('employment_status', 'ACTIVE')->orderBy('full_name', 'ASC')->get()->getResultArray();

        return view('hrd/leave/requests', array_merge($this->viewData, [
            'title'        => pms_t('Pengajuan Cuti', 'Leave Requests'),
            'requests'     => $requests,
            'employees'    => $employees,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /hrd/leave-requests/store */
    public function storeRequest()
    {
        $empId = (int) $this->request->getPost('employee_id');
        $start = (string) ($this->request->getPost('start_date') ?: $this->getBusinessDate());
        $end   = (string) ($this->request->getPost('end_date') ?: $start);
        if ($empId <= 0) {
            return redirect()->back()->with('error', pms_t('Karyawan wajib dipilih.', 'Employee must be selected.'));
        }

        $days = max(1, (int) ((strtotime($end) - strtotime($start)) / 86400) + 1);

        \Config\Database::connect()->table('pms_hr_leave_requests')->insert([
            'employee_id' => $empId,
            'leave_type'  => (string) ($this->request->getPost('leave_type') ?: 'ANNUAL'),
            'start_date'  => $start,
            'end_date'    => $end,
            'total_days'  => $days,
            'reason'      => trim((string) $this->request->getPost('reason')) ?: null,
            'status'      => 'PENDING',
            'created_by'  => session('pms_user_id') ?: null,
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('hrd/leave-requests')->with('success', pms_t("Pengajuan cuti ({$days} hari) berhasil dibuat.", "Leave request ({$days} day(s)) submitted successfully."));
    }

    /** POST /hrd/leave-requests/update/(:num) */
    public function updateRequest(int $id)
    {
        $status = (string) ($this->request->getPost('status') ?: 'APPROVED');
        \Config\Database::connect()->table('pms_hr_leave_requests')->where('id', $id)->update([
            'status'      => in_array($status, ['PENDING', 'APPROVED', 'REJECTED'], true) ? $status : 'APPROVED',
            'approved_by' => session('pms_user_id') ?: null,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('hrd/leave-requests')->with('success', pms_t("Status pengajuan cuti diubah menjadi {$status}.", "Leave request status updated to {$status}."));
    }

    /** GET /hrd/leave-balances */
    public function balances()
    {
        $db   = \Config\Database::connect();
        $year = substr($this->getBusinessDate(), 0, 4);

        $rows = $db->query(
            "SELECT e.id, e.employee_no, e.full_name, e.annual_leave_quota, d.name AS dept_name,
                    COALESCE((SELECT SUM(lr.total_days) FROM pms_hr_leave_requests lr
                              WHERE lr.employee_id = e.id AND lr.deleted_at IS NULL
                                AND lr.status = 'APPROVED' AND lr.leave_type = 'ANNUAL'
                                AND YEAR(lr.start_date) = ?), 0) AS used_annual,
                    COALESCE((SELECT SUM(lr.total_days) FROM pms_hr_leave_requests lr
                              WHERE lr.employee_id = e.id AND lr.deleted_at IS NULL
                                AND lr.status = 'APPROVED' AND lr.leave_type = 'SICK'
                                AND YEAR(lr.start_date) = ?), 0) AS used_sick
             FROM pms_hr_employees e
             LEFT JOIN pms_departments d ON d.id = e.department_id
             WHERE e.deleted_at IS NULL AND e.employment_status = 'ACTIVE'
             ORDER BY d.name ASC, e.full_name ASC",
            [$year, $year]
        )->getResultArray();

        return view('hrd/leave/balances', array_merge($this->viewData, [
            'title' => pms_t("Saldo Cuti Karyawan ({$year})", "Employee Leave Balances ({$year})"),
            'year'  => $year,
            'rows'  => $rows,
        ]));
    }

    /** GET /hrd/holidays */
    public function holidays()
    {
        $holidays = \Config\Database::connect()->table('pms_hr_holidays')
            ->orderBy('holiday_date', 'ASC')->get()->getResultArray();

        return view('hrd/leave/holidays', array_merge($this->viewData, [
            'title'    => pms_t('Kalender Hari Libur', 'Holiday Calendar'),
            'holidays' => $holidays,
        ]));
    }

    /** POST /hrd/holidays/store */
    public function storeHoliday()
    {
        $name = trim((string) $this->request->getPost('name'));
        $date = trim((string) $this->request->getPost('holiday_date'));
        if ($name === '' || $date === '') {
            return redirect()->back()->with('error', pms_t('Tanggal dan Nama Hari Libur wajib diisi.', 'Date and Holiday Name are required.'));
        }

        \Config\Database::connect()->table('pms_hr_holidays')->insert([
            'holiday_date' => $date,
            'name'         => $name,
            'holiday_type' => (string) ($this->request->getPost('holiday_type') ?: 'NATIONAL'),
            'is_paid'      => 1,
            'created_at'   => date('Y-m-d H:i:s'),
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('hrd/holidays')->with('success', pms_t("Hari libur '{$name}' ditambahkan.", "Holiday '{$name}' added."));
    }

    /** POST /hrd/holidays/delete/(:num) */
    public function deleteHoliday(int $id)
    {
        \Config\Database::connect()->table('pms_hr_holidays')->where('id', $id)->delete();
        return redirect()->to('hrd/holidays')->with('success', pms_t('Hari libur dihapus.', 'Holiday deleted.'));
    }
}
