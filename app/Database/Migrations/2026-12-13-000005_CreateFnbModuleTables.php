<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFnbModuleTables extends Migration
{
    public function up()
    {
        // 1. pms_fnb_outlets (Daftar Outlet F&B: Restaurant, Lounge/Bar, Room Service, Banquet)
        if (! $this->db->tableExists('pms_fnb_outlets')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'        => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'name'        => ['type' => 'VARCHAR', 'constraint' => 120],
                'outlet_type' => ['type' => 'ENUM', 'constraint' => ['restaurant', 'lounge', 'bar', 'room_service', 'banquet', 'pool_bar'], 'default' => 'restaurant'],
                'branch_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'food_coa_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'bev_coa_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'cash_coa_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'open_time'   => ['type' => 'TIME', 'null' => true],
                'close_time'  => ['type' => 'TIME', 'null' => true],
                'description' => ['type' => 'TEXT', 'null' => true],
                'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('pms_fnb_outlets', true);
        }

        // 2. pms_fnb_categories (Kategori Menu F&B)
        if (! $this->db->tableExists('pms_fnb_categories')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'       => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
                'item_type'  => ['type' => 'ENUM', 'constraint' => ['food', 'beverage', 'other'], 'default' => 'food'],
                'coa_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('pms_fnb_categories', true);
        }

        // 3. pms_fnb_tables (Manajemen Meja per Outlet)
        if (! $this->db->tableExists('pms_fnb_tables')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'outlet_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'table_no'   => ['type' => 'VARCHAR', 'constraint' => 20],
                'table_name' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'capacity'   => ['type' => 'INT', 'constraint' => 11, 'default' => 4],
                'area'       => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'status'     => ['type' => 'ENUM', 'constraint' => ['Available', 'Occupied', 'Reserved', 'Cleaning'], 'default' => 'Available'],
                'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('outlet_id');
            $this->forge->addForeignKey('outlet_id', 'pms_fnb_outlets', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('pms_fnb_tables', true);
        }

        // 4. pms_fnb_menus (Daftar Menu F&B — terhubung ke Outlet, Kategori, COA & Tax/Service)
        if (! $this->db->tableExists('pms_fnb_menus')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'             => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'name'             => ['type' => 'VARCHAR', 'constraint' => 150],
                'outlet_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'category_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'item_type'        => ['type' => 'ENUM', 'constraint' => ['food', 'beverage', 'other'], 'default' => 'food'],
                'kitchen_station'  => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Hot Kitchen'],
                'selling_price'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'cost_price'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'coa_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'is_taxable'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'is_serviceable'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'is_tax_inclusive' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_available'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'description'      => ['type' => 'TEXT', 'null' => true],
                'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['outlet_id', 'category_id']);
            $this->forge->createTable('pms_fnb_menus', true);
        }

        // 5. pms_fnb_ingredients (Stok Bahan Baku F&B)
        if (! $this->db->tableExists('pms_fnb_ingredients')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'             => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'name'             => ['type' => 'VARCHAR', 'constraint' => 150],
                'category'         => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Food Raw Material'],
                'unit'             => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'kg'],
                'current_stock'    => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0.000],
                'min_stock'        => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 5.000],
                'par_stock'        => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 20.000],
                'unit_cost'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'storage_location' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('pms_fnb_ingredients', true);
        }

        // 6. pms_fnb_recipes (Resep & HPP per Menu)
        if (! $this->db->tableExists('pms_fnb_recipes')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'menu_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'ingredient_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'qty'           => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0.000],
                'unit'          => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'kg'],
                'notes'         => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('menu_id');
            $this->forge->addForeignKey('menu_id', 'pms_fnb_menus', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('ingredient_id', 'pms_fnb_ingredients', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('pms_fnb_recipes', true);
        }

        // 7. pms_fnb_orders (Header Order POS & Room Service)
        if (! $this->db->tableExists('pms_fnb_orders')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'order_no'        => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'outlet_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'table_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'order_type'      => ['type' => 'ENUM', 'constraint' => ['Dine-In', 'Room Service', 'Takeaway'], 'default' => 'Dine-In'],
                'reservation_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'room_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'guest_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'customer_name'   => ['type' => 'VARCHAR', 'constraint' => 120, 'default' => 'Walk-In Guest'],
                'pax'             => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
                'order_date'      => ['type' => 'DATE'],
                'subtotal'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'discount_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'service_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'tax_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_amount'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'payment_status'  => ['type' => 'ENUM', 'constraint' => ['Unpaid', 'Paid', 'Room Charge', 'Void'], 'default' => 'Unpaid'],
                'payment_type_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'folio_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'paid_at'         => ['type' => 'DATETIME', 'null' => true],
                'kitchen_status'  => ['type' => 'ENUM', 'constraint' => ['Pending', 'Preparing', 'Ready', 'Served', 'Cancelled'], 'default' => 'Pending'],
                'notes'           => ['type' => 'TEXT', 'null' => true],
                'created_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['order_date', 'outlet_id']);
            $this->forge->addKey(['payment_status', 'kitchen_status']);
            $this->forge->createTable('pms_fnb_orders', true);
        }

        // 8. pms_fnb_order_items (Detail Item Order POS & KDS)
        if (! $this->db->tableExists('pms_fnb_order_items')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'order_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'menu_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'item_name'        => ['type' => 'VARCHAR', 'constraint' => 150],
                'item_type'        => ['type' => 'ENUM', 'constraint' => ['food', 'beverage', 'other'], 'default' => 'food'],
                'kitchen_station'  => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Hot Kitchen'],
                'coa_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'qty'              => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
                'unit_price'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'line_total'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'is_taxable'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'is_serviceable'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'is_tax_inclusive' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'kitchen_status'   => ['type' => 'ENUM', 'constraint' => ['Pending', 'Preparing', 'Ready', 'Served', 'Cancelled'], 'default' => 'Pending'],
                'notes'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('order_id');
            $this->forge->addForeignKey('order_id', 'pms_fnb_orders', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('pms_fnb_order_items', true);
        }

        // 9. pms_fnb_shift_closings (Tutup Kasir Outlet)
        if (! $this->db->tableExists('pms_fnb_shift_closings')) {
            $this->forge->addField([
                'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'closing_no'        => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'outlet_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'shift_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'business_date'     => ['type' => 'DATE'],
                'cashier_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'orders_count'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'total_food'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_beverage'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_other'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_discount'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_service'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_tax'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'grand_total'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'cash_expected'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'card_total'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'room_charge_total' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'cash_actual'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'cash_variance'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'notes'             => ['type' => 'TEXT', 'null' => true],
                'status'            => ['type' => 'ENUM', 'constraint' => ['Closed', 'Verified'], 'default' => 'Closed'],
                'created_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['business_date', 'outlet_id']);
            $this->forge->createTable('pms_fnb_shift_closings', true);
        }

        // 10. pms_fnb_prep_lists (Daftar Persiapan Dapur / Mise en Place)
        if (! $this->db->tableExists('pms_fnb_prep_lists')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'prep_date'     => ['type' => 'DATE'],
                'outlet_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'station'       => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Hot Kitchen'],
                'item_name'     => ['type' => 'VARCHAR', 'constraint' => 150],
                'ingredient_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'target_qty'    => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 1.00],
                'completed_qty' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0.00],
                'unit'          => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'portion'],
                'assigned_to'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'status'        => ['type' => 'ENUM', 'constraint' => ['Pending', 'In Progress', 'Done'], 'default' => 'Pending'],
                'notes'         => ['type' => 'TEXT', 'null' => true],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['prep_date', 'status']);
            $this->forge->createTable('pms_fnb_prep_lists', true);
        }

        // 11. pms_fnb_requisitions (Permintaan Bahan Dapur)
        if (! $this->db->tableExists('pms_fnb_requisitions')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'req_no'       => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'outlet_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'req_date'     => ['type' => 'DATE'],
                'requested_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'approved_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'status'       => ['type' => 'ENUM', 'constraint' => ['Requested', 'Approved', 'Issued', 'Rejected'], 'default' => 'Requested'],
                'total_cost'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'notes'        => ['type' => 'TEXT', 'null' => true],
                'created_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['req_date', 'status']);
            $this->forge->createTable('pms_fnb_requisitions', true);
        }

        // 12. pms_fnb_requisition_items (Detail Permintaan Bahan Dapur)
        if (! $this->db->tableExists('pms_fnb_requisition_items')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'requisition_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'ingredient_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'qty_requested'  => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0.000],
                'qty_issued'     => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0.000],
                'unit'           => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'kg'],
                'unit_cost'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'line_cost'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'notes'          => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('requisition_id');
            $this->forge->addForeignKey('requisition_id', 'pms_fnb_requisitions', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('ingredient_id', 'pms_fnb_ingredients', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('pms_fnb_requisition_items', true);
        }

        // 13. pms_fnb_stock_movements (Mutasi Stok Bahan F&B)
        if (! $this->db->tableExists('pms_fnb_stock_movements')) {
            $this->forge->addField([
                'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'ingredient_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'movement_type'  => ['type' => 'ENUM', 'constraint' => ['IN', 'OUT', 'ADJUST', 'RECIPE_SALE', 'REQUISITION', 'WASTE'], 'default' => 'OUT'],
                'qty'            => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0.000],
                'stock_before'   => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0.000],
                'stock_after'    => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0.000],
                'unit_cost'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'reference_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'reference_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reference_no'   => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'notes'          => ['type' => 'TEXT', 'null' => true],
                'moved_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'moved_at'       => ['type' => 'DATETIME', 'null' => true],
                'created_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['ingredient_id', 'moved_at']);
            $this->forge->addForeignKey('ingredient_id', 'pms_fnb_ingredients', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('pms_fnb_stock_movements', true);
        }

        // 14. pms_fnb_waste_logs (Catat Waste & Spoilage)
        if (! $this->db->tableExists('pms_fnb_waste_logs')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'waste_no'      => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'waste_date'    => ['type' => 'DATE'],
                'outlet_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'ingredient_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'qty'           => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0.000],
                'unit'          => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'kg'],
                'unit_cost'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_cost'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'reason'        => ['type' => 'ENUM', 'constraint' => ['Expired', 'Spoiled', 'Kitchen Error', 'Damaged', 'Spillage', 'Other'], 'default' => 'Spoiled'],
                'notes'         => ['type' => 'TEXT', 'null' => true],
                'logged_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['waste_date', 'reason']);
            $this->forge->addForeignKey('ingredient_id', 'pms_fnb_ingredients', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('pms_fnb_waste_logs', true);
        }
    }

    public function down()
    {
        $tables = [
            'pms_fnb_waste_logs',
            'pms_fnb_stock_movements',
            'pms_fnb_requisition_items',
            'pms_fnb_requisitions',
            'pms_fnb_prep_lists',
            'pms_fnb_shift_closings',
            'pms_fnb_order_items',
            'pms_fnb_orders',
            'pms_fnb_recipes',
            'pms_fnb_ingredients',
            'pms_fnb_menus',
            'pms_fnb_tables',
            'pms_fnb_categories',
            'pms_fnb_outlets',
        ];
        foreach ($tables as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
