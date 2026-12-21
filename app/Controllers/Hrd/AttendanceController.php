<?php

namespace App\Controllers\Hrd;

use App\Controllers\BaseController;
use App\Models\WorkShiftModel;

class AttendanceController extends BaseController
{
    /** GET /hrd/daily-attendance */
    public function daily()
    {
        $db   = \Config\Database::connect();
        $date = trim((string) ($this->request->getGet('date') ?: $this->getBusinessDate()));

        $employees = $db->table('pms_hr_employees e')
            ->select('e.id, e.employee_no, e.full_name, e.position_title, e.work_shift_id, d.name AS dept_name, s.name AS shift_name,
                a.id AS att_id, a.check_in, a.check_out, a.status AS att_status, a.late_minutes, a.notes AS att_notes')
            ->join('pms_departments d', 'd.id = e.department_id', 'left')
            ->join('pms_work_shifts s', 's.id = e.work_shift_id', 'left')
            ->join('pms_hr_attendances a', 'a.employee_id = e.id AND a.attendance_date = ' . $db->escape($date), 'left')
            ->where('e.deleted_at', null)
            ->where('e.employment_status', 'ACTIVE')
            ->orderBy('d.name', 'ASC')
            ->orderBy('e.full_name', 'ASC')
            ->get()->getResultArray();

        $kpi = ['present' => 0, 'late' => 0, 'leave' => 0, 'absent' => 0];
        foreach ($employees as $em) {
            if ($em['att_status'] === 'PRESENT') $kpi['present']++;
            elseif ($em['att_status'] === 'LATE') $kpi['late']++;
            elseif (in_array($em['att_status'], ['LEAVE', 'SICK'], true)) $kpi['leave']++;
            elseif ($em['att_status'] === 'ABSENT') $kpi['absent']++;
        }

        return view('hrd/attendance/daily', array_merge($this->viewData, [
            'title'     => pms_t('Absensi Harian', 'Daily Attendance'),
            'date'      => $date,
            'employees' => $employees,
            'kpi'       => $kpi,
        ]));
    }

    /** POST /hrd/daily-attendance/store */
    public function storeAttendance()
    {
        $db    = \Config\Database::connect();
        $empId = (int) $this->request->getPost('employee_id');
        $date  = (string) ($this->request->getPost('attendance_date') ?: $this->getBusinessDate());
        if ($empId <= 0) {
            return redirect()->back()->with('error', pms_t('Karyawan tidak valid.', 'Invalid employee.'));
        }

        $payload = [
            'employee_id'     => $empId,
            'attendance_date' => $date,
            'check_in'        => trim((string) $this->request->getPost('check_in')) ?: null,
            'check_out'       => trim((string) $this->request->getPost('check_out')) ?: null,
            'status'          => (string) ($this->request->getPost('status') ?: 'PRESENT'),
            'late_minutes'    => max(0, (int) $this->request->getPost('late_minutes')),
            'notes'           => trim((string) $this->request->getPost('notes')) ?: null,
            'updated_by'      => session('pms_user_id') ?: null,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        $existing = $db->table('pms_hr_attendances')
            ->where('employee_id', $empId)
            ->where('attendance_date', $date)
            ->get()->getRowArray();

        if ($existing) {
            $db->table('pms_hr_attendances')->where('id', $existing['id'])->update($payload);
        } else {
            $payload['created_by'] = session('pms_user_id') ?: null;
            $payload['created_at'] = date('Y-m-d H:i:s');
            $db->table('pms_hr_attendances')->insert($payload);
        }

        return redirect()->to('hrd/daily-attendance?date=' . urlencode($date))->with('success', pms_t('Absensi berhasil disimpan.', 'Attendance saved successfully.'));
    }

    /** GET /hrd/shift-roster */
    public function roster()
    {
        $db   = \Config\Database::connect();
        $week = trim((string) ($this->request->getGet('start_date') ?: $this->getBusinessDate()));
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[] = date('Y-m-d', strtotime($week . " +{$i} days"));
        }

        $employees = $db->table('pms_hr_employees e')
            ->select('e.id, e.employee_no, e.full_name, d.name AS dept_name')
            ->join('pms_departments d', 'd.id = e.department_id', 'left')
            ->where('e.deleted_at', null)->where('e.employment_status', 'ACTIVE')
            ->orderBy('d.name', 'ASC')->orderBy('e.full_name', 'ASC')
            ->get()->getResultArray();

        $shifts = (new WorkShiftModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();

        $rosters = $db->table('pms_hr_shift_rosters r')
            ->select('r.*, s.code AS shift_code, s.name AS shift_name')
            ->join('pms_work_shifts s', 's.id = r.work_shift_id', 'left')
            ->where('r.roster_date >=', $days[0])
            ->where('r.roster_date <=', $days[6])
            ->get()->getResultArray();

        $rosterMap = [];
        foreach ($rosters as $r) {
            $rosterMap[$r['employee_id']][$r['roster_date']] = $r;
        }

        return view('hrd/attendance/roster', array_merge($this->viewData, [
            'title'     => pms_t('Jadwal Shift (Roster 7 Hari)', 'Shift Schedule (7-Day Roster)'),
            'startDate' => $week,
            'days'      => $days,
            'employees' => $employees,
            'shifts'    => $shifts,
            'rosterMap' => $rosterMap,
        ]));
    }

    /** POST /hrd/shift-roster/store */
    public function storeRoster()
    {
        $db         = \Config\Database::connect();
        $empId      = (int) $this->request->getPost('employee_id');
        $rosterDate = (string) $this->request->getPost('roster_date');
        $shiftVal   = (string) $this->request->getPost('work_shift_id');
        $startDate  = (string) ($this->request->getPost('start_date') ?: $rosterDate);

        if ($empId <= 0 || $rosterDate === '') {
            return redirect()->back()->with('error', pms_t('Data jadwal tidak valid.', 'Invalid schedule data.'));
        }

        $isOff   = ($shiftVal === 'OFF') ? 1 : 0;
        $shiftId = ($shiftVal !== '' && ctype_digit($shiftVal)) ? (int) $shiftVal : null;

        $payload = [
            'employee_id'   => $empId,
            'roster_date'   => $rosterDate,
            'work_shift_id' => $shiftId,
            'is_off'        => $isOff,
            'updated_by'    => session('pms_user_id') ?: null,
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        $existing = $db->table('pms_hr_shift_rosters')
            ->where('employee_id', $empId)->where('roster_date', $rosterDate)->get()->getRowArray();

        if ($existing) {
            $db->table('pms_hr_shift_rosters')->where('id', $existing['id'])->update($payload);
        } else {
            $payload['created_by'] = session('pms_user_id') ?: null;
            $payload['created_at'] = date('Y-m-d H:i:s');
            $db->table('pms_hr_shift_rosters')->insert($payload);
        }

        return redirect()->to('hrd/shift-roster?start_date=' . urlencode($startDate))->with('success', pms_t('Jadwal shift diperbarui.', 'Shift schedule updated.'));
    }

    /** GET /hrd/overtime */
    public function overtime()
    {
        $db        = \Config\Database::connect();
        $overtimes = $db->table('pms_hr_overtimes o')
            ->select('o.*, e.employee_no, e.full_name, d.name AS dept_name')
            ->join('pms_hr_employees e', 'e.id = o.employee_id', 'left')
            ->join('pms_departments d', 'd.id = e.department_id', 'left')
            ->where('o.deleted_at', null)
            ->orderBy('o.overtime_date', 'DESC')
            ->limit(100)
            ->get()->getResultArray();

        $employees = $db->table('pms_hr_employees')->where('deleted_at', null)->where('employment_status', 'ACTIVE')->orderBy('full_name', 'ASC')->get()->getResultArray();

        return view('hrd/attendance/overtime', array_merge($this->viewData, [
            'title'        => pms_t('Data Lembur Karyawan', 'Employee Overtime Records'),
            'overtimes'    => $overtimes,
            'employees'    => $employees,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /hrd/overtime/store */
    public function storeOvertime()
    {
        $empId = (int) $this->request->getPost('employee_id');
        $hours = max(0.5, (float) ($this->request->getPost('hours') ?: 1));
        $rate  = max(0, (float) ($this->request->getPost('rate_per_hour') ?: 25000));
        if ($empId <= 0) {
            return redirect()->back()->with('error', pms_t('Karyawan wajib dipilih.', 'Employee must be selected.'));
        }

        \Config\Database::connect()->table('pms_hr_overtimes')->insert([
            'employee_id'   => $empId,
            'overtime_date' => (string) ($this->request->getPost('overtime_date') ?: $this->getBusinessDate()),
            'hours'         => $hours,
            'rate_per_hour' => $rate,
            'total_amount'  => round($hours * $rate, 2),
            'reason'        => trim((string) $this->request->getPost('reason')) ?: null,
            'status'        => 'PENDING',
            'created_by'    => session('pms_user_id') ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('hrd/overtime')->with('success', pms_t('Pengajuan lembur dicatat (menunggu approval untuk masuk Payroll).', 'Overtime request recorded (awaiting approval to be included in Payroll).'));
    }

    /** POST /hrd/overtime/update/(:num) */
    public function updateOvertime(int $id)
    {
        $status = (string) ($this->request->getPost('status') ?: 'APPROVED');
        \Config\Database::connect()->table('pms_hr_overtimes')->where('id', $id)->update([
            'status'      => in_array($status, ['PENDING', 'APPROVED', 'REJECTED'], true) ? $status : 'APPROVED',
            'approved_by' => session('pms_user_id') ?: null,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('hrd/overtime')->with('success', pms_t("Status lembur diubah menjadi {$status}.", "Overtime status updated to {$status}."));
    }
}
