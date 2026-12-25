<?php

/** Run: php tests/integration/invoice_notices.php. Owners are told about new and late invoices, once each. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\BillingController;
use App\Models\Clients\ClientBillingHistoryModel;
use App\Services\Billing\BillingNotifier;
use App\Services\Billing\BillingRecords;
use App\Services\Platform\TenantProvisioner;

$mailer = new class () {
    public array $sent = [];
    public bool $works = true;

    public function send(
        string $to,
        string $slug,
        array $data = [],
        ?int $clientId = null,
        ?string $locale = null,
    ): bool {
        if ($this->works) {
            $this->sent[] = compact('to', 'slug', 'data', 'locale');
        }

        return $this->works;
    }

    public function take(): array
    {
        $sent = $this->sent;
        $this->sent = [];

        return $sent;
    }
};
Config\Services::injectMock('emailTemplate', $mailer);
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$planId = (string) $db->table('plans')->where('slug', 'starter')->get()->getRowArray()['id'];
$create = static fn (string $name): array => (new TenantProvisioner($db))->create(
    ['name' => $name, 'plan_id' => (int) $planId],
    ['name' => $name . ' <b>Owner</b>', 'email' => strtolower($name) . '@example.test'],
);
$alfa = $create('Alfa')['client_id'];
$beta = $create('Beta')['client_id'];
$db->table('clients')->where('id', $alfa)->update(['locale' => 'en']);
$input = [
    'invoice_number' => 'FT 1',
    'plan_id' => $planId,
    'billed_at' => '2026-05-01',
    'due_at' => '2026-05-16',
    'subtotal' => '1000',
    'tax_rate' => '23',
    'status' => 'unpaid',
    'customer_name' => 'Alfa',
];
$send = static function (string $method, array $arguments, array $input): array {
    service('validation')->reset();
    $request = request($input);
    $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    $controller = new BillingController();
    $controller->initController($request, service('response'), service('logger'));

    return json_decode($controller->{$method}(...$arguments)->getJSON(), true);
};
$invoices = model(ClientBillingHistoryModel::class);
$bells = static fn (int $client): array => array_column(
    $db->table('notifications')->where('client_id', $client)->orderBy('id')->get()->getResultArray(),
    'message',
);

// New invoice: only the owners of that company, in its language, and only when asked.
$answer = $send('store', [$alfa], $input + ['notify' => '1']);
check($answer['message'] === lang('Billing.invoice_sent') && $answer['type'] === 'success', 'Company was not told.');
$sent = $mailer->take();
$data = $sent[0]['data'];
check(
    count($sent) === 1 &&
        $sent[0]['to'] === 'alfa@example.test' &&
        $sent[0]['slug'] === 'invoice.registered' &&
        $sent[0]['locale'] === 'en' &&
        $data['total'] === '1,230.00 EUR' &&
        $data['payment'] === 'It is due by 05/16/2026.' &&
        !str_contains($data['user_name'], '<b>') &&
        str_ends_with($data['invoice_link'], 'settings/company/plan'),
    'Notice of a new invoice is wrong.',
);
$id = (int) $invoices->forClient($alfa)[0]['id'];
$send('update', [$alfa, $id], $input + ['notify' => '1']);
$send('store', [$alfa], ['invoice_number' => 'FT 2', 'due_at' => ''] + $input);
check($mailer->take() === [], 'Told about a change, or without being asked.');
$paid = ['invoice_number' => 'FT 3', 'status' => 'paid', 'notify' => '1'] + $input;
$send('store', [$alfa], $paid);
check($mailer->take()[0]['data']['payment'] === 'It is already paid.', 'A paid invoice asks for payment.');
$mailer->works = false;
$answer = $send('store', [$beta], ['invoice_number' => 'FT 4', 'due_at' => '2026-06-30', 'notify' => '1'] + $input);
check($answer['success'] && $answer['type'] === 'warning', 'A failed email was not reported.');

// Late: the day after, once, never for paid ones or for those without a due date.
$notifier = new BillingNotifier();
check($notifier->overdue('2026-05-17') === 0, 'A failed email counted as sent.');
$mailer->works = true;
check($notifier->overdue('2026-05-16') === 0, 'Late on the due date.');
$logged = $db->table('audit_logs')->countAllResults();
check($notifier->overdue('2026-05-17') === 1 && $notifier->overdue('2026-05-18') === 0, 'Not told once.');
check($db->table('audit_logs')->countAllResults() === $logged, 'The notice looks like a change of the invoice.');
$sent = $mailer->take();
check(
    count($sent) === 1 && $sent[0]['slug'] === 'invoice.overdue' && $sent[0]['data']['due_date'] === '05/16/2026',
    'Notice of a late invoice is wrong.',
);
check(
    $bells($alfa) === ['Billing.bell_registered', 'Billing.bell_registered', 'Billing.bell_overdue'] &&
        $bells($beta) === [],
    'Wrong notices in the bell.',
);

// A new due date starts again; other changes do not.
(new BillingRecords())->save($alfa, $id, ['customer_name' => 'Other'] + $input);
check($notifier->overdue('2026-05-20') === 0, 'Told again after another change.');
(new BillingRecords())->save($alfa, $id, ['due_at' => '2026-05-25'] + $input);
check($notifier->overdue('2026-05-25') === 0 && $notifier->overdue('2026-05-26') === 1, 'New due date was ignored.');
$db->table('clients')->where('id', $beta)->update(['status' => 0]);
check($notifier->overdue('2026-08-01') === 0, 'A company that was turned off was told.');

// Every template exists in every language and has all its values.
foreach (['invoice.registered' => 'payment', 'invoice.overdue' => 'due_date'] as $slug => $own) {
    $templates = $db->table('email_templates')->where('slug', $slug)->get()->getResultArray();
    check(count($templates) === 6, 'Notice is not translated: ' . $slug);
    foreach ($templates as $template) {
        preg_match_all('/\{\{(\w+)\}\}/', $template['subject'] . $template['body_html'], $used);
        $unknown = array_diff($used[1], json_decode($template['variables'], true));
        check($unknown === [] && in_array($own, $used[1], true), 'Wrong values in ' . $slug);
    }
}

// The number also reaches the subject, as plain text on a single line.
$email = new class (config(Config\Email::class)) extends CodeIgniter\Test\Mock\MockEmail {
    public string $title = '';

    public function setSubject($subject)
    {
        $this->title = $subject;

        return parent::setSubject($subject);
    }
};
Config\Services::injectMock('email', $email);
$values = ['user_name' => 'Ana', 'company_name' => 'Alfa', 'total' => '1', 'invoice_link' => '#', 'payment' => ''];
(new App\Services\EmailTemplateService())->send(
    'ana@example.test',
    'invoice.registered',
    $values + ['invoice_number' => esc("A&B\r\nBcc: x")],
    null,
    'pt',
);
check($email->title === 'Nova fatura A&B Bcc: x', 'Wrong subject: ' . $email->title);

echo "PASS: invoice notices\n";
