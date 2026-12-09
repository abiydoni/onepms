<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\PmsUserModel;
use App\Models\PmsRoleModel;

class UserRoleController extends BaseController
{
    protected PmsUserModel $userModel;
    protected PmsRoleModel $roleModel;

    public function __construct()
    {
        $this->userModel = new PmsUserModel();
        $this->roleModel = new PmsRoleModel();
    }

    /** GET /setup/users/roles — Daftar semua user + role-nya */
    public function index(): string
    {
        $users = $this->userModel->select('id, full_name, username, email, shift, is_active')
                                 ->orderBy('full_name', 'ASC')
                                 ->findAll();

        // Batch attach roles (termasuk pivot_id untuk tombol revoke!)
        $users = $this->userModel->attachRolesToUsers($users);

        return view('setup/users/roles', array_merge($this->viewData, [
            'users' => $users,
            'roles' => $this->roleModel->getActiveRoles(),
        ]));
    }

    /** GET /setup/users/roles/{user_id} — Detail role 1 user (JSON) */
    public function show(int $userId)
    {
        $roles = db_connect()->table('pms_user_roles ur')
                     ->select('r.id, r.role_key, r.name, r.is_superadmin, ur.id as pivot_id, ur.assigned_at')
                     ->join('pms_roles r', 'r.id = ur.role_id')
                     ->where('ur.user_id', $userId)
                     ->where('ur.revoked_at', null)
                     ->where('r.deleted_at', null)
                     ->get()->getResultArray();

        return $this->response->setJSON(['status' => 'ok', 'data' => $roles]);
    }

    /** POST /setup/users/roles/assign */
    public function assign()
    {
        $userId = (int) $this->request->getPost('user_id');
        $roleId = (int) $this->request->getPost('role_id');

        if ($userId <= 0 || $roleId <= 0) {
            return redirect()->back()->with('error', 'Pilih user dan role terlebih dahulu.');
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        // Cek apakah kombinasi (user_id, role_id) sudah pernah ada (aktif ataupun revoked)
        $existing = $db->table('pms_user_roles')
                       ->where('user_id', $userId)
                       ->where('role_id', $roleId)
                       ->get()->getRowArray();

        if ($existing) {
            if ($existing['revoked_at'] === null) {
                return redirect()->back()->with('error', 'Role sudah dimiliki user ini.');
            }

            // Re-aktifkan baris yang sebelumnya pernah dicabut (menghindari duplicate key error)
            $db->table('pms_user_roles')->where('id', $existing['id'])->update([
                'assigned_by' => session('pms_user_id'),
                'assigned_at' => $now,
                'revoked_by'  => null,
                'revoked_at'  => null,
                'updated_at'  => $now,
            ]);
        } else {
            $db->table('pms_user_roles')->insert([
                'user_id'     => $userId,
                'role_id'     => $roleId,
                'assigned_by' => session('pms_user_id'),
                'assigned_at' => $now,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }

        return redirect()->to('setup/users/roles')->with('success', 'Role berhasil diberikan.');
    }

    /** POST /setup/users/roles/revoke */
    public function revoke()
    {
        $pivotId = (int) $this->request->getPost('pivot_id');
        if ($pivotId <= 0) {
            return redirect()->back()->with('error', 'Data role tidak valid.');
        }

        $db    = db_connect();
        $pivot = $db->table('pms_user_roles ur')
                    ->select('ur.id, ur.user_id, ur.role_id, r.is_superadmin')
                    ->join('pms_roles r', 'r.id = ur.role_id')
                    ->where('ur.id', $pivotId)
                    ->where('ur.revoked_at', null)
                    ->get()->getRowArray();

        if (! $pivot) {
            return redirect()->back()->with('error', 'Role sudah dicabut atau tidak ditemukan.');
        }

        // Cegah mencabut role superadmin terakhir
        if (! empty($pivot['is_superadmin']) && $this->userModel->countActiveSuperadmins((int) $pivot['user_id']) === 0) {
            return redirect()->back()->with('error', 'Tidak dapat mencabut role Superadmin dari satu-satunya Superadmin aktif.');
        }

        $db->table('pms_user_roles')->where('id', $pivotId)->update([
            'revoked_by' => session('pms_user_id'),
            'revoked_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to('setup/users/roles')->with('success', 'Role berhasil dicabut.');
    }
}
