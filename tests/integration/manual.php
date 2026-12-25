<?php

/** Run: php tests/integration/manual.php. Help manual: every topic in every language, with names that exist on the screen. */
require __DIR__ . '/_boot.php';

use App\Controllers\Help\HelpController;
use App\Services\Manual;
use App\Services\Platform\TenantProvisioner;

Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$plans = array_column($db->table('plans')->get()->getResultArray(), 'id', 'slug');
$signIn = static function (string $plan) use ($db, $plans): void {
    $account = (new TenantProvisioner($db))->create(['name' => $plan, 'plan_id' => $plans[$plan]], ['name' => 'Owner', 'email' => $plan . '@example.test']);
    session()->set('auth', ['logged_in' => true, 'user' => ['id' => $account['user_id'], 'client_id' => $account['client_id'], 'name' => 'User', 'email' => 'x']]);
    service('roles')->refreshSession($account['user_id']);
};
$topics = static fn (): array => array_merge(...array_column((new Manual())->chapters(), 'topics'));
$signIn('business');
$shape = null;
foreach (config(Config\App::class)->supportedLocales as $locale) {
    service('language')->setLocale($locale);
    $found = $topics();
    check(count($found) === 19, "Topics missing in {$locale}: " . count($found));
    // The same steps, naming the same buttons, in all of them.
    $names = array_map(static function (array $topic): array {
        return array_map(static function (string $text): array {
            preg_match_all('/\[\[([\w\/.]+)\]\]/', $text, $found);
            sort($found[1]);

            return $found[1];
        }, [$topic['intro'], ...$topic['steps'], ...$topic['tips']]);
    }, array_column($found, null, 'id'));
    $shape ??= $names;
    foreach ($names as $id => $texts) {
        check($texts === $shape[$id], "{$locale} is different: {$id}");
        foreach (array_merge(...$texts) as $name) {
            check(is_string(lang($name)) && lang($name) !== $name, "Name missing in {$locale}: {$name}");
        }
    }
}
service('language')->setLocale('pt');
$page = call(HelpController::class, 'index');
check(substr_count($page, 'help-topic" id=') === 19 && !str_contains($page, '[['), 'Wrong page.');
// The pages have a base address, so a bare "#topic" would leave the manual.
check(str_contains($page, 'href="' . site_url('help') . '#app-start"'), 'The index leaves the manual.');
check(str_contains(Manual::html('<b> [[Shell.search]]'), '&lt;b&gt; <strong>'), 'Text not escaped.');
$manual = new Manual();
check(str_ends_with($manual->address('catalog/products/5'), 'help#catalog-products'), 'It does not open in the topic of the page.');
check(str_ends_with($manual->address('passports/labels/print'), '#passports-labels') && str_ends_with($manual->address('settings/audit'), 'help'), 'Wrong topic.');
$signIn('free');
$ids = array_column($topics(), 'id');
check(in_array('passports-rules', $ids, true) && !in_array('api-keys', $ids, true) && !in_array('channels-erp', $ids, true), 'Topics outside the plan.');
session()->set('permissions', []);
session()->remove('auth');
check(array_column($topics(), 'id') === ['app-start', 'app-account'], 'Topics without permission.');
echo "Manual: OK\n";
