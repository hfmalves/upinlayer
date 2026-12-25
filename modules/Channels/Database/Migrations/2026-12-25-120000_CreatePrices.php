<?php

namespace Modules\Channels\Database\Migrations;

use App\Database\CompanyTables;
use CodeIgniter\Database\Migration;

class CreatePrices extends Migration
{
    use CompanyTables;

    public function up()
    {
        // Without a variant, the price is for all of them.
        $this->companyTable('channel_prices', [
            'channel_id' => $this->id(),
            'product_id' => $this->id(),
            'variant_id' => $this->id(true),
            'price' => ['type' => 'DECIMAL', 'constraint' => '14,4', 'null' => false],
        ], [['channel_id', 'product_id', 'variant_id']], [
            'channel_id' => 'channels',
            'product_id' => 'catalog_products',
            'variant_id' => 'catalog_variants',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('channel_prices');
    }
}
