<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateClientBillingHistory extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'client_id' => ['type' => 'INT', 'unsigned' => true],
            'plan_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'plan_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'amount' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'currency' => ['type' => 'VARCHAR', 'constraint' => 3, 'default' => 'EUR'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'unpaid'],
            'billed_at' => ['type' => 'DATE'],
            'paid_at' => ['type' => 'DATETIME', 'null' => true],
            'invoice_file' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'receipt_file' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['client_id', 'billed_at']);
        $this->forge->addKey(['client_id', 'status']);
        $this->forge->addForeignKey('client_id', 'clients', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('plan_id', 'plans', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('client_billing_history');
    }

    public function down()
    {
        $this->forge->dropTable('client_billing_history');
    }
}
