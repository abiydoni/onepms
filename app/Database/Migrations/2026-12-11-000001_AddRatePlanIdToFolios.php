<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRatePlanIdToFolios extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('rate_plan_id', 'pms_folios')) {
            $this->forge->addColumn('pms_folios', [
                'rate_plan_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'extra_charge_id',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('rate_plan_id', 'pms_folios')) {
            $this->forge->dropColumn('pms_folios', 'rate_plan_id');
        }
    }
}
