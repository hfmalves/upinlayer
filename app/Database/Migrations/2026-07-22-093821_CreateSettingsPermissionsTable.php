<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSettingsPermissionsTable extends Migration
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
            'module' => [
                'type' => 'VARCHAR',
                'constraint' => 80,
            ],
            'area' => [
                'type' => 'VARCHAR',
                'constraint' => 80,
                'null' => true,
            ],
            'action' => [
                'type' => 'VARCHAR',
                'constraint' => 30,
            ],
            'permission_key' => [
                'type' => 'VARCHAR',
                'constraint' => 190,
            ],
            'name' => [
                'type' => 'VARCHAR',
                'constraint' => 150,
            ],
            'description' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'is_active' => [
                'type' => 'TINYINT',
                'constraint' => 1,
                'default' => 1,
            ],
            'sort_order' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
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
        $this->forge->addUniqueKey('permission_key', 'uq_settings_permissions_key');
        $this->forge->addKey(['module', 'area', 'action']);
        $this->forge->createTable('settings_permissions', true);
    }

    public function down()
    {
        $this->forge->dropTable('settings_permissions', true);
    }
}
