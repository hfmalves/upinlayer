<?php

namespace Modules\Passports\Database\Migrations;

use App\Database\CompanyTables;
use CodeIgniter\Database\Migration;

class CreateSchemas extends Migration
{
    use CompanyTables;

    public function up()
    {
        $this->companyTable('passport_schemas', [
            'name' => $this->text(150, false),
            'version' => $this->number(1),
            'category_id' => $this->id(true),
            'legal_source' => $this->text(500),
            'valid_from' => $this->date(),
            'status' => $this->text(20, false),
            'description' => $this->long(),
        ], [['name', 'version']], ['category_id' => 'catalog_categories']);
        $this->companyTable('passport_schema_fields', [
            'schema_id' => $this->id(),
            'field' => $this->text(60, false),
            'level' => $this->text(20, false),
            'needs_evidence' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'access' => $this->text(20, false),
            'position' => $this->number(),
        ], [['schema_id', 'field']], ['schema_id' => 'passport_schemas']);
        // Last result of each product, to sort and count without checking all of them in every page.
        $this->companyTable('passport_scores', [
            'product_id' => $this->id(),
            'schema_id' => $this->id(true),
            'score' => $this->number(),
            'blocking' => $this->number(),
            'warnings' => $this->number(),
        ], [['product_id']], ['product_id' => 'catalog_products']);
    }

    public function down()
    {
        foreach (['scores', 'schema_fields', 'schemas'] as $table) {
            $this->forge->dropTable('passport_' . $table);
        }
    }
}
