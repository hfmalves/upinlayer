<?php

/** Run: php -d extension=pdo_sqlite tests/integration/erp.php. Import from the SQL Server of an ERP, played here by SQLite. */
require __DIR__ . '/_boot.php';

use App\Services\Platform\TenantProvisioner;
use Modules\Channels\Controllers\ChannelsController;
use Modules\Channels\Controllers\DatabaseController;
use Modules\Channels\Controllers\TransfersController;
use Modules\Channels\Jobs\ImportScheduled;
use Modules\Channels\Services\ChannelException;
use Modules\Channels\Services\DatabaseConnector;
use Modules\Channels\Services\Erps;
use Modules\Channels\Services\Schedule;

foreach (['Modules\Catalog', 'Modules\Channels'] as $namespace) {
    $runner = new CodeIgniter\Database\MigrationRunner(config(Config\Migrations::class), $db);
    $runner->setNamespace($namespace);
    check($runner->latest(), 'Migration failed: ' . $namespace);
}
$db->query('PRAGMA foreign_keys = ON');
$encryption = new Config\Encryption();
$encryption->key = str_repeat('k', 32);
config(Config\Encryption::class)->key = $encryption->key;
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

$signIn($first);
$erp = ['name' => 'ERP', 'direction' => 'both', 'connection' => 'mssql', 'status' => 'active', 'auth' => 'none', 'erp' => 'phc',
    'db_host' => 'erp.example.com,1433', 'db_name' => 'PHC', 'db_user' => 'reader', 'db_password' => 'segredo!1'];
foreach (['erp' => 'x', 'db_host' => 'a;Database=b', 'db_name' => 'a;b', 'db_view' => 'a].b', 'db_user' => '', 'db_password' => ''] as $field => $value) {
    check($wrong($send(ChannelsController::class, 'store', [$field => $value] + $erp)) === [$field], 'Accepted: ' . $field);
}
$ok($send(ChannelsController::class, 'store', $erp), 'Channel not created.');
$id = $last('channels');
$row = $one('channels', ['id' => $id]);
check($row['db_view'] === 'dbo.st' && $row['direction'] === 'import' && !str_contains(base64_decode($row['db_password']), 'segredo'), 'Wrong channel.');
check(!str_contains(call(ChannelsController::class, 'index'), $row['db_password']), 'The password is in the page.');
check($wrong($send(ChannelsController::class, 'update', ['db_password' => '', 'db_host' => 'evil.example.com'] + $erp, [$id])) === ['db_password'], 'The password can go to another server.');
$ok($send(ChannelsController::class, 'update', ['db_password' => ''] + $erp, [$id]), 'The password was not kept.');
foreach ($db->table('audit_logs')->get()->getResultArray() as $log) {
    check(!str_contains((string) $log['changes'], $row['db_password']), 'The password is in the action log.');
}

// Internal servers only when the platform allows them.
$connector = new class () extends DatabaseConnector {
    public function test(string $host): bool
    {
        return $this->check($host);
    }
};
foreach (['127.0.0.1', '10.0.0.5,1433', '192.168.1.2\SQL', 'localhost', '169.254.169.254', 'a;b'] as $host) {
    throws(ChannelException::class, static fn () => $connector->test($host), 'Internal server reached: ' . $host);
}
config(Modules\Channels\Config\Channels::class)->databaseHosts = '10.0.0.5, ERP';
check($connector->test('10.0.0.5,1433') && $connector->test('erp\SQL'), 'An allowed server was refused.');

// The ERP.
$server = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$server->exec("ATTACH ':memory:' AS INFORMATION_SCHEMA; ATTACH ':memory:' AS dbo;
    CREATE TABLE INFORMATION_SCHEMA.TABLES (TABLE_SCHEMA, TABLE_NAME, TABLE_TYPE);
    CREATE TABLE INFORMATION_SCHEMA.COLUMNS (TABLE_SCHEMA, TABLE_NAME, COLUMN_NAME, DATA_TYPE, ORDINAL_POSITION);
    CREATE TABLE dbo.st (ref TEXT, design TEXT, epv1 TEXT, epcusto TEXT, imagem TEXT, [Marca do artigo] TEXT);
    INSERT INTO INFORMATION_SCHEMA.TABLES VALUES ('dbo','st','BASE TABLE'), ('dbo','v_artigos','VIEW');
    INSERT INTO INFORMATION_SCHEMA.COLUMNS VALUES ('dbo','st','ref','char',1), ('dbo','st','design','varchar',2), ('dbo','st','epv1','numeric',3),
        ('dbo','st','epcusto','numeric',4), ('dbo','st','imagem','image',5), ('dbo','st','Marca do artigo','char',6);
    INSERT INTO dbo.st VALUES ('A1   ','Camisola', '19.900000', '.500000', 'xx', 'Nossa'), ('A2','Cal" . chr(231) . "a', '30.000000', '0', 'xx', '');");
Config\Services::injectMock('channelDatabase', new class ($server) extends DatabaseConnector {
    public function __construct(private PDO $server)
    {
    }

    public function open(array $channel): PDO
    {
        return $this->server;
    }
});
$refused = $send(TransfersController::class, 'import', [], [$id]);
check(!$refused['success'], 'Imported without fields.');
$page = call(DatabaseController::class, 'show', [], [$id]);
foreach (['dbo.v_artigos', 'Marca do artigo', 'Camisola', 'epcusto'] as $text) {
    check(str_contains($page, $text), 'Missing in the page: ' . $text);
}
check(!str_contains($page, 'imagem') && !str_contains($page, 'segredo'), 'Shown what should not be.');
$ok($send(DatabaseController::class, 'fields', [], [$id]), 'Fields.');
$fields = array_column($db->table('channel_fields')->where('channel_id', $id)->get()->getResultArray(), 'path', 'field');
ksort($fields);
check($fields === ['product.cost_price' => 'epcusto', 'product.name' => 'design', 'product.price' => 'epv1', 'product.sku' => 'ref'], 'Wrong suggestions: ' . json_encode($fields));
$ok($send(TransfersController::class, 'import', [], [$id]), 'Not imported.');
$product = $one('catalog_products', ['sku' => 'A1']);
check((float) $product['price'] === 19.9 && (float) $product['cost_price'] === 0.5 && $product['status'] === 'draft', 'Wrong product.');
check($one('catalog_products', ['sku' => 'A2'])['name'] === 'Calça', 'Wrong letters.');
$server->exec("DELETE FROM INFORMATION_SCHEMA.COLUMNS WHERE COLUMN_NAME = 'epv1'");
check(str_contains($send(TransfersController::class, 'import', [], [$id])['message'], 'epv1'), 'A missing column was not explained.');
$ok($send(DatabaseController::class, 'view', ['view' => 'dbo.v_artigos'], [$id]), 'View.');
check(!$send(DatabaseController::class, 'view', ['view' => 'a.b.c'], [$id])['success'], 'Wrong view accepted.');
check(!$send(TransfersController::class, 'import', [], [$id])['success'], 'Imported a view that is not there.');

// A variant is only suggested with its own code.
$titles = ['product.sku' => 'SKU', 'variant.sku' => 'SKU', 'variant.gtin' => 'EAN', 'variant.attribute_3' => 'Cor'];
check(Erps::match('other', ['Referência', 'EAN', 'COR'], $titles) === ['product.sku' => 'Referência'], 'Variant without code.');
check(count(Erps::match('other', ['Referência', 'SKU Variante', 'EAN', 'COR'], $titles)) === 4, 'Variant not suggested.');

// Automatic imports, in the time of the company (Lisbon).
$at = static fn (string $date): DateTimeImmutable => new DateTimeImmutable($date, new DateTimeZone('UTC'));
$next = static fn (array $channel, string $now): ?string => service('tenantContext')->run($first['client_id'], static fn (): ?string => Schedule::next($channel, $at($now)));
check($next(['schedule' => null], '2027-01-01 10:00') === null, 'Import without a schedule.');
check($next(['schedule' => 'hour'], '2027-01-01 10:20') === '2027-01-01 11:20:00', 'Every hour.');
check($next(['schedule' => 'day', 'schedule_hour' => 3], '2027-01-01 10:00') === '2027-01-02 03:00:00', 'Every day, winter.');
check($next(['schedule' => 'day', 'schedule_hour' => 3], '2027-07-01 10:00') === '2027-07-02 02:00:00', 'Every day, summer.');
check($next(['schedule' => 'week', 'schedule_day' => 5, 'schedule_hour' => 3], '2027-01-01 10:00') === '2027-01-08 03:00:00', 'Every week.');
check($next(['schedule' => 'week', 'schedule_day' => 6, 'schedule_hour' => 3], '2027-01-01 10:00') === '2027-01-02 03:00:00', 'Next day of the week.');
$signIn($first);
check($wrong($send(ChannelsController::class, 'update', ['db_password' => '', 'schedule' => 'week'] + $erp, [$id])) === ['schedule_hour', 'schedule_day'], 'Schedule without a time.');
$ok($send(ChannelsController::class, 'update', ['db_password' => '', 'schedule' => 'day', 'schedule_hour' => '3', 'schedule_day' => '2'] + $erp, [$id]), 'Schedule.');
$row = $one('channels', ['id' => $id]);
check($row['next_import_at'] > date('Y-m-d H:i:s') && $row['schedule_day'] === null, 'Wrong next import.');
check(str_contains(call(ChannelsController::class, 'show', [], [$id]), '03:00'), 'The next import is not shown.');
$server->exec("INSERT INTO INFORMATION_SCHEMA.COLUMNS VALUES ('dbo','st','epv1','numeric',3); UPDATE dbo.st SET design = 'Nova' WHERE ref LIKE 'A1%'");
$queue = service('jobs');
$runs = static fn (): int => $count('channel_runs', ['channel_id' => $id]);
$due = static fn () => $db->table('channels')->where('id', $id)->update(['next_import_at' => date('Y-m-d H:i:s', time() - 90000)]);
$work = static function () use ($db, $queue): void {
    $db->table('task_runs')->where('name', ImportScheduled::class)->update(['last_run_at' => null]);
    $queue->dispatchFrequent();
    session()->remove('auth');
    while ($queue->runNext());
};
$before = $runs();
$work();
check($runs() === $before, 'Imported before the time.');
$due();
$work();
check($runs() === $before + 1 && $one('catalog_products', ['sku' => 'A1'])['name'] === 'Nova', 'Not imported at the time.');
check($one('channels', ['id' => $id])['next_import_at'] > date('Y-m-d H:i:s') && $queue->dispatchFrequent() === 0, 'It would import again at once.');
// A failure warns once, until it works again.
$notices = static fn (): int => $count('notifications');
$total = $notices();
$server->exec("DELETE FROM INFORMATION_SCHEMA.COLUMNS WHERE COLUMN_NAME = 'epv1'");
foreach ([1, 1] as $expected) {
    $due();
    $work();
    check($notices() === $total + $expected, 'Wrong number of warnings.');
}
$server->exec("INSERT INTO INFORMATION_SCHEMA.COLUMNS VALUES ('dbo','st','epv1','numeric',3)");
$due();
$work();
check((int) $one('channels', ['id' => $id])['import_warned'] === 0 && $notices() === $total + 1, 'It does not forget the failure.');
// A company whose plan ended only reads.
$db->table('clients')->where('id', $first['client_id'])->update(['plan_end_date' => '2020-01-01']);
$before = $runs();
$due();
$work();
check($runs() === $before, 'Imported for a company that can only read.');

$signIn($second);
throws(CodeIgniter\Exceptions\PageNotFoundException::class, static fn () => call(DatabaseController::class, 'show', [], [$id]), 'Another company opened it.');
echo "ERP: OK\n";
