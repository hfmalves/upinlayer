<?php

namespace Modules\Traceability\Database\Migrations;

use App\Database\CompanyTables;
use CodeIgniter\Database\Migration;

class CreateTraceability extends Migration
{
    use CompanyTables;

    public function up()
    {
        $this->companyTable('trace_materials', [
            'code' => $this->text(80, false),
            'name' => $this->text(150, false),
            'type' => $this->text(20, false),
            'supplier_id' => $this->id(true),
            'country_code' => $this->text(2),
            'recycled_percent' => $this->decimal('5,2'),
            'description' => $this->long(),
            'status' => $this->text(20, false),
        ], [['code']], ['supplier_id' => 'catalog_suppliers']);
        $this->companyTable('trace_components', [
            'product_id' => $this->id(),
            'material_id' => $this->id(),
            'part' => $this->text(100, false),
            'percentage' => $this->decimal('5,2'),
        ], [['product_id', 'part', 'material_id']], ['product_id' => 'catalog_products', 'material_id' => 'trace_materials']);
        $this->companyTable('trace_batches', [
            'code' => $this->text(100, false),
            'product_id' => $this->id(),
            'facility_id' => $this->id(true),
            'produced_at' => $this->date(),
            'quantity' => $this->decimal('14,3'),
            'status' => $this->text(20, false),
            'description' => $this->long(),
        ], [['code']], ['product_id' => 'catalog_products', 'facility_id' => 'catalog_facilities']);
        $this->companyTable('trace_batch_materials', [
            'batch_id' => $this->id(),
            'material_id' => $this->id(),
            'supplier_batch' => $this->text(100, false),
            'quantity' => $this->decimal('14,3'),
        ], [['batch_id', 'material_id', 'supplier_batch']], ['batch_id' => 'trace_batches', 'material_id' => 'trace_materials']);
        $this->companyTable('trace_items', [
            'batch_id' => $this->id(),
            'variant_id' => $this->id(true),
            'serial' => $this->text(100, false),
            'rfid' => $this->text(124),
            'status' => $this->text(20, false),
        ], [['serial'], ['rfid']], ['batch_id' => 'trace_batches', 'variant_id' => 'catalog_variants']);
    }

    public function down()
    {
        foreach (['items', 'batch_materials', 'batches', 'components', 'materials'] as $table) {
            $this->forge->dropTable('trace_' . $table);
        }
    }
}
