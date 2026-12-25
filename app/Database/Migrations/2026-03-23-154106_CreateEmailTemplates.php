<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEmailTemplates extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],

            'uuid' => ['type' => 'VARCHAR', 'constraint' => 36, 'null' => true],

            // 🔹 NULL = SYSTEM TEMPLATE
            'client_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],

            'name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'slug' => ['type' => 'VARCHAR', 'constraint' => 150],

            'subject' => ['type' => 'VARCHAR', 'constraint' => 255],
            'body_html' => ['type' => 'LONGTEXT'],

            'variables' => ['type' => 'TEXT', 'null' => true],

            'is_system' => ['type' => 'TINYINT', 'default' => 1],
            'is_active' => ['type' => 'TINYINT', 'default' => 1],

            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('uuid');

        $this->forge->addUniqueKey(['client_id', 'slug']);

        $this->forge->addForeignKey('client_id', 'clients', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('email_templates');
    }

    public function down()
    {
        $this->forge->dropTable('email_templates');
    }
}
