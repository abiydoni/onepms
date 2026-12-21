<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateChatApplicationTables extends Migration
{
    public function up()
    {
        $now = date('Y-m-d H:i:s');

        // 0. Add last_seen_at to pms_users for Telegram-style online / last seen indicator
        if ($this->db->tableExists('pms_users') && ! $this->db->fieldExists('last_seen_at', 'pms_users')) {
            $this->forge->addColumn('pms_users', [
                'last_seen_at' => [
                    'type'  => 'DATETIME',
                    'null'  => true,
                    'after' => 'last_login',
                ],
            ]);
        }

        // 1. Conversations (Direct 1-on-1 & Group Chats)
        if (! $this->db->tableExists('pms_chat_conversations')) {
            $this->forge->addField([
                'id'              => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'type'            => ['type' => 'VARCHAR', 'constraint' => 15, 'default' => 'DIRECT'],
                'title'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'direct_key'      => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
                'avatar_color'    => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => '#3390ec'],
                'created_by'      => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'last_message_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'last_message_at' => ['type' => 'DATETIME', 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('direct_key');
            $this->forge->addKey('last_message_at');
            $this->forge->createTable('pms_chat_conversations', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
        }

        // 2. Participants
        if (! $this->db->tableExists('pms_chat_participants')) {
            $this->forge->addField([
                'id'                   => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'conversation_id'      => ['type' => 'BIGINT', 'unsigned' => true],
                'user_id'              => ['type' => 'BIGINT', 'unsigned' => true],
                'role'                 => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'MEMBER'],
                'last_read_message_id' => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
                'is_muted'             => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'joined_at'            => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['conversation_id', 'user_id']);
            $this->forge->addKey('user_id');
            $this->forge->createTable('pms_chat_participants', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
        }

        // 3. Messages (Text, Emoji, Images, Documents, Reply)
        if (! $this->db->tableExists('pms_chat_messages')) {
            $this->forge->addField([
                'id'              => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'conversation_id' => ['type' => 'BIGINT', 'unsigned' => true],
                'sender_id'       => ['type' => 'BIGINT', 'unsigned' => true],
                'reply_to_id'     => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
                'message_type'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'TEXT'],
                'body'            => ['type' => 'TEXT', 'null' => true],
                'attachment_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'attachment_name' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
                'attachment_mime' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'attachment_size' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
                'is_edited'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'edited_at'       => ['type' => 'DATETIME', 'null' => true],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['conversation_id', 'id']);
            $this->forge->addKey('sender_id');
            $this->forge->createTable('pms_chat_messages', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
        }

        // 4. Emoji Reactions
        if (! $this->db->tableExists('pms_chat_reactions')) {
            $this->forge->addField([
                'id'         => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
                'message_id' => ['type' => 'BIGINT', 'unsigned' => true],
                'user_id'    => ['type' => 'BIGINT', 'unsigned' => true],
                'emoji'      => ['type' => 'VARCHAR', 'constraint' => 32],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('message_id');
            $this->forge->addUniqueKey(['message_id', 'user_id', 'emoji']);
            $this->forge->createTable('pms_chat_reactions', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
        }

        // 5. Register Sub-Menu under Module 'info' + Permissions for all roles
        if ($this->db->tableExists('pms_modules') && $this->db->tableExists('pms_sub_menus') && $this->db->tableExists('pms_menu_items')) {
            $infoMod = $this->db->table('pms_modules')->where('module_key', 'info')->where('deleted_at', null)->get()->getRowArray();
            if ($infoMod) {
                $modId = (int) $infoMod['id'];

                $subMenu = $this->db->table('pms_sub_menus')
                    ->where('module_id', $modId)
                    ->where('sub_key', 'internal_chat')
                    ->where('deleted_at', null)
                    ->get()->getRowArray();

                if (! $subMenu) {
                    $this->db->table('pms_sub_menus')->insert([
                        'module_id'  => $modId,
                        'sub_key'    => 'internal_chat',
                        'name_id'    => 'Chat Tim',
                        'name_en'    => 'Team Chat',
                        'icon'       => 'cil-paper-plane',
                        'color'      => 'sky',
                        'route'      => null,
                        'sort_order' => 7,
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
                    ->where('item_key', 'chat_app')
                    ->where('deleted_at', null)
                    ->get()->getRowArray();

                if (! $menuItem) {
                    $this->db->table('pms_menu_items')->insert([
                        'sub_menu_id' => $subMenuId,
                        'item_key'    => 'chat_app',
                        'name_id'     => 'Pesan & Chat (Telegram)',
                        'name_en'     => 'Messages & Chat',
                        'icon'        => 'cil-send',
                        'route'       => 'chat',
                        'sort_order'  => 1,
                        'is_active'   => 1,
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ]);
                    $menuItemId = (int) $this->db->insertID();
                } else {
                    $menuItemId = (int) $menuItem['id'];
                }

                if ($menuItemId > 0 && $this->db->tableExists('pms_roles') && $this->db->tableExists('pms_permissions')) {
                    $roles = $this->db->table('pms_roles')->where('deleted_at', null)->get()->getResultArray();
                    foreach ($roles as $role) {
                        $roleId = (int) $role['id'];
                        $exists = $this->db->table('pms_permissions')
                            ->where('role_id', $roleId)
                            ->where('menu_item_id', $menuItemId)
                            ->countAllResults();
                        if ($exists === 0) {
                            $this->db->table('pms_permissions')->insert([
                                'role_id'      => $roleId,
                                'module_id'    => null,
                                'sub_menu_id'  => null,
                                'menu_item_id' => $menuItemId,
                                'can_view'     => 1,
                                'can_create'   => 1,
                                'can_edit'     => 1,
                                'can_delete'   => 1,
                                'can_export'   => 0,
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
            $item = $this->db->table('pms_menu_items')->where('item_key', 'chat_app')->get()->getRowArray();
            if ($item && $this->db->tableExists('pms_permissions')) {
                $this->db->table('pms_permissions')->where('menu_item_id', (int) $item['id'])->delete();
            }
            $this->db->table('pms_menu_items')->where('item_key', 'chat_app')->delete();
        }
        if ($this->db->tableExists('pms_sub_menus')) {
            $this->db->table('pms_sub_menus')->where('sub_key', 'internal_chat')->delete();
        }
        $this->forge->dropTable('pms_chat_reactions', true);
        $this->forge->dropTable('pms_chat_messages', true);
        $this->forge->dropTable('pms_chat_participants', true);
        $this->forge->dropTable('pms_chat_conversations', true);
    }
}
