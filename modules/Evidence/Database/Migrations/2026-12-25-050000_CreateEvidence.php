<?php

namespace Modules\Evidence\Database\Migrations;

use App\Database\CompanyTables;
use CodeIgniter\Database\Migration;

class CreateEvidence extends Migration
{
    use CompanyTables;

    public function up()
    {
        $this->companyTable('evidence_documents', [
            'name' => $this->text(190, false),
            'type' => $this->text(20, false),
            'number' => $this->text(100),
            'issuer' => $this->text(190),
            'supplier_id' => $this->id(true),
            'issued_at' => $this->date(),
            'expires_at' => $this->date(),
            'description' => $this->long(),
            'status' => $this->text(20, false),
            'file_uuid' => $this->text(36),
            'file_name' => $this->text(190),
            'reviewed_by' => $this->id(true),
            'reviewed_at' => $this->date('DATETIME'),
            // Last warning already sent: "soon" or "expired".
            'notice' => $this->text(10),
        ], [], ['supplier_id' => 'catalog_suppliers']);
        // The target is a product, material, supplier or batch. Without a field, it proves the whole record.
        $this->companyTable('evidence_links', [
            'document_id' => $this->id(),
            'target_type' => $this->text(20, false),
            'target_id' => $this->id(),
            'field' => $this->text(60),
        ], [], ['document_id' => 'evidence_documents']);
        $this->db->query('CREATE INDEX evidence_links_target ON ' . $this->db->prefixTable('evidence_links') . ' (client_id, target_type, target_id)');
    }

    public function down()
    {
        $this->forge->dropTable('evidence_links');
        $this->forge->dropTable('evidence_documents');
    }
}
