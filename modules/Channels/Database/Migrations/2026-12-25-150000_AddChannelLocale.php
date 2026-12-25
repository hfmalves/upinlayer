<?php

namespace Modules\Channels\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddChannelLocale extends Migration
{
    public function up()
    {
        // Empty: the main language of the company.
        $this->forge->addColumn('channels', ['locale' => ['type' => 'VARCHAR', 'constraint' => 5, 'null' => true]]);
    }

    public function down()
    {
        $this->forge->dropColumn('channels', 'locale');
    }
}
