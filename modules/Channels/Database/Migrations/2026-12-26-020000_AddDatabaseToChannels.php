<?php

namespace Modules\Channels\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDatabaseToChannels extends Migration
{
    public function up()
    {
        $text = static fn (int $size): array => ['type' => 'VARCHAR', 'constraint' => $size, 'null' => true];
        $this->forge->addColumn('channels', [
            'erp' => $text(20),
            'db_host' => $text(190),
            'db_name' => $text(128),
            'db_view' => $text(260),
            'db_user' => $text(128),
            // Encrypted.
            'db_password' => ['type' => 'TEXT', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('channels', ['erp', 'db_host', 'db_name', 'db_view', 'db_user', 'db_password']);
    }
}
