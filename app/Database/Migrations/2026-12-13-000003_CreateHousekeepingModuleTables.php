<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateHousekeepingModuleTables extends Migration
{
    public function up()
    {
        // -----------------------------------------------------------------
        // 1. pms_hk_inspections (Inspeksi Kamar / Room Inspection)
        // -----------------------------------------------------------------
        if (! $this->db->tableExists('pms_hk_inspections')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'room_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'task_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'inspector_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'attendant_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'inspection_date'    => ['type' => 'DATE'],
                'checklist_json'     => ['type' => 'TEXT', 'null' => true],
                'score'              => ['type' => 'INT', 'constraint' => 11, 'default' => 100],
                'result'             => ['type' => 'ENUM', 'constraint' => ['Pass', 'Fail'], 'default' => 'Pass'],
                'room_status_before' => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
                'room_status_after'  => ['type' => 'VARCHAR', 'constraint' => 15, 'null' => true],
                'notes'              => ['type' => 'TEXT', 'null' => true],
                'created_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
                'updated_at'         => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['room_id', 'inspection_date']);
            $this->forge->addForeignKey('room_id', 'pms_rooms', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('pms_hk_inspections', true);
        }

        // -----------------------------------------------------------------
        // 2. pms_hk_lost_found (Barang Hilang / Lost & Found)
        // -----------------------------------------------------------------
        if (! $this->db->tableExists('pms_hk_lost_found')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'report_no'        => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'report_type'      => ['type' => 'ENUM', 'constraint' => ['Found', 'Lost'], 'default' => 'Found'],
                'item_name'        => ['type' => 'VARCHAR', 'constraint' => 150],
                'category'         => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'General'],
                'description'      => ['type' => 'TEXT', 'null' => true],
                'location_found'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'room_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reservation_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'guest_name'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'found_date'       => ['type' => 'DATE'],
                'found_by'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'storage_location' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'status'           => ['type' => 'ENUM', 'constraint' => ['Stored', 'Claimed', 'Returned', 'Disposed'], 'default' => 'Stored'],
                'claimed_by'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'claimed_id_no'    => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'claimed_at'       => ['type' => 'DATETIME', 'null' => true],
                'handover_notes'   => ['type' => 'TEXT', 'null' => true],
                'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['report_type', 'status']);
            $this->forge->addKey('found_date');
            $this->forge->createTable('pms_hk_lost_found', true);
        }

        // -----------------------------------------------------------------
        // 3. pms_hk_inventory_items (Stok Amenities, Minibar & Cleaning Supplies)
        // -----------------------------------------------------------------
        if (! $this->db->tableExists('pms_hk_inventory_items')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'             => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'name'             => ['type' => 'VARCHAR', 'constraint' => 150],
                'category'         => ['type' => 'ENUM', 'constraint' => ['amenities', 'minibar', 'cleaning'], 'default' => 'amenities'],
                'unit'             => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pcs'],
                'current_stock'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'min_stock'        => ['type' => 'INT', 'constraint' => 11, 'default' => 10],
                'par_stock'        => ['type' => 'INT', 'constraint' => 11, 'default' => 50],
                'unit_cost'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'selling_price'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'coa_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'is_taxable'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'is_serviceable'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'is_tax_inclusive' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'location'         => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'notes'            => ['type' => 'TEXT', 'null' => true],
                'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('category');
            $this->forge->createTable('pms_hk_inventory_items', true);
        }

        // -----------------------------------------------------------------
        // 4. pms_hk_inventory_movements (Mutasi Stok HK & Konsumsi Minibar)
        // -----------------------------------------------------------------
        if (! $this->db->tableExists('pms_hk_inventory_movements')) {
            $this->forge->addField([
                'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'item_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'movement_type'  => ['type' => 'ENUM', 'constraint' => ['IN', 'OUT', 'ADJUST', 'CONSUMPTION'], 'default' => 'OUT'],
                'qty'            => ['type' => 'INT', 'constraint' => 11],
                'stock_before'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'stock_after'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'room_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reservation_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'folio_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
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
            $this->forge->addKey(['item_id', 'moved_at']);
            $this->forge->addForeignKey('item_id', 'pms_hk_inventory_items', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('pms_hk_inventory_movements', true);
        }

        // -----------------------------------------------------------------
        // 5. pms_hk_linen_items (Stok & Par Stock Linen)
        // -----------------------------------------------------------------
        if (! $this->db->tableExists('pms_hk_linen_items')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'             => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'name'             => ['type' => 'VARCHAR', 'constraint' => 150],
                'category'         => ['type' => 'ENUM', 'constraint' => ['bed_linen', 'bath_linen', 'fnb_linen', 'uniform', 'other'], 'default' => 'bed_linen'],
                'unit'             => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pcs'],
                'par_per_room'     => ['type' => 'DECIMAL', 'constraint' => '6,2', 'default' => 1.00],
                'target_par_level' => ['type' => 'DECIMAL', 'constraint' => '4,1', 'default' => 3.0],
                'qty_clean'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'qty_dirty'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'qty_in_laundry'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'qty_damaged'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'unit_cost'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'notes'            => ['type' => 'TEXT', 'null' => true],
                'is_active'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('category');
            $this->forge->createTable('pms_hk_linen_items', true);
        }

        // -----------------------------------------------------------------
        // 6. pms_hk_linen_laundry (Batch Pencucian Linen Hotel)
        // -----------------------------------------------------------------
        if (! $this->db->tableExists('pms_hk_linen_laundry')) {
            $this->forge->addField([
                'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'batch_no'             => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'laundry_type'         => ['type' => 'ENUM', 'constraint' => ['in_house', 'vendor'], 'default' => 'in_house'],
                'vendor_name'          => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'sent_date'            => ['type' => 'DATE'],
                'expected_return_date' => ['type' => 'DATE', 'null' => true],
                'returned_date'        => ['type' => 'DATE', 'null' => true],
                'status'               => ['type' => 'ENUM', 'constraint' => ['Sent', 'Washing', 'Partial', 'Completed'], 'default' => 'Sent'],
                'total_qty_sent'       => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'total_qty_returned'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'total_qty_damaged'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'laundry_cost'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'notes'                => ['type' => 'TEXT', 'null' => true],
                'created_by'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['status', 'sent_date']);
            $this->forge->createTable('pms_hk_linen_laundry', true);
        }

        // -----------------------------------------------------------------
        // 7. pms_hk_linen_laundry_items (Detail Item Batch Laundry Linen)
        // -----------------------------------------------------------------
        if (! $this->db->tableExists('pms_hk_linen_laundry_items')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'laundry_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'linen_item_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'qty_sent'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'qty_returned'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'qty_damaged'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'notes'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('laundry_id');
            $this->forge->addForeignKey('laundry_id', 'pms_hk_linen_laundry', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('linen_item_id', 'pms_hk_linen_items', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('pms_hk_linen_laundry_items', true);
        }

        // -----------------------------------------------------------------
        // 8. pms_hk_guest_laundry (Order Laundry Tamu — terhubung ke Folio & GL)
        // -----------------------------------------------------------------
        if (! $this->db->tableExists('pms_hk_guest_laundry')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'order_no'         => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'reservation_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'room_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'guest_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'guest_name'       => ['type' => 'VARCHAR', 'constraint' => 120],
                'service_type'     => ['type' => 'ENUM', 'constraint' => ['Regular', 'Express', 'Dry Cleaning', 'Pressing Only'], 'default' => 'Regular'],
                'order_date'       => ['type' => 'DATE'],
                'delivery_date'    => ['type' => 'DATE', 'null' => true],
                'items_json'       => ['type' => 'TEXT', 'null' => true],
                'total_pcs'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'subtotal'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'tax_amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'service_amount'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'total_amount'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'is_taxable'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'is_serviceable'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'is_tax_inclusive' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'charge_to_folio'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'folio_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'status'           => ['type' => 'ENUM', 'constraint' => ['Received', 'Washing', 'Ironing', 'Ready', 'Delivered', 'Cancelled'], 'default' => 'Received'],
                'notes'            => ['type' => 'TEXT', 'null' => true],
                'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['status', 'order_date']);
            $this->forge->addKey('reservation_id');
            $this->forge->createTable('pms_hk_guest_laundry', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('pms_hk_guest_laundry', true);
        $this->forge->dropTable('pms_hk_linen_laundry_items', true);
        $this->forge->dropTable('pms_hk_linen_laundry', true);
        $this->forge->dropTable('pms_hk_linen_items', true);
        $this->forge->dropTable('pms_hk_inventory_movements', true);
        $this->forge->dropTable('pms_hk_inventory_items', true);
        $this->forge->dropTable('pms_hk_lost_found', true);
        $this->forge->dropTable('pms_hk_inspections', true);
    }
}
