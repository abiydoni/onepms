<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTenantFeatureAccess extends Migration
{
    public function up()
    {
        // Add feature_access_mode to sa_tenants
        if ($this->db->tableExists('sa_tenants') && ! $this->db->fieldExists('feature_access_mode', 'sa_tenants')) {
            $this->forge->addColumn('sa_tenants', [
                'feature_access_mode' => [
                    'type'       => 'ENUM',
                    'constraint' => ['ALL', 'CUSTOM'],
                    'default'    => 'ALL',
                    'after'      => 'license_expires_at',
                ],
            ]);
        }

        // Granular per-tenant menu_item_id entitlements
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'menu_item_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'is_enabled'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'updated_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['tenant_id', 'menu_item_id']);
        $this->forge->addKey('tenant_id');
        $this->forge->createTable('sa_tenant_feature_access', true);
    }

    public function down()
    {
        $this->forge->dropTable('sa_tenant_feature_access', true);
        if ($this->db->tableExists('sa_tenants') && $this->db->fieldExists('feature_access_mode', 'sa_tenants')) {
            $this->forge->dropColumn('sa_tenants', 'feature_access_mode');
        }
    }
}

