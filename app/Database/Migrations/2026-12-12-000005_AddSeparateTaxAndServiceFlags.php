<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSeparateTaxAndServiceFlags extends Migration
{
    public function up()
    {
        // 1. pms_room_rates: add is_taxable & is_serviceable (default 1)
        if ($this->db->tableExists('pms_room_rates')) {
            $cols = [];
            if (! $this->db->fieldExists('is_taxable', 'pms_room_rates')) {
                $cols['is_taxable'] = [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'null'       => false,
                    'after'      => 'extra_bed_rate',
                ];
            }
            if (! $this->db->fieldExists('is_serviceable', 'pms_room_rates')) {
                $cols['is_serviceable'] = [
                    'type'       => 'TINYINT',
                    'constraint' => 1,
                    'default'    => 1,
                    'null'       => false,
                    'after'      => isset($cols['is_taxable']) ? 'is_taxable' : 'extra_bed_rate',
                ];
            }
            if (! empty($cols)) {
                $this->forge->addColumn('pms_room_rates', $cols);
            }
        }

        // 2. Other 4 master tables: add is_serviceable right after is_taxable & initialize from existing is_taxable
        $tables = [
            'pms_extra_charges',
            'pms_package_breakdowns',
            'pms_venues',
            'pms_banquet_packages',
        ];

        foreach ($tables as $tbl) {
            if (! $this->db->tableExists($tbl)) {
                continue;
            }
            if (! $this->db->fieldExists('is_serviceable', $tbl)) {
                $this->forge->addColumn($tbl, [
                    'is_serviceable' => [
                        'type'       => 'TINYINT',
                        'constraint' => 1,
                        'default'    => 1,
                        'null'       => false,
                        'after'      => 'is_taxable',
                    ],
                ]);
                // Preserve existing non-taxable items as non-serviceable too
                if ($this->db->fieldExists('is_taxable', $tbl)) {
                    $this->db->query("UPDATE `{$tbl}` SET `is_serviceable` = `is_taxable`");
                }
            }
        }
    }

    public function down()
    {
        foreach (['pms_room_rates', 'pms_extra_charges', 'pms_package_breakdowns', 'pms_venues', 'pms_banquet_packages'] as $tbl) {
            if ($this->db->tableExists($tbl) && $this->db->fieldExists('is_serviceable', $tbl)) {
                $this->forge->dropColumn($tbl, 'is_serviceable');
            }
        }
        if ($this->db->tableExists('pms_room_rates') && $this->db->fieldExists('is_taxable', 'pms_room_rates')) {
            $this->forge->dropColumn('pms_room_rates', 'is_taxable');
        }
    }
}
