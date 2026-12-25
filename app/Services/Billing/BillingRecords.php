<?php

namespace App\Services\Billing;

use App\Models\Clients\ClientBillingHistoryModel;
use App\Models\Plans\PlansModel;
use InvalidArgumentException;

/**
 * Invoices that the platform registers for a company. The legal document is issued elsewhere: here are its
 * data and its PDF, for the company to consult.
 */
class BillingRecords
{
    public const METHODS = ['bank_transfer', 'multibanco', 'card', 'mbway'];

    public function __construct(private readonly BillingDocuments $documents = new BillingDocuments())
    {
    }

    /**
     * @param array<string, string> $input Values of the form.
     * @param array<string, ?string> $files Kind of document => path of a PDF that was already accepted.
     *
     * @throws InvalidArgumentException With a key of the Billing language file.
     */
    public function save(int $clientId, ?int $id, array $input, array $files = []): int
    {
        $model = model(ClientBillingHistoryModel::class)->forTenant($clientId);
        $current = $id === null ? null : ($model->find($id) ?? throw new InvalidArgumentException('not_found'));
        $data = $this->values($input);
        $this->assertNewNumber($data['invoice_number'], $id);
        // With another due date it is announced again if it is late once more.
        if ($current && substr((string) $current['due_at'], 0, 10) !== (string) $data['due_at']) {
            $data['overdue_notice_at'] = null;
        }

        $db = db_connect();
        $stored = [];
        $db->transBegin();
        try {
            if ($id === null) {
                $id = (int) $model->insert($data);
            } elseif (!$model->update($id, $data)) {
                throw new \RuntimeException('Invoice update failed.');
            }
            foreach (array_filter($files) as $kind => $source) {
                $stored[$kind . '_file'] = $this->documents->store($source, $clientId, $id, $kind);
            }
            if ($stored !== [] && !$model->update($id, $stored)) {
                throw new \RuntimeException('Invoice documents were not saved.');
            }
            if ($id < 1 || !$db->transStatus()) {
                throw new \RuntimeException('Invoice save failed.');
            }
            $db->transCommit();
        } catch (\Throwable $error) {
            $db->transRollback();
            foreach ($stored as $relative) {
                $this->documents->remove($clientId, (int) $id, $relative);
            }
            throw $error;
        }
        // The replaced documents go only after the new ones are safe.
        foreach (array_keys($stored) as $field) {
            $this->documents->remove($clientId, $id, $current[$field] ?? null);
        }

        return $id;
    }

    public function delete(int $clientId, int $id): void
    {
        $model = model(ClientBillingHistoryModel::class)->forTenant($clientId);
        $record = $model->find($id) ?? throw new InvalidArgumentException('not_found');
        if (!$model->delete($id)) {
            throw new \RuntimeException('Invoice removal failed.');
        }
        foreach (BillingDocuments::KINDS as $kind) {
            $this->documents->remove($clientId, $id, $record[$kind . '_file'] ?? null);
        }
    }

    /** The tax and the total are always calculated here, so that they match. */
    private function values(array $input): array
    {
        $text = static fn (string $field): ?string => ($input[$field] ?? '') === '' ? null : $input[$field];
        $plan = model(PlansModel::class)->find((int) ($input['plan_id'] ?? 0));
        if (!$plan) {
            throw new InvalidArgumentException('invalid_plan');
        }
        $paid = $input['status'] === 'paid';
        $subtotal = round((float) $input['subtotal'], 2);
        $tax = round(($subtotal * (float) $input['tax_rate']) / 100, 2);
        $paidOn = $text('paid_at') ?? date('Y-m-d');
        $data = [
            'plan_id' => (int) $plan['id'],
            'plan_name' => $plan['name'],
            'currency' => $plan['currency'] ?: 'EUR',
            'status' => $paid ? 'paid' : 'unpaid',
            'paid_at' => $paid ? $paidOn . ' 00:00:00' : null,
            'subtotal' => number_format($subtotal, 2, '.', ''),
            'tax_rate' => number_format((float) $input['tax_rate'], 2, '.', ''),
            'tax_amount' => number_format($tax, 2, '.', ''),
            'amount' => number_format($subtotal + $tax, 2, '.', ''),
        ];
        foreach (
            [
                'invoice_number',
                'receipt_number',
                'billed_at',
                'due_at',
                'service_start',
                'service_end',
                'customer_name',
                'customer_tax_number',
                'customer_address',
                'payment_method',
                'payment_entity',
                'payment_reference',
                'payment_iban',
            ] as $field
        ) {
            $data[$field] = $text($field);
        }

        return $data;
    }

    private function assertNewNumber(string $number, ?int $id): void
    {
        $same = model(ClientBillingHistoryModel::class)->acrossTenants()->where('invoice_number', $number);
        if ($id !== null) {
            $same->where('id !=', $id);
        }
        if ($same->countAllResults() > 0) {
            throw new InvalidArgumentException('number_used');
        }
    }
}
