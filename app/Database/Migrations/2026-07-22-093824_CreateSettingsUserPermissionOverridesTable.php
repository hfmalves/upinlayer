<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSettingsUserPermissionOverridesTable extends Migration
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
        $this->forge->addKey('user_id');
        $this->forge->addKey('permission_id');
        $this->forge->addUniqueKey(['client_id', 'user_id', 'permission_id'], 'uq_settings_user_permission_overrides');
        $this->forge->addForeignKey(
            'client_id',
            'clients',
            'id',
            'CASCADE',
            'CASCADE',
            $this->db->DBDriver === 'SQLite3' ? '' : 'fk_settings_user_permission_overrides_client',
        );
        $this->forge->addForeignKey(
            'user_id',
            'users',
            'id',
            'CASCADE',
            'CASCADE',
            $this->db->DBDriver === 'SQLite3' ? '' : 'fk_settings_user_permission_overrides_user',
        );
        $this->forge->addForeignKey(
            'permission_id',
            'settings_permissions',
            'id',
            'CASCADE',
            'CASCADE',
            $this->db->DBDriver === 'SQLite3' ? '' : 'fk_settings_user_permission_overrides_permission',
        );
        $this->forge->createTable('settings_user_permission_overrides', true);
    }

    public function down()
    {
        $this->forge->dropTable('settings_user_permission_overrides', true);
    }
}
