<?php

/** Run: php tests/integration/privacy.php. Export and deletion of a company, and removal of old records. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\CompaniesController;
use App\Models\Users\UsersTokensModel;
use App\Services\Platform\TenantData;
use App\Services\Platform\TenantFiles;
use App\Services\Platform\TenantProvisioner;
use App\Services\RetentionService;

$seeder = Config\Database::seeder();
$seeder->call(App\Database\Seeds\BaseSeeder::class);
$planId = (int) $db->table('plans')->where('slug', 'starter')->get()->getRowArray()['id'];
$create = static fn (string $name, string $email): array => (new TenantProvisioner($db))->create(
    ['name' => $name, 'plan_id' => $planId],
    ['name' => $name . ' owner', 'email' => $email],
);
$first = $create('First', 'first@example.test');
$second = $create('Second', 'second@example.test');

// A module table without a foreign key, larger than one batch.
$forge = Config\Database::forge();
$forge->addField([
    'id' => ['type' => 'INTEGER', 'auto_increment' => true],
    'client_id' => ['type' => 'INT'],
    'title' => ['type' => 'VARCHAR', 'constraint' => 50],
    'api_token' => ['type' => 'VARCHAR', 'constraint' => 50],
]);
$forge->addKey('id', true);
$forge->createTable('zz_notes');
$db->resetDataCache();
$rows = [];
for ($number = 1; $number <= 1201; $number++) {
    $rows[] = ['client_id' => $first['client_id'], 'title' => 'Note ' . $number, 'api_token' => 'hidden-value'];
}
$rows[] = ['client_id' => $second['client_id'], 'title' => 'Other company', 'api_token' => 'hidden-value'];
$db->table('zz_notes')->insertBatch($rows);
foreach ([$first, $second] as $account) {
    model(UsersTokensModel::class)->insert([
        'user_id' => $account['user_id'],
        'token' => 'session-' . $account['user_id'],
        'type' => 'auth',
        'expires_at' => date('Y-m-d H:i:s', time() + 3600),
        'ip_address' => '10.0.0.1',
    ]);
}
service('audit')->record('update', 'users', 1, ['name' => ['a', 'b']], 'x', $first['client_id']);

$root = sys_get_temp_dir() . '/privacy-' . bin2hex(random_bytes(6));
foreach ([$first['client_id'], $second['client_id']] as $clientId) {
    mkdir($root . '/billing/' . $clientId . '/7', 0755, true);
    file_put_contents($root . '/billing/' . $clientId . '/7/invoice.pdf', 'invoice of ' . $clientId);
}
$files = new TenantFiles(['public' => $root . '/public', 'billing' => $root . '/billing']);
$data = new TenantData($db, $files);

// Export.
$zip = new ZipArchive();
$path = $data->export($first['client_id']);
check($zip->open($path) === true, 'Export is not a ZIP file.');
$content = '';
$names = [];
for ($index = 0; $index < $zip->numFiles; $index++) {
    $names[] = $zip->getNameIndex($index);
    $content .= $zip->getFromIndex($index);
}
$notes = json_decode($zip->getFromName('data/zz_notes.json'), true);
check(is_array($notes) && count($notes) === 1201 && count(array_unique(array_column($notes, 'id'))) === 1201, 'Rows are missing or repeated.');
check(json_decode($zip->getFromName('data/clients.json'), true)[0]['name'] === 'First', 'Company data is missing.');
check($zip->getFromName('files/billing/7/invoice.pdf') === 'invoice of ' . $first['client_id'], 'File is missing.');
check(in_array('data/users.json', $names, true) && in_array('data/audit_logs.json', $names, true), 'Tables are missing.');
foreach (['hidden-value', 'password', 'Other company', 'second@example.test', '$2y$'] as $forbidden) {
    check(!str_contains($content, $forbidden), 'Export includes what it must not: ' . $forbidden);
}
$zip->close();
unlink($path);

// Deletion: refused while active or with another name.
service('audit')->actAs('platform', 1, 'Boss');
$clientId = $first['client_id'];
$exists = static fn (): bool => $db->table('clients')->where('id', $clientId)->countAllResults() === 1;
throws(InvalidArgumentException::class, static fn () => $data->delete($clientId), 'Active company was deleted.');
$db->table('clients')->where('id', $clientId)->update(['status' => 0]);
foreach (['', 'first', 'Second'] as $typed) {
    call(CompaniesController::class, 'delete', ['confirm_name' => $typed], [$clientId]);
    check($exists(), 'Company was deleted without its name: ' . $typed);
}
$page = call(CompaniesController::class, 'show', [], [$clientId]);
check(str_contains($page, 'company-delete-modal'), 'Deletion is not offered.');

$counts = static function (int $clientId) use ($db): array {
    $result = [];
    foreach ($db->listTables() as $table) {
        $name = substr($table, strlen($db->DBPrefix));
        if ($db->fieldExists('client_id', $name)) {
            $result[$name] = $db->table($name)->where('client_id', $clientId)->countAllResults();
        }
    }

    return $result;
};
$otherBefore = $counts($second['client_id']);
$globalTemplates = $db->table('email_templates')->where('client_id', null)->countAllResults();
check($counts($clientId)['zz_notes'] === 1201, 'Test data is missing.');
check($data->delete($clientId), 'Files were not removed.');
check(!$exists() && array_sum($counts($clientId)) === 0, 'Data of the deleted company remains.');
check(
    $db->table('users_tokens')->where('user_id', $first['user_id'])->countAllResults() === 0 &&
        $db->table('roles_users')->where('user_id', $first['user_id'])->countAllResults() === 0,
    'Data of the deleted users remains.',
);
check(!is_dir($root . '/billing/' . $clientId), 'Folder of the deleted company remains.');
check($counts($second['client_id']) === $otherBefore, 'Another company lost data.');
check(is_file($root . '/billing/' . $second['client_id'] . '/7/invoice.pdf'), 'Another company lost files.');
check(
    $globalTemplates > 0 &&
        $db->table('email_templates')->where('client_id', null)->countAllResults() === $globalTemplates,
    'Shared templates were deleted.',
);

// The page deletes too, and keeps only proof of it.
// It uses the real folders, so the company gets a number that no installation has.
$db->table('clients')->insert(['id' => 990000000, 'name' => 'Placeholder', 'slug' => 'placeholder']);
$third = $create('Third', 'third@example.test');
check($third['client_id'] > 990000000, 'Test would reach real folders.');
$db->table('clients')->where('id', $third['client_id'])->update(['status' => 0]);
call(CompaniesController::class, 'delete', ['confirm_name' => 'Third'], [$third['client_id']]);
$log = $db->table('audit_logs')->where('action', 'delete')->where('entity', 'clients')->get()->getRowArray();
check($log !== null && $log['client_id'] === null && $log['label'] === 'Third', 'Deletion was not recorded.');

// Old records.
$days = static fn (int $days): string => date('Y-m-d H:i:s', time() - $days * 86400);
$db->table('audit_logs')->emptyTable();
foreach ([800, 200, 10] as $age) {
    $db->table('audit_logs')->insert([
        'actor_type' => 'system',
        'action' => 'update',
        'entity' => 'users',
        'ip_address' => '10.0.0.1',
        'created_at' => $days($age),
    ]);
}
$db->table('users_tokens')->emptyTable();
foreach ([40, 5, -5] as $age) {
    $db->table('users_tokens')->insert([
        'user_id' => $second['user_id'],
        'token' => 'age ' . $age,
        'type' => 'auth',
        'expires_at' => $days($age),
    ]);
}
$db->table('users')->where('id', $second['user_id'])->update([
    'last_login_ip' => '10.0.0.1',
    'last_login_at' => $days(181),
]);
mkdir($root . '/logs');
foreach (['log-2020-01-01.log', 'log-' . date('Y-m-d') . '.log', 'other.log'] as $name) {
    file_put_contents($root . '/logs/' . $name, 'x');
}
(new RetentionService($root . '/logs'))->clean();
$addresses = array_column($db->table('audit_logs')->orderBy('id')->get()->getResultArray(), 'ip_address');
check($addresses === [null, '10.0.0.1'], 'Old action records or addresses were kept.');
$tokens = array_column($db->table('users_tokens')->orderBy('id')->get()->getResultArray(), 'token');
check($tokens === ['age 5', 'age -5'], 'Wrong sessions were removed.');
$user = $db->table('users')->where('id', $second['user_id'])->get()->getRowArray();
check($user['last_login_ip'] === null && $user['last_login_at'] !== null, 'Old sign-in address was kept.');
check(count(glob($root . '/logs/*')) === 2 && is_file($root . '/logs/other.log'), 'Wrong log files were removed.');
foreach (['notificationDays', 'auditDays', 'ipDays', 'tokenDays', 'logFileDays'] as $setting) {
    config(Config\Retention::class)->{$setting} = 0;
}
$db->table('users_tokens')->where('id >', 0)->update(['expires_at' => $days(5000)]);
check(array_sum((new RetentionService($root . '/logs'))->clean()) === 0, 'Zero does not keep the records.');

// Clears the temporary folder of this test.
array_map('unlink', glob($root . '/logs/*'));
rmdir($root . '/logs');
$files->delete($second['client_id']);
rmdir($root . '/billing');
rmdir($root);
echo 'PASS: export, deletion and removal of old records.' . PHP_EOL;
ob_end_flush();
