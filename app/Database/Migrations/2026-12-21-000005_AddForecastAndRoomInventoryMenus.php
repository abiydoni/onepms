<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddForecastAndRoomInventoryMenus extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        if (! $this->db->tableExists('pms_modules') || ! $this->db->tableExists('pms_sub_menus') || ! $this->db->tableExists('pms_menu_items')) {
            return;
        }

        // 1. Room Inventory under Front Office -> Reservation
        $foMod = $this->db->table('pms_modules')
            ->where('module_key', 'front_office')
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($foMod) {
            $resSub = $this->db->table('pms_sub_menus')
                ->where('module_id', (int) $foMod['id'])
                ->where('sub_key', 'reservation')
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();

            if ($resSub) {
                $subId = (int) $resSub['id'];
                $invItem = $this->db->table('pms_menu_items')
                    ->where('sub_menu_id', $subId)
                    ->where('item_key', 'room_inventory')
                    ->where('deleted_at', null)
                    ->get()
                    ->getRowArray();

                if (! $invItem) {
                    $this->db->table('pms_menu_items')->insert([
                        'sub_menu_id' => $subId,
                        'item_key'    => 'room_inventory',
                        'name_id'     => 'Inventori Kamar',
                        'name_en'     => 'Room Inventory',
                        'icon'        => 'cil-grid',
                        'route'       => 'front-office/room-inventory',
                        'sort_order'  => 7,
                        'is_active'   => 1,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                    $invItemId = (int) $this->db->insertID();
                } else {
                    $invItemId = (int) $invItem['id'];
                }

                // Copy permissions from reservation_list so all FO/Reservation roles get access
                $refItem = $this->db->table('pms_menu_items')
                    ->where('sub_menu_id', $subId)
                    ->where('item_key', 'reservation_list')
                    ->where('deleted_at', null)
                    ->get()
                    ->getRowArray();

                $this->copyPermissions($refItem ? (int) $refItem['id'] : 0, $invItemId, $now);
            }
        }

        // 2. 7 Days Forecast under Reports -> Daily
        $rptMod = $this->db->table('pms_modules')
            ->where('module_key', 'reports')
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        if ($rptMod) {
            $dailySub = $this->db->table('pms_sub_menus')
                ->where('module_id', (int) $rptMod['id'])
                ->where('sub_key', 'daily')
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();

            if ($dailySub) {
                $subId = (int) $dailySub['id'];
                $fcItem = $this->db->table('pms_menu_items')
                    ->where('sub_menu_id', $subId)
                    ->where('item_key', 'seven_days_forecast')
                    ->where('deleted_at', null)
                    ->get()
                    ->getRowArray();

                if (! $fcItem) {
                    $this->db->table('pms_menu_items')->insert([
                        'sub_menu_id' => $subId,
                        'item_key'    => 'seven_days_forecast',
                        'name_id'     => 'Forecast 7 Hari',
                        'name_en'     => '7 Days Forecast',
                        'icon'        => 'cil-chart-line',
                        'route'       => 'reports/seven-days-forecast',
                        'sort_order'  => 5,
                        'is_active'   => 1,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                    $fcItemId = (int) $this->db->insertID();
                } else {
                    $fcItemId = (int) $fcItem['id'];
                }

                // Copy permissions from daily_flash_report
                $refItem = $this->db->table('pms_menu_items')
                    ->where('sub_menu_id', $subId)
                    ->where('item_key', 'daily_flash_report')
                    ->where('deleted_at', null)
                    ->get()
                    ->getRowArray();

                $this->copyPermissions($refItem ? (int) $refItem['id'] : 0, $fcItemId, $now);
            }
        }
    }

    private function copyPermissions(int $sourceItemId, int $targetItemId, string $now): void
    {
        if ($targetItemId <= 0 || ! $this->db->tableExists('pms_permissions')) {
            return;
        }

        if ($sourceItemId > 0) {
            $perms = $this->db->table('pms_permissions')
                ->where('menu_item_id', $sourceItemId)
                ->get()
                ->getResultArray();

            foreach ($perms as $p) {
                $exists = $this->db->table('pms_permissions')
                    ->where('role_id', (int) $p['role_id'])
                    ->where('menu_item_id', $targetItemId)
                    ->countAllResults();
                if ($exists === 0) {
                    $this->db->table('pms_permissions')->insert([
                        'role_id'      => (int) $p['role_id'],
                        'module_id'    => null,
                        'sub_menu_id'  => null,
                        'menu_item_id' => $targetItemId,
                        'can_view'     => (int) ($p['can_view'] ?? 1),
                        'can_create'   => (int) ($p['can_create'] ?? 0),
                        'can_edit'     => (int) ($p['can_edit'] ?? 0),
                        'can_delete'   => (int) ($p['can_delete'] ?? 0),
                        'can_export'   => (int) ($p['can_export'] ?? 1),
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('pms_menu_items')) {
            $items = $this->db->table('pms_menu_items')
                ->whereIn('item_key', ['room_inventory', 'seven_days_forecast'])
                ->get()
                ->getResultArray();

            $ids = array_map(static fn($r) => (int) $r['id'], $items);
            if (! empty($ids) && $this->db->tableExists('pms_permissions')) {
                $this->db->table('pms_permissions')->whereIn('menu_item_id', $ids)->delete();
            }
            $this->db->table('pms_menu_items')->whereIn('item_key', ['room_inventory', 'seven_days_forecast'])->delete();
        }
    }
}
