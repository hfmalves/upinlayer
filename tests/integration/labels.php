<?php

/** Run: php tests/integration/labels.php. Labels: formats, how many fit in a sheet and printing of many at once. */
require __DIR__ . '/_boot.php';

use App\Database\Seeds\DemoSeeder;
use App\Services\Files\FileStorage;
use Modules\Passports\Controllers\LabelsController;
use Modules\Passports\Models\PassportModel;
use Modules\Passports\Services\Labels;

foreach (['Catalog', 'Channels', 'Traceability', 'Evidence', 'Requests', 'Passports', 'Api'] as $module) {
    $runner = new CodeIgniter\Database\MigrationRunner(config(Config\Migrations::class), $db);
    $runner->setNamespace('Modules\\' . $module);
    check($runner->latest(), 'Migration failed: ' . $module);
}
$folder = sys_get_temp_dir() . '/labels-' . bin2hex(random_bytes(6));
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

// The usual sheets hold what their name says.
foreach (['s1' => [1, 1], 's3' => [3, 8], 's4' => [3, 7], 's5' => [5, 13]] as $id => $expected) {
    check(Labels::grid(Labels::all()[$id]) === $expected, "Wrong sheet {$id}: " . json_encode(Labels::grid(Labels::all()[$id])));
}
$save = static function (array $input): array {
    service('validation')->reset();
    $request = request($input);
    $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    $controller = new LabelsController();
    $controller->initController($request, service('response'), service('logger'));
    $answer = json_decode($controller->store()->getJSON(), true);
    service('response')->setStatusCode(200);

    return $answer;
};
$format = ['name' => 'Mine', 'paper' => 'a4', 'width' => '100', 'height' => '50', 'margin_top' => '5', 'margin_left' => '5', 'gap_x' => '0', 'gap_y' => '0',
    'qr_size' => '30', 'font_size' => '8', 'show_name' => '1', 'show_sku' => '1', 'show_batch' => '0', 'show_price' => '0', 'show_company' => '1', 'text' => '<b>Hi</b>'];
foreach (['qr_size' => '5', 'width' => '400', 'font_size' => '99', 'paper' => 'x', 'height' => 'a'] as $field => $value) {
    check(array_key_exists($field, $save([$field => $value] + $format)['errors'] ?? []), 'Accepted: ' . $field);
}
check($save($format)['success'], 'Format not created.');
$own = (string) $db->table('passport_labels')->where('name', 'Mine')->get()->getRowArray()['id'];

$mine = service('tenantContext')->run($companies[0], static fn (): array => model(PassportModel::class, false)->where('status !=', 'withdrawn')->findAll());
$other = service('tenantContext')->run($companies[1], static fn (): array => model(PassportModel::class, false)->findAll());
check(count($mine) > 1 && $other !== [], 'Without sample passports.');
$ids = [(string) $mine[0]['id'], (string) $mine[1]['id'], (string) $other[0]['id']];
$page = call(LabelsController::class, 'print', ['format' => $own, 'ids' => $ids, 'copies' => '3', 'skip' => '2']);
check(substr_count($page, 'href="#qr') === 6 && substr_count($page, '<symbol') === 2, 'Wrong labels, or those of another company.');
check(substr_count($page, '<section class="page">') === 1 && substr_count($page, '<div class="label"></div>') === 2, 'Wrong places.');
check(str_contains($page, '&lt;b&gt;Hi') && !str_contains($page, '<b>Hi') && str_contains($page, 'size: 210mm 297mm'), 'Wrong page.');
$all = call(LabelsController::class, 'print', ['format' => 's1', 'all' => '1', 'copies' => '1']);
check(substr_count($all, '<section class="page">') === count($mine), 'Not all of them were printed.');
foreach ([['format' => 's1'], ['format' => 'x', 'ids' => $ids], ['format' => 's1', 'ids' => $ids, 'copies' => '2000']] as $bad) {
    check(call(LabelsController::class, 'print', $bad) instanceof CodeIgniter\HTTP\RedirectResponse, 'Printed: ' . json_encode($bad));
}
$choice = call(LabelsController::class, 'choose');
check(str_contains($choice, 'Mine') && substr_count($choice, 'name="ids[]" value') === min(50, count($mine)), 'Wrong choice.');
echo "Labels: OK\n";
