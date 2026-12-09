<?php

namespace App\Controllers\Setup;

use App\Controllers\BaseController;
use App\Models\PmsUserModel;
use App\Models\PmsRoleModel;
use App\Models\BranchModel;

class UserController extends BaseController
{
    protected PmsUserModel $userModel;
    protected PmsRoleModel $roleModel;
    protected BranchModel  $branchModel;

    public function __construct()
    {
        $this->userModel   = new PmsUserModel();
        $this->roleModel   = new PmsRoleModel();
        $this->branchModel = new BranchModel();
    }

    /** GET /setup/users/list */
    public function index(): string
    {
        $search       = trim((string) $this->request->getGet('q'));
        $roleFilter   = (int) $this->request->getGet('role_id');
        $branchFilter = (int) $this->request->getGet('branch_id');

        $builder = $this->userModel
            ->select('pms_users.*, pms_branches.code as branch_code, pms_branches.name as branch_name')
            ->join('pms_branches', 'pms_branches.id = pms_users.branch_id', 'left')
            ->orderBy('pms_users.full_name', 'ASC');

        if ($search !== '') {
            $builder->groupStart()
                    ->like('pms_users.full_name', $search)
                    ->orLike('pms_users.username', $search)
                    ->orLike('pms_users.email', $search)
                    ->groupEnd();
        }

        if ($roleFilter > 0) {
            $builder->join('pms_user_roles ur_filter', 'ur_filter.user_id = pms_users.id AND ur_filter.revoked_at IS NULL', 'inner')
                    ->where('ur_filter.role_id', $roleFilter)
                    ->groupBy('pms_users.id');
        }

        if ($branchFilter > 0) {
            $builder->where('pms_users.branch_id', $branchFilter);
        }

        $users = $builder->paginate(15);
        $users = $this->userModel->attachRolesToUsers($users);

        return view('setup/users/index', array_merge($this->viewData, [
            'users'        => $users,
            'pager'        => $this->userModel->pager,
            'search'       => $search,
            'roleFilter'   => $roleFilter,
            'branchFilter' => $branchFilter,
            'roles'        => $this->roleModel->getActiveRoles(),
            'branches'     => $this->branchModel->getActiveBranches(),
        ]));
    }

    /** GET /setup/users/list/create */
    public function create()
    {
        $roles    = $this->roleModel->getActiveRoles();
        $branches = $this->branchModel->getActiveBranches();

        if ($this->request->isAJAX()) {
            return view('setup/users/form_modal', [
                'user'        => null,
                'roles'       => $roles,
                'branches'    => $branches,
                'userRoleIds' => [],
            ]);
        }

        return view('setup/users/form', array_merge($this->viewData, [
            'user'        => null,
            'roles'       => $roles,
            'branches'    => $branches,
            'userRoleIds' => [],
        ]));
    }

    /** POST /setup/users/list/store */
    public function store()
    {
        $rules = [
            'username'  => 'required|min_length[3]|max_length[50]|is_unique[pms_users.username]',
            'email'     => 'required|valid_email|is_unique[pms_users.email]',
            'password'  => 'required|min_length[6]',
            'full_name' => 'required|max_length[150]',
            'shift'     => 'required|in_list[morning,afternoon,night]',
        ];

        if (! $this->validate($rules)) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status' => 'error',
                    'errors' => $this->validator->getErrors(),
                ]);
            }
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $actorId  = session('pms_user_id');
        $isActive = $this->request->getPost('is_active');
        $branchId = $this->request->getPost('branch_id');
        $roleIds  = $this->request->getPost('role_ids') ?? [];

        $userId = $this->userModel->insert([
            'username'   => trim(strtolower((string) $this->request->getPost('username'))),
            'email'      => trim((string) $this->request->getPost('email')),
            'password'   => (string) $this->request->getPost('password'),
            'full_name'  => trim((string) $this->request->getPost('full_name')),
            'shift'      => (string) $this->request->getPost('shift'),
            'branch_id'  => ($branchId !== '' && $branchId !== null) ? (int) $branchId : null,
            'is_active'  => ($isActive !== null && $isActive !== '') ? (int) $isActive : 1,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ], true);

        if ($userId && is_array($roleIds)) {
            $this->userModel->syncRoles((int) $userId, $roleIds, $actorId);
        }

        if ($this->request->isAJAX()) {
            session()->setFlashdata('success', ld('App.user_added'));
            return $this->response->setJSON([
                'status'   => 'ok',
                'message'  => ld('App.user_added'),
                'redirect' => base_url('setup/users/list'),
            ]);
        }

        return redirect()->to('setup/users/list')->with('success', ld('App.user_added'));
    }

    /** GET /setup/users/list/edit/{id} */
    public function edit(int $id)
    {
        $user = $this->userModel->getUserWithRoles($id);
        if (! $user) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("User ID $id not found");
        }

        $roles       = $this->roleModel->getActiveRoles();
        $branches    = $this->branchModel->getActiveBranches();
        $userRoleIds = array_map('intval', array_column($user['roles'], 'id'));

        if ($this->request->isAJAX()) {
            return view('setup/users/form_modal', [
                'user'        => $user,
                'roles'       => $roles,
                'branches'    => $branches,
                'userRoleIds' => $userRoleIds,
            ]);
        }

        return view('setup/users/form', array_merge($this->viewData, [
            'user'        => $user,
            'roles'       => $roles,
            'branches'    => $branches,
            'userRoleIds' => $userRoleIds,
        ]));
    }

    /** POST /setup/users/list/update/{id} */
    public function update(int $id)
    {
        $user = $this->userModel->getUserWithRoles($id);
        if (! $user) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("User ID $id not found");
        }

        $rules = [
            'username'  => "required|min_length[3]|max_length[50]|is_unique[pms_users.username,id,{$id}]",
            'email'     => "required|valid_email|is_unique[pms_users.email,id,{$id}]",
            'full_name' => 'required|max_length[150]',
            'shift'     => 'required|in_list[morning,afternoon,night]',
        ];

        $newPass = (string) $this->request->getPost('password');
        if ($newPass !== '') {
            $rules['password'] = 'min_length[6]';
        }

        if (! $this->validate($rules)) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON([
                    'status' => 'error',
                    'errors' => $this->validator->getErrors(),
                ]);
            }
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $actorId  = (int) session('pms_user_id');
        $isActive = $this->request->getPost('is_active');
        $newState = ($isActive !== null && $isActive !== '') ? (int) $isActive : (int) $user['is_active'];

        // Cegah menonaktifkan akun sendiri
        if ($id === $actorId && $newState === 0) {
            return $this->errorResponse('Anda tidak dapat menonaktifkan akun yang sedang digunakan.');
        }

        // Cegah menonaktifkan superadmin aktif terakhir
        if ($newState === 0 && $user['is_superadmin'] && $this->userModel->countActiveSuperadmins($id) === 0) {
            return $this->errorResponse('Tidak dapat menonaktifkan satu-satunya Superadmin yang aktif.');
        }

        // Cek apakah role dikirim dari form, dan cegah mencabut role superadmin terakhir
        $rolesSubmitted = $this->request->getPost('roles_submitted');
        $roleIds        = array_map('intval', (array) ($this->request->getPost('role_ids') ?? []));

        if ($rolesSubmitted) {
            $superRoleIds = array_map(
                'intval',
                array_column(
                    $this->roleModel->where('is_superadmin', 1)->where('is_active', 1)->findAll(),
                    'id'
                )
            );
            $stillSuper = ! empty(array_intersect($roleIds, $superRoleIds));
            if ($user['is_superadmin'] && ! $stillSuper && $this->userModel->countActiveSuperadmins($id) === 0) {
                return $this->errorResponse('Tidak dapat mencabut role Superadmin dari satu-satunya Superadmin aktif.');
            }
        }

        $branchId = $this->request->getPost('branch_id');

        $data = [
            'username'   => trim(strtolower((string) $this->request->getPost('username'))),
            'email'      => trim((string) $this->request->getPost('email')),
            'full_name'  => trim((string) $this->request->getPost('full_name')),
            'shift'      => (string) $this->request->getPost('shift'),
            'branch_id'  => ($branchId !== '' && $branchId !== null) ? (int) $branchId : null,
            'is_active'  => $newState,
            'updated_by' => $actorId ?: null,
        ];

        if ($newPass !== '') {
            $data['password'] = $newPass;
        }

        $this->userModel->update($id, $data);

        if ($rolesSubmitted) {
            $this->userModel->syncRoles($id, $roleIds, $actorId ?: null);
        }

        if ($this->request->isAJAX()) {
            session()->setFlashdata('success', ld('App.user_updated'));
            return $this->response->setJSON([
                'status'   => 'ok',
                'message'  => ld('App.user_updated'),
                'redirect' => base_url('setup/users/list'),
            ]);
        }

        return redirect()->to('setup/users/list')->with('success', ld('App.user_updated'));
    }

    /** POST /setup/users/list/delete/{id} */
    public function delete(int $id)
    {
        $user = $this->userModel->getUserWithRoles($id);
        if (! $user) {
            return $this->errorResponse('User tidak ditemukan.');
        }

        $actorId = (int) session('pms_user_id');
        if ($id === $actorId) {
            return $this->errorResponse('Anda tidak dapat menghapus akun yang sedang login.');
        }

        if ($user['is_superadmin'] && $this->userModel->countActiveSuperadmins($id) === 0) {
            return $this->errorResponse('Tidak dapat menghapus satu-satunya Superadmin aktif.');
        }

        $this->userModel->update($id, ['deleted_by' => $actorId ?: null]);
        $this->userModel->delete($id);

        if ($this->request->isAJAX()) {
            session()->setFlashdata('success', ld('App.user_deleted'));
            return $this->response->setJSON(['status' => 'ok', 'message' => ld('App.user_deleted')]);
        }

        return redirect()->to('setup/users/list')->with('success', ld('App.user_deleted'));
    }

    /** POST /setup/users/list/toggle/{id} */
    public function toggle(int $id)
    {
        $user = $this->userModel->getUserWithRoles($id);
        if (! $user) {
            return $this->errorResponse('User tidak ditemukan.');
        }

        $actorId  = (int) session('pms_user_id');
        $newState = $user['is_active'] ? 0 : 1;

        if ($id === $actorId && $newState === 0) {
            return $this->errorResponse('Anda tidak dapat menonaktifkan akun yang sedang login.');
        }

        if ($newState === 0 && $user['is_superadmin'] && $this->userModel->countActiveSuperadmins($id) === 0) {
            return $this->errorResponse('Tidak dapat menonaktifkan satu-satunya Superadmin aktif.');
        }

        $this->userModel->update($id, [
            'is_active'  => $newState,
            'updated_by' => $actorId ?: null,
        ]);

        if ($this->request->isAJAX()) {
            session()->setFlashdata('success', ld('App.status_updated'));
            return $this->response->setJSON(['status' => 'ok', 'message' => ld('App.status_updated')]);
        }

        return redirect()->back()->with('success', ld('App.status_updated'));
    }

    private function errorResponse(string $message)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(422)->setJSON([
                'status'  => 'error',
                'message' => $message,
                'errors'  => ['general' => $message],
            ]);
        }

        return redirect()->back()->with('error', $message);
    }
}
