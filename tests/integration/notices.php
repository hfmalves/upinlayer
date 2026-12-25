<?php

/** Run: php tests/integration/notices.php. Emails: every template in every language, and the moments that send them. */
require __DIR__ . '/_boot.php';

use App\Controllers\Settings\Users\UsersController;
use App\Database\Seeds\DemoSeeder;
use App\Services\Files\FileStorage;
use Modules\Channels\Jobs\ImportProducts;
use Modules\Channels\Models\ChannelModel;
use Modules\Channels\Services\Runs;
use Modules\Evidence\Jobs\NotifyExpiring;
use Modules\Evidence\Models\DocumentModel;
use Modules\Passports\Controllers\PassportsController;
use Modules\Passports\Models\PassportModel;
use Modules\Requests\Controllers\RequestsController;
use Modules\Requests\Models\ItemModel;
use Modules\Requests\Models\RequestModel;

foreach (['Catalog', 'Channels', 'Traceability', 'Evidence', 'Requests', 'Passports', 'Api'] as $module) {
    $runner = new CodeIgniter\Database\MigrationRunner(config(Config\Migrations::class), $db);
    $runner->setNamespace('Modules\\' . $module);
    check($runner->latest(), 'Migration failed: ' . $module);
}
$encryption = new Config\Encryption();
$encryption->key = str_repeat('k', 32);
config(Config\Encryption::class)->key = $encryption->key;
Config\Services::injectMock('encrypter', (new CodeIgniter\Encryption\Encryption($encryption))->initialize($encryption));
$folder = sys_get_temp_dir() . '/notices-' . bin2hex(random_bytes(6));
Config\Services::injectMock('files', new FileStorage($folder));
register_shutdown_function(static function () use ($folder): void {
    helper('filesystem');
    if (is_dir($folder)) {
        delete_files($folder, true);
        rmdir($folder);
    }
});
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
Config\Database::seeder()->call(DemoSeeder::class);

// Every template exists in every language, with the same values as the Portuguese one.
$values = static function (array $row): array {
    preg_match_all('/{{(\w+)}}/', $row['subject'] . $row['body_html'], $found);
    $names = array_unique($found[1]);
    sort($names);

    return $names;
};
$templates = [];
foreach ($db->table('email_templates')->where('client_id', null)->get()->getResultArray() as $row) {
    $templates[$row['slug']][$row['locale']] = $row;
}
foreach ($templates as $slug => $rows) {
    foreach (config(Config\App::class)->supportedLocales as $locale) {
        check(isset($rows[$locale]), "{$slug} is missing in {$locale}.");
        check($values($rows[$locale]) === $values($rows['pt']), "{$slug} has other values in {$locale}.");
        check(array_diff($values($rows[$locale]), json_decode($rows[$locale]['variables'], true)) === [], "{$slug} uses unknown values.");
    }
}

/** Keeps the finished emails instead of sending them. */
$mail = new class () {
    public array $sent = [];
    private array $now = [];

    public function __call(string $name, array $arguments): self
    {
        $this->now[$name] = $arguments[0] ?? null;

        return $this;
    }

    public function send(): bool
    {
        $this->sent[] = ['to' => $this->now['setTo'], 'subject' => $this->now['setSubject'], 'body' => $this->now['setMessage']];

        return true;
    }
};
Config\Services::injectMock('email', $mail);
Config\Services::injectMock('emailTemplate', new App\Services\EmailTemplateService());
$taken = static function () use ($mail): array {
    foreach ($mail->sent as $message) {
        check(!str_contains($message['subject'] . $message['body'], '{{'), 'A value was not filled in: ' . $message['subject']);
    }
    $sent = $mail->sent;
    $mail->sent = [];

    return $sent;
};
$company = (int) $db->table('clients')->where('slug', 'demo-lisboa')->get()->getRowArray()['id'];
$users = $db->table('users')->where(['client_id' => $company, 'status' => 1])->orderBy('id')->get()->getResultArray();
$signIn = static function (array $user) use ($company): void {
    session()->set('auth', ['logged_in' => true, 'user' => ['id' => $user['id'], 'client_id' => $company, 'name' => $user['name'], 'email' => $user['email']]]);
    service('roles')->refreshSession($user['id']);
};
$owner = $db->table('users')->where('email', 'owner.demo-lisboa@demo.mvc-sync.local')->get()->getRowArray();
$other = array_values(array_filter($users, static fn (array $user): bool => $user['id'] !== $owner['id']))[0];
$signIn($owner);

service('tenantContext')->run($company, static function () use ($taken, $owner, $other, $db, $signIn): void {
    // One email to the supplier when the review ends, with what has to be corrected.
    $request = model(RequestModel::class, false)->where('status', 'submitted')->first();
    model(ItemModel::class, false)->builder()->where('request_id', $request['id'])->delete();
    $ids = [];
    foreach (['First question', 'Second <b>question'] as $question) {
        $ids[] = model(ItemModel::class, false)->insert(['request_id' => $request['id'], 'question' => $question, 'answer' => 'x', 'status' => 'answered']);
    }
    call(RequestsController::class, 'review', [], [$request['id'], $ids[0], 'accept']);
    check($taken() === [], 'The supplier was told before the end of the review.');
    call(RequestsController::class, 'review', ['note' => 'Too short'], [$request['id'], $ids[1], 'return']);
    $sent = $taken();
    check(count($sent) === 1 && $sent[0]['to'] === $request['email'], 'The supplier was not told about the correction.');
    check(str_contains($sent[0]['body'], 'Second &lt;b&gt;question — Too short') && !str_contains($sent[0]['body'], 'First question'), 'Wrong corrections.');
    model(ItemModel::class, false)->update($ids[1], ['status' => 'answered']);
    call(RequestsController::class, 'review', [], [$request['id'], $ids[1], 'accept']);
    $sent = $taken();
    check(count($sent) === 1 && str_contains($sent[0]['body'], '/supplier/dashboard/'), 'The supplier was not told that all was accepted.');

    // Documents: one email for each person, and only once.
    model(DocumentModel::class, false)->builder()->where('client_id', service('tenantContext')->clientId())->update(['notice' => null]);
    (new NotifyExpiring())->handle([]);
    $sent = $taken();
    check($sent !== [] && count(array_unique(array_column($sent, 'to'))) === count($sent), 'Wrong emails about the documents.');
    (new NotifyExpiring())->handle([]);
    check($taken() === [], 'The documents were announced twice.');

    // Passports: whoever asked for the approval knows the decision, except when it is the same person.
    $passport = model(PassportModel::class, false)->where('status', 'review')->first();
    foreach ([[$owner['id'], 0], [$other['id'], 1]] as [$author, $expected]) {
        model(PassportModel::class, false)->update($passport['id'], ['status' => 'review', 'submitted_by' => $author]);
        call(PassportsController::class, 'decide', [], [$passport['id'], 'reject']);
        $sent = $taken();
        check(count($sent) === $expected, 'Wrong emails about the decision.');
    }
    check($sent[0]['to'] === $other['email'] && str_contains($sent[0]['subject'], $passport['name']), 'Wrong decision email.');

    // An import made by the worker that fails.
    $channel = model(ChannelModel::class, false)->where('connection', 'file')->first();
    $file = tempnam(sys_get_temp_dir(), 'n');
    file_put_contents($file, 'not xml');
    $run = Runs::start((int) $channel['id'], 'import', 'queued');
    $job = ['run' => $run, 'file' => Runs::keep($file), 'locale' => 'en', 'user' => (int) $other['id']];
    unlink($file);
    (new ImportProducts())->handle($job);
    $sent = $taken();
    check(count($sent) === 1 && $sent[0]['to'] === $other['email'], 'The failed import was not announced.');
});

// The old address knows that the email of the account changed.
service('validation')->reset();
$request = request();
$request->setHeader('Content-Type', 'application/json')->setBody(json_encode(['name' => $other['name'], 'email' => 'new@example.test', 'status' => 1]));
$controller = new UsersController();
$controller->initController($request, service('response'), service('logger'));
$answer = $controller->update((int) $other['id'])->getJSON();
$sent = $taken();
check(count($sent) === 1 && $sent[0]['to'] === $other['email'] && str_contains($sent[0]['body'], 'new@example.test'), 'The old address was not told: ' . $answer);

echo 'PASS: templates in every language, supplier, documents, passports, imports and changed email.' . PHP_EOL;
ob_end_flush();
