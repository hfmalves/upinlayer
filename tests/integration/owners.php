<?php

/** Run: php tests/integration/owners.php. The platform sees the people of a company and manages its owners. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\CompaniesController;
use App\Controllers\Platform\OwnersController;
use App\Models\Users\UsersTokensModel;
use App\Services\Platform\TenantProvisioner;

$mailer = new class () {
    public array $sent = [];

    public function send(string $to, string $slug, array $data = [], ?int $clientId = null): bool
    {
        $this->sent[] = $to . ' ' . $slug;

        return true;
    }
};
Config\Services::injectMock('emailTemplate', $mailer);
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$plan = $db->table('plans')->where('slug', 'starter')->get()->getRowArray();
$db->table('plans')->where('id', $plan['id'])->update(['max_users' => 4]);
$create = static fn (string $name): array => (new TenantProvisioner($db))->create(
    ['name' => $name, 'plan_id' => (int) $plan['id']],
    ['name' => $name . ' Owner', 'email' => strtolower($name) . '@example.test'],
);
$alfa = $create('Alfa');
$beta = $create('Beta');
$company = (int) $alfa['client_id'];
$first = (int) $alfa['user_id'];
$foreign = (int) $beta['user_id'];
session()->set('platform_admin', ['id' => 1, 'name' => 'Root', 'email' => 'root@example.test']);

$send = static function (string $method, array $arguments, array $input = []): array {
    service('validation')->reset();
    $request = request($input);
    $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    $controller = new OwnersController();
    $controller->initController($request, service('response'), service('logger'));

    return json_decode($controller->{$method}(...$arguments)->getJSON(), true);
};
$user = static fn (int $id): array => $db->table('users')->where('id', $id)->get()->getRowArray();
$byEmail = static fn (string $email): ?array => $db->table('users')->where('email', $email)->get()->getRowArray();
$group = static fn (string $code): int => (int) $db
    ->table('settings_permission_groups')
    ->where('client_id', $company)
    ->where('code', $code)
    ->get()
    ->getRowArray()['id'];
$owners = static fn (): array => array_map(
    'intval',
    array_column(model(App\Models\Clients\ClientsModel::class)->owners($company), 'id'),
);
$granted = static fn (int $id): int => count(array_filter(service('roles')->permissions($id, true)));
$ui = static fn (string $key): string => lang('Admin/UserAdmin.ui.' . $key);

// The last owner stays.
$edit = ['name' => 'Alfa Owner', 'email' => 'alfa@example.test', 'status' => '1'];
check($send('remove', [$company, $first])['message'] === $ui('last_owner'), 'The last owner was removed.');
check($send('update', [$company, $first], ['status' => '0'] + $edit)['message'] === $ui('last_owner'), 'Last disabled.');
check($owners() === [$first] && $user($first)['status'] == 1, 'A refused change was saved.');

// Add.
check(isset($send('store', [$company], ['name' => '', 'email' => 'x'])['errors']['name']), 'Empty name accepted.');
$answer = $send('store', [$company], ['name' => 'Other', 'email' => 'beta@example.test']);
check($answer['errors'] === ['email' => $ui('email_used')], 'An account of another company was taken.');
check($send('store', [$company], ['name' => 'Eva', 'email' => 'EVA@example.test'])['success'], 'Owner was not added.');
$eva = (int) $byEmail('eva@example.test')['id'];
check(in_array($eva, $owners(), true) && $granted($eva) === $granted($first), 'The new owner has no full access.');
check($mailer->sent === ['eva@example.test auth.invite_user'], 'The new owner was not invited.');
$answer = $send('store', [$company], ['name' => 'Eva', 'email' => 'eva@example.test']);
check($answer['errors'] === ['email' => $ui('already_owner')], 'Owner added twice.');

// Edit. A new address ends the sessions and the links of the previous one.
$tokens = model(UsersTokensModel::class);
$open = static fn (int $id): int => $db
    ->table('users_tokens')
    ->where('user_id', $id)
    ->where('revoked', 0)
    ->countAllResults();
$db->table('users')->where('id', $first)->update(['last_login_at' => date('Y-m-d H:i:s')]);
$tokens->insert(['user_id' => $first, 'token' => hash('sha256', 'open'), 'type' => 'auth', 'expires_at' => '2099-01-01']);
check($send('update', [$company, $first], ['phone' => '912'] + $edit)['success'], 'Owner was not saved.');
check($user($first)['phone'] === '912' && $open($first) === 1, 'Saving the phone closed the session.');
check($send('update', [$company, $first], ['email' => 'new@example.test'] + $edit)['success'], 'Email was not saved.');
check($user($first)['email'] === 'new@example.test' && $open($first) === 0, 'The old email keeps access.');
check(!$send('update', [$company, $first], ['email' => 'beta@example.test'] + $edit)['success'], 'Repeated email.');

// Remove, keeping some access or none, and make owner again.
check($send('remove', [$company, $eva], ['group_id' => $group('owner')])['success'] === false, 'Removed into owner.');
check($send('remove', [$company, $eva], ['group_id' => $group('viewer')])['success'], 'Owner was not removed.');
check($owners() === [$first] && $user($eva)['status'] == 1, 'The user should keep the account.');
check($granted($eva) > 0 && $granted($eva) < $granted($first), 'The removed owner kept full access.');
check($send('promote', [$company, $eva])['success'] && $granted($eva) === $granted($first), 'User was not promoted.');
check($send('remove', [$company, $eva], ['group_id' => '0'])['success'], 'Owner was not removed.');
check($user($eva)['status'] == 0 && $granted($eva) === 0 && $open($eva) === 0, 'The removed owner kept access.');
check($send('store', [$company], ['name' => 'Eva', 'email' => 'eva@example.test'])['success'], 'Could not come back.');
check($user($eva)['status'] == 1 && in_array($eva, $owners(), true), 'The user did not become owner again.');

// Users of other companies and the limit of the plan.
foreach (['update' => $edit, 'promote' => [], 'remove' => []] as $method => $input) {
    $answer = $send($method, [$company, $foreign], $input);
    check($answer['message'] === $ui('not_found'), 'User of another company was reached: ' . $method);
}
$send('store', [$company], ['name' => 'Three', 'email' => 'three@example.test']);
$send('store', [$company], ['name' => 'Four <b>', 'email' => 'four@example.test']);
$answer = $send('store', [$company], ['name' => 'Five', 'email' => 'five@example.test']);
check($answer['errors'] === ['email' => $ui('plan_limit')] && !$byEmail('five@example.test'), 'Plan limit ignored.');

// The page shows everyone, in every language.
$send('remove', [$company, $eva], ['group_id' => $group('viewer')]);
foreach (config(Config\App::class)->supportedLocales as $locale) {
    session()->set('locale', $locale);
    $page = call(CompaniesController::class, 'show', [], [$company]);
    check(!preg_match('~\b(Platform|UserAdmin)\.[a-z_]+~', $page), 'Missing text: ' . $locale);
    check(preg_match_all('~<tr\s+data-person\b~', $page) === 4, 'Someone is missing.');
    check(str_contains($page, 'eva@example.test') && !str_contains($page, 'beta@example.test'), 'Wrong people.');
    check(!str_contains($page, 'Four <b>'), 'Name is not escaped.');
}
check(
    $db->table('audit_logs')->where('entity', 'users')->where('client_id', $company)->countAllResults() > 5,
    'Changes of owners are not in the action log.',
);

echo 'PASS: people of a company, adding, changing and removing owners.' . PHP_EOL;
ob_end_flush();
