<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAdminUserIdToSaTenants extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('sa_tenants') && ! $this->db->fieldExists('admin_user_id', 'sa_tenants')) {
            $this->forge->addColumn('sa_tenants', [
                'admin_user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'company_id',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('sa_tenants') && $this->db->fieldExists('admin_user_id', 'sa_tenants')) {
            $this->forge->dropColumn('sa_tenants', 'admin_user_id');
        }
    }
}

