<?php

/** Run: php tests/integration/limits.php. Limits of each plan: products, QR codes, photos, suppliers and channels. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\PlansController;
use App\Controllers\Settings\Company\CompanyController;
use App\Services\Plans\PlanLimits;
use App\Services\PlanUsageService;
use App\Services\Platform\TenantProvisioner;
use Modules\Catalog\Controllers\ProductsController;
use Modules\Catalog\Controllers\SuppliersController;
use Modules\Catalog\Models\PhotoModel;

foreach (['Catalog', 'Channels', 'Traceability', 'Evidence', 'Requests', 'Passports', 'Api'] as $module) {
    $runner = new CodeIgniter\Database\MigrationRunner(config(Config\Migrations::class), $db);
    $runner->setNamespace('Modules\\' . $module);
    check($runner->latest(), 'Migration failed: ' . $module);
}
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$plans = array_column($db->table('plans')->get()->getResultArray(), null, 'slug');
$kinds = ['catalog.products', 'catalog.photos', 'catalog.suppliers', 'channels.channels', 'passports.passports'];
check(array_keys(PlanLimits::kinds()) === $kinds, 'Wrong kinds: ' . implode(', ', array_keys(PlanLimits::kinds())));
check(PlanLimits::of($plans['free'])['catalog.products'] === 25 && array_sum(PlanLimits::of($plans['enterprise'])) === 0, 'Wrong limits of the plans.');
check(array_sum(PlanLimits::of(['limits' => null])) === 0, 'A plan without limits is limited.');

$create = static fn (string $name): array => (new TenantProvisioner($db))->create(['name' => $name, 'plan_id' => $plans['starter']['id']], ['name' => 'Owner', 'email' => strtolower($name) . '@example.test']);
$first = $create('First');
$second = $create('Second');
$signIn = static function (array $account): void {
    session()->set('auth', ['logged_in' => true, 'user' => ['id' => $account['user_id'], 'client_id' => $account['client_id'], 'name' => 'User', 'email' => 'x']]);
    service('roles')->refreshSession($account['user_id']);
};

// The platform changes them.
$plan = static fn (): array => $db->table('plans')->where('slug', 'starter')->get()->getRowArray();
$save = static function (array $limits) use ($plan): string {
    session()->remove(['error', 'success']);
    service('validation')->reset();
    $input = array_intersect_key($plan(), array_flip(['name', 'description', 'price_monthly', 'price_yearly', 'currency', 'max_users', 'max_storage_mb', 'is_active']));
    call(PlansController::class, 'save', array_map(strval(...), $input) + ['limits' => $limits], [$plan()['id']]);

    return (string) (session('error') ?: session('success'));
};
service('audit')->actAs('platform', 1, 'Boss');
$before = $plan()['limits'];
foreach (['-1', 'x', '1.5', ''] as $wrong) {
    $save(['catalog.products' => $wrong]);
    check($plan()['limits'] === $before && session('error'), 'Limit accepted: ' . $wrong);
}
$save(['catalog.products' => '2', 'catalog.suppliers' => '1', 'catalog.photos' => '3', 'other.thing' => '1']);
$limits = PlanLimits::of($plan());
check($limits['catalog.products'] === 2 && $limits['channels.channels'] === 2 && !isset($limits['other.thing']), 'Limits were not saved.');
$log = json_decode($db->table('audit_logs')->where('entity', 'plans')->orderBy('id', 'DESC')->get()->getRowArray()['changes'], true);
check(str_contains($log['limits'][1] ?? '', ': 2 '), 'Limits were not recorded.');
check(str_contains(call(PlansController::class, 'edit', [], [$plan()['id']]), 'name="limits[catalog.products]"'), 'Limits missing in the form.');
check(str_contains(call(PlansController::class, 'index'), PlanLimits::text($plan(), ['catalog'])), 'Limits missing in the list.');

// The company stops at the limit, and the other one is not affected.
$signIn($first);
$product = static fn (string $sku): array => ProductsController::make()->write(['sku' => $sku, 'name' => $sku, 'status' => 'draft'])['errors'];
check($product('A') === [] && $product('B') === [], 'Refused before the limit.');
check($product('C') === ['' => lang('Billing.limit_refused', [lang('Catalog.products'), 2])], 'Created above the limit.');
$id = (int) $db->table('catalog_products')->where('sku', 'A')->get()->getRowArray()['id'];
$controller = ProductsController::make();
check($controller->write(['name' => 'New'] + $controller->dataOf(model(Modules\Catalog\Models\ProductModel::class, false)->find($id)), $id)['errors'] === [], 'An existing product cannot be changed.');
check(PlanLimits::refuses(PhotoModel::class, 3) === null && PlanLimits::refuses(PhotoModel::class, 4) !== null, 'Wrong limit of photos.');
$supplier = static fn (string $code): array => SuppliersController::make()->write(['code' => $code, 'legal_name' => $code, 'country_code' => 'PT', 'status' => 'active'])['errors'];
$saved = $supplier('S1');
check($saved === [] && isset($supplier('S2')['']), 'Wrong limit of suppliers: ' . json_encode($saved));
$usage = (new PlanUsageService())->forClient($first['client_id'], $plan());
check($usage['catalog.products']['state'] === 'reached' && $usage['catalog.photos']['used'] === 0, 'Wrong usage.');
$page = call(CompanyController::class, 'plan');
check(substr_count($page, 'data-usage=') === 7 && str_contains($page, lang('Billing.limit_reached')), 'Usage missing in the page.');
$save(['catalog.products' => '0']);
check($product('C') === [], 'Zero is not unlimited.');
$save(['catalog.products' => '2']);
$signIn($second);
check($product('A') === [], 'Limited by another company.');
echo "Limits: OK\n";
