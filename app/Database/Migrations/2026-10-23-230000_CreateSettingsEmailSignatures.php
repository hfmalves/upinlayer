<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSettingsEmailSignatures extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'client_id' => ['type' => 'INT', 'unsigned' => true],
            'locale' => ['type' => 'VARCHAR', 'constraint' => 10],
            'signature_html' => ['type' => 'TEXT'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['client_id', 'locale']);
        $this->forge->addForeignKey('client_id', 'clients', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('settings_email_signatures');

        // Preserve existing signatures as Portuguese rather than trying to translate custom HTML.
        foreach (
            $this->db->table('settings_emails')->select('client_id,email_signature')->get()->getResultArray() as $settings
        ) {
            if (trim((string) $settings['email_signature']) === '') {
                continue;
            }
            $this->db->table('settings_email_signatures')->insert([
                'client_id' => $settings['client_id'],
                'locale' => 'pt',
                'signature_html' => $settings['email_signature'],
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('settings_email_signatures');
    }
}
