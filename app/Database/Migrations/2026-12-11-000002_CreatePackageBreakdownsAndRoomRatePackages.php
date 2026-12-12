<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePackageBreakdownsAndRoomRatePackages extends Migration
{
    public function up()
    {
        // 1. Master Package Breakdowns (Breakfast, Lunch, Dinner, Coffee Break, Meeting Room, etc.)
        if (! $this->db->tableExists('pms_package_breakdowns')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'code'                => ['type' => 'VARCHAR', 'constraint' => 30],
                'name'                => ['type' => 'VARCHAR', 'constraint' => 120],
                'category'            => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'fnb'],
                'transaction_type_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'coa_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'default_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'is_percentage'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'notes'               => ['type' => 'TEXT', 'null' => true],
                'is_active'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'updated_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'deleted_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('code');
            $this->forge->createTable('pms_package_breakdowns', true);
        }

        // 2. Room Rate <-> Package Breakdowns (Many-to-Many with per-rate qty & amount override)
        if (! $this->db->tableExists('pms_room_rate_breakdowns')) {
            $this->forge->addField([
                'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'room_rate_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'package_breakdown_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'qty'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
                'amount'               => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'is_percentage'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('room_rate_id');
            $this->forge->addKey('package_breakdown_id');
            $this->forge->createTable('pms_room_rate_breakdowns', true);
        }

        // 3. Add room_rate_id to pms_folios so USALI journal always knows exact Room Rate even on consolidated Group Folio
        if (! $this->db->fieldExists('room_rate_id', 'pms_folios')) {
            $this->forge->addColumn('pms_folios', [
                'room_rate_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'rate_plan_id',
                ],
            ]);
        }

        // 4. Seed starter Master Package Breakdowns if table is empty
        $existingCount = $this->db->table('pms_package_breakdowns')->countAllResults();
        if ($existingCount === 0) {
            $coaMap = [];
            foreach ($this->db->table('pms_coa')->select('id, code')->get()->getResultArray() as $c) {
                $coaMap[$c['code']] = (int) $c['id'];
            }
            $txMap = [];
            foreach ($this->db->table('pms_transaction_types')->select('id, code')->where('deleted_at', null)->get()->getResultArray() as $t) {
                $txMap[$t['code']] = (int) $t['id'];
            }

            $now     = date('Y-m-d H:i:s');
            $fnbTx   = $txMap['FNB_RESTAURANT'] ?? ($txMap['FNB'] ?? null);
            $miscTx  = $txMap['MISC_OTHER'] ?? ($txMap['FNB'] ?? null);
            $starter = [
                [
                    'code'                => 'PKG-BF',
                    'name'                => 'Breakfast',
                    'category'            => 'fnb',
                    'transaction_type_id' => $fnbTx,
                    'coa_id'              => $coaMap['42011'] ?? ($coaMap['41020'] ?? null),
                    'default_amount'      => 100000.00,
                    'is_percentage'       => 0,
                    'notes'               => 'Sarapan pagi per kamar/malam',
                    'is_active'           => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ],
                [
                    'code'                => 'PKG-LN',
                    'name'                => 'Lunch',
                    'category'            => 'fnb',
                    'transaction_type_id' => $fnbTx,
                    'coa_id'              => $coaMap['42011'] ?? ($coaMap['41020'] ?? null),
                    'default_amount'      => 125000.00,
                    'is_percentage'       => 0,
                    'notes'               => 'Makan siang paket grup / corporate',
                    'is_active'           => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ],
                [
                    'code'                => 'PKG-DN',
                    'name'                => 'Dinner',
                    'category'            => 'fnb',
                    'transaction_type_id' => $fnbTx,
                    'coa_id'              => $coaMap['42011'] ?? ($coaMap['41020'] ?? null),
                    'default_amount'      => 150000.00,
                    'is_percentage'       => 0,
                    'notes'               => 'Makan malam paket grup / corporate',
                    'is_active'           => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ],
                [
                    'code'                => 'PKG-CB',
                    'name'                => 'Coffee Break',
                    'category'            => 'banquet',
                    'transaction_type_id' => $txMap['FNB'] ?? $fnbTx,
                    'coa_id'              => $coaMap['42013'] ?? ($coaMap['42023'] ?? ($coaMap['41020'] ?? null)),
                    'default_amount'      => 75000.00,
                    'is_percentage'       => 0,
                    'notes'               => 'Coffee break / snack meeting',
                    'is_active'           => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ],
                [
                    'code'                => 'PKG-MTG',
                    'name'                => 'Meeting Room Package',
                    'category'            => 'meeting',
                    'transaction_type_id' => $miscTx,
                    'coa_id'              => $coaMap['42031'] ?? ($coaMap['42013'] ?? ($coaMap['41030'] ?? null)),
                    'default_amount'      => 200000.00,
                    'is_percentage'       => 0,
                    'notes'               => 'Alokasi ruang meeting dalam paket kamar',
                    'is_active'           => 1,
                    'created_at'          => $now,
                    'updated_at'          => $now,
                ],
            ];
            $this->db->table('pms_package_breakdowns')->insertBatch($starter);
        }

        // 5. Add sidebar Menu Item under Rate Master (same sub_menu_id as setup/room-rate) + clone permissions
        $roomRateMenu = $this->db->table('pms_menu_items')
            ->where('route', 'setup/room-rate')
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($roomRateMenu) {
            $existsMenu = $this->db->table('pms_menu_items')
                ->where('route', 'setup/package-breakdown')
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();

            if (! $existsMenu) {
                $now = date('Y-m-d H:i:s');
                $this->db->table('pms_menu_items')->insert([
                    'sub_menu_id' => (int) $roomRateMenu['sub_menu_id'],
                    'item_key'    => 'package_breakdown',
                    'name_id'     => 'Master Breakdown',
                    'name_en'     => 'Package Breakdowns',
                    'icon'        => 'cil-gift',
                    'route'       => 'setup/package-breakdown',
                    'sort_order'  => 2,
                    'is_active'   => 1,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
                $newMenuId = (int) $this->db->insertID();

                // Clone permissions from room_rate menu item so authorized roles immediately see Master Breakdown
                if ($newMenuId > 0) {
                    $srcPerms = $this->db->table('pms_permissions')
                        ->where('menu_item_id', (int) $roomRateMenu['id'])
                        ->get()
                        ->getResultArray();
                    foreach ($srcPerms as $sp) {
                        $this->db->table('pms_permissions')->insert([
                            'role_id'      => (int) $sp['role_id'],
                            'module_id'    => $sp['module_id'],
                            'sub_menu_id'  => $sp['sub_menu_id'],
                            'menu_item_id' => $newMenuId,
                            'can_view'     => (int) $sp['can_view'],
                            'can_create'   => (int) $sp['can_create'],
                            'can_edit'     => (int) $sp['can_edit'],
                            'can_delete'   => (int) $sp['can_delete'],
                            'can_export'   => (int) $sp['can_export'],
                            'created_at'   => $now,
                            'updated_at'   => $now,
                        ]);
                    }
                }
            }
        }
    }

    public function down()
    {
        $menu = $this->db->table('pms_menu_items')->where('route', 'setup/package-breakdown')->get()->getRowArray();
        if ($menu) {
            $this->db->table('pms_permissions')->where('menu_item_id', (int) $menu['id'])->delete();
            $this->db->table('pms_menu_items')->where('id', (int) $menu['id'])->delete();
        }
        if ($this->db->fieldExists('room_rate_id', 'pms_folios')) {
            $this->forge->dropColumn('pms_folios', 'room_rate_id');
        }
        $this->forge->dropTable('pms_room_rate_breakdowns', true);
        $this->forge->dropTable('pms_package_breakdowns', true);
    }
}
