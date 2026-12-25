<?php

/** Run: php tests/integration/platform.php. Platform administrators and company creation. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\AuthController;
use App\Controllers\Platform\CompaniesController;
use App\Models\Platform\PlatformAdminsModel;

$mailer = new class () {
    public array $messages = [];

    public function send($to, $slug, array $data = [], ?int $clientId = null): bool
    {
        $this->messages[] = compact('to', 'slug', 'data', 'clientId');

        return true;
    }
};
Config\Services::injectMock('emailTemplate', $mailer);
// The console has no PHP session to regenerate.
$session = new CodeIgniter\Test\Mock\MockSession(
    new CodeIgniter\Session\Handlers\ArrayHandler(config(Config\Session::class), '127.0.0.1'),
    config(Config\Session::class),
);
$session->setLogger(service('logger'));
Config\Services::injectMock('session', $session);

// The production seeder creates no accounts and keeps edited plans.
$seeder = Config\Database::seeder();
$seeder->call(App\Database\Seeds\BaseSeeder::class);
check(
    $db->table('plans')->countAllResults() === 5 &&
        $db->table('users')->countAllResults() === 0 &&
        $db->table('platform_admins')->countAllResults() === 0,
    'Base seeder is incomplete or creates accounts.',
);
$db->table('plans')
    ->where('slug', 'free')
    ->update(['price_monthly' => 7]);
$seeder->call(App\Database\Seeds\BaseSeeder::class);
check(
    (float) $db->table('plans')->where('slug', 'free')->get()->getRowArray()['price_monthly'] === 7.0,
    'Base seeder replaced an edited plan.',
);

// Sign-in.
$admins = model(PlatformAdminsModel::class);
$adminId = $admins->savePassword('boss@example.test', 'Boss', 'PlatformPass123');
$filter = new App\Filters\Platform\PlatformAuthFilter();
session()->set('auth', ['logged_in' => true, 'user' => ['id' => 1, 'client_id' => 1]]);
check($filter->before(service('request')) !== null, 'A company session opened the platform area.');
session()->remove('auth');
for ($attempt = 0; $attempt < 5; $attempt++) {
    call(AuthController::class, 'authenticate', ['email' => 'boss@example.test', 'password' => 'wrong']);
}
call(AuthController::class, 'authenticate', ['email' => 'boss@example.test', 'password' => 'PlatformPass123']);
check(!session('platform_admin.id'), 'Sign-in accepted while the account is locked.');
$admins->update($adminId, ['blocked_until' => null]);
$signInAdmin = static fn () => call(AuthController::class, 'authenticate', [
    'email' => 'boss@example.test',
    'password' => 'PlatformPass123',
]);
$enterCode = static fn (string $code) => call(AuthController::class, 'verifyCode', ['code' => $code]);
$sentCode = static fn (): string => end($mailer->messages)['data']['code'];
$wrongCode = static fn (): string => $sentCode() === '111111' ? '222222' : '111111';

// The password alone never opens the platform area.
$enterCode('123456');
check(!session('platform_admin.id'), 'Code accepted without a password.');
$signInAdmin();
check(!session('platform_admin.id') && session('platform_2fa'), 'Administrator signed in without a code.');
check(end($mailer->messages)['slug'] === 'auth.2fa_code', 'Code was not sent to the administrator.');
check($filter->before(service('request')) !== null, 'Platform area opened before the code.');
for ($attempt = 1; $attempt <= 5; $attempt++) {
    $enterCode($wrongCode());
    if ($attempt === 3) {
        $signInAdmin();
    }
}
$blockedCode = $sentCode();
check(!session('platform_2fa') && $admins->find($adminId)['blocked_until'] !== null, 'Codes can be guessed freely.');
$enterCode($blockedCode);
$signInAdmin();
check(!session('platform_admin.id') && !session('platform_2fa'), 'Blocked administrator went on.');
$admins->update($adminId, ['blocked_until' => null]);
$signInAdmin();
session()->set('platform_2fa', ['expires' => time() - 1] + session('platform_2fa'));
$enterCode($sentCode());
check(!session('platform_admin.id'), 'Expired code accepted.');
$session->didRegenerate = false;
$signInAdmin();
$enterCode($sentCode());
check(
    (int) session('platform_admin.id') === $adminId && $session->didRegenerate && !session('auth.logged_in'),
    'Administrator sign-in failed or opened a company session.',
);
check($filter->before(service('request')) === null, 'Administrator was refused.');

// Creating a company leaves it ready to use.
$planId = (int) $db->table('plans')->where('slug', 'starter')->get()->getRowArray()['id'];
$input = ['name' => 'Ação & Cª', 'plan_id' => $planId, 'owner_name' => 'Ana <b>', 'owner_email' => 'ana@example.test'];
call(CompaniesController::class, 'store', $input);
$company = $db->table('clients')->get()->getRowArray();
check($company['slug'] !== '' && (int) $company['plan_id'] === $planId, 'Company was not created.');
$clientId = (int) $company['id'];
foreach (
    [
        'settings_company' => 1,
        'settings_emails' => 1,
        'settings_email_signatures' => 6,
        'roles' => 3,
        'settings_permission_groups' => 3,
    ] as $table => $expected
) {
    check(
        $db->table($table)->where('client_id', $clientId)->countAllResults() === $expected,
        'Company has incomplete defaults: ' . $table,
    );
}
$owner = $db->table('users')->where('client_id', $clientId)->get()->getRowArray();
$permissions = service('roles')->permissions((int) $owner['id'], true);
check(
    count(array_filter($permissions)) ===
        count(
            array_filter(
                App\Services\Access\PermissionCatalog::definitions(),
                static fn (array $permission): bool => in_array(
                    $permission['module'],
                    service('modules')->permissionModules($clientId),
                    true,
                ),
            ),
        ),
    'Owner does not have full access.',
);
$invite = end($mailer->messages);
check(
    $invite['slug'] === 'auth.invite_user' &&
        $invite['to'] === 'ana@example.test' &&
        $invite['clientId'] === $clientId &&
        !str_contains($invite['data']['user_name'], '<b>'),
    'Owner was not invited safely.',
);

// Rejected input creates nothing, not even part of a company.
call(CompaniesController::class, 'store', ['name' => 'Second', 'owner_email' => 'ANA@example.test'] + $input);
call(CompaniesController::class, 'store', ['plan_id' => 9999, 'owner_email' => 'new@example.test'] + $input);
check(
    $db->table('clients')->countAllResults() === 1 && $db->table('users')->countAllResults() === 1,
    'Rejected company left records behind.',
);
call(CompaniesController::class, 'store', ['owner_email' => 'second@example.test'] + $input);
$second = $db->table('clients')->where('id !=', $clientId)->get()->getRowArray();
check($second['slug'] !== $company['slug'], 'Two companies share the identifier.');

// Edit and pages.
call(
    CompaniesController::class,
    'update',
    ['name' => 'Renamed', 'plan_id' => $planId, 'plan_start_date' => '2026-02-01', 'plan_end_date' => '2026-01-01'],
    [$clientId],
);
check(
    $db->table('clients')->where('id', $clientId)->get()->getRowArray()['name'] !== 'Renamed',
    'Plan ending before its start was accepted.',
);
call(
    CompaniesController::class,
    'update',
    ['name' => 'Renamed', 'plan_id' => $planId, 'plan_end_date' => '2020-01-01'],
    [$clientId],
);
check(
    $db->table('clients')->where('id', $clientId)->get()->getRowArray()['name'] === 'Renamed',
    'Company was not saved.',
);
$place = ['address' => 'Rua A, 1', 'postal_code' => '1000-001', 'city' => 'Lisboa', 'country' => 'Portugal'];
$details = $place + ['activity_code' => '68322', 'name' => 'Renamed', 'plan_id' => $planId, 'plan_end_date' => '2020-01-01'];
call(CompaniesController::class, 'update', $details, [$clientId]);
$saved = $db->table('clients')->where('id', $clientId)->get()->getRowArray();
check(array_intersect_key($saved, $details) == $details, 'Address or activity code was not saved.');
call(CompaniesController::class, 'update', ['activity_code' => '<b>'] + $details, [$clientId]);
service('validation')->reset();
check(
    $db->table('clients')->where('id', $clientId)->get()->getRowArray()['activity_code'] === '68322',
    'Invalid activity code was accepted.',
);

// The legal name and the tax number come from the platform. The company changes the rest.
$settingsOf = static fn (): array => $db
    ->table('settings_company')
    ->where('client_id', $clientId)
    ->get()
    ->getRowArray();
check($settingsOf()['company_name'] === 'Renamed', 'The new name did not reach the settings of the company.');
$db->table('settings_company')->where('client_id', $clientId)->update(['tax_number' => '500000000']);
call(CompaniesController::class, 'update', $details, [$clientId]);
check($settingsOf()['tax_number'] === '500000000', 'A tax number that was already there was lost.');
session()->remove('form');
check(str_contains(call(CompaniesController::class, 'show', [], [$clientId]), '500000000'), 'Tax number is not offered.');
call(CompaniesController::class, 'update', ['vat_number' => '501234567'] + $details, [$clientId]);
check($settingsOf()['tax_number'] === '501234567', 'The tax number did not reach the settings of the company.');
session()->set('auth', ['logged_in' => true, 'user' => ['id' => (int) $owner['id'], 'client_id' => $clientId, 'name' => 'Ana', 'email' => 'ana@example.test']]);
service('roles')->refreshSession((int) $owner['id']);
$post = [
    'company_name' => 'Hacked',
    'tax_number' => '999999999',
    'trade_name' => 'Shop',
    'language' => 'pt-PT',
    'timezone' => 'Europe/Lisbon',
    'currency_code' => 'EUR',
];
$request = request($post);
$request->setGlobal('request', $post);
service('validation')->reset();
$settingsPage = new App\Controllers\Settings\Company\CompanyController();
$settingsPage->initController($request, service('response'), service('logger'));
$settingsPage->update();
$own = $settingsOf();
check($own['trade_name'] === 'Shop', 'The company cannot change its other details.');
check(
    $own['company_name'] === 'Renamed' && $own['tax_number'] === '501234567',
    'The company changed its legal name or tax number.',
);

// The other details are the same on both sides, whoever saves them.
$clientOf = static fn (): array => $db->table('clients')->where('id', $clientId)->get()->getRowArray();
$saveOwn = static function (array $changes) use ($post): void {
    service('validation')->reset();
    $request = request($changes + $post);
    $request->setGlobal('request', $changes + $post);
    $controller = new App\Controllers\Settings\Company\CompanyController();
    $controller->initController($request, service('response'), service('logger'));
    $controller->update();
};
$saveOwn(['email' => 'own@example.test', 'phone' => '911', 'city' => 'Porto', 'country' => 'Portugal', 'activity_code' => '41000']);
$client = $clientOf();
check(
    [$client['email'], $client['phone'], $client['city'], $client['activity_code']] ===
        ['own@example.test', '911', 'Porto', '41000'],
    'The platform does not have what the company saved.',
);
check($client['name'] === 'Renamed' && $client['vat_number'] === '501234567', 'The company changed its identity.');
$saveOwn(['activity_code' => '<b>', 'city' => 'Faro']);
check($clientOf()['city'] === 'Porto', 'Invalid activity code was accepted from the company.');
service('validation')->reset();
$regional = ['trade_name' => 'Store', 'language' => 'en-GB', 'timezone' => 'Atlantic/Azores', 'currency_code' => 'USD'];
$fromPlatform = $regional + ['email' => 'platform@example.test', 'phone' => '', 'vat_number' => '501234567'] + $details;
call(CompaniesController::class, 'update', $fromPlatform, [$clientId]);
$own = $settingsOf();
check(
    array_intersect_key($own, $regional) == $regional && $own['email'] === 'platform@example.test' && !$own['phone'],
    'The company does not have what the platform saved.',
);
service('validation')->reset();
call(CompaniesController::class, 'update', ['currency_code' => 'XXX'] + $fromPlatform, [$clientId]);
check($settingsOf()['currency_code'] === 'USD', 'Unknown currency was accepted.');
service('validation')->reset();
session()->remove('form');
$pages = [
    call(CompaniesController::class, 'show', [], [$clientId]),
    call(App\Controllers\Settings\Company\CompanyController::class, 'index'),
];
foreach ($pages as $page) {
    foreach (['trade_name', 'activity_code', 'email', 'phone', 'address', 'postal_code', 'city', 'country', 'language'] as $name) {
        check(str_contains($page, 'name="' . $name . '"'), 'The two pages do not have the same fields: ' . $name);
    }
    check(str_contains($page, esc('platform@example.test', 'attr')) && str_contains($page, 'Rua A, 1'), 'Different values.');
}
check(str_contains($pages[0], 'name="vat_number"') && !str_contains($pages[1], 'name="vat_number"'), 'Wrong lock.');
$page = call(App\Controllers\Settings\Company\CompanyController::class, 'index');
check(
    str_contains($page, '501234567') && !preg_match('~name="(company_name|tax_number)"~', $page),
    'Name or tax number can still be typed.',
);
session()->remove(['auth', 'permissions']);
$invoiceForm = html_entity_decode(call(App\Controllers\Platform\BillingController::class, 'create', [], [$clientId]));
check(str_contains($invoiceForm, 'Rua A, 1, 1000-001 Lisboa, Portugal'), 'New invoice does not have the address.');
$listing = call(CompaniesController::class, 'index');
check(
    substr_count($listing, '/admin/companies/' . $clientId . '"') === 2 &&
        str_contains($listing, lang('Plan.state_read_only')),
    'Company listing is incomplete.',
);
check(
    !str_contains(
        call(CompaniesController::class, 'index', ['q' => 'Renamed']),
        '/admin/companies/' . $second['id'] . '"',
    ),
    'Company filter was ignored.',
);
check(
    str_contains(call(CompaniesController::class, 'show', [], [$clientId]), 'Ana &lt;b&gt;'),
    'Company page is missing the owner.',
);
throws(
    CodeIgniter\Exceptions\PageNotFoundException::class,
    static fn () => call(CompaniesController::class, 'show', [], [999]),
    'Unknown company was opened.',
);
throws(
    CodeIgniter\Exceptions\PageNotFoundException::class,
    static fn () => call(CompaniesController::class, 'invite', [], [(int) $second['id'], (int) $owner['id']]),
    'Owner of another company was invited.',
);

// Disabling a company ends the access of its users and only theirs.
$db->table('users')->update(['password' => password_hash('OwnerPassword1', PASSWORD_DEFAULT)]);
$signIn = static function (string $email): int {
    session()->remove(['auth', 'permissions']);
    service('response')->setStatusCode(200);

    return call(App\Controllers\Auth\AuthController::class, 'authenticate', [
        'email' => $email,
        'password' => 'OwnerPassword1',
    ])->getStatusCode();
};
check($signIn('ana@example.test') === 200, 'Owner cannot sign in.');
call(CompaniesController::class, 'status', ['status' => '0'], [$clientId]);
check(
    (new App\Filters\Auth\AuthFilter())->before(service('request')) !== null && !session('auth.logged_in'),
    'Signed-in user of a disabled company kept access.',
);
check($signIn('ana@example.test') === 403 && !session('auth.logged_in'), 'User of a disabled company signed in.');
check($signIn('second@example.test') === 200, 'Disabling a company blocked another one.');
call(CompaniesController::class, 'status', ['status' => '1'], [$clientId]);
check($signIn('ana@example.test') === 200, 'Enabled company is still blocked.');

$admins->update($adminId, ['status' => 0]);
check(
    $filter->before(service('request')) !== null && !session('platform_admin.id'),
    'Disabled administrator kept access.',
);
$keys = array_keys(require APPPATH . 'Language/pt/Platform.php');
foreach (config(Config\App::class)->supportedLocales as $locale) {
    check(
        array_keys(require APPPATH . "Language/{$locale}/Platform.php") === $keys,
        'Missing platform labels: ' . $locale,
    );
}

echo 'PASS: platform sign-in, company creation, invitation, plan changes and access of disabled companies.' . PHP_EOL;
ob_end_flush();
