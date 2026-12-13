<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateHkMasterLookupTables extends Migration
{
    public function up()
    {
        // 1. pms_hk_master_options — DB-driven lookup for Task Types, L&F Categories, Linen Categories, Laundry Services
        if (! $this->db->tableExists('pms_hk_master_options')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'option_group' => ['type' => 'VARCHAR', 'constraint' => 40], // task_type, lf_category, linen_category, laundry_service
                'code'         => ['type' => 'VARCHAR', 'constraint' => 50],
                'name_id'      => ['type' => 'VARCHAR', 'constraint' => 120],
                'name_en'      => ['type' => 'VARCHAR', 'constraint' => 120],
                'sort_order'   => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'is_active'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['option_group', 'code']);
            $this->forge->createTable('pms_hk_master_options', true);
        }

        // 2. pms_hk_inspection_criteria — DB-driven weighted checklist for Room Inspection
        if (! $this->db->tableExists('pms_hk_inspection_criteria')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'       => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
                'name_id'    => ['type' => 'VARCHAR', 'constraint' => 150],
                'name_en'    => ['type' => 'VARCHAR', 'constraint' => 150],
                'weight'     => ['type' => 'INT', 'constraint' => 11, 'default' => 20],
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
            $this->forge->createTable('pms_hk_inspection_criteria', true);
        }

        // 3. Link pms_hk_inventory_items to pms_extra_charges (Setup -> Extra Charges)
        if ($this->db->tableExists('pms_hk_inventory_items') && ! $this->db->fieldExists('extra_charge_id', 'pms_hk_inventory_items')) {
            $this->forge->addColumn('pms_hk_inventory_items', [
                'extra_charge_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'coa_id',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('pms_hk_inventory_items') && $this->db->fieldExists('extra_charge_id', 'pms_hk_inventory_items')) {
            $this->forge->dropColumn('pms_hk_inventory_items', 'extra_charge_id');
        }
        $this->forge->dropTable('pms_hk_inspection_criteria', true);
        $this->forge->dropTable('pms_hk_master_options', true);
    }
}
