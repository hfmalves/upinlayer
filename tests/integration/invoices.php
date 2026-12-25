<?php

/** Run: php tests/integration/invoices.php. The platform registers invoices and the company consults them. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\BillingController;
use App\Controllers\Settings\Company\CompanyController;
use App\Models\Clients\ClientBillingHistoryModel;
use App\Services\Billing\BillingDocuments;
use App\Services\Billing\BillingRecords;
use App\Services\Platform\TenantProvisioner;
use CodeIgniter\Exceptions\PageNotFoundException;

/** Error key of a refused change, or null when it was accepted. */
function refusal(callable $task): ?string
{
    try {
        $task();
    } catch (InvalidArgumentException $error) {
        return $error->getMessage();
    }

    return null;
}

$root = sys_get_temp_dir() . '/invoices-' . bin2hex(random_bytes(6)) . '/';
mkdir($root);
register_shutdown_function(static function () use ($root): void {
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($files as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    unset($files);
    rmdir($root);
});

Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
// The records of the modules are tested in limits.php.
$db->table('plan_modules')->emptyTable();
service('modules')->reset();
$plan = $db->table('plans')->where('slug', 'starter')->get()->getRowArray();
$create = static fn (string $name): array => (new TenantProvisioner($db))->create(
    ['name' => $name, 'plan_id' => (int) $plan['id']],
    ['name' => $name . ' Owner', 'email' => strtolower($name) . '@example.test'],
);
$alfa = $create('Alfa');
$beta = $create('Beta');
$alfaId = (int) $alfa['client_id'];
$betaId = (int) $beta['client_id'];
$input = [
    'invoice_number' => 'FT 2026/1',
    'plan_id' => (string) $plan['id'],
    'billed_at' => '2026-12-01',
    'due_at' => '2026-12-16',
    'service_start' => '2026-12-01',
    'service_end' => '2026-12-31',
    'subtotal' => '100.10',
    'tax_rate' => '23',
    'status' => 'unpaid',
    'customer_name' => 'Alfa <b>Lda</b>',
    'payment_iban' => 'PT50 0002 0123 1234 5678 9015 4',
];
$invoices = model(ClientBillingHistoryModel::class);

// Message of the answer, with the controller called as the page does.
$send = static function (string $method, array $arguments, array $input = []): array {
    service('validation')->reset();
    $request = request($input);
    $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    $controller = new BillingController();
    $controller->initController($request, service('response'), service('logger'));

    return json_decode($controller->{$method}(...$arguments)->getJSON(), true);
};

// Register. The total comes from the server and the company from the address.
$answer = $send('store', [$alfaId], $input + ['amount' => '1', 'client_id' => $betaId, 'invoice_file' => '../.env']);
check($answer['success'], 'Invoice was refused: ' . $answer['message']);
$entry = $invoices->forClient($alfaId)[0];
$id = (int) $entry['id'];
check(
    abs((float) $entry['tax_amount'] - 23.02) < 0.001 && abs((float) $entry['amount'] - 123.12) < 0.001,
    'The total is wrong.',
);
check($entry['invoice_file'] === null && $entry['paid_at'] === null, 'A protected field was accepted.');
check($entry['payment_iban'] === 'PT50000201231234567890154', 'IBAN was not cleaned.');
check($invoices->forClient($betaId) === [], 'The invoice went to another company.');
$log = $db->table('audit_logs')->where('entity', 'client_billing_history')->get()->getRowArray();
check((int) $log['client_id'] === $alfaId && $log['action'] === 'create', 'The invoice was not recorded in the log.');

// Refused forms.
$refused = [
    'no number' => ['invoice_number' => ''],
    'used number' => [],
    'negative' => ['invoice_number' => 'X', 'subtotal' => '-5'],
    'text amount' => ['invoice_number' => 'X', 'subtotal' => '1e5'],
    'tax' => ['invoice_number' => 'X', 'tax_rate' => '101'],
    'date' => ['invoice_number' => 'X', 'billed_at' => '2026-13-01'],
    'due before' => ['invoice_number' => 'X', 'due_at' => '2026-11-01'],
    'period' => ['invoice_number' => 'X', 'service_end' => '2026-11-01'],
    'status' => ['invoice_number' => 'X', 'status' => 'other'],
    'method' => ['invoice_number' => 'X', 'payment_method' => 'cash'],
    'plan' => ['invoice_number' => 'X', 'plan_id' => '9999'],
    'iban' => ['invoice_number' => 'X', 'payment_iban' => '123'],
];
foreach ($refused as $case => $change) {
    check(!$send('store', [$alfaId], $change + $input)['success'], 'Accepted: ' . $case);
}
check(count($invoices->forClient($alfaId)) === 1, 'A refused invoice was saved.');

// Paid and unpaid again.
check($send('update', [$alfaId, $id], ['status' => 'paid', 'paid_at' => '2026-12-10'] + $input)['success'], 'Not updated.');
$entry = $invoices->owned($alfaId, $id);
check($entry['status'] === 'paid' && str_starts_with($entry['paid_at'], '2026-12-10'), 'Payment was not saved.');
check($send('update', [$alfaId, $id], ['paid_at' => '2026-12-10'] + $input)['success'], 'Not updated.');
check($invoices->owned($alfaId, $id)['paid_at'] === null, 'An unpaid invoice has a payment date.');

// The company in the address must own the invoice.
foreach (['edit' => [], 'update' => $input, 'delete' => []] as $method => $post) {
    throws(
        PageNotFoundException::class,
        static fn () => call(BillingController::class, $method, $post, [$betaId, $id]),
        'Invoice reached through another company: ' . $method,
    );
}
throws(
    PageNotFoundException::class,
    static fn () => call(BillingController::class, 'download', [], [$betaId, $id, 'invoice']),
    'Document reached through another company.',
);

// Documents.
$documents = new BillingDocuments($root);
$records = new BillingRecords($documents);
$pdf = $root . 'source.pdf';
file_put_contents($pdf, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n");
$fake = $root . 'fake.pdf';
file_put_contents($fake, '<html><script>alert(1)</script></html>');
$records->save($alfaId, $id, $input, ['invoice' => $pdf, 'receipt' => null]);
$first = $invoices->owned($alfaId, $id)['invoice_file'];
check($documents->path($alfaId, $id, $first) !== null, 'The PDF was not stored.');
check($documents->path($betaId, $id, $first) === null, 'The PDF opens in another company.');
check($documents->path($alfaId, $id, 'billing/../../.env') === null, 'Path traversal accepted.');
check(
    refusal(static fn () => $records->save($alfaId, $id, $input, ['invoice' => $fake])) === 'invalid_pdf',
    'A file that is not a PDF was accepted.',
);
check(
    $invoices->owned($alfaId, $id)['invoice_file'] === $first && $documents->path($alfaId, $id, $first) !== null,
    'A refused PDF removed the previous one.',
);
$records->save($alfaId, $id, $input, ['invoice' => $pdf]);
$second = $invoices->owned($alfaId, $id)['invoice_file'];
check(
    $second !== $first && $documents->path($alfaId, $id, $first) === null && $documents->path($alfaId, $id, $second),
    'The PDF was not replaced.',
);
$records->save($alfaId, $id, $input);
check($invoices->owned($alfaId, $id)['invoice_file'] === $second, 'Saving without a file removed the PDF.');

// Pages of the platform and of the company, in every language.
foreach (config(Config\App::class)->supportedLocales as $locale) {
    session()->set('locale', $locale);
    session()->set('platform_admin', ['id' => 1, 'name' => 'Root', 'email' => 'root@example.test']);
    $pages = [
        'index' => call(BillingController::class, 'index', [], [$alfaId]),
        'create' => call(BillingController::class, 'create', [], [$alfaId]),
        'edit' => call(BillingController::class, 'edit', [], [$alfaId, $id]),
    ];
    foreach ($pages as $page => $html) {
        check(!preg_match('~\b(Billing|Platform)\.[a-z_]+~', $html), 'Missing text: ' . $locale . '/' . $page);
        check(!str_contains($html, '<b>Lda</b>'), 'Text of the invoice is not escaped: ' . $page);
    }
    $address = 'admin/companies/' . $alfaId . '/billing/';
    check(
        str_contains($pages['index'], $address . $id . '"') && str_contains($pages['index'], $address . 'new"'),
        'The list has no way to register or change invoices.',
    );
    check(str_contains($pages['edit'], $address . $id . '/invoice"'), 'The current PDF has no link.');
}
session()->remove('platform_admin');
session()->set('auth', [
    'logged_in' => true,
    'user' => [
        'id' => $alfa['user_id'],
        'client_id' => $alfaId,
        'name' => 'Alfa Owner',
        'email' => 'alfa@example.test',
    ],
]);
service('roles')->refreshSession($alfa['user_id']);
$html = call(CompanyController::class, 'plan');
check(str_contains($html, 'FT 2026/1'), 'The company does not see its invoice.');
check(str_contains($html, 'settings/company/billing/' . $id . '/invoice'), 'The company cannot open the PDF.');
check(!str_contains($html, 'admin/companies'), 'The company sees platform links.');

// Remove.
$records->delete($alfaId, $id);
check($invoices->forClient($alfaId) === [], 'The invoice was not removed.');
check($documents->path($alfaId, $id, $second) === null, 'The PDF was left behind.');

echo 'PASS: invoices, totals, documents, companies and pages.' . PHP_EOL;
ob_end_flush();
