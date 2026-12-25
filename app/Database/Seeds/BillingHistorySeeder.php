<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class BillingHistorySeeder extends Seeder
{
    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('BillingHistorySeeder only creates demonstration billing entries.');
        }
        $clients = $this->db
            ->table('clients')
            ->whereIn('slug', ['demo-lisboa', 'demo-porto'])
            ->where('deleted_at', null)
            ->get()
            ->getResultArray();
        $month = new \DateTimeImmutable('first day of this month 00:00:00');
        foreach ($clients as $client) {
            $plan = $this->db
                ->table('plans')
                ->where('id', $client['plan_id'])
                ->where('deleted_at', null)
                ->get()
                ->getRowArray();
            if (!$plan) {
                continue;
            }
            for ($offset = 11; $offset >= 0; $offset--) {
                $date = $month->modify('-' . $offset . ' months');
                $billedAt = $date->format('Y-m-d');
                if (
                    $this->db
                        ->table('client_billing_history')
                        ->where('client_id', $client['id'])
                        ->where('billed_at', $billedAt)
                        ->countAllResults() > 0
                ) {
                    continue;
                }
                $paid = $offset >= 2;
                $this->db->table('client_billing_history')->insert([
                    'client_id' => $client['id'],
                    'plan_id' => $plan['id'],
                    'plan_name' => $plan['name'],
                    'amount' => $plan['price_monthly'],
                    'currency' => $plan['currency'],
                    'status' => $paid ? 'paid' : 'unpaid',
                    'billed_at' => $billedAt,
                    'paid_at' => $paid ? $date->modify('+2 days')->format('Y-m-d H:i:s') : null,
                    'invoice_file' => null,
                    'receipt_file' => null,
                    'created_at' => $date->format('Y-m-d H:i:s'),
                    'updated_at' => $date->format('Y-m-d H:i:s'),
                ]);
            }
            // Enrich demonstration entries only; existing documents and populated details are preserved.
            $company =
                $this->db->table('settings_company')->where('client_id', $client['id'])->get()->getRowArray() ?? [];
            $entries = $this->db
                ->table('client_billing_history')
                ->where('client_id', $client['id'])
                ->where('invoice_number', null)
                ->where('invoice_file', null)
                ->where('receipt_file', null)
                ->get()
                ->getResultArray();
            foreach ($entries as $entry) {
                $date = new \DateTimeImmutable($entry['billed_at']);
                $subtotal = round((float) $entry['amount'] / 1.23, 2);
                $reference = $client['id'] . '-' . $date->format('Ym') . '-' . $entry['id'];
                $this->db
                    ->table('client_billing_history')
                    ->where('client_id', $client['id'])
                    ->where('id', $entry['id'])
                    ->update([
                        'invoice_number' => 'DEMO-FT-' . $reference,
                        'receipt_number' => $entry['status'] === 'paid' ? 'DEMO-RC-' . $reference : null,
                        'service_start' => $date->modify('first day of this month')->format('Y-m-d'),
                        'service_end' => $date->modify('last day of this month')->format('Y-m-d'),
                        'due_at' => $date->modify('+14 days')->format('Y-m-d'),
                        'subtotal' => $subtotal,
                        'tax_rate' => 23,
                        'tax_amount' => round((float) $entry['amount'] - $subtotal, 2),
                        'customer_name' => $company['company_name'] ?? $client['name'],
                        'customer_tax_number' => $company['tax_number'] ?? ($client['vat_number'] ?? null),
                        'customer_address' => implode(
                            ', ',
                            array_filter([
                                $company['address'] ?? ($client['address'] ?? ''),
                                trim(
                                    ($company['postal_code'] ?? ($client['postal_code'] ?? '')) .
                                        ' ' .
                                        ($company['city'] ?? ($client['city'] ?? '')),
                                ),
                                $company['country'] ?? ($client['country'] ?? ''),
                            ]),
                        ),
                        'payment_method' => 'bank_transfer',
                        'payment_reference' => 'DEMO-PAG-' . $reference,
                        'payment_entity' => null,
                        'payment_iban' => null,
                    ]);
            }
        }
    }
}
