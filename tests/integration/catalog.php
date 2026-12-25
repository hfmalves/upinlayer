<?php

/** Run: php tests/integration/catalog.php. Catalogue: validation, relations, permissions and company isolation. */
require __DIR__ . '/_boot.php';

use App\Services\Platform\TenantProvisioner;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Exceptions\PageNotFoundException;
use Modules\Catalog\Controllers\AttributesController;
use Modules\Catalog\Controllers\CategoriesController;
use Modules\Catalog\Controllers\FacilitiesController;
use Modules\Catalog\Controllers\OperatorsController;
use Modules\Catalog\Controllers\OptionsController;
use Modules\Catalog\Controllers\ProductOperatorsController;
use Modules\Catalog\Controllers\ProductsController;
use Modules\Catalog\Controllers\SuppliersController;
use Modules\Catalog\Controllers\GroupAttributesController;
use Modules\Catalog\Controllers\GroupsController;
use Modules\Catalog\Controllers\VariantsController;
use Modules\Catalog\Rules;

$migrations->setNamespace('Modules\Catalog');
check($migrations->latest(), 'Catalogue migration failed.');
$db->query('PRAGMA foreign_keys = ON');
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$plan = (int) $db->table('plans')->where('slug', 'free')->get()->getRowArray()['id'];
service('modules')->savePlan($plan, ['catalog']);
$provisioner = new TenantProvisioner($db);
$company = static fn (string $name): array => $provisioner->create(
    ['name' => $name, 'plan_id' => $plan],
    ['name' => 'Owner', 'email' => strtolower($name) . '@example.test'],
);
$first = $company('First');
$second = $company('Second');
$signIn = static function (array $account): void {
    session()->set('auth', [
        'logged_in' => true,
        'user' => ['id' => $account['user_id'], 'client_id' => $account['client_id'], 'name' => 'User', 'email' => 'x'],
    ]);
    service('roles')->refreshSession($account['user_id']);
};
$send = static function (string $controller, string $method, array $input = [], array $arguments = []): array {
    service('validation')->reset();
    $request = request($input);
    $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    $instance = new $controller();
    $instance->initController($request, service('response'), service('logger'));
    $answer = json_decode($instance->{$method}(...$arguments)->getJSON(), true);
    service('response')->setStatusCode(200);

    return $answer;
};
$wrong = static fn (array $answer): array => array_keys($answer['errors'] ?? []);
$count = static fn (string $table): int => $db->table('catalog_' . $table)->countAllResults();
$last = static fn (string $table): int => (int) $db->table('catalog_' . $table)->selectMax('id')->get()->getRowArray()['id'];

// Codes of GS1.
check(Rules::gtin('4006381333931') && Rules::gtin('96385074') && Rules::gln('4006381333931'), 'Valid code refused.');
foreach (['4006381333932', '400638133393', '', '4006381333931x', "4006381333931\n"] as $code) {
    check(!Rules::gtin($code), 'Invalid GTIN accepted.');
}
check(!Rules::gln('96385074'), 'Short GLN accepted.');
$countries = Rules::countries();
check(isset($countries['PT'], $countries['CN']) && !isset($countries['EU'], $countries['ZZ']), 'Wrong countries.');

// Suppliers.
$signIn($first);
$supplier = [
    'code' => 'S1',
    'legal_name' => 'Fios <b>',
    'country_code' => 'pt',
    'eori' => 'pt123',
    'status' => 'active',
];
check($wrong($send(SuppliersController::class, 'store')) === ['code', 'legal_name', 'country_code', 'status'], 'Required fields.');
check($wrong($send(SuppliersController::class, 'store', $supplier)) === ['country_code'], 'Unknown country accepted.');
$supplier['country_code'] = 'PT';
$invalid = [
    'gln' => '123',
    'email' => 'x',
    'phone' => '912345678',
    'eori' => '123',
    'status' => 'other',
    'code' => str_repeat('a', 81),
    'legal_name' => ['x'],
];
foreach ($invalid as $field => $value) {
    check($wrong($send(SuppliersController::class, 'store', [$field => $value] + $supplier)) === [$field], 'Accepted: ' . $field);
}
check($count('suppliers') === 0, 'An invalid supplier was created.');
check($send(SuppliersController::class, 'store', $supplier + ['client_id' => 999, 'id' => 77])['success'], 'Supplier not created.');
$supplierId = $last('suppliers');
$row = $db->table('catalog_suppliers')->get()->getRowArray();
check((int) $row['client_id'] === $first['client_id'] && $row['id'] != 77, 'The form chose the company or the id.');
check($row['eori'] === 'PT123' && $row['gln'] === null, 'Values were not normalized.');
check($wrong($send(SuppliersController::class, 'store', $supplier)) === ['code'], 'Repeated code accepted.');
check($send(SuppliersController::class, 'update', $supplier, [$supplierId])['success'], 'A record repeats itself.');
$page = call(SuppliersController::class, 'index');
check(str_contains($page, 'Fios &lt;b&gt;') && !str_contains($page, 'Fios <b>'), 'Page is not escaped.');
check(!str_contains(call(SuppliersController::class, 'index', ['q' => '%']), 'Fios'), 'The search accepts wildcards.');
check(str_contains(call(SuppliersController::class, 'index', ['q' => 'fio']), 'Fios'), 'The search found nothing.');

// Operators and facilities.
$operator = ['legal_name' => 'Factory', 'country_code' => 'PT', 'supplier_id' => (string) $supplierId];
check($send(OperatorsController::class, 'store', $operator)['success'], 'Operator not created.');
$operatorId = $last('operators');
check(
    $wrong($send(OperatorsController::class, 'store', ['contact_uri' => 'javascript:alert(1)'] + $operator)) === ['contact_uri'],
    'Unsafe address accepted.',
);
$facility = ['name' => 'Plant', 'operator_id' => (string) $operatorId, 'country_code' => 'PT'];
check($send(FacilitiesController::class, 'store', $facility)['success'], 'Facility not created.');
$facilityId = $last('facilities');

// Products, variants and operators of a product.
$product = ['sku' => 'P1', 'name' => 'Shirt', 'status' => 'draft', 'hs_code' => '610910', 'taric_code' => '6109100010'];
check($wrong($send(ProductsController::class, 'store', ['taric_code' => '6203420010'] + $product)) === ['taric_code'], 'TARIC and HS.');
check($wrong($send(ProductsController::class, 'store', ['hs_code' => '61'] + $product)) === ['hs_code'], 'Short HS accepted.');
check($send(ProductsController::class, 'store', $product)['success'], 'Product not created.');
$productId = $last('products');
$variant = ['sku' => 'P1-M', 'gtin' => '4006381333931', 'weight_kg' => '0.25'];
foreach (['gtin' => '4006381333932', 'weight_kg' => '-1', 'sku' => ''] as $field => $value) {
    check($wrong($send(VariantsController::class, 'storeIn', [$field => $value] + $variant, [$productId])) === [$field], 'Accepted: ' . $field);
}
$answer = $send(VariantsController::class, 'storeIn', $variant, [$productId]);
check($answer['success'] && str_ends_with($answer['url'], '/catalog/products/' . $productId), 'Variant not created.');
$variantId = $last('variants');
check($wrong($send(VariantsController::class, 'storeIn', $variant, [$productId])) === ['sku', 'gtin'], 'Repeated variant accepted.');
$link = ['operator_id' => (string) $operatorId, 'role_type' => 'manufacturer'];
check($send(ProductOperatorsController::class, 'storeIn', $link, [$productId])['success'], 'Operator not linked.');
check($wrong($send(ProductOperatorsController::class, 'storeIn', $link, [$productId])) === ['role_type'], 'Repeated role accepted.');
check($send(ProductOperatorsController::class, 'storeIn', ['role_type' => 'brand'] + $link, [$productId])['success'], 'Second role refused.');
check(str_contains(call(ProductsController::class, 'index'), '/catalog/products/' . $productId . '"'), 'The list does not open the product.');
$page = call(ProductsController::class, 'show', [], [$productId]);
check(str_contains($page, 'P1-M') && str_contains($page, 'Factory') && str_contains($page, '>0.25<') === false, 'Product page.');
check(preg_match('~\s0\.25\s~', $page) === 1, 'Weight is shown with extra zeros.');
check(!preg_match('~Catalog\.\w+~', $page), 'Missing text in the page.');

// A part only changes inside its own product.
$send(ProductsController::class, 'store', ['sku' => 'P2'] + $product);
$otherProduct = $last('products');
check(!$send(VariantsController::class, 'updateIn', $variant, [$otherProduct, $variantId])['success'], 'Variant changed product.');
check(!$send(VariantsController::class, 'deleteIn', [], [$otherProduct, $variantId])['success'], 'Variant deleted from another product.');

// Customs codes continue each other.
check($wrong($send(ProductsController::class, 'store', ['sku' => 'P3', 'cn_code' => '61091'] + $product)) === ['cn_code'], 'Short CN.');
check($wrong($send(ProductsController::class, 'store', ['sku' => 'P3', 'cn_code' => '62034200'] + $product)) === ['cn_code'], 'CN and HS.');
check(
    $wrong($send(ProductsController::class, 'store', ['sku' => 'P3', 'cn_code' => '61091000', 'taric_code' => '6109109999'] + $product))
        === ['taric_code'],
    'TARIC and CN.',
);

// Attributes chosen by the company.
$base = ['applies_to' => 'variant', 'all_products' => '1', 'is_required' => '0', 'position' => '1', 'status' => 'active'];
$ids = [];
foreach (['Colour' => 'list', 'Size' => 'list', 'Area' => 'number'] as $name => $type) {
    check($send(AttributesController::class, 'store', ['name' => $name, 'type' => $type] + $base)['success'], 'Not created: ' . $name);
    $ids[] = $last('attributes');
}
[$colorId, $listId, $areaId] = $ids;
check($send(OptionsController::class, 'storeIn', ['name' => 'Toasted green', 'position' => '0'], [$colorId])['success'], 'Option not created.');
$color = $last('attribute_options');
check($send(OptionsController::class, 'storeIn', ['name' => 'S', 'position' => '0'], [$listId])['success'], 'Option not created.');
$small = $last('attribute_options');
$attribute = [
    'name' => 'Lining',
    'applies_to' => 'product',
    'type' => 'yes_no',
    'all_products' => '1',
    'is_required' => '1',
    'position' => '1',
    'status' => 'active',
];
foreach (['type' => 'other', 'position' => '-1', 'is_required' => '2', 'name' => ''] as $field => $value) {
    check($wrong($send(AttributesController::class, 'store', [$field => $value] + $attribute)) === [$field], 'Accepted: ' . $field);
}
check($send(AttributesController::class, 'store', $attribute)['success'], 'Attribute not created.');
$liningId = $last('attributes');
check($wrong($send(AttributesController::class, 'store', $attribute)) === ['name'], 'Repeated attribute accepted.');
check($wrong($send(ProductsController::class, 'update', $product, [$productId])) === ["attribute_{$liningId}"], 'Required attribute.');
check($send(ProductsController::class, 'update', ["attribute_{$liningId}" => '0'] + $product, [$productId])['success'], 'The value 0 is refused.');
check($db->table('catalog_product_values')->get()->getRowArray()['value'] === '0', 'Value of the product not saved.');
$input = ["attribute_{$listId}" => (string) $small, "attribute_{$areaId}" => '1,75'] + $variant;
foreach (["attribute_{$listId}" => (string) $color, "attribute_{$areaId}" => 'x'] as $field => $value) {
    check($wrong($send(VariantsController::class, 'updateIn', [$field => $value] + $input, [$productId, $variantId])) === [$field], 'Accepted: ' . $field);
}
check($send(VariantsController::class, 'updateIn', $input, [$productId, $variantId])['success'], 'Attributes not saved.');
check($count('variant_values') === 2 && str_contains(call(ProductsController::class, 'show', [], [$productId]), '1.75'), 'Values not shown.');
// The option changes its name and the variant follows it; in use, it cannot be deleted nor the type changed.
$rename = ['name' => 'Small <i>', 'position' => '1'];
check($send(OptionsController::class, 'updateIn', $rename, [$listId, $small])['success'], 'Option not renamed.');
check(str_contains(call(ProductsController::class, 'show', [], [$productId]), 'Small &lt;i&gt;'), 'The variant lost the option.');
check(str_contains(call(AttributesController::class, 'show', [], [$listId]), 'Small &lt;i&gt;'), 'Page of the attribute.');
check($wrong($send(OptionsController::class, 'storeIn', $rename, [$listId])) === ['name'], 'Repeated option accepted.');
check(!$send(OptionsController::class, 'updateIn', $rename, [$colorId, $small])['success'], 'Option changed attribute.');
check(!$send(OptionsController::class, 'deleteIn', [], [$listId, $small])['success'], 'Option in use deleted.');
check(!$send(AttributesController::class, 'delete', [], [$listId])['success'], 'Attribute in use deleted.');
$size = ['name' => 'Size', 'applies_to' => 'variant', 'type' => 'list', 'all_products' => '1', 'is_required' => '0', 'position' => '1', 'status' => 'active'];
check($wrong($send(AttributesController::class, 'update', ['type' => 'text'] + $size, [$listId])) === ['type'], 'Type changed with values.');
// Archived: leaves the forms, keeps the values.
check($send(AttributesController::class, 'update', ['status' => 'archived'] + $size, [$listId])['success'], 'Attribute not archived.');
check($send(VariantsController::class, 'updateIn', $variant, [$productId, $variantId])['success'], 'Variant not saved.');
$values = $db->table('catalog_variant_values')->get()->getResultArray();
check(count($values) === 1 && (int) $values[0]['attribute_id'] === $listId, 'An empty value stays, or an archived one was lost.');

// Each type of product has its own fields.
check($send(GroupsController::class, 'store', ['name' => 'Car'])['success'], 'Type not created.');
$carId = $last('groups');
check($wrong($send(GroupsController::class, 'store', ['name' => 'Car'])) === ['name'], 'Repeated type accepted.');
$send(GroupsController::class, 'store', ['name' => 'Drink']);
$drinkId = $last('groups');
$engine = ['name' => 'Engine', 'type' => 'text', 'all_products' => '0'] + $attribute;
check($send(AttributesController::class, 'store', $engine)['success'], 'Attribute of a type not created.');
$engineId = $last('attributes');
$send(AttributesController::class, 'store', ['name' => 'Seats', 'applies_to' => 'variant'] + $engine);
$seatsId = $last('attributes');
check($wrong($send(GroupAttributesController::class, 'storeIn', ['attribute_id' => (string) $liningId], [$carId])) === ['attribute_id'], 'General.');
foreach ([$engineId, $seatsId] as $id) {
    check($send(GroupAttributesController::class, 'storeIn', ['attribute_id' => (string) $id], [$carId])['success'], 'Attribute not chosen.');
    check($wrong($send(GroupAttributesController::class, 'storeIn', ['attribute_id' => (string) $id], [$carId])) === ['attribute_id'], 'Twice.');
}
$linkId = $last('group_attributes');
// The category brings the groups to everything inside it.
$category = static function (string $name, ?int $parent = null, array $groups = []) use ($send, $last): int {
    $input = ['name' => $name, 'parent_id' => (string) $parent, 'groups' => array_map(strval(...), $groups)];
    check($send(CategoriesController::class, 'store', $input)['success'], 'Category not created: ' . $name);

    return $last('categories');
};
$vehicles = $category('Vehicles', null, [$carId]);
$sports = $category('Sports', $vehicles);
$racing = $category('Racing', $sports);
$drinks = $category('Drinks', null, [$drinkId]);
check($wrong($send(CategoriesController::class, 'store', ['name' => 'Drinks'])) === ['name'], 'Repeated category accepted.');
check($send(CategoriesController::class, 'store', ['name' => 'Sports', 'parent_id' => (string) $drinks])['success'], 'Same name in another branch.');
check($wrong($send(CategoriesController::class, 'store', ['name' => 'X', 'groups' => ['999']])) === ['groups'], 'Unknown group accepted.');
$move = ['name' => 'Vehicles', 'parent_id' => (string) $racing, 'groups' => [(string) $carId]];
check($wrong($send(CategoriesController::class, 'update', $move, [$vehicles])) === ['parent_id'], 'A category is inside itself.');
$deep = $racing;
for ($level = 4; $level <= 10; $level++) {
    $deep = $category('Level ' . $level, $deep);
}
check($wrong($send(CategoriesController::class, 'store', ['name' => 'X', 'parent_id' => (string) $deep])) === ['parent_id'], 'Too many levels.');
$move['parent_id'] = (string) $drinks;
check($wrong($send(CategoriesController::class, 'update', $move, [$vehicles])) === ['parent_id'], 'Moved with too many levels.');
$car = ['sku' => 'CAR', 'category_id' => (string) $racing, "attribute_{$liningId}" => '1'] + $product;
$drink = ['sku' => 'DRINK', 'category_id' => (string) $drinks, "attribute_{$engineId}" => 'V8'] + $car;
check($wrong($send(ProductsController::class, 'store', $car)) === ["attribute_{$engineId}"], 'Required field of the category.');
check($send(ProductsController::class, 'store', ["attribute_{$engineId}" => 'V8'] + $car)['success'], 'Car not created.');
$carProduct = $last('products');
check($send(ProductsController::class, 'store', $drink)['success'], 'A drink asks for an engine.');
$drinkProduct = $last('products');
$engines = $db->table('catalog_product_values')->where('attribute_id', $engineId)->get()->getResultArray();
check(count($engines) === 1 && (int) $engines[0]['product_id'] === $carProduct, 'A drink has an engine.');
$page = call(ProductsController::class, 'show', [], [$carProduct]);
check(str_contains($page, 'Engine') && str_contains($page, 'Vehicles › Sports › Racing'), 'Page of the car.');
check(!preg_match('~Engine|Seats~', call(ProductsController::class, 'show', [], [$drinkProduct])), 'The drink shows fields of the car.');
$seat = ['sku' => 'SEAT', 'gtin' => ''] + $variant;
check($wrong($send(VariantsController::class, 'storeIn', $seat, [$carProduct])) === ["attribute_{$seatsId}"], 'Variant of the car.');
check($send(VariantsController::class, 'storeIn', $seat, [$drinkProduct])['success'], 'Variant of the drink.');
// A product can have more groups than its category.
$both = ['groups' => [(string) $carId, (string) $drinkId]] + $drink;
check($send(ProductsController::class, 'update', $both, [$drinkProduct])['success'] && $count('product_groups') === 2, 'Groups not saved.');
check(str_contains(call(ProductsController::class, 'show', [], [$drinkProduct]), 'Engine'), 'The group of the product is not used.');
check($send(ProductsController::class, 'update', $drink, [$drinkProduct])['success'] && $count('product_groups') === 0, 'Groups not removed.');
foreach ([[GroupsController::class, $carId], [CategoriesController::class, $sports], [CategoriesController::class, $racing]] as [$controller, $id]) {
    check(!$send($controller, 'delete', [], [$id])['success'], 'In use and deleted: ' . $controller);
}
$form = call(ProductsController::class, 'index');
check(substr_count($form, '<div class="col-md-6" data-groups="' . $carId . '"') === 2, 'The form does not know the group of each field.');
check(str_contains($form, 'value="' . $racing . '" data-groups="' . $carId . '"'), 'The form does not know the groups of the category.');

// RFID.
$tag = '30340789000C0E42DFDC1C35';
check($wrong($send(ProductsController::class, 'store', ['sku' => 'R1', 'rfid' => '303407890'] + $drink)) === ['rfid'], 'Wrong RFID accepted.');
check($send(ProductsController::class, 'store', ['sku' => 'R1', 'rfid' => strtolower($tag)] + $drink)['success'], 'RFID refused.');
check($wrong($send(ProductsController::class, 'store', ['sku' => 'R2', 'rfid' => $tag] + $drink)) === ['rfid'], 'Repeated RFID accepted.');

// What is in use stays.
foreach ([[SuppliersController::class, $supplierId], [OperatorsController::class, $operatorId], [ProductsController::class, $productId]] as [$controller, $id]) {
    check(!$send($controller, 'delete', [], [$id])['success'], 'A record in use was deleted: ' . $controller);
}

// Another company sees and changes nothing.
$tables = [
    'suppliers', 'operators', 'facilities', 'categories', 'category_groups', 'products', 'product_groups',
    'variants', 'product_operators', 'groups', 'group_attributes', 'attributes', 'attribute_options', 'product_values', 'variant_values',
];
$snapshot = static fn (): array => array_map(static fn (string $table): array => $db->table('catalog_' . $table)->get()->getResultArray(), $tables);
$before = $snapshot();
$signIn($second);
$forms = [
    [SuppliersController::class, $supplierId, $supplier],
    [OperatorsController::class, $operatorId, ['supplier_id' => ''] + $operator],
    [FacilitiesController::class, $facilityId, $facility],
    [ProductsController::class, $productId, $product],
    [AttributesController::class, $listId, $size],
    [GroupsController::class, $carId, ['name' => 'Car']],
    [CategoriesController::class, $racing, ['name' => 'Racing']],
];
foreach ($forms as [$controller, $id, $input]) {
    check(!$send($controller, 'update', $input, [$id])['success'], 'Edited in another company: ' . $controller);
    check(!$send($controller, 'delete', [], [$id])['success'], 'Deleted in another company: ' . $controller);
    check(!preg_match('~Fios|Factory|Plant|Shirt~', call($controller, 'index')), 'Listed in another company: ' . $controller);
}
throws(PageNotFoundException::class, static fn () => call(ProductsController::class, 'show', [], [$productId]), 'Product opened.');
foreach (['storeIn' => [$productId], 'updateIn' => [$productId, $variantId], 'deleteIn' => [$productId, $variantId]] as $method => $arguments) {
    check(!$send(VariantsController::class, $method, ['sku' => 'X', 'gtin' => ''] + $variant, $arguments)['success'], 'Variant: ' . $method);
}
foreach (['storeIn' => [$listId], 'updateIn' => [$listId, $small], 'deleteIn' => [$listId, $small]] as $method => $arguments) {
    check(!$send(OptionsController::class, $method, ['name' => 'X', 'position' => '0'], $arguments)['success'], 'Option: ' . $method);
}
foreach (['storeIn' => [$carId], 'updateIn' => [$carId, $linkId], 'deleteIn' => [$carId, $linkId]] as $method => $arguments) {
    $answer = $send(GroupAttributesController::class, $method, ['attribute_id' => (string) $engineId], $arguments);
    check(!$answer['success'], 'Type: ' . $method);
}
check($wrong($send(ProductsController::class, 'store', ['groups' => [(string) $carId]] + $car)) === ['category_id', 'groups'], 'Category.');
check($wrong($send(OperatorsController::class, 'store', $operator)) === ['supplier_id'], 'Linked to a supplier of another company.');
check($wrong($send(FacilitiesController::class, 'store', $facility)) === ['operator_id'], 'Linked to an operator of another company.');
check($snapshot() === $before, 'Another company changed the data.');
throws(
    DatabaseException::class,
    static fn () => $db->table('catalog_operators')->insert([
        'client_id' => $second['client_id'],
        'supplier_id' => $supplierId,
        'legal_name' => 'X',
        'country_code' => 'PT',
    ]),
    'The database accepted a link between companies.',
);
check($send(SuppliersController::class, 'store', $supplier)['success'], 'The same code is refused in another company.');

// Every route asks for the permission of its area, and csrf to change data.
$routes = Config\Services::routes(false);
$routes->loadRoutes();
$checked = 0;
foreach (['GET', 'POST'] as $verb) {
    $routes->setHTTPVerb($verb);
    foreach (array_keys($routes->getRoutes($verb)) as $route) {
        if (!str_starts_with($route, 'catalog/')) {
            continue;
        }
        $filters = $routes->getFiltersForRoute($route, $verb);
        $area = explode('/', $route)[1];
        check(str_contains(implode(',', $filters), "authpermission:catalog.{$area}."), 'Route without permission: ' . $route);
        check($verb === 'GET' || in_array('csrf', $filters, true), 'Route without csrf: ' . $route);
        $checked++;
    }
}
check($checked === 43, 'Unexpected number of routes: ' . $checked);

// Texts and removal of a company.
$labels = array_keys(require ROOTPATH . 'modules/Catalog/Language/pt/Catalog.php');
foreach (config(Config\App::class)->supportedLocales as $locale) {
    check(array_keys(require ROOTPATH . "modules/Catalog/Language/{$locale}/Catalog.php") === $labels, 'Missing texts: ' . $locale);
}
$db->table('clients')->where('id', $first['client_id'])->delete();
foreach ($tables as $table) {
    check($db->table('catalog_' . $table)->where('client_id', $first['client_id'])->countAllResults() === 0, 'Data left in ' . $table);
}

echo 'PASS: catalogue validation, relations, permissions and company isolation.' . PHP_EOL;
ob_end_flush();
