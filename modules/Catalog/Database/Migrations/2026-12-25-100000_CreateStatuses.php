<?php

namespace Modules\Catalog\Database\Migrations;

use App\Database\CompanyTables;
use CodeIgniter\Database\Migration;

/** Steps of a product, named by each company. The column "status" of the product keeps what the step means. */
class CreateStatuses extends Migration
{
    use CompanyTables;

    public function up()
    {
        $this->companyTable('catalog_statuses', [
            'name' => $this->text(100, false),
            'stage' => $this->text(20, false),
            'color' => $this->text(20, false),
            'position' => $this->number(),
        ], [['name']]);
        $this->forge->addColumn('catalog_products', ['status_id' => $this->id(true) + ['after' => 'status']]);
        if ($this->db->DBDriver !== 'MySQLi') {
            // SQLite, of the tests, cannot add a relation to a table that exists.
            return;
        }
        $this->db->query('ALTER TABLE ' . $this->db->prefixTable('catalog_products')
            . ' ADD CONSTRAINT catalog_products_status FOREIGN KEY (client_id, status_id) REFERENCES '
            . $this->db->prefixTable('catalog_statuses') . ' (client_id, id) ON UPDATE CASCADE');
    }

    public function down()
    {
        if ($this->db->DBDriver === 'MySQLi') {
            $this->db->query('ALTER TABLE ' . $this->db->prefixTable('catalog_products') . ' DROP FOREIGN KEY catalog_products_status');
        }
        $this->forge->dropColumn('catalog_products', 'status_id');
        $this->forge->dropTable('catalog_statuses');
    }
}
