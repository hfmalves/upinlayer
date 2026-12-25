<?php

/** Run: php tests/integration/setup.php. First steps: done by the data, skipped, hidden and by permission. */
require __DIR__ . '/_boot.php';

use App\Controllers\Dashboard\DashboardController;
use App\Controllers\Setup\SetupController;
use App\Services\Platform\TenantProvisioner;
use App\Services\SetupSteps;
use Modules\Catalog\Models\CategoryModel;

foreach (['Catalog', 'Channels', 'Traceability', 'Evidence', 'Requests', 'Passports', 'Api'] as $module) {
    $runner = new CodeIgniter\Database\MigrationRunner(config(Config\Migrations::class), $db);
    $runner->setNamespace('Modules\\' . $module);
    check($runner->latest(), 'Migration failed: ' . $module);
}
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$plans = array_column($db->table('plans')->get()->getResultArray(), 'id', 'slug');
service('modules')->savePlan((int) $plans['free'], array_keys(service('modules')->all()));
$provisioner = new TenantProvisioner($db);
$company = static fn (string $name): array => $provisioner->create(['name' => $name, 'plan_id' => $plans['free']], ['name' => 'Owner', 'email' => strtolower($name) . '@example.test']);
$first = $company('First');
$second = $company('Second');
$signIn = static function (array $account): void {
    session()->set('auth', ['logged_in' => true, 'user' => ['id' => $account['user_id'], 'client_id' => $account['client_id'], 'name' => 'User', 'email' => 'x']]);
    service('roles')->refreshSession($account['user_id']);
};
$signIn($first);
$steps = static fn (): array => array_column((new SetupSteps())->all(), null, 'key');
check(count($steps()) === 13, 'Unexpected steps: ' . implode(', ', array_keys($steps())));
foreach (config(Config\App::class)->supportedLocales as $locale) {
    service('language')->setLocale($locale);
    foreach ($steps() as $key => $step) {
        check(!str_contains($step['title'] . $step['help'], 'etup_') && !str_contains($step['title'], 'Setup.'), "Text missing in {$locale}: {$key}");
    }
}
service('language')->setLocale('pt');
check(!$steps()['catalog.categories']['done'], 'Done without data.');
model(CategoryModel::class, false)->insert(['name' => 'Women']);
check($steps()['catalog.categories']['done'], 'Not done with data.');
$left = count((new SetupSteps())->pending()['next']);
check(str_contains(call(DashboardController::class, 'index'), site_url('setup')), 'Not in the first page.');
call(SetupController::class, 'skip', ['step' => 'channels.channel', 'skip' => '1']);
check($steps()['channels.channel']['skipped'] && count((new SetupSteps())->pending()['next']) === $left - 1, 'Not skipped.');
call(SetupController::class, 'skip', ['step' => 'channels.channel', 'skip' => '0']);
check(!$steps()['channels.channel']['skipped'], 'It cannot go back.');
check(!(new SetupSteps())->skip('nothing', true), 'Unknown step skipped.');
check(str_contains(call(SetupController::class, 'index'), 'setup/skip'), 'Page of the steps.');
call(SetupController::class, 'hide', ['hidden' => '1']);
check((new SetupSteps())->pending() === null && !str_contains(call(DashboardController::class, 'index'), 'href="' . site_url('setup') . '"'), 'Still in the first page.');
$signIn($second);
check((new SetupSteps())->pending() !== null && !$steps()['catalog.categories']['done'], 'Mixed with another company.');
session()->set('permissions', []);
session()->remove('auth');
check((new SetupSteps())->pending() === null, 'Shown without permission.');
echo "Setup: OK\n";
