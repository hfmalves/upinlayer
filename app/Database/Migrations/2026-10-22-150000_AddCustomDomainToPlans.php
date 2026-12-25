<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCustomDomainToPlans extends Migration
{
    public function up()
    {
        $this->forge->addColumn('plans', [
            'has_custom_domain' => ['type' => 'TINYINT', 'default' => 0],
        ]);
        $this->db
            ->table('plans')
            ->whereIn('slug', ['pro', 'business', 'enterprise'])
            ->update(['has_custom_domain' => 1]);
    }

    public function down()
    {
        $this->forge->dropColumn('plans', 'has_custom_domain');
    }
}
