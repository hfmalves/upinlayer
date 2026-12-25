<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** When the company was told that an invoice is past its due date, so that it is told only once. */
class AddOverdueNoticeToInvoices extends Migration
{
    public function up()
    {
        $this->forge->addColumn('client_billing_history', [
            'overdue_notice_at' => ['type' => 'DATETIME', 'null' => true, 'after' => 'due_at'],
        ]);
        // Invoices that were already late when this started do not send emails all at once.
        $this->db
            ->table('client_billing_history')
            ->where('due_at <', date('Y-m-d'))
            ->update(['overdue_notice_at' => date('Y-m-d H:i:s')]);
    }

    public function down()
    {
        $this->forge->dropColumn('client_billing_history', 'overdue_notice_at');
    }
}
