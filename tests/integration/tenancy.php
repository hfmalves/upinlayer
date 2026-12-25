<?php

/** Run: php tests/integration/tenancy.php. Company isolation, for the base and for every module. */
require __DIR__ . '/_boot.php';

use App\Exceptions\TenantException;
use App\Models\Settings\Permissions\SettingsPermissionGroupModel;
use App\Models\TenantModel;

// Tables that also hold records without a company, so their queries choose the company themselves.
$mixedTables = ['users', 'roles', 'email_templates', 'jobs'];
// Files reviewed one by one that query company tables directly. Module files are never accepted here.
$reviewed = [
    'Controllers/Settings/Permissions/PermissionGroupsController.php',
    'Models/Clients/ClientsModel.php',
    'Models/Settings/Emails/EmailTemplateAdminModel.php',
    'Models/Settings/Users/UserManagementModel.php',
    'Services/Access/PermissionCatalogSync.php',
    'Services/Platform/TenantProvisioner.php',
    'Services/AuditService.php',
    'Services/RolesService.php',
    'Services/VanillaNavigation.php',
];

$migrations->setNamespace(null);
check($migrations->latest(), 'Module migrations failed.');
$tenantTables = [];
foreach ($db->listTables() as $table) {
    $name = substr($table, strlen($db->DBPrefix));
    if ($db->fieldExists('client_id', $name) && !in_array($name, $mixedTables, true)) {
        $tenantTables[] = $name;
    }
}
check(count($tenantTables) >= 10, 'Company tables were not found.');

/** @return iterable<string, string> Path relative to its root => full path. */
$sources = static function (string $root): iterable {
    if (!is_dir($root)) {
        return;
    }
    foreach (
        new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $file
    ) {
        $path = str_replace('\\', '/', $file->getPathname());
        if (str_ends_with($path, '.php') && !preg_match('~/(Database|Language|Views)/~', $path)) {
            yield substr($path, strlen(str_replace('\\', '/', $root)) + 1) => $path;
        }
    }
};
$covered = [];
foreach (['app' => APPPATH, 'modules' => ROOTPATH . 'modules'] as $area => $root) {
    foreach ($sources(rtrim($root, '/\\')) as $relative => $path) {
        $code = file_get_contents($path);
        if (
            preg_match('~(?:->|::)table\(\s*[\'"](' . implode('|', $tenantTables) . ')\b~', $code, $match) &&
            !($area === 'app' && in_array($relative, $reviewed, true))
        ) {
            check(false, "{$area}/{$relative} queries {$match[1]} directly. Use its TenantModel.");
        }
        if (
            !preg_match('~^namespace\s+([^;]+);~m', $code, $namespace) ||
            !preg_match('~^(?:final\s+)?class\s+(\w+)~m', $code, $class)
        ) {
            continue;
        }
        $name = $namespace[1] . '\\' . $class[1];
        if (!is_subclass_of($name, CodeIgniter\Model::class)) {
            continue;
        }
        $table = (new ReflectionClass($name))->getDefaultProperties()['table'] ?? null;
        if (!in_array($table, $tenantTables, true)) {
            continue;
        }
        check(is_subclass_of($name, TenantModel::class), $name . ' must extend TenantModel.');
        $covered[] = $table;
    }
}
check(
    array_diff($tenantTables, $covered) === [],
    'Company tables without a TenantModel: ' . implode(', ', array_diff($tenantTables, $covered)),
);

// Two companies with the same kind of records.
foreach ([1, 2] as $id) {
    $db->table('clients')->insert(['id' => $id, 'name' => 'Company ' . $id, 'slug' => 'company-' . $id]);
}
$groups = new SettingsPermissionGroupModel();
$add = static fn (int $company, string $name): int => (int) $groups
    ->forTenant($company)
    ->insert(['name' => $name, 'code' => $name, 'is_system' => 0, 'is_active' => 1], true);
$mine = $add(1, 'mine');
$other = $add(1, 'other');
$foreign = $add(2, 'foreign');
$row = static fn (int $id): ?array => $db->table('settings_permission_groups')->where('id', $id)->get()->getRowArray();
check((int) $row($foreign)['client_id'] === 2, 'Insert did not receive the company.');

throws(TenantException::class, static fn () => $groups->findAll(), 'Reading without a company was allowed.');
throws(
    TenantException::class,
    static fn () => $groups->insert(['name' => 'x', 'code' => 'x']),
    'Insert without a company was allowed.',
);
session()->set('auth', ['logged_in' => true, 'user' => ['id' => 1, 'client_id' => 1]]);

check(count($groups->findAll()) === 2 && $groups->countAllResults() === 2, 'Listing crosses companies.');
check(
    $groups->find($foreign) === null &&
        $groups->find([$mine, $foreign])[0]['name'] === 'mine' &&
        count($groups->find([$mine, $foreign])) === 1,
    'Find crosses companies.',
);
check($groups->where('name', 'foreign')->first() === null, 'First crosses companies.');
check(
    count($groups->where('name', 'mine')->orWhere('name', 'foreign')->findAll()) === 1,
    'OR condition escaped the company filter.',
);
check(
    count($groups->where('name', 'mine')->orWhere('client_id', 2)->paginate(10)) === 1 &&
        $groups->pager->getTotal() === 1,
    'Pagination crosses companies.',
);
check(
    $groups->like('name', 'foreign')->orLike('name', 'mine')->get()->getNumRows() === 1,
    'Direct query crosses companies.',
);
check($groups->findColumn('name') === ['mine', 'other'], 'Column listing crosses companies.');
$seen = 0;
$groups->chunk(1, static function () use (&$seen): void {
    $seen++;
});
check($seen === 2, 'Chunk crosses companies.');

$groups->update($foreign, ['name' => 'stolen']);
$groups
    ->where('name', 'foreign')
    ->orWhere('id', $foreign)
    ->set(['name' => 'stolen'])
    ->update();
$groups->delete($foreign);
$groups->where('id', $foreign)->delete();
check($row($foreign)['name'] === 'foreign', 'Another company was changed.');
$groups->update($mine, ['name' => 'renamed']);
check($row($mine)['name'] === 'renamed' && $row($other)['name'] === 'other', 'Own record was not updated alone.');
throws(
    TenantException::class,
    static fn () => $groups->update($mine, ['client_id' => 2]),
    'A record was moved to another company.',
);
throws(
    TenantException::class,
    static fn () => $groups->insert(['client_id' => 2, 'name' => 'x', 'code' => 'x']),
    'Insert in another company was allowed.',
);
throws(TenantException::class, static fn () => $groups->truncate(), 'Truncate was allowed.');
throws(
    TenantException::class,
    static fn () => $groups->updateBatch([['id' => $foreign, 'name' => 'x']], 'id'),
    'Batch update was allowed.',
);
throws(
    CodeIgniter\Database\Exceptions\DatabaseException::class,
    static fn () => $groups->set(['name' => 'all'])->update(),
    'Update without a condition was allowed.',
);
throws(
    CodeIgniter\Database\Exceptions\DatabaseException::class,
    static fn () => $groups->delete(),
    'Delete without a condition was allowed.',
);
$groups = new SettingsPermissionGroupModel();

check(
    count($groups->forTenant(2)->findAll()) === 1 && count($groups->findAll()) === 2,
    'forTenant() changed the original model.',
);
check(count($groups->acrossTenants()->findAll()) === 3, 'acrossTenants() is still limited.');
throws(
    TenantException::class,
    static fn () => $groups->acrossTenants()->insert(['name' => 'x', 'code' => 'x']),
    'Record without a company was allowed.',
);
$context = service('tenantContext');
check(
    $context->run(2, static fn () => count($groups->findAll())) === 1 && current_tenant_id() === 1,
    'Context was not applied or not restored.',
);
try {
    $context->run(2, static fn () => throw new LogicException());
} catch (LogicException) {
}
check(current_tenant_id() === 1, 'Context was not restored after an error.');
$groups->delete($mine);
check($groups->find($mine) === null || $row($mine)['deleted_at'] !== null, 'Own record was not deleted.');

echo 'PASS: every company table is protected and reads, writes and conditions never cross companies.' . PHP_EOL;
ob_end_flush();
