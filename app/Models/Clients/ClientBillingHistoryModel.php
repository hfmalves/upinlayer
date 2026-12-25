<?php

namespace App\Models\Clients;

use App\Models\TenantModel;

class ClientBillingHistoryModel extends TenantModel
{
    protected $table = 'client_billing_history';
    protected $allowedFields = [
        'client_id',
        'plan_id',
        'plan_name',
        'amount',
        'currency',
        'status',
        'billed_at',
        'paid_at',
        'invoice_file',
        'receipt_file',
        'invoice_number',
        'receipt_number',
        'service_start',
        'service_end',
        'due_at',
        'overdue_notice_at',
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
    ];
    protected $useTimestamps = true;

    public function forClient(int $clientId): array
    {
        if ($clientId < 1) {
            return [];
        }

        return $this->forTenant($clientId)->orderBy('billed_at', 'DESC')->orderBy('id', 'DESC')->findAll();
    }

    public function owned(int $clientId, int $id): ?array
    {
        if ($clientId < 1) {
            return null;
        }

        return $this->forTenant($clientId)->find($id);
    }
}
