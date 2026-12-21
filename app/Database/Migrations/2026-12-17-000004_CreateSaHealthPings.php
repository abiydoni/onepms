<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSaHealthPings extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'          => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'status'      => ['type' => 'ENUM', 'constraint' => ['UP', 'DEGRADED', 'DOWN'], 'default' => 'UP'],
            'db_ok'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'writable_ok' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'latency_ms'  => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => 0],
            'source'      => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'internal'],
            'notes'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'checked_at'  => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('checked_at');
        $this->forge->addKey('status');
        $this->forge->createTable('sa_health_pings', true);
    }

    public function down()
    {
        $this->forge->dropTable('sa_health_pings', true);
    }
}

