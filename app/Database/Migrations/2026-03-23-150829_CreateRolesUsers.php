<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRolesUsers extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'user_id' => ['type' => 'INT', 'unsigned' => true],
            'role_id' => ['type' => 'INT', 'unsigned' => true],

            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey(['user_id', 'role_id'], true);

        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('role_id', 'roles', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('roles_users');
    }

    public function down()
    {
        $this->forge->dropTable('roles_users');
    }
}
