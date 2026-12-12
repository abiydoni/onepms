<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class MakeReservationRoomTypeNullable extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('pms_reservation_rooms')) {
            return;
        }

        // Drop existing FK on room_type_id if present, make room_type_id nullable, re-add FK with ON DELETE SET NULL
        $fkRows = $this->db->query("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'pms_reservation_rooms'
              AND COLUMN_NAME = 'room_type_id'
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ")->getResultArray();

        foreach ($fkRows as $fk) {
            $name = $fk['CONSTRAINT_NAME'];
            $this->db->query("ALTER TABLE `pms_reservation_rooms` DROP FOREIGN KEY `{$name}`");
        }

        $this->db->query("ALTER TABLE `pms_reservation_rooms` MODIFY COLUMN `room_type_id` INT(11) UNSIGNED NULL DEFAULT NULL");

        $this->db->query("
            ALTER TABLE `pms_reservation_rooms`
            ADD CONSTRAINT `pms_reservation_rooms_room_type_id_foreign`
            FOREIGN KEY (`room_type_id`) REFERENCES `pms_room_types` (`id`)
            ON DELETE SET NULL ON UPDATE CASCADE
        ");
    }

    public function down()
    {
        // Keep nullable safely on rollback to avoid failing if NULL rows exist
    }
}
