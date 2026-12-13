<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddMissingHkTaskAndPromoColumns extends Migration
{
    public function up()
    {
        // 1. Sync pms_hk_tasks with HkTaskModel::$allowedFields
        if ($this->db->tableExists('pms_hk_tasks')) {
            $hkCols = [];
            if (! $this->db->fieldExists('priority', 'pms_hk_tasks')) {
                $hkCols['priority'] = [
                    'type'       => 'ENUM',
                    'constraint' => ['Low', 'Normal', 'High', 'Urgent'],
                    'default'    => 'Normal',
                    'null'       => false,
                    'after'      => 'task_type',
                ];
            }
            if (! $this->db->fieldExists('started_at', 'pms_hk_tasks')) {
                $hkCols['started_at'] = [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'notes',
                ];
            }
            if (! $this->db->fieldExists('completed_at', 'pms_hk_tasks')) {
                $hkCols['completed_at'] = [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => isset($hkCols['started_at']) ? 'started_at' : 'notes',
                ];
            }
            if (! empty($hkCols)) {
                $this->forge->addColumn('pms_hk_tasks', $hkCols);
            }
        }

        // 2. Sync pms_promos with PromoModel::$allowedFields
        if ($this->db->tableExists('pms_promos') && ! $this->db->fieldExists('min_nights', 'pms_promos')) {
            $this->forge->addColumn('pms_promos', [
                'min_nights' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'default'    => 1,
                    'null'       => false,
                    'after'      => 'end_date',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('pms_promos') && $this->db->fieldExists('min_nights', 'pms_promos')) {
            $this->forge->dropColumn('pms_promos', 'min_nights');
        }
        if ($this->db->tableExists('pms_hk_tasks')) {
            foreach (['completed_at', 'started_at', 'priority'] as $col) {
                if ($this->db->fieldExists($col, 'pms_hk_tasks')) {
                    $this->forge->dropColumn('pms_hk_tasks', $col);
                }
            }
        }
    }
}
