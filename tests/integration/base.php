<?php

/** Run: php tests/integration/base.php. Installs the base only in in-memory SQLite. */
declare(strict_types=1);

ob_start();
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

$databaseConfig = config(Config\Database::class);
check($databaseConfig->defaultGroup === 'tests', 'Test isolation is required.');
check(
    $databaseConfig->tests['DBDriver'] === 'SQLite3' && $databaseConfig->tests['database'] === ':memory:',
    'Only an in-memory test database is allowed.',
);
$db = db_connect();
$migrations = new CodeIgniter\Database\MigrationRunner(config(Config\Migrations::class), $db);
$migrations->setNamespace('App');
check($migrations->latest(), 'Fresh base migration failed.');
$tables = array_map(static fn (string $table): string => substr($table, strlen($db->DBPrefix)), $db->listTables());
$expected = [
    'plans',
    'clients',
    'client_domains',
    'users',
    'users_tokens',
    'roles',
    'permissions',
    'roles_permissions',
    'roles_user_permissions',
    'roles_users',
    'email_templates',
    'settings_company',
    'settings_permission_groups',
    'settings_permissions',
    'settings_user_groups',
    'settings_permission_group_rules',
    'settings_user_permission_overrides',
    'settings_emails',
    'settings_email_templates',
    'settings_email_signatures',
    'client_billing_history',
    'platform_admins',
    'plan_modules',
    'audit_logs',
    'jobs',
    'task_runs',
    'files',
    'notifications',
    'legal_documents',
    'legal_acceptances',
    'plan_requests',
    'migrations',
];
sort($tables);
sort($expected);
check($tables === $expected, 'Fresh installation has unexpected or missing tables: ' . implode(', ', $tables));

$seeder = Config\Database::seeder();
$seeder->call(App\Database\Seeds\MainSeeder::class);
// The base is tested without modules.
$db->table('plan_modules')->emptyTable();
service('modules')->reset();
check($db->table('clients')->countAllResults() === 2, 'Expected two isolated demo companies.');
check($db->table('users')->countAllResults() === 6, 'Expected owner, administrator and viewer for each company.');
check(
    $db->table('client_billing_history')->countAllResults() === 24,
    'Expected twelve demo billing entries per company.',
);
foreach ($db->table('client_billing_history')->get()->getResultArray() as $seededBillingEntry) {
    check(
        in_array($seededBillingEntry['status'], ['paid', 'unpaid'], true) &&
            !$seededBillingEntry['invoice_file'] &&
            !$seededBillingEntry['receipt_file'],
        'Invalid demo billing status or documents.',
    );
    check(
        str_starts_with($seededBillingEntry['invoice_number'], 'DEMO-FT-') &&
            !empty($seededBillingEntry['payment_reference']),
        'Billing details not seeded.',
    );
    check(
        abs(
            (float) $seededBillingEntry['subtotal'] +
                (float) $seededBillingEntry['tax_amount'] -
                (float) $seededBillingEntry['amount'],
        ) < 0.001,
        'Invoice totals are inconsistent.',
    );
    check(
        ($seededBillingEntry['status'] === 'paid') === !empty($seededBillingEntry['receipt_number']),
        'Demo receipt state is inconsistent.',
    );
}

$baseModules = App\Services\Access\PermissionCatalog::baseModules();
check(
    $db->table('settings_permissions')->whereIn('module', $baseModules)->countAllResults() === 18,
    'Unexpected base permission catalog.',
);
$firstUser = $db->table('users')->orderBy('id')->get()->getRowArray();
check(password_verify('Password123', $firstUser['password']), 'Demo account password cannot be verified.');
$roles = service('roles');
foreach ($db->table('users')->get()->getResultArray() as $user) {
    $role = $roles->role((int) $user['id']);
    check($role !== null && (int) $role['client_id'] === (int) $user['client_id'], 'Role belongs to another company.');
    $permissions = $roles->permissions((int) $user['id'], true);
    check(!empty($permissions['settings.users.view']), 'Seeded role cannot view users.');
    check(
        ($permissions['settings.users.update'] ?? false) === ($role['slug'] !== 'viewer'),
        'Viewer can write or administrator cannot.',
    );
}

$counts = [];
foreach ($expected as $table) {
    $counts[$table] = $db->table($table)->countAllResults();
}
$seeder->call(App\Database\Seeds\MainSeeder::class);
foreach ($counts as $table => $count) {
    check($db->table($table)->countAllResults() === $count, 'Repeated seeding duplicated records in ' . $table);
}

$routes = service('routes');
$routes->loadRoutes();
$registered = array_keys($routes->getRoutes('GET'));
check(
    in_array('auth/login', $registered, true) && in_array('settings/users', $registered, true),
    'Base routes are missing.',
);
foreach ($registered as $route) {
    check(
        !preg_match(
            '~^(products|sales|customers|discounts|marketing|inventory|categories|brands|suppliers|payments)(/|$)~',
            $route,
        ),
        'Commerce route remains: ' . $route,
    );
}

// Render the retained screens against their real fresh schema and seeded permissions.
$request = new CodeIgniter\HTTP\IncomingRequest(
    config(Config\App::class),
    new CodeIgniter\HTTP\SiteURI(config(Config\App::class)),
    null,
    new CodeIgniter\HTTP\UserAgent(),
);
Config\Services::injectMock('request', $request);
session()->set('auth', ['logged_in' => true, 'user' => $firstUser]);
$roles->refreshSession((int) $firstUser['id']);
// Without a group nothing is inherited; only individual permissions apply.
$ungroupedUser = $db
    ->table('users')
    ->where('client_id', (int) $firstUser['client_id'])
    ->where('id !=', (int) $firstUser['id'])
    ->get()
    ->getRowArray();
$membership = $db->table('settings_user_groups')->where('user_id', $ungroupedUser['id'])->get()->getRowArray();
check(array_filter($roles->permissions((int) $ungroupedUser['id'], true)) !== [], 'Grouped user has no permissions.');
$db->table('settings_user_groups')->where('id', $membership['id'])->delete();
check(
    array_filter($roles->permissions((int) $ungroupedUser['id'], true)) === [],
    'User without a group still has permissions.',
);
$singlePermission = $db
    ->table('settings_permissions')
    ->where('permission_key', 'settings.company.view')
    ->get()
    ->getRowArray();
$db->table('settings_user_permission_overrides')->insert([
    'client_id' => $firstUser['client_id'],
    'user_id' => $ungroupedUser['id'],
    'permission_id' => $singlePermission['id'],
    'allowed' => 1,
]);
check(
    array_keys(array_filter($roles->permissions((int) $ungroupedUser['id'], true))) === ['settings.company.view'],
    'Individual permission without a group is incorrect.',
);
$db->table('settings_user_permission_overrides')->where('user_id', $ungroupedUser['id'])->delete();
$db->table('settings_user_groups')->insert($membership);
service('request')->setLocale('pt');
// Dashboard shell retains the original theme controls and contains no demo widgets.
service('request')->getUri()->setPath('/dashboard');
$dashboardHtml = view('dashboard/index', [
    'title' => lang('Admin/Dashboard.page_title'),
    'name' => 'Ana <b>',
    'health' => null,
    'actions' => [],
    'kpis' => [],
    'pending' => 0,
    'cards' => [],
]);
check(str_contains($dashboardHtml, 'dist/css/admin.css'), 'Original Vanilla stylesheet missing.');
check(!str_contains($dashboardHtml, 'assets/css/app.min.css'), 'Old theme stylesheet still loaded.');
check(!str_contains($dashboardHtml, 'Alex Morgan'), 'Demo identity replaced the authenticated user.');
check(
    !preg_match('~(?:href|src)="[^"<>]*\.html(?:[?"][^<>]*)?~', $dashboardHtml),
    'Template demo destination remains.',
);
$previousXmlErrors = libxml_use_internal_errors(true);
$dashboardDocument = new DOMDocument();
$dashboardDocument->loadHTML($dashboardHtml);
libxml_clear_errors();
libxml_use_internal_errors($previousXmlErrors);
$dashboardXPath = new DOMXPath($dashboardDocument);
check($dashboardXPath->query('//*[@data-appearance-key="layout"]')->length === 8, 'Theme layout choices missing.');
check(
    str_contains($dashboardHtml, 'Ana &lt;b&gt;') && $dashboardXPath->query('//*[contains(@class,"ah-metric-card")]')->length === 0,
    'Dashboard has demo widgets or an unescaped name.',
);
check(
    $dashboardXPath->query('//*[@id="header-apps"]')->length === 1 &&
        $dashboardXPath->query('//*[@id="header-notifications"]')->length === 1,
    'Original top-bar panels missing.',
);
foreach ($dashboardXPath->query('//link[@href] | //script[@src] | //img[@src]') as $assetNode) {
    $assetUrl = $assetNode->getAttribute($assetNode->tagName === 'link' ? 'href' : 'src');
    if (!str_starts_with($assetUrl, base_url())) {
        continue;
    }
    $assetPath = parse_url($assetUrl, PHP_URL_PATH);
    // The purchased theme files are not in Git, so a fresh copy such as GitHub does not have them.
    if (str_starts_with($assetPath, '/vendor/') && !is_dir(FCPATH . 'vendor')) {
        continue;
    }
    check(is_file(FCPATH . ltrim($assetPath, '/')), 'Missing dashboard asset: ' . $assetPath);
}

foreach (['settings/company', 'settings/emails', 'settings/users', 'settings/permissions'] as $uri) {
    service('request')
        ->getUri()
        ->setPath('/' . $uri);
    $controllerClass = match ($uri) {
        'settings/company' => App\Controllers\Settings\Company\CompanyController::class,
        'settings/emails' => App\Controllers\Settings\Emails\EmailsController::class,
        'settings/users' => App\Controllers\Settings\Users\UsersController::class,
        default => App\Controllers\Settings\Permissions\PermissionGroupsController::class,
    };
    $controller = new $controllerClass();
    $controller->initController(service('request'), service('response'), service('logger'));
    $output = $controller->index();
    check(is_string($output) && $output !== '', 'Cannot render ' . $uri);
    if ($uri === 'settings/users') {
        check(str_contains($output, 'id="company-users"'), 'Vanilla user directory missing.');
        check(!str_contains($output, 'data-users="'), 'Demo user handler is enabled.');
        $directory = (new App\Models\Settings\Users\UserManagementModel())->listingForClient(
            (int) $firstUser['client_id'],
        );
        check(count($directory['data']) === 3, 'User directory includes another company.');
        foreach ($directory['data'] as $directoryUser) {
            check(
                array_key_exists('phone', $directoryUser) &&
                    array_key_exists('created_at', $directoryUser) &&
                    array_key_exists('email_verified_at', $directoryUser),
                'Additional user data missing.',
            );
            check(!array_key_exists('password', $directoryUser), 'Password exposed in directory.');
        }
        $editOutput = $controller->edit((int) $firstUser['id']);
        check(str_contains($editOutput, 'assets/base/js/users/edit.js'), 'User edit mechanism missing.');
    }

    if ($uri === 'settings/permissions') {
        check(
            substr_count($output, 'class="ah-project-card') === 3,
            'Access group cards missing or from another company.',
        );
        $ownGroup = $db
            ->table('settings_permission_groups')
            ->where('client_id', (int) $firstUser['client_id'])
            ->where('code', 'viewer')
            ->get()
            ->getRowArray();
        $groupOutput = $controller->show((int) $ownGroup['id']);
        check(substr_count($groupOutput, 'name="permissions[]"') === 18, 'Group permissions page is incomplete.');
        $foreignGroup = $db
            ->table('settings_permission_groups')
            ->where('client_id !=', (int) $firstUser['client_id'])
            ->get()
            ->getRowArray();
        try {
            $controller->show((int) $foreignGroup['id']);
            check(false, 'Another company group was opened.');
        } catch (CodeIgniter\Exceptions\PageNotFoundException) {
        }
    }
    check(
        !preg_match('~(?:Admin/(?:Catalog|Products|Sales|Checkout|Payments)\.)~', $output),
        'Removed translation remains in ' . $uri,
    );
    $previousXmlErrors = libxml_use_internal_errors(true);
    $menuDocument = new DOMDocument();
    $menuDocument->loadHTML($output);
    libxml_clear_errors();
    libxml_use_internal_errors($previousXmlErrors);
    $menuXPath = new DOMXPath($menuDocument);
    $selectedMenuLinks = $menuXPath->query('//*[@id="settings-submenu"]//a[@aria-current="page"]');
    check($selectedMenuLinks->length === 1, 'Multiple submenu options appear selected on ' . $uri);
    check(
        $selectedMenuLinks->item(0)->getAttribute('href') === site_url($uri),
        'Wrong submenu option selected on ' . $uri,
    );
    $counterNodes = $menuXPath->query(
        '//*[@id="settings-submenu"]//span[contains(concat(" ", normalize-space(@class), " "), " menu-count ")]',
    );
    check($counterNodes->length === 2, 'User/group counters are missing from the menu.');
    foreach ($counterNodes as $counterNode) {
        check(trim($counterNode->textContent) === '3', 'Menu counter includes another company.');
    }
}

// Billing layout uses company data and never enables the template sample wallet.
service('request')->getUri()->setPath('/settings/company/plan');
foreach (['pt', 'en', 'es', 'fr', 'it', 'ch'] as $billingLocale) {
    service('request')->setLocale($billingLocale);
    $billingController = new App\Controllers\Settings\Company\CompanyController();
    $billingController->initController(service('request'), service('response'), service('logger'));
    $billingOutput = $billingController->plan();
    check(str_contains($billingOutput, 'ah-billing-grid'), 'Original billing layout missing.');
    check(
        !str_contains($billingOutput, 'data-billing-edit') && !str_contains($billingOutput, 'id="billing-entry"'),
        'Manual billing controls remain.',
    );
    check(
        !str_contains($billingOutput, 'data-billing-account') && !str_contains($billingOutput, '4242'),
        'Sample billing wallet enabled.',
    );
    check(!preg_match('~Billing\.[a-z_]+~', $billingOutput), 'Untranslated billing label.');
}
service('request')->setLocale('pt');

// Usage counts only the company's own users and files.
check(
    str_contains($billingOutput, 'id="plan-usage"') && substr_count($billingOutput, 'data-usage=') === 2,
    'Usage charts are missing.',
);
$usageRoot = sys_get_temp_dir() . '/condolayer-usage-' . bin2hex(random_bytes(6));
$usageClientId = (int) $firstUser['client_id'];
foreach ([$usageClientId => 524288, $usageClientId + 1000 => 4096] as $usageId => $usageBytes) {
    mkdir($usageRoot . '/' . $usageId, 0755, true);
    file_put_contents($usageRoot . '/' . $usageId . '/file.bin', str_repeat('x', $usageBytes));
}
$usageService = new App\Services\PlanUsageService($usageRoot);
$usage = $usageService->forClient($usageClientId, ['max_users' => 3, 'max_storage_mb' => 1]);
$unlimitedUsage = $usageService->forClient($usageClientId, ['max_users' => 0]);
foreach ([$usageClientId, $usageClientId + 1000] as $usageId) {
    unlink($usageRoot . '/' . $usageId . '/file.bin');
    rmdir($usageRoot . '/' . $usageId);
}
rmdir($usageRoot);
check(
    $usage['users']['used'] === 3 && $usage['users']['state'] === 'reached',
    'User usage is wrong or crosses tenants.',
);
check(
    $usage['storage']['used'] === 524288 && $usage['storage']['percent'] === 50.0,
    'Storage usage is wrong or crosses tenants.',
);
check($unlimitedUsage['users']['percent'] === null, 'Unlimited plans must not show a percentage.');

// Plan changes allow upgrades and downgrades while remaining tenant scoped.
$upgradeService = new App\Services\PlanUpgradeService();
$upgradeClientId = (int) $firstUser['client_id'];
$beforeUpgradeClient = $db->table('clients')->where('id', $upgradeClientId)->get()->getRowArray();
$otherClientBefore = $db->table('clients')->where('id !=', $upgradeClientId)->get()->getRowArray();
$allUpgradePlans = array_column($db->table('plans')->get()->getResultArray(), null, 'slug');
check($upgradeService->canChange($allUpgradePlans['pro'], $allUpgradePlans['business']), 'Valid upgrade rejected.');
check($upgradeService->canChange($allUpgradePlans['business'], $allUpgradePlans['pro']), 'Valid downgrade rejected.');
check(
    !$upgradeService->canChange($allUpgradePlans['pro'], $allUpgradePlans['pro']),
    'Current plan offered as a change.',
);
$inactivePlan = $allUpgradePlans['enterprise'];
$inactivePlan['is_active'] = 0;
check(!$upgradeService->canChange($allUpgradePlans['pro'], $inactivePlan), 'Inactive plan is eligible.');
$upgradeService->upgrade($upgradeClientId, (int) $allUpgradePlans['pro']['id']);
check(
    (int) $db->table('clients')->where('id', $upgradeClientId)->get()->getRowArray()['plan_id'] ===
        (int) $allUpgradePlans['pro']['id'],
    'Upgrade was not persisted.',
);
$upgradeService->upgrade($upgradeClientId, (int) $allUpgradePlans['starter']['id']);
check(
    (int) $db->table('clients')->where('id', $upgradeClientId)->get()->getRowArray()['plan_id'] ===
        (int) $allUpgradePlans['starter']['id'],
    'Downgrade was not persisted.',
);
$otherClientAfter = $db->table('clients')->where('id', $otherClientBefore['id'])->get()->getRowArray();
check($otherClientBefore === $otherClientAfter, 'Plan change modified another company.');
$db->table('clients')
    ->where('id', $upgradeClientId)
    ->update(['plan_id' => $beforeUpgradeClient['plan_id']]);

// Billing records and private document downloads remain scoped to the current tenant.
$billingRepository = new App\Models\Clients\ClientBillingHistoryModel();
$ownBillingEntries = $billingRepository->forClient((int) $firstUser['client_id']);
check(count($ownBillingEntries) === 12, 'Billing listing crosses tenants.');
check($billingRepository->forClient(0) === [], 'Unscoped billing listing is allowed.');
$billingOutput = preg_replace('/\s+/', ' ', $billingOutput);
check(
    substr_count($billingOutput, '<tr data-id=') === 12 &&
        substr_count($billingOutput, 'class="modal fade" id="payment-detail-') === 12,
    'Billing table does not list every company record.',
);
check(
    !method_exists(App\Controllers\Settings\Company\BillingHistoryController::class, 'store') &&
        !method_exists(App\Controllers\Settings\Company\BillingHistoryController::class, 'update'),
    'App admin can manage billing records.',
);

$foreignBillingEntry = $db
    ->table('client_billing_history')
    ->where('client_id !=', $firstUser['client_id'])
    ->get()
    ->getRowArray();
check(
    $billingRepository->owned((int) $firstUser['client_id'], (int) $foreignBillingEntry['id']) === null,
    'Foreign billing entry is accessible.',
);
$billingDocuments = new App\Controllers\Settings\Company\BillingHistoryController();
$billingDocuments->initController(service('request'), service('response'), service('logger'));
try {
    $billingDocuments->download((int) $foreignBillingEntry['id'], 'invoice');
    check(false, 'Foreign invoice download accepted.');
} catch (CodeIgniter\Exceptions\PageNotFoundException $expectedBillingDenial) {
}
check(
    (new App\Services\Billing\BillingDocuments())->path(
        (int) $firstUser['client_id'],
        (int) $ownBillingEntries[0]['id'],
        '../../.env',
    ) === null,
    'Document path traversal accepted.',
);

// Exercise the preserved authentication flow without sending real email.
$mailer = new class () {
    public array $messages = [];

    public function send($to, $slug, array $data = [], ?int $clientId = null): bool
    {
        $this->messages[] = compact('to', 'slug', 'data', 'clientId');

        return true;
    }
};
$authenticate = static function (string $method, array $payload) use ($mailer): CodeIgniter\HTTP\ResponseInterface {
    $request = new CodeIgniter\HTTP\IncomingRequest(
        config(Config\App::class),
        new CodeIgniter\HTTP\SiteURI(config(Config\App::class)),
        null,
        new CodeIgniter\HTTP\UserAgent(),
    );
    $request->setGlobal('post', $payload);
    Config\Services::injectMock('request', $request);
    service('response')->setStatusCode(200);
    $controller = new App\Controllers\Auth\AuthController();
    $controller->initController($request, service('response'), service('logger'));
    (new ReflectionProperty($controller, 'emailService'))->setValue($controller, $mailer);

    return $controller->$method();
};
// The console has no PHP session to regenerate.
$mockSession = new CodeIgniter\Test\Mock\MockSession(
    new CodeIgniter\Session\Handlers\ArrayHandler(config(Config\Session::class), '127.0.0.1'),
    config(Config\Session::class),
);
$mockSession->setLogger(service('logger'));
Config\Services::injectMock('session', $mockSession);
session()->remove(['auth', 'permissions', '2fa']);
$response = $authenticate('authenticate', ['email' => $firstUser['email'], 'password' => 'WrongPassword123']);
check($response->getStatusCode() === 401 && !session('auth.logged_in'), 'Invalid credentials were accepted.');
$response = $authenticate('authenticate', ['email' => $firstUser['email'], 'password' => 'Password123']);
check($response->getStatusCode() === 200 && session('auth.logged_in') === true, 'Password login failed.');
check((int) session('auth.user.client_id') === (int) $firstUser['client_id'], 'Login selected the wrong company.');
session()->remove(['auth', 'permissions']);
$db->table('users')
    ->where('id', $firstUser['id'])
    ->update(['two_factor_enabled' => 1]);
$response = $authenticate('authenticate', ['email' => $firstUser['email'], 'password' => 'Password123']);
check(
    $response->getStatusCode() === 200 &&
        !session('auth.logged_in') &&
        (int) session('2fa.user_id') === (int) $firstUser['id'],
    '2FA did not defer login.',
);
$message = end($mailer->messages);
check(
    $message['slug'] === 'auth.2fa_code' && $message['clientId'] === (int) $firstUser['client_id'],
    '2FA email has the wrong tenant.',
);
$correctCode = (string) $message['data']['code'];
$digits = static fn (string $code): array => array_combine(['d1', 'd2', 'd3', 'd4', 'd5', 'd6'], str_split($code));
$wrongCode = $correctCode === '000000' ? '111111' : '000000';
$response = $authenticate('verifyCode', $digits($wrongCode));
check($response->getStatusCode() === 401 && !session('auth.logged_in'), 'Invalid 2FA code was accepted.');
$response = $authenticate('verifyCode', $digits($correctCode));
check(
    $response->getStatusCode() === 200 && session('auth.logged_in') === true && !session()->has('2fa'),
    '2FA login failed or challenge was not consumed.',
);

echo 'PASS: fresh migrations, schema, multi-company roles, permissions, repeatable seeds, routes, settings screens, login and email 2FA.' .
    PHP_EOL;
ob_end_flush();
