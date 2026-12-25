<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSettingsUserGroupsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'client_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'user_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'group_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('client_id');
        $this->forge->addKey('user_id');
        $this->forge->addKey('group_id');
        $this->forge->addUniqueKey(['client_id', 'user_id'], 'uq_settings_user_groups_user');
        $this->forge->addForeignKey(
            'client_id',
            'clients',
            'id',
            'CASCADE',
            'CASCADE',
            $this->db->DBDriver === 'SQLite3' ? '' : 'fk_settings_user_groups_client',
        );
        $this->forge->addForeignKey(
            'user_id',
            'users',
            'id',
            'CASCADE',
            'CASCADE',
            $this->db->DBDriver === 'SQLite3' ? '' : 'fk_settings_user_groups_user',
        );
        $this->forge->addForeignKey(
            'group_id',
            'settings_permission_groups',
            'id',
            'CASCADE',
            'CASCADE',
            $this->db->DBDriver === 'SQLite3' ? '' : 'fk_settings_user_groups_group',
        );
        $this->forge->createTable('settings_user_groups', true);
    }

    public function down()
    {
        $this->forge->dropTable('settings_user_groups', true);
    }
}
