<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePermissions extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],

            'uuid' => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],

            'name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 150],

            'module' => ['type' => 'VARCHAR', 'constraint' => 100],
            'action' => ['type' => 'VARCHAR', 'constraint' => 50],

            'description' => ['type' => 'TEXT', 'null' => true],

            'is_system' => ['type' => 'TINYINT', 'default' => 1],

            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);

        $this->forge->addUniqueKey('uuid');
        $this->forge->addUniqueKey('slug');

        $this->forge->addUniqueKey(['module', 'action']);

        $this->forge->createTable('permissions');
    }

    public function down()
    {
        $this->forge->dropTable('permissions');
    }
}
