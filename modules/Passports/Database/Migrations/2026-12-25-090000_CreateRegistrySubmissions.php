<?php

namespace Modules\Passports\Database\Migrations;

use App\Database\CompanyTables;
use CodeIgniter\Database\Migration;

class CreateRegistrySubmissions extends Migration
{
    use CompanyTables;

    public function up()
    {
        $this->companyTable('registry_submissions', [
            'passport_id' => $this->id(),
            'version' => $this->number(1),
            'operation' => $this->text(10, false),
            'status' => $this->text(10, false),
            'registry' => $this->text(40, false),
            // The same request sent twice is only one for the registry.
            'idempotency_key' => ['type' => 'CHAR', 'constraint' => 64, 'null' => false],
            'checksum' => ['type' => 'CHAR', 'constraint' => 64, 'null' => false],
            'correlation_id' => $this->text(36, false),
            'reference' => $this->text(100),
            'receipt' => $this->long(),
            'error' => $this->text(500),
            'attempts' => $this->number(),
            'answered_at' => $this->date('DATETIME'),
        ], [['registry', 'idempotency_key']], ['passport_id' => 'passports']);
    }

    public function down()
    {
        $this->forge->dropTable('registry_submissions');
    }
}
