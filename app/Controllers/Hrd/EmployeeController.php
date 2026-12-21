<?php

namespace App\Controllers\Hrd;

use App\Controllers\BaseController;
use App\Models\BranchModel;
use App\Models\DepartmentModel;
use App\Models\PmsUserModel;
use App\Models\WorkShiftModel;

class EmployeeController extends BaseController
{
    /** GET /hrd/employee-list */
    public function index()
    {
        $db     = \Config\Database::connect();
        $q      = trim((string) $this->request->getGet('q'));
        $deptId = trim((string) $this->request->getGet('department_id'));

        $builder = $db->table('pms_hr_employees e')
            ->select('e.*, d.name AS dept_name, s.name AS shift_name, u.username AS pms_username')
            ->join('pms_departments d', 'd.id = e.department_id', 'left')
            ->join('pms_work_shifts s', 's.id = e.work_shift_id', 'left')
            ->join('pms_users u', 'u.id = e.user_id', 'left')
            ->where('e.deleted_at', null);

        if ($q !== '') {
            $builder->groupStart()
                ->like('e.employee_no', $q)
                ->orLike('e.full_name', $q)
                ->orLike('e.position_title', $q)
                ->orLike('e.phone', $q)
                ->groupEnd();
        }
        if ($deptId !== '' && ctype_digit($deptId)) {
            $builder->where('e.department_id', (int) $deptId);
        }

        $employees   = $builder->orderBy('e.employment_status', 'ASC')->orderBy('e.full_name', 'ASC')->get()->getResultArray();
        $departments = (new DepartmentModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $shifts      = (new WorkShiftModel())->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $users       = (new PmsUserModel())->where('is_active', 1)->orderBy('full_name', 'ASC')->findAll();
        $branches    = (new BranchModel())->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        return view('hrd/employee/index', array_merge($this->viewData, [
            'title'       => pms_t('Daftar Karyawan', 'Employee List'),
            'employees'   => $employees,
            'departments' => $departments,
            'shifts'      => $shifts,
            'users'       => $users,
            'branches'    => $branches,
            'filters'     => ['q' => $q, 'department_id' => $deptId],
        ]));
    }

    /** POST /hrd/employee-list/store */
    public function store()
    {
        $fullName = trim((string) $this->request->getPost('full_name'));
        if ($fullName === '') {
            return redirect()->back()->with('error', pms_t('Nama lengkap karyawan wajib diisi.', 'Employee full name is required.'));
        }

        $db    = \Config\Database::connect();
        $empNo = strtoupper(trim((string) $this->request->getPost('employee_no')));
        if ($empNo === '') {
            $cnt   = (int) $db->table('pms_hr_employees')->countAllResults() + 1;
            $empNo = 'EMP-' . str_pad((string) $cnt, 4, '0', STR_PAD_LEFT);
        }

        $deptId   = trim((string) $this->request->getPost('department_id'));
        $shiftId  = trim((string) $this->request->getPost('work_shift_id'));
        $userId   = trim((string) $this->request->getPost('user_id'));
        $branchId = trim((string) $this->request->getPost('branch_id'));

        $db->table('pms_hr_employees')->insert([
            'employee_no'        => $empNo,
            'full_name'          => $fullName,
            'department_id'      => $deptId !== '' ? (int) $deptId : null,
            'position_title'     => trim((string) $this->request->getPost('position_title')) ?: null,
            'work_shift_id'      => $shiftId !== '' ? (int) $shiftId : null,
            'user_id'            => $userId !== '' ? (int) $userId : null,
            'branch_id'          => $branchId !== '' ? (int) $branchId : null,
            'gender'             => (string) ($this->request->getPost('gender') ?: 'M'),
            'phone'              => trim((string) $this->request->getPost('phone')) ?: null,
            'email'              => trim((string) $this->request->getPost('email')) ?: null,
            'join_date'          => trim((string) $this->request->getPost('join_date')) ?: $this->getBusinessDate(),
            'employment_type'    => (string) ($this->request->getPost('employment_type') ?: 'PERMANENT'),
            'employment_status'  => 'ACTIVE',
            'basic_salary'       => max(0, (float) $this->request->getPost('basic_salary')),
            'allowance_fixed'    => max(0, (float) $this->request->getPost('allowance_fixed')),
            'sc_point'           => max(0, (float) ($this->request->getPost('sc_point') ?: 1.0)),
            'annual_leave_quota' => max(0, (int) ($this->request->getPost('annual_leave_quota') ?? 12)),
            'bank_name'          => trim((string) $this->request->getPost('bank_name')) ?: null,
            'bank_account_no'    => trim((string) $this->request->getPost('bank_account_no')) ?: null,
            'created_by'         => session('pms_user_id') ?: null,
            'created_at'         => date('Y-m-d H:i:s'),
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('hrd/employee-list')->with('success', pms_t("Karyawan '{$fullName}' ({$empNo}) berhasil ditambahkan.", "Employee '{$fullName}' ({$empNo}) added successfully."));
    }

    /** POST /hrd/employee-list/delete/(:num) */
    public function delete(int $id)
    {
        \Config\Database::connect()->table('pms_hr_employees')->where('id', $id)->update([
            'deleted_at' => date('Y-m-d H:i:s'),
            'deleted_by' => session('pms_user_id') ?: null,
        ]);
        return redirect()->to('hrd/employee-list')->with('success', pms_t('Data karyawan dihapus.', 'Employee record deleted.'));
    }

    /** GET /hrd/departments */
    public function departments()
    {
        $db = \Config\Database::connect();

        $departments = $db->table('pms_departments d')
            ->select('d.*, (SELECT COUNT(*) FROM pms_hr_employees e WHERE e.department_id = d.id AND e.deleted_at IS NULL AND e.employment_status = "ACTIVE") AS emp_count')
            ->where('d.deleted_at', null)
            ->orderBy('d.sort_order', 'ASC')
            ->get()->getResultArray();

        $positions = $db->table('pms_hr_positions p')
            ->select('p.*, d.name AS dept_name')
            ->join('pms_departments d', 'd.id = p.department_id', 'left')
            ->where('p.deleted_at', null)
            ->orderBy('d.name', 'ASC')
            ->orderBy('p.title', 'ASC')
            ->get()->getResultArray();

        return view('hrd/employee/departments', array_merge($this->viewData, [
            'title'       => pms_t('Departemen & Jabatan', 'Departments & Positions'),
            'departments' => $departments,
            'positions'   => $positions,
        ]));
    }

    /** POST /hrd/departments/store */
    public function storePosition()
    {
        $deptId = (int) $this->request->getPost('department_id');
        $title  = trim((string) $this->request->getPost('title'));
        if ($deptId <= 0 || $title === '') {
            return redirect()->back()->with('error', pms_t('Departemen dan Nama Jabatan wajib diisi.', 'Department and Position Title are required.'));
        }

        $db   = \Config\Database::connect();
        $code = strtoupper(trim((string) $this->request->getPost('code'))) ?: ('POS-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5)));

        $db->table('pms_hr_positions')->insert([
            'department_id' => $deptId,
            'code'          => $code,
            'title'         => $title,
            'grade_level'   => trim((string) $this->request->getPost('grade_level')) ?: 'Staff',
            'base_salary'   => max(0, (float) $this->request->getPost('base_salary')),
            'sc_point'      => max(0, (float) ($this->request->getPost('sc_point') ?: 1.0)),
            'is_active'     => 1,
            'created_by'    => session('pms_user_id') ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('hrd/departments')->with('success', pms_t("Jabatan '{$title}' berhasil ditambahkan.", "Position '{$title}' added successfully."));
    }

    /** POST /hrd/departments/delete/(:num) */
    public function deletePosition(int $id)
    {
        \Config\Database::connect()->table('pms_hr_positions')->where('id', $id)->update(['deleted_at' => date('Y-m-d H:i:s')]);
        return redirect()->to('hrd/departments')->with('success', pms_t('Jabatan dihapus.', 'Position deleted.'));
    }

    /** GET /hrd/contracts */
    public function contracts()
    {
        $db        = \Config\Database::connect();
        $contracts = $db->table('pms_hr_contracts c')
            ->select('c.*, e.employee_no, e.full_name, e.position_title, d.name AS dept_name')
            ->join('pms_hr_employees e', 'e.id = c.employee_id', 'left')
            ->join('pms_departments d', 'd.id = e.department_id', 'left')
            ->where('c.deleted_at', null)
            ->orderBy('c.end_date', 'ASC')
            ->get()->getResultArray();

        $employees = $db->table('pms_hr_employees')->where('deleted_at', null)->orderBy('full_name', 'ASC')->get()->getResultArray();

        return view('hrd/employee/contracts', array_merge($this->viewData, [
            'title'        => pms_t('Kontrak & Dokumen Karyawan', 'Employee Contracts & Documents'),
            'contracts'    => $contracts,
            'employees'    => $employees,
            'businessDate' => $this->getBusinessDate(),
        ]));
    }

    /** POST /hrd/contracts/store */
    public function storeContract()
    {
        $empId = (int) $this->request->getPost('employee_id');
        if ($empId <= 0) {
            return redirect()->back()->with('error', pms_t('Karyawan wajib dipilih.', 'Employee must be selected.'));
        }

        $db  = \Config\Database::connect();
        $cnt = (int) $db->table('pms_hr_contracts')->countAllResults() + 1;
        $no  = 'PKW-' . date('Ym') . '-' . str_pad((string) $cnt, 3, '0', STR_PAD_LEFT);

        $db->table('pms_hr_contracts')->insert([
            'contract_no'   => $no,
            'employee_id'   => $empId,
            'contract_type' => (string) ($this->request->getPost('contract_type') ?: 'PKWT'),
            'start_date'    => (string) ($this->request->getPost('start_date') ?: $this->getBusinessDate()),
            'end_date'      => trim((string) $this->request->getPost('end_date')) ?: null,
            'salary_agreed' => max(0, (float) $this->request->getPost('salary_agreed')),
            'status'        => 'ACTIVE',
            'notes'         => trim((string) $this->request->getPost('notes')) ?: null,
            'created_by'    => session('pms_user_id') ?: null,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('hrd/contracts')->with('success', pms_t("Kontrak kerja {$no} berhasil dicatat.", "Employment contract {$no} recorded successfully."));
    }
}
