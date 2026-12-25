<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSettingsPermissionGroupRulesTable extends Migration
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
            'group_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'permission_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'allowed' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 0,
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
        $this->forge->addKey('group_id');
        $this->forge->addKey('permission_id');
        $this->forge->addUniqueKey(['group_id', 'permission_id'], 'uq_settings_permission_group_rules');
        $this->forge->addForeignKey(
            'client_id',
            'clients',
            'id',
            'CASCADE',
            'CASCADE',
            $this->db->DBDriver === 'SQLite3' ? '' : 'fk_settings_permission_group_rules_client',
        );
        $this->forge->addForeignKey(
            'group_id',
            'settings_permission_groups',
            'id',
            'CASCADE',
            'CASCADE',
            $this->db->DBDriver === 'SQLite3' ? '' : 'fk_settings_permission_group_rules_group',
        );
        $this->forge->addForeignKey(
            'permission_id',
            'settings_permissions',
            'id',
            'CASCADE',
            'CASCADE',
            $this->db->DBDriver === 'SQLite3' ? '' : 'fk_settings_permission_group_rules_permission',
        );
        $this->forge->createTable('settings_permission_group_rules', true);
    }

    public function down()
    {
        $this->forge->dropTable('settings_permission_group_rules', true);
    }
}
