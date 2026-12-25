<?php

/** Run: php tests/integration/demo.php. Sample records: every table, repeatable, only in demonstration companies. */
require __DIR__ . '/_boot.php';

use App\Database\Seeds\DemoSeeder;
use App\Services\Files\FileStorage;
use App\Services\Platform\TenantProvisioner;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Services\Feed;
use Modules\Channels\Services\ProductExport;
use Modules\Channels\Services\ProductImport;
use Modules\Requests\Models\RequestModel;
use Modules\Requests\Services\SupplierDashboard;
use Modules\Requests\Services\SupplierLink;

$modules = ['api', 'catalog', 'channels', 'evidence', 'passports', 'requests', 'traceability'];
foreach (array_map(static fn (string $key): string => 'Modules\\' . ucfirst($key), ['catalog', 'channels', 'traceability', 'evidence', 'requests', 'passports', 'api']) as $namespace) {
    $runner = new CodeIgniter\Database\MigrationRunner(config(Config\Migrations::class), $db);
    $runner->setNamespace($namespace);
    check($runner->latest(), 'Migration failed: ' . $namespace);
}
$db->query('PRAGMA foreign_keys = ON');
$encryption = new Config\Encryption();
$encryption->key = str_repeat('k', 32);
config(Config\Encryption::class)->key = $encryption->key;
Config\Services::injectMock('encrypter', (new CodeIgniter\Encryption\Encryption($encryption))->initialize($encryption));
$folder = sys_get_temp_dir() . '/demo-' . bin2hex(random_bytes(6));
Config\Services::injectMock('files', new FileStorage($folder));
register_shutdown_function(static function () use ($folder): void {
    helper('filesystem');
    if (is_dir($folder)) {
        delete_files($folder, true);
        rmdir($folder);
    }
});

// A real company that already exists stays untouched.
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$planId = $db->table('plans')->where('slug', 'pro')->get()->getRowArray()['id'];
$real = (new TenantProvisioner($db))->create(['name' => 'Real', 'plan_id' => $planId], ['name' => 'Owner', 'email' => 'real@example.test']);
$names = array_map(static fn (string $table): string => preg_replace('/\A' . preg_quote($db->getPrefix(), '/') . '/', '', $table), $db->listTables());
// The legal texts are of the platform: sample ones must never be published.
$tables = array_values(array_diff($names, ['migrations', 'sqlite_sequence', 'legal_documents', 'legal_acceptances']));
$owned = array_filter($tables, static fn (string $table): bool => $db->fieldExists('client_id', $table));
$counts = static function (array $where = [], ?array $only = null) use ($db, $tables): array {
    $result = [];
    foreach ($only ?? $tables as $table) {
        $result[$table] = $db->table($table)->where($where)->countAllResults();
    }

    return $result;
};
$before = $counts(['client_id' => $real['client_id']], $owned);

Config\Database::seeder()->call(DemoSeeder::class);
$first = $counts();
$empty = array_keys(array_filter($first, static fn (int $total): bool => $total === 0));
check($empty === [], 'Tables without records: ' . implode(', ', $empty));
$changed = array_keys(array_diff_assoc($counts(['client_id' => $real['client_id']], $owned), $before));
// SettingsSeeder completes the default emails of every company; they are not sample records.
check(array_diff($changed, ['settings_email_templates']) === [], 'A real company received sample records: ' . implode(', ', $changed));
$ours = '/^(api|catalog|channel|trace|evidence|supplier|passport|registry)/';
$companies = array_column($db->table('clients')->like('slug', 'demo-', 'after')->get()->getResultArray(), 'id', 'slug');
check(count($companies) === 2 && count(preg_grep($ours, $owned)) > 21, 'Unexpected companies or tables.');
foreach ($companies as $slug => $id) {
    foreach ($counts(['client_id' => $id], array_filter($owned, fn (string $table): bool => (bool) preg_match($ours, $table))) as $table => $total) {
        check($total > 0, "{$slug} has nothing in {$table}.");
    }
    $enabled = service('modules')->enabledFor((int) $id);
    sort($enabled);
    check($enabled === $modules, 'Modules closed in ' . $slug);
}

// Changes made by hand are kept, and nothing repeats.
$db->table('catalog_products')->where('sku', 'VES-101')->update(['name' => 'Changed']);
$db->table('users')->where('email', 'owner.demo-lisboa@demo.mvc-sync.local')->update(['name' => 'Changed']);
Config\Database::seeder()->call(DemoSeeder::class);
foreach ($counts() as $table => $total) {
    check($total === $first[$table], "Repeated records in {$table}: {$first[$table]} => {$total}");
}
check($db->table('catalog_products')->where('name', 'Changed')->countAllResults() === 1, 'A product was replaced.');
check($db->table('users')->where('name', 'Changed')->countAllResults() === 1, 'An account was replaced.');

// The channels really work with these products: what is exported can be imported again.
foreach ($companies as $slug => $id) {
    service('tenantContext')->run((int) $id, static function () use ($slug): void {
        $channel = model(ChannelModel::class, false)->where('connection', 'file')->first();
        $xml = Feed::write((new ProductExport($channel))->items(), false, $channel['item_path']);
        $result = (new ProductImport($channel))->run(Feed::read($xml, false, $channel['item_path']));
        check($result['total'] > 5 && $result['created'] + $result['failed'] === 0, $slug . ': ' . json_encode($result, JSON_UNESCAPED_UNICODE));
    });
}

// The dashboard of a supplier only has its own requests, sent to the same email, and its address is not the one of a request.
service('tenantContext')->run((int) reset($companies), static function (): void {
    $requests = model(RequestModel::class, false)->where('status', 'sent')->findAll();
    $mine = $requests[0];
    $other = ['public_id' => bin2hex(random_bytes(16)), 'title' => 'Other person', 'email' => 'other@example.test'];
    model(RequestModel::class, false)->builder()->insert($other + array_diff_key($mine, ['id' => 1]));
    $allowed = array_column(
        model(RequestModel::class, false)->where(['supplier_id' => $mine['supplier_id'], 'email' => $mine['email'], 'status !=' => 'draft'])->findAll(),
        'title',
    );
    $shown = array_column((new SupplierDashboard($mine))->blocks()['cards'][1]['items'], 'label');
    sort($allowed);
    sort($shown);
    check($shown === $allowed && !in_array('Other person', $shown, true), 'Wrong requests in the dashboard of a supplier.');
    $signature = basename(SupplierLink::dashboardUrl($mine));
    check(SupplierLink::findDashboard($mine['public_id'], $signature) !== null, 'The dashboard does not open.');
    check(SupplierLink::find($mine['public_id'], $signature) === null, 'The address of the dashboard opened a request.');
    check(SupplierLink::findDashboard($mine['public_id'], basename(SupplierLink::url($mine))) === null, 'A request opened the dashboard.');
});

echo 'PASS: sample records in every table, repeatable and only in demonstration companies.' . PHP_EOL;
ob_end_flush();
