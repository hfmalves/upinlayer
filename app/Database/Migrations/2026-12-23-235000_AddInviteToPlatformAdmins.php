<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** The link where a new administrator chooses the first password. Only its hash is kept. */
class AddInviteToPlatformAdmins extends Migration
{
    public function up()
    {
        $this->forge->addColumn('platform_admins', [
            'invite_token' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'invite_expires_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('platform_admins', ['invite_token', 'invite_expires_at']);
    }
}
