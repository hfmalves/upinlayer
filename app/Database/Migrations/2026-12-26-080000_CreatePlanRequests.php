<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePlanRequests extends Migration
{
    public function up()
    {
        $key = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true];
        $date = ['type' => 'DATETIME', 'null' => true];
        $this->forge->addField([
            'id' => $key + ['auto_increment' => true],
            'client_id' => $key,
            // Names are kept too, so the history still reads well when a plan or a person changes.
            'from_plan' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'plan_id' => $key,
            'plan_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            // 1 while it waits and null afterwards: the unique key allows only one waiting request for each company.
            'waiting' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true],
            'user_id' => $key,
            'user_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'answer' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'decided_by' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'decided_at' => $date,
            'created_at' => $date,
            'updated_at' => $date,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['client_id', 'waiting']);
        $this->forge->addForeignKey('client_id', 'clients', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('plan_requests');
    }

    public function down()
    {
        $this->forge->dropTable('plan_requests');
    }
}
