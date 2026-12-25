<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLegalDocuments extends Migration
{
    public function up()
    {
        $key = ['type' => 'INT', 'constraint' => 11, 'unsigned' => true];
        $date = ['type' => 'DATETIME', 'null' => true];
        // One row for each language. A version is a draft until it has a date of publication.
        $this->forge->addField([
            'id' => $key + ['auto_increment' => true],
            'type' => ['type' => 'VARCHAR', 'constraint' => 20],
            'version' => $key,
            'locale' => ['type' => 'VARCHAR', 'constraint' => 5],
            'title' => ['type' => 'VARCHAR', 'constraint' => 190],
            'body' => ['type' => 'MEDIUMTEXT'],
            'published_at' => $date,
            'created_at' => $date,
            'updated_at' => $date,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['type', 'version', 'locale']);
        $this->forge->createTable('legal_documents');

        // Proof of what each company accepted, with the text as it was.
        $this->forge->addField([
            'id' => $key + ['auto_increment' => true],
            'client_id' => $key,
            'type' => ['type' => 'VARCHAR', 'constraint' => 20],
            'version' => $key,
            'locale' => ['type' => 'VARCHAR', 'constraint' => 5],
            'checksum' => ['type' => 'CHAR', 'constraint' => 64],
            'user_id' => $key,
            'user_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at' => $date,
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['client_id', 'type', 'version']);
        $this->forge->createTable('legal_acceptances');
    }

    public function down()
    {
        $this->forge->dropTable('legal_acceptances');
        $this->forge->dropTable('legal_documents');
    }
}
