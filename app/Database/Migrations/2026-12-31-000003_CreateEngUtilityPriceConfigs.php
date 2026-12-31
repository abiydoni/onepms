<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEngUtilityPriceConfigs extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        // 1. Create pms_eng_utility_configs (per-property / city standard utility tariff setup)
        if (! $this->db->tableExists('pms_eng_utility_configs')) {
            $this->forge->addField([
                'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'branch_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'city_name'         => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'ct_multiplier'     => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 800.00],
                'lwbp_price'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 1035.78],
                'wbp_price'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 1553.67],
                'pdam_water_price'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 12500.00],
                'gas_kitchen_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 14000.00],
                'gas_kitchen_unit'  => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'unit'],
                'solar_fuel_price'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 20400.00],
                'notes'             => ['type' => 'TEXT', 'null' => true],
                'created_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('branch_id');
            $this->forge->createTable('pms_eng_utility_configs', true);

            // Seed default standard utility rates for main branch (or global fallback)
            $mainBranch = $this->db->tableExists('pms_branches')
                ? $this->db->table('pms_branches')
                    ->select('id, city, name')
                    ->where('is_active', 1)
                    ->where('deleted_at', null)
                    ->orderBy('is_main', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->limit(1)
                    ->get()->getRowArray()
                : null;

            $cityName = $mainBranch['city'] ?? null;
            if (! $cityName && $this->db->tableExists('pms_companies')) {
                $comp     = $this->db->table('pms_companies')->select('city')->orderBy('id', 'ASC')->get()->getRowArray();
                $cityName = $comp['city'] ?? 'Jakarta';
            }

            $this->db->table('pms_eng_utility_configs')->insert([
                'branch_id'         => $mainBranch ? (int) $mainBranch['id'] : null,
                'city_name'         => $cityName ?: 'Jakarta',
                'ct_multiplier'     => 800.00,
                'lwbp_price'        => 1035.78,
                'wbp_price'         => 1553.67,
                'pdam_water_price'  => 12500.00,
                'gas_kitchen_price' => 14000.00,
                'gas_kitchen_unit'  => 'unit',
                'solar_fuel_price'  => 20400.00,
                'notes'             => 'Tarif standar utilitas properti (PLN LWBP/WBP + CT Multiplier, PDAM, Gas Kitchen, Solar Genset).',
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }

        // 2. Extend pms_eng_energy_logs with branch_id, sub_type (LWBP/WBP/PDAM/GAS_KITCHEN/SOLAR_FUEL), ct_multiplier, raw_diff
        if ($this->db->tableExists('pms_eng_energy_logs')) {
            $cols = $this->db->getFieldNames('pms_eng_energy_logs');
            $add  = [];
            if (! in_array('branch_id', $cols, true)) {
                $add['branch_id'] = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'id'];
            }
            if (! in_array('sub_type', $cols, true)) {
                $add['sub_type'] = ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'meter_type'];
            }
            if (! in_array('ct_multiplier', $cols, true)) {
                $add['ct_multiplier'] = ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 1.00, 'after' => 'curr_reading'];
            }
            if (! in_array('raw_diff', $cols, true)) {
                $add['raw_diff'] = ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => 0.00, 'after' => 'ct_multiplier'];
            }
            if (! empty($add)) {
                $this->forge->addColumn('pms_eng_energy_logs', $add);
            }
        }

        // 3. Register Engineering -> Energy -> Utility Price Setup menu item & grant permissions
        if ($this->db->tableExists('pms_sub_menus') && $this->db->tableExists('pms_menu_items')) {
            $energySub = $this->db->table('pms_sub_menus')
                ->where('sub_key', 'energy')
                ->where('deleted_at', null)
                ->get()->getRowArray();

            if ($energySub) {
                $subId = (int) $energySub['id'];
                $modId = (int) $energySub['module_id'];

                $item = $this->db->table('pms_menu_items')
                    ->where('sub_menu_id', $subId)
                    ->where('item_key', 'utility_setup')
                    ->get()->getRowArray();

                if (! $item) {
                    $this->db->table('pms_menu_items')->insert([
                        'sub_menu_id' => $subId,
                        'item_key'    => 'utility_setup',
                        'name_id'     => 'Setup Tarif Utilitas',
                        'name_en'     => 'Utility Price Setup',
                        'icon'        => 'cil-settings',
                        'route'       => 'engineering/utility-setup',
                        'sort_order'  => 4,
                        'is_active'   => 1,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                    $menuItemId = (int) $this->db->insertID();
                } else {
                    $menuItemId = (int) $item['id'];
                }

                // Grant permissions to roles that already have access to energy/engineering (plus admin_onepms & admin_property)
                if ($this->db->tableExists('pms_permissions') && $this->db->tableExists('pms_roles')) {
                    $grantKeys = ['admin_onepms', 'admin_property', 'owner', 'manager', 'om', 'chief_eng', 'eng_spv', 'engineering_staff', 'ca'];
                    $roles     = $this->db->table('pms_roles')
                        ->whereIn('role_key', $grantKeys)
                        ->where('deleted_at', null)
                        ->get()->getResultArray();

                    foreach ($roles as $r) {
                        $roleId = (int) $r['id'];
                        $exists = $this->db->table('pms_permissions')
                            ->where('role_id', $roleId)
                            ->where('menu_item_id', $menuItemId)
                            ->countAllResults();
                        if ($exists === 0) {
                            $canEdit = in_array($r['role_key'], ['admin_onepms', 'admin_property', 'owner', 'chief_eng', 'eng_spv', 'manager', 'om', 'ca'], true) ? 1 : 0;
                            $this->db->table('pms_permissions')->insert([
                                'role_id'      => $roleId,
                                'module_id'    => $modId,
                                'sub_menu_id'  => $subId,
                                'menu_item_id' => $menuItemId,
                                'can_view'     => 1,
                                'can_create'   => $canEdit,
                                'can_edit'     => $canEdit,
                                'can_delete'   => 0,
                                'can_export'   => 1,
                                'created_at'   => $now,
                                'updated_at'   => $now,
                            ]);
                        }
                    }
                }
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('pms_eng_energy_logs')) {
            $cols = $this->db->getFieldNames('pms_eng_energy_logs');
            foreach (['branch_id', 'sub_type', 'ct_multiplier', 'raw_diff'] as $col) {
                if (in_array($col, $cols, true)) {
                    $this->forge->dropColumn('pms_eng_energy_logs', $col);
                }
            }
        }
        $this->forge->dropTable('pms_eng_utility_configs', true);
    }
}
