<?php

/** Run: php tests/integration/access.php. Who can change the access of whom. */
require __DIR__ . '/_boot.php';

use App\Controllers\Settings\Permissions\PermissionGroupsController;
use App\Controllers\Settings\Users\UsersController;
use App\Models\Settings\Users\UserManagementModel;
use App\Models\Users\UsersTokensModel;
use App\Services\Platform\TenantProvisioner;

$mailer = new class () {
    public function send($to, $slug, array $data = [], ?int $clientId = null): bool
    {
        return true;
    }
};
Config\Services::injectMock('emailTemplate', $mailer);
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$plan = (int) $db->table('plans')->where('slug', 'starter')->get()->getRowArray()['id'];
$db->table('plans')->where('id', $plan)->update(['max_users' => 0]);
$account = (new TenantProvisioner($db))->create(
    ['name' => 'First', 'plan_id' => $plan],
    ['name' => 'Owner', 'email' => 'owner@example.test'],
);
$company = $account['client_id'];
$owner = $account['user_id'];
$groups = array_map(
    'intval',
    array_column(
        $db->table('settings_permission_groups')->where('client_id', $company)->get()->getResultArray(),
        'id',
        'code',
    ),
);
$permissions = array_map(
    'intval',
    array_column($db->table('settings_permissions')->get()->getResultArray(), 'id', 'permission_key'),
);
$users = new UserManagementModel();
$create = static function (string $name, ?int $group) use ($users, $company, $owner): int {
    $id = $users->saveProfile($company, 0, ['name' => $name, 'email' => "{$name}@example.test", 'status' => 1], $owner);
    if ($group !== null) {
        $users->assignGroup($company, $id, $group);
    }

    return $id;
};
$signIn = static function (int $userId) use ($company): void {
    $token = bin2hex(random_bytes(16));
    model(UsersTokensModel::class)->insert([
        'user_id' => $userId,
        'token' => hash('sha256', $token),
        'type' => 'auth',
        'expires_at' => date('Y-m-d H:i:s', time() + 3600),
    ]);
    session()->set('auth', [
        'logged_in' => true,
        'token' => $token,
        'user' => ['id' => $userId, 'client_id' => $company, 'name' => 'User', 'email' => 'x'],
    ]);
    service('roles')->refreshSession($userId);
};
$send = static function (string $method, int $id, array $input): int {
    service('response')->setStatusCode(200);
    $request = request()->setBody(json_encode($input));
    $request->setHeader('Content-Type', 'application/json');
    $controller = new UsersController();
    $controller->initController($request, service('response'), service('logger'));

    return $controller->{$method}($id)->getStatusCode();
};
$assign = static fn (int $id, int $group): int => $send('updateGroup', $id, ['group_id' => $group]);
$override = static fn (int $id, array $choices): int => $send('saveOverrides', $id, ['overrides' => $choices]);
$profile = static fn (int $id, array $input): int => $send(
    'update',
    $id,
    $input + ['name' => 'Name', 'email' => "changed{$id}@example.test", 'status' => 1],
);
$groupOf = static fn (int $id): int => (int) $db
    ->table('settings_user_groups')
    ->where('user_id', $id)
    ->get()
    ->getRowArray()['group_id'];
$can = static fn (int $id, string $key): bool => !empty(service('roles')->permissions($id, true)[$key]);
$rules = static fn (int $group, array $keys) => call(
    PermissionGroupsController::class,
    'saveRules',
    ['permissions' => array_map(static fn (string $key): int => $permissions[$key], $keys)],
    [$group],
);
$active = static fn (int $group): bool => (bool) $db
    ->table('settings_permission_groups')
    ->where('id', $group)
    ->get()
    ->getRowArray()['is_active'];

// Someone who only manages users, and nothing else.
$signIn($owner);
call(PermissionGroupsController::class, 'store', ['name' => 'Support']);
$support = (int) $db->table('settings_permission_groups')->where('code', 'support')->get()->getRowArray()['id'];
$supportKeys = ['settings.users.view', 'settings.users.update', 'settings.permissions.view', 'settings.permissions.update'];
$rules($support, $supportKeys);
$manager = $create('manager', $support);
$administrator = $create('administrator', $groups['administrator']);
$colleague = $create('colleague', $support);
$secondOwner = $create('second', $groups['owner']);
check($can($manager, 'settings.users.update') && !$can($manager, 'settings.company.update'), 'Group was not prepared.');

// Nobody raises their own access.
$signIn($manager);
$companyUpdate = $permissions['settings.company.update'];
check($override($manager, [$companyUpdate => '1']) === 422, 'User gave permissions to themselves.');
check($assign($manager, $groups['administrator']) === 422, 'User changed their own group.');
check(
    $profile($manager, ['group_id' => $groups['administrator']]) === 422 && $groupOf($manager) === $support,
    'User changed their own group from the profile.',
);
check($profile($manager, ['group_id' => $support]) === 200, 'User cannot edit their own data.');
$rules($support, [...$supportKeys, 'settings.company.update']);
check(!$can($manager, 'settings.company.update'), 'User raised the permissions of their own group.');

// Nor through someone else, nor by taking over an account with more access.
check($override($colleague, [$companyUpdate => '1']) === 422, 'User gave a permission they do not have.');
check($override($colleague, [$permissions['settings.users.update'] => '0']) === 200, 'Allowed change was refused.');
check($assign($colleague, $groups['administrator']) === 422, 'User gave a group with more access than theirs.');
check($profile($administrator, []) === 422, 'User changed the email of an account with more access.');
check(
    $send('setPassword', $administrator, ['password' => 'TakenOver-2026']) === 422,
    'User set the password of an account with more access.',
);
$rules($groups['viewer'], ['settings.company.update']);
check(
    !$db
        ->table('settings_permission_group_rules')
        ->where('group_id', $groups['viewer'])
        ->where('permission_id', $companyUpdate)
        ->where('allowed', 1)
        ->countAllResults(),
    'User gave another group a permission they do not have.',
);

// Owners: only another owner manages them and nothing can limit them.
$signIn($administrator);
check($can($administrator, 'settings.company.update'), 'Administrator was not prepared.');
check($profile($owner, ['status' => 0]) === 422, 'Administrator disabled the owner.');
check($assign($owner, $groups['viewer']) === 422, 'Administrator removed the owner.');
check($assign($colleague, $groups['owner']) === 422, 'Administrator created an owner.');
check($override($owner, [$companyUpdate => '0']) === 422, 'Administrator limited the owner.');
check($assign($colleague, $groups['viewer']) === 200, 'Administrator cannot manage users.');
$signIn($owner);
$rules($groups['owner'], []);
call(PermissionGroupsController::class, 'update', ['name' => 'Titular'], [$groups['owner']]);
check($active($groups['owner']), 'Owner group was deactivated.');
check($profile($owner, ['status' => 0]) === 422, 'Owner disabled their own account.');
check($assign($owner, $groups['viewer']) === 422, 'Owner left the company without an owner.');
check($override($secondOwner, [$companyUpdate => '0']) === 422, 'Permissions of an owner were limited.');
// Data saved before these rules existed does not lock the owner out either.
$db->table('settings_permission_group_rules')->where('group_id', $groups['owner'])->update(['allowed' => 0]);
$db->table('settings_permission_groups')->where('id', $groups['owner'])->update(['is_active' => 0]);
check($can($owner, 'settings.company.update'), 'Owner can be locked out of the company.');
call(PermissionGroupsController::class, 'update', ['name' => 'Titular', 'is_active' => 1], [$groups['owner']]);
check($active($groups['owner']), 'Owner group cannot be activated again.');
check($assign($secondOwner, $groups['viewer']) === 200, 'Owner cannot manage another owner.');

// A deactivated group gives no access.
check($can($manager, 'settings.users.view'), 'Group was not prepared.');
call(PermissionGroupsController::class, 'update', ['name' => 'Support'], [$support]);
check(!$active($support) && !$can($manager, 'settings.users.view'), 'Deactivated group still gives permissions.');
call(PermissionGroupsController::class, 'update', ['name' => 'Support', 'is_active' => 1], [$support]);
check($can($manager, 'settings.users.view'), 'Activated group does not give permissions.');

// A permission taken away counts on the very next request.
$filter = new App\Filters\Auth\AuthPermissionFilter();
$signIn($manager);
check($filter->before(request(), ['settings.users.update']) === null, 'Allowed area was refused.');
$db->table('settings_permission_group_rules')->where('group_id', $support)->update(['allowed' => 0]);
check($filter->before(request(), ['settings.users.update']) !== null, 'Removed permission still opened the area.');

echo 'PASS: own access, access given to others, protected owners and deactivated groups.' . PHP_EOL;
ob_end_flush();
