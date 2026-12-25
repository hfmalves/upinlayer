<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBillingPaymentDetails extends Migration
{
    public function up()
    {
        $fields = [];
        foreach (
            [
                'invoice_number' => 100,
                'receipt_number' => 100,
                'customer_name' => 150,
                'customer_tax_number' => 30,
                'payment_method' => 40,
                'payment_entity' => 30,
                'payment_reference' => 100,
                'payment_iban' => 34,
            ] as $name => $length
        ) {
            $fields[$name] = ['type' => 'VARCHAR', 'constraint' => $length, 'null' => true];
        }
        foreach (['service_start', 'service_end', 'due_at'] as $name) {
            $fields[$name] = ['type' => 'DATE', 'null' => true];
        }
        foreach (['subtotal', 'tax_amount'] as $name) {
            $fields[$name] = ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true];
        }
        $fields['tax_rate'] = ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true];
        $fields['customer_address'] = ['type' => 'TEXT', 'null' => true];
        $this->forge->addColumn('client_billing_history', $fields);
    }

    public function down()
    {
        $this->forge->dropColumn('client_billing_history', [
            'invoice_number',
            'receipt_number',
            'service_start',
            'service_end',
            'due_at',
            'subtotal',
            'tax_rate',
            'tax_amount',
            'customer_name',
            'customer_tax_number',
            'customer_address',
            'payment_method',
            'payment_entity',
            'payment_reference',
            'payment_iban',
        ]);
    }
}
