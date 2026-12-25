<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Last notice about the end of the plan, so that each one is sent only once. */
class AddPlanNoticeToClients extends Migration
{
    public function up()
    {
        $this->forge->addColumn('clients', [
            'plan_notice' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true, 'after' => 'plan_end_date'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('clients', 'plan_notice');
    }
}
