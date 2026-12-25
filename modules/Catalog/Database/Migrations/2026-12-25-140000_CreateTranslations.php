<?php

namespace Modules\Catalog\Database\Migrations;

use App\Database\CompanyTables;
use CodeIgniter\Database\Migration;

class CreateTranslations extends Migration
{
    use CompanyTables;

    public function up()
    {
        $this->companyTable('catalog_languages', [
            'locale' => $this->text(5, false),
            'is_main' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ], [['locale']]);
        // The text in the main language stays in the record itself.
        $this->companyTable('catalog_translations', [
            'owner_type' => $this->text(20, false),
            'owner_id' => $this->id(),
            'field' => $this->text(40, false),
            'locale' => $this->text(5, false),
            'value' => $this->long(),
        ], [['owner_type', 'owner_id', 'field', 'locale']]);
    }

    public function down()
    {
        $this->forge->dropTable('catalog_translations');
        $this->forge->dropTable('catalog_languages');
    }
}
