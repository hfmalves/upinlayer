<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePlanModules extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'plan_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'module_key' => ['type' => 'VARCHAR', 'constraint' => 60],
        ]);
        $this->forge->addKey(['plan_id', 'module_key'], true);
        $this->forge->addForeignKey('plan_id', 'plans', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('plan_modules');
    }

    public function down()
    {
        $this->forge->dropTable('plan_modules');
    }
}
