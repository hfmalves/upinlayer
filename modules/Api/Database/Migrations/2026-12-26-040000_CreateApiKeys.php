<?php

namespace Modules\Api\Database\Migrations;

use App\Database\CompanyTables;
use CodeIgniter\Database\Migration;

class CreateApiKeys extends Migration
{
    use CompanyTables;

    public function up()
    {
        // The hash is enough to find the company of a key.
        $this->forge->addKey('hash', false, true);
        $this->companyTable('api_keys', [
            'name' => $this->text(150, false),
            'access' => $this->text(10, false),
            'costs' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            // With a channel, its fields, names and prices are used.
            'channel_id' => $this->id(true),
            'status' => $this->text(20, false),
            'expires_at' => $this->date(),
            'prefix' => $this->text(20, false),
            'hash' => ['type' => 'CHAR', 'constraint' => 64],
            'last_used_at' => $this->date('DATETIME'),
        ], [['name']], ['channel_id' => 'channels']);
    }

    public function down()
    {
        $this->forge->dropTable('api_keys');
    }
}
