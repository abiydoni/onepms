<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTaxFieldsToPackageBreakdowns extends Migration
{
    public function up()
    {
        $fields = [];

        if (! $this->db->fieldExists('is_taxable', 'pms_package_breakdowns')) {
            $fields['is_taxable'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
                'after'      => 'is_percentage',
            ];
        }

        if (! $this->db->fieldExists('is_tax_inclusive', 'pms_package_breakdowns')) {
            $fields['is_tax_inclusive'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
                'after'      => 'is_taxable',
            ];
        }

        if (! empty($fields)) {
            $this->forge->addColumn('pms_package_breakdowns', $fields);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('is_tax_inclusive', 'pms_package_breakdowns')) {
            $this->forge->dropColumn('pms_package_breakdowns', 'is_tax_inclusive');
        }
        if ($this->db->fieldExists('is_taxable', 'pms_package_breakdowns')) {
            $this->forge->dropColumn('pms_package_breakdowns', 'is_taxable');
        }
    }
}
