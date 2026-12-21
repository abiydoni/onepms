<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInfoTicketsModule extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        // 1. Tickets table (pms_info_tickets)
        if (! $this->db->tableExists('pms_info_tickets')) {
            $this->forge->addField([
                'id'                => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'ticket_number'     => ['type' => 'VARCHAR', 'constraint' => 30],
                'type'              => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'SUGGESTION'],
                'category'          => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'General'],
                'priority'          => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'MEDIUM'],
                'subject'           => ['type' => 'VARCHAR', 'constraint' => 200],
                'description'       => ['type' => 'TEXT'],
                'affected_page'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'status'            => ['type' => 'VARCHAR', 'constraint' => 25, 'default' => 'OPEN'],
                'submitted_by'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'submitted_by_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'default' => 'User'],
                'submitted_by_role' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'admin_response'    => ['type' => 'TEXT', 'null' => true],
                'resolved_at'       => ['type' => 'DATETIME', 'null' => true],
                'created_at'        => ['type' => 'DATETIME', 'null' => true],
                'updated_at'        => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'        => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('ticket_number');
            $this->forge->addKey(['status', 'type']);
            $this->forge->addKey('submitted_by');
            $this->forge->createTable('pms_info_tickets', true);
        }

        // 2. Ticket comments / discussion thread (pms_info_ticket_comments)
        if (! $this->db->tableExists('pms_info_ticket_comments')) {
            $this->forge->addField([
                'id'             => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'ticket_id'      => ['type' => 'BIGINT', 'unsigned' => true],
                'user_id'        => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'author_name'    => ['type' => 'VARCHAR', 'constraint' => 120, 'default' => 'User'],
                'author_role'    => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'is_admin_reply' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'message'        => ['type' => 'TEXT'],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('ticket_id');
            $this->forge->createTable('pms_info_ticket_comments', true);
        }

        // 3. Register Sub-Menu & Menu Item under Module 'info' + Grant Permissions to all roles
        if ($this->db->tableExists('pms_modules') && $this->db->tableExists('pms_sub_menus') && $this->db->tableExists('pms_menu_items')) {
            $infoMod = $this->db->table('pms_modules')->where('module_key', 'info')->where('deleted_at', null)->get()->getRowArray();
            if ($infoMod) {
                $modId = (int) $infoMod['id'];

                $subMenu = $this->db->table('pms_sub_menus')
                    ->where('module_id', $modId)
                    ->where('sub_key', 'feedback_tickets')
                    ->where('deleted_at', null)
                    ->get()->getRowArray();

                if (! $subMenu) {
                    $this->db->table('pms_sub_menus')->insert([
                        'module_id'  => $modId,
                        'sub_key'    => 'feedback_tickets',
                        'name_id'    => 'Komplain & Usulan',
                        'name_en'    => 'Feedback & Tickets',
                        'icon'       => 'cil-comment-square',
                        'color'      => 'indigo',
                        'route'      => null,
                        'sort_order' => 6,
                        'is_active'  => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $subMenuId = (int) $this->db->insertID();
                } else {
                    $subMenuId = (int) $subMenu['id'];
                }

                $menuItem = $this->db->table('pms_menu_items')
                    ->where('sub_menu_id', $subMenuId)
                    ->where('item_key', 'submit_ticket')
                    ->where('deleted_at', null)
                    ->get()->getRowArray();

                if (! $menuItem) {
                    $this->db->table('pms_menu_items')->insert([
                        'sub_menu_id' => $subMenuId,
                        'item_key'    => 'submit_ticket',
                        'name_id'     => 'Tiket Komplain & Usulan',
                        'name_en'     => 'Complaint & Suggestion Tickets',
                        'icon'        => 'cil-paper-plane',
                        'route'       => 'info/tickets',
                        'sort_order'  => 1,
                        'is_active'   => 1,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                    $menuItemId = (int) $this->db->insertID();
                } else {
                    $menuItemId = (int) $menuItem['id'];
                }

                // Grant view & create access to every active role so all hotel staff can submit feedback tickets
                if ($menuItemId > 0 && $this->db->tableExists('pms_roles') && $this->db->tableExists('pms_permissions')) {
                    $roles = $this->db->table('pms_roles')->where('deleted_at', null)->get()->getResultArray();
                    foreach ($roles as $role) {
                        $roleId = (int) $role['id'];
                        $exists = $this->db->table('pms_permissions')
                            ->where('role_id', $roleId)
                            ->where('menu_item_id', $menuItemId)
                            ->countAllResults();
                        if ($exists === 0) {
                            $isAdminRole = ! empty($role['is_superadmin']) || in_array(strtolower((string) ($role['code'] ?? '')), ['superadmin', 'admin', 'gm'], true);
                            $this->db->table('pms_permissions')->insert([
                                'role_id'      => $roleId,
                                'module_id'    => null,
                                'sub_menu_id'  => null,
                                'menu_item_id' => $menuItemId,
                                'can_view'     => 1,
                                'can_create'   => 1,
                                'can_edit'     => $isAdminRole ? 1 : 0,
                                'can_delete'   => $isAdminRole ? 1 : 0,
                                'can_export'   => $isAdminRole ? 1 : 0,
                                'created_at'   => $now,
                                'updated_at'   => $now,
                            ]);
                        }
                    }
                }
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('pms_menu_items')) {
            $item = $this->db->table('pms_menu_items')->where('item_key', 'submit_ticket')->get()->getRowArray();
            if ($item && $this->db->tableExists('pms_permissions')) {
                $this->db->table('pms_permissions')->where('menu_item_id', (int) $item['id'])->delete();
            }
            $this->db->table('pms_menu_items')->where('item_key', 'submit_ticket')->delete();
        }
        if ($this->db->tableExists('pms_sub_menus')) {
            $this->db->table('pms_sub_menus')->where('sub_key', 'feedback_tickets')->delete();
        }
        $this->forge->dropTable('pms_info_ticket_comments', true);
        $this->forge->dropTable('pms_info_tickets', true);
    }
}
