<?php

namespace App\Services\Billing;

use App\Models\Clients\ClientBillingHistoryModel;
use App\Models\Clients\ClientsModel;
use App\Services\Platform\OwnerNotices;

/** Tells the owners about a new invoice, and once more if it goes past its due date without being paid. */
class BillingNotifier
{
    public function __construct(private readonly OwnerNotices $notices = new OwnerNotices())
    {
    }

    /** @return bool False when nobody could be told. */
    public function registered(int $clientId, int $id): bool
    {
        $company = model(ClientsModel::class)->where('deleted_at', null)->find($clientId);
        $invoice = model(ClientBillingHistoryModel::class)->owned($clientId, $id);
        if (!$company || !$company['status'] || !$invoice) {
            return false;
        }
        $locale = $this->notices->locale($company);
        $state = match (true) {
            $invoice['status'] === 'paid' => 'notice_paid',
            empty($invoice['due_at']) => 'notice_unpaid',
            default => 'notice_due',
        };

        return $this->notices->send(
            $company,
            'invoice.registered',
            $this->values($invoice, $locale) + [
                'payment' => lang('Billing.' . $state, [platform_date($invoice['due_at'], false, $locale)], $locale),
            ],
            ['Billing.bell_registered', [$invoice['invoice_number']], 'bi-receipt'],
        );
    }

    /** @return int Number of late invoices announced. Safe to run as often as needed. */
    public function overdue(?string $today = null): int
    {
        $total = 0;
        $invoices = model(ClientBillingHistoryModel::class)
            ->acrossTenants()
            ->where('status', 'unpaid')
            ->where('due_at <', $today ?? date('Y-m-d'))
            ->where('overdue_notice_at', null)
            ->orderBy('id')
            ->findAll();
        foreach ($invoices as $invoice) {
            $clientId = (int) $invoice['client_id'];
            $company = model(ClientsModel::class)->where('deleted_at', null)->find($clientId);
            if ($company && $company['status'] && $this->announceLate($company, $invoice)) {
                model(ClientBillingHistoryModel::class)
                    ->forTenant($clientId)
                    ->update((int) $invoice['id'], ['overdue_notice_at' => date('Y-m-d H:i:s')]);
                $total++;
            }
        }

        return $total;
    }

    private function announceLate(array $company, array $invoice): bool
    {
        $locale = $this->notices->locale($company);
        $dueOn = substr($invoice['due_at'], 0, 10);

        return $this->notices->send(
            $company,
            'invoice.overdue',
            $this->values($invoice, $locale) + ['due_date' => platform_date($dueOn, false, $locale)],
            ['Billing.bell_overdue', [$invoice['invoice_number'], $dueOn], 'bi-exclamation-circle'],
        );
    }

    private function values(array $invoice, string $locale): array
    {
        return [
            'invoice_number' => esc($invoice['invoice_number']),
            'total' => platform_money($invoice['amount'], $invoice['currency'], $locale),
            'invoice_link' => service('domains')->url('settings/company/plan', (int) $invoice['client_id']),
        ];
    }
}
