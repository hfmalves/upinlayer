<?php

namespace App\Jobs;

use App\Services\Billing\BillingNotifier;

/** Announces the invoices that went past their due date. */
class NotifyInvoices implements Job
{
    public function handle(array $payload): void
    {
        (new BillingNotifier())->overdue();
    }
}
