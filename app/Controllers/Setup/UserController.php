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
        $canAllBranches = $this->canAccessAllBranches();
        $scopedBranch   = $this->getScopedBranchId();
        $maxManageLevel = $this->getMaxManageableRoleLevel();
        $search         = trim((string) $this->request->getGet('q'));
        $roleFilter     = (int) $this->request->getGet('role_id');
        $branchFilter   = $canAllBranches ? (int) $this->request->getGet('branch_id') : (int) ($scopedBranch ?? 0);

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

        // 1. Property scope: Admin Property & Staff are strictly locked to their own property
        if (! $canAllBranches) {
            if ($scopedBranch !== null) {
                $builder->where('pms_users.branch_id', $scopedBranch);
            } else {
                $builder->where('pms_users.id', (int) session('pms_user_id'));
            }
        } elseif ($branchFilter > 0) {
            $builder->where('pms_users.branch_id', $branchFilter);
        }

        // 2. Role hierarchy visibility: hide any user whose role level is above what the current actor can manage
        //    - Admin OnePMS (80): hides SuperAdmin (100)
        //    - Admin Property (50): hides Admin OnePMS (80) & SuperAdmin (100)
        //    - Staff (<50): hides Admin Property (50), Admin OnePMS (80) & SuperAdmin (100)
        if ($maxManageLevel < PmsRoleModel::LEVEL_SUPERADMIN) {
            $hasRoleLevel = \Config\Database::connect()->fieldExists('role_level', 'pms_roles');
            if ($hasRoleLevel) {
                $builder->where(
                    "pms_users.id NOT IN (SELECT ur_hi.user_id FROM pms_user_roles ur_hi JOIN pms_roles r_hi ON r_hi.id = ur_hi.role_id WHERE ur_hi.revoked_at IS NULL AND r_hi.deleted_at IS NULL AND (r_hi.role_level > {$maxManageLevel} OR r_hi.is_superadmin = 1))",
                    null,
                    false
                );
            } else {
                $builder->where(
                    'pms_users.id NOT IN (SELECT ur_hi.user_id FROM pms_user_roles ur_hi JOIN pms_roles r_hi ON r_hi.id = ur_hi.role_id WHERE ur_hi.revoked_at IS NULL AND r_hi.is_superadmin = 1)',
                    null,
                    false
                );
            }
        }

        $users = $builder->paginate(15);
        $users = $this->userModel->attachRolesToUsers($users);

        return view('setup/users/index', array_merge($this->viewData, [
            'users'                   => $users,
            'pager'                   => $this->userModel->pager,
            'search'                  => $search,
            'roleFilter'              => $roleFilter,
            'branchFilter'            => $branchFilter,
            'roles'                   => $this->getAssignableRoles(),
            'branches'                => $this->getAllowedBranches(),
            'scoped_branch'           => $this->viewData['active_branch'] ?? null,
            'can_access_all_branches' => $canAllBranches,
        ]));
    }

    /** GET /setup/users/list/create */
    public function create()
    {
        $canAllBranches = $this->canAccessAllBranches();
        $roles          = $this->getAssignableRoles();
        $branches       = $this->getAllowedBranches();
        $scopedBranch   = $this->viewData['active_branch'] ?? null;

        if ($this->request->isAJAX()) {
            return view('setup/users/form_modal', [
                'user'                    => null,
                'roles'                   => $roles,
                'branches'                => $branches,
                'userRoleIds'             => [],
                'is_superadmin'           => ! empty($this->viewData['is_superadmin']),
                'can_access_all_branches' => $canAllBranches,
                'scoped_branch'           => $scopedBranch,
            ]);
        }

        return view('setup/users/form', array_merge($this->viewData, [
            'user'                    => null,
            'roles'                   => $roles,
            'branches'                => $branches,
            'userRoleIds'             => [],
            'can_access_all_branches' => $canAllBranches,
            'scoped_branch'           => $scopedBranch,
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

        $canAllBranches = $this->canAccessAllBranches();
        $actorId        = session('pms_user_id');
        $isActive       = $this->request->getPost('is_active');
        $branchId       = $this->request->getPost('branch_id');
        $rawRoleIds     = array_values(array_unique(array_filter(array_map('intval', (array) ($this->request->getPost('role_ids') ?? [])))));
        $roleIds        = $this->filterAssignableRoleIds($rawRoleIds);

        if (count($roleIds) !== count($rawRoleIds)) {
            return $this->errorResponse(pms_t('Anda tidak memiliki izin memberikan role yang lebih tinggi dari level Anda.', 'You are not permitted to assign roles above your privilege tier.'));
        }

        // Enforce locked property/branch for Admin Property & Staff
        if (! $canAllBranches) {
            $resolvedBranchId = $this->getScopedBranchId();
        } else {
            $resolvedBranchId = ($branchId !== '' && $branchId !== null) ? (int) $branchId : null;
        }

        $userId = $this->userModel->insert([
            'username'   => trim(strtolower((string) $this->request->getPost('username'))),
            'email'      => trim((string) $this->request->getPost('email')),
            'password'   => (string) $this->request->getPost('password'),
            'full_name'  => trim((string) $this->request->getPost('full_name')),
            'shift'      => (string) $this->request->getPost('shift'),
            'branch_id'  => $resolvedBranchId,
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

        if ($this->isProtectedAccount($user)) {
            $msg = pms_t('Akun Super Administrator dan akun yang sedang aktif login tidak dapat diubah.', 'Super Administrator accounts and the currently logged-in account cannot be modified.');
            if ($this->request->isAJAX()) {
                return '<div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold text-center">' . esc($msg) . '</div>';
            }
            return redirect()->to('setup/users/list')->with('error', $msg);
        }

        if (! $this->canManageUser($user)) {
            $msg = pms_t('Anda tidak memiliki akses ke user dari properti lain.', 'You do not have permission to access users from another property.');
            if ($this->request->isAJAX()) {
                return '<div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold text-center">' . esc($msg) . '</div>';
            }
            return redirect()->to('setup/users/list')->with('error', $msg);
        }

        $canAllBranches = $this->canAccessAllBranches();
        $roles          = $this->getAssignableRoles();
        $branches       = $this->getAllowedBranches();
        $scopedBranch   = $this->viewData['active_branch'] ?? null;
        $userRoleIds    = array_map('intval', array_column($user['roles'], 'id'));

        if ($this->request->isAJAX()) {
            return view('setup/users/form_modal', [
                'user'                    => $user,
                'roles'                   => $roles,
                'branches'                => $branches,
                'userRoleIds'             => $userRoleIds,
                'is_superadmin'           => ! empty($this->viewData['is_superadmin']),
                'can_access_all_branches' => $canAllBranches,
                'scoped_branch'           => $scopedBranch,
            ]);
        }

        return view('setup/users/form', array_merge($this->viewData, [
            'user'                    => $user,
            'roles'                   => $roles,
            'branches'                => $branches,
            'userRoleIds'             => $userRoleIds,
            'can_access_all_branches' => $canAllBranches,
            'scoped_branch'           => $scopedBranch,
        ]));
    }

    /** POST /setup/users/list/update/{id} */
    public function update(int $id)
    {
        $user = $this->userModel->getUserWithRoles($id);
        if (! $user) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound("User ID $id not found");
        }

        if ($this->isProtectedAccount($user)) {
            return $this->errorResponse(pms_t('Akun Super Administrator dan akun yang sedang aktif login tidak dapat diubah.', 'Super Administrator accounts and the currently logged-in account cannot be modified.'));
        }

        if (! $this->canManageUser($user)) {
            return $this->errorResponse(pms_t('Anda tidak memiliki akses untuk mengubah user dari properti lain.', 'You do not have permission to modify users from another property.'));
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

        // Cek apakah role dikirim dari form, dan cegah mencabut role superadmin terakhir / eskalasi role
        $canAllBranches = $this->canAccessAllBranches();
        $rolesSubmitted = $this->request->getPost('roles_submitted');
        $rawRoleIds     = array_values(array_unique(array_filter(array_map('intval', (array) ($this->request->getPost('role_ids') ?? [])))));
        $roleIds        = $this->filterAssignableRoleIds($rawRoleIds);

        if ($rolesSubmitted && count($roleIds) !== count($rawRoleIds)) {
            return $this->errorResponse(pms_t('Anda tidak memiliki izin memberikan role yang lebih tinggi dari level Anda.', 'You are not permitted to assign roles above your privilege tier.'));
        }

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
        if (! $canAllBranches) {
            $resolvedBranchId = $this->getScopedBranchId();
        } else {
            $resolvedBranchId = ($branchId !== '' && $branchId !== null) ? (int) $branchId : null;
        }

        $data = [
            'username'   => trim(strtolower((string) $this->request->getPost('username'))),
            'email'      => trim((string) $this->request->getPost('email')),
            'full_name'  => trim((string) $this->request->getPost('full_name')),
            'shift'      => (string) $this->request->getPost('shift'),
            'branch_id'  => $resolvedBranchId,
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

        if ($this->isProtectedAccount($user)) {
            return $this->errorResponse(pms_t('Akun Super Administrator dan akun yang sedang aktif login tidak dapat dihapus.', 'Super Administrator accounts and the currently logged-in account cannot be deleted.'));
        }

        if (! $this->canManageUser($user)) {
            return $this->errorResponse(pms_t('Anda tidak memiliki akses untuk menghapus user dari properti lain.', 'You do not have permission to delete users from another property.'));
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

        if ($this->isProtectedAccount($user)) {
            return $this->errorResponse(pms_t('Status akun Super Administrator dan akun yang sedang aktif login tidak dapat diubah.', 'Status of Super Administrator accounts and the currently logged-in account cannot be modified.'));
        }

        if (! $this->canManageUser($user)) {
            return $this->errorResponse(pms_t('Anda tidak memiliki akses untuk mengubah status user dari properti lain.', 'You do not have permission to change status of users from another property.'));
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

    /**
     * SuperAdmin accounts and the currently logged-in active account cannot be edited, toggled, or deleted.
     */
    private function isProtectedAccount(array $targetUser): bool
    {
        if ((int) ($targetUser['id'] ?? 0) === (int) session('pms_user_id')) {
            return true;
        }

        return ! empty($targetUser['is_superadmin'])
            || (int) ($targetUser['role_level'] ?? 0) >= PmsRoleModel::LEVEL_SUPERADMIN;
    }

    /**
     * Check whether the currently logged-in actor is permitted to view/edit/delete the target user.
     * - SuperAdmin (100): can manage everyone across all properties.
     * - Admin OnePMS (80): can manage all properties, ONLY users with role_level <= 80 (CANNOT touch SuperAdmin).
     * - Admin Property (50): locked to own property, ONLY users with role_level <= 50 (CANNOT touch Admin OnePMS or SuperAdmin).
     * - Staff (<50): locked to own property, ONLY users with role_level < 50.
     */
    private function canManageUser(array $targetUser): bool
    {
        if (! empty($this->viewData['is_superadmin'])) {
            return true;
        }

        $maxManage   = $this->getMaxManageableRoleLevel();
        $targetLevel = (int) ($targetUser['role_level'] ?? PmsRoleModel::LEVEL_STAFF);
        if (! empty($targetUser['is_superadmin']) || $targetLevel > $maxManage) {
            return false;
        }

        if (! $this->canAccessAllBranches()) {
            $scopedBranch = $this->getScopedBranchId();
            if ($scopedBranch === null) {
                return (int) ($targetUser['id'] ?? 0) === (int) session('pms_user_id');
            }
            return (int) ($targetUser['branch_id'] ?? 0) === $scopedBranch;
        }

        return true;
    }

    /**
     * Return branches visible to the current user:
     * - SuperAdmin (100) & Admin OnePMS (80): all active branches.
     * - Admin Property (50) & Staff (10): locked to their own active branch.
     */
    private function getAllowedBranches(): array
    {
        if ($this->canAccessAllBranches()) {
            return $this->branchModel->getActiveBranches();
        }
        $activeBranch = $this->viewData['active_branch'] ?? null;

        return $activeBranch ? [$activeBranch] : [];
    }

    /**
     * Return roles assignable by the current user (strictly <= actor's max manageable level):
     * - SuperAdmin (100): all roles.
     * - Admin OnePMS (80): excludes SuperAdmin (100).
     * - Admin Property (50): excludes Admin OnePMS (80) & SuperAdmin (100).
     */
    private function getAssignableRoles(): array
    {
        $roles = $this->roleModel->getActiveRoles();
        if (! empty($this->viewData['is_superadmin'])) {
            return $roles;
        }

        $maxManage = $this->getMaxManageableRoleLevel();
        return array_values(array_filter($roles, static function ($r) use ($maxManage) {
            return empty($r['is_superadmin']) && PmsRoleModel::resolveRoleLevel($r) <= $maxManage;
        }));
    }

    /**
     * Strip any unauthorized role IDs above the actor's manageable level.
     */
    private function filterAssignableRoleIds(array $roleIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $roleIds), static fn ($v) => $v > 0)));
        if (! empty($this->viewData['is_superadmin'])) {
            return $ids;
        }
        $allowedIds = array_map('intval', array_column($this->getAssignableRoles(), 'id'));

        return array_values(array_intersect($ids, $allowedIds));
    }
}
