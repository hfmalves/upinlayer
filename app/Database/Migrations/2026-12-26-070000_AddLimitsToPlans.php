<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLimitsToPlans extends Migration
{
    public function up()
    {
        // JSON: limit of the records of each module (see App\Modules\Module::limits). Without a number there is no limit.
        $this->forge->addColumn('plans', ['limits' => ['type' => 'TEXT', 'null' => true]]);
    }

    public function down()
    {
        $this->forge->dropColumn('plans', 'limits');
    }
}
