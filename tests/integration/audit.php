<?php

/** Run: php tests/integration/audit.php. What the action log keeps, hides and shows to each side. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\CompaniesController;
use App\Controllers\Settings\Permissions\PermissionGroupsController;
use App\Models\AuditLogModel;
use App\Models\Platform\PlatformAdminsModel;
use App\Models\Settings\Company\SettingsCompanyModel;
use App\Models\Settings\Emails\EmailTemplateAdminModel;
use App\Models\Settings\Users\UserManagementModel;
use App\Services\Platform\TenantProvisioner;

Config\Services::injectMock(
    'emailTemplate',
    new class () {
        public function send(...$arguments): bool
        {
            return true;
        }
    },
);
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$plans = array_column($db->table('plans')->get()->getResultArray(), 'id', 'slug');
$provisioner = new TenantProvisioner($db);
$first = $provisioner->create(
    ['name' => 'First', 'plan_id' => $plans['starter']],
    ['name' => 'Ana', 'email' => 'ana@example.test'],
);
$second = $provisioner->create(
    ['name' => 'Second', 'plan_id' => $plans['starter']],
    ['name' => 'Rui', 'email' => 'rui@example.test'],
);
$company = $first['client_id'];
$last = static function () use ($db): array {
    $row = $db->table('audit_logs')->orderBy('id', 'DESC')->limit(1)->get()->getRowArray() ?? [];

    return ['changes' => json_decode((string) ($row['changes'] ?? ''), true) ?? []] + $row;
};
$total = static fn (): int => $db->table('audit_logs')->countAllResults();
$signIn = static function (array $account, string $name): void {
    session()->set('auth', [
        'logged_in' => true,
        'user' => ['id' => $account['user_id'], 'client_id' => $account['client_id'], 'name' => $name, 'email' => 'x'],
    ]);
    service('roles')->refreshSession($account['user_id']);
};
request();
$signIn($first, 'Ana');

// Company models record by themselves.
$settings = model(SettingsCompanyModel::class);
$settingsId = (int) $settings->first()['id'];
$settings->update($settingsId, ['company_name' => 'Renamed', 'city' => 'Porto']);
$log = $last();
check(
    $log['action'] === 'update' &&
        $log['entity'] === 'settings_company' &&
        (int) $log['client_id'] === $company &&
        $log['actor_name'] === 'Ana' &&
        (int) $log['actor_id'] === $first['user_id'],
    'Update was not recorded with its author.',
);
check(
    $log['changes']['company_name'] === ['First', 'Renamed'] && !isset($log['changes']['updated_at']),
    'Changes were not recorded.',
);
$count = $total();
$settings->update($settingsId, ['city' => 'Porto']);
check($total() === $count, 'A save without changes was recorded.');
$settings->forTenant($second['client_id'])->update($settingsId, ['city' => 'Lisboa']);
check($total() === $count, 'A change that reached no record was recorded.');
call(PermissionGroupsController::class, 'store', ['name' => 'Sales']);
$group = (int) $last()['entity_id'];
check($last()['action'] === 'create' && $last()['label'] === 'Sales', 'Creation was not recorded.');

// Groups, users and permissions.
$permission = $db->table('settings_permissions')->where('permission_key', 'settings.users.view')->get()->getRowArray();
call(PermissionGroupsController::class, 'saveRules', ['permissions' => [$permission['id']]], [$group]);
check(
    $last()['action'] === 'permissions_changed' && $last()['changes'] === ['settings.users.view' => ['0', '1']],
    'Group permissions were not recorded.',
);
call(PermissionGroupsController::class, 'delete', [], [$group]);
check($last()['action'] === 'delete' && $last()['label'] === 'Sales', 'Removal was not recorded.');
$users = new UserManagementModel();
$input = ['name' => 'Eva', 'email' => 'eva@example.test', 'status' => 1];
$userId = $users->saveProfile($company, 0, $input, $first['user_id']);
check(
    $last()['action'] === 'create' &&
        $last()['label'] === 'Eva' &&
        $last()['changes']['email'][1] === 'eva@example.test',
    'New user was not recorded.',
);
$users->saveProfile($company, $userId, ['name' => 'Eva Silva'] + $input, $first['user_id']);
check(array_keys($last()['changes']) === ['name'], 'User update recorded fields that did not change.');
$viewer = (int) $db
    ->table('settings_permission_groups')
    ->where('client_id', $company)
    ->where('code', 'viewer')
    ->get()
    ->getRowArray()['id'];
$users->assignGroup($company, $userId, $viewer);
check($last()['changes']['group_id'] === [null, 'Consulta'], 'Group change was not recorded.');
$users->saveOverrides($company, $userId, [$permission['id'] => '0']);
check($last()['changes'] === ['settings.users.view' => ['inherit', '0']], 'Permission exception was not recorded.');
$users->setInitialPassword($company, $userId, 'SecretPassword99');
check($last()['action'] === 'password_changed' && $last()['changes'] === [], 'Password change was not recorded.');
(new EmailTemplateAdminModel())->saveTemplateForClient($company, 'email', 'auth.2fa_code', [
    'pt' => ['subject' => 'Novo assunto', 'body_html' => str_repeat('x', 5000), 'is_active' => true],
]);
check(
    $last()['entity'] === 'email_templates' &&
        $last()['changes']['subject_pt'][1] === 'Novo assunto' &&
        mb_strlen($last()['changes']['body_html_pt'][1]) === 300,
    'Email template was not recorded or is not shortened.',
);
service('audit')->record('update', 'users', 1, [
    'password' => ['old-hash', 'new-hash'],
    'reset_token' => [null, 'abc'],
]);
$content = implode('', array_column($db->table('audit_logs')->get()->getResultArray(), 'changes'));
check(
    !str_contains($content, 'hash') &&
        !str_contains($content, 'abc') &&
        !str_contains($content, 'SecretPassword99') &&
        !str_contains($content, '$2y$'),
    'A secret was written to the log.',
);

// Platform actions are signed by the administrator, even with a company session open.
$adminId = model(PlatformAdminsModel::class)->savePassword('boss@example.test', 'Boss Name', 'PlatformPass123');
$admins = model(App\Models\Platform\PlatformAdminsModel::class);
session()->set('platform_admin', ['id' => $adminId, 'key' => $admins->sessionKey($admins->find($adminId))]);
check(
    (new App\Filters\Platform\PlatformAuthFilter())->before(service('request')) === null,
    'Administrator was refused.',
);
call(CompaniesController::class, 'update', ['name' => 'First', 'plan_id' => $plans['pro']], [$company]);
check(
    $last()['actor_type'] === 'platform' &&
        $last()['actor_name'] === 'Boss Name' &&
        $last()['changes']['plan_id'] === ['Starter', 'Pro'] &&
        (int) $last()['client_id'] === $company,
    'Plan change by the platform was not recorded.',
);
call(CompaniesController::class, 'status', ['status' => '0'], [$second['client_id']]);
check(
    $last()['action'] === 'deactivated' && (int) $last()['client_id'] === $second['client_id'],
    'Company status was not recorded.',
);
$global = call(App\Controllers\Platform\AuditController::class, 'index');
check(str_contains($global, 'Boss Name') && str_contains($global, 'Second'), 'Platform log is incomplete.');
$filtered = call(App\Controllers\Platform\AuditController::class, 'index', [
    'company' => (string) $second['client_id'],
]);
check(
    !str_contains($filtered, 'Eva Silva') && str_contains($filtered, lang('Audit.actions.deactivated')),
    'Company filter was ignored.',
);

// A company sees only its own log, without the name of the administrator.
$page = call(App\Controllers\Settings\Audit\AuditController::class, 'index');
check(
    str_contains($page, 'Eva Silva') &&
        str_contains($page, lang('Audit.platform')) &&
        !str_contains($page, 'Boss Name'),
    'Company log is incomplete or shows the administrator.',
);
check(
    !str_contains(call(App\Controllers\Settings\Audit\AuditController::class, 'index', ['q' => 'nobody']), 'Eva Silva'),
    'Search was ignored.',
);
check(
    !str_contains(
        call(App\Controllers\Settings\Audit\AuditController::class, 'index', ['to' => '2020-01-01']),
        'Eva Silva',
    ),
    'Dates were ignored.',
);

// The platform signs in with a company session open in the same browser.
service('audit')->record('login', 'platform_admins', $adminId, [], 'Boss Name');
check($last()['client_id'] === null, 'Platform sign-in was recorded in a company.');
$db->table('audit_logs')->where('id', $last()['id'])->update(['client_id' => $company]);
$page = call(App\Controllers\Settings\Audit\AuditController::class, 'index', ['size' => '100']);
check(!str_contains($page, 'Boss Name') && !str_contains($page, 'value="platform_admins"'), 'Company sees the platform.');
$db->table('audit_logs')->where('id', $last()['id'])->update(['client_id' => null]);

// Column filters, order, page size and export.
$open = static fn (array $query): string => call(
    App\Controllers\Settings\Audit\AuditController::class,
    'index',
    $query,
);
$rows = static function (array $query) use ($open): string {
    $html = $open($query);
    $start = strpos($html, '<tbody data-audit-part="rows"');

    return substr($html, $start, strpos($html, 'data-audit-part="count"') - $start);
};
$count = static fn (array $query): int => substr_count($rows($query), 'data-audit-open');
check($count(['who' => 'Boss']) === 0 && $count(['q' => 'Boss']) === 0, 'Company can search for the administrator.');
check($count(['who' => lang('Audit.platform')]) > 0, 'Platform actions cannot be found.');
check(
    $count(['action' => 'password_changed']) === 1 && $count(['entity' => 'email_templates']) === 1,
    'Action or type filter is wrong.',
);
check($count(['record' => 'Sales', 'action' => 'delete']) === 1, 'Filters are not combined.');
check($count([]) === 10 && $count(['size' => '25']) > 10 && $count(['size' => '5000']) === 10, 'Page size is wrong.');
foreach (['date', 'company', 'who', 'action', 'record', 'entity', 'id; DROP TABLE users'] as $sort) {
    foreach (['asc', 'desc'] as $direction) {
        check($count(['sort' => $sort, 'dir' => $direction]) === 10, 'Order failed: ' . $sort);
    }
}
$labels = static function (string $direction) use ($rows): array {
    preg_match_all('/ah-tag-\w+">([^<]+)</', $rows(['sort' => 'action', 'dir' => $direction, 'size' => '100']), $found);

    return array_values(array_unique($found[1]));
};
check(count($labels('asc')) > 2 && $labels('asc') === array_reverse($labels('desc')), 'Order by action is wrong.');
$export = static function (string $controller, array $query): string {
    $response = call($controller, 'index', $query + ['export' => '1']);
    ob_start();
    $response->sendBody();

    return (string) ob_get_clean();
};
service('audit')->record('update', 'users', 1, [], '=1+1', $company);
$csv = $export(App\Controllers\Settings\Audit\AuditController::class, []);
check(
    substr_count(trim($csv), "\n") === $db->table('audit_logs')->where('client_id', $company)->countAllResults(),
    'Export does not have every record.',
);
check(!str_contains($csv, 'Boss') && !str_contains($csv, 'Second') && str_contains($csv, "'=1+1"), 'Export is not safe.');
$csv = $export(App\Controllers\Platform\AuditController::class, ['company' => (string) $second['client_id']]);
check(str_contains($csv, 'Boss Name') && !str_contains($csv, 'Eva Silva'), 'Platform export ignores the filters.');
check(
    str_contains(call(App\Controllers\Platform\AuditController::class, 'index', ['who' => 'Boss']), 'Boss Name'),
    'Platform cannot search for the administrator.',
);

$signIn($second, 'Rui');
$logs = new AuditLogModel();
check(
    array_unique(array_map('intval', array_column($logs->findAll(), 'client_id'))) === [$second['client_id']],
    'Log shows actions of another company.',
);
throws(LogicException::class, static fn () => $logs->delete(1), 'Log record was deleted.');
throws(LogicException::class, static fn () => $logs->update(1, ['label' => 'x']), 'Log record was changed.');
check(
    !App\Services\Access\AccessProfiles::allows('viewer', 'settings.audit.view') &&
        App\Services\Access\AccessProfiles::allows('administrator', 'settings.audit.view'),
    'Unexpected default access to the log.',
);

$keys = static function (string $locale): array {
    $labels = require APPPATH . "Language/{$locale}/Audit.php";

    return [array_keys($labels), ...array_map(array_keys(...), array_values(array_filter($labels, is_array(...))))];
};
foreach (config(Config\App::class)->supportedLocales as $locale) {
    check($keys($locale) === $keys('pt'), 'Missing log labels: ' . $locale);
}

echo 'PASS: automatic and explicit records, hidden secrets, author, filters and company isolation.' . PHP_EOL;
ob_end_flush();
