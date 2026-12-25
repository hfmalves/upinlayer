<?php

namespace Modules\Catalog\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPrices extends Migration
{
    private const PRICE = ['type' => 'DECIMAL', 'constraint' => '14,4', 'null' => true];

    public function up()
    {
        $this->forge->addColumn('catalog_products', [
            'cost_price' => self::PRICE,
            'price' => self::PRICE,
            'currency' => ['type' => 'CHAR', 'constraint' => 3, 'default' => 'EUR'],
        ]);
        // Empty: the variant has the prices of the product.
        $this->forge->addColumn('catalog_variants', ['cost_price' => self::PRICE, 'price' => self::PRICE]);
    }

    public function down()
    {
        $this->forge->dropColumn('catalog_products', ['cost_price', 'price', 'currency']);
        $this->forge->dropColumn('catalog_variants', ['cost_price', 'price']);
    }
}
