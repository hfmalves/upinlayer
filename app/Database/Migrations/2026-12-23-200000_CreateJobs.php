<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateJobs extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'client_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'job' => ['type' => 'VARCHAR', 'constraint' => 190],
            'payload' => ['type' => 'MEDIUMTEXT', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20],
            'attempts' => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'available_at' => ['type' => 'DATETIME'],
            'reserved_at' => ['type' => 'DATETIME', 'null' => true],
            'last_error' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'available_at']);
        $this->forge->addKey('client_id');
        $this->forge->createTable('jobs');

        // Last time the worker and each daily job ran.
        $this->forge->addField([
            'name' => ['type' => 'VARCHAR', 'constraint' => 190],
            'last_run_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('name', true);
        $this->forge->createTable('task_runs');
    }

    public function down()
    {
        $this->forge->dropTable('task_runs');
        $this->forge->dropTable('jobs');
    }
}
