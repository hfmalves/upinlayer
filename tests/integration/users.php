<?php

/** Run: php tests/integration/users.php. Uses only a separate in-memory SQLite database. */
declare(strict_types=1);

define('ENVIRONMENT', 'testing');
define('FCPATH', dirname(__DIR__, 2) . '/public/');
require dirname(__DIR__, 2) . '/app/Config/Paths.php';
$paths = new Config\Paths();
require $paths->systemDirectory . '/Boot.php';
CodeIgniter\Boot::bootConsole($paths);
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, (string) $error . PHP_EOL);
    exit(1);
});

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

// This file covers the base alone, whatever modules are installed.
Config\Services::injectMock('modules', new class () extends App\Modules\ModuleRegistry {
    public function all(): array
    {
        return [];
    }
});
$db = Config\Database::connect(
    ['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => 'um_', 'DBDebug' => true],
    false,
);
$db->query(
    'CREATE TABLE um_users (id INTEGER PRIMARY KEY AUTOINCREMENT, client_id INTEGER, name TEXT, email TEXT UNIQUE, phone TEXT, password TEXT, status INTEGER DEFAULT 1, two_factor_enabled INTEGER DEFAULT 0, email_verified_at TEXT, last_login_at TEXT, last_login_ip TEXT, login_attempts INTEGER DEFAULT 0, blocked_until TEXT, created_at TEXT, updated_at TEXT, deleted_at TEXT)',
);
$db->query(
    'CREATE TABLE um_roles (id INTEGER PRIMARY KEY, client_id INTEGER, name TEXT, slug TEXT, is_default INTEGER, deleted_at TEXT)',
);
$db->query('CREATE TABLE um_roles_users (user_id INTEGER, role_id INTEGER, created_at TEXT)');
$db->query(
    'CREATE TABLE um_settings_permission_groups (id INTEGER PRIMARY KEY, client_id INTEGER, name TEXT, description TEXT, is_active INTEGER, deleted_at TEXT)',
);
$db->query(
    'CREATE TABLE um_settings_user_groups (id INTEGER PRIMARY KEY AUTOINCREMENT, client_id INTEGER, user_id INTEGER, group_id INTEGER, created_at TEXT, updated_at TEXT, deleted_at TEXT, UNIQUE(client_id, user_id))',
);
$db->query(
    'CREATE TABLE um_settings_permissions (id INTEGER PRIMARY KEY, module TEXT, area TEXT, action TEXT, permission_key TEXT, name TEXT, sort_order INTEGER, is_active INTEGER, deleted_at TEXT)',
);
$db->query(
    'CREATE TABLE um_settings_permission_group_rules (id INTEGER PRIMARY KEY, client_id INTEGER, group_id INTEGER, permission_id INTEGER, allowed INTEGER, deleted_at TEXT)',
);
$db->query(
    'CREATE TABLE um_settings_user_permission_overrides (id INTEGER PRIMARY KEY AUTOINCREMENT, client_id INTEGER, user_id INTEGER, permission_id INTEGER, allowed INTEGER, created_at TEXT, deleted_at TEXT)',
);
$db->query('CREATE TABLE um_clients (id INTEGER PRIMARY KEY, status INTEGER, deleted_at TEXT)');
$db->query(
    'CREATE TABLE um_users_tokens (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, type TEXT, token TEXT, ' .
        'revoked INTEGER DEFAULT 0, expires_at TEXT)',
);
$db->table('clients')->insertBatch([['id' => 1, 'status' => 1], ['id' => 2, 'status' => 1]]);
$db->table('users')->insertBatch([
    [
        'id' => 1,
        'client_id' => 1,
        'name' => 'Admin',
        'email' => 'admin@example.test',
        'password' => 'SECRET',
        'status' => 1,
        'blocked_until' => null,
    ],
    [
        'id' => 2,
        'client_id' => 1,
        'name' => 'Reader',
        'email' => 'reader@example.test',
        'password' => 'SECRET',
        'status' => 0,
        'blocked_until' => date('Y-m-d H:i:s', time() + 3600),
    ],
    [
        'id' => 3,
        'client_id' => 2,
        'name' => 'Other',
        'email' => 'other@example.test',
        'password' => 'SECRET',
        'status' => 1,
        'blocked_until' => null,
    ],
]);
$db->table('roles')->insert(['id' => 1, 'client_id' => 1, 'name' => 'Viewer', 'slug' => 'viewer', 'is_default' => 1]);
$db->table('settings_permission_groups')->insertBatch([
    ['id' => 1, 'client_id' => 1, 'name' => 'Admin', 'description' => '', 'is_active' => 1],
    ['id' => 2, 'client_id' => 2, 'name' => 'Other tenant', 'description' => '', 'is_active' => 1],
    ['id' => 3, 'client_id' => 1, 'name' => 'Inactive', 'description' => '', 'is_active' => 0],
]);
$db->table('settings_user_groups')->insert(['client_id' => 1, 'user_id' => 1, 'group_id' => 1]);
$db->table('settings_permissions')->insert([
    'id' => 1,
    'module' => 'settings',
    'area' => 'users',
    'action' => 'view',
    'permission_key' => 'settings.users.view',
    'name' => 'View users',
    'sort_order' => 1,
    'is_active' => 1,
]);
$model = new App\Models\Settings\Users\UserManagementModel($db);
$list = $model->listingForClient(1);
check(
    count($list['data']) === 2 && $list['stats'] === ['total' => 2, 'active' => 1, 'blocked' => 1, 'no_group' => 1],
    'User listing or KPIs are incorrect.',
);
check(
    !str_contains(json_encode($list), 'SECRET') && !str_contains(json_encode($model->detailForClient(1, 1)), 'SECRET'),
    'Password exposed.',
);
check($model->userForClient(1, 3) === null, 'Other tenant user exposed.');
try {
    $model->assignGroup(1, 1, 2);
    throw new RuntimeException('Foreign group accepted.');
} catch (InvalidArgumentException) {
}
try {
    $model->assignGroup(1, 1, 3);
    throw new RuntimeException('Inactive group accepted.');
} catch (InvalidArgumentException) {
}
$model->saveOverrides(1, 1, [1 => '0']);
check($model->detailForClient(1, 1)['overrides'][1] === 0, 'Override not saved.');
try {
    $model->saveOverrides(1, 1, [999 => '1']);
    throw new RuntimeException('Unknown permission accepted.');
} catch (InvalidArgumentException) {
}
check($model->detailForClient(1, 1)['overrides'][1] === 0, 'Rejected permission save cleared existing overrides.');
$model->saveOverrides(1, 1, [1 => 'inherit']);
check($model->detailForClient(1, 1)['overrides'] === [], 'Inherit did not clear the exception.');
try {
    $model->saveProfile(1, 1, ['name' => 'Admin', 'email' => 'admin@example.test', 'status' => 0], 1);
    throw new RuntimeException('Self-disable accepted.');
} catch (InvalidArgumentException) {
}
$newId = $model->saveProfile(
    1,
    0,
    [
        'name' => 'New user',
        'email' => 'new@example.test',
        'phone' => '123',
        'status' => 1,
        'group_id' => 1,
        'password' => 'TestPassword123!',
    ],
    1,
);
$stored = $db->table('users')->where('id', $newId)->get()->getRowArray();
check(password_verify('TestPassword123!', $stored['password']), 'New password was not hashed.');
check(
    (int) $db->table('roles_users')->where('user_id', $newId)->get()->getRowArray()['role_id'] === 1,
    'Existing default role was not used.',
);
check($model->detailForClient(1, $newId)['group_id'] === 1, 'New user group missing.');
$minimalId = $model->saveProfile(1, 0, ['name' => 'Minimal', 'email' => 'minimal@example.test', 'status' => 1], 1);
$minimal = $db->table('users')->where('id', $minimalId)->get()->getRowArray();
check(
    $model->detailForClient(1, $minimalId)['group_id'] === 0 &&
        password_get_info($minimal['password'])['algo'] !== null &&
        !password_verify('', $minimal['password']),
    'User with only name and email was not created safely.',
);
$model->saveProfile(
    1,
    $minimalId,
    ['name' => 'Minimal', 'email' => 'minimal@example.test', 'status' => 1, 'group_id' => 1],
    1,
);
check($model->detailForClient(1, $minimalId)['group_id'] === 1, 'Group was not saved with the profile.');
try {
    $model->saveProfile(
        1,
        $minimalId,
        ['name' => 'Changed', 'email' => 'minimal@example.test', 'status' => 1, 'group_id' => 2],
        1,
    );
    throw new RuntimeException('Foreign group accepted with the profile.');
} catch (InvalidArgumentException) {
}
check($model->userForClient(1, $minimalId)['name'] === 'Minimal', 'Rejected group left a partial save.');
$model->setInitialPassword(1, $minimalId, 'InitialPassword1');
check(
    password_verify('InitialPassword1', $db->table('users')->where('id', $minimalId)->get()->getRowArray()['password']),
    'Initial password not saved.',
);
$db->table('users')
    ->where('id', $minimalId)
    ->update(['last_login_at' => date('Y-m-d H:i:s')]);
foreach ([[1, $minimalId], [1, 3]] as [$tenant, $target]) {
    try {
        $model->setInitialPassword($tenant, $target, 'AnotherPassword1');
        throw new RuntimeException('Password of an account in use or another company was replaced.');
    } catch (InvalidArgumentException) {
    }
}
$model->saveProfile(
    1,
    $newId,
    ['name' => 'Updated', 'email' => 'updated@example.test', 'phone' => '456', 'status' => 0],
    1,
);
check($model->userForClient(1, $newId)['status'] === 0, 'User update not saved.');
check(
    $db->table('users')->where('id', $newId)->get()->getRowArray()['password'] === $stored['password'],
    'Profile update changed the password.',
);
try {
    $model->saveProfile(1, 3, ['name' => 'Wrong tenant', 'email' => 'wrong@example.test', 'status' => 1], 1);
    throw new RuntimeException('Cross-tenant update accepted.');
} catch (InvalidArgumentException) {
}
$fakeRoles = new class () {
    public int $calls = 0;

    public function refreshSession(int $id): array
    {
        $this->calls++;

        return [];
    }
};
Config\Services::injectMock('roles', $fakeRoles);
CodeIgniter\Config\Factories::injectMock(
    'models',
    App\Models\Users\UsersModel::class,
    new App\Models\Users\UsersModel($db),
);
$auth = [
    'logged_in' => true,
    'user' => ['id' => 1, 'client_id' => 1, 'name' => 'Before', 'email' => 'admin@example.test'],
];
// The session is only accepted while its own token is open.
$db->table('users_tokens')->insert([
    'user_id' => 1,
    'type' => 'auth',
    'token' => hash('sha256', 'session-token'),
    'revoked' => 0,
    'expires_at' => date('Y-m-d H:i:s', time() + 3600),
]);
CodeIgniter\Config\Factories::injectMock(
    'models',
    App\Models\Users\UsersTokensModel::class,
    new App\Models\Users\UsersTokensModel($db),
);
$auth['token'] = 'session-token';
session()->set('auth', $auth);
$request = new CodeIgniter\HTTP\IncomingRequest(
    config(Config\App::class),
    new CodeIgniter\HTTP\URI('http://example.test/'),
    null,
    new CodeIgniter\HTTP\UserAgent(),
);
$request->setHeader('X-Requested-With', 'XMLHttpRequest');
$filter = new App\Filters\Auth\AuthFilter();
check($filter->before($request) === null && $fakeRoles->calls === 1, 'Access permissions were not refreshed.');
$db->table('clients')
    ->where('id', 1)
    ->update(['status' => 0]);
check(
    $filter->before($request)->getStatusCode() === 401 && !session('auth.logged_in'),
    'User of a disabled company retained access.',
);
$db->table('clients')
    ->where('id', 1)
    ->update(['status' => 1]);
session()->set('auth', $auth);
$db->table('users')
    ->where('id', 1)
    ->update(['status' => 0]);
check(
    $filter->before($request)->getStatusCode() === 401 && !session('auth.logged_in'),
    'Disabled user retained access.',
);
foreach (config(Config\App::class)->supportedLocales as $locale) {
    $labels = lang('Admin/UserAdmin.ui', [], $locale);
    check(
        is_array($labels) && isset($labels['users_title'], $labels['permission_help'], $labels['saved']),
        'Missing user labels: ' . $locale,
    );
}
echo 'PASS: user CRUD, tenant isolation, KPI counts, password protection, group/permission validation and session revocation.' .
    PHP_EOL;
