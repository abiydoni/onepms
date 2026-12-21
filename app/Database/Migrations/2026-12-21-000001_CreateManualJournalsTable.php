<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateManualJournalsTable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('pms_acct_manual_journals')) {
            $this->forge->addField([
                'id'           => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'journal_no'   => ['type' => 'VARCHAR', 'constraint' => 40],
                'name'         => ['type' => 'VARCHAR', 'constraint' => 180],
                'journal_date' => ['type' => 'DATE'],
                'notes'        => ['type' => 'TEXT', 'null' => true],
                'total_debit'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'total_credit' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
                'line_count'   => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
                'status'       => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'DRAFT'],
                'posted_at'    => ['type' => 'DATETIME', 'null' => true],
                'posted_by'    => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'created_by'   => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('journal_no');
            $this->forge->addKey('journal_date');
            $this->forge->addKey('status');
            $this->forge->createTable('pms_acct_manual_journals', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('pms_acct_manual_journals', true);
    }
}
