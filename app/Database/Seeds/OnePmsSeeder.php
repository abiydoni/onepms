<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * OnePmsSeeder
 *
 * Consolidated master seeder untuk OnePMS.
 * Jalankan: php spark db:seed OnePmsSeeder
 */
class OnePmsSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $this->seedModules($now);
        $this->seedSubMenus($now);
        $this->seedMenuItems($now);
        $this->seedRoles($now);
        $this->seedStandardPermissions();
        $this->seedRoomMaster();
        $this->seedAccountingMaster();
        $this->seedCompanyMaster($now);
        $this->seedUsers($now);
        $this->seedHousekeepingMaster($now);
        $this->seedFnbMaster($now);
        $this->seedRebateMaster($now);
        $this->seedSecurityMaster($now);
    }

    private function seedModules(string $now): void
    {
        $modules = [
            ['module_key' => 'dashboard', 'name_id' => 'Dasbor', 'name_en' => 'Dashboard', 'icon' => 'cil-speedometer', 'sort_order' => 1, 'is_active' => 1],
            ['module_key' => 'front_office', 'name_id' => 'Front Office', 'name_en' => 'Front Office', 'icon' => 'cil-building', 'sort_order' => 2, 'is_active' => 1],
            ['module_key' => 'housekeeping', 'name_id' => 'Tata Graha', 'name_en' => 'Housekeeping', 'icon' => 'cil-house', 'sort_order' => 3, 'is_active' => 1],
            ['module_key' => 'fnb', 'name_id' => 'F&B', 'name_en' => 'F&B', 'icon' => 'cil-restaurant', 'sort_order' => 4, 'is_active' => 1],
            ['module_key' => 'sales', 'name_id' => 'Penjualan', 'name_en' => 'Sales', 'icon' => 'cil-bullhorn', 'sort_order' => 5, 'is_active' => 1],
            ['module_key' => 'engineering', 'name_id' => 'Teknik', 'name_en' => 'Engineering', 'icon' => 'cil-cog', 'sort_order' => 6, 'is_active' => 1],
            ['module_key' => 'hrd', 'name_id' => 'HRD', 'name_en' => 'HRD', 'icon' => 'cil-people', 'sort_order' => 7, 'is_active' => 1],
            ['module_key' => 'accounting', 'name_id' => 'Akuntansi', 'name_en' => 'Accounting', 'icon' => 'cil-bank', 'sort_order' => 8, 'is_active' => 1],
            ['module_key' => 'reports', 'name_id' => 'Laporan', 'name_en' => 'Reports', 'icon' => 'cil-chart-line', 'sort_order' => 9, 'is_active' => 1],
            ['module_key' => 'setup', 'name_id' => 'Pengaturan', 'name_en' => 'Settings', 'icon' => 'cil-options', 'sort_order' => 10, 'is_active' => 1],
            ['module_key' => 'info', 'name_id' => 'Informasi', 'name_en' => 'Info', 'icon' => 'cil-info', 'sort_order' => 11, 'is_active' => 1],
        ];

        foreach ($modules as $row) {
            $exists = $this->db->table('pms_modules')->where('module_key', $row['module_key'])->get()->getRowArray();
            if (!$exists) {
                $this->db->table('pms_modules')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    private function seedSubMenus(string $now): void
    {
        $moduleMap = array_column(
            $this->db->table('pms_modules')->select('id, module_key')->get()->getResultArray(),
            'id',
            'module_key'
        );

        $subMenus = [
            ['module_key' => 'dashboard', 'sub_key' => 'billboard', 'name_id' => 'Billboard', 'name_en' => 'Billboard', 'icon' => 'cil-lightbulb', 'color' => 'blue', 'route' => null, 'sort_order' => 1, 'is_active' => 1],
            ['module_key' => 'dashboard', 'sub_key' => 'statistics', 'name_id' => 'Statistik', 'name_en' => 'Statistics', 'icon' => 'cil-chart-line', 'color' => 'emerald', 'route' => null, 'sort_order' => 2, 'is_active' => 1],
            ['module_key' => 'dashboard', 'sub_key' => 'charts', 'name_id' => 'Grafik', 'name_en' => 'Charts', 'icon' => 'cil-graph', 'color' => 'purple', 'route' => null, 'sort_order' => 3, 'is_active' => 1],
            ['module_key' => 'dashboard', 'sub_key' => 'achievement', 'name_id' => 'Pencapaian', 'name_en' => 'Achievement', 'icon' => 'cil-badge', 'color' => 'orange', 'route' => null, 'sort_order' => 4, 'is_active' => 1],
            ['module_key' => 'dashboard', 'sub_key' => 'agenda', 'name_id' => 'Agenda', 'name_en' => 'Agenda', 'icon' => 'cil-calendar', 'color' => 'rose', 'route' => null, 'sort_order' => 5, 'is_active' => 1],
            ['module_key' => 'front_office', 'sub_key' => 'reservation', 'name_id' => 'Reservasi', 'name_en' => 'Reservation', 'icon' => 'cil-calendar-check', 'color' => 'blue', 'route' => null, 'sort_order' => 1, 'is_active' => 1],
            ['module_key' => 'front_office', 'sub_key' => 'check_in', 'name_id' => 'Check In', 'name_en' => 'Check In', 'icon' => 'cil-user-follow', 'color' => 'blue', 'route' => null, 'sort_order' => 2, 'is_active' => 1],
            ['module_key' => 'front_office', 'sub_key' => 'cashier', 'name_id' => 'Kasir', 'name_en' => 'Cashier', 'icon' => 'cil-money', 'color' => 'emerald', 'route' => null, 'sort_order' => 3, 'is_active' => 1],
            ['module_key' => 'front_office', 'sub_key' => 'group_ci', 'name_id' => 'Group CI', 'name_en' => 'Group CI', 'icon' => 'cil-people', 'color' => 'purple', 'route' => null, 'sort_order' => 4, 'is_active' => 1],
            ['module_key' => 'front_office', 'sub_key' => 'night_audit', 'name_id' => 'Night Audit', 'name_en' => 'Night Audit', 'icon' => 'cil-moon', 'color' => 'slate', 'route' => null, 'sort_order' => 5, 'is_active' => 1],
            ['module_key' => 'housekeeping', 'sub_key' => 'hk_status', 'name_id' => 'Status HK', 'name_en' => 'HK Status', 'icon' => 'cil-house', 'color' => 'orange', 'route' => null, 'sort_order' => 1, 'is_active' => 1],
            ['module_key' => 'housekeeping', 'sub_key' => 'hk_task', 'name_id' => 'Tugas HK', 'name_en' => 'HK Task', 'icon' => 'cil-task', 'color' => 'blue', 'route' => null, 'sort_order' => 2, 'is_active' => 1],
            ['module_key' => 'housekeeping', 'sub_key' => 'hk_inventory', 'name_id' => 'Inventori', 'name_en' => 'Inventory', 'icon' => 'cil-storage', 'color' => 'emerald', 'route' => null, 'sort_order' => 3, 'is_active' => 1],
            ['module_key' => 'housekeeping', 'sub_key' => 'linen', 'name_id' => 'Linen', 'name_en' => 'Linen', 'icon' => 'cil-layers', 'color' => 'purple', 'route' => null, 'sort_order' => 4, 'is_active' => 1],
            ['module_key' => 'fnb', 'sub_key' => 'pos', 'name_id' => 'POS', 'name_en' => 'POS', 'icon' => 'cil-fastfood', 'color' => 'orange', 'route' => null, 'sort_order' => 1, 'is_active' => 1],
            ['module_key' => 'fnb', 'sub_key' => 'fnb_menu', 'name_id' => 'Menu', 'name_en' => 'Menu', 'icon' => 'cil-list', 'color' => 'blue', 'route' => null, 'sort_order' => 2, 'is_active' => 1],
            ['module_key' => 'fnb', 'sub_key' => 'kitchen', 'name_id' => 'Dapur', 'name_en' => 'Kitchen', 'icon' => 'cil-restaurant', 'color' => 'rose', 'route' => null, 'sort_order' => 3, 'is_active' => 1],
            ['module_key' => 'fnb', 'sub_key' => 'fnb_stock', 'name_id' => 'Stok', 'name_en' => 'Stock', 'icon' => 'cil-cart', 'color' => 'emerald', 'route' => null, 'sort_order' => 4, 'is_active' => 1],
            ['module_key' => 'sales', 'sub_key' => 'leads', 'name_id' => 'Prospek', 'name_en' => 'Leads', 'icon' => 'cil-bullhorn', 'color' => 'blue', 'route' => null, 'sort_order' => 1, 'is_active' => 1],
            ['module_key' => 'sales', 'sub_key' => 'customer', 'name_id' => 'Pelanggan', 'name_en' => 'Customer', 'icon' => 'cil-user', 'color' => 'purple', 'route' => null, 'sort_order' => 2, 'is_active' => 1],
            ['module_key' => 'sales', 'sub_key' => 'contract', 'name_id' => 'Kontrak', 'name_en' => 'Contract', 'icon' => 'cil-file', 'color' => 'emerald', 'route' => null, 'sort_order' => 3, 'is_active' => 1],
            ['module_key' => 'sales', 'sub_key' => 'event', 'name_id' => 'Event', 'name_en' => 'Event', 'icon' => 'cil-star', 'color' => 'orange', 'route' => null, 'sort_order' => 4, 'is_active' => 1],
            ['module_key' => 'engineering', 'sub_key' => 'work_order', 'name_id' => 'Work Order', 'name_en' => 'Work Order', 'icon' => 'cil-settings', 'color' => 'slate', 'route' => null, 'sort_order' => 1, 'is_active' => 1],
            ['module_key' => 'engineering', 'sub_key' => 'maintenance', 'name_id' => 'Pemeliharaan', 'name_en' => 'Maintenance', 'icon' => 'cil-cog', 'color' => 'blue', 'route' => null, 'sort_order' => 2, 'is_active' => 1],
            ['module_key' => 'engineering', 'sub_key' => 'energy', 'name_id' => 'Energi', 'name_en' => 'Energy', 'icon' => 'cil-bolt', 'color' => 'yellow', 'route' => null, 'sort_order' => 3, 'is_active' => 1],
            ['module_key' => 'engineering', 'sub_key' => 'asset', 'name_id' => 'Aset', 'name_en' => 'Asset', 'icon' => 'cil-tag', 'color' => 'emerald', 'route' => null, 'sort_order' => 4, 'is_active' => 1],
            ['module_key' => 'hrd', 'sub_key' => 'employee', 'name_id' => 'Karyawan', 'name_en' => 'Employee', 'icon' => 'cil-people', 'color' => 'blue', 'route' => null, 'sort_order' => 1, 'is_active' => 1],
            ['module_key' => 'hrd', 'sub_key' => 'attendance', 'name_id' => 'Absensi', 'name_en' => 'Attendance', 'icon' => 'cil-clock', 'color' => 'orange', 'route' => null, 'sort_order' => 2, 'is_active' => 1],
            ['module_key' => 'hrd', 'sub_key' => 'payroll', 'name_id' => 'Penggajian', 'name_en' => 'Payroll', 'icon' => 'cil-bank', 'color' => 'emerald', 'route' => null, 'sort_order' => 3, 'is_active' => 1],
            ['module_key' => 'hrd', 'sub_key' => 'leave', 'name_id' => 'Cuti', 'name_en' => 'Leave', 'icon' => 'cil-exit-to-app', 'color' => 'rose', 'route' => null, 'sort_order' => 4, 'is_active' => 1],
            ['module_key' => 'accounting', 'sub_key' => 'warehouse', 'name_id' => 'Gudang', 'name_en' => 'Warehouse', 'icon' => 'cil-storage', 'color' => 'slate', 'route' => null, 'sort_order' => 1, 'is_active' => 1],
            ['module_key' => 'accounting', 'sub_key' => 'inventory', 'name_id' => 'Inventori', 'name_en' => 'Inventory', 'icon' => 'cil-list-rich', 'color' => 'blue', 'route' => null, 'sort_order' => 2, 'is_active' => 1],
            ['module_key' => 'accounting', 'sub_key' => 'purchasing', 'name_id' => 'Pembelian', 'name_en' => 'Purchasing', 'icon' => 'cil-cart', 'color' => 'emerald', 'route' => null, 'sort_order' => 3, 'is_active' => 1],
            ['module_key' => 'accounting', 'sub_key' => 'ar', 'name_id' => 'Piutang (AR)', 'name_en' => 'Account Receivable', 'icon' => 'cil-user-follow', 'color' => 'orange', 'route' => null, 'sort_order' => 4, 'is_active' => 1],
            ['module_key' => 'accounting', 'sub_key' => 'ap', 'name_id' => 'Hutang (AP)', 'name_en' => 'Account Payable', 'icon' => 'cil-user-unfollow', 'color' => 'rose', 'route' => null, 'sort_order' => 5, 'is_active' => 1],
            ['module_key' => 'accounting', 'sub_key' => 'gen_cashier', 'name_id' => 'Kasir Umum', 'name_en' => 'Gen. Cashier', 'icon' => 'cil-bank', 'color' => 'blue', 'route' => null, 'sort_order' => 6, 'is_active' => 1],
            ['module_key' => 'accounting', 'sub_key' => 'income_audit', 'name_id' => 'Audit Pendapatan', 'name_en' => 'Income Auditor', 'icon' => 'cil-check-alt', 'color' => 'emerald', 'route' => null, 'sort_order' => 7, 'is_active' => 1],
            ['module_key' => 'accounting', 'sub_key' => 'coa', 'name_id' => 'COA', 'name_en' => 'COA', 'icon' => 'cil-list-numbered', 'color' => 'slate', 'route' => null, 'sort_order' => 8, 'is_active' => 1],
            ['module_key' => 'accounting', 'sub_key' => 'journal', 'name_id' => 'Jurnal', 'name_en' => 'Journal', 'icon' => 'cil-book', 'color' => 'blue', 'route' => null, 'sort_order' => 9, 'is_active' => 1],
            ['module_key' => 'accounting', 'sub_key' => 'ledger', 'name_id' => 'Buku Besar', 'name_en' => 'Ledger', 'icon' => 'cil-library', 'color' => 'purple', 'route' => null, 'sort_order' => 10, 'is_active' => 1],
            ['module_key' => 'accounting', 'sub_key' => 'financial', 'name_id' => 'Laporan Keuangan', 'name_en' => 'Financial', 'icon' => 'cil-chart-pie', 'color' => 'emerald', 'route' => null, 'sort_order' => 11, 'is_active' => 1],
            ['module_key' => 'reports', 'sub_key' => 'daily', 'name_id' => 'Harian', 'name_en' => 'Daily', 'icon' => 'cil-calendar', 'color' => 'blue', 'route' => null, 'sort_order' => 1, 'is_active' => 1],
            ['module_key' => 'reports', 'sub_key' => 'monthly', 'name_id' => 'Bulanan', 'name_en' => 'Monthly', 'icon' => 'cil-history', 'color' => 'orange', 'route' => null, 'sort_order' => 2, 'is_active' => 1],
            ['module_key' => 'reports', 'sub_key' => 'financial_report', 'name_id' => 'Keuangan', 'name_en' => 'Financial', 'icon' => 'cil-chart-line', 'color' => 'emerald', 'route' => null, 'sort_order' => 3, 'is_active' => 1],
            ['module_key' => 'reports', 'sub_key' => 'audit_log', 'name_id' => 'Log Audit', 'name_en' => 'Audit Log', 'icon' => 'cil-shield-alt', 'color' => 'slate', 'route' => null, 'sort_order' => 4, 'is_active' => 1],
            ['module_key' => 'setup', 'sub_key' => 'company', 'name_id' => 'Perusahaan', 'name_en' => 'Company', 'icon' => 'cil-building', 'color' => 'blue', 'route' => null, 'sort_order' => 1, 'is_active' => 1],
            ['module_key' => 'setup', 'sub_key' => 'branch', 'name_id' => 'Cabang', 'name_en' => 'Branch', 'icon' => 'cil-map', 'color' => 'emerald', 'route' => null, 'sort_order' => 2, 'is_active' => 1],
            ['module_key' => 'setup', 'sub_key' => 'users', 'name_id' => 'Pengguna', 'name_en' => 'Users', 'icon' => 'cil-user-follow', 'color' => 'purple', 'route' => null, 'sort_order' => 3, 'is_active' => 1],
            ['module_key' => 'setup', 'sub_key' => 'room_type', 'name_id' => 'Tipe Kamar', 'name_en' => 'Room Type', 'icon' => 'cil-room', 'color' => 'cyan', 'route' => null, 'sort_order' => 4, 'is_active' => 1],
            ['module_key' => 'setup', 'sub_key' => 'room_info', 'name_id' => 'Info Kamar', 'name_en' => 'Room Info', 'icon' => 'cil-house', 'color' => 'emerald', 'route' => null, 'sort_order' => 5, 'is_active' => 1],
            ['module_key' => 'setup', 'sub_key' => 'meeting_room', 'name_id' => 'Ruang Meeting', 'name_en' => 'Meeting Room', 'icon' => 'cil-people', 'color' => 'purple', 'route' => null, 'sort_order' => 6, 'is_active' => 1],
            ['module_key' => 'setup', 'sub_key' => 'employee_data', 'name_id' => 'Data Karyawan', 'name_en' => 'Employee Data', 'icon' => 'cil-user-follow', 'color' => 'orange', 'route' => null, 'sort_order' => 7, 'is_active' => 1],
            ['module_key' => 'setup', 'sub_key' => 'guest_master', 'name_id' => 'Master Tamu', 'name_en' => 'Guest Master', 'icon' => 'cil-address-book', 'color' => 'cyan', 'route' => null, 'sort_order' => 8, 'is_active' => 1],
            ['module_key' => 'setup', 'sub_key' => 'rate_master', 'name_id' => 'Master Tarif', 'name_en' => 'Rate Master', 'icon' => 'cil-tags', 'color' => 'rose', 'route' => null, 'sort_order' => 9, 'is_active' => 1],
            ['module_key' => 'setup', 'sub_key' => 'finance_setup', 'name_id' => 'Pengaturan Keuangan', 'name_en' => 'Finance Setup', 'icon' => 'cil-bank', 'color' => 'emerald', 'route' => null, 'sort_order' => 10, 'is_active' => 1],
            ['module_key' => 'setup', 'sub_key' => 'system', 'name_id' => 'Sistem', 'name_en' => 'System', 'icon' => 'cil-options', 'color' => 'slate', 'route' => null, 'sort_order' => 11, 'is_active' => 1],
            ['module_key' => 'info', 'sub_key' => 'app_info', 'name_id' => 'Info Aplikasi', 'name_en' => 'App Info', 'icon' => 'cil-info', 'color' => 'blue', 'route' => null, 'sort_order' => 1, 'is_active' => 1],
            ['module_key' => 'info', 'sub_key' => 'help', 'name_id' => 'Bantuan', 'name_en' => 'Help', 'icon' => 'cil-chat-bubble', 'color' => 'emerald', 'route' => null, 'sort_order' => 2, 'is_active' => 1],
            ['module_key' => 'info', 'sub_key' => 'changelog', 'name_id' => 'Catatan Rilis', 'name_en' => 'Change Log', 'icon' => 'cil-history', 'color' => 'orange', 'route' => null, 'sort_order' => 3, 'is_active' => 1],
            ['module_key' => 'info', 'sub_key' => 'system_log', 'name_id' => 'Log Sistem', 'name_en' => 'System Log', 'icon' => 'cil-shield-alt', 'color' => 'rose', 'route' => null, 'sort_order' => 4, 'is_active' => 1],
            ['module_key' => 'info', 'sub_key' => 'license', 'name_id' => 'Info Lisensi', 'name_en' => 'License Info', 'icon' => 'cil-lock-locked', 'color' => 'slate', 'route' => null, 'sort_order' => 5, 'is_active' => 1],
        ];

        foreach ($subMenus as $row) {
            $moduleId = $moduleMap[$row['module_key']] ?? null;
            if (!$moduleId) {
                continue;
            }
            unset($row['module_key']);
            $exists = $this->db->table('pms_sub_menus')
                ->where('module_id', $moduleId)
                ->where('sub_key', $row['sub_key'])
                ->get()->getRowArray();
            if (!$exists) {
                $this->db->table('pms_sub_menus')->insert(array_merge($row, [
                    'module_id'  => $moduleId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }
    }

    private function seedMenuItems(string $now): void
    {
        $subMap = array_column(
            $this->db->table('pms_sub_menus')->select('id, sub_key')->get()->getResultArray(),
            'id',
            'sub_key'
        );

        $items = [
            ['sub_key' => 'billboard', 'item_key' => 'hotel_news', 'name_id' => 'Berita Hotel', 'name_en' => 'Hotel News', 'icon' => 'cil-notes', 'route' => 'dashboard/hotel-news', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'billboard', 'item_key' => 'global_event', 'name_id' => 'Event Global', 'name_en' => 'Global Event', 'icon' => 'cil-star', 'route' => 'dashboard/global-event', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'billboard', 'item_key' => 'policy_update', 'name_id' => 'Update Kebijakan', 'name_en' => 'Policy Update', 'icon' => 'cil-shield-alt', 'route' => 'dashboard/policy-update', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'statistics', 'item_key' => 'room_statistics', 'name_id' => 'Statistik Kamar', 'name_en' => 'Room Statistics', 'icon' => 'cil-bed', 'route' => 'dashboard/room-statistics', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'statistics', 'item_key' => 'revenue_stats', 'name_id' => 'Statistik Pendapatan', 'name_en' => 'Revenue Stats', 'icon' => 'cil-money', 'route' => 'dashboard/revenue-stats', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'statistics', 'item_key' => 'occupancy_rate', 'name_id' => 'Tingkat Hunian', 'name_en' => 'Occupancy Rate', 'icon' => 'cil-chart-pie', 'route' => 'dashboard/occupancy-rate', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'charts', 'item_key' => 'daily_chart', 'name_id' => 'Grafik Harian', 'name_en' => 'Daily Chart', 'icon' => 'cil-graph', 'route' => 'dashboard/daily-chart', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'charts', 'item_key' => 'monthly_trend', 'name_id' => 'Tren Bulanan', 'name_en' => 'Monthly Trend', 'icon' => 'cil-history', 'route' => 'dashboard/monthly-trend', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'reservation', 'item_key' => 'new_reservation', 'name_id' => 'Reservasi Baru', 'name_en' => 'New Reservation', 'icon' => 'cil-plus', 'route' => 'front-office/reservation?tab=new', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'reservation', 'item_key' => 'reservation_list', 'name_id' => 'Daftar Reservasi', 'name_en' => 'Reservation List', 'icon' => 'cil-list', 'route' => 'front-office/reservation?tab=list', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'reservation', 'item_key' => 'group_booking', 'name_id' => 'Booking Grup', 'name_en' => 'Group Booking', 'icon' => 'cil-people', 'route' => 'front-office/reservation?tab=group', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'reservation', 'item_key' => 'cancelled', 'name_id' => 'Dibatalkan', 'name_en' => 'Cancelled', 'icon' => 'cil-x-circle', 'route' => 'front-office/reservation?tab=cancelled', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'check_in', 'item_key' => 'arrival_list', 'name_id' => 'Daftar Kedatangan', 'name_en' => 'Arrival List', 'icon' => 'cil-list', 'route' => 'front-office/check-in?tab=arrival', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'check_in', 'item_key' => 'in_house_ci', 'name_id' => 'In House', 'name_en' => 'In House', 'icon' => 'cil-home', 'route' => 'front-office/check-in?tab=inhouse', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'check_in', 'item_key' => 'checked_out_ci', 'name_id' => 'Sudah Keluar', 'name_en' => 'Checked Out', 'icon' => 'cil-account-logout', 'route' => 'front-office/check-in?tab=out', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'check_in', 'item_key' => 'walk_in', 'name_id' => 'Walk In', 'name_en' => 'Walk In', 'icon' => 'cil-plus', 'route' => 'front-office/check-in?tab=walkin', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'check_in', 'item_key' => 'room_assignment', 'name_id' => 'Penugasan Kamar', 'name_en' => 'Room Assignment', 'icon' => 'cil-bed', 'route' => 'front-office/check-in?tab=assignment', 'sort_order' => 5, 'is_active' => 1],
            ['sub_key' => 'cashier', 'item_key' => 'in_house_cashier', 'name_id' => 'Dalam Kamar', 'name_en' => 'In House', 'icon' => 'cil-money', 'route' => 'front-office/folio', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'cashier', 'item_key' => 'checked_out_cash', 'name_id' => 'Sudah Keluar', 'name_en' => 'Checked Out', 'icon' => 'cil-check-alt', 'route' => 'front-office/cashier?tab=out', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'cashier', 'item_key' => 'group_folio', 'name_id' => 'Folio Grup', 'name_en' => 'Group Folio', 'icon' => 'cil-group', 'route' => 'front-office/cashier?tab=group', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'cashier', 'item_key' => 'find_folio', 'name_id' => 'Cari Folio', 'name_en' => 'Find Folio', 'icon' => 'cil-magnifying-glass', 'route' => 'front-office/cashier?tab=find', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'cashier', 'item_key' => 'billing_details', 'name_id' => 'Detail Tagihan', 'name_en' => 'Billing Details', 'icon' => 'cil-description', 'route' => 'front-office/cashier?tab=billing', 'sort_order' => 5, 'is_active' => 1],
            ['sub_key' => 'hk_status', 'item_key' => 'room_status_map', 'name_id' => 'Peta Status Kamar', 'name_en' => 'Room Status Map', 'icon' => 'cil-house', 'route' => 'housekeeping/status?tab=map', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'hk_status', 'item_key' => 'dirty_rooms', 'name_id' => 'Kamar Kotor', 'name_en' => 'Dirty Rooms', 'icon' => 'cil-x', 'route' => 'housekeeping/status?tab=dirty', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'hk_status', 'item_key' => 'clean_rooms', 'name_id' => 'Kamar Bersih', 'name_en' => 'Clean Rooms', 'icon' => 'cil-check', 'route' => 'housekeeping/status?tab=clean', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'hk_status', 'item_key' => 'status_log', 'name_id' => 'Log Status', 'name_en' => 'Status Log', 'icon' => 'cil-history', 'route' => 'housekeeping/status?tab=log', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'rate_master', 'item_key' => 'rate_plans_breakdowns', 'name_id' => 'Rate Plan & Breakdown', 'name_en' => 'Rate Plan & Breakdown', 'icon' => 'cil-layers', 'route' => 'setup/room/rates', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'rate_master', 'item_key' => 'package_breakdown', 'name_id' => 'Master Breakdown', 'name_en' => 'Package Breakdowns', 'icon' => 'cil-gift', 'route' => 'setup/package-breakdown', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'rate_master', 'item_key' => 'room_rate', 'name_id' => 'Tarif Kamar', 'name_en' => 'Room Rate', 'icon' => 'cil-money', 'route' => 'setup/room-rate', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'rate_master', 'item_key' => 'extra_charge', 'name_id' => 'Biaya Tambahan', 'name_en' => 'Extra Charge', 'icon' => 'cil-plus', 'route' => 'setup/extra-charge', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'system', 'item_key' => 'menu_manager', 'name_id' => 'Manajer Menu', 'name_en' => 'Menu Manager', 'icon' => 'cil-list', 'route' => 'setup/system?tab=menu', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'system', 'item_key' => 'localization', 'name_id' => 'Lokalisasi', 'name_en' => 'Localization', 'icon' => 'cil-language', 'route' => 'setup/system?tab=lang', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'system', 'item_key' => 'system_logs', 'name_id' => 'Log Sistem', 'name_en' => 'System Logs', 'icon' => 'cil-notes', 'route' => 'setup/system?tab=logs', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'system', 'item_key' => 'backup_restore', 'name_id' => 'Backup & Restore', 'name_en' => 'Backup & Restore', 'icon' => 'cil-storage', 'route' => 'setup/system?tab=backup', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'hk_task', 'item_key' => 'task_list', 'name_id' => 'Daftar Tugas', 'name_en' => 'Task List', 'icon' => 'cil-list', 'route' => 'housekeeping/task-list', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'hk_task', 'item_key' => 'assign_task', 'name_id' => 'Assign Tugas', 'name_en' => 'Assign Task', 'icon' => 'cil-task', 'route' => 'housekeeping/assign-task', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'linen', 'item_key' => 'linen_stock', 'name_id' => 'Stok Linen', 'name_en' => 'Linen Stock', 'icon' => 'cil-layers', 'route' => 'housekeeping/linen-stock', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'linen', 'item_key' => 'linen_laundry', 'name_id' => 'Laundry', 'name_en' => 'Laundry', 'icon' => 'cil-loop', 'route' => 'housekeeping/linen-laundry', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'pos', 'item_key' => 'pos_order', 'name_id' => 'Order POS', 'name_en' => 'POS Order', 'icon' => 'cil-fastfood', 'route' => 'fnb/pos-order', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'pos', 'item_key' => 'pos_table', 'name_id' => 'Manajemen Meja', 'name_en' => 'Table Mgmt', 'icon' => 'cil-grid', 'route' => 'fnb/pos-table', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'pos', 'item_key' => 'pos_history', 'name_id' => 'Riwayat Order', 'name_en' => 'Order History', 'icon' => 'cil-history', 'route' => 'fnb/pos-history', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'fnb_menu', 'item_key' => 'menu_list', 'name_id' => 'Daftar Menu', 'name_en' => 'Menu List', 'icon' => 'cil-list', 'route' => 'fnb/menu-list', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'fnb_menu', 'item_key' => 'menu_category', 'name_id' => 'Kategori Menu', 'name_en' => 'Menu Category', 'icon' => 'cil-tags', 'route' => 'fnb/menu-category', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'kitchen', 'item_key' => 'kitchen_display', 'name_id' => 'Display Dapur', 'name_en' => 'Kitchen Display', 'icon' => 'cil-restaurant', 'route' => 'fnb/kitchen-display', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'kitchen', 'item_key' => 'kitchen_queue', 'name_id' => 'Antrian Masak', 'name_en' => 'Cooking Queue', 'icon' => 'cil-list', 'route' => 'fnb/kitchen-queue', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'warehouse', 'item_key' => 'store_list', 'name_id' => 'Daftar Gudang', 'name_en' => 'Store List', 'icon' => 'cil-building', 'route' => 'accounting/store-list', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'warehouse', 'item_key' => 'requisition', 'name_id' => 'Permintaan', 'name_en' => 'Requisition', 'icon' => 'cil-file', 'route' => 'accounting/requisition', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'warehouse', 'item_key' => 'stock_opname', 'name_id' => 'Stock Opname', 'name_en' => 'Stock Opname', 'icon' => 'cil-task', 'route' => 'accounting/stock-opname', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'ar', 'item_key' => 'invoice_list', 'name_id' => 'Daftar Invoice', 'name_en' => 'Invoice List', 'icon' => 'cil-list', 'route' => 'accounting/invoice-list', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'ar', 'item_key' => 'outstanding', 'name_id' => 'Belum Dibayar', 'name_en' => 'Outstanding', 'icon' => 'cil-warning', 'route' => 'accounting/outstanding', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'ar', 'item_key' => 'ar_payment', 'name_id' => 'Pembayaran AR', 'name_en' => 'AR Payment', 'icon' => 'cil-money', 'route' => 'accounting/ar-payment', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'ap', 'item_key' => 'purchase_invoice', 'name_id' => 'Invoice Pembelian', 'name_en' => 'Purchase Invoice', 'icon' => 'cil-file', 'route' => 'accounting/purchase-invoice', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'ap', 'item_key' => 'vendor_list', 'name_id' => 'Daftar Vendor', 'name_en' => 'Vendor List', 'icon' => 'cil-people', 'route' => 'accounting/vendor-list', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'ap', 'item_key' => 'payment_voucher', 'name_id' => 'Voucher Bayar', 'name_en' => 'Payment Voucher', 'icon' => 'cil-money', 'route' => 'accounting/payment-voucher', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'coa', 'item_key' => 'coa_list', 'name_id' => 'Daftar COA', 'name_en' => 'COA List', 'icon' => 'cil-list-numbered', 'route' => 'accounting/coa-list', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'coa', 'item_key' => 'coa_groups', 'name_id' => 'Kelompok Akun', 'name_en' => 'COA Groups', 'icon' => 'cil-folder', 'route' => 'accounting/coa-groups', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'journal', 'item_key' => 'journal_entry', 'name_id' => 'Input Jurnal', 'name_en' => 'Journal Entry', 'icon' => 'cil-plus', 'route' => 'accounting/journal-entry', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'journal', 'item_key' => 'journal_list', 'name_id' => 'Daftar Jurnal', 'name_en' => 'Journal List', 'icon' => 'cil-book', 'route' => 'accounting/journal-list', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'journal', 'item_key' => 'journal_approve', 'name_id' => 'Persetujuan', 'name_en' => 'Approval', 'icon' => 'cil-check', 'route' => 'accounting/journal-approve', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'ledger', 'item_key' => 'general_ledger', 'name_id' => 'Buku Besar Umum', 'name_en' => 'General Ledger', 'icon' => 'cil-library', 'route' => 'accounting/general-ledger', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'ledger', 'item_key' => 'trial_balance', 'name_id' => 'Neraca Saldo', 'name_en' => 'Trial Balance', 'icon' => 'cil-balance-scale', 'route' => 'accounting/trial-balance', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'financial', 'item_key' => 'income_statement', 'name_id' => 'Laporan Laba Rugi', 'name_en' => 'Income Statement', 'icon' => 'cil-chart-pie', 'route' => 'accounting/income-statement', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'financial', 'item_key' => 'balance_sheet', 'name_id' => 'Neraca', 'name_en' => 'Balance Sheet', 'icon' => 'cil-notes', 'route' => 'accounting/balance-sheet', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'financial', 'item_key' => 'cash_flow', 'name_id' => 'Arus Kas', 'name_en' => 'Cash Flow', 'icon' => 'cil-money', 'route' => 'accounting/cash-flow', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'room_type', 'item_key' => 'type_list', 'name_id' => 'Daftar Tipe', 'name_en' => 'Type List', 'icon' => 'cil-list', 'route' => 'setup/type-list', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'room_type', 'item_key' => 'bed_type', 'name_id' => 'Tipe Kasur', 'name_en' => 'Bed Type', 'icon' => 'cil-bed', 'route' => 'setup/bed-type', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'room_type', 'item_key' => 'features', 'name_id' => 'Fitur Kamar', 'name_en' => 'Features', 'icon' => 'cil-star', 'route' => 'setup/features', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'users', 'item_key' => 'user_list', 'name_id' => 'Daftar Pengguna', 'name_en' => 'User List', 'icon' => 'cil-people', 'route' => 'setup/users/list', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'users', 'item_key' => 'user_roles', 'name_id' => 'Role Pengguna', 'name_en' => 'User Roles', 'icon' => 'cil-user-follow', 'route' => 'setup/users/roles', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'users', 'item_key' => 'permissions', 'name_id' => 'Hak Akses', 'name_en' => 'Permissions', 'icon' => 'cil-shield-alt', 'route' => 'setup/users/permissions', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'night_audit', 'item_key' => 'run_night_audit', 'name_id' => 'Jalankan Audit', 'name_en' => 'Run Night Audit', 'icon' => 'cil-media-play', 'route' => 'accounting/audit', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'income_audit', 'item_key' => 'view_income_audit', 'name_id' => 'Laporan Audit', 'name_en' => 'Audit Report', 'icon' => 'cil-chart', 'route' => 'accounting/income-audit', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'finance_setup', 'item_key' => 'transaction_types', 'name_id' => 'Tipe Transaksi', 'name_en' => 'Transaction Types', 'icon' => 'cil-list-numbered', 'route' => 'setup/finance/transaction-types', 'sort_order' => 1, 'is_active' => 1],

            // === DASHBOARD (Tambahan) ===
            ['sub_key' => 'achievement', 'item_key' => 'kpi_summary', 'name_id' => 'Ringkasan KPI', 'name_en' => 'KPI Summary', 'icon' => 'cil-speedometer', 'route' => 'dashboard/kpi-summary', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'achievement', 'item_key' => 'revenue_target', 'name_id' => 'Target Pendapatan', 'name_en' => 'Revenue Target', 'icon' => 'cil-chart-line', 'route' => 'dashboard/revenue-target', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'achievement', 'item_key' => 'department_score', 'name_id' => 'Performa Departemen', 'name_en' => 'Department Performance', 'icon' => 'cil-badge', 'route' => 'dashboard/department-score', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'agenda', 'item_key' => 'today_events', 'name_id' => 'Agenda Hari Ini', 'name_en' => 'Today Events', 'icon' => 'cil-calendar', 'route' => 'dashboard/today-events', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'agenda', 'item_key' => 'vip_arrivals', 'name_id' => 'Kedatangan VIP', 'name_en' => 'VIP Arrivals', 'icon' => 'cil-star', 'route' => 'dashboard/vip-arrivals', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'agenda', 'item_key' => 'meeting_schedule', 'name_id' => 'Jadwal Meeting & Banquet', 'name_en' => 'Meeting & Banquet Schedule', 'icon' => 'cil-clock', 'route' => 'dashboard/meeting-schedule', 'sort_order' => 3, 'is_active' => 1],

            // === FRONT OFFICE (Tambahan) ===
            ['sub_key' => 'reservation', 'item_key' => 'guest_profile_fo', 'name_id' => 'Profil Tamu', 'name_en' => 'Guest Profiles', 'icon' => 'cil-address-book', 'route' => 'front-office/guest', 'sort_order' => 5, 'is_active' => 1],
            ['sub_key' => 'reservation', 'item_key' => 'company_profile_fo', 'name_id' => 'Data Company', 'name_en' => 'Company Data', 'icon' => 'cil-building', 'route' => 'front-office/company', 'sort_order' => 6, 'is_active' => 1],
            ['sub_key' => 'group_ci', 'item_key' => 'group_arrival', 'name_id' => 'Kedatangan Grup', 'name_en' => 'Group Arrivals', 'icon' => 'cil-people', 'route' => 'front-office/group-arrival', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'group_ci', 'item_key' => 'group_rooming_list', 'name_id' => 'Rooming List Grup', 'name_en' => 'Group Rooming List', 'icon' => 'cil-list', 'route' => 'front-office/group-rooming-list', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'group_ci', 'item_key' => 'group_check_in', 'name_id' => 'Check-In Grup', 'name_en' => 'Group Check-In', 'icon' => 'cil-user-follow', 'route' => 'front-office/group-check-in', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'group_ci', 'item_key' => 'group_check_out', 'name_id' => 'Check-Out Grup', 'name_en' => 'Group Check-Out', 'icon' => 'cil-account-logout', 'route' => 'front-office/group-check-out', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'night_audit', 'item_key' => 'room_charge_posting', 'name_id' => 'Posting Room Charge', 'name_en' => 'Room Charge Posting', 'icon' => 'cil-calculator', 'route' => 'front-office/room-charge-posting', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'night_audit', 'item_key' => 'audit_checklist', 'name_id' => 'Checklist Night Audit', 'name_en' => 'Night Audit Checklist', 'icon' => 'cil-task', 'route' => 'front-office/audit-checklist', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'night_audit', 'item_key' => 'night_audit_report', 'name_id' => 'Laporan Night Audit', 'name_en' => 'Night Audit Report', 'icon' => 'cil-description', 'route' => 'front-office/night-audit-report', 'sort_order' => 4, 'is_active' => 1],

            // === HOUSEKEEPING (Tambahan) ===
            ['sub_key' => 'hk_status', 'item_key' => 'ooo_ooi_rooms', 'name_id' => 'Kamar OOO / OOI', 'name_en' => 'OOO / OOI Rooms', 'icon' => 'cil-ban', 'route' => 'housekeeping/ooo-ooi', 'sort_order' => 5, 'is_active' => 1],
            ['sub_key' => 'hk_task', 'item_key' => 'room_inspection', 'name_id' => 'Inspeksi Kamar', 'name_en' => 'Room Inspection', 'icon' => 'cil-check-circle', 'route' => 'housekeeping/room-inspection', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'hk_task', 'item_key' => 'lost_and_found', 'name_id' => 'Barang Hilang (Lost & Found)', 'name_en' => 'Lost & Found', 'icon' => 'cil-briefcase', 'route' => 'housekeeping/lost-and-found', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'hk_inventory', 'item_key' => 'amenities_stock', 'name_id' => 'Stok Amenities', 'name_en' => 'Amenities Stock', 'icon' => 'cil-storage', 'route' => 'housekeeping/amenities-stock', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'hk_inventory', 'item_key' => 'minibar_stock', 'name_id' => 'Stok Minibar', 'name_en' => 'Minibar Stock', 'icon' => 'cil-drink', 'route' => 'housekeeping/minibar-stock', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'hk_inventory', 'item_key' => 'cleaning_supplies', 'name_id' => 'Perlengkapan Kebersihan', 'name_en' => 'Cleaning Supplies', 'icon' => 'cil-drop', 'route' => 'housekeeping/cleaning-supplies', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'linen', 'item_key' => 'linen_par_stock', 'name_id' => 'Par Stock Linen', 'name_en' => 'Linen Par Stock', 'icon' => 'cil-chart', 'route' => 'housekeeping/linen-par-stock', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'linen', 'item_key' => 'guest_laundry', 'name_id' => 'Laundry Tamu', 'name_en' => 'Guest Laundry', 'icon' => 'cil-tags', 'route' => 'housekeeping/guest-laundry', 'sort_order' => 4, 'is_active' => 1],

            // === F&B (Tambahan) ===
            ['sub_key' => 'pos', 'item_key' => 'room_service_order', 'name_id' => 'Room Service', 'name_en' => 'Room Service Order', 'icon' => 'cil-bell', 'route' => 'fnb/room-service', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'pos', 'item_key' => 'shift_closing', 'name_id' => 'Tutup Kasir Outlet', 'name_en' => 'Outlet Shift Closing', 'icon' => 'cil-lock-locked', 'route' => 'fnb/shift-closing', 'sort_order' => 5, 'is_active' => 1],
            ['sub_key' => 'fnb_menu', 'item_key' => 'recipe_costing', 'name_id' => 'Resep & HPP', 'name_en' => 'Recipe & Costing', 'icon' => 'cil-calculator', 'route' => 'fnb/recipe-costing', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'fnb_menu', 'item_key' => 'outlet_list', 'name_id' => 'Daftar Outlet', 'name_en' => 'Outlet List', 'icon' => 'cil-building', 'route' => 'fnb/outlet-list', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'kitchen', 'item_key' => 'prep_list', 'name_id' => 'Daftar Persiapan', 'name_en' => 'Kitchen Prep List', 'icon' => 'cil-notes', 'route' => 'fnb/prep-list', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'kitchen', 'item_key' => 'kitchen_requisition', 'name_id' => 'Permintaan Bahan Dapur', 'name_en' => 'Kitchen Requisition', 'icon' => 'cil-file', 'route' => 'fnb/kitchen-requisition', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'fnb_stock', 'item_key' => 'fnb_stock_list', 'name_id' => 'Stok Bahan F&B', 'name_en' => 'F&B Stock List', 'icon' => 'cil-storage', 'route' => 'fnb/stock-list', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'fnb_stock', 'item_key' => 'fnb_stock_movement', 'name_id' => 'Mutasi Stok F&B', 'name_en' => 'F&B Stock Movement', 'icon' => 'cil-swap-horizontal', 'route' => 'fnb/stock-movement', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'fnb_stock', 'item_key' => 'fnb_waste_log', 'name_id' => 'Catat Waste & Spoilage', 'name_en' => 'Waste & Spoilage Log', 'icon' => 'cil-trash', 'route' => 'fnb/waste-log', 'sort_order' => 3, 'is_active' => 1],

            // === SALES ===
            ['sub_key' => 'leads', 'item_key' => 'lead_list', 'name_id' => 'Daftar Prospek', 'name_en' => 'Lead List', 'icon' => 'cil-list', 'route' => 'sales/lead-list', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'leads', 'item_key' => 'sales_pipeline', 'name_id' => 'Pipeline Penjualan', 'name_en' => 'Sales Pipeline', 'icon' => 'cil-chart-line', 'route' => 'sales/pipeline', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'leads', 'item_key' => 'sales_activity', 'name_id' => 'Aktivitas & Follow Up', 'name_en' => 'Sales Activity', 'icon' => 'cil-phone', 'route' => 'sales/activity', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'customer', 'item_key' => 'corporate_accounts', 'name_id' => 'Akun Corporate', 'name_en' => 'Corporate Accounts', 'icon' => 'cil-building', 'route' => 'sales/corporate-accounts', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'customer', 'item_key' => 'travel_agents', 'name_id' => 'Travel Agent & OTA', 'name_en' => 'Travel Agents & OTA', 'icon' => 'cil-globe-alt', 'route' => 'sales/travel-agents', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'customer', 'item_key' => 'vip_members', 'name_id' => 'Member & VIP', 'name_en' => 'VIP & Loyalty', 'icon' => 'cil-star', 'route' => 'sales/vip-members', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'contract', 'item_key' => 'corporate_rates', 'name_id' => 'Kontrak Tarif Corporate', 'name_en' => 'Corporate Rate Contracts', 'icon' => 'cil-file', 'route' => 'sales/corporate-rates', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'contract', 'item_key' => 'allotment_mgmt', 'name_id' => 'Manajemen Allotment', 'name_en' => 'Allotment Management', 'icon' => 'cil-grid', 'route' => 'sales/allotment', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'contract', 'item_key' => 'promo_vouchers', 'name_id' => 'Promo & Voucher', 'name_en' => 'Promos & Vouchers', 'icon' => 'cil-tags', 'route' => 'sales/promos', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'event', 'item_key' => 'banquet_booking', 'name_id' => 'Booking Banquet & Meeting', 'name_en' => 'Banquet Booking', 'icon' => 'cil-calendar-check', 'route' => 'sales/banquet-booking', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'event', 'item_key' => 'beo_list', 'name_id' => 'Banquet Event Order (BEO)', 'name_en' => 'Banquet Event Order (BEO)', 'icon' => 'cil-notes', 'route' => 'sales/beo-list', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'event', 'item_key' => 'function_calendar', 'name_id' => 'Kalender Ruang Function', 'name_en' => 'Function Room Calendar', 'icon' => 'cil-calendar', 'route' => 'sales/function-calendar', 'sort_order' => 3, 'is_active' => 1],

            // === ENGINEERING ===
            ['sub_key' => 'work_order', 'item_key' => 'wo_list', 'name_id' => 'Daftar Work Order', 'name_en' => 'Work Order List', 'icon' => 'cil-list', 'route' => 'engineering/wo-list', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'work_order', 'item_key' => 'wo_create', 'name_id' => 'Buat Work Order', 'name_en' => 'Create Work Order', 'icon' => 'cil-plus', 'route' => 'engineering/wo-create', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'work_order', 'item_key' => 'wo_history', 'name_id' => 'Riwayat Perbaikan', 'name_en' => 'Repair History', 'icon' => 'cil-history', 'route' => 'engineering/wo-history', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'maintenance', 'item_key' => 'pm_schedule', 'name_id' => 'Jadwal Preventive Maintenance', 'name_en' => 'PM Schedule', 'icon' => 'cil-calendar', 'route' => 'engineering/pm-schedule', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'maintenance', 'item_key' => 'room_maintenance', 'name_id' => 'Perawatan Kamar', 'name_en' => 'Room Maintenance', 'icon' => 'cil-bed', 'route' => 'engineering/room-maintenance', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'maintenance', 'item_key' => 'equipment_checklist', 'name_id' => 'Checklist Peralatan', 'name_en' => 'Equipment Checklist', 'icon' => 'cil-task', 'route' => 'engineering/equipment-checklist', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'energy', 'item_key' => 'electricity_log', 'name_id' => 'Catat Meter Listrik', 'name_en' => 'Electricity Meter Log', 'icon' => 'cil-bolt', 'route' => 'engineering/electricity-log', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'energy', 'item_key' => 'water_log', 'name_id' => 'Catat Meter Air', 'name_en' => 'Water Meter Log', 'icon' => 'cil-drop', 'route' => 'engineering/water-log', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'energy', 'item_key' => 'gas_fuel_log', 'name_id' => 'Catat Gas & BBM', 'name_en' => 'Gas & Fuel Log', 'icon' => 'cil-fire', 'route' => 'engineering/gas-fuel-log', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'energy', 'item_key' => 'utility_setup', 'name_id' => 'Setup Tarif Utilitas', 'name_en' => 'Utility Price Setup', 'icon' => 'cil-settings', 'route' => 'engineering/utility-setup', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'asset', 'item_key' => 'asset_register', 'name_id' => 'Daftar Aset', 'name_en' => 'Asset Register', 'icon' => 'cil-layers', 'route' => 'engineering/asset-register', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'asset', 'item_key' => 'sparepart_stock', 'name_id' => 'Stok Sparepart', 'name_en' => 'Sparepart Stock', 'icon' => 'cil-cog', 'route' => 'engineering/sparepart-stock', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'asset', 'item_key' => 'asset_warranty', 'name_id' => 'Kondisi & Garansi Aset', 'name_en' => 'Asset Warranty & Status', 'icon' => 'cil-shield-alt', 'route' => 'engineering/asset-warranty', 'sort_order' => 3, 'is_active' => 1],

            // === HRD ===
            ['sub_key' => 'employee', 'item_key' => 'employee_list', 'name_id' => 'Daftar Karyawan', 'name_en' => 'Employee Directory', 'icon' => 'cil-people', 'route' => 'hrd/employee-list', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'employee', 'item_key' => 'department_list', 'name_id' => 'Departemen & Jabatan', 'name_en' => 'Departments & Positions', 'icon' => 'cil-sitemap', 'route' => 'hrd/departments', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'employee', 'item_key' => 'employee_contract', 'name_id' => 'Kontrak & Dokumen', 'name_en' => 'Contracts & Documents', 'icon' => 'cil-file', 'route' => 'hrd/contracts', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'attendance', 'item_key' => 'daily_attendance', 'name_id' => 'Absensi Harian', 'name_en' => 'Daily Attendance', 'icon' => 'cil-clock', 'route' => 'hrd/daily-attendance', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'attendance', 'item_key' => 'shift_roster', 'name_id' => 'Jadwal Shift', 'name_en' => 'Shift Roster', 'icon' => 'cil-calendar', 'route' => 'hrd/shift-roster', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'attendance', 'item_key' => 'overtime_log', 'name_id' => 'Data Lembur', 'name_en' => 'Overtime Log', 'icon' => 'cil-av-timer', 'route' => 'hrd/overtime', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'payroll', 'item_key' => 'salary_structure', 'name_id' => 'Struktur Gaji', 'name_en' => 'Salary Structure', 'icon' => 'cil-list', 'route' => 'hrd/salary-structure', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'payroll', 'item_key' => 'service_charge_dist', 'name_id' => 'Distribusi Service Charge', 'name_en' => 'Service Charge Distribution', 'icon' => 'cil-chart-pie', 'route' => 'hrd/service-charge', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'payroll', 'item_key' => 'payroll_process', 'name_id' => 'Proses Penggajian', 'name_en' => 'Payroll Run', 'icon' => 'cil-money', 'route' => 'hrd/payroll-run', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'payroll', 'item_key' => 'payslip_list', 'name_id' => 'Slip Gaji', 'name_en' => 'Payslips', 'icon' => 'cil-description', 'route' => 'hrd/payslips', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'leave', 'item_key' => 'leave_request', 'name_id' => 'Pengajuan Cuti', 'name_en' => 'Leave Requests', 'icon' => 'cil-calendar-check', 'route' => 'hrd/leave-requests', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'leave', 'item_key' => 'leave_balance', 'name_id' => 'Saldo Cuti', 'name_en' => 'Leave Balances', 'icon' => 'cil-bar-chart', 'route' => 'hrd/leave-balances', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'leave', 'item_key' => 'holiday_calendar', 'name_id' => 'Kalender Hari Libur', 'name_en' => 'Holiday Calendar', 'icon' => 'cil-sun', 'route' => 'hrd/holidays', 'sort_order' => 3, 'is_active' => 1],

            // === ACCOUNTING (Tambahan) ===
            ['sub_key' => 'inventory', 'item_key' => 'item_master', 'name_id' => 'Master Barang', 'name_en' => 'Item Master', 'icon' => 'cil-tags', 'route' => 'accounting/item-master', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'inventory', 'item_key' => 'stock_card', 'name_id' => 'Kartu Stok', 'name_en' => 'Stock Card', 'icon' => 'cil-notes', 'route' => 'accounting/stock-card', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'inventory', 'item_key' => 'stock_transfer', 'name_id' => 'Transfer / Mutasi Stok', 'name_en' => 'Stock Transfer', 'icon' => 'cil-swap-horizontal', 'route' => 'accounting/stock-transfer', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'inventory', 'item_key' => 'receiving_list', 'name_id' => 'Penerimaan Barang (Receiving)', 'name_en' => 'Receiving', 'icon' => 'cil-truck', 'route' => 'accounting/receiving', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'purchasing', 'item_key' => 'purchase_request', 'name_id' => 'Permintaan Pembelian (PR)', 'name_en' => 'Purchase Request (PR)', 'icon' => 'cil-file', 'route' => 'accounting/purchase-request', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'purchasing', 'item_key' => 'purchase_order', 'name_id' => 'Pesanan Pembelian (PO)', 'name_en' => 'Purchase Order (PO)', 'icon' => 'cil-cart', 'route' => 'accounting/purchase-order', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'purchasing', 'item_key' => 'po_approval', 'name_id' => 'Persetujuan PO', 'name_en' => 'PO Approval', 'icon' => 'cil-check-circle', 'route' => 'accounting/po-approval', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'ar', 'item_key' => 'ar_aging', 'name_id' => 'Aging Piutang (AR)', 'name_en' => 'AR Aging Report', 'icon' => 'cil-clock', 'route' => 'accounting/ar-aging', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'ap', 'item_key' => 'ap_aging', 'name_id' => 'Aging Hutang (AP)', 'name_en' => 'AP Aging Report', 'icon' => 'cil-clock', 'route' => 'accounting/ap-aging', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'gen_cashier', 'item_key' => 'daily_remittance', 'name_id' => 'Setoran Kasir Harian', 'name_en' => 'Daily Cashier Remittance', 'icon' => 'cil-money', 'route' => 'accounting/daily-remittance', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'gen_cashier', 'item_key' => 'petty_cash', 'name_id' => 'Kas Kecil (Petty Cash)', 'name_en' => 'Petty Cash', 'icon' => 'cil-wallet', 'route' => 'accounting/petty-cash', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'gen_cashier', 'item_key' => 'bank_reconciliation', 'name_id' => 'Rekonsiliasi Bank', 'name_en' => 'Bank Reconciliation', 'icon' => 'cil-bank', 'route' => 'accounting/bank-reconciliation', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'income_audit', 'item_key' => 'daily_revenue_summary', 'name_id' => 'Ringkasan Revenue Harian', 'name_en' => 'Daily Revenue Summary', 'icon' => 'cil-bar-chart', 'route' => 'accounting/daily-revenue', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'income_audit', 'item_key' => 'rebate_allowance', 'name_id' => 'Rebate & Allowance', 'name_en' => 'Rebates & Allowances', 'icon' => 'cil-tags', 'route' => 'accounting/rebate-allowance', 'sort_order' => 3, 'is_active' => 1],

            // === REPORTS ===
            ['sub_key' => 'daily', 'item_key' => 'daily_flash_report', 'name_id' => 'Daily Flash Report', 'name_en' => 'Daily Flash Report', 'icon' => 'cil-bolt', 'route' => 'reports/daily-flash', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'daily', 'item_key' => 'manager_report', 'name_id' => 'Laporan Manager Harian', 'name_en' => 'Manager Daily Report', 'icon' => 'cil-chart-line', 'route' => 'reports/manager-daily', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'daily', 'item_key' => 'arrival_departure_report', 'name_id' => 'Laporan Arrival & Departure', 'name_en' => 'Arrival & Departure Report', 'icon' => 'cil-calendar', 'route' => 'reports/arrival-departure', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'daily', 'item_key' => 'inhouse_guest_report', 'name_id' => 'Daftar Tamu In-House', 'name_en' => 'In-House Guest List', 'icon' => 'cil-home', 'route' => 'reports/inhouse-guests', 'sort_order' => 4, 'is_active' => 1],
            ['sub_key' => 'monthly', 'item_key' => 'monthly_occupancy', 'name_id' => 'Okupansi Bulanan', 'name_en' => 'Monthly Occupancy', 'icon' => 'cil-bed', 'route' => 'reports/monthly-occupancy', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'monthly', 'item_key' => 'monthly_revenue', 'name_id' => 'Pendapatan Bulanan', 'name_en' => 'Monthly Revenue', 'icon' => 'cil-money', 'route' => 'reports/monthly-revenue', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'monthly', 'item_key' => 'segment_production', 'name_id' => 'Produksi Segmen Pasar', 'name_en' => 'Market Segment Production', 'icon' => 'cil-chart-pie', 'route' => 'reports/segment-production', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'financial_report', 'item_key' => 'tax_service_report', 'name_id' => 'Laporan Pajak & Service', 'name_en' => 'Tax & Service Report', 'icon' => 'cil-file', 'route' => 'reports/tax-service', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'financial_report', 'item_key' => 'city_ledger_report', 'name_id' => 'Laporan City Ledger', 'name_en' => 'City Ledger Report', 'icon' => 'cil-credit-card', 'route' => 'reports/city-ledger', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'financial_report', 'item_key' => 'department_pnl', 'name_id' => 'Laba Rugi Per Departemen', 'name_en' => 'Departmental P&L', 'icon' => 'cil-spreadsheet', 'route' => 'reports/department-pnl', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'audit_log', 'item_key' => 'user_activity_log', 'name_id' => 'Log Aktivitas User', 'name_en' => 'User Activity Log', 'icon' => 'cil-history', 'route' => 'reports/user-activity-log', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'audit_log', 'item_key' => 'folio_void_log', 'name_id' => 'Log Void & Koreksi Folio', 'name_en' => 'Folio Void & Correction Log', 'icon' => 'cil-warning', 'route' => 'reports/folio-void-log', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'audit_log', 'item_key' => 'rate_override_log', 'name_id' => 'Log Perubahan Tarif', 'name_en' => 'Rate Override Log', 'icon' => 'cil-pencil', 'route' => 'reports/rate-override-log', 'sort_order' => 3, 'is_active' => 1],

            // === SETUP (Tambahan) ===
            ['sub_key' => 'company', 'item_key' => 'hotel_profile', 'name_id' => 'Profil Hotel', 'name_en' => 'Hotel Profile', 'icon' => 'cil-building', 'route' => 'setup/hotel-profile', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'company', 'item_key' => 'tax_service_setup', 'name_id' => 'Pengaturan Pajak & Service', 'name_en' => 'Tax & Service Setup', 'icon' => 'cil-calculator', 'route' => 'setup/tax-service', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'company', 'item_key' => 'invoice_template', 'name_id' => 'Template Invoice & Kop', 'name_en' => 'Invoice & Receipt Template', 'icon' => 'cil-print', 'route' => 'setup/invoice-template', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'branch', 'item_key' => 'branch_list', 'name_id' => 'Daftar Cabang / Properti', 'name_en' => 'Branch / Property List', 'icon' => 'cil-building', 'route' => 'setup/branch-list', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'branch', 'item_key' => 'property_settings', 'name_id' => 'Pengaturan Properti', 'name_en' => 'Property Settings', 'icon' => 'cil-settings', 'route' => 'setup/property-settings', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'room_info', 'item_key' => 'room_master_list', 'name_id' => 'Daftar Kamar', 'name_en' => 'Room Master List', 'icon' => 'cil-door', 'route' => 'setup/room-master', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'room_info', 'item_key' => 'floor_wing_setup', 'name_id' => 'Pengaturan Lantai & Wing', 'name_en' => 'Floors & Wings Setup', 'icon' => 'cil-layers', 'route' => 'setup/floors-wings', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'room_info', 'item_key' => 'room_status_master', 'name_id' => 'Master Status Kamar', 'name_en' => 'Room Status Master', 'icon' => 'cil-tags', 'route' => 'setup/room-statuses', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'meeting_room', 'item_key' => 'venue_list', 'name_id' => 'Daftar Ruang Meeting & Ballroom', 'name_en' => 'Venues & Ballrooms', 'icon' => 'cil-institution', 'route' => 'setup/venues', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'meeting_room', 'item_key' => 'venue_packages', 'name_id' => 'Paket Meeting & Banquet', 'name_en' => 'Banquet Packages', 'icon' => 'cil-gift', 'route' => 'setup/banquet-packages', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'employee_data', 'item_key' => 'department_master', 'name_id' => 'Master Departemen', 'name_en' => 'Department Master', 'icon' => 'cil-sitemap', 'route' => 'setup/departments', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'employee_data', 'item_key' => 'shift_master', 'name_id' => 'Master Shift Kerja', 'name_en' => 'Work Shift Master', 'icon' => 'cil-clock', 'route' => 'setup/shifts', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'guest_master', 'item_key' => 'guest_directory', 'name_id' => 'Direktori Tamu', 'name_en' => 'Guest Directory', 'icon' => 'cil-address-book', 'route' => 'front-office/guest', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'guest_master', 'item_key' => 'guest_type_vip', 'name_id' => 'Tipe Tamu & Level VIP', 'name_en' => 'Guest Types & VIP Levels', 'icon' => 'cil-star', 'route' => 'setup/guest-types', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'guest_master', 'item_key' => 'blacklist_guests', 'name_id' => 'Daftar Blacklist Tamu', 'name_en' => 'Blacklisted Guests', 'icon' => 'cil-ban', 'route' => 'setup/guest-blacklist', 'sort_order' => 3, 'is_active' => 1],
            ['sub_key' => 'finance_setup', 'item_key' => 'payment_types_setup', 'name_id' => 'Tipe Pembayaran', 'name_en' => 'Payment Types', 'icon' => 'cil-credit-card', 'route' => 'setup/finance/payment-types', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'finance_setup', 'item_key' => 'bank_accounts_setup', 'name_id' => 'Rekening Bank', 'name_en' => 'Bank Accounts', 'icon' => 'cil-bank', 'route' => 'setup/finance/bank-accounts', 'sort_order' => 3, 'is_active' => 1],

            // === INFO ===
            ['sub_key' => 'app_info', 'item_key' => 'about_app', 'name_id' => 'Tentang OnePMS', 'name_en' => 'About OnePMS', 'icon' => 'cil-info', 'route' => 'info/about', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'app_info', 'item_key' => 'system_status', 'name_id' => 'Status Sistem', 'name_en' => 'System Status', 'icon' => 'cil-check-circle', 'route' => 'info/system-status', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'help', 'item_key' => 'user_guide', 'name_id' => 'Panduan Pengguna', 'name_en' => 'User Guide', 'icon' => 'cil-book', 'route' => 'info/user-guide', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'help', 'item_key' => 'faq_support', 'name_id' => 'FAQ & Bantuan', 'name_en' => 'FAQ & Support', 'icon' => 'cil-life-ring', 'route' => 'info/faq', 'sort_order' => 2, 'is_active' => 1],
            ['sub_key' => 'changelog', 'item_key' => 'release_notes', 'name_id' => 'Catatan Rilis', 'name_en' => 'Release Notes', 'icon' => 'cil-history', 'route' => 'info/changelog', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'system_log', 'item_key' => 'error_logs_info', 'name_id' => 'Log Error Aplikasi', 'name_en' => 'Application Error Logs', 'icon' => 'cil-bug', 'route' => 'setup/system?tab=logs', 'sort_order' => 1, 'is_active' => 1],
            ['sub_key' => 'license', 'item_key' => 'license_details', 'name_id' => 'Detail Lisensi', 'name_en' => 'License Details', 'icon' => 'cil-lock-locked', 'route' => 'info/license', 'sort_order' => 1, 'is_active' => 1],
        ];

        foreach ($items as $row) {
            $subMenuId = $subMap[$row['sub_key']] ?? null;
            if (!$subMenuId) {
                continue;
            }
            unset($row['sub_key']);
            $exists = $this->db->table('pms_menu_items')
                ->where('sub_menu_id', $subMenuId)
                ->where('item_key', $row['item_key'])
                ->get()->getRowArray();
            if (!$exists) {
                $this->db->table('pms_menu_items')->insert(array_merge($row, [
                    'sub_menu_id' => $subMenuId,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]));
            }
        }
    }

    private function seedRoles(string $now): void
    {
        $roles = [
            // 1. Executive & IT (Hierarchy: superadmin=100, admin_onepms=80, admin_property=50, owner=50, others=10)
            ['role_key' => 'superadmin',        'name' => 'Super Administrator',               'description' => '[Executive] Akses penuh ke seluruh sistem & semua properti tanpa batasan.', 'is_superadmin' => 1, 'role_level' => 100, 'is_active' => 1],
            ['role_key' => 'admin_onepms',      'name' => 'Admin OnePMS',                      'description' => '[OnePMS HQ] Administrator lintas properti OnePMS. Dapat mengelola semua properti & Admin Property, tetapi tidak dapat melihat/membuat/mengubah Super Administrator.', 'is_superadmin' => 0, 'role_level' => 80, 'is_active' => 1],
            ['role_key' => 'admin_property',    'name' => 'Admin Property',                    'description' => '[Property Admin] Administrator khusus 1 properti/cabang. Hanya dapat mengelola operasional & user di propertinya sendiri (tidak dapat melihat Admin OnePMS & Super Administrator).', 'is_superadmin' => 0, 'role_level' => 50, 'is_active' => 1],
            ['role_key' => 'owner',             'name' => 'Property Owner',                    'description' => '[Executive] Akses penuh seluruh fitur aplikasi sesuai paket properti serta akses eksklusif ke OnePMS Owner Dashboard.', 'is_superadmin' => 0, 'role_level' => 50, 'is_active' => 1],
            ['role_key' => 'manager',           'name' => 'General Manager (GM)',              'description' => '[Executive] Akses baca, laporan, dan persetujuan jurnal seluruh departemen.', 'is_superadmin' => 0, 'role_level' => 10, 'is_active' => 1],
            ['role_key' => 'om',                'name' => 'Operations Manager (OM)',           'description' => '[Executive] Pengawasan operasional FO, Housekeeping, F&B, Sales, dan Engineering.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'it_manager',        'name' => 'IT Manager',                        'description' => '[IT] Pengelolaan penuh pengaturan sistem, user, role, menu, lokalisasi, log, dan backup.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'it_staff',          'name' => 'IT Staff / IT Support',             'description' => '[IT] Dukungan teknis sistem, bantuan akun user, log sistem, backup, dan work order IT.', 'is_superadmin' => 0, 'is_active' => 1],

            // 2. Front Office (FO)
            ['role_key' => 'fom',               'name' => 'Front Office Manager (FOM)',        'description' => '[Front Office] Akses penuh Front Office, Rate/Room Setup, Guest Master, dan Laporan FO.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'fo_spv',            'name' => 'Front Office Supervisor (FO SPV)',  'description' => '[Front Office] Supervisi reservasi, check-in/out, kasir FO, status kamar, dan Night Audit.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'front_desk',        'name' => 'Front Desk Agent (FDA)',            'description' => '[Front Office] Operasional resepsionis: Reservasi, Check-In/Out, Room Assignment, Kasir dasar.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'reservation',       'name' => 'Reservation Staff',                 'description' => '[Front Office] Mengelola pemesanan kamar individu, grup, daftar kedatangan, dan Guest Master.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'fo_cashier',        'name' => 'Front Office Cashier',              'description' => '[Front Office] Mengelola folio tamu, billing, pembayaran check-out, dan laporan kasir harian.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'night_auditor',     'name' => 'Night Auditor (NA)',                'description' => '[Front Office] Menjalankan Night Audit harian, review folio/kasir, dan laporan audit malam.', 'is_superadmin' => 0, 'is_active' => 1],

            // 3. Housekeeping (HK)
            ['role_key' => 'ehk',               'name' => 'Executive Housekeeper (EHK)',       'description' => '[Housekeeping] Akses penuh Housekeeping, Master Tipe/Info Kamar, Linen, dan Laporan HK.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'hk_spv',            'name' => 'Housekeeping Supervisor (HK SPV)',  'description' => '[Housekeeping] Inspeksi status kamar, penugasan room attendant, inventori, dan linen.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'housekeeping',      'name' => 'Room Attendant / HK Staff',         'description' => '[Housekeeping] Update status kebersihan kamar, daftar tugas harian, dan laundry linen.', 'is_superadmin' => 0, 'is_active' => 1],

            // 4. Food & Beverage (F&B & Kitchen)
            ['role_key' => 'fbm',               'name' => 'F&B Manager (FBM)',                 'description' => '[F&B] Akses penuh modul F&B: POS, Menu, Kitchen, Stock, dan Laporan F&B.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'fb_spv',            'name' => 'F&B Supervisor / Captain',          'description' => '[F&B] Supervisi layanan restoran/bar, POS Order, meja, menu, dan laporan harian F&B.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'fnb_staff',         'name' => 'F&B Service / POS Cashier',         'description' => '[F&B] Operasional POS Order, manajemen meja, riwayat transaksi, dan daftar menu.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'chef',              'name' => 'Executive Chef',                    'description' => '[F&B] Kepala dapur: akses penuh Menu, Kitchen, F&B Stock, permintaan bahan, dan Laporan.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'sous_chef',         'name' => 'Sous Chef',                         'description' => '[F&B] Second layer chef: operasional & supervisi dapur, menu, stok bahan, dan requisition.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'cdp',               'name' => 'Chef de Partie (CDP)',              'description' => '[F&B] Penanggung jawab section dapur: Kitchen Display, antrian masak, stok, dan requisition.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'cook',              'name' => 'Cook / Kitchen Staff',              'description' => '[F&B] Staf dapur: memproses Kitchen Display, antrian masak, dan melihat daftar menu.', 'is_superadmin' => 0, 'is_active' => 1],

            // 5. Sales & Marketing
            ['role_key' => 'dosm',              'name' => 'Director of Sales & Marketing (DOSM)', 'description' => '[Sales] Akses penuh Sales, kontrak, event, booking grup, ruang meeting, dan Rate Master.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'sales_staff',       'name' => 'Sales Executive (SE)',              'description' => '[Sales] Mengelola leads, customer, kontrak, event, dan pemesanan grup.', 'is_superadmin' => 0, 'is_active' => 1],

            // 6. Engineering
            ['role_key' => 'chief_eng',         'name' => 'Chief Engineer (CE)',               'description' => '[Engineering] Akses penuh Engineering, Work Order, Maintenance, Asset, Energy, dan OOO kamar.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'eng_spv',           'name' => 'Engineering Supervisor (ENG SPV)',  'description' => '[Engineering] Supervisi teknisi, Work Order, jadwal maintenance, OOO kamar, dan requisition.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'engineering_staff', 'name' => 'Engineering Staff / Technician',    'description' => '[Engineering] Menangani Work Order, perawatan rutin, aset, dan update status OOO kamar.', 'is_superadmin' => 0, 'is_active' => 1],

            // 7. HRD
            ['role_key' => 'hrm',               'name' => 'HR Manager (HRM)',                  'description' => '[HRD] Akses penuh HRD: Karyawan, Absensi, Payroll, Cuti, dan Master Data Karyawan.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'hrd_staff',         'name' => 'HRD Staff / Admin HR',              'description' => '[HRD] Mengelola data karyawan, absensi, cuti, dan laporan bulanan SDM.', 'is_superadmin' => 0, 'is_active' => 1],

            // 8. Accounting & Finance
            ['role_key' => 'ca',                'name' => 'Chief Accountant (CA)',             'description' => '[Accounting] Akses penuh seluruh modul Accounting, approval jurnal, Finance Setup, dan laporan keuangan.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'accountant',        'name' => 'Bookkeeper (BK)',                   'description' => '[Accounting] Mengelola COA, input/daftar jurnal, Buku Besar, Neraca Saldo, dan Laporan Keuangan.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'auditor',           'name' => 'Income Auditor (IA)',               'description' => '[Accounting] Verifikasi pendapatan harian, Income Audit, review Night Audit, kasir, dan Audit Log.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'ar_staff',          'name' => 'Account Receivable (AR)',           'description' => '[Accounting] Mengelola piutang/City Ledger, daftar invoice, outstanding, dan pembayaran AR.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'ap_staff',          'name' => 'Account Payable (AP)',              'description' => '[Accounting] Mengelola hutang supplier, invoice pembelian, daftar vendor, dan voucher bayar.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'gc_staff',          'name' => 'General Cashier (GC)',              'description' => '[Accounting] Mengelola kas umum hotel, rekonsiliasi setoran kasir FO/outlet, dan arus kas.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'purchasing',        'name' => 'Purchasing Officer',                'description' => '[Accounting] Mengelola pengadaan/pembelian, daftar vendor, dan permintaan barang (PR).', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'storekeeper',       'name' => 'Storekeeper (Store)',               'description' => '[Accounting] Mengelola gudang, daftar store, permintaan barang, stok opname, dan inventori.', 'is_superadmin' => 0, 'is_active' => 1],
            ['role_key' => 'receiving',         'name' => 'Receiving Clerk',                   'description' => '[Accounting] Penerimaan barang dari supplier, verifikasi PO/invoice pembelian, dan update inventori.', 'is_superadmin' => 0, 'is_active' => 1],
        ];

        $hasRoleLevel = $this->db->fieldExists('role_level', 'pms_roles');
        foreach ($roles as $row) {
            if (! $hasRoleLevel) {
                unset($row['role_level']);
            }
            $exists = $this->db->table('pms_roles')->where('role_key', $row['role_key'])->get()->getRowArray();
            if (!$exists) {
                $this->db->table('pms_roles')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            } else {
                $patch = [
                    'name'        => $row['name'],
                    'description' => $row['description'],
                    'updated_at'  => $now,
                ];
                if ($hasRoleLevel && isset($row['role_level'])) {
                    $patch['role_level'] = $row['role_level'];
                }
                $this->db->table('pms_roles')->where('id', $exists['id'])->update($patch);
            }
        }
    }

    private function seedStandardPermissions(): void
    {
        $permModel = new \App\Models\PmsPermissionModel();
        $roles     = $this->db->table('pms_roles')->where('deleted_at', null)->get()->getResultArray();

        foreach ($roles as $role) {
            $existing = $this->db->table('pms_permissions')
                                 ->where('role_id', $role['id'])
                                 ->countAllResults();
            if ($existing === 0) {
                $permModel->applyStandardPreset((int) $role['id'], null);
            }

            // Ensure Admin Property never holds Settings > System permissions even on re-seeded databases
            if (($role['role_key'] ?? '') === 'admin_property') {
                $permModel->applyStandardPreset((int) $role['id'], null);
            }
        }
    }

    private function seedUsers(string $now): void
    {
        $password = password_hash('password123', PASSWORD_BCRYPT);
        $roleMap  = array_column(
            $this->db->table('pms_roles')->select('id, role_key')->get()->getResultArray(),
            'id',
            'role_key'
        );

        // Resolve main property branch for property-scoped accounts (Admin Property & Staff)
        $mainBranchId = null;
        if ($this->db->tableExists('pms_branches')) {
            $mainBranch = $this->db->table('pms_branches')
                ->select('id')
                ->where('is_active', 1)
                ->where('deleted_at', null)
                ->orderBy('is_main', 'DESC')
                ->orderBy('id', 'ASC')
                ->limit(1)
                ->get()->getRowArray();
            if ($mainBranch) {
                $mainBranchId = (int) $mainBranch['id'];
            }
        }

        // Default accounts automatically seeded on every new hotel setup:
        // 1. Super Admin (all properties, full system control)
        // 2. Admin OnePMS (all properties, manages Admin Property & staff — cannot view/create/edit Super Admin)
        // 3. Admin Property (locked to own property — cannot view/touch Admin OnePMS or Super Admin)
        // 4. Sample operational staff (locked to own property)
        $users = [
            ['username' => 'admin',          'email' => 'admin@onepms.com',          'full_name' => 'Super Administrator', 'role_key' => 'superadmin',     'branch_id' => null],
            ['username' => 'admin_onepms',   'email' => 'admin.onepms@onepms.com',   'full_name' => 'Admin OnePMS',        'role_key' => 'admin_onepms',   'branch_id' => null],
            ['username' => 'admin_property', 'email' => 'admin.property@onepms.com', 'full_name' => 'Admin Property',      'role_key' => 'admin_property', 'branch_id' => $mainBranchId],
            ['username' => 'receptionist',   'email' => 'fo@onepms.com',             'full_name' => 'Siti Receptionist',   'role_key' => 'front_desk',     'branch_id' => $mainBranchId],
            ['username' => 'accountant',     'email' => 'acc@onepms.com',            'full_name' => 'Budi Accountant',     'role_key' => 'accountant',     'branch_id' => $mainBranchId],
            ['username' => 'fajar',          'email' => 'fajar@onepms.com',          'full_name' => 'Fajar Fahrodin',      'role_key' => 'superadmin',     'branch_id' => null],
        ];

        $hasBranchCol = $this->db->fieldExists('branch_id', 'pms_users');

        foreach ($users as $u) {
            $roleKey  = $u['role_key'];
            $existing = $this->db->table('pms_users')->where('username', $u['username'])->get()->getRowArray();

            if (!$existing) {
                $insertRow = [
                    'username'   => $u['username'],
                    'email'      => $u['email'],
                    'password'   => $password,
                    'full_name'  => $u['full_name'],
                    'is_active'  => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if ($hasBranchCol) {
                    $insertRow['branch_id'] = $u['branch_id'];
                }
                $this->db->table('pms_users')->insert($insertRow);
                $userId = $this->db->insertID();
            } else {
                $userId = $existing['id'];
                if ($hasBranchCol && empty($existing['branch_id']) && $u['branch_id'] !== null) {
                    $this->db->table('pms_users')->where('id', $userId)->update([
                        'branch_id'  => $u['branch_id'],
                        'updated_at' => $now,
                    ]);
                }
            }

            $roleId = $roleMap[$roleKey] ?? null;
            if ($roleId) {
                $hasRole = $this->db->table('pms_user_roles')
                    ->where('user_id', $userId)
                    ->where('role_id', $roleId)
                    ->countAllResults();

                if ($hasRole === 0) {
                    $this->db->table('pms_user_roles')->insert([
                        'user_id'     => $userId,
                        'role_id'     => $roleId,
                        'assigned_at' => $now,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                }
            }
        }
    }

    private function seedRoomMaster(): void
    {
        $now = date('Y-m-d H:i:s');

        $roomStatuses = [
            ['code' => 'VD',  'name' => 'Vacant Dirty',     'color' => 'blue',   'is_sellable' => 0, 'sort_order' => 1, 'is_active' => 1, 'description' => 'Kamar kosong dalam kondisi kotor, perlu dibersihkan HK.'],
            ['code' => 'VC',  'name' => 'Vacant Clean',     'color' => 'sky',    'is_sellable' => 0, 'sort_order' => 2, 'is_active' => 1, 'description' => 'Kamar kosong bersih, menunggu inspeksi Supervisor HK sebelum menjadi VR.'],
            ['code' => 'VR',  'name' => 'Vacant Ready',     'color' => 'emerald','is_sellable' => 1, 'sort_order' => 3, 'is_active' => 1, 'description' => 'Kamar kosong bersih & sudah diinspeksi, siap Check-In.'],
            ['code' => 'OD',  'name' => 'Occupied Dirty',   'color' => 'indigo', 'is_sellable' => 0, 'sort_order' => 4, 'is_active' => 1, 'description' => 'Kamar terisi tamu dan belum dibersihkan hari ini.'],
            ['code' => 'OC',  'name' => 'Occupied Clean',   'color' => 'cyan',   'is_sellable' => 0, 'sort_order' => 5, 'is_active' => 1, 'description' => 'Kamar terisi tamu dan sudah dibersihkan.'],
            ['code' => 'OR',  'name' => 'Occupied Ready',   'color' => 'orange', 'is_sellable' => 0, 'sort_order' => 6, 'is_active' => 1, 'description' => 'Kamar terisi tamu, bersih & terinspeksi.'],
            ['code' => 'OOO', 'name' => 'Out of Order',     'color' => 'red',    'is_sellable' => 0, 'sort_order' => 7, 'is_active' => 1, 'description' => 'Kamar rusak / perbaikan Engineering, tidak dapat dijual.'],
            ['code' => 'OOI', 'name' => 'Out of Inventory', 'color' => 'slate',  'is_sellable' => 0, 'sort_order' => 8, 'is_active' => 1, 'description' => 'Kamar diblokir sementara (house use / renovasi).'],
        ];

        foreach ($roomStatuses as $row) {
            $existing = $this->db->table('pms_room_statuses')->where('code', $row['code'])->get()->getRowArray();
            if (! $existing) {
                $this->db->table('pms_room_statuses')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            } else {
                $patch = [];
                if (empty($existing['description'])) {
                    $patch['description'] = $row['description'];
                    $patch['is_sellable'] = $row['is_sellable'];
                    $patch['sort_order']  = $row['sort_order'];
                    $patch['is_active']   = $row['is_active'];
                    $patch['updated_at']  = $now;
                    $this->db->table('pms_room_statuses')->where('id', $existing['id'])->update($patch);
                }
            }
        }

        // Floors & Wings
        $floors = [
            ['code' => 'FL-1', 'floor_number' => '1', 'wing_name' => 'Main Wing', 'name' => 'Lantai 1 — Main Wing', 'description' => 'Lantai dasar & kamar Standard',         'sort_order' => 1, 'is_active' => 1],
            ['code' => 'FL-2', 'floor_number' => '2', 'wing_name' => 'Main Wing', 'name' => 'Lantai 2 — Main Wing', 'description' => 'Kamar Superior & Deluxe + Ruang Meeting', 'sort_order' => 2, 'is_active' => 1],
            ['code' => 'FL-3', 'floor_number' => '3', 'wing_name' => 'Main Wing', 'name' => 'Lantai 3 — Main Wing', 'description' => 'Kamar Deluxe & Suite Eksekutif',        'sort_order' => 3, 'is_active' => 1],
        ];

        foreach ($floors as $row) {
            if ($this->db->table('pms_floors_wings')->where('code', $row['code'])->countAllResults() === 0) {
                $this->db->table('pms_floors_wings')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        // Bed Types
        $bedTypes = [
            ['code' => 'KNG', 'name' => 'King Bed',   'size_label' => '200 x 200 cm',         'max_guests' => 2, 'description' => '1 ranjang ukuran King',        'sort_order' => 1, 'is_active' => 1],
            ['code' => 'QUN', 'name' => 'Queen Bed',  'size_label' => '160 x 200 cm',         'max_guests' => 2, 'description' => '1 ranjang ukuran Queen',       'sort_order' => 2, 'is_active' => 1],
            ['code' => 'TWN', 'name' => 'Twin Bed',   'size_label' => '2 x (100 x 200 cm)',   'max_guests' => 2, 'description' => '2 ranjang terpisah (Twin)',    'sort_order' => 3, 'is_active' => 1],
            ['code' => 'DBL', 'name' => 'Double Bed', 'size_label' => '180 x 200 cm',         'max_guests' => 2, 'description' => '1 ranjang Double besar',       'sort_order' => 4, 'is_active' => 1],
            ['code' => 'SGL', 'name' => 'Single Bed', 'size_label' => '100 x 200 cm',         'max_guests' => 1, 'description' => '1 ranjang Single',             'sort_order' => 5, 'is_active' => 1],
            ['code' => 'EXB', 'name' => 'Extra Bed',  'size_label' => '90 x 190 cm',          'max_guests' => 1, 'description' => 'Ranjang tambahan (rollaway)',  'sort_order' => 6, 'is_active' => 1],
            ['code' => 'SOF', 'name' => 'Sofa Bed',   'size_label' => '140 x 190 cm',         'max_guests' => 1, 'description' => 'Sofa lipat untuk tamu ekstra', 'sort_order' => 7, 'is_active' => 1],
        ];

        foreach ($bedTypes as $row) {
            if ($this->db->table('pms_bed_types')->where('code', $row['code'])->countAllResults() === 0) {
                $this->db->table('pms_bed_types')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        $bedMap = array_column(
            $this->db->table('pms_bed_types')->select('id, code')->get()->getResultArray(),
            'id',
            'code'
        );

        // Room Features / Facilities
        $roomFeatures = [
            ['code' => 'AC',         'name' => 'Air Conditioning',      'category' => 'amenity',  'icon' => 'cil-sun',            'description' => 'AC Split / Central dengan kontrol suhu',       'sort_order' => 1,  'is_active' => 1],
            ['code' => 'WIFI',       'name' => 'High-Speed Wi-Fi',      'category' => 'amenity',  'icon' => 'cil-wifi-signal-4',  'description' => 'Akses internet Wi-Fi gratis di kamar',         'sort_order' => 2,  'is_active' => 1],
            ['code' => 'TV',         'name' => 'Smart TV 43"',          'category' => 'amenity',  'icon' => 'cil-tv',             'description' => 'LED Smart TV dengan saluran kabel & streaming','sort_order' => 3,  'is_active' => 1],
            ['code' => 'COFFEE',     'name' => 'Coffee & Tea Maker',    'category' => 'amenity',  'icon' => 'cil-coffee',         'description' => 'Ketel listrik, kopi, teh & air mineral',       'sort_order' => 4,  'is_active' => 1],
            ['code' => 'MINIBAR',    'name' => 'Mini Bar & Fridge',     'category' => 'facility', 'icon' => 'cil-fridge',         'description' => 'Kulkas mini & pilihan minuman/snack',          'sort_order' => 5,  'is_active' => 1],
            ['code' => 'SAFE',       'name' => 'Safe Deposit Box',      'category' => 'facility', 'icon' => 'cil-lock-locked',    'description' => 'Brankas digital untuk barang berharga',        'sort_order' => 6,  'is_active' => 1],
            ['code' => 'BATHTUB',    'name' => 'Bathtub & Rain Shower', 'category' => 'facility', 'icon' => 'cil-bath',           'description' => 'Kamar mandi dengan bathtub & air panas',       'sort_order' => 7,  'is_active' => 1],
            ['code' => 'BALCONY',    'name' => 'Private Balcony',       'category' => 'facility', 'icon' => 'cil-home',           'description' => 'Balkon pribadi dengan kursi santai',           'sort_order' => 8,  'is_active' => 1],
            ['code' => 'CITYVIEW',   'name' => 'City View',             'category' => 'view',     'icon' => 'cil-building',       'description' => 'Pemandangan kota dari jendela kamar',          'sort_order' => 9,  'is_active' => 1],
            ['code' => 'POOLVIEW',   'name' => 'Pool View',             'category' => 'view',     'icon' => 'cil-star',           'description' => 'Pemandangan kolam renang hotel',               'sort_order' => 10, 'is_active' => 1],
            ['code' => 'NONSMOKING', 'name' => 'Non-Smoking Room',      'category' => 'policy',   'icon' => 'cil-ban',            'description' => 'Kamar bebas asap rokok',                       'sort_order' => 11, 'is_active' => 1],
            ['code' => 'CONNECTING', 'name' => 'Connecting Door',       'category' => 'policy',   'icon' => 'cil-door',           'description' => 'Pintu penghubung antar kamar untuk keluarga',  'sort_order' => 12, 'is_active' => 1],
        ];

        foreach ($roomFeatures as $row) {
            if ($this->db->table('pms_room_features')->where('code', $row['code'])->countAllResults() === 0) {
                $this->db->table('pms_room_features')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        $featureMap = array_column(
            $this->db->table('pms_room_features')->select('id, code')->get()->getResultArray(),
            'id',
            'code'
        );

        // Room Types
        $roomTypes = [
            [
                'code' => 'STD', 'name' => 'Standard Room',
                'description' => 'Kamar standar nyaman untuk perjalanan bisnis maupun liburan singkat.',
                'base_price' => 550000, 'capacity_adults' => 2, 'capacity_children' => 1,
                'bed_type_id' => $bedMap['QUN'] ?? null, 'bed_type' => 'Queen Bed',
                'room_size_sqm' => 24.00, 'extra_bed_allowed' => 0, 'max_extra_beds' => 0, 'sort_order' => 1, 'is_active' => 1,
                'features' => ['AC', 'WIFI', 'TV', 'COFFEE', 'NONSMOKING'],
            ],
            [
                'code' => 'SUP', 'name' => 'Superior Room',
                'description' => 'Kamar lebih luas dengan pilihan Twin Bed dan pemandangan kota.',
                'base_price' => 650000, 'capacity_adults' => 2, 'capacity_children' => 1,
                'bed_type_id' => $bedMap['TWN'] ?? null, 'bed_type' => 'Twin Bed',
                'room_size_sqm' => 28.00, 'extra_bed_allowed' => 1, 'max_extra_beds' => 1, 'sort_order' => 2, 'is_active' => 1,
                'features' => ['AC', 'WIFI', 'TV', 'COFFEE', 'SAFE', 'CITYVIEW', 'NONSMOKING'],
            ],
            [
                'code' => 'DLX', 'name' => 'Deluxe Room',
                'description' => 'Kamar kelas Deluxe dengan King Bed, mini bar, dan fasilitas lengkap.',
                'base_price' => 750000, 'capacity_adults' => 2, 'capacity_children' => 1,
                'bed_type_id' => $bedMap['KNG'] ?? null, 'bed_type' => 'King Bed',
                'room_size_sqm' => 32.00, 'extra_bed_allowed' => 1, 'max_extra_beds' => 1, 'sort_order' => 3, 'is_active' => 1,
                'features' => ['AC', 'WIFI', 'TV', 'COFFEE', 'MINIBAR', 'SAFE', 'CITYVIEW', 'NONSMOKING'],
            ],
            [
                'code' => 'SUI', 'name' => 'Suite Room',
                'description' => 'Suite mewah dengan ruang tamu terpisah, bathtub, dan balkon pribadi.',
                'base_price' => 1250000, 'capacity_adults' => 2, 'capacity_children' => 2,
                'bed_type_id' => $bedMap['KNG'] ?? null, 'bed_type' => 'King Bed',
                'room_size_sqm' => 52.00, 'extra_bed_allowed' => 1, 'max_extra_beds' => 2, 'sort_order' => 4, 'is_active' => 1,
                'features' => ['AC', 'WIFI', 'TV', 'COFFEE', 'MINIBAR', 'SAFE', 'BATHTUB', 'BALCONY', 'POOLVIEW', 'NONSMOKING'],
            ],
        ];

        foreach ($roomTypes as $row) {
            $featCodes = $row['features'];
            unset($row['features']);

            $existing = $this->db->table('pms_room_types')->where('code', $row['code'])->get()->getRowArray();
            if (! $existing) {
                $this->db->table('pms_room_types')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
                $rtId = $this->db->insertID();
            } else {
                $rtId = $existing['id'];
                // Backfill newly added fields if empty
                $patch = [];
                if (empty($existing['bed_type_id']) && ! empty($row['bed_type_id'])) {
                    $patch['bed_type_id'] = $row['bed_type_id'];
                    $patch['bed_type']    = $row['bed_type'];
                }
                if (empty($existing['room_size_sqm'])) {
                    $patch['room_size_sqm']     = $row['room_size_sqm'];
                    $patch['extra_bed_allowed'] = $row['extra_bed_allowed'];
                    $patch['max_extra_beds']    = $row['max_extra_beds'];
                    $patch['sort_order']        = $row['sort_order'];
                }
                if (empty($existing['description']) && ! empty($row['description'])) {
                    $patch['description'] = $row['description'];
                }
                if (! empty($patch)) {
                    $patch['updated_at'] = $now;
                    $this->db->table('pms_room_types')->where('id', $rtId)->update($patch);
                }
            }

            if ($rtId && $this->db->table('pms_room_type_features')->where('room_type_id', $rtId)->countAllResults() === 0) {
                foreach ($featCodes as $fCode) {
                    if (! empty($featureMap[$fCode])) {
                        $this->db->table('pms_room_type_features')->insert([
                            'room_type_id' => $rtId,
                            'feature_id'   => $featureMap[$fCode],
                            'created_at'   => $now,
                        ]);
                    }
                }
            }
        }

        $ratePlans = [
            ['code' => 'RO', 'name' => 'Room Only', 'description' => 'Standard room rate without any meals', 'is_active' => 1],
            ['code' => 'BB', 'name' => 'Bed & Breakfast', 'description' => 'Room rate including daily breakfast', 'is_active' => 1],
        ];

        foreach ($ratePlans as $row) {
            if ($this->db->table('pms_rate_plans')->where('code', $row['code'])->countAllResults() === 0) {
                $this->db->table('pms_rate_plans')->insert($row);
            }
        }

        $typeMap = array_column(
            $this->db->table('pms_room_types')->select('id, code')->get()->getResultArray(),
            'id',
            'code'
        );
        $statusMap = array_column(
            $this->db->table('pms_room_statuses')->select('id, code')->get()->getResultArray(),
            'id',
            'code'
        );

        $floorMap = array_column(
            $this->db->table('pms_floors_wings')->select('id, floor_number')->get()->getResultArray(),
            'id',
            'floor_number'
        );

        $rooms = [
            ['room_number' => '101', 'room_type_code' => 'STD', 'status_code' => 'VR', 'floor' => '1', 'view_type' => 'Garden View', 'connecting_room' => '102', 'is_smoking' => 0, 'is_active' => 1],
            ['room_number' => '102', 'room_type_code' => 'STD', 'status_code' => 'VC', 'floor' => '1', 'view_type' => 'Garden View', 'connecting_room' => '101', 'is_smoking' => 0, 'is_active' => 1],
            ['room_number' => '201', 'room_type_code' => 'DLX', 'status_code' => 'VR', 'floor' => '2', 'view_type' => 'City View',   'connecting_room' => null,  'is_smoking' => 0, 'is_active' => 1],
            ['room_number' => '202', 'room_type_code' => 'DLX', 'status_code' => 'VC', 'floor' => '2', 'view_type' => 'City View',   'connecting_room' => null,  'is_smoking' => 0, 'is_active' => 1],
            ['room_number' => '301', 'room_type_code' => 'SUI', 'status_code' => 'VR', 'floor' => '3', 'view_type' => 'Pool View',   'connecting_room' => null,  'is_smoking' => 0, 'is_active' => 1],
        ];

        foreach ($rooms as $row) {
            $typeId   = $typeMap[$row['room_type_code']] ?? null;
            $statusId = $statusMap[$row['status_code']] ?? null;
            $fwId     = $floorMap[$row['floor']] ?? null;
            if (!$typeId || !$statusId) {
                continue;
            }
            $existingRoom = $this->db->table('pms_rooms')->where('room_number', $row['room_number'])->get()->getRowArray();
            if (! $existingRoom) {
                $this->db->table('pms_rooms')->insert([
                    'room_number'     => $row['room_number'],
                    'room_type_id'    => $typeId,
                    'floor_wing_id'   => $fwId,
                    'status_id'       => $statusId,
                    'floor'           => $row['floor'],
                    'view_type'       => $row['view_type'],
                    'connecting_room' => $row['connecting_room'],
                    'is_smoking'      => $row['is_smoking'],
                    'is_active'       => $row['is_active'],
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
            } elseif (empty($existingRoom['floor_wing_id']) && $fwId) {
                $this->db->table('pms_rooms')->where('id', $existingRoom['id'])->update([
                    'floor_wing_id'   => $fwId,
                    'view_type'       => $row['view_type'],
                    'connecting_room' => $row['connecting_room'],
                    'updated_at'      => $now,
                ]);
            }
        }
    }

    private function seedAccountingMaster(): void
    {
        // Seed full USALI (Uniform System of Accounts for the Lodging Industry) Groups (21) & Detail COA (123)
        $this->call(UsaliCoaSeeder::class);

        $coaMap = array_column(
            $this->db->table('pms_coa')->select('id, code')->get()->getResultArray(),
            'id',
            'code'
        );

        $transactionTypes = [
            ['code' => 'ROOM_CHARGE',    'name' => 'Room Charge',                  'type' => 'DEBIT',  'dr' => '11020', 'cr' => '41011', 'coa' => '41011'],
            ['code' => 'ROOM_TRANSIENT', 'name' => 'Transient Room Revenue',       'type' => 'DEBIT',  'dr' => '11020', 'cr' => '41011', 'coa' => '41011'],
            ['code' => 'ROOM_GROUP',     'name' => 'Group Room Revenue',           'type' => 'DEBIT',  'dr' => '11020', 'cr' => '41012', 'coa' => '41012'],
            ['code' => 'EXTRA_BED',      'name' => 'Extra Bed',                    'type' => 'DEBIT',  'dr' => '11020', 'cr' => '41013', 'coa' => '41013'],
            ['code' => 'LATE_CO',        'name' => 'Late Check-out Penalty',       'type' => 'DEBIT',  'dr' => '11020', 'cr' => '41013', 'coa' => '41013'],
            ['code' => 'EARLY_CI',       'name' => 'Early Check-in Fee',           'type' => 'DEBIT',  'dr' => '11020', 'cr' => '41013', 'coa' => '41013'],
            ['code' => 'FNB',            'name' => 'Food & Beverage',              'type' => 'DEBIT',  'dr' => '11020', 'cr' => '42011', 'coa' => '42011'],
            ['code' => 'FNB_RESTAURANT', 'name' => 'Restaurant Food',              'type' => 'DEBIT',  'dr' => '11020', 'cr' => '42011', 'coa' => '42011'],
            ['code' => 'FNB_RS',         'name' => 'Room Service Food',            'type' => 'DEBIT',  'dr' => '11020', 'cr' => '42012', 'coa' => '42012'],
            ['code' => 'LAUNDRY',        'name' => 'Laundry Service',              'type' => 'DEBIT',  'dr' => '11020', 'cr' => '43011', 'coa' => '43011'],
            ['code' => 'SPA',            'name' => 'Spa & Massage',                'type' => 'DEBIT',  'dr' => '11020', 'cr' => '43012', 'coa' => '43012'],
            ['code' => 'MISC_OTHER',     'name' => 'Other / Miscellaneous Charge', 'type' => 'DEBIT',  'dr' => '11020', 'cr' => '43013', 'coa' => '43013'],
            ['code' => 'REFUND',         'name' => 'Refund Deposit / Paid Out',    'type' => 'DEBIT',  'dr' => '11020', 'cr' => null,    'coa' => '11020'],
            ['code' => 'REBATE',         'name' => 'Rebate / Allowance',           'type' => 'CREDIT', 'dr' => '41019', 'cr' => '11020', 'coa' => '41019'],
            ['code' => 'DISCOUNT',       'name' => 'Discount',                     'type' => 'CREDIT', 'dr' => '41019', 'cr' => '11020', 'coa' => '41019'],
            ['code' => 'PAYMENT',        'name' => 'Payment / Deposit',            'type' => 'CREDIT', 'dr' => null,    'cr' => '11020', 'coa' => '11020'],
        ];

        foreach ($transactionTypes as $row) {
            $coaId = $row['coa'] ? ($coaMap[$row['coa']] ?? null) : null;
            $drId  = $row['dr']  ? ($coaMap[$row['dr']]  ?? null) : null;
            $crId  = $row['cr']  ? ($coaMap[$row['cr']]  ?? null) : null;
            if ($this->db->table('pms_transaction_types')->where('code', $row['code'])->countAllResults() === 0) {
                $this->db->table('pms_transaction_types')->insert([
                    'code'          => $row['code'],
                    'name'          => $row['name'],
                    'type'          => $row['type'],
                    'coa_id'        => $coaId,
                    'debit_coa_id'  => $drId,
                    'credit_coa_id' => $crId,
                ]);
            }
        }

        $paymentTypes = [
            ['code' => 'CASH', 'name' => 'Cash', 'coa_code' => '11010', 'is_active' => 1],
            ['code' => 'CC_VISA', 'name' => 'Credit Card - Visa', 'coa_code' => '11040', 'is_active' => 1],
            ['code' => 'CC_MASTER', 'name' => 'Credit Card - Mastercard', 'coa_code' => '11010', 'is_active' => 1],
            ['code' => 'TRANSFER_BCA', 'name' => 'Bank Transfer - BCA', 'coa_code' => '11040', 'is_active' => 1],
            ['code' => 'TRANSFER_MANDIRI', 'name' => 'Bank Transfer - Mandiri', 'coa_code' => '11010', 'is_active' => 1],
            ['code' => 'OTA_AGODA', 'name' => 'OTA - Agoda', 'coa_code' => '11010', 'is_active' => 1],
            ['code' => 'OTA_TRAVELOKA', 'name' => 'OTA - Traveloka', 'coa_code' => '11010', 'is_active' => 1],
            ['code' => 'CITY_LEDGER', 'name' => 'City Ledger (AR)', 'coa_code' => '11030', 'is_active' => 1],
        ];

        foreach ($paymentTypes as $row) {
            $coaId = $row['coa_code'] ? ($coaMap[$row['coa_code']] ?? null) : null;
            if ($this->db->table('pms_payment_types')->where('code', $row['code'])->countAllResults() === 0) {
                $this->db->table('pms_payment_types')->insert([
                    'code'      => $row['code'],
                    'name'      => $row['name'],
                    'coa_id'    => $coaId,
                    'is_active' => $row['is_active'],
                ]);
            }
        }
    }

    private function seedCompanyMaster(string $now): void
    {
        // 1. Default Hotel Profile
        if ($this->db->table('pms_companies')->where('code', 'HTL-01')->countAllResults() === 0) {
            $this->db->table('pms_companies')->insert([
                'code'            => 'HTL-01',
                'name'            => 'OnePMS Grand Hotel',
                'legal_name'      => 'PT OnePMS Hospitality Indonesia',
                'star_rating'     => 4,
                'npwp'            => '01.234.567.8-012.000',
                'phone'           => '(021) 555-0199',
                'email'           => 'info@onepms-hotel.com',
                'website'         => 'https://onepms-hotel.com',
                'address'         => 'Jl. Jenderal Sudirman No. 88',
                'city'            => 'Jakarta Pusat',
                'province'        => 'DKI Jakarta',
                'postal_code'     => '10220',
                'country'         => 'Indonesia',
                'currency_code'   => 'IDR',
                'currency_symbol' => 'Rp',
                'timezone'        => 'Asia/Jakarta',
                'check_in_time'   => '14:00:00',
                'check_out_time'  => '12:00:00',
                'is_default'      => 1,
                'is_active'       => 1,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
        }

        // 2. Default Tax & Service Charges (Standar Hotel Indonesia: Service 10% + PB1 11% atau Service 11% + PB1 10%)
        $coaMap = array_column(
            $this->db->table('pms_coa')->select('id, code')->get()->getResultArray(),
            'id',
            'code'
        );

        $taxes = [
            [
                'code'             => 'SVC',
                'name'             => 'Service Charge (10%)',
                'category'         => 'SERVICE',
                'rate'             => 10.00,
                'calculation_type' => 'PERCENTAGE',
                'applies_to'       => 'ALL',
                'is_inclusive'     => 0,
                'is_compound'      => 0,
                'coa_id'           => $coaMap['21020'] ?? null,
                'sort_order'       => 1,
                'is_active'        => 1,
            ],
            [
                'code'             => 'PB1',
                'name'             => 'Pajak Hotel / PB1 (11%)',
                'category'         => 'TAX',
                'rate'             => 11.00,
                'calculation_type' => 'PERCENTAGE',
                'applies_to'       => 'ALL',
                'is_inclusive'     => 0,
                'is_compound'      => 1,
                'coa_id'           => $coaMap['21010'] ?? null,
                'sort_order'       => 2,
                'is_active'        => 1,
            ],
            [
                'code'             => 'PPN',
                'name'             => 'PPN Umum (11%)',
                'category'         => 'TAX',
                'rate'             => 11.00,
                'calculation_type' => 'PERCENTAGE',
                'applies_to'       => 'OTHER',
                'is_inclusive'     => 0,
                'is_compound'      => 0,
                'coa_id'           => $coaMap['21010'] ?? null,
                'sort_order'       => 3,
                'is_active'        => 0,
            ],
        ];

        foreach ($taxes as $row) {
            if ($this->db->table('pms_tax_services')->where('code', $row['code'])->countAllResults() === 0) {
                $this->db->table('pms_tax_services')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        // 3. Default Invoice & Receipt Templates
        $templates = [
            [
                'code'             => 'INV-FOLIO',
                'name'             => 'Standard Guest Folio Invoice',
                'document_type'    => 'FOLIO',
                'prefix'           => 'INV/',
                'paper_size'       => 'A4',
                'header_title'     => 'GUEST FOLIO / OFFICIAL RECEIPT',
                'header_subtitle'  => 'Bukti Tagihan & Pembayaran Resmi Tamu Hotel',
                'show_logo'          => 1,
                'show_npwp'          => 1,
                'show_bank_info'     => 1,
                'show_payment_types' => 1,
                'payment_types_note' => null,
                'bank_info'          => "Bank BCA - 1234567890 a.n. PT OnePMS Hospitality Indonesia\nBank Mandiri - 0987654321 a.n. PT OnePMS Hospitality Indonesia",
                'terms_conditions' => "1. Mohon periksa seluruh rincian transaksi sebelum menandatangani folio.\n2. Waktu check-out standar adalah pukul 12:00 WIB.\n3. Pembayaran yang sudah dilakukan tidak dapat dibatalkan.",
                'footer_note'      => 'Terima kasih telah menginap di OnePMS Grand Hotel. Kami menantikan kunjungan Anda kembali.',
                'signature_label'  => 'Front Office Cashier',
                'is_default'       => 1,
                'is_active'        => 1,
            ],
            [
                'code'             => 'RES-CONF',
                'name'             => 'Reservation Confirmation Letter',
                'document_type'    => 'RESERVATION',
                'prefix'           => 'RES/',
                'paper_size'       => 'A4',
                'header_title'     => 'RESERVATION CONFIRMATION',
                'header_subtitle'  => 'Surat Konfirmasi Pemesanan Kamar',
                'show_logo'        => 1,
                'show_npwp'        => 0,
                'show_bank_info'   => 1,
                'bank_info'        => 'Bank BCA - 1234567890 a.n. PT OnePMS Hospitality Indonesia',
                'terms_conditions' => "1. Check-in mulai pukul 14:00 WIB dan check-out maksimal pukul 12:00 WIB.\n2. Pembatalan gratis hingga H-1 sebelum tanggal kedatangan.",
                'footer_note'      => 'Tunjukkan surat konfirmasi ini bersama identitas (KTP/Paspor) saat check-in.',
                'signature_label'  => 'Reservation Department',
                'is_default'       => 1,
                'is_active'        => 1,
            ],
            [
                'code'             => 'POS-RCP',
                'name'             => 'Thermal POS Receipt (80mm)',
                'document_type'    => 'POS_RECEIPT',
                'prefix'           => 'POS/',
                'paper_size'       => 'THERMAL_80MM',
                'header_title'     => 'RESTAURANT & BAR RECEIPT',
                'header_subtitle'  => null,
                'show_logo'          => 1,
                'show_npwp'          => 0,
                'show_bank_info'     => 0,
                'show_payment_types' => 1,
                'payment_types_note' => null,
                'bank_info'          => null,
                'terms_conditions' => null,
                'footer_note'      => 'Terima kasih atas kunjungan Anda!',
                'signature_label'  => 'Outlet Cashier',
                'is_default'       => 1,
                'is_active'        => 1,
            ],
        ];

        foreach ($templates as $row) {
            if ($this->db->table('pms_invoice_templates')->where('code', $row['code'])->countAllResults() === 0) {
                $this->db->table('pms_invoice_templates')->insert(array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        // 4. Default Branch & Property Settings
        $defaultCompany = $this->db->table('pms_companies')->where('code', 'HTL-01')->get()->getRowArray();
        $companyId      = $defaultCompany['id'] ?? null;

        $mainBranch = $this->db->table('pms_branches')->where('code', 'JKT-01')->get()->getRowArray();
        if (! $mainBranch) {
            $this->db->table('pms_branches')->insert([
                'company_id'   => $companyId,
                'code'         => 'JKT-01',
                'name'         => 'OnePMS Grand Hotel Jakarta',
                'branch_type'  => 'HOTEL',
                'phone'        => '(021) 555-0199',
                'email'        => 'jakarta@onepms-hotel.com',
                'manager_name' => 'Agus Manager',
                'address'      => 'Jl. Jenderal Sudirman No. 88',
                'city'         => 'Jakarta Pusat',
                'province'     => 'DKI Jakarta',
                'timezone'     => 'Asia/Jakarta',
                'total_rooms'  => 120,
                'is_main'      => 1,
                'is_active'    => 1,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
            $branchId = $this->db->insertID();
        } else {
            $branchId = $mainBranch['id'];
        }

        if ($branchId && $this->db->table('pms_property_settings')->where('branch_id', $branchId)->countAllResults() === 0) {
            $this->db->table('pms_property_settings')->insert([
                'branch_id'                => $branchId,
                'business_date'            => date('Y-m-d'),
                'check_in_time'            => '14:00:00',
                'check_out_time'           => '12:00:00',
                'late_checkout_grace_mins' => 60,
                'night_audit_time'         => '23:59:00',
                'auto_night_audit'         => 0,
                'require_deposit'          => 1,
                'min_deposit_percent'      => 30.00,
                'allow_overbooking'        => 0,
                'auto_dirty_on_checkout'   => 1,
                'currency_code'            => 'IDR',
                'invoice_prefix'           => 'INV-JKT/',
                'created_at'               => $now,
                'updated_at'               => $now,
            ]);
        }

        // 5. Default Meeting Rooms & Ballrooms + Banquet Packages
        $venues = [
            [
                'branch_id' => $branchId, 'code' => 'BALL-01', 'name' => 'Grand Nusantara Ballroom',
                'venue_type' => 'ballroom', 'floor_location' => 'Lantai 2 — Main Wing', 'area_sqm' => 650.00,
                'cap_theater' => 600, 'cap_classroom' => 350, 'cap_roundtable' => 400, 'cap_ushape' => 120, 'cap_cocktail' => 800,
                'half_day_rate' => 18000000, 'full_day_rate' => 30000000, 'hourly_rate' => 4500000,
                'facilities' => 'LED Videotron 6x3m, Sound System 10.000W, Stage, Lighting Rig, VIP Holding Room, High-Speed Wi-Fi',
                'description' => 'Ballroom utama untuk pernikahan, konferensi nasional, dan gala dinner.',
                'sort_order' => 1, 'is_active' => 1,
            ],
            [
                'branch_id' => $branchId, 'code' => 'MTG-MLT', 'name' => 'Melati Meeting Room',
                'venue_type' => 'meeting_room', 'floor_location' => 'Lantai 2 — Main Wing', 'area_sqm' => 120.00,
                'cap_theater' => 100, 'cap_classroom' => 60, 'cap_roundtable' => 60, 'cap_ushape' => 40, 'cap_cocktail' => 120,
                'half_day_rate' => 4500000, 'full_day_rate' => 7500000, 'hourly_rate' => 1200000,
                'facilities' => 'LCD Projector & Screen, Sound System, 2 Wireless Mic, Flipchart, Wi-Fi',
                'description' => 'Ruang meeting menengah ideal untuk seminar, pelatihan, dan rapat perusahaan.',
                'sort_order' => 2, 'is_active' => 1,
            ],
            [
                'branch_id' => $branchId, 'code' => 'MTG-ANG', 'name' => 'Anggrek Meeting Room',
                'venue_type' => 'meeting_room', 'floor_location' => 'Lantai 2 — Main Wing', 'area_sqm' => 80.00,
                'cap_theater' => 60, 'cap_classroom' => 36, 'cap_roundtable' => 40, 'cap_ushape' => 25, 'cap_cocktail' => 70,
                'half_day_rate' => 3000000, 'full_day_rate' => 5000000, 'hourly_rate' => 850000,
                'facilities' => 'LCD Projector, Whiteboard, Flipchart, Sound System, Wi-Fi',
                'description' => 'Ruang meeting fleksibel untuk workshop dan rapat departemen.',
                'sort_order' => 3, 'is_active' => 1,
            ],
            [
                'branch_id' => $branchId, 'code' => 'BRD-01', 'name' => 'Executive Boardroom',
                'venue_type' => 'boardroom', 'floor_location' => 'Lantai 3 — Main Wing', 'area_sqm' => 48.00,
                'cap_theater' => 0, 'cap_classroom' => 16, 'cap_roundtable' => 14, 'cap_ushape' => 14, 'cap_cocktail' => 20,
                'half_day_rate' => 2500000, 'full_day_rate' => 4200000, 'hourly_rate' => 750000,
                'facilities' => 'Smart TV 75", Video Conference Bar, Coffee Machine, Executive Chairs, Wi-Fi',
                'description' => 'Ruang rapat direksi eksklusif dengan meja boardroom permanen.',
                'sort_order' => 4, 'is_active' => 1,
            ],
        ];

        foreach ($venues as $v) {
            if ($this->db->table('pms_venues')->where('code', $v['code'])->countAllResults() === 0) {
                $this->db->table('pms_venues')->insert(array_merge($v, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        $venueMap = array_column(
            $this->db->table('pms_venues')->select('id, code')->get()->getResultArray(),
            'id',
            'code'
        );

        $packages = [
            [
                'code' => 'PKG-HDM', 'name' => 'Half Day Meeting Package', 'package_type' => 'half_day',
                'venue_id' => null, 'price_per_pax' => 275000, 'flat_price' => 0, 'min_pax' => 20, 'duration_hours' => 4.0,
                'inclusions' => 'Penggunaan ruang 4 jam, 1x Coffee Break, 1x Buffet Lunch / Dinner, LCD Projector & Screen, Sound System, Notepad & Pen, Mineral Water & Candy.',
                'terms_notes' => 'Harga nett belum termasuk pajak & service. DP minimal 30%.',
                'sort_order' => 1, 'is_active' => 1,
            ],
            [
                'code' => 'PKG-FDM', 'name' => 'Full Day Meeting Package', 'package_type' => 'full_day',
                'venue_id' => null, 'price_per_pax' => 425000, 'flat_price' => 0, 'min_pax' => 20, 'duration_hours' => 8.0,
                'inclusions' => 'Penggunaan ruang 8 jam, 2x Coffee Break, 1x Buffet Lunch, LCD Projector & Screen, Sound System, Flipchart, Notepad & Pen, High-Speed Wi-Fi.',
                'terms_notes' => 'Overtime ruangan dikenakan tarif per jam sesuai venue.',
                'sort_order' => 2, 'is_active' => 1,
            ],
            [
                'code' => 'PKG-FBM', 'name' => 'Fullboard Residential Meeting', 'package_type' => 'fullboard',
                'venue_id' => null, 'price_per_pax' => 1150000, 'flat_price' => 0, 'min_pax' => 25, 'duration_hours' => 12.0,
                'inclusions' => '1 malam menginap (Twin Share), Sarapan, 2x Coffee Break, 1x Buffet Lunch, 1x Buffet Dinner, Ruang Meeting 12 jam, Peralatan AV lengkap.',
                'terms_notes' => 'Single supplement berlaku untuk kamar 1 orang.',
                'sort_order' => 3, 'is_active' => 1,
            ],
            [
                'code' => 'PKG-WED', 'name' => 'Grand Nusantara Wedding Package', 'package_type' => 'wedding',
                'venue_id' => $venueMap['BALL-01'] ?? null, 'price_per_pax' => 0, 'flat_price' => 185000000, 'min_pax' => 300, 'duration_hours' => 6.0,
                'inclusions' => 'Grand Ballroom 6 jam, Buffet 300 pax, 3 Food Stalls, 1 Bridal Suite + 2 Deluxe Room, Test Food 6 orang, Standard Sound & Lighting, Parkir VIP.',
                'terms_notes' => 'Tambahan pax dikenakan biaya Rp 385.000/pax.',
                'sort_order' => 4, 'is_active' => 1,
            ],
        ];

        foreach ($packages as $p) {
            if ($this->db->table('pms_banquet_packages')->where('code', $p['code'])->countAllResults() === 0) {
                $this->db->table('pms_banquet_packages')->insert(array_merge($p, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        // 6. Default Hotel Departments (Master Departemen)
        $departments = [
            ['code' => 'EXEC', 'name' => 'Executive Office',       'head_title' => 'General Manager',               'cost_center_code' => 'CC-EXEC', 'description' => 'Manajemen eksekutif & arah strategis hotel.',          'sort_order' => 1,  'is_active' => 1],
            ['code' => 'FO',   'name' => 'Front Office',           'head_title' => 'Front Office Manager (FOM)',    'cost_center_code' => 'CC-FO',   'description' => 'Reservasi, reception, concierge, bellboy & kasir FO.', 'sort_order' => 2,  'is_active' => 1],
            ['code' => 'HK',   'name' => 'Housekeeping',           'head_title' => 'Executive Housekeeper',         'cost_center_code' => 'CC-HK',   'description' => 'Kebersihan kamar, public area, linen & laundry.',      'sort_order' => 3,  'is_active' => 1],
            ['code' => 'FNB',  'name' => 'Food & Beverage Service','head_title' => 'F&B Manager (FBM)',             'cost_center_code' => 'CC-FNB',  'description' => 'Restoran, bar, room service, dan banquet service.',    'sort_order' => 4,  'is_active' => 1],
            ['code' => 'KTC',  'name' => 'Kitchen / Culinary',     'head_title' => 'Executive Chef',                'cost_center_code' => 'CC-KTC',  'description' => 'Produksi makanan, pastry, butcher & stewarding.',      'sort_order' => 5,  'is_active' => 1],
            ['code' => 'SLS',  'name' => 'Sales & Marketing',      'head_title' => 'Director of Sales & Marketing', 'cost_center_code' => 'CC-SLS',  'description' => 'Penjualan korporasi, event/MICE, OTA & promosi.',      'sort_order' => 6,  'is_active' => 1],
            ['code' => 'ENG',  'name' => 'Engineering',            'head_title' => 'Chief Engineer',                'cost_center_code' => 'CC-ENG',  'description' => 'Pemeliharaan gedung, MEP, utilitas & aset hotel.',     'sort_order' => 7,  'is_active' => 1],
            ['code' => 'ACC',  'name' => 'Accounting & Finance',   'head_title' => 'Chief Accountant (CA)',         'cost_center_code' => 'CC-ACC',  'description' => 'AR, AP, Income Audit, General Cashier, Store & GL.',   'sort_order' => 8,  'is_active' => 1],
            ['code' => 'HRD',  'name' => 'Human Resources (HRD)',  'head_title' => 'HR Manager (HRM)',              'cost_center_code' => 'CC-HRD',  'description' => 'Rekrutmen, pelatihan, absensi, cuti & payroll.',       'sort_order' => 9,  'is_active' => 1],
            ['code' => 'IT',   'name' => 'Information Technology', 'head_title' => 'IT Manager / System Admin',     'cost_center_code' => 'CC-IT',   'description' => 'Infrastruktur jaringan, PMS, POS & keamanan sistem.',  'sort_order' => 10, 'is_active' => 1],
            ['code' => 'SEC',  'name' => 'Security',               'head_title' => 'Chief Security',                'cost_center_code' => 'CC-SEC',  'description' => 'Keamanan area hotel, CCTV, parkir & keselamatan tamu.','sort_order' => 11, 'is_active' => 1],
        ];

        foreach ($departments as $d) {
            if ($this->db->table('pms_departments')->where('code', $d['code'])->countAllResults() === 0) {
                $this->db->table('pms_departments')->insert(array_merge($d, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        // 7. Default Work Shifts (Master Shift Kerja)
        $shifts = [
            ['code' => 'MOR', 'name' => 'Morning Shift (Pagi)',    'start_time' => '07:00:00', 'end_time' => '15:00:00', 'break_minutes' => 60, 'is_overnight' => 0, 'color' => 'amber',  'description' => 'Shift operasional pagi (FO, HK, F&B, Eng).',       'sort_order' => 1, 'is_active' => 1],
            ['code' => 'AFT', 'name' => 'Afternoon Shift (Siang)', 'start_time' => '15:00:00', 'end_time' => '23:00:00', 'break_minutes' => 60, 'is_overnight' => 0, 'color' => 'blue',   'description' => 'Shift operasional sore hingga malam.',              'sort_order' => 2, 'is_active' => 1],
            ['code' => 'NGT', 'name' => 'Night Shift (Malam)',     'start_time' => '23:00:00', 'end_time' => '07:00:00', 'break_minutes' => 60, 'is_overnight' => 1, 'color' => 'indigo', 'description' => 'Shift malam & Night Audit lintas hari.',            'sort_order' => 3, 'is_active' => 1],
            ['code' => 'MID', 'name' => 'Middle Shift',            'start_time' => '11:00:00', 'end_time' => '19:00:00', 'break_minutes' => 60, 'is_overnight' => 0, 'color' => 'emerald','description' => 'Shift pendukung jam sibuk Check-In / Check-Out.',   'sort_order' => 4, 'is_active' => 1],
            ['code' => 'OFF', 'name' => 'Office Hours (Back Office)','start_time' => '08:30:00','end_time' => '17:30:00', 'break_minutes' => 60, 'is_overnight' => 0, 'color' => 'slate',  'description' => 'Jam kerja reguler back-office (Acc, HRD, Sales).',  'sort_order' => 5, 'is_active' => 1],
        ];

        foreach ($shifts as $s) {
            if ($this->db->table('pms_work_shifts')->where('code', $s['code'])->countAllResults() === 0) {
                $this->db->table('pms_work_shifts')->insert(array_merge($s, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        // 8. Default Guest Types & VIP Levels (Tipe Tamu & Level VIP)
        $guestTypes = [
            ['code' => 'REG',  'name' => 'Regular Guest',       'vip_level' => 0, 'discount_percent' => 0.00,  'badge_color' => 'slate',   'amenities_note' => 'Welcome Drink standar',                                            'description' => 'Tamu individu / walk-in reguler.',                'sort_order' => 1, 'is_active' => 1],
            ['code' => 'CORP', 'name' => 'Corporate Guest',     'vip_level' => 0, 'discount_percent' => 10.00, 'badge_color' => 'blue',    'amenities_note' => 'Express Check-In, Free Pressing 1 pc',                             'description' => 'Tamu perusahaan rekanan / corporate contract.',   'sort_order' => 2, 'is_active' => 1],
            ['code' => 'GOV',  'name' => 'Government / Dinas',  'vip_level' => 0, 'discount_percent' => 10.00, 'badge_color' => 'cyan',    'amenities_note' => 'Invoice lengkap faktur & kwitansi resmi',                          'description' => 'Tamu instansi pemerintah / BUMN.',                'sort_order' => 3, 'is_active' => 1],
            ['code' => 'TA',   'name' => 'Travel Agent / OTA',  'vip_level' => 0, 'discount_percent' => 0.00,  'badge_color' => 'emerald', 'amenities_note' => 'Sesuai voucher booking OTA / Traveloka / Agoda',                   'description' => 'Tamu reservasi via Biro Perjalanan / OTA.',       'sort_order' => 4, 'is_active' => 1],
            ['code' => 'LNG',  'name' => 'Long Stay Guest',     'vip_level' => 1, 'discount_percent' => 15.00, 'badge_color' => 'indigo',  'amenities_note' => 'Diskon Laundry 20%, Fruit Basket mingguan',                        'description' => 'Tamu menginap jangka panjang (> 7 malam).',       'sort_order' => 5, 'is_active' => 1],
            ['code' => 'VIP1', 'name' => 'VIP 1 (Gold)',        'vip_level' => 1, 'discount_percent' => 10.00, 'badge_color' => 'amber',   'amenities_note' => 'Welcome Fruit Basket, Express CI/CO, Late CO 14:00',               'description' => 'Tamu penting, Repeat Guest, atau Member Gold.',   'sort_order' => 6, 'is_active' => 1],
            ['code' => 'VIP2', 'name' => 'VIP 2 (Platinum)',    'vip_level' => 2, 'discount_percent' => 15.00, 'badge_color' => 'orange',  'amenities_note' => 'Fruit Basket + Pralines, Free Upgrade (if avail), Late CO 15:00',  'description' => 'Eksekutif puncak, Pejabat, atau Member Platinum.','sort_order' => 7, 'is_active' => 1],
            ['code' => 'VVIP', 'name' => 'VVIP / Owner Guest',  'vip_level' => 3, 'discount_percent' => 25.00, 'badge_color' => 'rose',    'amenities_note' => 'GM Greeting, VIP Setup lengkap, Airport Transfer, Late CO 16:00',  'description' => 'Tamu VVIP, Pemilik Hotel, atau Tamu Negara.',     'sort_order' => 8, 'is_active' => 1],
            ['code' => 'HSE',  'name' => 'House Use / Comp',    'vip_level' => 0, 'discount_percent' => 100.00,'badge_color' => 'purple',  'amenities_note' => 'Complimentary sesuai approval GM',                                 'description' => 'Kamar complimentary / penggunaan internal hotel.','sort_order' => 9, 'is_active' => 1],
        ];

        foreach ($guestTypes as $gt) {
            if ($this->db->table('pms_guest_types')->where('code', $gt['code'])->countAllResults() === 0) {
                $this->db->table('pms_guest_types')->insert(array_merge($gt, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        // 9. Default Room Rates (Tarif Kamar per Tipe & Rate Plan — mapped to USALI Room Revenue COA)
        $rtMap  = array_column($this->db->table('pms_room_types')->select('id, code')->get()->getResultArray(), 'id', 'code');
        $rpMap  = array_column($this->db->table('pms_rate_plans')->select('id, code')->get()->getResultArray(), 'id', 'code');
        $coaMap = array_column($this->db->table('pms_coa')->select('id, code')->get()->getResultArray(), 'id', 'code');

        $roomRates = [
            ['code' => 'STD-RO', 'name' => 'Standard Room — Room Only',      'rt' => 'STD', 'rp' => 'RO', 'coa' => '41011', 'season_type' => 'regular', 'weekday_rate' => 550000,  'weekend_rate' => 650000,  'extra_bed_rate' => 200000, 'is_tax_inclusive' => 0],
            ['code' => 'STD-BB', 'name' => 'Standard Room — Bed & Breakfast','rt' => 'STD', 'rp' => 'BB', 'coa' => '41011', 'season_type' => 'regular', 'weekday_rate' => 675000,  'weekend_rate' => 775000,  'extra_bed_rate' => 250000, 'is_tax_inclusive' => 0],
            ['code' => 'SUP-BB', 'name' => 'Superior Room — Bed & Breakfast','rt' => 'SUP', 'rp' => 'BB', 'coa' => '41011', 'season_type' => 'regular', 'weekday_rate' => 775000,  'weekend_rate' => 875000,  'extra_bed_rate' => 250000, 'is_tax_inclusive' => 0],
            ['code' => 'DLX-RO', 'name' => 'Deluxe Room — Room Only',        'rt' => 'DLX', 'rp' => 'RO', 'coa' => '41011', 'season_type' => 'regular', 'weekday_rate' => 750000,  'weekend_rate' => 875000,  'extra_bed_rate' => 250000, 'is_tax_inclusive' => 0],
            ['code' => 'DLX-BB', 'name' => 'Deluxe Room — Bed & Breakfast',  'rt' => 'DLX', 'rp' => 'BB', 'coa' => '41011', 'season_type' => 'regular', 'weekday_rate' => 875000,  'weekend_rate' => 995000,  'extra_bed_rate' => 300000, 'is_tax_inclusive' => 0],
            ['code' => 'SUI-BB', 'name' => 'Suite Room — Bed & Breakfast',   'rt' => 'SUI', 'rp' => 'BB', 'coa' => '41011', 'season_type' => 'regular', 'weekday_rate' => 1450000, 'weekend_rate' => 1650000, 'extra_bed_rate' => 350000, 'is_tax_inclusive' => 1],
        ];

        $hasRatePivot = $this->db->tableExists('pms_room_rate_room_types');
        foreach ($roomRates as $rr) {
            $rtId = $rtMap[$rr['rt']] ?? null;
            if (! $rtId) {
                continue;
            }
            $existingRate = $this->db->table('pms_room_rates')->where('code', $rr['code'])->get()->getRowArray();
            if (! $existingRate) {
                $this->db->table('pms_room_rates')->insert([
                    'code'             => $rr['code'],
                    'name'             => $rr['name'],
                    'room_type_id'     => $rtId,
                    'rate_plan_id'     => $rpMap[$rr['rp']] ?? null,
                    'coa_id'           => $coaMap[$rr['coa']] ?? null,
                    'season_type'      => $rr['season_type'],
                    'weekday_rate'     => $rr['weekday_rate'],
                    'weekend_rate'     => $rr['weekend_rate'],
                    'extra_bed_rate'   => $rr['extra_bed_rate'],
                    'is_tax_inclusive' => $rr['is_tax_inclusive'],
                    'is_active'        => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
                $rateId = (int) $this->db->insertID();
            } else {
                $rateId = (int) $existingRate['id'];
            }

            if ($hasRatePivot && $rateId > 0) {
                $pivotExists = $this->db->table('pms_room_rate_room_types')
                    ->where('room_rate_id', $rateId)
                    ->where('room_type_id', $rtId)
                    ->countAllResults();
                if ($pivotExists === 0) {
                    $this->db->table('pms_room_rate_room_types')->insert([
                        'room_rate_id'   => $rateId,
                        'room_type_id'   => $rtId,
                        'weekday_rate'   => $rr['weekday_rate'],
                        'weekend_rate'   => $rr['weekend_rate'],
                        'extra_bed_rate' => $rr['extra_bed_rate'],
                        'created_at'     => $now,
                        'updated_at'     => $now,
                    ]);
                }
            }
        }

        // 10. Default Extra Charges (Biaya Tambahan — linked directly to Transaction Types & USALI Revenue COA)
        $txMap = array_column($this->db->table('pms_transaction_types')->select('id, code')->get()->getResultArray(), 'id', 'code');
        $hasEcServiceable = $this->db->query("SHOW COLUMNS FROM `pms_extra_charges` LIKE 'is_serviceable'")->getNumRows() > 0;
        $extraCharges = [
            ['code' => 'EXB',      'name' => 'Extra Bed (Rollaway)',         'category' => 'room',      'price' => 250000, 'charge_unit' => 'per_night', 'transaction_type_id' => $txMap['EXTRA_BED'] ?? null,  'coa_id' => $coaMap['41013'] ?? null, 'is_taxable' => 1, 'description' => 'Ranjang tambahan lengkap linen & bantal.',        'sort_order' => 1],
            ['code' => 'BF-ADD',   'name' => 'Additional Breakfast Buffet',  'category' => 'fnb',       'price' => 125000, 'charge_unit' => 'per_pax',   'transaction_type_id' => $txMap['FNB'] ?? null,        'coa_id' => $coaMap['42011'] ?? null, 'is_taxable' => 1, 'description' => 'Sarapan tambahan dewasa di restoran utama.',      'sort_order' => 2],
            ['code' => 'LCO',      'name' => 'Late Check-Out (Per Hour)',    'category' => 'room',      'price' => 100000, 'charge_unit' => 'per_hour',  'transaction_type_id' => $txMap['LATE_CO'] ?? null,    'coa_id' => $coaMap['41013'] ?? null, 'is_taxable' => 1, 'description' => 'Perpanjangan jam check-out setelah 13:00 WIB.',   'sort_order' => 3],
            ['code' => 'ECI',      'name' => 'Early Check-In Fee',           'category' => 'room',      'price' => 150000, 'charge_unit' => 'per_stay',  'transaction_type_id' => $txMap['EARLY_CI'] ?? null,   'coa_id' => $coaMap['41013'] ?? null, 'is_taxable' => 1, 'description' => 'Check-in lebih awal sebelum pukul 10:00 WIB.',    'sort_order' => 4],
            ['code' => 'APT-PU',   'name' => 'Airport Pick-Up / Drop-Off',   'category' => 'transport', 'price' => 350000, 'charge_unit' => 'per_item',  'transaction_type_id' => $txMap['MISC_OTHER'] ?? null, 'coa_id' => $coaMap['43014'] ?? null, 'is_taxable' => 0, 'description' => 'Antar-jemput bandara menggunakan mobil MPV.',     'sort_order' => 5],
            ['code' => 'LAU-EX',   'name' => 'Laundry Express Service',      'category' => 'laundry',   'price' => 75000,  'charge_unit' => 'per_item',  'transaction_type_id' => $txMap['LAUNDRY'] ?? null,    'coa_id' => $coaMap['43011'] ?? null, 'is_taxable' => 1, 'description' => 'Layanan cuci & setrika kilat 4 jam selesai.',     'sort_order' => 6],
            ['code' => 'BCOT',     'name' => 'Baby Cot / Crib',              'category' => 'facility',  'price' => 0,      'charge_unit' => 'per_stay',  'transaction_type_id' => $txMap['EXTRA_BED'] ?? null,  'coa_id' => $coaMap['41013'] ?? null, 'is_taxable' => 0, 'description' => 'Tempat tidur bayi (gratis sesuai ketersediaan).', 'sort_order' => 7],
            ['code' => 'KEY-LOST', 'name' => 'Lost Key Card Replacement',    'category' => 'other',     'price' => 50000,  'charge_unit' => 'per_item',  'transaction_type_id' => $txMap['MISC_OTHER'] ?? null, 'coa_id' => $coaMap['43013'] ?? null, 'is_taxable' => 0, 'description' => 'Biaya penggantian kartu akses kamar hilang.',     'sort_order' => 8],
        ];

        foreach ($extraCharges as $ec) {
            if ($this->db->table('pms_extra_charges')->where('code', $ec['code'])->countAllResults() === 0) {
                $insertData = array_merge($ec, [
                    'is_active'  => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                if ($hasEcServiceable) {
                    $insertData['is_serviceable'] = $ec['is_taxable'];
                }
                $this->db->table('pms_extra_charges')->insert($insertData);
            }
        }

        // 10b. Ensure Starter Package Breakdowns have valid COA & Transaction Type links (important on fresh install)
        if ($this->db->tableExists('pms_package_breakdowns')) {
            $fnbTx  = $txMap['FNB_RESTAURANT'] ?? ($txMap['FNB'] ?? null);
            $miscTx = $txMap['MISC_OTHER'] ?? ($txMap['FNB'] ?? null);
            $starterBreakdowns = [
                'PKG-BF'  => ['name' => 'Breakfast',            'category' => 'fnb',     'tx' => $fnbTx,                  'coa' => $coaMap['42011'] ?? ($coaMap['41020'] ?? null), 'amount' => 100000.00, 'notes' => 'Sarapan pagi per kamar/malam'],
                'PKG-LN'  => ['name' => 'Lunch',                'category' => 'fnb',     'tx' => $fnbTx,                  'coa' => $coaMap['42011'] ?? ($coaMap['41020'] ?? null), 'amount' => 125000.00, 'notes' => 'Makan siang paket grup / corporate'],
                'PKG-DN'  => ['name' => 'Dinner',               'category' => 'fnb',     'tx' => $fnbTx,                  'coa' => $coaMap['42011'] ?? ($coaMap['41020'] ?? null), 'amount' => 150000.00, 'notes' => 'Makan malam paket grup / corporate'],
                'PKG-CB'  => ['name' => 'Coffee Break',         'category' => 'banquet', 'tx' => $txMap['FNB'] ?? $fnbTx, 'coa' => $coaMap['42013'] ?? ($coaMap['42023'] ?? ($coaMap['41020'] ?? null)), 'amount' => 75000.00, 'notes' => 'Coffee break / snack meeting'],
                'PKG-MTG' => ['name' => 'Meeting Room Package', 'category' => 'meeting', 'tx' => $miscTx,                 'coa' => $coaMap['42031'] ?? ($coaMap['42013'] ?? ($coaMap['41030'] ?? null)), 'amount' => 200000.00, 'notes' => 'Alokasi ruang meeting dalam paket kamar'],
            ];
            foreach ($starterBreakdowns as $bCode => $bDef) {
                $existingB = $this->db->table('pms_package_breakdowns')->where('code', $bCode)->get()->getRowArray();
                if (! $existingB) {
                    $this->db->table('pms_package_breakdowns')->insert([
                        'code'                => $bCode,
                        'name'                => $bDef['name'],
                        'category'            => $bDef['category'],
                        'transaction_type_id' => $bDef['tx'],
                        'coa_id'              => $bDef['coa'],
                        'default_amount'      => $bDef['amount'],
                        'is_percentage'       => 0,
                        'notes'               => $bDef['notes'],
                        'is_active'           => 1,
                        'created_at'          => $now,
                        'updated_at'          => $now,
                    ]);
                } else {
                    $patch = [];
                    if (empty($existingB['transaction_type_id']) && ! empty($bDef['tx'])) {
                        $patch['transaction_type_id'] = $bDef['tx'];
                    }
                    if (empty($existingB['coa_id']) && ! empty($bDef['coa'])) {
                        $patch['coa_id'] = $bDef['coa'];
                    }
                    if (! empty($patch)) {
                        $patch['updated_at'] = $now;
                        $this->db->table('pms_package_breakdowns')->where('id', (int) $existingB['id'])->update($patch);
                    }
                }
            }
        }

        // 11. Default Bank Accounts (Rekening Bank Hotel)
        $coaMap = array_column($this->db->table('pms_coa')->select('id, code')->get()->getResultArray(), 'id', 'code');
        $bankAccounts = [
            [
                'branch_id' => $branchId, 'code' => 'BANK-BCA', 'bank_name' => 'Bank Central Asia (BCA)',
                'account_number' => '123-456-7890', 'account_holder' => 'PT OnePMS Hospitality Indonesia',
                'bank_branch' => 'KCU Sudirman Jakarta', 'currency_code' => 'IDR',
                'coa_id' => $coaMap['11040'] ?? null, 'swift_code' => 'CENAIDJA',
                'is_default' => 1, 'show_on_invoice' => 1, 'is_active' => 1,
                'notes' => 'Rekening utama penerimaan transfer tamu & corporate.',
            ],
            [
                'branch_id' => $branchId, 'code' => 'BANK-MDR', 'bank_name' => 'Bank Mandiri',
                'account_number' => '140-00-9876543-2', 'account_holder' => 'PT OnePMS Hospitality Indonesia',
                'bank_branch' => 'KC Thamrin Jakarta', 'currency_code' => 'IDR',
                'coa_id' => $coaMap['11041'] ?? null, 'swift_code' => 'BMRIIDJA',
                'is_default' => 0, 'show_on_invoice' => 1, 'is_active' => 1,
                'notes' => 'Rekening kedua untuk settlement EDC & instansi pemerintah.',
            ],
        ];

        foreach ($bankAccounts as $ba) {
            if ($this->db->table('pms_bank_accounts')->where('code', $ba['code'])->countAllResults() === 0) {
                $this->db->table('pms_bank_accounts')->insert(array_merge($ba, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
            }
        }

        // 12. Default Standard DRR Rows & Formulas (Reports -> Pengaturan DRR)
        (new \App\Models\DrrItemModel())->ensureDefaultTemplate();
    }

    private function seedHousekeepingMaster(string $now): void
    {
        $coaMap = array_column(
            $this->db->table('pms_coa')->select('id, code')->get()->getResultArray(),
            'id',
            'code'
        );

        // 1. Starter HK Inventory Items (Amenities, Minibar, Cleaning Supplies)
        if ($this->db->tableExists('pms_hk_inventory_items')) {
            $invItems = [
                // Amenities
                ['code' => 'AMN-DENT', 'name' => 'Dental Kit (Toothbrush & Paste)', 'category' => 'amenities', 'unit' => 'pcs',    'current_stock' => 250, 'min_stock' => 50, 'par_stock' => 300, 'unit_cost' => 3500,  'selling_price' => 0,     'coa_id' => null, 'location' => 'HK Store Lt. 1'],
                ['code' => 'AMN-SOAP', 'name' => 'Bath Soap Bar 30g',               'category' => 'amenities', 'unit' => 'pcs',    'current_stock' => 300, 'min_stock' => 60, 'par_stock' => 350, 'unit_cost' => 2800,  'selling_price' => 0,     'coa_id' => null, 'location' => 'HK Store Lt. 1'],
                ['code' => 'AMN-SHMP', 'name' => 'Shampoo & Conditioner 35ml',      'category' => 'amenities', 'unit' => 'btl',    'current_stock' => 220, 'min_stock' => 50, 'par_stock' => 300, 'unit_cost' => 4500,  'selling_price' => 0,     'coa_id' => null, 'location' => 'HK Store Lt. 1'],
                ['code' => 'AMN-SLIP', 'name' => 'Hotel Bedroom Slipper (Pair)',    'category' => 'amenities', 'unit' => 'pair',   'current_stock' => 180, 'min_stock' => 40, 'par_stock' => 250, 'unit_cost' => 7500,  'selling_price' => 0,     'coa_id' => null, 'location' => 'HK Store Lt. 1'],
                ['code' => 'AMN-SCAP', 'name' => 'Shower Cap & Sanitary Bag',       'category' => 'amenities', 'unit' => 'pcs',    'current_stock' => 240, 'min_stock' => 50, 'par_stock' => 300, 'unit_cost' => 2000,  'selling_price' => 0,     'coa_id' => null, 'location' => 'HK Store Lt. 1'],
                ['code' => 'AMN-WTR',  'name' => 'Complimentary Mineral Water 600ml','category'=> 'amenities', 'unit' => 'btl',    'current_stock' => 360, 'min_stock' => 80, 'par_stock' => 400, 'unit_cost' => 2500,  'selling_price' => 0,     'coa_id' => null, 'location' => 'HK Pantry'],
                // Minibar (with USALI Minibar Food 42014 & Beverage 42024 COA)
                ['code' => 'MB-COLA',  'name' => 'Coca-Cola Can 330ml',             'category' => 'minibar',   'unit' => 'can',    'current_stock' => 80,  'min_stock' => 20, 'par_stock' => 100, 'unit_cost' => 7000,  'selling_price' => 35000, 'coa_id' => $coaMap['42024'] ?? ($coaMap['42021'] ?? null), 'location' => 'Minibar Chiller'],
                ['code' => 'MB-BEER',  'name' => 'Bintang Beer Can 330ml',          'category' => 'minibar',   'unit' => 'can',    'current_stock' => 60,  'min_stock' => 15, 'par_stock' => 80,  'unit_cost' => 18000, 'selling_price' => 65000, 'coa_id' => $coaMap['42024'] ?? ($coaMap['42021'] ?? null), 'location' => 'Minibar Chiller'],
                ['code' => 'MB-JUICE', 'name' => 'Orange Juice Pack 250ml',         'category' => 'minibar',   'unit' => 'pack',   'current_stock' => 70,  'min_stock' => 20, 'par_stock' => 90,  'unit_cost' => 8500,  'selling_price' => 38000, 'coa_id' => $coaMap['42024'] ?? ($coaMap['42021'] ?? null), 'location' => 'Minibar Chiller'],
                ['code' => 'MB-CHIPS', 'name' => 'Pringles Original 107g',          'category' => 'minibar',   'unit' => 'tube',   'current_stock' => 45,  'min_stock' => 12, 'par_stock' => 60,  'unit_cost' => 22000, 'selling_price' => 55000, 'coa_id' => $coaMap['42014'] ?? ($coaMap['42011'] ?? null), 'location' => 'Minibar Store'],
                ['code' => 'MB-NUTS',  'name' => 'Roasted Cashew Nuts 80g',         'category' => 'minibar',   'unit' => 'pack',   'current_stock' => 50,  'min_stock' => 15, 'par_stock' => 60,  'unit_cost' => 19000, 'selling_price' => 48000, 'coa_id' => $coaMap['42014'] ?? ($coaMap['42011'] ?? null), 'location' => 'Minibar Store'],
                // Cleaning Supplies
                ['code' => 'CLN-MPC',  'name' => 'Multi-Purpose Cleaner 5L',        'category' => 'cleaning',  'unit' => 'gallon', 'current_stock' => 18,  'min_stock' => 5,  'par_stock' => 25,  'unit_cost' => 85000, 'selling_price' => 0,     'coa_id' => null, 'location' => 'Chemical Room'],
                ['code' => 'CLN-GLS',  'name' => 'Glass & Mirror Cleaner 5L',       'category' => 'cleaning',  'unit' => 'gallon', 'current_stock' => 14,  'min_stock' => 4,  'par_stock' => 20,  'unit_cost' => 75000, 'selling_price' => 0,     'coa_id' => null, 'location' => 'Chemical Room'],
                ['code' => 'CLN-TBC',  'name' => 'Toilet Bowl Disinfectant 5L',     'category' => 'cleaning',  'unit' => 'gallon', 'current_stock' => 16,  'min_stock' => 5,  'par_stock' => 24,  'unit_cost' => 92000, 'selling_price' => 0,     'coa_id' => null, 'location' => 'Chemical Room'],
                ['code' => 'CLN-MFR',  'name' => 'Microfiber Cleaning Cloth',       'category' => 'cleaning',  'unit' => 'pcs',    'current_stock' => 60,  'min_stock' => 20, 'par_stock' => 80,  'unit_cost' => 12000, 'selling_price' => 0,     'coa_id' => null, 'location' => 'HK Equipment'],
                ['code' => 'CLN-BAG',  'name' => 'Trash Bag Roll (Black 60x80)',    'category' => 'cleaning',  'unit' => 'roll',   'current_stock' => 35,  'min_stock' => 10, 'par_stock' => 50,  'unit_cost' => 24000, 'selling_price' => 0,     'coa_id' => null, 'location' => 'HK Store Lt. 1'],
            ];

            foreach ($invItems as $it) {
                if ($this->db->table('pms_hk_inventory_items')->where('code', $it['code'])->countAllResults() === 0) {
                    $this->db->table('pms_hk_inventory_items')->insert(array_merge($it, [
                        'is_taxable'       => $it['category'] === 'minibar' ? 1 : 0,
                        'is_serviceable'   => $it['category'] === 'minibar' ? 1 : 0,
                        'is_tax_inclusive' => 0,
                        'is_active'        => 1,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]));
                }
            }
        }

        // 2. Starter Linen Items & Par Stock
        if ($this->db->tableExists('pms_hk_linen_items')) {
            $linenItems = [
                ['code' => 'LIN-SHT-K', 'name' => 'Flat Sheet King (280x280 TC300)', 'category' => 'bed_linen',  'unit' => 'pcs', 'par_per_room' => 2.00, 'target_par_level' => 3.0, 'qty_clean' => 80,  'qty_dirty' => 15, 'qty_in_laundry' => 10, 'qty_damaged' => 2, 'unit_cost' => 185000],
                ['code' => 'LIN-SHT-T', 'name' => 'Flat Sheet Twin (180x280 TC300)', 'category' => 'bed_linen',  'unit' => 'pcs', 'par_per_room' => 2.00, 'target_par_level' => 3.0, 'qty_clean' => 90,  'qty_dirty' => 12, 'qty_in_laundry' => 8,  'qty_damaged' => 1, 'unit_cost' => 135000],
                ['code' => 'LIN-DUV-K', 'name' => 'Duvet Cover King (TC300)',        'category' => 'bed_linen',  'unit' => 'pcs', 'par_per_room' => 1.00, 'target_par_level' => 3.0, 'qty_clean' => 45,  'qty_dirty' => 8,  'qty_in_laundry' => 6,  'qty_damaged' => 1, 'unit_cost' => 260000],
                ['code' => 'LIN-PIL',   'name' => 'Pillow Case Standard (50x70)',    'category' => 'bed_linen',  'unit' => 'pcs', 'par_per_room' => 4.00, 'target_par_level' => 3.0, 'qty_clean' => 180, 'qty_dirty' => 30, 'qty_in_laundry' => 20, 'qty_damaged' => 4, 'unit_cost' => 42000],
                ['code' => 'LIN-BTWL',  'name' => 'Bath Towel 550 GSM (70x140)',     'category' => 'bath_linen', 'unit' => 'pcs', 'par_per_room' => 2.00, 'target_par_level' => 4.0, 'qty_clean' => 120, 'qty_dirty' => 25, 'qty_in_laundry' => 15, 'qty_damaged' => 3, 'unit_cost' => 95000],
                ['code' => 'LIN-HTWL',  'name' => 'Hand Towel 500 GSM (35x75)',      'category' => 'bath_linen', 'unit' => 'pcs', 'par_per_room' => 2.00, 'target_par_level' => 4.0, 'qty_clean' => 110, 'qty_dirty' => 18, 'qty_in_laundry' => 12, 'qty_damaged' => 2, 'unit_cost' => 45000],
                ['code' => 'LIN-BMAT',  'name' => 'Bath Mat 700 GSM (50x75)',        'category' => 'bath_linen', 'unit' => 'pcs', 'par_per_room' => 1.00, 'target_par_level' => 4.0, 'qty_clean' => 65,  'qty_dirty' => 10, 'qty_in_laundry' => 8,  'qty_damaged' => 1, 'unit_cost' => 65000],
                ['code' => 'LIN-TBL',   'name' => 'Banquet Table Cloth Round 280cm', 'category' => 'fnb_linen',  'unit' => 'pcs', 'par_per_room' => 0.50, 'target_par_level' => 3.0, 'qty_clean' => 40,  'qty_dirty' => 6,  'qty_in_laundry' => 4,  'qty_damaged' => 0, 'unit_cost' => 175000],
            ];

            foreach ($linenItems as $li) {
                if ($this->db->table('pms_hk_linen_items')->where('code', $li['code'])->countAllResults() === 0) {
                    $this->db->table('pms_hk_linen_items')->insert(array_merge($li, [
                        'is_active'  => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]));
                }
            }
        }

        // 3. HK Master Options (DB-driven lookup: Task Types, L&F Categories, Linen Categories, Guest Laundry Services)
        if ($this->db->tableExists('pms_hk_master_options')) {
            $hkOpts = [
                // Task Types
                ['task_type', 'Checkout Cleaning',  'Pembersihan Check-Out',   'Checkout Cleaning',  1],
                ['task_type', 'Stayover Cleaning',  'Pembersihan Stayover',    'Stayover Cleaning',  2],
                ['task_type', 'Deep Cleaning',      'Deep Cleaning / General', 'Deep Cleaning',      3],
                ['task_type', 'Turndown Service',   'Turndown Service',        'Turndown Service',   4],
                ['task_type', 'VIP Setup',          'Setup Kamar VIP',         'VIP Setup',          5],
                ['task_type', 'Extra Request',      'Permintaan Tambahan Tamu','Extra Request',      6],
                ['task_type', 'Inspection Rework',  'Perbaikan Ulang Inspeksi','Inspection Rework',  7],
                // Lost & Found Categories
                ['lf_category', 'Electronics',         'Elektronik & Gadget',     'Electronics',         1],
                ['lf_category', 'Clothing & Apparel',  'Pakaian & Aksesoris',     'Clothing & Apparel',  2],
                ['lf_category', 'Jewelry & Valuables', 'Perhiasan & Barang Berharga','Jewelry & Valuables',3],
                ['lf_category', 'Documents & Cards',   'Dokumen & Kartu Identitas','Documents & Cards',  4],
                ['lf_category', 'Bags & Luggage',      'Tas & Koper',             'Bags & Luggage',      5],
                ['lf_category', 'Personal Items',      'Perlengkapan Pribadi',    'Personal Items',      6],
                ['lf_category', 'General',             'Umum / Lainnya',          'General',             7],
                // Linen Categories
                ['linen_category', 'bed_linen',  'Linen Tempat Tidur (Bed Linen)',  'Bed Linen',          1],
                ['linen_category', 'bath_linen', 'Linen Kamar Mandi (Bath Linen)',  'Bath Linen',         2],
                ['linen_category', 'fnb_linen',  'Linen F&B & Banquet',             'F&B / Banquet Linen',3],
                ['linen_category', 'uniform',    'Seragam Karyawan',                'Staff Uniform',      4],
                ['linen_category', 'other',      'Linen Lainnya',                   'Other Linen',        5],
                // Guest Laundry Service Types
                ['laundry_service', 'Regular',       'Reguler (Cuci & Setrika)',   'Regular',       1],
                ['laundry_service', 'Express',       'Ekspres (4 Jam Selesai)',    'Express',       2],
                ['laundry_service', 'Dry Cleaning',  'Dry Cleaning',               'Dry Cleaning',  3],
                ['laundry_service', 'Pressing Only', 'Setrika Saja (Pressing)',    'Pressing Only', 4],
            ];
            foreach ($hkOpts as [$grp, $code, $nid, $nen, $ord]) {
                $exists = $this->db->table('pms_hk_master_options')
                    ->where('option_group', $grp)
                    ->where('code', $code)
                    ->countAllResults();
                if ($exists === 0) {
                    $this->db->table('pms_hk_master_options')->insert([
                        'option_group' => $grp,
                        'code'         => $code,
                        'name_id'      => $nid,
                        'name_en'      => $nen,
                        'sort_order'   => $ord,
                        'is_active'    => 1,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                }
            }
        }

        // 4. HK Room Inspection Criteria (DB-driven weighted checklist)
        if ($this->db->tableExists('pms_hk_inspection_criteria')) {
            $criteria = [
                ['BED_LINEN',        'Tempat Tidur & Kerapian Linen',         'Bed Making & Linen Presentation',   25, 1],
                ['BATHROOM',         'Kamar Mandi, Sanitasi & Amenities',     'Bathroom Sanitation & Amenities',     25, 2],
                ['FLOOR_DUSTING',    'Kebersihan Lantai, Kaca & Dusting',     'Floor, Glass & Furniture Dusting',    20, 3],
                ['MINIBAR_SUPPLIES', 'Kelengkapan Minibar & Guest Supplies',  'Minibar & Guest Supplies Setup',      15, 4],
                ['EQUIPMENT_SAFETY', 'AC, TV, Lampu & Kunci Keamanan',        'AC, TV, Lighting & Safety Locks',     15, 5],
            ];
            foreach ($criteria as [$code, $nid, $nen, $wt, $ord]) {
                if ($this->db->table('pms_hk_inspection_criteria')->where('code', $code)->countAllResults() === 0) {
                    $this->db->table('pms_hk_inspection_criteria')->insert([
                        'code'       => $code,
                        'name_id'    => $nid,
                        'name_en'    => $nen,
                        'weight'     => $wt,
                        'sort_order' => $ord,
                        'is_active'  => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // 5. Standard Guest Laundry Items in Master Extra Charges (pms_extra_charges -> category='laundry')
        $txMap = array_column($this->db->table('pms_transaction_types')->select('id, code')->get()->getResultArray(), 'id', 'code');
        $hasEcServiceable = $this->db->query("SHOW COLUMNS FROM `pms_extra_charges` LIKE 'is_serviceable'")->getNumRows() > 0;
        $laundryCharges = [
            ['code' => 'LAU-SHIRT', 'name' => 'Laundry — Shirt / Kemeja',          'price' => 35000, 'sort_order' => 21],
            ['code' => 'LAU-TSHRT', 'name' => 'Laundry — T-Shirt / Kaos',          'price' => 25000, 'sort_order' => 22],
            ['code' => 'LAU-TROUS', 'name' => 'Laundry — Trousers / Celana Panjang','price'=> 40000, 'sort_order' => 23],
            ['code' => 'LAU-JEANS', 'name' => 'Laundry — Jeans',                   'price' => 45000, 'sort_order' => 24],
            ['code' => 'LAU-DRESS', 'name' => 'Laundry — Dress / Gaun',            'price' => 65000, 'sort_order' => 25],
            ['code' => 'LAU-SUIT',  'name' => 'Laundry — Suit / Jas (2 pcs)',      'price' => 95000, 'sort_order' => 26],
            ['code' => 'LAU-JACKT', 'name' => 'Laundry — Jacket / Blazer',         'price' => 60000, 'sort_order' => 27],
            ['code' => 'LAU-UNDWR', 'name' => 'Laundry — Underwear / Socks',       'price' => 15000, 'sort_order' => 28],
        ];
        foreach ($laundryCharges as $lc) {
            if ($this->db->table('pms_extra_charges')->where('code', $lc['code'])->countAllResults() === 0) {
                $row = [
                    'code'                => $lc['code'],
                    'name'                => $lc['name'],
                    'category'            => 'laundry',
                    'price'               => $lc['price'],
                    'charge_unit'         => 'per_item',
                    'transaction_type_id' => $txMap['LAUNDRY'] ?? null,
                    'coa_id'              => $coaMap['43011'] ?? null,
                    'is_taxable'          => 1,
                    'is_tax_inclusive'    => 0,
                    'description'         => 'Tarif standar laundry pakaian tamu (terhubung ke Housekeeping -> Laundry Tamu).',
                    'sort_order'          => $lc['sort_order'],
                    'is_active'           => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ];
                if ($hasEcServiceable) {
                    $row['is_serviceable'] = 1;
                }
                $this->db->table('pms_extra_charges')->insert($row);
            }
        }
    }

    private function seedFnbMaster(string $now): void
    {
        if (! $this->db->tableExists('pms_fnb_outlets')) {
            return;
        }

        $coaMap = array_column($this->db->table('pms_coa')->select('id, code')->get()->getResultArray(), 'id', 'code');
        $mainBranch = $this->db->table('pms_branches')->orderBy('is_main', 'DESC')->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();
        $branchId = $mainBranch ? (int) $mainBranch['id'] : null;

        // 1. Starter Outlets (linked to USALI Revenue & Cash Outlet COA)
        $outlets = [
            ['code' => 'OUT-RESTO', 'name' => 'Nusantara Restaurant',  'outlet_type' => 'restaurant',   'food_coa' => '42011', 'bev_coa' => '42021', 'cash_coa' => '11011', 'open_time' => '06:00:00', 'close_time' => '23:00:00', 'description' => 'All-day dining restaurant & breakfast buffet.'],
            ['code' => 'OUT-LNG',   'name' => 'Sky Lounge & Bar',      'outlet_type' => 'lounge',       'food_coa' => '42011', 'bev_coa' => '42021', 'cash_coa' => '11011', 'open_time' => '11:00:00', 'close_time' => '23:59:00', 'description' => 'Lobby lounge, coffee bar & evening cocktails.'],
            ['code' => 'OUT-RS',    'name' => 'In-Room Dining (24H)',  'outlet_type' => 'room_service', 'food_coa' => '42012', 'bev_coa' => '42022', 'cash_coa' => '11011', 'open_time' => '00:00:00', 'close_time' => '23:59:00', 'description' => 'Layanan Room Service 24 jam langsung ke kamar tamu.'],
        ];
        foreach ($outlets as $o) {
            if ($this->db->table('pms_fnb_outlets')->where('code', $o['code'])->countAllResults() === 0) {
                $this->db->table('pms_fnb_outlets')->insert([
                    'code'        => $o['code'],
                    'name'        => $o['name'],
                    'outlet_type' => $o['outlet_type'],
                    'branch_id'   => $branchId,
                    'food_coa_id' => $coaMap[$o['food_coa']] ?? null,
                    'bev_coa_id'  => $coaMap[$o['bev_coa']] ?? null,
                    'cash_coa_id' => $coaMap[$o['cash_coa']] ?? ($coaMap['11010'] ?? null),
                    'open_time'   => $o['open_time'],
                    'close_time'  => $o['close_time'],
                    'description' => $o['description'],
                    'is_active'   => 1,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }
        $outletMap = array_column($this->db->table('pms_fnb_outlets')->select('id, code')->get()->getResultArray(), 'id', 'code');

        // 2. Starter Tables
        $restoId = $outletMap['OUT-RESTO'] ?? null;
        $lngId   = $outletMap['OUT-LNG'] ?? null;
        if ($restoId && $this->db->table('pms_fnb_tables')->countAllResults() === 0) {
            $tables = [];
            for ($i = 1; $i <= 8; $i++) {
                $tables[] = [
                    'outlet_id'  => $restoId,
                    'table_no'   => 'T-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                    'table_name' => 'Table ' . $i,
                    'capacity'   => $i <= 4 ? 4 : ($i <= 6 ? 2 : 6),
                    'area'       => $i <= 6 ? 'Indoor Main' : 'Terrace / Outdoor',
                    'status'     => 'Available',
                    'is_active'  => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if ($lngId) {
                for ($i = 1; $i <= 4; $i++) {
                    $tables[] = [
                        'outlet_id'  => $lngId,
                        'table_no'   => 'L-' . str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                        'table_name' => 'Lounge Sofa ' . $i,
                        'capacity'   => 4,
                        'area'       => 'Lounge Area',
                        'status'     => 'Available',
                        'is_active'  => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            $this->db->table('pms_fnb_tables')->insertBatch($tables);
        }

        // 3. Starter Menu Categories
        $cats = [
            ['code' => 'CAT-MAIN', 'name' => 'Main Course',      'item_type' => 'food',     'coa' => '42011', 'sort' => 1],
            ['code' => 'CAT-APP',  'name' => 'Appetizer & Soup', 'item_type' => 'food',     'coa' => '42011', 'sort' => 2],
            ['code' => 'CAT-DES',  'name' => 'Dessert & Pastry', 'item_type' => 'food',     'coa' => '42011', 'sort' => 3],
            ['code' => 'CAT-COF',  'name' => 'Coffee & Tea',     'item_type' => 'beverage', 'coa' => '42021', 'sort' => 4],
            ['code' => 'CAT-JUI',  'name' => 'Juice & Mocktail', 'item_type' => 'beverage', 'coa' => '42021', 'sort' => 5],
            ['code' => 'CAT-SOFT', 'name' => 'Soft Drink & Beer','item_type' => 'beverage', 'coa' => '42021', 'sort' => 6],
        ];
        foreach ($cats as $c) {
            if ($this->db->table('pms_fnb_categories')->where('code', $c['code'])->countAllResults() === 0) {
                $this->db->table('pms_fnb_categories')->insert([
                    'code'       => $c['code'],
                    'name'       => $c['name'],
                    'item_type'  => $c['item_type'],
                    'coa_id'     => $coaMap[$c['coa']] ?? null,
                    'sort_order' => $c['sort'],
                    'is_active'  => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
        $catMap = array_column($this->db->table('pms_fnb_categories')->select('id, code')->get()->getResultArray(), 'id', 'code');

        // 4. Starter Ingredients (F&B Stock)
        $ings = [
            ['code' => 'ING-RICE', 'name' => 'Beras Pandan Wangi',        'category' => 'Dry Goods',    'unit' => 'kg',  'stock' => 45, 'min' => 10, 'par' => 60, 'cost' => 16000,  'loc' => 'Dry Store'],
            ['code' => 'ING-CHKN', 'name' => 'Daging Ayam Fillet',        'category' => 'Meat & Poultry','unit'=> 'kg',  'stock' => 22, 'min' => 8,  'par' => 35, 'cost' => 48000,  'loc' => 'Chiller Meat'],
            ['code' => 'ING-BEEF', 'name' => 'Beef Sirloin Imported',     'category' => 'Meat & Poultry','unit'=> 'kg',  'stock' => 14, 'min' => 5,  'par' => 20, 'cost' => 165000, 'loc' => 'Chiller Meat'],
            ['code' => 'ING-EGG',  'name' => 'Telur Ayam Negeri',         'category' => 'Dairy & Egg',  'unit' => 'pcs', 'stock' => 180,'min' => 50, 'par' => 240,'cost' => 2200,   'loc' => 'Chiller Dairy'],
            ['code' => 'ING-OIL',  'name' => 'Minyak Goreng Premium',     'category' => 'Dry Goods',    'unit' => 'ltr', 'stock' => 30, 'min' => 10, 'par' => 40, 'cost' => 19000,  'loc' => 'Dry Store'],
            ['code' => 'ING-COFB', 'name' => 'Arabica Espresso Beans',    'category' => 'Beverage Raw', 'unit' => 'kg',  'stock' => 8,  'min' => 2,  'par' => 12, 'cost' => 240000, 'loc' => 'Bar Store'],
            ['code' => 'ING-MILK', 'name' => 'Fresh Milk Full Cream',     'category' => 'Dairy & Egg',  'unit' => 'ltr', 'stock' => 24, 'min' => 8,  'par' => 36, 'cost' => 21000,  'loc' => 'Bar Chiller'],
            ['code' => 'ING-ORNG', 'name' => 'Jeruk Peras Segar',         'category' => 'Produce',      'unit' => 'kg',  'stock' => 15, 'min' => 5,  'par' => 25, 'cost' => 26000,  'loc' => 'Produce Chiller'],
            ['code' => 'ING-BREAD','name' => 'Artisan Toast Bread Loaf',  'category' => 'Bakery',       'unit' => 'pcs', 'stock' => 40, 'min' => 10, 'par' => 50, 'cost' => 4500,   'loc' => 'Pastry'],
            ['code' => 'ING-SYRP', 'name' => 'Simple Sugar & Mint Syrup', 'category' => 'Beverage Raw', 'unit' => 'ltr', 'stock' => 10, 'min' => 3,  'par' => 15, 'cost' => 32000,  'loc' => 'Bar Store'],
        ];
        foreach ($ings as $ig) {
            if ($this->db->table('pms_fnb_ingredients')->where('code', $ig['code'])->countAllResults() === 0) {
                $this->db->table('pms_fnb_ingredients')->insert([
                    'code'             => $ig['code'],
                    'name'             => $ig['name'],
                    'category'         => $ig['category'],
                    'unit'             => $ig['unit'],
                    'current_stock'    => $ig['stock'],
                    'min_stock'        => $ig['min'],
                    'par_stock'        => $ig['par'],
                    'unit_cost'        => $ig['cost'],
                    'storage_location' => $ig['loc'],
                    'is_active'        => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }
        }
        $ingMap = array_column($this->db->table('pms_fnb_ingredients')->select('id, code')->get()->getResultArray(), 'id', 'code');

        // 5. Starter F&B Menus (linked to Outlets, Categories & USALI COAs)
        $rsId  = $outletMap['OUT-RS'] ?? $restoId;
        $menus = [
            ['code' => 'MNU-NSG',  'name' => 'Nasi Goreng Nusantara Spesial', 'outlet' => $restoId, 'cat' => 'CAT-MAIN', 'type' => 'food',     'station' => 'Hot Kitchen',  'price' => 85000,  'cost' => 21000, 'coa' => '42011'],
            ['code' => 'MNU-STK',  'name' => 'Grilled Sirloin Steak 200g',    'outlet' => $restoId, 'cat' => 'CAT-MAIN', 'type' => 'food',     'station' => 'Hot Kitchen',  'price' => 185000, 'cost' => 58000, 'coa' => '42011'],
            ['code' => 'MNU-CLUB', 'name' => 'Hotel Club Sandwich & Fries',   'outlet' => $rsId,    'cat' => 'CAT-APP',  'type' => 'food',     'station' => 'Cold Kitchen', 'price' => 75000,  'cost' => 19500, 'coa' => '42012'],
            ['code' => 'MNU-SOPB', 'name' => 'Sop Buntut Klasik + Nasi',      'outlet' => $restoId, 'cat' => 'CAT-MAIN', 'type' => 'food',     'station' => 'Hot Kitchen',  'price' => 135000, 'cost' => 42000, 'coa' => '42011'],
            ['code' => 'MNU-CAKE', 'name' => 'Belgian Chocolate Lava Cake',   'outlet' => $restoId, 'cat' => 'CAT-DES',  'type' => 'food',     'station' => 'Pastry',       'price' => 62000,  'cost' => 15000, 'coa' => '42011'],
            ['code' => 'MNU-CAP',  'name' => 'Cappuccino / Caffe Latte',      'outlet' => $lngId,   'cat' => 'CAT-COF',  'type' => 'beverage', 'station' => 'Bar',          'price' => 45000,  'cost' => 9500,  'coa' => '42021'],
            ['code' => 'MNU-AMRC', 'name' => 'Iced / Hot Americano',          'outlet' => $lngId,   'cat' => 'CAT-COF',  'type' => 'beverage', 'station' => 'Bar',          'price' => 38000,  'cost' => 5200,  'coa' => '42021'],
            ['code' => 'MNU-ORGJ', 'name' => 'Fresh Squeezed Orange Juice',   'outlet' => $lngId,   'cat' => 'CAT-JUI',  'type' => 'beverage', 'station' => 'Bar',          'price' => 48000,  'cost' => 11000, 'coa' => '42021'],
            ['code' => 'MNU-MOJT', 'name' => 'Virgin Lychee Mint Mojito',     'outlet' => $lngId,   'cat' => 'CAT-JUI',  'type' => 'beverage', 'station' => 'Bar',          'price' => 52000,  'cost' => 9000,  'coa' => '42021'],
        ];
        foreach ($menus as $mn) {
            if ($this->db->table('pms_fnb_menus')->where('code', $mn['code'])->countAllResults() === 0) {
                $this->db->table('pms_fnb_menus')->insert([
                    'code'             => $mn['code'],
                    'name'             => $mn['name'],
                    'outlet_id'        => $mn['outlet'] ?: $restoId,
                    'category_id'      => $catMap[$mn['cat']] ?? null,
                    'item_type'        => $mn['type'],
                    'kitchen_station'  => $mn['station'],
                    'selling_price'    => $mn['price'],
                    'cost_price'       => $mn['cost'],
                    'coa_id'           => $coaMap[$mn['coa']] ?? null,
                    'is_taxable'       => 1,
                    'is_serviceable'   => 1,
                    'is_tax_inclusive' => 0,
                    'is_available'     => 1,
                    'is_active'        => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }
        }
        $menuMap = array_column($this->db->table('pms_fnb_menus')->select('id, code')->get()->getResultArray(), 'id', 'code');

        // 6. Starter Recipes (for Recipe Costing & Auto Stock Deduction)
        if ($this->db->table('pms_fnb_recipes')->countAllResults() === 0) {
            $recipes = [
                ['MNU-NSG', 'ING-RICE', 0.250, 'kg'],
                ['MNU-NSG', 'ING-CHKN', 0.120, 'kg'],
                ['MNU-NSG', 'ING-EGG',  1.000, 'pcs'],
                ['MNU-NSG', 'ING-OIL',  0.040, 'ltr'],
                ['MNU-STK', 'ING-BEEF', 0.220, 'kg'],
                ['MNU-STK', 'ING-OIL',  0.030, 'ltr'],
                ['MNU-CAP', 'ING-COFB', 0.018, 'kg'],
                ['MNU-CAP', 'ING-MILK', 0.180, 'ltr'],
                ['MNU-ORGJ','ING-ORNG', 0.350, 'kg'],
            ];
            $batch = [];
            foreach ($recipes as [$mc, $ic, $q, $u]) {
                if (isset($menuMap[$mc], $ingMap[$ic])) {
                    $batch[] = [
                        'menu_id'       => (int) $menuMap[$mc],
                        'ingredient_id' => (int) $ingMap[$ic],
                        'qty'           => $q,
                        'unit'          => $u,
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ];
                }
            }
            if (! empty($batch)) {
                $this->db->table('pms_fnb_recipes')->insertBatch($batch);
            }
        }
    }

    private function seedRebateMaster(string $now): void
    {
        // 1. Master Rebate Reason Categories (DB-driven, dual-language)
        if ($this->db->tableExists('pms_rebate_reasons')) {
            $reasons = [
                ['code' => 'POSTING_ERR',     'name_id' => 'Salah Posting / Kesalahan Kasir',     'name_en' => 'Posting Error / Cashier Mistake',      'sort' => 1],
                ['code' => 'GUEST_COMPLAINT', 'name_id' => 'Komplain Tamu / Service Recovery',    'name_en' => 'Guest Complaint / Service Recovery',   'sort' => 2],
                ['code' => 'RATE_ADJUST',     'name_id' => 'Koreksi Tarif / Kesepakatan Kontrak', 'name_en' => 'Rate Adjustment / Contract Agreement', 'sort' => 3],
                ['code' => 'COMPLIMENTARY',   'name_id' => 'Complimentary / Kebijakan Manajemen', 'name_en' => 'Complimentary / Management Courtesy',  'sort' => 4],
                ['code' => 'TAX_SYSTEM',      'name_id' => 'Koreksi Pajak / Sistem',              'name_en' => 'Tax / System Adjustment',              'sort' => 5],
                ['code' => 'OTHER',           'name_id' => 'Lainnya (Jelaskan di Keterangan)',    'name_en' => 'Other (Specify in Detail Notes)',      'sort' => 6],
            ];
            foreach ($reasons as $r) {
                if ($this->db->table('pms_rebate_reasons')->where('code', $r['code'])->countAllResults() === 0) {
                    $this->db->table('pms_rebate_reasons')->insert([
                        'code'       => $r['code'],
                        'name_id'    => $r['name_id'],
                        'name_en'    => $r['name_en'],
                        'sort_order' => $r['sort'],
                        'is_active'  => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        // 2. Register Rebate & Allowance Approval menu item under Front Office > Cashier
        $cashierSub = $this->db->table('pms_sub_menus')->where('sub_key', 'cashier')->get()->getRowArray();
        if ($cashierSub) {
            $item = $this->db->table('pms_menu_items')->where('item_key', 'rebate_approval')->get()->getRowArray();
            if (! $item) {
                $this->db->table('pms_menu_items')->insert([
                    'sub_menu_id' => (int) $cashierSub['id'],
                    'item_key'    => 'rebate_approval',
                    'name_id'     => 'Approval Rebate',
                    'name_en'     => 'Rebate Approval',
                    'icon'        => 'cil-contrast',
                    'route'       => 'front-office/rebate-approval',
                    'sort_order'  => 6,
                    'is_active'   => 1,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
                $item = $this->db->table('pms_menu_items')->where('item_key', 'rebate_approval')->get()->getRowArray();
            }

            // Grant access to relevant FO & Accounting approval roles
            if ($item && $this->db->tableExists('pms_role_permissions')) {
                $roleKeys = ['manager', 'om', 'fom', 'fo_spv', 'fo_cashier', 'night_auditor', 'ca', 'auditor'];
                $roles    = $this->db->table('pms_roles')->whereIn('role_key', $roleKeys)->get()->getResultArray();
                $modId    = (int) ($cashierSub['module_id'] ?? 2);
                $subId    = (int) $cashierSub['id'];
                $itemId   = (int) $item['id'];

                foreach ($roles as $rl) {
                    $rid = (int) $rl['id'];
                    $exists = $this->db->table('pms_role_permissions')
                        ->where('role_id', $rid)
                        ->where('menu_item_id', $itemId)
                        ->countAllResults();
                    if ($exists === 0) {
                        $canApprove = in_array($rl['role_key'], ['manager', 'om', 'fom', 'ca', 'auditor'], true) ? 1 : 0;
                        $this->db->table('pms_role_permissions')->insert([
                            'role_id'      => $rid,
                            'module_id'    => $modId,
                            'sub_menu_id'  => $subId,
                            'menu_item_id' => $itemId,
                            'can_view'     => 1,
                            'can_create'   => 1,
                            'can_edit'     => $canApprove,
                            'can_delete'   => 0,
                            'created_at'   => $now,
                            'updated_at'   => $now,
                        ]);
                    }
                }
            }
        }
    }

    private function seedSecurityMaster(string $now): void
    {
        if ($this->db->tableExists('pms_security_settings') && $this->db->table('pms_security_settings')->countAllResults() === 0) {
            $this->db->table('pms_security_settings')->insert([
                'enforce_ip_whitelist'    => 0,
                'allow_localhost'         => 1,
                'enforce_device_approval' => 1,
                'single_session_per_user' => 1,
                'require_2fa_privileged'  => 0,
                'max_login_attempts'      => 5,
                'lockout_minutes'         => 15,
                'session_idle_minutes'    => 30,
                'created_at'              => $now,
                'updated_at'              => $now,
            ]);
        }

        if ($this->db->tableExists('pms_ip_whitelist') && $this->db->table('pms_ip_whitelist')->countAllResults() === 0) {
            $this->db->table('pms_ip_whitelist')->insert([
                'label'      => 'Local Server / Loopback',
                'ip_or_cidr' => '127.0.0.1',
                'notes'      => 'Default local host access',
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $sysSub = $this->db->table('pms_sub_menus')->where('sub_key', 'system')->get()->getRowArray();
        if ($sysSub) {
            $item = $this->db->table('pms_menu_items')->where('item_key', 'security_devices')->get()->getRowArray();
            if (! $item) {
                $this->db->table('pms_menu_items')->insert([
                    'sub_menu_id' => (int) $sysSub['id'],
                    'item_key'    => 'security_devices',
                    'name_id'     => 'Keamanan & Device',
                    'name_en'     => 'Security & Devices',
                    'icon'        => 'cil-shield-alt',
                    'route'       => 'setup/security',
                    'sort_order'  => 5,
                    'is_active'   => 1,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
                $item = $this->db->table('pms_menu_items')->where('item_key', 'security_devices')->get()->getRowArray();
            }

            if ($item && $this->db->tableExists('pms_role_permissions')) {
                $roles  = $this->db->table('pms_roles')->whereIn('role_key', ['manager', 'it_manager'])->get()->getResultArray();
                $modId  = (int) ($sysSub['module_id'] ?? 10);
                $subId  = (int) $sysSub['id'];
                $itemId = (int) $item['id'];

                foreach ($roles as $rl) {
                    $rid = (int) $rl['id'];
                    $exists = $this->db->table('pms_role_permissions')
                        ->where('role_id', $rid)
                        ->where('menu_item_id', $itemId)
                        ->countAllResults();
                    if ($exists === 0) {
                        $this->db->table('pms_role_permissions')->insert([
                            'role_id'      => $rid,
                            'module_id'    => $modId,
                            'sub_menu_id'  => $subId,
                            'menu_item_id' => $itemId,
                            'can_view'     => 1,
                            'can_create'   => 1,
                            'can_edit'     => 1,
                            'can_delete'   => 1,
                            'created_at'   => $now,
                            'updated_at'   => $now,
                        ]);
                    }
                }
            }
        }
    }
}
