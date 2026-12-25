<?php

/** Run: php tests/integration/search.php. Search at the top and the applications: records of the company, by permission. */
require __DIR__ . '/_boot.php';

use App\Controllers\Dashboard\DashboardController;
use App\Controllers\Search\SearchController;
use App\Database\Seeds\DemoSeeder;
use App\Services\Files\FileStorage;
use App\Services\Search;

foreach (['Catalog', 'Channels', 'Traceability', 'Evidence', 'Requests', 'Passports', 'Api'] as $module) {
    $runner = new CodeIgniter\Database\MigrationRunner(config(Config\Migrations::class), $db);
    $runner->setNamespace('Modules\\' . $module);
    check($runner->latest(), 'Migration failed: ' . $module);
}
$folder = sys_get_temp_dir() . '/search-' . bin2hex(random_bytes(6));
Config\Services::injectMock('files', new FileStorage($folder));
register_shutdown_function(static function () use ($folder): void {
    helper('filesystem');
    if (is_dir($folder)) {
        delete_files($folder, true);
        rmdir($folder);
    }
});
Config\Database::seeder()->call(DemoSeeder::class);
$companies = array_map(intval(...), array_column($db->table('clients')->like('slug', 'demo-', 'after')->get()->getResultArray(), 'id'));
$signIn = static function (int $client) use ($db): void {
    $user = $db->table('users')->where('client_id', $client)->like('email', 'owner', 'after')->get()->getRowArray();
    session()->set('auth', ['logged_in' => true, 'user' => ['id' => (int) $user['id'], 'client_id' => $client, 'name' => $user['name'], 'email' => $user['email']]]);
    service('roles')->refreshSession((int) $user['id']);
};
$signIn($companies[0]);
$titles = static function (string $text): array {
    $found = [];
    foreach ((new Search())->find($text) as $group) {
        array_push($found, ...array_column($group['items'], 'title'));
    }

    return $found;
};

// One record of each kind is found by its own name.
foreach (service('modules')->enabledFor($companies[0]) as $key) {
    foreach (service('modules')->all()[$key]->search() as $kind) {
        $column = $kind['columns'][0];
        $row = model($kind['model'], false)->where($column . ' !=', '')->first();
        check($row !== null && in_array($row[$column], $titles($row[$column]), true), "Not found: {$key} " . $kind['name']);
        check(!str_contains($kind['name'], '.') && str_starts_with(site_url($kind['url']($row)), site_url()), "Wrong kind: {$key}");
    }
}
check($titles('a') === [] && $titles('%%') === [] && $titles('zzzz-nothing') === [], 'Found too much.');
$db->table('catalog_products')->where('client_id', $companies[1])->update(['name' => 'OnlyOfTheOther']);
check($titles('OnlyOfTheOther') === [], 'Found a record of another company.');
$page = call(DashboardController::class, 'index');
check(substr_count($page, 'data-search-item') > 15 && str_contains($page, site_url('search')), 'No pages to search.');
$launcher = substr($page, strpos($page, 'ah-app-launcher'), 6000);
check(str_contains(strstr($launcher, '</ul>', true), site_url('catalog/products')), 'No applications.');
$answer = json_decode(call(SearchController::class, 'index', ['q' => 'camisa'])->getJSON(), true);
check($answer['groups'] !== [], 'Empty answer.');
session()->set('permissions', []);
session()->remove('auth');
check($titles('camisa') === [], 'Found without permission.');
echo "Search: OK\n";
