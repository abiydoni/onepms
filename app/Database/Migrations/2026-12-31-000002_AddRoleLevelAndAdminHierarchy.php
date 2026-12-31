<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRoleLevelAndAdminHierarchy extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        if (! $this->db->tableExists('pms_roles')) {
            return;
        }

        // 1. Add role_level column to pms_roles (100=SuperAdmin, 80=Admin OnePMS, 50=Admin Property, 10=Staff)
        if (! $this->db->fieldExists('role_level', 'pms_roles')) {
            $this->forge->addColumn('pms_roles', [
                'role_level' => [
                    'type'       => 'SMALLINT',
                    'constraint' => 5,
                    'unsigned'   => true,
                    'default'    => 10,
                    'after'      => 'is_superadmin',
                ],
            ]);
        }

        // 2. Normalize existing roles
        $this->db->table('pms_roles')
            ->where('role_key', 'superadmin')
            ->update(['is_superadmin' => 1, 'role_level' => 100, 'updated_at' => $now]);

        // Any other legacy is_superadmin=1 role (like 'admin') becomes Admin OnePMS (level 80, non-superadmin)
        $this->db->table('pms_roles')
            ->where('role_key !=', 'superadmin')
            ->where('role_key', 'admin')
            ->update([
                'name'          => 'Admin OnePMS',
                'description'   => '[OnePMS HQ] Administrator lintas properti OnePMS. Dapat mengelola semua properti & Admin Property, tetapi tidak dapat melihat/membuat/mengubah Super Administrator.',
                'is_superadmin' => 0,
                'role_level'    => 80,
                'updated_at'    => $now,
            ]);

        // 3. Upsert Admin OnePMS (level 80) & Admin Property (level 50)
        $newRoles = [
            [
                'role_key'      => 'admin_onepms',
                'name'          => 'Admin OnePMS',
                'description'   => '[OnePMS HQ] Administrator lintas properti OnePMS. Dapat mengelola semua properti & Admin Property, tetapi tidak dapat melihat/membuat/mengubah Super Administrator.',
                'is_superadmin' => 0,
                'role_level'    => 80,
                'is_active'     => 1,
            ],
            [
                'role_key'      => 'admin_property',
                'name'          => 'Admin Property',
                'description'   => '[Property Admin] Administrator khusus 1 properti/cabang. Hanya dapat mengelola operasional & user di propertinya sendiri (tidak dapat melihat Admin OnePMS & Super Administrator).',
                'is_superadmin' => 0,
                'role_level'    => 50,
                'is_active'     => 1,
            ],
        ];

        $roleIdsToGrant = [];
        foreach ($newRoles as $nr) {
            $exists = $this->db->table('pms_roles')->where('role_key', $nr['role_key'])->get()->getRowArray();
            if (! $exists) {
                $this->db->table('pms_roles')->insert(array_merge($nr, [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));
                $roleIdsToGrant[$nr['role_key']] = (int) $this->db->insertID();
            } else {
                $this->db->table('pms_roles')->where('id', $exists['id'])->update([
                    'name'          => $nr['name'],
                    'description'   => $nr['description'],
                    'is_superadmin' => $nr['is_superadmin'],
                    'role_level'    => $nr['role_level'],
                    'is_active'     => 1,
                    'deleted_at'    => null,
                    'updated_at'    => $now,
                ]);
                $roleIdsToGrant[$nr['role_key']] = (int) $exists['id'];
            }
        }

        // 4. Grant standard full permissions to Admin OnePMS and Admin Property using PmsPermissionModel
        if ($this->db->tableExists('pms_permissions') && ! empty($roleIdsToGrant)) {
            $permModel = new \App\Models\PmsPermissionModel();
            foreach ($roleIdsToGrant as $roleId) {
                $existingCount = $this->db->table('pms_permissions')
                    ->where('role_id', $roleId)
                    ->countAllResults();
                if ($existingCount === 0) {
                    $permModel->applyStandardPreset((int) $roleId, null);
                }
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('pms_roles') && $this->db->fieldExists('role_level', 'pms_roles')) {
            $this->forge->dropColumn('pms_roles', 'role_level');
        }
    }
}
