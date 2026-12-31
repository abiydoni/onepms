<?php

namespace App\Models;

class PmsPermissionModel extends PmsBaseModel
{
    protected $table            = 'pms_permissions';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;

    protected $allowedFields = [
        'role_id', 'module_id', 'sub_menu_id', 'menu_item_id',
        'can_view', 'can_create', 'can_edit', 'can_delete', 'can_export',
        'created_by', 'updated_by',
    ];

    protected $beforeInsert = ['setCreatedBy'];
    protected $beforeUpdate = ['setUpdatedBy'];

    /**
     * Cek apakah role memiliki akses ke target tertentu.
     */
    public function hasAccess(
        int $roleId,
        ?int $moduleId = null,
        ?int $subMenuId = null,
        ?int $itemId = null,
        string $action = 'can_view'
    ): bool {
        $builder = $this->db->table($this->table)->where('role_id', $roleId);

        if ($itemId !== null) {
            $builder->where('menu_item_id', $itemId);
        } elseif ($subMenuId !== null) {
            $builder->where('sub_menu_id', $subMenuId);
        } elseif ($moduleId !== null) {
            $builder->where('module_id', $moduleId);
        }

        $row = $builder->get()->getRowArray();
        return $row && ! empty($row[$action]);
    }

    /**
     * Ambil semua permission untuk 1 role.
     */
    public function getPermissionsByRole(int $roleId): array
    {
        return $this->where('role_id', $roleId)->findAll();
    }

    /**
     * Ambil semua permission sekaligus untuk beberapa role ID (batch query).
     */
    public function getPermissionsForRoleIds(array $roleIds): array
    {
        if (empty($roleIds)) {
            return [];
        }

        return $this->db->table($this->table)
                        ->whereIn('role_id', $roleIds)
                        ->get()->getResultArray();
    }

    /**
     * Ambil permission lengkap dengan nama menu item.
     */
    public function getDetailedByRole(int $roleId): array
    {
        return $this->select('
                pms_permissions.*,
                pms_modules.module_key,    pms_modules.name_en as module_name,
                pms_sub_menus.sub_key,     pms_sub_menus.name_en as sub_name,
                pms_menu_items.item_key,   pms_menu_items.name_en as item_name
            ')
            ->join('pms_modules',    'pms_modules.id = pms_permissions.module_id',       'left')
            ->join('pms_sub_menus',  'pms_sub_menus.id = pms_permissions.sub_menu_id',   'left')
            ->join('pms_menu_items', 'pms_menu_items.id = pms_permissions.menu_item_id', 'left')
            ->where('pms_permissions.role_id', $roleId)
            ->findAll();
    }

    /**
     * Bulk replace permission untuk 1 role dalam transaksi DB.
     * Hanya menyimpan baris yang minimal punya 1 hak aktif agar tabel tetap ringkas.
     */
    public function syncPermissions(int $roleId, array $permissions, ?int $actorId = null): bool
    {
        $this->db->transStart();

        $this->db->table($this->table)->where('role_id', $roleId)->delete();

        $now  = date('Y-m-d H:i:s');
        $rows = [];

        foreach ($permissions as $perm) {
            $hasAny = ! empty($perm['can_view'])
                   || ! empty($perm['can_create'])
                   || ! empty($perm['can_edit'])
                   || ! empty($perm['can_delete'])
                   || ! empty($perm['can_export']);

            if (! $hasAny) {
                continue;
            }

            $rows[] = [
                'role_id'      => $roleId,
                'module_id'    => $perm['module_id'] ?? null,
                'sub_menu_id'  => $perm['sub_menu_id'] ?? null,
                'menu_item_id' => $perm['menu_item_id'] ?? null,
                'can_view'     => (int) ($perm['can_view'] ?? 0),
                'can_create'   => (int) ($perm['can_create'] ?? 0),
                'can_edit'     => (int) ($perm['can_edit'] ?? 0),
                'can_delete'   => (int) ($perm['can_delete'] ?? 0),
                'can_export'   => (int) ($perm['can_export'] ?? 0),
                'created_by'   => $actorId,
                'updated_by'   => $actorId,
                'created_at'   => $now,
                'updated_at'   => $now,
            ];
        }

        if (! empty($rows)) {
            $this->db->table($this->table)->insertBatch($rows);
        }

        $this->db->transComplete();

        return $this->db->transStatus();
    }

    /**
     * Definisi standar hak akses (Hotel PMS standard) per role_key.
     * Format flags: ['v' => 0/1, 'c' => 0/1, 'e' => 0/1, 'd' => 0/1, 'x' => 0/1]
     *
     * Aturan:
     * - 'modules'   : module_key => flags (berlaku ke seluruh sub-menu & item dalam modul)
     * - 'sub_menus' : sub_key    => flags (berlaku ke sub-menu & seluruh item di dalamnya)
     * - 'items'     : item_key   => flags (override khusus level menu item)
     */
    public static function getStandardRolePresets(): array
    {
        $full   = ['v' => 1, 'c' => 1, 'e' => 1, 'd' => 1, 'x' => 1];
        $view   = ['v' => 1, 'c' => 0, 'e' => 0, 'd' => 0, 'x' => 0];
        $viewX  = ['v' => 1, 'c' => 0, 'e' => 0, 'd' => 0, 'x' => 1];
        $ops    = ['v' => 1, 'c' => 1, 'e' => 1, 'd' => 0, 'x' => 0];
        $opsX   = ['v' => 1, 'c' => 1, 'e' => 1, 'd' => 0, 'x' => 1];
        $edit   = ['v' => 1, 'c' => 0, 'e' => 1, 'd' => 0, 'x' => 0];
        $editX  = ['v' => 1, 'c' => 0, 'e' => 1, 'd' => 0, 'x' => 1];

        return [
            // =============================================================
            // 1. EXECUTIVE & IT
            // =============================================================
            'superadmin' => [
                'all' => $full,
            ],

            'admin_onepms' => [
                'all' => $full,
            ],

            'admin_property' => [
                'all'               => $full,
                'exclude_sub_menus' => ['system', 'system_log'],
                'exclude_items'     => ['error_logs_info'],
            ],

            'it_manager' => [ // IT Manager
                'modules' => [
                    'setup' => $full,
                    'info'  => $full,
                ],
                'sub_menus' => [
                    'billboard' => $view,
                    'statistics'=> $view,
                    'audit_log' => $viewX,
                    'daily'     => $view,
                ],
            ],

            'it_staff' => [ // IT Staff / IT Support
                'modules' => [
                    'info' => $view,
                ],
                'sub_menus' => [
                    'billboard'  => $view,
                    'users'      => $ops,
                    'system'     => $ops,
                    'audit_log'  => $view,
                    'work_order' => $ops,
                ],
            ],

            'manager' => [ // General Manager (GM)
                'modules' => [
                    'dashboard'    => $viewX,
                    'front_office' => $viewX,
                    'housekeeping' => $viewX,
                    'fnb'          => $viewX,
                    'sales'        => $viewX,
                    'engineering'  => $viewX,
                    'hrd'          => $viewX,
                    'accounting'   => $viewX,
                    'reports'      => $viewX,
                    'info'         => $view,
                ],
                'items' => [
                    'journal_approve' => $editX,
                    'po_approval'     => $editX,
                ],
            ],

            'om' => [ // Operations Manager (OM)
                'modules' => [
                    'dashboard'    => $viewX,
                    'front_office' => $opsX,
                    'housekeeping' => $opsX,
                    'fnb'          => $opsX,
                    'sales'        => $viewX,
                    'engineering'  => $opsX,
                    'reports'      => $viewX,
                    'info'         => $view,
                ],
            ],

            // =============================================================
            // 2. FRONT OFFICE (FO)
            // =============================================================
            'fom' => [ // Front Office Manager (FOM)
                'modules' => [
                    'front_office' => $full,
                ],
                'sub_menus' => [
                    'billboard'    => $view,
                    'statistics'   => $viewX,
                    'charts'       => $viewX,
                    'agenda'       => $view,
                    'hk_status'    => $edit,
                    'room_type'    => $ops,
                    'rate_master'  => $ops,
                    'guest_master' => $ops,
                    'daily'        => $viewX,
                    'monthly'      => $viewX,
                    'app_info'     => $view,
                    'help'         => $view,
                ],
            ],

            'fo_spv' => [ // Front Office Supervisor / Duty Manager
                'modules' => [
                    'front_office' => $opsX,
                ],
                'sub_menus' => [
                    'billboard'    => $view,
                    'statistics'   => $view,
                    'charts'       => $view,
                    'agenda'       => $view,
                    'hk_status'    => $edit,
                    'guest_master' => $ops,
                    'daily'        => $viewX,
                    'app_info'     => $view,
                    'help'         => $view,
                ],
            ],

            'front_desk' => [ // Front Desk Agent (FDA)
                'sub_menus' => [
                    'billboard'    => $view,
                    'statistics'   => $view,
                    'agenda'       => $view,
                    'reservation'  => $ops,
                    'check_in'     => $ops,
                    'cashier'      => $ops,
                    'group_ci'     => $ops,
                    'hk_status'    => $view,
                    'guest_master' => $ops,
                    'daily'        => $view,
                    'app_info'     => $view,
                    'help'         => $view,
                ],
            ],

            'reservation' => [ // Reservation Staff
                'sub_menus' => [
                    'billboard'    => $view,
                    'statistics'   => $view,
                    'reservation'  => $opsX,
                    'guest_master' => $ops,
                    'daily'        => $viewX,
                    'app_info'     => $view,
                    'help'         => $view,
                ],
                'items' => [
                    'arrival_list' => $view,
                ],
            ],

            'fo_cashier' => [ // Front Office Cashier
                'sub_menus' => [
                    'billboard' => $view,
                    'cashier'   => $opsX,
                    'daily'     => $viewX,
                    'app_info'  => $view,
                    'help'      => $view,
                ],
                'items' => [
                    'in_house_ci'    => $view,
                    'checked_out_ci' => $edit,
                ],
            ],

            'night_auditor' => [ // Night Auditor (NA)
                'sub_menus' => [
                    'billboard'   => $view,
                    'statistics'  => $view,
                    'charts'      => $view,
                    'cashier'     => $editX,
                    'night_audit' => $opsX,
                    'daily'       => $viewX,
                    'audit_log'   => $viewX,
                    'app_info'    => $view,
                    'help'        => $view,
                ],
                'items' => [
                    'reservation_list' => $view,
                    'in_house_res'     => $view,
                    'arrival_list'     => $view,
                    'in_house_ci'      => $view,
                    'checked_out_ci'   => $view,
                ],
            ],

            // =============================================================
            // 3. HOUSEKEEPING (HK)
            // =============================================================
            'ehk' => [ // Executive Housekeeper (EHK)
                'modules' => [
                    'housekeeping' => $full,
                ],
                'sub_menus' => [
                    'billboard'  => $view,
                    'statistics' => $view,
                    'room_type'  => $ops,
                    'room_info'  => $ops,
                    'daily'      => $viewX,
                    'monthly'    => $viewX,
                    'app_info'   => $view,
                    'help'       => $view,
                ],
            ],

            'hk_spv' => [ // Housekeeping Supervisor
                'modules' => [
                    'housekeeping' => $opsX,
                ],
                'sub_menus' => [
                    'billboard' => $view,
                    'daily'     => $view,
                    'app_info'  => $view,
                    'help'      => $view,
                ],
                'items' => [
                    'room_statistics' => $view,
                ],
            ],

            'housekeeping' => [ // Room Attendant / HK Staff
                'sub_menus' => [
                    'hk_status' => $edit,
                    'linen'     => $ops,
                    'app_info'  => $view,
                    'help'      => $view,
                ],
                'items' => [
                    'hotel_news'      => $view,
                    'policy_update'   => $view,
                    'room_statistics' => $view,
                    'task_list'       => $edit,
                ],
            ],

            // =============================================================
            // 4. FOOD & BEVERAGE (F&B)
            // =============================================================
            'fbm' => [ // F&B Manager (FBM)
                'modules' => [
                    'fnb' => $full,
                ],
                'sub_menus' => [
                    'billboard'  => $view,
                    'statistics' => $viewX,
                    'charts'     => $viewX,
                    'daily'      => $viewX,
                    'monthly'    => $viewX,
                    'app_info'   => $view,
                    'help'       => $view,
                ],
            ],

            'fb_spv' => [ // F&B Supervisor / Captain
                'modules' => [
                    'fnb' => $opsX,
                ],
                'sub_menus' => [
                    'billboard' => $view,
                    'daily'     => $viewX,
                    'app_info'  => $view,
                    'help'      => $view,
                ],
            ],

            'fnb_staff' => [ // F&B Service / POS Cashier
                'sub_menus' => [
                    'pos'      => $opsX,
                    'fnb_menu' => $view,
                    'app_info' => $view,
                    'help'     => $view,
                ],
                'items' => [
                    'hotel_news'    => $view,
                    'policy_update' => $view,
                    'kitchen_queue' => $view,
                ],
            ],

            'chef' => [ // Executive Chef
                'sub_menus' => [
                    'billboard' => $view,
                    'fnb_menu'  => $full,
                    'kitchen'   => $full,
                    'fnb_stock' => $full,
                    'daily'     => $viewX,
                    'monthly'   => $viewX,
                    'app_info'  => $view,
                    'help'      => $view,
                ],
                'items' => [
                    'requisition' => $opsX,
                ],
            ],

            'sous_chef' => [ // Sous Chef (Second Layer Chef)
                'sub_menus' => [
                    'billboard' => $view,
                    'fnb_menu'  => $ops,
                    'kitchen'   => $ops,
                    'fnb_stock' => $ops,
                    'daily'     => $view,
                    'app_info'  => $view,
                    'help'      => $view,
                ],
                'items' => [
                    'requisition' => $ops,
                ],
            ],

            'cdp' => [ // Chef de Partie (CDP) / Kitchen SPV
                'sub_menus' => [
                    'fnb_menu'  => $view,
                    'kitchen'   => $ops,
                    'fnb_stock' => $ops,
                    'app_info'  => $view,
                    'help'      => $view,
                ],
                'items' => [
                    'hotel_news'  => $view,
                    'requisition' => $ops,
                ],
            ],

            'cook' => [ // Cook / Kitchen Staff
                'sub_menus' => [
                    'fnb_menu' => $view,
                    'kitchen'  => $edit,
                    'app_info' => $view,
                    'help'     => $view,
                ],
                'items' => [
                    'hotel_news'    => $view,
                    'policy_update' => $view,
                ],
            ],

            // =============================================================
            // 5. SALES & MARKETING
            // =============================================================
            'dosm' => [ // Director of Sales & Marketing (DOSM)
                'modules' => [
                    'sales' => $full,
                ],
                'sub_menus' => [
                    'billboard'    => $view,
                    'statistics'   => $viewX,
                    'charts'       => $viewX,
                    'rate_master'  => $ops,
                    'room_type'    => $view,
                    'meeting_room' => $ops,
                    'guest_master' => $ops,
                    'daily'        => $viewX,
                    'monthly'      => $viewX,
                    'app_info'     => $view,
                    'help'         => $view,
                ],
                'items' => [
                    'new_reservation'  => $ops,
                    'reservation_list' => $viewX,
                    'group_booking'    => $opsX,
                ],
            ],

            'sales_staff' => [ // Sales Executive (SE)
                'modules' => [
                    'sales' => $opsX,
                ],
                'sub_menus' => [
                    'billboard'    => $view,
                    'statistics'   => $view,
                    'charts'       => $view,
                    'meeting_room' => $view,
                    'daily'        => $viewX,
                    'monthly'      => $viewX,
                    'app_info'     => $view,
                    'help'         => $view,
                ],
                'items' => [
                    'new_reservation'  => $ops,
                    'reservation_list' => $viewX,
                    'group_booking'    => $opsX,
                ],
            ],

            // =============================================================
            // 6. ENGINEERING
            // =============================================================
            'chief_eng' => [ // Chief Engineer (CE)
                'modules' => [
                    'engineering' => $full,
                ],
                'sub_menus' => [
                    'billboard' => $view,
                    'daily'     => $viewX,
                    'monthly'   => $viewX,
                    'app_info'  => $view,
                    'help'      => $view,
                ],
                'items' => [
                    'room_status_map' => $edit,
                    'ooo_ooi_rooms'   => $edit,
                    'requisition'     => $ops,
                ],
            ],

            'eng_spv' => [ // Engineering Supervisor (ENG SPV)
                'modules' => [
                    'engineering' => $opsX,
                ],
                'sub_menus' => [
                    'billboard' => $view,
                    'daily'     => $view,
                    'app_info'  => $view,
                    'help'      => $view,
                ],
                'items' => [
                    'room_status_map' => $edit,
                    'ooo_ooi_rooms'   => $edit,
                    'requisition'     => $ops,
                ],
            ],

            'engineering_staff' => [ // Engineering Staff / Technician
                'modules' => [
                    'engineering' => $ops,
                ],
                'sub_menus' => [
                    'app_info' => $view,
                    'help'     => $view,
                ],
                'items' => [
                    'hotel_news'      => $view,
                    'policy_update'   => $view,
                    'room_status_map' => $edit,
                ],
            ],

            // =============================================================
            // 7. HRD
            // =============================================================
            'hrm' => [ // HR Manager (HRM)
                'modules' => [
                    'hrd' => $full,
                ],
                'sub_menus' => [
                    'billboard'     => $view,
                    'agenda'        => $ops,
                    'employee_data' => $full,
                    'monthly'       => $viewX,
                    'app_info'      => $view,
                    'help'          => $view,
                ],
            ],

            'hrd_staff' => [ // HRD Staff / Admin HR
                'sub_menus' => [
                    'billboard'     => $view,
                    'agenda'        => $view,
                    'employee'      => $ops,
                    'attendance'    => $ops,
                    'leave'         => $ops,
                    'employee_data' => $ops,
                    'monthly'       => $viewX,
                    'app_info'      => $view,
                    'help'          => $view,
                ],
            ],

            // =============================================================
            // 8. ACCOUNTING & FINANCE
            // =============================================================
            'ca' => [ // Chief Accountant (CA) / Financial Controller
                'modules' => [
                    'accounting' => $full,
                    'reports'    => $viewX,
                ],
                'sub_menus' => [
                    'billboard'     => $view,
                    'statistics'    => $viewX,
                    'charts'        => $viewX,
                    'finance_setup' => $full,
                    'night_audit'   => $viewX,
                    'cashier'       => $viewX,
                    'app_info'      => $view,
                    'help'          => $view,
                ],
            ],

            'accountant' => [ // Bookkeeper (BK) / General Accountant
                'sub_menus' => [
                    'billboard'        => $view,
                    'statistics'       => $view,
                    'charts'           => $view,
                    'coa'              => $ops,
                    'journal'          => $opsX,
                    'ledger'           => $viewX,
                    'financial'        => $viewX,
                    'income_audit'     => $viewX,
                    'ar'               => $viewX,
                    'ap'               => $viewX,
                    'finance_setup'    => $ops,
                    'daily'            => $viewX,
                    'monthly'          => $viewX,
                    'financial_report' => $viewX,
                    'app_info'         => $view,
                    'help'             => $view,
                ],
            ],

            'auditor' => [ // Income Auditor (IA)
                'sub_menus' => [
                    'billboard'        => $view,
                    'statistics'       => $viewX,
                    'charts'           => $viewX,
                    'cashier'          => $viewX,
                    'night_audit'      => $viewX,
                    'income_audit'     => $opsX,
                    'daily'            => $viewX,
                    'monthly'          => $viewX,
                    'financial_report' => $viewX,
                    'audit_log'        => $viewX,
                    'app_info'         => $view,
                    'help'             => $view,
                ],
                'items' => [
                    'reservation_list' => $view,
                    'in_house_res'     => $view,
                    'arrival_list'     => $view,
                    'in_house_ci'      => $view,
                    'checked_out_ci'   => $view,
                    'journal_list'     => $viewX,
                    'general_ledger'   => $viewX,
                    'trial_balance'    => $viewX,
                ],
            ],

            'ar_staff' => [ // Account Receivable (AR)
                'sub_menus' => [
                    'billboard'        => $view,
                    'ar'               => $opsX,
                    'cashier'          => $viewX,
                    'daily'            => $viewX,
                    'monthly'          => $viewX,
                    'financial_report' => $viewX,
                    'app_info'         => $view,
                    'help'             => $view,
                ],
                'items' => [
                    'journal_list' => $view,
                ],
            ],

            'ap_staff' => [ // Account Payable (AP)
                'sub_menus' => [
                    'billboard'        => $view,
                    'ap'               => $opsX,
                    'purchasing'       => $viewX,
                    'monthly'          => $viewX,
                    'financial_report' => $viewX,
                    'app_info'         => $view,
                    'help'             => $view,
                ],
                'items' => [
                    'journal_list' => $view,
                ],
            ],

            'gc_staff' => [ // General Cashier (GC)
                'sub_menus' => [
                    'billboard'        => $view,
                    'gen_cashier'      => $opsX,
                    'cashier'          => $viewX,
                    'daily'            => $viewX,
                    'financial_report' => $viewX,
                    'app_info'         => $view,
                    'help'             => $view,
                ],
                'items' => [
                    'ar_payment'      => $viewX,
                    'payment_voucher' => $viewX,
                    'cash_flow'       => $viewX,
                ],
            ],

            'purchasing' => [ // Purchasing Officer
                'sub_menus' => [
                    'billboard'  => $view,
                    'purchasing' => $opsX,
                    'inventory'  => $view,
                    'daily'      => $view,
                    'app_info'   => $view,
                    'help'       => $view,
                ],
                'items' => [
                    'requisition'      => $opsX,
                    'vendor_list'      => $ops,
                    'purchase_invoice' => $view,
                ],
            ],

            'storekeeper' => [ // Storekeeper (Store)
                'sub_menus' => [
                    'billboard'    => $view,
                    'warehouse'    => $opsX,
                    'inventory'    => $opsX,
                    'fnb_stock'    => $view,
                    'hk_inventory' => $view,
                    'daily'        => $view,
                    'app_info'     => $view,
                    'help'         => $view,
                ],
            ],

            'receiving' => [ // Receiving Clerk
                'sub_menus' => [
                    'billboard'  => $view,
                    'inventory'  => $ops,
                    'purchasing' => $view,
                    'daily'      => $view,
                    'app_info'   => $view,
                    'help'       => $view,
                ],
                'items' => [
                    'receiving_list'   => $opsX,
                    'store_list'       => $view,
                    'requisition'      => $view,
                    'purchase_invoice' => $ops,
                    'vendor_list'      => $view,
                ],
            ],
        ];
    }

    /**
     * Terapkan standar permission untuk 1 role berdasarkan role_key (atau is_superadmin).
     * Mengembalikan jumlah baris permission yang disimpan.
     */
    public function applyStandardPreset(int $roleId, ?int $actorId = null): int
    {
        $role = $this->db->table('pms_roles')->where('id', $roleId)->get()->getRowArray();
        if (! $role) {
            return 0;
        }

        $presets = self::getStandardRolePresets();
        $roleKey = $role['role_key'];
        if (! empty($role['is_superadmin'])) {
            $preset = $presets['superadmin'];
        } elseif (isset($presets[$roleKey])) {
            $preset = $presets[$roleKey];
        } else {
            return 0;
        }

        $modules = $this->db->table('pms_modules')->where('is_active', 1)->where('deleted_at', null)->get()->getResultArray();
        $subs    = $this->db->table('pms_sub_menus')->where('is_active', 1)->where('deleted_at', null)->get()->getResultArray();
        $items   = $this->db->table('pms_menu_items')->where('is_active', 1)->where('deleted_at', null)->get()->getResultArray();

        $subsByMod  = [];
        foreach ($subs as $s) {
            $subsByMod[(int) $s['module_id']][] = $s;
        }

        $itemsBySub = [];
        foreach ($items as $i) {
            $itemsBySub[(int) $i['sub_menu_id']][] = $i;
        }

        $permissions = [];
        $toRow = static fn (?int $modId, ?int $subId, ?int $itemId, array $f): array => [
            'module_id'    => $modId,
            'sub_menu_id'  => $subId,
            'menu_item_id' => $itemId,
            'can_view'     => (int) ($f['v'] ?? 0),
            'can_create'   => (int) ($f['c'] ?? 0),
            'can_edit'     => (int) ($f['e'] ?? 0),
            'can_delete'   => (int) ($f['d'] ?? 0),
            'can_export'   => (int) ($f['x'] ?? 0),
        ];

        $allFlag         = $preset['all'] ?? null;
        $modPresets      = $preset['modules'] ?? [];
        $subPresets      = $preset['sub_menus'] ?? [];
        $itemPresets     = $preset['items'] ?? [];
        $excludeSubMenus = array_flip($preset['exclude_sub_menus'] ?? []);
        $excludeItems    = array_flip($preset['exclude_items'] ?? []);

        foreach ($modules as $mod) {
            $modId   = (int) $mod['id'];
            $modFlag = $allFlag ?? ($modPresets[$mod['module_key']] ?? null);

            // Check if any sub-menu/item inside this module is explicitly excluded
            $hasExcludedInMod = false;
            foreach ($subsByMod[$modId] ?? [] as $chkSub) {
                if (isset($excludeSubMenus[$chkSub['sub_key']])) {
                    $hasExcludedInMod = true;
                    break;
                }
                foreach ($itemsBySub[(int) $chkSub['id']] ?? [] as $chkItem) {
                    if (isset($excludeItems[$chkItem['item_key']])) {
                        $hasExcludedInMod = true;
                        break 2;
                    }
                }
            }

            // Hanya centang level Modul jika seluruh modul memang diizinkan tanpa pengecualian
            if ($modFlag !== null && ! $hasExcludedInMod) {
                $permissions[] = $toRow($modId, null, null, $modFlag);
            }

            foreach ($subsByMod[$modId] ?? [] as $sub) {
                if (isset($excludeSubMenus[$sub['sub_key']])) {
                    continue;
                }

                $subId   = (int) $sub['id'];
                $subFlag = $subPresets[$sub['sub_key']] ?? $modFlag;

                $hasExcludedInSub = false;
                foreach ($itemsBySub[$subId] ?? [] as $chkItem) {
                    if (isset($excludeItems[$chkItem['item_key']])) {
                        $hasExcludedInSub = true;
                        break;
                    }
                }

                // Hanya centang level Sub-Menu jika seluruh sub-menu memang diizinkan tanpa pengecualian
                if ($subFlag !== null && ! $hasExcludedInSub) {
                    $permissions[] = $toRow(null, $subId, null, $subFlag);
                }

                foreach ($itemsBySub[$subId] ?? [] as $item) {
                    if (isset($excludeItems[$item['item_key']])) {
                        continue;
                    }

                    $itemId   = (int) $item['id'];
                    $itemFlag = $itemPresets[$item['item_key']] ?? $subFlag;

                    if ($itemFlag !== null) {
                        $permissions[] = $toRow(null, null, $itemId, $itemFlag);
                    }
                }
            }
        }

        $this->syncPermissions($roleId, $permissions, $actorId);

        return count($permissions);
    }

    /**
     * Terapkan standar permission ke semua role standar yang tersedia di database.
     */
    public function applyAllStandardPresets(?int $actorId = null): int
    {
        $roles = $this->db->table('pms_roles')->where('deleted_at', null)->get()->getResultArray();
        $total = 0;

        foreach ($roles as $role) {
            $total += $this->applyStandardPreset((int) $role['id'], $actorId);
        }

        return $total;
    }
}
