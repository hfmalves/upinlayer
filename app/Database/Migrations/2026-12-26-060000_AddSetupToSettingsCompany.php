<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSetupToSettingsCompany extends Migration
{
    public function up()
    {
        // JSON: whether the first steps are hidden, and the ones that this company does not need.
        $this->forge->addColumn('settings_company', ['setup' => ['type' => 'TEXT', 'null' => true]]);
    }

    public function down()
    {
        $this->forge->dropColumn('settings_company', 'setup');
    }
}
