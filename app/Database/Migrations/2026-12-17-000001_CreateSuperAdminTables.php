<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSuperAdminTables extends Migration
{
    public function up()
    {
        // 1. Subscription Plans (Basic, Pro, Enterprise)
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'            => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 100],
            'tier_level'      => ['type' => 'TINYINT', 'constraint' => 2, 'default' => 1],
            'tagline'         => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
            'monthly_price'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'yearly_price'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'max_properties'  => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'max_rooms'       => ['type' => 'INT', 'constraint' => 11, 'default' => 50],
            'max_users'       => ['type' => 'INT', 'constraint' => 11, 'default' => 10],
            'features_json'   => ['type' => 'TEXT', 'null' => true],
            'badge_color'     => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'blue'],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('sa_subscription_plans', true);

        // 2. Multi-Property / Tenants
        $this->forge->addField([
            'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'company_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'property_code'      => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'name'               => ['type' => 'VARCHAR', 'constraint' => 150],
            'property_type'      => ['type' => 'ENUM', 'constraint' => ['HOTEL', 'VILLA', 'APARTMENT', 'RESORT', 'BOUTIQUE'], 'default' => 'HOTEL'],
            'star_rating'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 3],
            'city'               => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'province'           => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'address'            => ['type' => 'TEXT', 'null' => true],
            'phone'              => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'email'              => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'pic_name'           => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'branch_count'       => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'total_rooms'        => ['type' => 'INT', 'constraint' => 11, 'default' => 20],
            'base_rate'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 500000],
            'occupancy_rate'     => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'monthly_revenue'    => ['type' => 'DECIMAL', 'constraint' => '18,2', 'default' => 0],
            'revpar'             => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'plan_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'billing_cycle'      => ['type' => 'ENUM', 'constraint' => ['MONTHLY', 'YEARLY'], 'default' => 'MONTHLY'],
            'license_status'     => ['type' => 'ENUM', 'constraint' => ['ACTIVE', 'TRIAL', 'GRACE', 'SUSPENDED', 'EXPIRED'], 'default' => 'ACTIVE'],
            'license_expires_at' => ['type' => 'DATE', 'null' => true],
            'is_active'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'notes'              => ['type' => 'TEXT', 'null' => true],
            'created_at'         => ['type' => 'DATETIME', 'null' => true],
            'updated_at'         => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('plan_id');
        $this->forge->addKey('company_id');
        $this->forge->createTable('sa_tenants', true);

        // 3. Subscription Billing & Invoices
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'invoice_no'      => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'tenant_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'plan_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'billing_cycle'   => ['type' => 'ENUM', 'constraint' => ['MONTHLY', 'YEARLY'], 'default' => 'MONTHLY'],
            'period_start'    => ['type' => 'DATE', 'null' => true],
            'period_end'      => ['type' => 'DATE', 'null' => true],
            'amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'tax_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'total_amount'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0],
            'status'          => ['type' => 'ENUM', 'constraint' => ['PAID', 'PENDING', 'OVERDUE', 'CANCELLED'], 'default' => 'PENDING'],
            'payment_gateway' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'payment_ref'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'due_date'        => ['type' => 'DATE', 'null' => true],
            'paid_at'         => ['type' => 'DATETIME', 'null' => true],
            'notes'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('tenant_id');
        $this->forge->addKey('status');
        $this->forge->createTable('sa_invoices', true);

        // 4. Payment Gateway Configurations
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'code'            => ['type' => 'VARCHAR', 'constraint' => 40, 'unique' => true],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 100],
            'mode'            => ['type' => 'ENUM', 'constraint' => ['SANDBOX', 'PRODUCTION'], 'default' => 'SANDBOX'],
            'merchant_id'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'api_key'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'webhook_url'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'fee_percent'     => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
            'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'last_checked_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('sa_payment_gateways', true);

        // 5. Integrations & Channel Manager (OTA, POS, Smart Lock)
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'tenant_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'category'          => ['type' => 'ENUM', 'constraint' => ['OTA', 'POS', 'SMART_LOCK', 'ACCOUNTING', 'OTHER'], 'default' => 'OTA'],
            'provider_code'     => ['type' => 'VARCHAR', 'constraint' => 50],
            'provider_name'     => ['type' => 'VARCHAR', 'constraint' => 120],
            'endpoint_url'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'api_key_masked'    => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'sync_status'       => ['type' => 'ENUM', 'constraint' => ['CONNECTED', 'SYNCING', 'WARNING', 'ERROR', 'DISCONNECTED'], 'default' => 'CONNECTED'],
            'sync_interval_min' => ['type' => 'INT', 'constraint' => 11, 'default' => 5],
            'last_sync_at'      => ['type' => 'DATETIME', 'null' => true],
            'last_latency_ms'   => ['type' => 'INT', 'constraint' => 11, 'default' => 120],
            'synced_records'    => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'error_message'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_active'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('category');
        $this->forge->addKey('tenant_id');
        $this->forge->createTable('sa_integrations', true);
    }

    public function down()
    {
        $this->forge->dropTable('sa_integrations', true);
        $this->forge->dropTable('sa_payment_gateways', true);
        $this->forge->dropTable('sa_invoices', true);
        $this->forge->dropTable('sa_tenants', true);
        $this->forge->dropTable('sa_subscription_plans', true);
    }
}

