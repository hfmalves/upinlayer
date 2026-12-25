<?php

/** Run: php tests/integration/forms.php. Every form answers with the error of each field, never with the browser's. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\AuthController;
use App\Controllers\Platform\BillingController;
use App\Controllers\Platform\CompaniesController;
use App\Controllers\Platform\DomainsController;
use App\Controllers\Platform\PlansController;
use App\Controllers\Settings\Company\CompanyController;
use App\Controllers\Settings\Emails\EmailsController;
use App\Controllers\Settings\Permissions\PermissionGroupsController;
use App\Controllers\Settings\Users\UsersController;
use App\Models\Platform\PlatformAdminsModel;
use App\Services\Platform\TenantProvisioner;

$mailer = new class () {
    public string $code = '';

    public function send(string $to, string $slug, array $data = [], ?int $clientId = null): bool
    {
        $this->code = $data['code'] ?? '';

        return true;
    }
};
Config\Services::injectMock('emailTemplate', $mailer);
$sessionConfig = config(Config\Session::class);
$session = new CodeIgniter\Test\Mock\MockSession(
    new CodeIgniter\Session\Handlers\ArrayHandler($sessionConfig, '127.0.0.1'),
    $sessionConfig,
);
$session->setLogger(service('logger'));
Config\Services::injectMock('session', $session);
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);

// The only "required" left belongs to a dialog of the theme, whose message is replaced by emails.js.
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(APPPATH . 'Views')) as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }
    $view = file_get_contents($file->getPathname());
    if ($file->getFilename() === 'index.php' && str_contains($view, 'rich-editor-url')) {
        $view = preg_replace('/<input[^>]*id="rich-editor-url"[^>]*>/s', '', $view);
    }
    $native = preg_match('/(?<![-$\w\'])required(?=\s*(>|\n))|\' required\'/', $view) === 1;
    check(!$native, 'The browser validates a form of ' . $file->getFilename());
}

$plan = (int) $db->table('plans')->where('slug', 'starter')->get()->getRowArray()['id'];
$account = (new TenantProvisioner($db))->create(
    ['name' => 'Alfa', 'plan_id' => $plan],
    ['name' => 'Ana', 'email' => 'ana@example.test'],
);
$company = $account['client_id'];
session()->set('auth', [
    'logged_in' => true,
    'token' => 'x',
    'user' => ['id' => $account['user_id'], 'client_id' => $company, 'name' => 'Ana', 'email' => 'ana@example.test'],
]);
service('roles')->refreshSession($account['user_id']);

/** Answer of a controller called as the page does, in JSON when asked. */
$send = static function (string $class, string $method, array $input, array $arguments = [], bool $json = false): array {
    service('validation')->reset();
    $request = request($json ? [] : $input);
    $request->setGlobal('request', $input);
    $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    if ($json) {
        $request->setHeader('Content-Type', 'application/json');
        $request->setBody(json_encode($input));
    }
    $controller = new $class();
    $controller->initController($request, service('response'), service('logger'));

    return json_decode($controller->{$method}(...$arguments)->getJSON(), true);
};
$fields = static fn (array $answer): array => array_keys($answer['errors'] ?? []);

// Platform.
$empty = ['name' => '', 'plan_id' => $plan, 'owner_name' => 'Rui', 'owner_email' => 'x'];
$answer = $send(CompaniesController::class, 'store', $empty);
check($fields($answer) === ['name', 'owner_email'], 'New company without the errors of its fields.');
check($answer['errors']['name'] === lang('Common.check_field', [lang('Platform.name')]), 'Field without its label.');
$taken = ['name' => 'Beta', 'owner_email' => 'ana@example.test'] + $empty;
$answer = $send(CompaniesController::class, 'store', $taken);
check($answer['errors'] === ['owner_email' => lang('Platform.email_used')], 'Used email without its field.');
$answer = $send(PlansController::class, 'save', ['name' => 'Starter', 'currency' => 'EURO', 'price_monthly' => '-1'], [$plan]);
$wrong = ['price_monthly', 'price_yearly', 'currency', 'max_users', 'max_storage_mb'];
check($fields($answer) === $wrong, 'Plan without the errors of its fields.');
$answer = $send(DomainsController::class, 'store', ['domain' => 'not a domain'], [$company]);
check($fields($answer) === ['domain'], 'Domain without its error.');

$invoice = [
    'invoice_number' => 'FT 1',
    'plan_id' => $plan,
    'billed_at' => '2026-05-10',
    'due_at' => '2026-05-01',
    'service_start' => '2026-05-31',
    'service_end' => '2026-05-01',
    'subtotal' => '10',
    'tax_rate' => '23',
    'status' => 'unpaid',
    'customer_name' => 'Alfa',
];
$answer = $send(BillingController::class, 'store', $invoice, [$company]);
check($fields($answer) === ['due_at', 'service_end'], 'Dates of the invoice without their errors.');
$answer = $send(BillingController::class, 'store', ['invoice_number' => '', 'subtotal' => 'x'] + $invoice, [$company]);
check($fields($answer) === ['invoice_number', 'subtotal'], 'Invoice without the errors of its fields.');
$valid = ['due_at' => '', 'service_end' => ''] + $invoice;
check($send(BillingController::class, 'store', $valid, [$company])['success'], 'Valid invoice was refused.');
$answer = $send(BillingController::class, 'store', $valid, [$company]);
check($answer['errors'] === ['invoice_number' => lang('Billing.number_used')], 'Used number without its field.');

// Sign-in of the platform, in the background and with the same checks.
model(PlatformAdminsModel::class)->savePassword('boss@example.test', 'Boss', 'PlatformPass123');
$login = static fn (string $method, array $input): array => $send(AuthController::class, $method, $input, [], true);
check($fields($login('authenticate', ['email' => '', 'password' => ''])) === ['email', 'password'], 'Empty sign-in.');
$answer = $login('authenticate', ['email' => 'boss@example.test', 'password' => 'wrong']);
check($answer === ['error' => lang('Platform.invalid_login')], 'Wrong password with another answer.');
$answer = $login('authenticate', ['email' => 'nobody@example.test', 'password' => 'wrong']);
check($answer === ['error' => lang('Platform.invalid_login')], 'The answer reveals which accounts exist.');
$answer = $login('authenticate', ['email' => 'boss@example.test', 'password' => 'PlatformPass123']);
check($answer === ['redirect' => site_url('admin/code')] && !session('platform_admin'), 'Sign-in skipped the code.');
check($fields($login('verifyCode', ['code' => ''])) === ['code'], 'Empty code without its error.');
check(isset($login('verifyCode', ['code' => '000000'])['error']) && !session('platform_admin'), 'Wrong code accepted.');
check($login('verifyCode', ['code' => $mailer->code]) === ['redirect' => site_url('admin')], 'Right code refused.');
check(session('platform_admin.email') === 'boss@example.test', 'Administrator did not sign in.');

// Settings of the company.
$answer = $send(PermissionGroupsController::class, 'store', ['name' => '']);
check($fields($answer) === ['name'], 'Group without the error of its name.');
check($send(PermissionGroupsController::class, 'store', ['name' => 'Sales'])['success'], 'Group was refused.');
$answer = $send(PermissionGroupsController::class, 'store', ['name' => 'Sales']);
check($answer['errors'] === ['name' => lang('Admin/AccessGroups.ui.name_used')], 'Used name without its field.');
$answer = $send(UsersController::class, 'store', ['name' => '', 'email' => 'x'], [], true);
check($fields($answer) === ['name', 'email'], 'User without the errors of its fields.');
$answer = $send(UsersController::class, 'store', ['name' => 'Bia', 'email' => 'ana@example.test'], [], true);
check($fields($answer) === ['email'], 'Used email of a user without its field.');
$answer = $send(EmailsController::class, 'update', ['sender_name' => '', 'reply_to_email' => 'x'], [], true);
check($fields($answer) === ['sender_name', 'reply_to_email'], 'Sender without the errors of its fields.');
$details = ['email' => 'x', 'language' => 'pt-PT', 'timezone' => 'Europe/Lisbon', 'currency_code' => 'EUR'];
$answer = $send(CompanyController::class, 'update', $details);
check($answer['errors'] === ['email' => lang('Common.check_field', [lang('Common.email')])], 'Company without its error.');

echo "PASS: forms\n";
