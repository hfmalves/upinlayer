<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Accounts that manage the platform itself. They never belong to a company. */
class CreatePlatformAdmins extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'email' => ['type' => 'VARCHAR', 'constraint' => 150],
            'password' => ['type' => 'VARCHAR', 'constraint' => 255],
            'status' => ['type' => 'TINYINT', 'default' => 1],
            'login_attempts' => ['type' => 'INT', 'default' => 0],
            'blocked_until' => ['type' => 'DATETIME', 'null' => true],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
            'last_login_ip' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->createTable('platform_admins');
    }

    public function down()
    {
        $this->forge->dropTable('platform_admins');
    }
}
