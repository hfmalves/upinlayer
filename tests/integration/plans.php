<?php

/** Run: php tests/integration/plans.php. End of the plan: notices, extra days and read-only access. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\PlansController;
use App\Filters\Auth\AuthFilter;
use App\Models\Users\UsersModel;
use App\Models\Users\UsersTokensModel;
use App\Services\Plans\PlanNotifier;
use App\Services\Plans\PlanStatus;
use App\Services\Platform\TenantProvisioner;

$mailer = new class () {
    public array $messages = [];
    public bool $works = true;

    public function send(
        $to,
        $slug,
        array $data = [],
        ?int $clientId = null,
        ?string $locale = null,
    ): bool {
        if ($this->works) {
            $this->messages[] = compact('to', 'slug', 'data', 'locale');
        }

        return $this->works;
    }
};
Config\Services::injectMock('emailTemplate', $mailer);
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
// The records of the modules are tested in limits.php.
$db->table('plan_modules')->emptyTable();
service('modules')->reset();
$planId = (int) $db->table('plans')->where('slug', 'starter')->get()->getRowArray()['id'];
$account = (new TenantProvisioner($db))->create(
    ['name' => 'First', 'plan_id' => $planId],
    ['name' => 'Ana <b>', 'email' => 'ana@example.test'],
);
$other = (new TenantProvisioner($db))->create(
    ['name' => 'Second', 'plan_id' => $planId],
    ['name' => 'Rui', 'email' => 'rui@example.test'],
);

// Every day around the end.
$expected = [
    '2026-06-14' => ['active', null],
    '2026-06-15' => ['ending', '2026-06-30:15'],
    '2026-06-26' => ['ending', '2026-06-30:15'],
    '2026-06-27' => ['ending', '2026-06-30:3'],
    '2026-06-29' => ['ending', '2026-06-30:1'],
    '2026-06-30' => ['ending', '2026-06-30:1'],
    '2026-07-01' => ['grace', '2026-06-30:grace'],
    '2026-07-07' => ['grace', '2026-06-30:grace'],
    '2026-07-08' => ['read_only', '2026-06-30:read_only'],
];
foreach ($expected as $today => [$state, $notice]) {
    $status = PlanStatus::of(['plan_end_date' => '2026-06-30'], $today);
    check($status->state === $state && $status->notice() === $notice, 'Wrong plan state on ' . $today);
}
check($status->readOnlyDate === '2026-07-08', 'Read-only date does not match the day it starts.');
check(PlanStatus::of(['plan_end_date' => null])->state === 'active', 'Company without an end date was limited.');

// Notices: once per stage, only to that company, and again after a renewal.
$endsOn = static fn (int $client, ?string $date) => $db
    ->table('clients')
    ->where('id', $client)
    ->update(['plan_end_date' => $date, 'locale' => 'en']);
$notifier = new PlanNotifier();
$endsOn($account['client_id'], '2026-06-30');
check($notifier->run('2026-06-01') === 0, 'Notice sent too early.');
$mailer->works = false;
check($notifier->run('2026-06-15') === 0, 'Failed email was counted.');
$mailer->works = true;
check($notifier->run('2026-06-16') === 1 && $notifier->run('2026-06-16') === 0, 'Notice was repeated or not retried.');
$message = $mailer->messages[0];
check(
    count($mailer->messages) === 1 &&
        $message['to'] === 'ana@example.test' &&
        $message['slug'] === 'plan.ending' &&
        $message['locale'] === 'en' &&
        $message['data']['end_date'] === '06/30/2026' &&
        !str_contains($message['data']['user_name'], '<b>'),
    'Notice has the wrong content.',
);
check($notifier->run('2026-07-02') === 1 && $notifier->run('2026-07-20') === 1, 'Notices after the end are missing.');
check(array_column($mailer->messages, 'slug') === ['plan.ending', 'plan.grace', 'plan.read_only'], 'Wrong notices.');
$endsOn($account['client_id'], '2026-12-31');
check($notifier->run('2026-12-30') === 1, 'Renewed plan was not announced again.');
foreach (['ending', 'grace', 'read_only'] as $state) {
    check(
        $db->table('email_templates')->where('slug', 'plan.' . $state)->countAllResults() === 6,
        'Notice is not translated: ' . $state,
    );
}

// Access: everything until the last extra day, then only reading.
$token = bin2hex(random_bytes(16));
model(UsersTokensModel::class)->insert([
    'user_id' => $account['user_id'],
    'token' => hash('sha256', $token),
    'type' => 'auth',
    'expires_at' => date('Y-m-d H:i:s', time() + 3600),
]);
session()->set('auth', [
    'logged_in' => true,
    'token' => $token,
    'user' => ['id' => $account['user_id'], 'client_id' => $account['client_id'], 'name' => 'Ana', 'email' => 'x'],
]);
$filter = new AuthFilter();
$ask = static function (string $method, bool $ajax = true) use ($filter) {
    $request = request()->withMethod($method);
    if ($ajax) {
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    }
    Config\Services::injectMock('request', $request);

    return $filter->before($request);
};
$endsOn($account['client_id'], date('Y-m-d', strtotime('-7 days')));
check($ask('POST') === null, 'Company was limited during the extra days.');
$endsOn($account['client_id'], date('Y-m-d', strtotime('-8 days')));
check($ask('GET') === null, 'Company cannot read its data.');
foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
    $response = $ask($method);
    check($response !== null && $response->getStatusCode() === 403, 'Change accepted after the plan ended: ' . $method);
}
check(!empty(json_decode($response->getBody(), true)['csrfToken']), 'Refusal does not return the next form token.');
check($ask('POST', false)->getStatusCode() === 302, 'Form was not sent back.');
$endsOn($account['client_id'], null);
$endsOn($other['client_id'], '2020-01-01');
check($ask('POST') === null, 'Company was limited by the plan of another one.');

// The notice on screen.
$render = static function (?string $end) use ($endsOn, $account): string {
    $endsOn($account['client_id'], $end);
    request();
    $context = (new App\Services\VanillaNavigation())->context();

    return view('layouts/partials/plan_notice', $context, ['saveData' => false]);
};
service('roles')->refreshSession($account['user_id']);

check(!str_contains($render(null), 'alert'), 'Notice shown without an end date.');
check(str_contains($render(date('Y-m-d', strtotime('+2 days'))), 'alert-warning'), 'Warning is not shown.');
check(str_contains($render('2020-01-01'), 'alert-danger'), 'Read-only notice is not shown.');
$auth = session('auth');
$auth['permissions'] = [];
session()->set('auth', $auth);
check(!str_contains($render(date('Y-m-d', strtotime('+2 days'))), 'alert'), 'Warning shown to someone who does not see the plan.');

// Prices and limits edited by the platform.
session()->remove('auth');
service('audit')->actAs('platform', 1, 'Boss');
$plan = static fn () => $db->table('plans')->where('id', $planId)->get()->getRowArray();
$form = [
    'name' => 'Starter',
    'description' => '',
    'price_monthly' => '12.5',
    'price_yearly' => '120',
    'currency' => 'usd',
    'max_users' => '1',
    'max_storage_mb' => '0',
    'has_automation' => '1',
    'is_active' => '1',
];
$savePlan = static function (array $changes = []) use ($form, $planId): string {
    session()->remove(['error', 'success']);
    service('validation')->reset();
    call(PlansController::class, 'save', array_merge($form, $changes), [$planId]);

    return (string) (session('error') ?: session('success'));
};
$before = $plan();
$invalid = [
    ['name' => ''],
    ['price_monthly' => '-1'],
    ['price_monthly' => '1e3'],
    ['price_yearly' => '12,5'],
    ['currency' => 'EURO'],
    ['max_users' => '-5'],
    ['max_storage_mb' => '2.5'],
];
foreach ($invalid as $changes) {
    $savePlan($changes);
    check(
        $plan() === $before && session('error') !== null && !session('success'),
        'Invalid plan was accepted: ' . json_encode($changes),
    );
}
check($savePlan() === lang('Platform.saved'), 'Plan was not saved.');
$after = $plan();
check(
    (float) $after['price_monthly'] === 12.5 &&
        $after['currency'] === 'USD' &&
        (int) $after['max_users'] === 1 &&
        (int) $after['has_automation'] === 1 &&
        $after['slug'] === $before['slug'],
    'Plan was saved with the wrong values.',
);
$log = $db->table('audit_logs')->where('entity', 'plans')->orderBy('id', 'DESC')->get()->getRowArray();
$changes = json_decode($log['changes'], true);
check($changes['price_monthly'] === ['29.00', '12.50'] && !isset($changes['name']), 'Plan change was not recorded.');
model(UsersModel::class)->insert([
    'client_id' => $account['client_id'],
    'name' => 'Extra',
    'email' => 'extra@example.test',
    'password' => 'x',
    'status' => 1,
]);
check(str_contains($savePlan(), lang('Platform.over_limit', [1])), 'Companies above the new limit were not reported.');
$db->table('plans')
    ->where('id !=', $planId)
    ->update(['is_active' => 0]);
$savePlan(['is_active' => '0']);
check((int) $plan()['is_active'] === 1, 'The last available plan was withdrawn.');

// The pages save in the background: the answer has the message, the page and a new token.
$ajax = static function (array $input) use ($planId): CodeIgniter\HTTP\ResponseInterface {
    service('validation')->reset();
    session()->remove(['error', 'success']);
    $request = request($input);
    $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    $controller = new PlansController();
    $controller->initController($request, service('response'), service('logger'));

    return $controller->save($planId);
};
$response = $ajax($form);
$answer = json_decode($response->getJSON(), true);
check(
    $response->getStatusCode() === 200 &&
        $answer['success'] === true &&
        str_ends_with($answer['url'], '/admin/plans/' . $planId) &&
        !empty($answer['csrfToken']) &&
        !session('success'),
    'Background save has the wrong answer.',
);
$response = $ajax(['name' => ''] + $form);
$answer = json_decode($response->getJSON(), true);
check(
    $response->getStatusCode() === 422 && $answer['success'] === false && $answer['message'] !== '' && !session('error'),
    'Background refusal has the wrong answer.',
);
service('response')->setStatusCode(200);
check(str_contains(call(PlansController::class, 'edit', [], [$planId]), 'value="12.5'), 'Plan page is incomplete.');
check(str_contains(call(PlansController::class, 'index'), '/admin/plans/' . $planId), 'Plan listing is incomplete.');

echo 'PASS: plan states, notices, extra days, read-only access and plan editing.' . PHP_EOL;
ob_end_flush();
