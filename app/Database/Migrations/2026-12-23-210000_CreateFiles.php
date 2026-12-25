<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFiles extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'client_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'uuid' => ['type' => 'CHAR', 'constraint' => 36],
            'entity' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'entity_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'permission' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 190],
            'path' => ['type' => 'VARCHAR', 'constraint' => 190],
            'mime_type' => ['type' => 'VARCHAR', 'constraint' => 120],
            'size' => ['type' => 'BIGINT', 'unsigned' => true],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('uuid');
        $this->forge->addKey(['client_id', 'entity', 'entity_id']);
        $this->forge->createTable('files');
    }

    public function down()
    {
        $this->forge->dropTable('files');
    }
}
