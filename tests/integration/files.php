<?php

/** Run: php tests/integration/files.php. Documents of the companies: types, plan storage and access. */
require __DIR__ . '/_boot.php';

use App\Controllers\Files\FilesController;
use App\Exceptions\TenantException;
use App\Models\Files\FilesModel;
use App\Services\Files\FileException;
use App\Services\Files\FileStorage;
use App\Services\Platform\TenantFiles;
use App\Services\Platform\TenantProvisioner;
use App\Services\PlanUsageService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;

Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
// The records of the modules are tested in limits.php.
$db->table('plan_modules')->emptyTable();
service('modules')->reset();
$planId = (int) $db->table('plans')->where('slug', 'starter')->get()->getRowArray()['id'];
$create = static fn (string $name): array => (new TenantProvisioner($db))->create(
    ['name' => $name, 'plan_id' => $planId],
    ['name' => $name, 'email' => strtolower($name) . '@example.test'],
);
$first = $create('First');
$second = $create('Second');
$signIn = static fn (array $account, array $permissions = []) => session()->set('auth', [
    'user' => ['id' => $account['user_id'], 'client_id' => $account['client_id'], 'name' => 'Ana'],
    'permissions' => $permissions,
]);
$root = sys_get_temp_dir() . '/files-' . bin2hex(random_bytes(6));
mkdir($root);
$storage = new FileStorage($root . '/documents');
Config\Services::injectMock('files', $storage);
$source = static function (string $content) use ($root): string {
    file_put_contents($root . '/source', $content);

    return $root . '/source';
};
$pdf = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";

throws(TenantException::class, static fn () => $storage->store($source($pdf), 'a.pdf'), 'Stored without a company.');
$signIn($first);
$file = $storage->store($source($pdf), '../../Contract "2026".pdf', 'buildings', 5, 'settings.company.view');
check($file['name'] === 'Contract 2026.pdf', 'Name was not cleaned: ' . $file['name']);
check(
    (int) $file['client_id'] === $first['client_id'] &&
        (int) $file['size'] === strlen($pdf) &&
        (int) $file['created_by'] === $first['user_id'] &&
        preg_match('~^' . $first['client_id'] . '/\d{4}-\d{2}/[0-9a-f]{32}\.pdf$~', $file['path']) === 1,
    'Document was saved with the wrong data.',
);
check(is_file($storage->path($file)), 'Document is not on the disk.');
check(count(model(FilesModel::class)->attachedTo('buildings', 5)) === 1, 'Document is not attached to its record.');
check(
    $db->table('audit_logs')->where('entity', 'files')->where('action', 'create')->countAllResults() === 1,
    'New document was not recorded.',
);

// What is not accepted.
$refused = [
    'page.php' => '<?php echo 1;',
    'page.html' => '<html><script>1</script></html>',
    'image.svg' => '<svg xmlns="http://www.w3.org/2000/svg"></svg>',
    'fake.pdf' => '<?php echo 1;',
    'fake.png' => $pdf,
    'noextension' => $pdf,
    'empty.pdf' => '',
];
foreach ($refused as $name => $content) {
    throws(FileException::class, static fn () => $storage->store($source($content), $name), 'Accepted: ' . $name);
}
config(Config\Files::class)->maxMb = 1;
throws(
    FileException::class,
    static fn () => $storage->store($source($pdf . str_repeat('x', 1048576)), 'large.pdf'),
    'Document above the maximum size was accepted.',
);
throws(
    FileException::class,
    static fn () => $storage->upload(new UploadedFile($source($pdf), 'a.pdf', 'application/pdf', 5, UPLOAD_ERR_OK)),
    'A file that was not uploaded was accepted.',
);
throws(FileException::class, static fn () => $storage->upload(null), 'Missing file was accepted.');
check($db->table('files')->countAllResults() === 1, 'A refused document left a record.');
check(count(glob($root . '/documents/*/*/*')) === 1, 'A refused document left a file.');

// Storage of the plan.
$usage = static fn (): array => (new PlanUsageService($root . '/public'))->forClient($first['client_id'], [
    'max_storage_mb' => 1,
])['storage'];
check($usage()['used'] === strlen($pdf), 'Document does not count towards the plan.');
$db->table('plans')->where('id', $planId)->update(['max_storage_mb' => 1]);
$half = $pdf . str_repeat('x', 600000);
$large = $storage->store($source($half), 'half.pdf');
throws(FileException::class, static fn () => $storage->store($source($half), 'more.pdf'), 'Plan storage was exceeded.');
$signIn($second);
$other = $storage->store($source($half), 'half.pdf');
$signIn($first);
check($storage->delete((int) $large['id']) && $storage->path($large) === null, 'Document was not deleted.');
$again = $storage->store($source($half), 'more.pdf');
$db->table('plans')->where('id', $planId)->update(['max_storage_mb' => 0]);
$storage->store($source($half), 'unlimited.pdf');

// Access.
$opens = static function (string $uuid): bool {
    try {
        call(FilesController::class, 'download', [], [$uuid]);

        return true;
    } catch (PageNotFoundException) {
        return false;
    }
};
check($opens($again['uuid']), 'User cannot open a document of the company.');
check(!$opens($file['uuid']), 'Document was opened without its permission.');
$signIn($first, ['settings.company.view' => true]);
check($opens($file['uuid']), 'Document was refused with its permission.');
check(!$opens($other['uuid']) && !$opens('unknown'), 'Document of another company was opened.');
check(!$storage->delete((int) $other['id']) && is_file($storage->path($other)), 'Another company deleted a document.');
check($storage->path(['client_id' => $first['client_id'], 'path' => $other['path']]) === null, 'Path leaves the company.');

// Goes with the company.
$folders = new TenantFiles(['documents' => $root . '/documents']);
check(count(iterator_to_array($folders->all($first['client_id']))) === 3, 'Documents are missing from the export.');
$folders->delete($first['client_id']);
$folders->delete($second['client_id']);
rmdir($root . '/documents');
unlink($root . '/source');
rmdir($root);

echo 'PASS: document types, plan storage, access and company isolation.' . PHP_EOL;
ob_end_flush();
