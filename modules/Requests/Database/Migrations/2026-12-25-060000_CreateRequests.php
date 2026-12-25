<?php

namespace Modules\Requests\Database\Migrations;

use App\Database\CompanyTables;
use CodeIgniter\Database\Migration;

class CreateRequests extends Migration
{
    use CompanyTables;

    public function up()
    {
        $this->companyTable('supplier_requests', [
            'title' => $this->text(150, false),
            'supplier_id' => $this->id(),
            'email' => $this->text(254, false),
            'locale' => $this->text(5, false),
            'message' => $this->long(),
            'due_date' => $this->date(),
            'status' => $this->text(20, false),
            // Part of the address of the supplier. Sending again to another email changes it, and the old link closes.
            'public_id' => $this->text(32, false),
            'sent_at' => $this->date('DATETIME'),
            'submitted_at' => $this->date('DATETIME'),
            'reminded_at' => $this->date('DATETIME'),
        ], [['public_id']], ['supplier_id' => 'catalog_suppliers']);
        $this->companyTable('supplier_request_items', [
            'request_id' => $this->id(),
            'question' => $this->text(255, false),
            'product_id' => $this->id(true),
            'field' => $this->text(60),
            'needs_document' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'answer' => $this->long(),
            'file_uuid' => $this->text(36),
            'file_name' => $this->text(190),
            'expires_at' => $this->date(),
            'status' => $this->text(20, false),
            'note' => $this->text(500),
        ], [], ['request_id' => 'supplier_requests', 'product_id' => 'catalog_products']);
    }

    public function down()
    {
        $this->forge->dropTable('supplier_request_items');
        $this->forge->dropTable('supplier_requests');
    }
}
