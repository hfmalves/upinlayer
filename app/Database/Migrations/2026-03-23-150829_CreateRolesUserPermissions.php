<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRolesUserPermissions extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'user_id' => ['type' => 'INT', 'unsigned' => true],
            'permission_id' => ['type' => 'INT', 'unsigned' => true],

            // 1 = allow, 0 = deny (override role)
            'allowed' => ['type' => 'TINYINT', 'default' => 1],

            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey(['user_id', 'permission_id'], true);

        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('permission_id', 'permissions', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('roles_user_permissions');
    }

    public function down()
    {
        $this->forge->dropTable('roles_user_permissions');
    }
}
