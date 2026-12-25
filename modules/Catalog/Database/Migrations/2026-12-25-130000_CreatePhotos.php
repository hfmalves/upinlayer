<?php

namespace Modules\Catalog\Database\Migrations;

use App\Database\CompanyTables;
use CodeIgniter\Database\Migration;

class CreatePhotos extends Migration
{
    use CompanyTables;

    public function up()
    {
        // The first one by position is the main photo.
        $this->companyTable('catalog_photos', [
            'product_id' => $this->id(),
            'file_id' => $this->id(),
            'file_uuid' => $this->text(36, false),
            'position' => $this->number(),
        ], [['file_uuid']], ['product_id' => 'catalog_products']);
    }

    public function down()
    {
        $this->forge->dropTable('catalog_photos');
    }
}
