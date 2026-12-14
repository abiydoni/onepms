<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFolioRebateWorkflowTables extends Migration
{
    public function up()
    {
        // 1. pms_rebate_reasons (Master Kategori Alasan Rebate / Allowance)
        if (! $this->db->tableExists('pms_rebate_reasons')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'       => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'name_id'    => ['type' => 'VARCHAR', 'constraint' => 120],
                'name_en'    => ['type' => 'VARCHAR', 'constraint' => 120],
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
            $this->forge->createTable('pms_rebate_reasons', true);
        }

        // 2. pms_folio_rebate_requests (Pengajuan & Approval 3-Tahap Rebate / Allowance)
        if (! $this->db->tableExists('pms_folio_rebate_requests')) {
            $this->forge->addField([
                'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'voucher_no'           => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
                'business_date'        => ['type' => 'DATE'],
                'reservation_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'original_folio_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'room_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reason_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'reason_category'      => ['type' => 'VARCHAR', 'constraint' => 120],
                'reason_detail'        => ['type' => 'TEXT'],
                'supporting_ref'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'original_description' => ['type' => 'VARCHAR', 'constraint' => 255],
                'original_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'rebate_amount'        => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'contra_coa_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'status'               => ['type' => 'ENUM', 'constraint' => ['Pending L1', 'Pending Final', 'Approved', 'Rejected'], 'default' => 'Pending L1'],
                'requested_by'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'requested_at'         => ['type' => 'DATETIME', 'null' => true],
                'verified_l1_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'verified_l1_at'       => ['type' => 'DATETIME', 'null' => true],
                'verified_l1_notes'    => ['type' => 'TEXT', 'null' => true],
                'approved_final_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'approved_final_at'    => ['type' => 'DATETIME', 'null' => true],
                'approved_final_notes' => ['type' => 'TEXT', 'null' => true],
                'rejected_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'rejected_at'          => ['type' => 'DATETIME', 'null' => true],
                'rejection_reason'     => ['type' => 'TEXT', 'null' => true],
                'posted_folio_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_by'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['reservation_id', 'status']);
            $this->forge->addKey(['original_folio_id', 'status']);
            $this->forge->addKey(['business_date', 'status']);
            $this->forge->createTable('pms_folio_rebate_requests', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('pms_folio_rebate_requests', true);
        $this->forge->dropTable('pms_rebate_reasons', true);
    }
}
