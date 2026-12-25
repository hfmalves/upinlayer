<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAuditLogs extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'client_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'actor_type' => ['type' => 'VARCHAR', 'constraint' => 20],
            'actor_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'actor_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'action' => ['type' => 'VARCHAR', 'constraint' => 40],
            'entity' => ['type' => 'VARCHAR', 'constraint' => 80],
            'entity_id' => ['type' => 'BIGINT', 'unsigned' => true, 'null' => true],
            'label' => ['type' => 'VARCHAR', 'constraint' => 190, 'null' => true],
            'changes' => ['type' => 'TEXT', 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        // No foreign keys: the history remains after its user or company is removed.
        $this->forge->addKey('id', true);
        $this->forge->addKey(['client_id', 'created_at']);
        $this->forge->addKey('created_at');
        $this->forge->createTable('audit_logs');
    }

    public function down()
    {
        $this->forge->dropTable('audit_logs');
    }
}
