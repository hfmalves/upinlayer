<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLocaleToEmailTemplates extends Migration
{
    public function up()
    {
        $this->forge->addColumn('email_templates', [
            'locale' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'pt'],
        ]);

        // Keep an index on client_id available for the foreign key while replacing the old key.
        $this->forge->addUniqueKey(['client_id', 'slug', 'locale'], 'email_templates_client_slug_locale');
        $this->forge->processIndexes('email_templates');

        // Discover the original index name, including installations with a table prefix.
        foreach ($this->db->getIndexData('email_templates') as $index) {
            if ($index->type === 'UNIQUE' && $index->fields === ['client_id', 'slug']) {
                $this->forge->dropKey('email_templates', $index->name, false);
            }
        }
    }

    public function down()
    {
        if ($this->db->table('email_templates')->where('locale !=', 'pt')->countAllResults() > 0) {
            throw new \RuntimeException(
                'Remove or export translated email templates before rolling back the locale migration.',
            );
        }
        $this->forge->addUniqueKey(['client_id', 'slug']);
        $this->forge->processIndexes('email_templates');
        $this->forge->dropKey('email_templates', $this->db->DBPrefix . 'email_templates_client_slug_locale', false);
        $this->forge->dropColumn('email_templates', 'locale');
    }
}
