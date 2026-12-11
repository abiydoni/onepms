<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Consolidated initial schema migration for OnePMS.
 * Creates all 24 pms_* tables in foreign-key dependency order.
 */
class InitialOnePmsSchema extends Migration
{
    public function up()
    {
        // -----------------------------------------------------------------
        // 1. pms_modules
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'module_key' => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'name_id'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'name_en'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'icon'       => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => 'cil-menu'],
            'sort_order' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'deleted_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('sort_order');
        $this->forge->createTable('pms_modules', true);

        // -----------------------------------------------------------------
        // 2. pms_sub_menus
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'module_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sub_key'    => ['type' => 'VARCHAR', 'constraint' => 80],
            'name_id'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'name_en'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'icon'       => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => 'cil-menu'],
            'color'      => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'blue'],
            'route'      => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'sort_order' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'deleted_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('module_id');
        $this->forge->addKey('sort_order');
        $this->forge->addForeignKey('module_id', 'pms_modules', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pms_sub_menus', true);

        // -----------------------------------------------------------------
        // 3. pms_menu_items
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'sub_menu_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'item_key'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'name_id'     => ['type' => 'VARCHAR', 'constraint' => 150],
            'name_en'     => ['type' => 'VARCHAR', 'constraint' => 150],
            'icon'        => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => 'cil-circle'],
            'route'       => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'sort_order'  => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'deleted_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('sub_menu_id');
        $this->forge->addKey('sort_order');
        $this->forge->addForeignKey('sub_menu_id', 'pms_sub_menus', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pms_menu_items', true);

        // -----------------------------------------------------------------
        // 4. pms_roles
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'role_key'      => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'description'   => ['type' => 'TEXT', 'null' => true],
            'is_superadmin' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'deleted_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pms_roles', true);

        // -----------------------------------------------------------------
        // 5. pms_users
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'username'   => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 100, 'unique' => true],
            'password'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'full_name'  => ['type' => 'VARCHAR', 'constraint' => 150],
            'avatar'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'shift'      => ['type' => 'ENUM', 'constraint' => ['morning', 'afternoon', 'night'], 'default' => 'morning'],
            'branch_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'last_login' => ['type' => 'DATETIME', 'null' => true],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'deleted_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('branch_id');
        $this->forge->createTable('pms_users', true);

        // -----------------------------------------------------------------
        // 6. pms_permissions
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'role_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'module_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'sub_menu_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'menu_item_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'can_view'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'can_create'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'can_edit'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'can_delete'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'can_export'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('role_id');
        $this->forge->addKey('module_id');
        $this->forge->addKey('sub_menu_id');
        $this->forge->addKey('menu_item_id');
        $this->forge->addForeignKey('role_id', 'pms_roles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('module_id', 'pms_modules', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('sub_menu_id', 'pms_sub_menus', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('menu_item_id', 'pms_menu_items', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pms_permissions', true);

        // -----------------------------------------------------------------
        // 7. pms_user_roles
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'role_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'assigned_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'assigned_at' => ['type' => 'DATETIME', 'null' => true],
            'revoked_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'revoked_at'  => ['type' => 'DATETIME', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['user_id', 'role_id']);
        $this->forge->addKey('user_id');
        $this->forge->addKey('role_id');
        $this->forge->addForeignKey('user_id', 'pms_users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('role_id', 'pms_roles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pms_user_roles', true);

        // -----------------------------------------------------------------
        // 8. pms_promos
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 100],
            'discount_type'  => ['type' => 'ENUM', 'constraint' => ['PERCENTAGE', 'FIXED'], 'default' => 'PERCENTAGE'],
            'discount_value' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'start_date'     => ['type' => 'DATE', 'null' => true],
            'end_date'       => ['type' => 'DATE', 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pms_promos', true);

        // -----------------------------------------------------------------
        // 9. pms_room_statuses
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 10, 'unique' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'color'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'description' => ['type' => 'TEXT', 'null' => true],
            'is_sellable' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'sort_order'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pms_room_statuses', true);

        // -----------------------------------------------------------------
        // 9b. pms_bed_types
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'size_label'  => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'max_guests'  => ['type' => 'TINYINT', 'constraint' => 2, 'default' => 2],
            'description' => ['type' => 'TEXT', 'null' => true],
            'sort_order'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pms_bed_types', true);

        // -----------------------------------------------------------------
        // 10. pms_room_types
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'              => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'name'              => ['type' => 'VARCHAR', 'constraint' => 100],
            'description'       => ['type' => 'TEXT', 'null' => true],
            'base_price'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'capacity_adults'   => ['type' => 'INT', 'constraint' => 11, 'default' => 2],
            'capacity_children' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'bed_type_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'bed_type'          => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'room_size_sqm'     => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
            'extra_bed_allowed' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'max_extra_beds'    => ['type' => 'TINYINT', 'constraint' => 2, 'default' => 0],
            'sort_order'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('bed_type_id', 'pms_bed_types', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_room_types', true);

        // -----------------------------------------------------------------
        // 10b. pms_room_features
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'category'    => ['type' => 'ENUM', 'constraint' => ['amenity', 'facility', 'view', 'policy'], 'default' => 'amenity'],
            'icon'        => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'cil-check-circle'],
            'description' => ['type' => 'TEXT', 'null' => true],
            'sort_order'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pms_room_features', true);

        // -----------------------------------------------------------------
        // 10c. pms_room_type_features (pivot)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'room_type_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'feature_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['room_type_id', 'feature_id']);
        $this->forge->addForeignKey('room_type_id', 'pms_room_types', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('feature_id', 'pms_room_features', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pms_room_type_features', true);

        // -----------------------------------------------------------------
        // 11. pms_rate_plans
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'description' => ['type' => 'TEXT', 'null' => true],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pms_rate_plans', true);

        // -----------------------------------------------------------------
        // 11b. pms_coa_groups (USALI Chart of Accounts Groups & Schedules)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'            => ['type' => 'VARCHAR', 'constraint' => 20, 'unique' => true],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 120],
            'name_id'         => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'name_en'         => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'category'        => ['type' => 'ENUM', 'constraint' => ['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE']],
            'normal_balance'  => ['type' => 'ENUM', 'constraint' => ['DEBIT', 'CREDIT'], 'default' => 'DEBIT'],
            'usali_schedule'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'report_type'     => ['type' => 'ENUM', 'constraint' => ['BALANCE_SHEET', 'INCOME_STATEMENT'], 'default' => 'BALANCE_SHEET'],
            'department_code' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'sort_order'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'description'     => ['type' => 'TEXT', 'null' => true],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('category');
        $this->forge->createTable('pms_coa_groups', true);

        // -----------------------------------------------------------------
        // 12. pms_coa (USALI Detailed Chart of Accounts)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'group_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'parent_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'code'            => ['type' => 'VARCHAR', 'constraint' => 20, 'unique' => true],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 120],
            'name_id'         => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'name_en'         => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'category'        => ['type' => 'ENUM', 'constraint' => ['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE']],
            'account_level'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 3],
            'is_header'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'normal_balance'  => ['type' => 'ENUM', 'constraint' => ['DEBIT', 'CREDIT'], 'default' => 'DEBIT'],
            'usali_schedule'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'department_code' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'report_type'     => ['type' => 'ENUM', 'constraint' => ['BALANCE_SHEET', 'INCOME_STATEMENT'], 'default' => 'BALANCE_SHEET'],
            'is_cash_flow'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_system'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'description'     => ['type' => 'TEXT', 'null' => true],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('group_id');
        $this->forge->addKey('parent_id');
        $this->forge->createTable('pms_coa', true);

        // -----------------------------------------------------------------
        // 13. pms_transaction_types
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'type'          => ['type' => 'ENUM', 'constraint' => ['DEBIT', 'CREDIT']],
            'coa_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'debit_coa_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'credit_coa_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('coa_id', 'pms_coa', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_transaction_types', true);

        // -----------------------------------------------------------------
        // 14. pms_payment_types
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'coa_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('coa_id', 'pms_coa', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_payment_types', true);

        // -----------------------------------------------------------------
        // 14b. pms_guest_types (Tipe Tamu & Level VIP)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'             => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'             => ['type' => 'VARCHAR', 'constraint' => 100],
            'vip_level'        => ['type' => 'TINYINT', 'constraint' => 2, 'default' => 0],
            'discount_percent' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0.00],
            'badge_color'      => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'slate'],
            'amenities_note'   => ['type' => 'TEXT', 'null' => true],
            'description'      => ['type' => 'TEXT', 'null' => true],
            'sort_order'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pms_guest_types', true);

        // -----------------------------------------------------------------
        // 15. pms_guests
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'title'            => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'first_name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'last_name'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'id_type'          => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'id_number'        => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'nationality'      => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'gender'           => ['type' => 'ENUM', 'constraint' => ['M', 'F', 'O'], 'null' => true],
            'dob'              => ['type' => 'DATE', 'null' => true],
            'email'            => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'phone'            => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'address'          => ['type' => 'TEXT', 'null' => true],
            'city'             => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'country'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'company_name'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'guest_type_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'guest_type'       => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Regular'],
            'is_member'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'member_code'      => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'membership_level' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'is_blacklisted'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'blacklist_reason' => ['type' => 'TEXT', 'null' => true],
            'blacklisted_at'   => ['type' => 'DATETIME', 'null' => true],
            'notes'            => ['type' => 'TEXT', 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('guest_type_id', 'pms_guest_types', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_guests', true);

        // -----------------------------------------------------------------
        // 15b. pms_floors_wings
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'branch_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'code'         => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'floor_number' => ['type' => 'VARCHAR', 'constraint' => 20],
            'wing_name'    => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 100],
            'description'  => ['type' => 'TEXT', 'null' => true],
            'sort_order'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('branch_id');
        $this->forge->createTable('pms_floors_wings', true);

        // -----------------------------------------------------------------
        // 16. pms_rooms
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'branch_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'room_number'     => ['type' => 'VARCHAR', 'constraint' => 20, 'unique' => true],
            'room_type_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'floor_wing_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'floor'           => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'status_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'connecting_room' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'view_type'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'notes'           => ['type' => 'TEXT', 'null' => true],
            'is_smoking'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('branch_id');
        $this->forge->addForeignKey('room_type_id', 'pms_room_types', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('floor_wing_id', 'pms_floors_wings', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('status_id', 'pms_room_statuses', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('pms_rooms', true);

        // -----------------------------------------------------------------
        // 17. pms_reservations
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'branch_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'booking_code'     => ['type' => 'VARCHAR', 'constraint' => 50, 'unique' => true],
            'guest_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'is_group'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'group_name'       => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'company_name'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'fo_company_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'source'           => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Walk-in'],
            'status'           => ['type' => 'ENUM', 'constraint' => ['Reserved', 'Checked-In', 'Checked-Out', 'Cancelled', 'No-Show'], 'default' => 'Reserved'],
            'check_in_date'    => ['type' => 'DATE'],
            'check_out_date'   => ['type' => 'DATE'],
            'actual_check_in'  => ['type' => 'DATETIME', 'null' => true],
            'actual_check_out' => ['type' => 'DATETIME', 'null' => true],
            'adults'           => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'children'         => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'special_requests' => ['type' => 'TEXT', 'null' => true],
            'checkin_remark'   => ['type' => 'TEXT', 'null' => true],
            'cashier_remark'   => ['type' => 'TEXT', 'null' => true],
            'cancel_reason'    => ['type' => 'TEXT', 'null' => true],
            'cancelled_at'     => ['type' => 'DATETIME', 'null' => true],
            'promo_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'tax_rate'         => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0.00],
            'tax_amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'discount_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'extra_beds'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'total_amount'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'paid_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'balance_amount'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('branch_id');
        $this->forge->addKey('is_group');
        $this->forge->addForeignKey('guest_id', 'pms_guests', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('promo_id', 'pms_promos', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('created_by', 'pms_users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_reservations', true);

        // -----------------------------------------------------------------
        // 18. pms_reservation_rooms
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'reservation_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'room_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'room_type_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'rate_plan_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'room_rate_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'adults'          => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'children'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'price_per_night' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'guest_names'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'          => ['type' => 'ENUM', 'constraint' => ['Reserved', 'Checked-In', 'Occupied', 'Checked-Out', 'Cancelled'], 'default' => 'Reserved'],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('room_rate_id');
        $this->forge->addForeignKey('reservation_id', 'pms_reservations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('room_id', 'pms_rooms', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('room_type_id', 'pms_room_types', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('rate_plan_id', 'pms_rate_plans', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_reservation_rooms', true);

        // -----------------------------------------------------------------
        // 19. pms_reservation_addons
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'reservation_room_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'transaction_type_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'qty'                 => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'price'               => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'total_amount'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'addon_date'          => ['type' => 'DATE', 'null' => true],
            'notes'               => ['type' => 'TEXT', 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('reservation_room_id', 'pms_reservation_rooms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('transaction_type_id', 'pms_transaction_types', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('pms_reservation_addons', true);

        // -----------------------------------------------------------------
        // 20. pms_rate_plan_breakdowns
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'rate_plan_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'transaction_type_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'amount'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'is_percentage'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('rate_plan_id', 'pms_rate_plans', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('transaction_type_id', 'pms_transaction_types', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('pms_rate_plan_breakdowns', true);

        // -----------------------------------------------------------------
        // 21. pms_folios
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'reservation_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'room_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'transaction_type_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'extra_charge_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'coa_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'description'         => ['type' => 'VARCHAR', 'constraint' => 255],
            'amount'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'qty'                 => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'subtotal'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'discount_amount'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'tax_rate'            => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0.00],
            'tax_amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'total_amount'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'is_paid'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('reservation_id', 'pms_reservations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('room_id', 'pms_rooms', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('transaction_type_id', 'pms_transaction_types', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('created_by', 'pms_users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_folios', true);

        // -----------------------------------------------------------------
        // 22. pms_payments
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'reservation_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'folio_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'payment_type_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'payment_date'    => ['type' => 'DATETIME'],
            'ref_number'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'remarks'         => ['type' => 'TEXT', 'null' => true],
            'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('reservation_id', 'pms_reservations', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('folio_id', 'pms_folios', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('payment_type_id', 'pms_payment_types', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('created_by', 'pms_users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_payments', true);

        // -----------------------------------------------------------------
        // 23. pms_hk_tasks
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'room_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'task_type'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'assigned_to' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'status'      => ['type' => 'ENUM', 'constraint' => ['Pending', 'In Progress', 'Completed'], 'default' => 'Pending'],
            'notes'       => ['type' => 'TEXT', 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('room_id', 'pms_rooms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('assigned_to', 'pms_users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_hk_tasks', true);

        // -----------------------------------------------------------------
        // 24. pms_journal_entries
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'audit_date'     => ['type' => 'DATE'],
            'coa_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'reference_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'reference_type' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'description'    => ['type' => 'VARCHAR', 'constraint' => 255],
            'debit'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'credit'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'status'         => ['type' => 'ENUM', 'constraint' => ['DRAFT', 'POSTED', 'VOIDED'], 'default' => 'DRAFT'],
            'posted_at'      => ['type' => 'DATETIME', 'null' => true],
            'posted_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'audit_date']);
        $this->forge->addForeignKey('coa_id', 'pms_coa', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('pms_journal_entries', true);

        // -----------------------------------------------------------------
        // 25. pms_companies (Setup -> Company -> Profil Hotel)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'            => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'legal_name'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'star_rating'     => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 3],
            'npwp'            => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'phone'           => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'email'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'website'         => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'address'         => ['type' => 'TEXT', 'null' => true],
            'city'            => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'province'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'postal_code'     => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'country'         => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Indonesia'],
            'currency_code'   => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'IDR'],
            'currency_symbol' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'Rp'],
            'timezone'        => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Asia/Jakarta'],
            'check_in_time'   => ['type' => 'TIME', 'default' => '14:00:00'],
            'check_out_time'  => ['type' => 'TIME', 'default' => '12:00:00'],
            'logo_path'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_default'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'deleted_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pms_companies', true);

        // -----------------------------------------------------------------
        // 26. pms_tax_services (Setup -> Company -> Pajak & Service)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'             => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'             => ['type' => 'VARCHAR', 'constraint' => 100],
            'category'         => ['type' => 'ENUM', 'constraint' => ['TAX', 'SERVICE', 'FEE'], 'default' => 'TAX'],
            'rate'             => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
            'calculation_type' => ['type' => 'ENUM', 'constraint' => ['PERCENTAGE', 'FIXED'], 'default' => 'PERCENTAGE'],
            'applies_to'       => ['type' => 'ENUM', 'constraint' => ['ALL', 'ROOM', 'FNB', 'LAUNDRY', 'OTHER'], 'default' => 'ALL'],
            'is_inclusive'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_compound'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'coa_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'sort_order'       => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 1],
            'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'deleted_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('coa_id', 'pms_coa', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_tax_services', true);

        // -----------------------------------------------------------------
        // 27. pms_invoice_templates (Setup -> Company -> Template Invoice & Kop)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'             => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'             => ['type' => 'VARCHAR', 'constraint' => 100],
            'document_type'    => ['type' => 'ENUM', 'constraint' => ['FOLIO', 'RESERVATION', 'POS_RECEIPT', 'AR_INVOICE'], 'default' => 'FOLIO'],
            'prefix'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'INV/'],
            'paper_size'       => ['type' => 'ENUM', 'constraint' => ['A4', 'A5', 'LETTER', 'THERMAL_80MM', 'THERMAL_58MM'], 'default' => 'A4'],
            'header_title'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'header_subtitle'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'show_logo'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'show_npwp'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'show_bank_info'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'show_payment_types' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'payment_types_note' => ['type' => 'TEXT', 'null' => true],
            'bank_info'          => ['type' => 'TEXT', 'null' => true],
            'terms_conditions' => ['type' => 'TEXT', 'null' => true],
            'footer_note'      => ['type' => 'TEXT', 'null' => true],
            'signature_label'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'is_default'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'deleted_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pms_invoice_templates', true);

        // -----------------------------------------------------------------
        // 28. pms_branches (Setup -> Branch -> Daftar Cabang / Properti)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'company_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'code'         => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'         => ['type' => 'VARCHAR', 'constraint' => 150],
            'branch_type'  => ['type' => 'ENUM', 'constraint' => ['HEAD_OFFICE', 'HOTEL', 'RESORT', 'VILLA', 'BOUTIQUE'], 'default' => 'HOTEL'],
            'phone'        => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'email'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'manager_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'address'      => ['type' => 'TEXT', 'null' => true],
            'city'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'province'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'timezone'     => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Asia/Jakarta'],
            'total_rooms'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
            'is_main'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'deleted_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('company_id', 'pms_companies', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_branches', true);

        // -----------------------------------------------------------------
        // 29. pms_property_settings (Setup -> Branch -> Pengaturan Properti)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'                       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'branch_id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'unique' => true],
            'business_date'            => ['type' => 'DATE', 'null' => true],
            'check_in_time'            => ['type' => 'TIME', 'default' => '14:00:00'],
            'check_out_time'           => ['type' => 'TIME', 'default' => '12:00:00'],
            'late_checkout_grace_mins' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 60],
            'night_audit_time'         => ['type' => 'TIME', 'default' => '23:59:00'],
            'auto_night_audit'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'require_deposit'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'min_deposit_percent'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0.00],
            'allow_overbooking'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'auto_dirty_on_checkout'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'currency_code'            => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'IDR'],
            'invoice_prefix'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'INV/'],
            'global_tax_inclusive'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_by'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'               => ['type' => 'DATETIME', 'null' => true],
            'updated_at'               => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('branch_id', 'pms_branches', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pms_property_settings', true);

        // -----------------------------------------------------------------
        // 30. pms_venues (Ruang Meeting & Ballroom)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'branch_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 120],
            'venue_type'     => ['type' => 'ENUM', 'constraint' => ['ballroom', 'meeting_room', 'boardroom', 'outdoor', 'lounge'], 'default' => 'meeting_room'],
            'floor_location' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'area_sqm'       => ['type' => 'DECIMAL', 'constraint' => '8,2', 'null' => true],
            'cap_theater'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'cap_classroom'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'cap_roundtable' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'cap_ushape'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'cap_cocktail'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'half_day_rate'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'full_day_rate'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'hourly_rate'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'is_taxable'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_tax_inclusive' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'coa_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'facilities'       => ['type' => 'TEXT', 'null' => true],
            'description'    => ['type' => 'TEXT', 'null' => true],
            'sort_order'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('branch_id', 'pms_branches', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_venues', true);

        // -----------------------------------------------------------------
        // 31. pms_banquet_packages (Paket Meeting & Banquet)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 120],
            'package_type'   => ['type' => 'ENUM', 'constraint' => ['half_day', 'full_day', 'fullboard', 'wedding', 'social_event', 'custom'], 'default' => 'full_day'],
            'venue_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'price_per_pax'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'flat_price'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'is_taxable'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_tax_inclusive' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'coa_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'min_pax'        => ['type' => 'INT', 'constraint' => 11, 'default' => 10],
            'duration_hours' => ['type' => 'DECIMAL', 'constraint' => '4,1', 'default' => 4.0],
            'inclusions'     => ['type' => 'TEXT', 'null' => true],
            'terms_notes'    => ['type' => 'TEXT', 'null' => true],
            'sort_order'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('venue_id', 'pms_venues', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_banquet_packages', true);

        // -----------------------------------------------------------------
        // 32. pms_departments (Master Departemen)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'             => ['type' => 'VARCHAR', 'constraint' => 20, 'unique' => true],
            'name'             => ['type' => 'VARCHAR', 'constraint' => 100],
            'head_title'       => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'cost_center_code' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'description'      => ['type' => 'TEXT', 'null' => true],
            'sort_order'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pms_departments', true);

        // -----------------------------------------------------------------
        // 33. pms_work_shifts (Master Shift Kerja)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'          => ['type' => 'VARCHAR', 'constraint' => 20, 'unique' => true],
            'name'          => ['type' => 'VARCHAR', 'constraint' => 100],
            'start_time'    => ['type' => 'TIME'],
            'end_time'      => ['type' => 'TIME'],
            'break_minutes' => ['type' => 'INT', 'constraint' => 11, 'default' => 60],
            'is_overnight'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'color'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'blue'],
            'description'   => ['type' => 'TEXT', 'null' => true],
            'sort_order'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('pms_work_shifts', true);

        // -----------------------------------------------------------------
        // 34. pms_room_rates (Tarif Kamar per Tipe & Rate Plan)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'             => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'             => ['type' => 'VARCHAR', 'constraint' => 120],
            'room_type_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'rate_plan_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'season_type'      => ['type' => 'ENUM', 'constraint' => ['regular', 'weekend', 'high_season', 'peak_season', 'corporate', 'promo'], 'default' => 'regular'],
            'weekday_rate'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'weekend_rate'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'extra_bed_rate'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'valid_from'       => ['type' => 'DATE', 'null' => true],
            'valid_to'         => ['type' => 'DATE', 'null' => true],
            'is_tax_inclusive' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'coa_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'notes'            => ['type' => 'TEXT', 'null' => true],
            'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
            'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('room_type_id', 'pms_room_types', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('rate_plan_id', 'pms_rate_plans', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_room_rates', true);

        // -----------------------------------------------------------------
        // 35. pms_extra_charges (Master Biaya Tambahan)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'                => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'                => ['type' => 'VARCHAR', 'constraint' => 120],
            'category'            => ['type' => 'ENUM', 'constraint' => ['room', 'fnb', 'transport', 'laundry', 'facility', 'other'], 'default' => 'room'],
            'price'               => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'charge_unit'         => ['type' => 'ENUM', 'constraint' => ['per_night', 'per_stay', 'per_pax', 'per_hour', 'per_item'], 'default' => 'per_item'],
            'transaction_type_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'coa_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'is_taxable'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_tax_inclusive'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'description'         => ['type' => 'TEXT', 'null' => true],
            'sort_order'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('transaction_type_id', 'pms_transaction_types', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_extra_charges', true);

        // -----------------------------------------------------------------
        // 36. pms_bank_accounts (Master Rekening Bank Hotel)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'branch_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'code'            => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'bank_name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'account_number'  => ['type' => 'VARCHAR', 'constraint' => 50],
            'account_holder'  => ['type' => 'VARCHAR', 'constraint' => 120],
            'bank_branch'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'currency_code'   => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'IDR'],
            'coa_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'swift_code'      => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'is_default'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'show_on_invoice' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'notes'           => ['type' => 'TEXT', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('branch_id', 'pms_branches', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('coa_id', 'pms_coa', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('pms_bank_accounts', true);

        // -----------------------------------------------------------------
        // 37. pms_night_audit_logs (Riwayat Eksekusi Night Audit / EOD)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'branch_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'business_date'        => ['type' => 'DATE'],
            'next_business_date'   => ['type' => 'DATE'],
            'occupied_rooms'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'total_rooms'          => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'occupancy_rate'       => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0.00],
            'rooms_charged'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'room_revenue'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'tax_posted'           => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'payments_journalized' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'journals_created'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'notes'                => ['type' => 'TEXT', 'null' => true],
            'run_by'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('business_date');
        $this->forge->createTable('pms_night_audit_logs', true);

        // -----------------------------------------------------------------
        // 38. pms_activity_logs (Audit Trail Aktivitas User)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'username'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'action'     => ['type' => 'VARCHAR', 'constraint' => 20], // CREATE, UPDATE, DELETE, PURGE, ACTION
            'table_name' => ['type' => 'VARCHAR', 'constraint' => 64],
            'record_id'  => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'summary'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'old_data'   => ['type' => 'LONGTEXT', 'null' => true],
            'new_data'   => ['type' => 'LONGTEXT', 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey('table_name');
        $this->forge->addKey('created_at');
        $this->forge->createTable('pms_activity_logs', true);

        // -----------------------------------------------------------------
        // 36. pms_fo_companies (Front Office Corporate / Agent / Client Accounts)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'           => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'segment'        => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'default' => 'Corporate'],
            'contact_person' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'phone'          => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'email'          => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'npwp'           => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'address'        => ['type' => 'TEXT', 'null' => true],
            'city'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'credit_limit'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'notes'          => ['type' => 'TEXT', 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('name');
        $this->forge->createTable('pms_fo_companies', true);

        // -----------------------------------------------------------------
        // 41. pms_room_status_logs (Housekeeping -> Log Status Kamar)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'              => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'room_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'old_status_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'new_status_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'old_status_code' => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
            'new_status_code' => ['type' => 'VARCHAR', 'constraint' => 15],
            'source'          => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'HOUSEKEEPING'],
            'notes'           => ['type' => 'TEXT', 'null' => true],
            'changed_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['room_id', 'created_at']);
        $this->forge->addForeignKey('room_id', 'pms_rooms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pms_room_status_logs', true);

        // -----------------------------------------------------------------
        // 42. pms_room_blocks (Housekeeping -> Kamar OOO / OOI)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'room_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'block_type'         => ['type' => 'ENUM', 'constraint' => ['OOO', 'OOI'], 'default' => 'OOO'],
            'start_date'         => ['type' => 'DATE'],
            'end_date'           => ['type' => 'DATE'],
            'reason'             => ['type' => 'VARCHAR', 'constraint' => 255],
            'notes'              => ['type' => 'TEXT', 'null' => true],
            'previous_status_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'status'             => ['type' => 'ENUM', 'constraint' => ['Active', 'Released', 'Cancelled'], 'default' => 'Active'],
            'released_at'        => ['type' => 'DATETIME', 'null' => true],
            'released_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['room_id', 'status']);
        $this->forge->addForeignKey('room_id', 'pms_rooms', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('pms_room_blocks', true);

        // -----------------------------------------------------------------
        // 43. pms_drr_items (Reports -> DRR Setup & Formula Builder)
        // -----------------------------------------------------------------
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'            => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'section'         => ['type' => 'ENUM', 'constraint' => ['REVENUE', 'LIABILITIES', 'CREDIT', 'BALANCE'], 'default' => 'REVENUE'],
            'row_type'        => ['type' => 'ENUM', 'constraint' => ['HEADER', 'LINE', 'SUBTOTAL', 'FORMULA'], 'default' => 'LINE'],
            'source_type'     => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'NONE'],
            'source_codes'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'formula'         => ['type' => 'TEXT', 'null' => true],
            'indent_level'    => ['type' => 'TINYINT', 'constraint' => 2, 'default' => 0],
            'is_bold'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'highlight_color' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'budget_mtd'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'budget_ytd'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'forecast_mtd'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'forecast_ytd'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
            'sort_order'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['section', 'sort_order']);
        $this->forge->createTable('pms_drr_items', true);

        // Ensure ALL pms_* operational/master tables track created_by, updated_by, deleted_by (+ updated_at)
        $tablesToAudit = [
            'pms_bank_accounts', 'pms_banquet_packages', 'pms_bed_types', 'pms_branches',
            'pms_coa',
            'pms_coa_groups', 'pms_companies', 'pms_departments', 'pms_drr_items', 'pms_extra_charges',
            'pms_floors_wings', 'pms_fo_companies', 'pms_folios', 'pms_guest_types', 'pms_guests',
            'pms_hk_tasks', 'pms_invoice_templates', 'pms_journal_entries', 'pms_menu_items',
            'pms_modules', 'pms_night_audit_logs', 'pms_payment_types', 'pms_payments',
            'pms_permissions', 'pms_promos', 'pms_property_settings', 'pms_rate_plan_breakdowns',
            'pms_rate_plans', 'pms_reservation_addons', 'pms_reservation_rooms', 'pms_reservations',
            'pms_roles', 'pms_room_blocks', 'pms_room_features', 'pms_room_rates', 'pms_room_statuses',
            'pms_room_type_features', 'pms_room_types', 'pms_rooms', 'pms_sub_menus',
            'pms_tax_services', 'pms_transaction_types', 'pms_user_roles', 'pms_users',
            'pms_venues', 'pms_work_shifts',
        ];
        foreach ($tablesToAudit as $tbl) {
            if (! $this->db->tableExists($tbl)) {
                continue;
            }
            $fieldsToAdd = [];
            if (! $this->db->fieldExists('updated_at', $tbl)) {
                $fieldsToAdd['updated_at'] = ['type' => 'DATETIME', 'null' => true];
            }
            if (! $this->db->fieldExists('created_by', $tbl)) {
                $fieldsToAdd['created_by'] = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true];
            }
            if (! $this->db->fieldExists('updated_by', $tbl)) {
                $fieldsToAdd['updated_by'] = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true];
            }
            if (! $this->db->fieldExists('deleted_by', $tbl)) {
                $fieldsToAdd['deleted_by'] = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true];
            }
            if (! empty($fieldsToAdd)) {
                $this->forge->addColumn($tbl, $fieldsToAdd);
            }
        }
    }

    public function down()
    {
        $tables = [
            'pms_drr_items',
            'pms_room_blocks',
            'pms_room_status_logs',
            'pms_fo_companies',
            'pms_activity_logs',
            'pms_night_audit_logs',
            'pms_bank_accounts',
            'pms_extra_charges',
            'pms_room_rates',
            'pms_work_shifts',
            'pms_departments',
            'pms_banquet_packages',
            'pms_venues',
            'pms_property_settings',
            'pms_branches',
            'pms_invoice_templates',
            'pms_tax_services',
            'pms_companies',
            'pms_journal_entries',
            'pms_hk_tasks',
            'pms_payments',
            'pms_folios',
            'pms_rate_plan_breakdowns',
            'pms_reservation_addons',
            'pms_reservation_rooms',
            'pms_reservations',
            'pms_rooms',
            'pms_floors_wings',
            'pms_guests',
            'pms_guest_types',
            'pms_payment_types',
            'pms_transaction_types',
            'pms_coa',
            'pms_coa_groups',
            'pms_rate_plans',
            'pms_room_type_features',
            'pms_room_features',
            'pms_room_types',
            'pms_bed_types',
            'pms_room_statuses',
            'pms_promos',
            'pms_user_roles',
            'pms_permissions',
            'pms_users',
            'pms_roles',
            'pms_menu_items',
            'pms_sub_menus',
            'pms_modules',
        ];

        foreach ($tables as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
