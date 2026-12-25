<?php

/** Run: php tests/integration/support.php. The platform sees a company to help it, without changing anything. */
require __DIR__ . '/_boot.php';

use App\Controllers\Auth\AuthController;
use App\Controllers\Platform\AuthController as PlatformAuthController;
use App\Controllers\Platform\CompaniesController;
use App\Controllers\Platform\SupportController;
use App\Controllers\Settings\Audit\AuditController;
use App\Filters\Auth\AuthFilter;
use App\Models\Platform\PlatformAdminsModel;
use App\Models\Users\UsersTokensModel;
use App\Services\Platform\TenantProvisioner;

$sessionConfig = config(Config\Session::class);
$session = new CodeIgniter\Test\Mock\MockSession(
    new CodeIgniter\Session\Handlers\ArrayHandler($sessionConfig, '127.0.0.1'),
    $sessionConfig,
);
$session->setLogger(service('logger'));
Config\Services::injectMock('session', $session);
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$plan = (int) $db->table('plans')->where('slug', 'starter')->get()->getRowArray()['id'];
$create = static fn (string $name): array => (new TenantProvisioner($db))->create(
    ['name' => $name, 'plan_id' => $plan],
    ['name' => $name . ' Owner', 'email' => strtolower($name) . '@example.test'],
);
$alfa = $create('Alfa');
$beta = $create('Beta');
$admins = model(PlatformAdminsModel::class);
$adminId = $admins->savePassword('boss@example.test', 'Boss', 'PlatformPass123');
$signInAdmin = static function () use ($admins, $adminId): void {
    $admin = $admins->find($adminId);
    session()->set('platform_admin', [
        'id' => $adminId,
        'name' => 'Boss',
        'email' => 'boss@example.test',
        'key' => $admins->sessionKey($admin),
    ]);
};
$signInAdmin();

$send = static function (int $clientId, string $reason = 'Ticket 12'): array {
    service('validation')->reset();
    $request = request(['reason' => $reason]);
    $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    $controller = new SupportController();
    $controller->initController($request, service('response'), service('logger'));

    return json_decode($controller->store($clientId)->getJSON(), true);
};
$ask = static function (string $method = 'GET', bool $ajax = true) {
    $request = request()->withMethod($method);
    if ($ajax) {
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    }
    Config\Services::injectMock('request', $request);

    return (new AuthFilter())->before($request);
};
$logs = static fn (): array => $db
    ->table('audit_logs')
    ->whereIn('action', ['support_started', 'support_ended'])
    ->orderBy('id')
    ->get()
    ->getResultArray();
$ownerBefore = $db->table('users')->where('id', $alfa['user_id'])->get()->getRowArray();

// Entering needs a reason, an active company and an active owner.
check(isset($send($alfa['client_id'], ' ')['errors']['reason']), 'Entered without a reason.');
check(isset($send($alfa['client_id'], str_repeat('x', 201))['errors']['reason']), 'Long reason accepted.');
$db->table('clients')->where('id', $alfa['client_id'])->update(['status' => 0]);
check($send($alfa['client_id'])['message'] === lang('Support.company_off'), 'Entered a company that is off.');
$db->table('clients')->where('id', $alfa['client_id'])->update(['status' => 1]);
$db->table('users')->where('id', $alfa['user_id'])->update(['status' => 0]);
check($send($alfa['client_id'])['message'] === lang('Support.no_owner'), 'Entered without an owner.');
$db->table('users')->where('id', $alfa['user_id'])->update(['status' => 1]);
check(!session('auth') && !session('support') && $logs() === [], 'A refused entry left something open.');

// Inside: the company of the address, a new session id, and only reading.
$session->didRegenerate = false;
$answer = $send($alfa['client_id']);
check($answer['success'] && str_ends_with($answer['url'], 'dashboard') && $session->didRegenerate, 'Did not enter.');
check(current_tenant_id() === $alfa['client_id'] && auth_can('settings.users.view'), 'Wrong company or access.');
check($ask() === null, 'Support cannot see the company.');
foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
    $response = $ask($method);
    check($response !== null && $response->getStatusCode() === 403, 'Support changed something: ' . $method);
}
check(json_decode($response->getBody(), true)['message'] === lang('Support.only_reading'), 'Wrong explanation.');
service('response')->setStatusCode(200);
$ownerAfter = $db->table('users')->where('id', $alfa['user_id'])->get()->getRowArray();
$ownerBefore['updated_at'] = $ownerAfter['updated_at'];
check($ownerAfter === $ownerBefore, 'The account of the owner was changed, or looks like it signed in.');

// Every address that changes something passes by the filter tested above.
$routes = Config\Services::routes(false);
$routes->loadRoutes();
foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $verb) {
    $routes->setHTTPVerb($verb);
    foreach (array_keys($routes->getRoutes($verb)) as $route) {
        if (preg_match('~^(admin|auth)(/|$)~', $route)) {
            continue;
        }
        $handler = $routes->getRoutes($verb)[$route];
        if (is_string($handler) && str_starts_with(ltrim($handler, '\\'), 'Modules\\')) {
            // ModuleFilter runs the session filter for every controller of a module.
            check(in_array('modules', config(Config\Filters::class)->globals['before'], true), 'Modules are not protected.');
            continue;
        }
        $filters = (array) $routes->getFiltersForRoute($route, $verb);
        check(in_array('auth', $filters, true), 'Address without the session filter: ' . $route);
    }
}

// The log says who really entered, and the company sees when and why.
$log = $logs()[0];
check(
    $log['actor_type'] === 'platform' &&
        (int) $log['actor_id'] === $adminId &&
        $log['actor_name'] === 'Boss' &&
        (int) $log['client_id'] === $alfa['client_id'] &&
        json_decode($log['changes'], true)['reason'][1] === 'Ticket 12',
    'The entry was not recorded.',
);
service('audit')->record('update', 'users', 1);
$last = $db->table('audit_logs')->orderBy('id', 'DESC')->get()->getRowArray();
check($last['actor_type'] === 'platform', 'An action of support has the name of the owner.');
foreach (config(Config\App::class)->supportedLocales as $locale) {
    session()->set('locale', $locale);
    $html = call(AuditController::class, 'index');
    check(!preg_match('~\b(Support|Audit)\.[a-z_]+~', $html), 'Missing text: ' . $locale);
    check(
        str_contains($html, 'Ticket 12') && str_contains($html, lang('Support.leave')) && !str_contains($html, 'Boss'),
        'The company does not see the entry, or the page has no way out: ' . $locale,
    );
    $page = call(CompaniesController::class, 'show', [], [$alfa['client_id']]);
    check(!preg_match('~\bSupport\.[a-z_]+~', $page) && str_contains($page, 'id="support-modal"'), 'No button.');
}
session()->remove('locale');

// Changing company closes the first one, and leaving goes back to the platform.
$first = session('auth.token');
$tokens = model(UsersTokensModel::class);
check($send($beta['client_id'])['success'] && current_tenant_id() === $beta['client_id'], 'Did not change company.');
check(!$tokens->sessionIsOpen($alfa['user_id'], $first), 'The first company stayed open.');
$second = session('auth.token');
$response = call(AuthController::class, 'logout');
check(str_ends_with($response->getHeaderLine('Location'), 'admin/companies/' . $beta['client_id']), 'Wrong way out.');
check(!session('auth') && !session('support') && session('platform_admin.id') === $adminId, 'Wrong session closed.');
check(!$tokens->sessionIsOpen($beta['user_id'], $second), 'The access can still be used.');
$actions = array_column($logs(), 'action');
check($actions === ['support_started', 'support_ended', 'support_started', 'support_ended'], 'Exits not recorded.');

// It ends by itself: time, administrator turned off, new password, or leaving the platform.
$ends = [
    'time' => static fn () => session()->set('support', ['expires' => time() - 1] + session('support')),
    'token' => static fn () => $db->table('users_tokens')->where('id >', 0)->update(['revoked' => 1]),
    'platform session' => static fn () => session()->remove('platform_admin'),
    'administrator' => static fn () => $admins->update($adminId, ['status' => 0]),
    'password' => static fn () => $admins->savePassword('boss@example.test', 'Boss', 'Another-pass-456'),
];
foreach ($ends as $case => $change) {
    $admins->update($adminId, ['status' => 1]);
    $signInAdmin();
    check($send($alfa['client_id'])['success'] && $ask() === null, 'Did not enter again: ' . $case);
    $change();
    check($ask()?->getStatusCode() === 401 && !session('auth') && !session('support'), 'Still inside: ' . $case);
    service('response')->setStatusCode(200);
}
$signInAdmin();
$send($alfa['client_id']);
call(PlatformAuthController::class, 'logout');
check(!session('auth') && !session('support') && !session('platform_admin'), 'Leaving the platform left it open.');

echo "PASS: support access\n";
