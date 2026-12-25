<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUsers extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],

            'uuid' => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],

            'client_id' => ['type' => 'INT', 'unsigned' => true],

            'name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'email' => ['type' => 'VARCHAR', 'constraint' => 150],
            'password' => ['type' => 'VARCHAR', 'constraint' => 255],

            // 🔐 AUTH / SECURITY
            'remember_token' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'reset_token' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'reset_token_expires' => ['type' => 'DATETIME', 'null' => true],

            // 🔐 2FA
            'two_factor_enabled' => ['type' => 'TINYINT', 'default' => 0],
            'two_factor_secret' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'two_factor_recovery_codes' => ['type' => 'TEXT', 'null' => true],

            // 📱 INFO
            'phone' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'avatar' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],

            // 📊 TRACKING
            'email_verified_at' => ['type' => 'DATETIME', 'null' => true],
            'last_login_at' => ['type' => 'DATETIME', 'null' => true],
            'last_login_ip' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],

            // 🔒 BLOQUEIOS
            'login_attempts' => ['type' => 'INT', 'default' => 0],
            'blocked_until' => ['type' => 'DATETIME', 'null' => true],

            // STATUS
            'status' => ['type' => 'TINYINT', 'default' => 1], // 1 ativo, 0 inativo

            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('uuid');
        $this->forge->addUniqueKey('email');

        $this->forge->addForeignKey('client_id', 'clients', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('users');
    }

    public function down()
    {
        $this->forge->dropTable('users');
    }
}
