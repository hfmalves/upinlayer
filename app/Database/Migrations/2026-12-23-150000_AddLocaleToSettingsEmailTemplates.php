<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddLocaleToSettingsEmailTemplates extends Migration
{
    public function up()
    {
        $this->forge->addColumn('settings_email_templates', [
            'locale' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'pt'],
        ]);
        $this->forge->addUniqueKey(['client_id', 'code', 'locale'], 'settings_email_templates_client_code_locale');
        $this->forge->processIndexes('settings_email_templates');
        // Discover the original index name, including installations with a table prefix.
        foreach ($this->db->getIndexData('settings_email_templates') as $index) {
            if ($index->type === 'UNIQUE' && $index->fields === ['client_id', 'code']) {
                $this->forge->dropKey('settings_email_templates', $index->name, false);
            }
        }
    }

    public function down()
    {
        if ($this->db->table('settings_email_templates')->where('locale !=', 'pt')->countAllResults() > 0) {
            throw new \RuntimeException(
                'Remove or export translated settings email templates before rolling back the locale migration.',
            );
        }
        $this->forge->addUniqueKey(['client_id', 'code']);
        $this->forge->processIndexes('settings_email_templates');
        $this->forge->dropKey(
            'settings_email_templates',
            $this->db->DBPrefix . 'settings_email_templates_client_code_locale',
            false,
        );
        $this->forge->dropColumn('settings_email_templates', 'locale');
    }
}
