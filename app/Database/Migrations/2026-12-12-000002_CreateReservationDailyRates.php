<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateReservationDailyRates extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('pms_reservation_daily_rates')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'reservation_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'reservation_room_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'stay_date'           => ['type' => 'DATE'],
                'room_rate_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'rate_plan_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'price_per_night'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'is_tax_inclusive'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'notes'               => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['reservation_room_id', 'stay_date']);
            $this->forge->addKey('reservation_id');
            $this->forge->addKey('stay_date');
            $this->forge->createTable('pms_reservation_daily_rates', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('pms_reservation_daily_rates', true);
    }
}
