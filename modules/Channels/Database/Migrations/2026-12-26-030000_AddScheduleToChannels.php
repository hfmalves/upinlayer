<?php

namespace Modules\Channels\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddScheduleToChannels extends Migration
{
    public function up()
    {
        $this->forge->addColumn('channels', [
            // hour, day or week; empty when someone imports by hand.
            'schedule' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            // In the time zone of the company.
            'schedule_hour' => ['type' => 'TINYINT', 'unsigned' => true, 'null' => true],
            'schedule_day' => ['type' => 'TINYINT', 'unsigned' => true, 'null' => true],
            'next_import_at' => ['type' => 'DATETIME', 'null' => true],
            // The team was already told that it is failing.
            'import_warned' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('channels', ['schedule', 'schedule_hour', 'schedule_day', 'next_import_at', 'import_warned']);
    }
}
