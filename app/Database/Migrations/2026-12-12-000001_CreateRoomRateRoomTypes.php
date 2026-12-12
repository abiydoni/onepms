<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRoomRateRoomTypes extends Migration
{
    public function up()
    {
        // 1. Create child table pms_room_rate_room_types (1 Room Rate -> Many Room Types with manual price each)
        if (! $this->db->tableExists('pms_room_rate_room_types')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'room_rate_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'room_type_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'weekday_rate'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'weekend_rate'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'extra_bed_rate' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['room_rate_id', 'room_type_id']);
            $this->forge->addKey('room_type_id');
            $this->forge->createTable('pms_room_rate_room_types', true);
        }

        // 2. Make pms_room_rates.room_type_id nullable so multi-type Room Rates don't require a single room_type_id
        if ($this->db->fieldExists('room_type_id', 'pms_room_rates')) {
            $this->forge->modifyColumn('pms_room_rates', [
                'room_type_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
            ]);
        }

        // 3. Backfill all existing pms_room_rates rows into pms_room_rate_room_types cleanly
        $existingRates = $this->db->table('pms_room_rates')
            ->select('id, room_type_id, weekday_rate, weekend_rate, extra_bed_rate')
            ->where('room_type_id IS NOT NULL', null, false)
            ->get()
            ->getResultArray();

        $now = date('Y-m-d H:i:s');
        foreach ($existingRates as $er) {
            $rrId = (int) $er['id'];
            $rtId = (int) $er['room_type_id'];
            if ($rrId <= 0 || $rtId <= 0) {
                continue;
            }
            $exists = $this->db->table('pms_room_rate_room_types')
                ->where('room_rate_id', $rrId)
                ->where('room_type_id', $rtId)
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('pms_room_rate_room_types')->insert([
                    'room_rate_id'   => $rrId,
                    'room_type_id'   => $rtId,
                    'weekday_rate'   => (float) ($er['weekday_rate'] ?? 0),
                    'weekend_rate'   => (float) ($er['weekend_rate'] ?? 0),
                    'extra_bed_rate' => (float) ($er['extra_bed_rate'] ?? 0),
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('pms_room_rate_room_types', true);
    }
}
