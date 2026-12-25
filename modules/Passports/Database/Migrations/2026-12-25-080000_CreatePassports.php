<?php

namespace Modules\Passports\Database\Migrations;

use App\Database\CompanyTables;
use CodeIgniter\Database\Migration;

class CreatePassports extends Migration
{
    use CompanyTables;

    public function up()
    {
        $this->companyTable('passports', [
            'name' => $this->text(255, false),
            'product_id' => $this->id(),
            'batch_id' => $this->id(true),
            'item_id' => $this->id(true),
            'granularity' => $this->text(10, false),
            // Product, batch and piece together: null values would not count as repeated.
            'subject' => $this->text(40, false),
            'uid' => ['type' => 'CHAR', 'constraint' => 22, 'null' => false, 'collation' => 'utf8mb4_bin'],
            // Address in the QR code. It is kept because it may already be printed.
            'upi' => $this->text(255, false),
            'status' => $this->text(20, false),
            'current_version' => $this->id(true),
            'submitted_by' => $this->id(true),
            'note' => $this->text(500),
        ], [['subject'], ['uid']], ['product_id' => 'catalog_products', 'batch_id' => 'trace_batches', 'item_id' => 'trace_items']);
        $this->companyTable('passport_versions', [
            'passport_id' => $this->id(),
            'version' => $this->number(1),
            'schema_id' => $this->id(),
            'payload' => $this->long('LONGTEXT'),
            'checksum' => ['type' => 'CHAR', 'constraint' => 64, 'null' => false],
            'approved_by' => $this->id(true),
            'approved_at' => $this->date('DATETIME'),
            'published_by' => $this->id(true),
            'published_at' => $this->date('DATETIME'),
        ], [['passport_id', 'version']], ['passport_id' => 'passports', 'schema_id' => 'passport_schemas']);

        if ($this->db->DBDriver !== 'MySQLi') {
            return;
        }
        // The result is only a calculation, so it goes away with the product instead of keeping it.
        $table = $this->db->prefixTable('passport_scores');
        foreach ($this->db->getForeignKeyData('passport_scores') as $key) {
            if ($key->foreign_table_name === $this->db->prefixTable('catalog_products')) {
                $this->db->query("ALTER TABLE {$table} DROP FOREIGN KEY {$key->constraint_name}");
            }
        }
        $this->db->query("ALTER TABLE {$table} ADD CONSTRAINT passport_scores_product FOREIGN KEY (client_id, product_id) REFERENCES "
            . $this->db->prefixTable('catalog_products') . ' (client_id, id) ON DELETE CASCADE ON UPDATE CASCADE');
    }

    public function down()
    {
        $this->forge->dropTable('passport_versions');
        $this->forge->dropTable('passports');
    }
}
