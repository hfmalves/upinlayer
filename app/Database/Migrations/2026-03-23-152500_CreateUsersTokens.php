<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUsersTokens extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],

            'user_id' => ['type' => 'INT', 'unsigned' => true],

            'token' => ['type' => 'VARCHAR', 'constraint' => 255],
            'type' => ['type' => 'VARCHAR', 'constraint' => 50], // access, refresh, reset, verify

            'name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true], // ex: mobile, api

            'abilities' => ['type' => 'TEXT', 'null' => true], // json permissions

            'last_used_at' => ['type' => 'DATETIME', 'null' => true],
            'expires_at' => ['type' => 'DATETIME', 'null' => true],

            'revoked' => ['type' => 'TINYINT', 'default' => 0],

            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'user_agent' => ['type' => 'TEXT', 'null' => true],

            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('token');

        // 🔗 FK user
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('users_tokens');
    }

    public function down()
    {
        $this->forge->dropTable('users_tokens');
    }
}
