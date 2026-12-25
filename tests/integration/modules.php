<?php

/** Run: php tests/integration/modules.php. Generates a module in a temporary folder and enables it by plan. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\PlansController;
use App\Models\Settings\Users\UserManagementModel;
use App\Modules\ModuleGenerator;
use App\Services\Access\PermissionCatalogSync;
use App\Services\Platform\TenantProvisioner;
use CodeIgniter\Exceptions\PageNotFoundException;

$root = sys_get_temp_dir() . '/base-modules-' . bin2hex(random_bytes(6));
mkdir($root);
register_shutdown_function(static function () use ($root): void {
    foreach (
        new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        ) as $entry
    ) {
        $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
    }
    rmdir($root);
});
$generator = new ModuleGenerator();
foreach (['lower', 'With Space', '../Escape', 'Settings', 'Admin'] as $invalid) {
    throws(
        InvalidArgumentException::class,
        static fn () => $generator->create($invalid, $root),
        'Invalid module name accepted: ' . $invalid,
    );
}
$files = $generator->create('ZzWorkOrders', $root);
throws(
    InvalidArgumentException::class,
    static fn () => $generator->create('ZzWorkOrders', $root),
    'An existing module was overwritten.',
);
foreach ($files as $file) {
    check(
        !preg_match('~\{(Name|key|path)\}~', file_get_contents("$root/ZzWorkOrders/$file")),
        'Unfilled value in ' . $file,
    );
}

// Companies that existed before the module was installed.
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
// The base is tested without modules.
$db->table('plan_modules')->emptyTable();
service('modules')->reset();
$plans = array_column($db->table('plans')->get()->getResultArray(), 'id', 'slug');
$provisioner = new TenantProvisioner($db);
$first = $provisioner->create(
    ['name' => 'First', 'plan_id' => $plans['free']],
    ['name' => 'Ana', 'email' => 'ana@example.test'],
);
$second = $provisioner->create(
    ['name' => 'Second', 'plan_id' => $plans['starter']],
    ['name' => 'Rui', 'email' => 'rui@example.test'],
);

service('autoloader')->addNamespace('Modules\ZzWorkOrders', $root . '/ZzWorkOrders');
$registry = service('modules');
$registry->reset();
$moduleMigrations = new CodeIgniter\Database\MigrationRunner(config(Config\Migrations::class), $db);
$moduleMigrations->setNamespace('Modules\ZzWorkOrders');
check($moduleMigrations->latest() && $db->tableExists('zz_work_orders_items'), 'Module migration failed.');
(new PermissionCatalogSync($db))->sync();
check(isset($registry->all()['zz_work_orders']), 'Module was not found.');

$key = 'zz_work_orders.items.view';
$allowed = static fn (array $account): bool => !empty(service('roles')->permissions($account['user_id'], true)[$key]);
$signIn = static function (array $account): void {
    $token = bin2hex(random_bytes(16));
    model(App\Models\Users\UsersTokensModel::class)->insert([
        'user_id' => $account['user_id'],
        'token' => hash('sha256', $token),
        'type' => 'auth',
        'expires_at' => date('Y-m-d H:i:s', time() + 3600),
    ]);
    session()->set('auth', [
        'logged_in' => true,
        'token' => $token,
        'user' => ['id' => $account['user_id'], 'client_id' => $account['client_id'], 'name' => 'User', 'email' => 'x'],
    ]);
    service('roles')->refreshSession($account['user_id']);
};
$open = static function (string $path, string $method = 'GET'): string {
    $request = request()->withMethod($method);
    Config\Services::injectMock('request', $request);
    $routes = Config\Services::routes(false);
    $routes->loadRoutes();
    $routes->setHTTPVerb($method);
    $router = Config\Services::router($routes, $request, false);
    $router->handle($path);
    Config\Services::injectMock('router', $router);
    $response = (new App\Filters\ModuleFilter())->before($request);

    return $response === null ? $router->controllerName() . '::' . $router->methodName() : 'redirect';
};
check(
    in_array('modules', config(Config\Filters::class)->globals['before'], true),
    'Module protection does not run on every request.',
);

// Installed but not in any plan.
check(!$allowed($first), 'Module permission granted outside the plan.');
$signIn($first);
throws(PageNotFoundException::class, static fn () => $open('zz-work-orders'), 'Module opened outside the plan.');
check(
    (new App\Services\VanillaNavigation())->context()['vanillaModules'] === [],
    'Module shown in the menu outside the plan.',
);

// Enabled for one plan from the platform area.
call(PlansController::class, 'update', [
    'modules' => [
        $plans['free'] => ['zz_work_orders', 'unknown'],
        9999 => ['zz_work_orders'],
        $plans['starter'] => 'invalid',
    ],
]);
check($registry->byPlan() === [(int) $plans['free'] => ['zz_work_orders']], 'Plan modules were not saved as sent.');
check($allowed($first) && !$allowed($second), 'Module does not follow the plan.');
$signIn($first);
check(
    str_ends_with($open('zz-work-orders'), 'Modules\ZzWorkOrders\Controllers\ItemsController::index'),
    'Enabled module did not open.',
);
check($open('settings/users') !== 'redirect', 'Base routes are affected by the modules.');
$navigation = (new App\Services\VanillaNavigation())->context();
check(isset($navigation['vanillaModules']['zz_work_orders']), 'Enabled module is missing from the menu.');
$signIn($second);
throws(
    PageNotFoundException::class,
    static fn () => $open('zz-work-orders'),
    'Module opened by a company of another plan.',
);
session()->remove(['auth', 'permissions']);
check($open('zz-work-orders') === 'redirect', 'Module opened without a session.');

// Records stay in their own company.
$controller = 'Modules\ZzWorkOrders\Controllers\ItemsController';
$signIn($first);
call($controller, 'store', ['name' => 'Repair <b>']);
$item = $db->table('zz_work_orders_items')->get()->getRowArray();
check((int) $item['client_id'] === $first['client_id'], 'Module record without its company.');
$page = call($controller, 'index');
check(str_contains($page, 'Repair &lt;b&gt;') && str_contains($page, '/zz-work-orders"'), 'Module page is incomplete.');
$itemId = (int) $item['id'];
check(
    str_contains($page, 'data-record="{&quot;id&quot;:' . $itemId . ',&quot;name&quot;:&quot;Repair'),
    'The edit button does not bring the record.',
);
foreach (['create', 'edit', 'delete'] as $action) {
    check(str_contains($page, 'id="item-' . $action . '-modal"'), 'Missing modal: ' . $action);
}
check(!preg_match('~<(input|select|textarea)[^>]*\srequired\b~', $page), 'The module uses native validation.');
$send = static function (string $method, array $input, array $arguments = []) use ($controller): array {
    service('validation')->reset();
    $request = request($input);
    $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    $instance = new $controller();
    $instance->initController($request, service('response'), service('logger'));
    $answer = json_decode($instance->{$method}(...$arguments)->getJSON(), true);
    service('response')->setStatusCode(200);

    return $answer;
};
$nameOf = static fn (): string => $db->table('zz_work_orders_items')->where('id', $itemId)->get()->getRowArray()['name'];
foreach (['', ' ', str_repeat('a', 151), ['x']] as $invalid) {
    check(array_keys($send('store', ['name' => $invalid])['errors']) === ['name'], 'Invalid name was created.');
    check(array_keys($send('update', ['name' => $invalid], [$itemId])['errors']) === ['name'], 'Invalid name was saved.');
}
$answer = $send('update', ['name' => 'Repair 2', 'client_id' => 9999], [$itemId]);
check($answer['success'] && str_ends_with($answer['url'], '/zz-work-orders'), 'Record was not edited.');
check($nameOf() === 'Repair 2', 'The new name was not saved.');
check($db->table('zz_work_orders_items')->countAllResults() === 1, 'Editing created a record.');
check(
    str_ends_with($open('zz-work-orders/' . $itemId, 'POST'), 'ItemsController::update'),
    'Edit address does not open.',
);
$labels = array_keys(require $root . '/ZzWorkOrders/Language/pt/ZzWorkOrders.php');
foreach (config(Config\App::class)->supportedLocales as $locale) {
    check(
        array_keys(require $root . "/ZzWorkOrders/Language/{$locale}/ZzWorkOrders.php") === $labels,
        'Missing module texts: ' . $locale,
    );
}
$signIn($second);
check(!$send('update', ['name' => 'Stolen'], [$itemId])['success'], 'Record of another company was edited.');
check($nameOf() === 'Repair 2', 'Record of another company was changed.');
check(!str_contains(call($controller, 'index'), 'Repair'), 'Module page shows another company.');
call($controller, 'delete', [], [(int) $item['id']]);
check(
    $db->table('zz_work_orders_items')->where('deleted_at', null)->countAllResults() === 1,
    'Record of another company was deleted.',
);
$signIn($first);
check($send('delete', [], [$itemId])['success'], 'Record was not deleted.');
check(!$send('delete', [], [$itemId])['success'], 'A deleted record was deleted again.');
$signIn($second);

// Permission pages list the module only when it is included, and keep hidden choices.
$users = new UserManagementModel();
$listed = static fn (array $account): bool => in_array(
    'zz_work_orders',
    array_column($users->detailForClient($account['client_id'], $account['user_id'])['permissions'], 'module'),
    true,
);
check($listed($first) && !$listed($second), 'Permission list does not follow the plan.');
$permissionId = (int) $db->table('settings_permissions')->where('permission_key', $key)->get()->getRowArray()['id'];
$users->saveOverrides($first['client_id'], $first['user_id'], [$permissionId => '0']);
check($allowed($first), 'Owner lost a permission through an exception.');
throws(
    InvalidArgumentException::class,
    static fn () => $users->saveOverrides($second['client_id'], $second['user_id'], [$permissionId => '1']),
    'Permission of a missing module was assigned.',
);
$group = (int) $db
    ->table('settings_permission_groups')
    ->where('client_id', $first['client_id'])
    ->where('code', 'owner')
    ->get()
    ->getRowArray()['id'];
$signIn($first);
check(
    str_contains(
        call(App\Controllers\Settings\Permissions\PermissionGroupsController::class, 'show', [], [$group]),
        'module-zz_work_orders',
    ),
    'Group page is missing the module.',
);
call(PlansController::class, 'update', ['modules' => []]);
check($registry->byPlan() === [], 'Module was not removed from the plan.');
$users->saveOverrides($first['client_id'], $first['user_id'], []);
check(
    $db->table('settings_user_permission_overrides')->where('permission_id', $permissionId)->countAllResults() === 1,
    'Saving permissions erased the choices of a hidden module.',
);
check(
    str_contains(call(PlansController::class, 'index'), 'modules[' . $plans['free'] . '][]'),
    'Plans page is incomplete.',
);

echo 'PASS: generated module, plans, permissions, menu, routes and company isolation.' . PHP_EOL;
ob_end_flush();
