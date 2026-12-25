<?php

/** Run: php tests/integration/channels.php. Channels: keys, names, import, export and company isolation. */
require __DIR__ . '/_boot.php';

use App\Services\Platform\TenantProvisioner;
use CodeIgniter\Exceptions\PageNotFoundException;
use Modules\Catalog\Controllers\AttributesController;
use Modules\Catalog\Controllers\CategoriesController;
use Modules\Catalog\Controllers\OptionsController;
use Modules\Channels\Controllers\ChannelsController;
use Modules\Channels\Controllers\FieldsController;
use Modules\Channels\Controllers\NamesController;
use Modules\Channels\Controllers\ProductCodesController;
use Modules\Channels\Controllers\TransfersController;
use Modules\Channels\Controllers\VariantCodesController;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Services\ChannelException;
use Modules\Channels\Services\Feed;
use Modules\Channels\Services\Http;
use Modules\Channels\Services\ProductExport;
use Modules\Channels\Services\ProductImport;

foreach (['Modules\Catalog', 'Modules\Channels'] as $namespace) {
    $runner = new CodeIgniter\Database\MigrationRunner(config(Config\Migrations::class), $db);
    $runner->setNamespace($namespace);
    check($runner->latest(), 'Migration failed: ' . $namespace);
}
$db->query('PRAGMA foreign_keys = ON');
$encryption = new Config\Encryption();
$encryption->key = str_repeat('k', 32);
Config\Services::injectMock('encrypter', (new CodeIgniter\Encryption\Encryption($encryption))->initialize($encryption));
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$plans = array_column($db->table('plans')->get()->getResultArray(), 'id', 'slug');
service('modules')->savePlan((int) $plans['free'], ['catalog', 'channels']);
$db->table('plans')->update(['has_automation' => 1, 'limits' => null]);
service('modules')->savePlan((int) $plans['starter'], ['channels']);
$provisioner = new TenantProvisioner($db);
$company = static fn (string $name, string $plan = 'free'): array => $provisioner->create(
    ['name' => $name, 'plan_id' => $plans[$plan]],
    ['name' => 'Owner', 'email' => strtolower($name) . '@example.test'],
);
$first = $company('First');
$second = $company('Second');
$third = $company('Third', 'starter');
check(service('modules')->enabledFor($first['client_id']) === ['catalog', 'channels'], 'Modules of the plan.');
check(service('modules')->enabledFor($third['client_id']) === [], 'Channels opened without the catalogue.');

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
$last = static fn (string $table): int => (int) $db->table($table)->selectMax('id')->get()->getRowArray()['id'];
$count = static fn (string $table, array $where = []): int => $db->table($table)->where($where)->countAllResults();
$one = static fn (string $table, array $where): array => $db->table($table)->where($where)->get()->getRowArray();
$ok = static function (array $answer, string $message): void {
    check($answer['success'], $message . ' ' . json_encode($answer, JSON_UNESCAPED_UNICODE));
};

// Our catalogue: the colour is "Toasted green".
$signIn($first);
$attribute = ['type' => 'list', 'applies_to' => 'variant', 'all_products' => '1', 'is_required' => '0', 'position' => '0', 'status' => 'active'];
$ok($send(AttributesController::class, 'store', ['name' => 'Colour'] + $attribute), 'Attribute.');
$colour = $last('catalog_attributes');
$ok($send(OptionsController::class, 'storeIn', ['name' => 'Toasted green', 'position' => '0'], [$colour]), 'Option.');
$green = $last('catalog_attribute_options');
$ok($send(AttributesController::class, 'store', ['name' => 'Size'] + $attribute), 'Attribute.');
$size = $last('catalog_attributes');
$ok($send(OptionsController::class, 'storeIn', ['name' => 'M', 'position' => '0'], [$size]), 'Option.');
$medium = $last('catalog_attribute_options');
$ok($send(CategoriesController::class, 'store', ['name' => 'Women']), 'Category.');
$women = $last('catalog_categories');
$ok($send(CategoriesController::class, 'store', ['name' => 'Knitwear', 'parent_id' => (string) $women]), 'Category.');
$knitwear = $last('catalog_categories');

// Channels and their keys.
$file = ['name' => 'Supplier', 'direction' => 'both', 'connection' => 'file', 'status' => 'active', 'auth' => 'none', 'item_path' => 'products/product'];
foreach (['name' => '', 'direction' => 'x', 'connection' => 'x', 'item_path' => 'product', 'variant_path' => 'a b'] as $field => $value) {
    check($wrong($send(ChannelsController::class, 'store', [$field => $value] + $file)) === [$field], 'Accepted: ' . $field);
}
$ok($send(ChannelsController::class, 'store', $file), 'Channel not created.');
$channelId = $last('channels');
$api = [
    'name' => 'Shop',
    'connection' => 'api_json',
    'item_path' => 'data',
    'variant_path' => 'variants',
    'import_url' => 'https://api.example.com/products',
    'export_url' => 'https://api.example.com/import',
    'auth' => 'bearer',
    'secret' => 'key-123',
] + $file;
foreach (['import_url' => 'http://api.example.com', 'export_url' => '', 'secret' => '', 'auth_name' => "X\r\nY"] as $field => $value) {
    check($wrong($send(ChannelsController::class, 'store', [$field => $value] + $api)) === [$field], 'Accepted: ' . $field);
}
$ok($send(ChannelsController::class, 'store', $api), 'API channel not created.');
$apiId = $last('channels');
$saved = $one('channels', ['id' => $apiId])['secret'];
check(!str_contains($saved, 'key-123') && !str_contains(base64_decode($saved), 'key-123'), 'The key is not encrypted.');
$pages = call(ChannelsController::class, 'index') . call(ChannelsController::class, 'show', [], [$apiId]);
check(!str_contains($pages, $saved) && !str_contains($pages, 'key-123'), 'The key is in the page.');
$ok($send(ChannelsController::class, 'update', ['secret' => ''] + $api, [$apiId]), 'An empty key does not keep the saved one.');
check($one('channels', ['id' => $apiId])['secret'] === $saved, 'The key was lost.');
$other = ['secret' => '', 'export_url' => 'https://other.example.com/'] + $api;
check($wrong($send(ChannelsController::class, 'update', $other, [$apiId])) === ['secret'], 'The key can be sent to another server.');
foreach ($db->table('audit_logs')->get()->getResultArray() as $log) {
    check(!str_contains((string) $log['changes'], $saved), 'The key is in the action log.');
}

// Only public https addresses.
foreach (['http://example.com', 'https://127.0.0.1/', 'https://localhost/', 'https://10.0.0.1/', 'https://169.254.169.254/', 'https://[::1]/', 'https://a:b@example.com/'] as $url) {
    throws(ChannelException::class, static fn () => (new Http())->send('GET', $url), 'Internal address reached: ' . $url);
}

// Fields.
$map = static function (int $channel, array $fields) use ($send, $ok): void {
    foreach ($fields as $field => $path) {
        $ok($send(FieldsController::class, 'storeIn', ['field' => $field, 'path' => $path], [$channel]), 'Field: ' . $field);
    }
};
foreach (['../x', 'a//b', '@a/b', '1a', 'a b'] as $path) {
    check($wrong($send(FieldsController::class, 'storeIn', ['field' => 'product.sku', 'path' => $path], [$channelId])) === ['path'], $path);
}
$rows = static fn (string $xml): array => Feed::read($xml, false, 'products/product');
$run = static fn (array $items, ?int $id = null): array => (new ProductImport(model(ChannelModel::class)->find($id ?? $channelId)))->run($items);
throws(ChannelException::class, static fn () => $run([['a' => '1']]), 'Imported without knowing the code.');
$map($channelId, [
    'product.code' => '@id',
    'product.name' => 'title',
    'product.category_id' => 'category',
    'variant.code' => 'variant/@id',
    "variant.attribute_{$colour}" => 'variant/colour',
    "variant.attribute_{$size}" => 'variant/size',
    'variant.weight_kg' => 'variant/weight',
]);
check($wrong($send(FieldsController::class, 'storeIn', ['field' => 'product.code', 'path' => 'x'], [$channelId])) === ['field'], 'Repeated field.');

// Unreadable or dangerous files.
$bomb = '<?xml version="1.0"?><!DOCTYPE p [<!ENTITY x SYSTEM "file:///etc/passwd">]><products><product id="1"><title>&x;</title></product></products>';
foreach (['', 'text', '<products>', '<products/>', '<other><product id="1"/></other>', $bomb] as $content) {
    throws(ChannelException::class, static fn () => $rows($content), 'Accepted: ' . $content);
}

// The supplier writes "yellow". Nobody guesses: it waits until someone says what it is.
$xml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<products>
    <product id="A1"><title>Jumper &amp; co</title><category>Women &gt; Knitwear</category>
        <variant id="A1-Y"><colour>Yellow</colour><size>m</size><weight>0,35</weight></variant></product>
    <product id="A1"><title>Jumper &amp; co</title><category>Women &gt; Knitwear</category>
        <variant id="A1-G"><colour>Toasted green</colour><size>M</size></variant></product>
    <product id=""><title>Nothing</title></product>
</products>
XML;
$result = $run($rows($xml));
check([$result['total'], $result['created'], $result['updated'], $result['failed']] === [3, 0, 1, 2], 'First import: ' . json_encode($result));
check($count('catalog_products') === 1 && $count('catalog_variants') === 1, 'Records of the first import.');
$product = $one('catalog_products', ['sku' => 'A1']);
check($product['status'] === 'draft' && (int) $product['category_id'] === $knitwear, 'Product of the first import.');
$pending = $one('channel_names', ['channel_id' => $channelId]);
check($pending['name'] === 'Yellow' && $pending['option_id'] === null && $count('channel_names') === 1, 'The new colour is not waiting.');
$run($rows($xml));
check($count('channel_names') === 1, 'The same name waits twice.');
check(str_contains(call(ChannelsController::class, 'show', [], [$channelId]), lang('Channels.pending', [1])), 'Nobody is told of the new name.');
$yellow = ['name' => 'Yellow', 'direction' => 'import', 'target' => 'o' . $medium];
check($wrong($send(NamesController::class, 'updateIn', $yellow, [$channelId, $pending['id']])) === ['target'], 'A colour became a size.');
$yellow['target'] = 'o' . $green;
$ok($send(NamesController::class, 'updateIn', $yellow, [$channelId, $pending['id']]), 'Name not chosen.');
check($wrong($send(NamesController::class, 'storeIn', $yellow, [$channelId])) === ['name'], 'Repeated name accepted.');
$result = $run($rows($xml));
check([$result['created'], $result['updated'], $result['failed']] === [0, 1, 1], 'Second import: ' . json_encode($result));
$variant = $one('catalog_variants', ['sku' => 'A1-Y']);
check((float) $variant['weight_kg'] === 0.35, 'Weight with a comma.');
check((int) $one('catalog_variant_values', ['variant_id' => $variant['id'], 'attribute_id' => $colour])['option_id'] === $green, 'Yellow is not toasted green.');

// Importing the same again changes nothing, and what does not come stays.
$changes = $count('audit_logs');
$result = $run($rows($xml));
check([$result['created'], $result['updated'], $result['failed']] === [0, 0, 1] && $count('audit_logs') === $changes, 'It is not repeatable.');
$db->table('catalog_products')->where('id', $product['id'])->update(['sku' => 'OURS-1', 'brand' => 'Brand', 'status' => 'active']);
$result = $run($rows('<products><product id="A1"><title>New name</title></product></products>'));
$after = $one('catalog_products', ['id' => $product['id']]);
check($result['updated'] === 1 && $count('catalog_products') === 1, 'The code of the channel did not find the product.');
check([$after['sku'], $after['name'], $after['brand'], $after['status']] === ['OURS-1', 'New name', 'Brand', 'active'], 'Something was lost.');
check((int) $after['category_id'] === $knitwear, 'The category was lost.');

// Codes can also be written by hand.
$code = ['sku' => 'OURS-1', 'code' => 'Z9'];
check($wrong($send(ProductCodesController::class, 'storeIn', $code, [$channelId])) === ['sku'], 'Second code for the same product.');
check($wrong($send(ProductCodesController::class, 'storeIn', ['sku' => 'NONE'] + $code, [$channelId])) === ['sku'], 'Unknown SKU accepted.');
$ok($send(ProductCodesController::class, 'storeIn', $code, [$apiId]), 'Code not saved.');
check(str_contains(call(VariantCodesController::class, 'indexIn', [], [$channelId]), 'A1-G'), 'Codes are not shown.');

// Export: each channel receives its own name and code.
$ok($send(NamesController::class, 'storeIn', ['name' => 'Olive <1>', 'direction' => 'export', 'target' => 'o' . $green], [$channelId]), 'Name.');
check(
    $wrong($send(NamesController::class, 'storeIn', ['name' => 'X', 'direction' => 'export', 'target' => 'o' . $green], [$channelId])) === ['target'],
    'Two names for the same colour in an export.',
);
$export = static fn (int $id): array => (new ProductExport(model(ChannelModel::class)->find($id)))->items();
$sent = Feed::write($export($channelId), false, 'products/product');
$again = $rows($sent);
check(count($again) === 2 && Feed::value($again[0], '@id') === 'A1', 'Export: ' . $sent);
check(Feed::value($again[0], 'variant/colour') === 'Olive <1>' && Feed::value($again[0], 'category') === 'Women › Knitwear', 'Names of the export.');
check(array_unique([Feed::value($again[0], 'variant/size'), Feed::value($again[1], 'variant/size')]) === ['M'], 'Without other name, ours is sent.');

// API with a list of variants inside each product.
$map($apiId, [
    'product.code' => 'id',
    'product.sku' => 'ref',
    'product.name' => 'name',
    'variant.sku' => 'sku',
    "variant.attribute_{$colour}" => 'options/colour',
]);
$http = new class () extends Http {
    public array $calls = [];
    public string $answer = '';

    public function send(string $method, string $url, array $headers = [], ?string $body = null): string
    {
        $this->calls[] = [$method, $url, $headers, $body];

        return $this->answer;
    }
};
Config\Services::injectMock('channelHttp', $http);
$http->answer = json_encode(['data' => [
    ['id' => 77, 'ref' => 'API-1', 'name' => 'Coat', 'variants' => [
        ['sku' => 'API-1-S', 'options' => ['colour' => 'Toasted green']],
        ['sku' => 'API-1-L', 'options' => ['colour' => 'Toasted green']],
    ]],
    ['id' => 78, 'ref' => 'API-2', 'name' => 'Bag', 'variants' => []],
]]);
$ok($send(TransfersController::class, 'import', [], [$apiId]), 'API import.');
check($http->calls[0][0] === 'GET' && in_array('Authorization: Bearer key-123', $http->calls[0][2], true), 'The key was not used.');
$coat = $one('catalog_products', ['sku' => 'API-1']);
check($count('catalog_variants', ['product_id' => $coat['id']]) === 2 && $count('catalog_products') === 3, 'Products of the API.');
check($one('channel_products', ['channel_id' => $apiId, 'product_id' => $coat['id']])['code'] === '77', 'Code of the API.');
$db->table('catalog_products')->where('id', $coat['id'])->update(['status' => 'active']);
$ok($send(TransfersController::class, 'export', [], [$apiId]), 'API export.');
$body = json_decode($http->calls[1][3], true)['data'];
$found = array_values(array_filter($body, static fn (array $item): bool => $item['ref'] === 'API-1'))[0];
check($http->calls[1][0] === 'POST' && count($body) === 2 && $found['id'] === '77' && count($found['variants']) === 2, 'Sent: ' . $http->calls[1][3]);
check($found['variants'][0]['options']['colour'] === 'Toasted green', 'Nested value of the export.');
$http->answer = 'error page';
check(!$send(TransfersController::class, 'import', [], [$apiId])['success'], 'Unreadable answer accepted.');
$runs = array_column($db->table('channel_runs')->orderBy('id')->get()->getResultArray(), 'status');
check($runs === ['done', 'done', 'failed'], 'History: ' . implode(',', $runs));

// The channel decides the direction, and the products have their own permissions.
$ok($send(ChannelsController::class, 'update', ['direction' => 'export', 'secret' => ''] + $api, [$apiId]), 'Direction.');
check(!$send(TransfersController::class, 'import', [], [$apiId])['success'], 'Imported from an export channel.');
$auth = session('auth');
session()->set('auth', ['permissions' => array_diff_key($auth['permissions'], ['catalog.products.view' => 1])] + $auth);
check(!auth_can('catalog.products.view') && !$send(TransfersController::class, 'export', [], [$apiId])['success'], 'Export without permission.');
session()->set('auth', $auth);

// Another company sees and changes nothing.
$tables = ['channels', 'channel_fields', 'channel_names', 'channel_products', 'channel_variants', 'channel_runs', 'catalog_products', 'catalog_variants'];
$snapshot = static fn (): array => array_map(static fn (string $table): array => $db->table($table)->get()->getResultArray(), $tables);
$before = $snapshot();
$fieldId = $last('channel_fields');
$nameId = $last('channel_names');
$codeId = $last('channel_products');
$signIn($second);
$attempts = [
    [ChannelsController::class, 'update', $file, [$channelId]],
    [ChannelsController::class, 'delete', [], [$channelId]],
    [TransfersController::class, 'import', [], [$channelId]],
    [TransfersController::class, 'export', [], [$apiId]],
    [FieldsController::class, 'storeIn', ['field' => 'product.brand', 'path' => 'x'], [$channelId]],
    [FieldsController::class, 'deleteIn', [], [$apiId, $fieldId]],
    [NamesController::class, 'updateIn', $yellow, [$channelId, $nameId]],
    [NamesController::class, 'deleteIn', [], [$channelId, $nameId]],
    [ProductCodesController::class, 'updateIn', $code, [$apiId, $codeId]],
];
foreach ($attempts as [$controller, $method, $input, $arguments]) {
    check(!$send($controller, $method, $input, $arguments)['success'], "Another company: {$controller}::{$method}");
}
foreach ([[ChannelsController::class, 'show'], [NamesController::class, 'indexIn'], [ProductCodesController::class, 'indexIn']] as [$controller, $method]) {
    throws(PageNotFoundException::class, static fn () => call($controller, $method, [], [$channelId]), 'Opened: ' . $controller);
}
check(!preg_match('~Supplier|Shop~', call(ChannelsController::class, 'index')), 'Listed in another company.');
check($snapshot() === $before, 'Another company changed the data.');
$ok($send(ChannelsController::class, 'store', $file), 'Channel of the second company.');
$own = $last('channels');
check($wrong($send(NamesController::class, 'storeIn', $yellow, [$own])) === ['target'], 'Used an option of another company.');
check($wrong($send(ProductCodesController::class, 'storeIn', $code, [$own])) === ['sku'], 'Used a product of another company.');
$map($own, ['product.sku' => '@id', 'product.name' => 'title']);
$run($rows('<products><product id="OURS-1"><title>Same code</title></product></products>'), $own);
check($one('catalog_products', ['id' => $product['id']])['name'] === 'New name', 'An import reached another company.');
check($count('catalog_products', ['client_id' => $second['client_id']]) === 1, 'Product of the second company.');

// Every route asks for permission, and csrf to change data.
$routes = Config\Services::routes(false);
$routes->loadRoutes();
$checked = 0;
foreach (['GET', 'POST'] as $verb) {
    $routes->setHTTPVerb($verb);
    foreach (array_keys($routes->getRoutes($verb)) as $route) {
        if (!preg_match('~^channels(/|$)~', $route)) {
            continue;
        }
        $filters = $routes->getFiltersForRoute($route, $verb);
        // The prices are in the page of the product and follow its permission.
        $permission = str_contains($route, '/prices') ? 'catalog.products.update' : 'channels.channels.';
        check(str_contains(implode(',', $filters), 'authpermission:' . $permission), 'Route without permission: ' . $route);
        check($verb === 'GET' || in_array('csrf', $filters, true), 'Route without csrf: ' . $route);
        $checked++;
    }
}
check($checked === 28, 'Unexpected number of routes: ' . $checked);

// Texts and removal of a company.
$labels = array_keys(require ROOTPATH . 'modules/Channels/Language/pt/Channels.php');
foreach (config(Config\App::class)->supportedLocales as $locale) {
    check(array_keys(require ROOTPATH . "modules/Channels/Language/{$locale}/Channels.php") === $labels, 'Missing texts: ' . $locale);
}
check(!preg_match('~(Channels|Catalog)\.\w+~', $pages), 'Missing text in the page.');
$db->table('clients')->where('id', $first['client_id'])->delete();
foreach ($tables as $table) {
    check($count($table, ['client_id' => $first['client_id']]) === 0, 'Data left in ' . $table);
}

echo 'PASS: channel keys, names, import, export and company isolation.' . PHP_EOL;
ob_end_flush();
