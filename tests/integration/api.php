<?php

/** Run: php tests/integration/api.php. The API: keys, reading, sending and company isolation. */
require __DIR__ . '/_boot.php';

use App\Services\Platform\TenantProvisioner;
use Modules\Api\Controllers\ApiController;
use Modules\Api\Controllers\DocsController;
use Modules\Api\Controllers\KeysController;
use Modules\Catalog\Controllers\AttributesController;
use Modules\Catalog\Controllers\OptionsController;
use Modules\Channels\Controllers\ChannelsController;
use Modules\Channels\Controllers\FieldsController;

foreach (['Modules\Catalog', 'Modules\Channels', 'Modules\Api'] as $namespace) {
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
service('modules')->savePlan((int) $plans['free'], ['catalog', 'channels', 'api']);
service('modules')->savePlan((int) $plans['starter'], ['channels']);
$provisioner = new TenantProvisioner($db);
$company = static fn (string $name, string $plan = 'free'): array => $provisioner->create(
    ['name' => $name, 'plan_id' => $plans[$plan]],
    ['name' => 'Owner', 'email' => strtolower($name) . '@example.test'],
);
$first = $company('First');
$second = $company('Second');
$third = $company('Third', 'starter');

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

$signIn($first);
$attribute = ['type' => 'list', 'applies_to' => 'variant', 'all_products' => '1', 'is_required' => '0', 'position' => '0', 'status' => 'active'];
$ok($send(AttributesController::class, 'store', ['name' => 'Cor'] + $attribute), 'Attribute.');
$ok($send(OptionsController::class, 'storeIn', ['name' => 'Verde', 'position' => '0'], [$last('catalog_attributes')]), 'Option.');

/** @return array{0: int, 1: array} */
$ask = static function (string $method, ?string $key, array $query = [], ?array $body = null, array $arguments = []): array {
    service('validation')->reset();
    // No session: the key is all that there is.
    session()->remove('auth');
    $request = request($query);
    if ($key !== null) {
        $request->setHeader('Authorization', 'Bearer ' . $key);
    }
    if ($body !== null) {
        $request->setBody(json_encode($body));
    }
    $response = new CodeIgniter\HTTP\Response(config(Config\App::class));
    $instance = new ApiController();
    $instance->initController($request, $response, service('logger'));
    $answer = $instance->{$method}(...$arguments);

    return [$answer->getStatusCode(), json_decode($answer->getBody(), true)];
};
$create = static function (array $data) use ($send, $ok): string {
    $ok($send(KeysController::class, 'store', $data + ['access' => 'read', 'costs' => '0', 'status' => 'active']), 'Key.');
    $key = session('api_new_key');
    check(str_contains(call(KeysController::class, 'index'), $key) && !str_contains(call(KeysController::class, 'index'), $key), 'The key is not shown exactly once.');

    return $key;
};
$read = $create(['name' => 'Shop']);
$write = $create(['name' => 'Warehouse', 'access' => 'write', 'costs' => '1']);
check(!str_contains(json_encode($db->table('api_keys')->get()->getResultArray()), $read), 'The key is saved.');
check(!str_contains(json_encode($db->table('audit_logs')->get()->getResultArray()), $read), 'The key is in the action log.');
check(str_contains(call(DocsController::class, 'index'), 'attributes/cor'), 'Wrong documentation.');

foreach ([null, 'x', 'upk_' . str_repeat('0', 48)] as $bad) {
    check($ask('products', $bad)[0] === 401, 'A wrong key opened the API.');
}
$product = ['sku' => 'A/1', 'name' => 'Shirt', 'price' => 19.9, 'cost_price' => 7.5, 'variants' => [['sku' => 'A1-M', 'attributes' => ['cor' => 'Verde']]]];
check($ask('save', $read, [], ['products' => [$product]])[0] === 403, 'A key that only reads could write.');
foreach ([[], ['products' => []], ['products' => ['x']], ['products' => ['sku' => 'a']]] as $bad) {
    check($ask('save', $write, [], $bad)[0] === 400, 'Accepted: ' . json_encode($bad));
}
[$status, $answer] = $ask('save', $write, [], ['products' => [$product, ['name' => 'No code'], ['sku' => 'B', 'name' => 'B', 'variants' => [['sku' => 'B-1', 'attributes' => ['cor' => 'Roxo']]]]]]);
check($status === 200 && $answer['data']['failed'] === 2 && count($answer['data']['errors']) === 2 && $answer['data']['created'] === 1, 'Wrong result: ' . json_encode($answer));
check($count('channel_names') === 0, 'A name was kept without a channel.');
$saved = $one('catalog_products', ['sku' => 'A/1']);
check((int) $saved['client_id'] === $first['client_id'] && $saved['status'] === 'draft' && (float) $saved['cost_price'] === 7.5, 'Wrong product.');
check(str_contains(json_encode($db->table('audit_logs')->get()->getResultArray()), 'API: Warehouse'), 'The action log does not say which key.');
check($ask('products', $read)[1]['meta']['total'] === 0 && $ask('products', $read, ['status' => 'draft'])[1]['meta']['total'] === 2, 'Drafts are listed as active.');
check($ask('products', $read, ['status' => 'x'])[0] === 400, 'Wrong status accepted.');
$page = $ask('products', $read, ['status' => 'all', 'per_page' => '1', 'page' => '2'])[1];
check(count($page['data']) === 1 && $page['data'][0]['sku'] === 'B' && $page['meta']['pages'] === 2, 'Wrong page.');
[$status, $answer] = $ask('product', $read, [], null, ['A', '1']);
check($status === 200 && $answer['data']['variants'][0]['attributes']['cor'] === 'Verde' && !isset($answer['data']['cost_price']), 'Wrong product read: ' . json_encode($answer));
$full = $ask('product', $write, [], null, ['A/1'])[1]['data'];
check((float) $full['cost_price'] === 7.5, 'The key with costs does not see them.');
// What is read can be sent back without changing anything.
check($ask('save', $write, [], [$full])[1]['data'] === ['total' => 1, 'created' => 0, 'updated' => 0, 'failed' => 0, 'errors' => []], 'Reading and sending back changes the product.');
check($ask('save', $write, [], [['sku' => 'A/1', 'price' => '21,50']])[1]['data']['updated'] === 1 && (float) $one('catalog_products', ['id' => $saved['id']])['price'] === 21.5, 'Not updated.');
$fields = array_column($ask('fields', $read)[1]['data'], null, 'name');
check($fields['attributes/cor']['values'] === ['Verde'] && !isset($fields['cost_price']), 'Wrong fields.');
check($ask('passports', $read)[0] === 404 && $ask('missing', $read)[0] === 404, 'Passports without the module.');

// With a channel, its names.
$signIn($first);
$ok($send(ChannelsController::class, 'store', ['name' => 'Shop', 'direction' => 'both', 'connection' => 'file', 'status' => 'active', 'auth' => 'none', 'item_path' => 'a/b']), 'Channel.');
$channel = $last('channels');
$ok($send(FieldsController::class, 'storeIn', ['field' => 'product.sku', 'path' => 'id'], [$channel]), 'Field.');
$ok($send(FieldsController::class, 'storeIn', ['field' => 'product.cost_price', 'path' => 'cost'], [$channel]), 'Field.');
$shop = $create(['name' => 'By channel', 'channel_id' => (string) $channel]);
check($ask('product', $shop, [], null, ['A/1'])[1]['data'] === ['id' => 'A/1'], 'The names of the channel are not used.');

// Each company only has its own, and a key stops at once.
$signIn($second);
$other = $create(['name' => 'Shop']);
check($ask('products', $other, ['status' => 'all'])[1]['meta']['total'] === 0 && $ask('product', $other, [], null, ['A/1'])[0] === 404, 'Another company is visible.');
$signIn($second);
check($wrong($send(KeysController::class, 'store', ['name' => 'X', 'access' => 'read', 'costs' => '0', 'status' => 'active', 'channel_id' => (string) $channel])) === ['channel_id'], 'Channel of another company.');
$keys = static fn (array $data) => $db->table('api_keys')->where('hash', hash('sha256', $read))->update($data);
foreach ([['status' => 'revoked'], ['status' => 'active', 'expires_at' => date('Y-m-d', time() - 86400)]] as $change) {
    $keys($change);
    check($ask('products', $read)[0] === 401, 'A closed key still works.');
}
$keys(['expires_at' => date('Y-m-d')]);
check($ask('products', $read)[0] === 200, 'The last day does not count.');
$db->table('clients')->where('id', $first['client_id'])->update(['plan_end_date' => '2020-01-01']);
check($ask('save', $write, [], [$product])[0] === 403 && $ask('products', $write)[0] === 200, 'A company that can only read changed something.');
$db->table('clients')->where('id', $first['client_id'])->update(['status' => 0]);
check($ask('products', $write)[0] === 401, 'A closed company still answers.');
for ($i = 0, $status = 0; $i < 40 && $status !== 429; $i++) {
    [$status] = $ask('products', 'x');
}
check($status === 429, 'Keys can be guessed without limit.');

$routes = service('routes')->loadRoutes();
foreach (['GET', 'POST'] as $verb) {
    $routes->setHTTPVerb($verb);
    foreach (array_keys($routes->getRoutes($verb)) as $route) {
        if (preg_match('~^api/(?!v1)~', $route)) {
            $filters = implode(',', $routes->getFiltersForRoute($route, $verb));
            check(str_contains($filters, 'authpermission:api.keys.') && ($verb === 'GET' || str_contains($filters, 'csrf')), 'Route without protection: ' . $route);
        }
    }
}
echo "API: OK\n";
