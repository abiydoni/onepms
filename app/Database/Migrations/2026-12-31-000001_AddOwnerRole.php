<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOwnerRole extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        // 1. Ensure 'owner' role exists in pms_roles
        $existing = $this->db->table('pms_roles')
            ->where('role_key', 'owner')
            ->get()
            ->getRowArray();

        if (! $existing) {
            $this->db->table('pms_roles')->insert([
                'role_key'      => 'owner',
                'name'          => 'Property Owner',
                'description'   => '[Executive] Akses penuh seluruh fitur aplikasi sesuai paket properti serta akses eksklusif ke OnePMS Owner Dashboard.',
                'is_superadmin' => 0,
                'is_active'     => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $roleId = (int) $this->db->insertID();
        } else {
            $roleId = (int) $existing['id'];
            $this->db->table('pms_roles')->where('id', $roleId)->update([
                'name'        => 'Property Owner',
                'description' => '[Executive] Akses penuh seluruh fitur aplikasi sesuai paket properti serta akses eksklusif ke OnePMS Owner Dashboard.',
                'is_active'   => 1,
                'deleted_at'  => null,
                'updated_at'  => $now,
            ]);
        }

        // 2. Grant full permissions on all active modules, sub-menus, and menu items
        if ($roleId > 0 && $this->db->tableExists('pms_permissions')) {
            $existingPerms = $this->db->table('pms_permissions')
                ->where('role_id', $roleId)
                ->countAllResults();

            if ($existingPerms === 0) {
                $batch = [];

                $modules = $this->db->table('pms_modules')
                    ->where('is_active', 1)->where('deleted_at', null)
                    ->get()->getResultArray();
                foreach ($modules as $m) {
                    $batch[] = [
                        'role_id'      => $roleId,
                        'module_id'    => (int) $m['id'],
                        'sub_menu_id'  => null,
                        'menu_item_id' => null,
                        'can_view'     => 1,
                        'can_create'   => 1,
                        'can_edit'     => 1,
                        'can_delete'   => 1,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];
                }

                $subMenus = $this->db->table('pms_sub_menus')
                    ->where('is_active', 1)->where('deleted_at', null)
                    ->get()->getResultArray();
                foreach ($subMenus as $s) {
                    $batch[] = [
                        'role_id'      => $roleId,
                        'module_id'    => null,
                        'sub_menu_id'  => (int) $s['id'],
                        'menu_item_id' => null,
                        'can_view'     => 1,
                        'can_create'   => 1,
                        'can_edit'     => 1,
                        'can_delete'   => 1,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];
                }

                $items = $this->db->table('pms_menu_items')
                    ->where('is_active', 1)->where('deleted_at', null)
                    ->get()->getResultArray();
                foreach ($items as $it) {
                    $batch[] = [
                        'role_id'      => $roleId,
                        'module_id'    => null,
                        'sub_menu_id'  => null,
                        'menu_item_id' => (int) $it['id'],
                        'can_view'     => 1,
                        'can_create'   => 1,
                        'can_edit'     => 1,
                        'can_delete'   => 1,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];
                }

                if (! empty($batch)) {
                    foreach (array_chunk($batch, 100) as $chunk) {
                        $this->db->table('pms_permissions')->insertBatch($chunk);
                    }
                }
            }
        }
    }

    public function down()
    {
        $role = $this->db->table('pms_roles')->where('role_key', 'owner')->get()->getRowArray();
        if ($role) {
            $this->db->table('pms_permissions')->where('role_id', (int) $role['id'])->delete();
            $this->db->table('pms_roles')->where('id', (int) $role['id'])->delete();
        }
    }
}

