<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Code of the economic activity of the company (CAE in Portugal). */
class AddActivityCodeToClients extends Migration
{
    public function up()
    {
        $this->forge->addColumn('clients', [
            'activity_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'vat_number'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('clients', 'activity_code');
    }
}
