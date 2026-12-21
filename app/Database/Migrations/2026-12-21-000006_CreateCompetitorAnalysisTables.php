<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCompetitorAnalysisTables extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        // 1. Master Competitor Hotels
        if (! $this->db->tableExists('pms_competitors')) {
            $this->forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'name'        => ['type' => 'VARCHAR', 'constraint' => 150],
                'star_rating' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 3],
                'total_rooms' => ['type' => 'INT', 'constraint' => 11, 'default' => 50],
                'distance_km' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 1.00],
                'location'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'category'    => ['type' => 'VARCHAR', 'constraint' => 50, 'default' => 'Direct'],
                'notes'       => ['type' => 'TEXT', 'null' => true],
                'sort_order'  => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->createTable('pms_competitors', true);
        }

        // 2. Daily Competitor Rate & Occupancy Survey
        if (! $this->db->tableExists('pms_competitor_rates')) {
            $this->forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'competitor_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'survey_date'    => ['type' => 'DATE'],
                'occ_pct'        => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0.00],
                'rooms_sold'     => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'published_rate' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'ota_rate'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'corp_rate'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'adr'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'revpar'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => 0.00],
                'source'         => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'OTA Check'],
                'notes'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['competitor_id', 'survey_date'], 'uniq_comp_date');
            $this->forge->addKey('survey_date');
            $this->forge->createTable('pms_competitor_rates', true);
        }

        // 3. Register Menu Item under Reports -> Daily
        if ($this->db->tableExists('pms_modules') && $this->db->tableExists('pms_sub_menus') && $this->db->tableExists('pms_menu_items')) {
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
                    $existing = $this->db->table('pms_menu_items')
                        ->where('sub_menu_id', $subId)
                        ->where('item_key', 'competitor_analysis')
                        ->where('deleted_at', null)
                        ->get()
                        ->getRowArray();

                    if (! $existing) {
                        $this->db->table('pms_menu_items')->insert([
                            'sub_menu_id' => $subId,
                            'item_key'    => 'competitor_analysis',
                            'name_id'     => 'Analisa Kompetitor',
                            'name_en'     => 'Competitor Analysis',
                            'icon'        => 'cil-balance-scale',
                            'route'       => 'reports/competitor-analysis',
                            'sort_order'  => 6,
                            'is_active'   => 1,
                            'created_at'  => $now,
                            'updated_at'  => $now,
                        ]);
                        $menuItemId = (int) $this->db->insertID();
                    } else {
                        $menuItemId = (int) $existing['id'];
                    }

                    // Copy permissions from seven_days_forecast / daily_flash_report
                    $refItem = $this->db->table('pms_menu_items')
                        ->where('sub_menu_id', $subId)
                        ->whereIn('item_key', ['seven_days_forecast', 'daily_flash_report'])
                        ->where('deleted_at', null)
                        ->get()
                        ->getRowArray();

                    if ($menuItemId > 0 && $refItem && $this->db->tableExists('pms_permissions')) {
                        $perms = $this->db->table('pms_permissions')
                            ->where('menu_item_id', (int) $refItem['id'])
                            ->get()
                            ->getResultArray();

                        foreach ($perms as $p) {
                            $existsPerm = $this->db->table('pms_permissions')
                                ->where('role_id', (int) $p['role_id'])
                                ->where('menu_item_id', $menuItemId)
                                ->countAllResults();
                            if ($existsPerm === 0) {
                                $this->db->table('pms_permissions')->insert([
                                    'role_id'      => (int) $p['role_id'],
                                    'module_id'    => null,
                                    'sub_menu_id'  => null,
                                    'menu_item_id' => $menuItemId,
                                    'can_view'     => (int) ($p['can_view'] ?? 1),
                                    'can_create'   => 1,
                                    'can_edit'     => 1,
                                    'can_delete'   => (int) ($p['can_delete'] ?? 0),
                                    'can_export'   => (int) ($p['can_export'] ?? 1),
                                    'created_at'   => $now,
                                    'updated_at'   => $now,
                                ]);
                            }
                        }
                    }
                }
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('pms_menu_items')) {
            $item = $this->db->table('pms_menu_items')->where('item_key', 'competitor_analysis')->get()->getRowArray();
            if ($item && $this->db->tableExists('pms_permissions')) {
                $this->db->table('pms_permissions')->where('menu_item_id', (int) $item['id'])->delete();
            }
            $this->db->table('pms_menu_items')->where('item_key', 'competitor_analysis')->delete();
        }
        $this->forge->dropTable('pms_competitor_rates', true);
        $this->forge->dropTable('pms_competitors', true);
    }
}
