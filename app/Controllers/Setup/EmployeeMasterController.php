<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\DepartmentModel;
use App\Models\WorkShiftModel;

class EmployeeMasterController extends BaseController
{
    protected DepartmentModel $departmentModel;
    protected WorkShiftModel $shiftModel;

    public function __construct()
    {
        $this->departmentModel = new DepartmentModel();
        $this->shiftModel      = new WorkShiftModel();
    }

    // =========================================================================
    // 1. DEPARTMENTS (setup/departments)
    // =========================================================================

    public function departments()
    {
        return view('setup/employee/departments', array_merge($this->viewData, [
            'title'       => ld('App.department_master'),
            'departments' => $this->departmentModel->getAllOrdered(),
        ]));
    }

    public function storeDepartment()
    {
        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->departmentModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = [
            'code'             => substr($code, 0, 20),
            'name'             => $name,
            'head_title'       => trim((string) ($this->request->getPost('head_title') ?? '')) ?: null,
            'cost_center_code' => strtoupper(trim((string) ($this->request->getPost('cost_center_code') ?? ''))) ?: null,
            'description'      => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'       => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'        => $this->request->getPost('is_active') !== null ? (int) ((bool) $this->request->getPost('is_active')) : 1,
        ];

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->departmentModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->departmentModel->insert($payload);
        }

        return redirect()->to('setup/departments')->with('success', ld('App.department_created'));
    }

    public function updateDepartment($id)
    {
        $id       = (int) $id;
        $existing = $this->departmentModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/departments')->with('error', ld('App.no_data'));
        }

        $code = strtoupper(trim((string) $this->request->getPost('code')));
        $name = trim((string) $this->request->getPost('name'));

        if ($code === '' || $name === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->departmentModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $this->departmentModel->update($id, [
            'code'             => substr($code, 0, 20),
            'name'             => $name,
            'head_title'       => trim((string) ($this->request->getPost('head_title') ?? '')) ?: null,
            'cost_center_code' => strtoupper(trim((string) ($this->request->getPost('cost_center_code') ?? ''))) ?: null,
            'description'      => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'       => (int) ($this->request->getPost('sort_order') ?? $existing['sort_order']),
            'is_active'        => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) $existing['is_active'],
        ]);

        return redirect()->to('setup/departments')->with('success', ld('App.department_updated'));
    }

    public function toggleDepartment($id)
    {
        $id   = (int) $id;
        $item = $this->departmentModel->find($id);
        if (! $item) {
            return redirect()->to('setup/departments')->with('error', ld('App.no_data'));
        }

        $this->departmentModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/departments')->with('success', ld('App.status_updated'));
    }

    public function deleteDepartment($id)
    {
        $id   = (int) $id;
        $item = $this->departmentModel->find($id);
        if (! $item) {
            return redirect()->to('setup/departments')->with('error', ld('App.no_data'));
        }

        $this->departmentModel->delete($id);

        return redirect()->to('setup/departments')->with('success', ld('App.department_deleted'));
    }

    // =========================================================================
    // 2. WORK SHIFTS (setup/shifts)
    // =========================================================================

    public function shifts()
    {
        return view('setup/employee/shifts', array_merge($this->viewData, [
            'title'  => ld('App.shift_master'),
            'shifts' => $this->shiftModel->getAllOrdered(),
        ]));
    }

    public function storeShift()
    {
        $code      = strtoupper(trim((string) $this->request->getPost('code')));
        $name      = trim((string) $this->request->getPost('name'));
        $startTime = trim((string) $this->request->getPost('start_time'));
        $endTime   = trim((string) $this->request->getPost('end_time'));

        if ($code === '' || $name === '' || $startTime === '' || $endTime === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $exists = $this->shiftModel->withDeleted()->where('code', $code)->first();
        if ($exists && empty($exists['deleted_at'])) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $payload = [
            'code'          => substr($code, 0, 20),
            'name'          => $name,
            'start_time'    => strlen($startTime) === 5 ? $startTime . ':00' : $startTime,
            'end_time'      => strlen($endTime) === 5 ? $endTime . ':00' : $endTime,
            'break_minutes' => max(0, (int) ($this->request->getPost('break_minutes') ?? 60)),
            'is_overnight'  => $this->request->getPost('is_overnight') ? 1 : 0,
            'color'         => trim((string) ($this->request->getPost('color') ?: 'blue')),
            'description'   => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'    => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'     => $this->request->getPost('is_active') !== null ? (int) ((bool) $this->request->getPost('is_active')) : 1,
        ];

        if ($exists && ! empty($exists['deleted_at'])) {
            $payload['deleted_at'] = null;
            $this->shiftModel->withDeleted()->update((int) $exists['id'], $payload);
        } else {
            $this->shiftModel->insert($payload);
        }

        return redirect()->to('setup/shifts')->with('success', ld('App.shift_created'));
    }

    public function updateShift($id)
    {
        $id       = (int) $id;
        $existing = $this->shiftModel->find($id);
        if (! $existing) {
            return redirect()->to('setup/shifts')->with('error', ld('App.no_data'));
        }

        $code      = strtoupper(trim((string) $this->request->getPost('code')));
        $name      = trim((string) $this->request->getPost('name'));
        $startTime = trim((string) $this->request->getPost('start_time'));
        $endTime   = trim((string) $this->request->getPost('end_time'));

        if ($code === '' || $name === '' || $startTime === '' || $endTime === '') {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_name_required'));
        }

        $dup = $this->shiftModel->where('code', $code)->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->withInput()->with('error', ld('App.err_code_exists'));
        }

        $this->shiftModel->update($id, [
            'code'          => substr($code, 0, 20),
            'name'          => $name,
            'start_time'    => strlen($startTime) === 5 ? $startTime . ':00' : $startTime,
            'end_time'      => strlen($endTime) === 5 ? $endTime . ':00' : $endTime,
            'break_minutes' => max(0, (int) ($this->request->getPost('break_minutes') ?? 60)),
            'is_overnight'  => $this->request->getPost('is_overnight') ? 1 : 0,
            'color'         => trim((string) ($this->request->getPost('color') ?: 'blue')),
            'description'   => trim((string) ($this->request->getPost('description') ?? '')) ?: null,
            'sort_order'    => (int) ($this->request->getPost('sort_order') ?? $existing['sort_order']),
            'is_active'     => $this->request->getPost('is_active') !== null
                ? (int) ((bool) $this->request->getPost('is_active'))
                : (int) $existing['is_active'],
        ]);

        return redirect()->to('setup/shifts')->with('success', ld('App.shift_updated'));
    }

    public function toggleShift($id)
    {
        $id   = (int) $id;
        $item = $this->shiftModel->find($id);
        if (! $item) {
            return redirect()->to('setup/shifts')->with('error', ld('App.no_data'));
        }

        $this->shiftModel->update($id, ['is_active' => empty($item['is_active']) ? 1 : 0]);

        return redirect()->to('setup/shifts')->with('success', ld('App.status_updated'));
    }

    public function deleteShift($id)
    {
        $id   = (int) $id;
        $item = $this->shiftModel->find($id);
        if (! $item) {
            return redirect()->to('setup/shifts')->with('error', ld('App.no_data'));
        }

        $this->shiftModel->delete($id);

        return redirect()->to('setup/shifts')->with('success', ld('App.shift_deleted'));
    }
}
