<?php

/** Run: php tests/integration/permission_catalog.php. Uses only a separate in-memory SQLite database. */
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
    ['DBDriver' => 'SQLite3', 'database' => ':memory:', 'DBPrefix' => 'pc_', 'DBDebug' => true],
    false,
);
$db->query(
    'CREATE TABLE pc_settings_permissions (id INTEGER PRIMARY KEY AUTOINCREMENT, module TEXT, area TEXT, action TEXT, permission_key TEXT UNIQUE, name TEXT, description TEXT, sort_order INTEGER, is_active INTEGER, created_at TEXT, updated_at TEXT, deleted_at TEXT)',
);
$db->query(
    'CREATE TABLE pc_settings_permission_groups (id INTEGER PRIMARY KEY, client_id INTEGER, code TEXT, is_system INTEGER, deleted_at TEXT)',
);
$db->query(
    'CREATE TABLE pc_settings_permission_group_rules (id INTEGER PRIMARY KEY AUTOINCREMENT, client_id INTEGER, group_id INTEGER, permission_id INTEGER, allowed INTEGER, created_at TEXT, updated_at TEXT, UNIQUE(group_id,permission_id))',
);
$db->table('settings_permission_groups')->insertBatch([
    ['id' => 1, 'client_id' => 1, 'code' => 'administrator', 'is_system' => 1],
    ['id' => 2, 'client_id' => 1, 'code' => 'viewer', 'is_system' => 1],
    ['id' => 3, 'client_id' => 2, 'code' => 'administrator', 'is_system' => 1],
    ['id' => 4, 'client_id' => 1, 'code' => 'custom', 'is_system' => 0],
]);
$db->table('settings_permissions')->insert([
    'id' => 1,
    'module' => 'dashboard',
    'area' => null,
    'action' => 'view',
    'permission_key' => 'dashboard.view',
    'name' => 'Dashboard',
    'is_active' => 1,
]);
$db->table('settings_permission_group_rules')->insert([
    'client_id' => 1,
    'group_id' => 1,
    'permission_id' => 1,
    'allowed' => 0,
]);
$sync = new App\Services\Access\PermissionCatalogSync($db);
$sync->sync();
$definitions = App\Services\Access\PermissionCatalog::definitions();
check(
    count($definitions) === 18 && $db->table('settings_permissions')->countAllResults() === 18,
    'Current modules are missing from the permission catalog.',
);
check(
    $db
        ->table('settings_permission_group_rules')
        ->where('group_id', 1)
        ->where('permission_id', 1)
        ->get()
        ->getRowArray()['allowed'] === 0,
    'An explicit deny was overwritten.',
);
$viewId = $db->table('settings_permissions')->where('permission_key', 'settings.users.view')->get()->getRowArray()[
    'id'
];
$updateId = $db->table('settings_permissions')->where('permission_key', 'settings.users.update')->get()->getRowArray()[
    'id'
];
check(
    $db
        ->table('settings_permission_group_rules')
        ->where('group_id', 2)
        ->where('permission_id', $viewId)
        ->get()
        ->getRowArray()['allowed'] === 1,
    'Viewer did not receive view access.',
);
check(
    $db
        ->table('settings_permission_group_rules')
        ->where('group_id', 2)
        ->where('permission_id', $updateId)
        ->get()
        ->getRowArray()['allowed'] === 0,
    'Viewer received write access.',
);
check(
    $db
        ->table('settings_permission_group_rules')
        ->where('group_id', 4)
        ->where('permission_id', $viewId)
        ->get()
        ->getRowArray()['allowed'] === 0,
    'Custom group received an unsolicited grant.',
);
$db->table('settings_permission_group_rules')
    ->where('group_id', 1)
    ->where('permission_id', $updateId)
    ->update(['allowed' => 0]);
$count = $db->table('settings_permission_group_rules')->countAllResults();
$sync->sync();
check($db->table('settings_permission_group_rules')->countAllResults() === $count, 'Repeated sync duplicated rules.');
check(
    $db
        ->table('settings_permission_group_rules')
        ->where('group_id', 1)
        ->where('permission_id', $updateId)
        ->get()
        ->getRowArray()['allowed'] === 0,
    'Repeated sync reset a customized rule.',
);
$keys = array_column($definitions, 'permission_key');
check(count($keys) === count(array_unique($keys)), 'Duplicate permission keys.');
check(
    in_array('dashboard.view', $keys, true) &&
        in_array('settings.company.view', $keys, true) &&
        in_array('settings.users.update', $keys, true),
    'Base module keys are missing.',
);
check(
    !in_array('products.view', $keys, true) && !in_array('orders.view', $keys, true),
    'Commerce permissions remain in the base.',
);
$ordered = App\Services\Access\PermissionCatalog::ordered([
    ['id' => 1, 'module' => 'settings', 'permission_key' => 'settings.users.view', 'sort_order' => 1],
    ['id' => 2, 'module' => 'dashboard', 'permission_key' => 'dashboard.view', 'sort_order' => 999],
]);
check(array_column($ordered, 'module') === ['dashboard', 'settings'], 'Permission sections ignored sidebar order.');
$reflection = new ReflectionClass(App\Controllers\Settings\Permissions\PermissionGroupsController::class);
$controller = $reflection->newInstanceWithoutConstructor();
$grouped = $reflection
    ->getMethod('groupPermissions')
    ->invoke($controller, $db->table('settings_permissions')->orderBy('id')->get()->getResultArray());
check(array_keys($grouped) === ['dashboard', 'settings'], 'Group page ignored sidebar order.');
check($grouped['settings']['name'] === lang('Admin/Menu.settings'), 'Module title was not translated.');
check(count($grouped['settings']['rows']['users']['actions']) === 4, 'Group actions were not arranged in module rows.');
echo 'PASS: 18 base permissions, safe defaults, preserved grants/denies and repeatable synchronization.' . PHP_EOL;
