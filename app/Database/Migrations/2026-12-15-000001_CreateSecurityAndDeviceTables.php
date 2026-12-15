<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSecurityAndDeviceTables extends Migration
{
    public function up()
    {
        // 1. Add session token & 2FA columns to pms_users
        if ($this->db->tableExists('pms_users')) {
            $cols = $this->db->getFieldNames('pms_users');
            $add  = [];
            if (! in_array('active_session_token', $cols, true)) {
                $add['active_session_token'] = ['type' => 'VARCHAR', 'constraint' => 128, 'null' => true, 'after' => 'is_active'];
            }
            if (! in_array('twofa_secret', $cols, true)) {
                $add['twofa_secret'] = ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true, 'after' => 'active_session_token'];
            }
            if (! in_array('twofa_enabled', $cols, true)) {
                $add['twofa_enabled'] = ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'twofa_secret'];
            }
            if (! empty($add)) {
                $this->forge->addColumn('pms_users', $add);
            }
        }

        // 2. pms_security_settings (Global Zero-Trust & Auth Policy)
        if (! $this->db->tableExists('pms_security_settings')) {
            $this->forge->addField([
                'id'                      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'enforce_ip_whitelist'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'allow_localhost'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'enforce_device_approval' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'single_session_per_user' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'require_2fa_privileged'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'max_login_attempts'      => ['type' => 'INT', 'constraint' => 11, 'default' => 5],
                'lockout_minutes'         => ['type' => 'INT', 'constraint' => 11, 'default' => 15],
                'session_idle_minutes'    => ['type' => 'INT', 'constraint' => 11, 'default' => 30],
                'updated_by'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'              => ['type' => 'DATETIME', 'null' => true],
                'updated_at'              => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('pms_security_settings', true);
        }

        // 3. pms_ip_whitelist (Allowed Hotel IPs / CIDR Subnets)
        if (! $this->db->tableExists('pms_ip_whitelist')) {
            $this->forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'label'      => ['type' => 'VARCHAR', 'constraint' => 100],
                'ip_or_cidr' => ['type' => 'VARCHAR', 'constraint' => 64],
                'notes'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('ip_or_cidr');
            $this->forge->createTable('pms_ip_whitelist', true);
        }

        // 4. pms_registered_devices (Device Whitelist & Approval Registry)
        if (! $this->db->tableExists('pms_registered_devices')) {
            $this->forge->addField([
                'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'device_code'       => ['type' => 'VARCHAR', 'constraint' => 24, 'unique' => true],
                'device_token_hash' => ['type' => 'VARCHAR', 'constraint' => 128, 'unique' => true],
                'device_name'       => ['type' => 'VARCHAR', 'constraint' => 120],
                'user_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'browser_os'        => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'user_agent'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'last_ip'           => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
                'status'            => ['type' => 'ENUM', 'constraint' => ['Pending', 'Approved', 'Blocked'], 'default' => 'Pending'],
                'approved_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'approved_at'       => ['type' => 'DATETIME', 'null' => true],
                'last_seen_at'      => ['type' => 'DATETIME', 'null' => true],
                'notes'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['status', 'user_id']);
            $this->forge->createTable('pms_registered_devices', true);
        }

        // 5. pms_security_events (Immutable Security & Intrusion Audit Log)
        if (! $this->db->tableExists('pms_security_events')) {
            $this->forge->addField([
                'id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'event_type' => ['type' => 'VARCHAR', 'constraint' => 40],
                'severity'   => ['type' => 'ENUM', 'constraint' => ['INFO', 'WARN', 'CRITICAL'], 'default' => 'INFO'],
                'username'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'device_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'ip_address' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
                'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'details'    => ['type' => 'TEXT', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['event_type', 'created_at']);
            $this->forge->addKey(['ip_address', 'created_at']);
            $this->forge->createTable('pms_security_events', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('pms_security_events', true);
        $this->forge->dropTable('pms_registered_devices', true);
        $this->forge->dropTable('pms_ip_whitelist', true);
        $this->forge->dropTable('pms_security_settings', true);
    }
}
