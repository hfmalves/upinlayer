<?php

namespace App\Controllers\Platform;

use App\Models\Clients\ClientBillingHistoryModel;
use App\Models\Clients\ClientsModel;
use App\Models\Plans\PlansModel;
use App\Models\Settings\Company\SettingsCompanyModel;
use App\Services\Billing\BillingDocuments;
use App\Services\Billing\BillingNotifier;
use App\Services\Billing\BillingRecords;
use CodeIgniter\Exceptions\PageNotFoundException;
use InvalidArgumentException;

/** Invoices and receipts of a company, registered by the platform. */
class BillingController extends PlatformController
{
    private const TAX_RATE = 23;
    private const FIELDS = [
        'invoice_number',
        'receipt_number',
        'plan_id',
        'billed_at',
        'due_at',
        'service_start',
        'service_end',
        'subtotal',
        'tax_rate',
        'status',
        'paid_at',
        'payment_method',
        'payment_entity',
        'payment_reference',
        'payment_iban',
        'customer_name',
        'customer_tax_number',
        'customer_address',
    ];

    public function index(int $clientId)
    {
        return view('platform/billing/index', [
            'title' => lang('Billing.invoices'),
            'company' => $this->company($clientId),
            'entries' => model(ClientBillingHistoryModel::class)->forClient($clientId),
        ]);
    }

    public function create(int $clientId)
    {
        $company = $this->company($clientId);

        return $this->form($company, $this->defaults($company));
    }

    public function edit(int $clientId, int $id)
    {
        return $this->form($this->company($clientId), $this->entry($clientId, $id));
    }

    public function store(int $clientId)
    {
        return $this->save($clientId, null);
    }

    public function update(int $clientId, int $id)
    {
        $this->entry($clientId, $id);

        return $this->save($clientId, $id);
    }

    public function delete(int $clientId, int $id)
    {
        $this->entry($clientId, $id);
        try {
            (new BillingRecords())->delete($clientId, $id);
        } catch (\Throwable $error) {
            log_message('error', 'Invoice removal failed: {message}', ['message' => $error->getMessage()]);

            return $this->refuse($this->page($clientId, $id), lang('Billing.entry_error'));
        }

        return $this->done($this->page($clientId), lang('Billing.invoice_deleted'));
    }

    public function download(int $clientId, int $id, string $kind)
    {
        $entry = $this->entry($clientId, $id);
        $path = in_array($kind, BillingDocuments::KINDS, true)
            ? (new BillingDocuments())->path($clientId, $id, $entry[$kind . '_file'])
            : null;
        if ($path === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->download($path, null)
            ->setFileName($kind . '-' . $id . '.pdf')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff');
    }

    private function save(int $clientId, ?int $id)
    {
        $this->company($clientId);
        $page = $this->page($clientId, $id ?? 'new');
        $input = $this->input();
        $errors = $this->errors($input);
        if ($errors !== []) {
            return $this->refuse($page, implode(' ', array_unique($errors)), $input, $errors);
        }
        // Name of the file being checked, to show its error under it.
        $upload = null;
        try {
            $documents = new BillingDocuments();
            $files = [];
            foreach (BillingDocuments::KINDS as $kind) {
                $upload = $kind . '_pdf';
                $files[$kind] = $documents->accept($this->request->getFile($upload));
            }
            $upload = null;
            $savedId = (new BillingRecords($documents))->save($clientId, $id, $input, $files);
        } catch (InvalidArgumentException $error) {
            $key = $error->getMessage();
            $message = lang('Billing.' . $key);
            $field = ['number_used' => 'invoice_number', 'invalid_plan' => 'plan_id'][$key] ?? $upload;

            return $this->refuse($page, $message, $input, $field === null ? [] : [$field => $message]);
        } catch (\Throwable $error) {
            log_message('error', 'Invoice save failed: {message}', ['message' => $error->getMessage()]);

            return $this->refuse($page, lang('Billing.entry_error'), $input);
        }

        if ($id !== null || $this->request->getPost('notify') !== '1') {
            return $this->done($this->page($clientId), lang('Billing.invoice_saved'));
        }
        $told = (new BillingNotifier())->registered($clientId, $savedId);

        return $this->done(
            $this->page($clientId),
            lang($told ? 'Billing.invoice_sent' : 'Billing.invoice_not_sent'),
            !$told,
        );
    }

    /** @return array<string, string> */
    private function input(): array
    {
        $input = [];
        foreach (self::FIELDS as $field) {
            $value = $this->request->getPost($field);
            $input[$field] = is_string($value) ? trim($value) : '';
        }
        $input['payment_iban'] = strtoupper(preg_replace('/\s+/', '', $input['payment_iban']));

        return $input;
    }

    /** @return array<string, string> Message of each wrong field. */
    private function errors(array $input): array
    {
        $date = 'permit_empty|valid_date[Y-m-d]';
        $rules = [
            'invoice_number' => ['invoice_number', 'required|max_length[100]'],
            'plan_id' => ['plan', 'required|is_natural_no_zero'],
            'billed_at' => ['billed_on', 'required|valid_date[Y-m-d]'],
            'subtotal' => ['subtotal', 'required|regex_match[/\A\d{1,9}(\.\d{1,2})?\z/]'],
            'tax_rate' => ['tax', 'required|regex_match[/\A(100|\d{1,2}(\.\d{1,2})?)\z/]'],
            'status' => ['status', 'required|in_list[paid,unpaid]'],
            'customer_name' => ['organization', 'required|max_length[150]'],
            'due_at' => ['due_at', $date],
            'service_start' => ['service_start', $date],
            'service_end' => ['service_end', $date],
            'paid_at' => ['paid_at', $date],
            'receipt_number' => ['receipt_number', 'permit_empty|max_length[100]'],
            'customer_tax_number' => ['customer_tax_number', 'permit_empty|max_length[30]'],
            'customer_address' => ['billing_address', 'permit_empty|max_length[500]'],
            'payment_method' => [
                'payment_method',
                'permit_empty|in_list[' . implode(',', BillingRecords::METHODS) . ']',
            ],
            'payment_entity' => ['payment_entity', 'permit_empty|max_length[30]'],
            'payment_reference' => ['payment_reference', 'permit_empty|max_length[100]'],
            'payment_iban' => ['payment_iban', 'permit_empty|regex_match[/\A[A-Z]{2}\d{2}[A-Z0-9]{11,30}\z/]'],
        ];
        if (!$this->validateData($input, array_map(static fn (array $rule): string => $rule[1], $rules))) {
            return $this->fieldErrors(array_map(static fn (array $rule): string => 'Billing.' . $rule[0], $rules));
        }
        $errors = [];
        if ($input['due_at'] !== '' && $input['due_at'] < $input['billed_at']) {
            $errors['due_at'] = lang('Billing.invalid_dates');
        }
        if (
            $input['service_start'] !== '' &&
            $input['service_end'] !== '' &&
            $input['service_end'] < $input['service_start']
        ) {
            $errors['service_end'] = lang('Billing.invalid_dates');
        }

        return $errors;
    }

    private function form(array $company, array $entry)
    {
        $currentPlan = (int) $entry['plan_id'];

        return view('platform/billing/form', [
            'title' => lang(isset($entry['id']) ? 'Billing.edit_invoice' : 'Billing.new_invoice'),
            'company' => $company,
            'entry' => $entry,
            'plans' => model(PlansModel::class)
                ->groupStart()
                ->where('deleted_at', null)
                ->where('is_active', 1)
                ->groupEnd()
                ->orWhere('id', $currentPlan)
                ->orderBy('sort_order')
                ->findAll(),
            'methods' => BillingRecords::METHODS,
        ]);
    }

    /** Values of a new invoice: the plan of the company for this month. */
    private function defaults(array $company): array
    {
        $clientId = (int) $company['id'];
        $plan = model(PlansModel::class)->find((int) $company['plan_id']) ?? [];
        $settings = model(SettingsCompanyModel::class)->forTenant($clientId)->first() ?? [];
        // The address that the company filled in, or else the one that the platform has.
        $filled = !empty($settings['address']) || !empty($settings['city']);
        $place = $filled ? $settings : $company;
        $city = trim(($place['postal_code'] ?? '') . ' ' . ($place['city'] ?? ''));
        $address = [];
        if (!empty($place['address']) || $city !== '') {
            $address = array_filter([$place['address'] ?? '', $city, $place['country'] ?? '']);
        }

        return array_merge(array_fill_keys(self::FIELDS, ''), [
            'plan_id' => (int) ($plan['id'] ?? 0),
            'billed_at' => date('Y-m-d'),
            'due_at' => date('Y-m-d', strtotime('+15 days')),
            'service_start' => date('Y-m-01'),
            'service_end' => date('Y-m-t'),
            // The price of the plan already includes the tax.
            'subtotal' => number_format((float) ($plan['price_monthly'] ?? 0) / (1 + self::TAX_RATE / 100), 2, '.', ''),
            'tax_rate' => self::TAX_RATE,
            'status' => 'unpaid',
            'customer_name' => ($settings['company_name'] ?? '') ?: $company['name'],
            'customer_tax_number' => ($settings['tax_number'] ?? '') ?: ($company['vat_number'] ?? ''),
            'customer_address' => implode(', ', $address),
        ]);
    }

    private function page(int $clientId, int|string|null $id = null): string
    {
        return 'admin/companies/' . $clientId . '/billing' . ($id === null ? '' : '/' . $id);
    }

    private function company(int $id): array
    {
        return model(ClientsModel::class)->where('deleted_at', null)->find($id) ??
            throw PageNotFoundException::forPageNotFound();
    }

    private function entry(int $clientId, int $id): array
    {
        $this->company($clientId);

        return model(ClientBillingHistoryModel::class)->owned($clientId, $id) ??
            throw PageNotFoundException::forPageNotFound();
    }
}
