<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRolesPermissions extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'role_id' => ['type' => 'INT', 'unsigned' => true],
            'permission_id' => ['type' => 'INT', 'unsigned' => true],
        ]);

        // 🔑 PK composta (evita duplicados)
        $this->forge->addKey(['role_id', 'permission_id'], true);

        // 🔗 FKs
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('permission_id', 'permissions', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('roles_permissions');
    }

    public function down()
    {
        $this->forge->dropTable('roles_permissions');
    }
}
