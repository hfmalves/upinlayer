<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRoles extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],

            'uuid' => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],

            'client_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true], // multi-tenant

            'name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 100],

            'description' => ['type' => 'TEXT', 'null' => true],

            'is_system' => ['type' => 'TINYINT', 'default' => 0], // role global
            'is_default' => ['type' => 'TINYINT', 'default' => 0], // default ao criar user

            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('uuid');
        $this->forge->addUniqueKey(['client_id', 'slug']);

        // 🔗 FK client (multi-tenant)
        $this->forge->addForeignKey('client_id', 'clients', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('roles');
    }

    public function down()
    {
        $this->forge->dropTable('roles');
    }
}
