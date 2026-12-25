<?php

/** Run: php tests/integration/notifications.php. Notices of the bell: who gets them, reading and languages. */
require __DIR__ . '/_boot.php';

use App\Controllers\Notifications\NotificationsController;
use App\Models\Users\UsersModel;
use App\Services\Plans\PlanNotifier;
use App\Services\Platform\TenantProvisioner;
use App\Services\RetentionService;

Config\Services::injectMock(
    'emailTemplate',
    new class () {
        public function send(): bool
        {
            return true;
        }
    },
);
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$planId = (int) $db->table('plans')->where('slug', 'starter')->get()->getRowArray()['id'];
$create = static fn (string $name): array => (new TenantProvisioner($db))->create(
    ['name' => $name, 'plan_id' => $planId],
    ['name' => $name . ' owner', 'email' => strtolower($name) . '@example.test'],
);
$first = $create('First');
$second = $create('Second');
$colleague = (int) model(UsersModel::class)->insert([
    'client_id' => $first['client_id'],
    'name' => 'Colleague',
    'email' => 'colleague@example.test',
    'password' => 'x',
    'status' => 1,
]);
$signIn = static fn (int $userId, int $clientId) => session()->set('auth', [
    'user' => ['id' => $userId, 'client_id' => $clientId, 'name' => 'Ana', 'email' => 'x'],
    'permissions' => [],
]);
$bell = service('notifications');

// Only users of the company.
$signIn($first['user_id'], $first['client_id']);
$users = [$first['user_id'], $colleague, $second['user_id'], 9999];
$total = $bell->notify($users, 'Notifications.user_blocked', ['<b>Rui</b>'], 'settings/users');
check($total === 2 && $db->table('notifications')->countAllResults() === 2, 'Notice reached another company.');
$bell->notify([$first['user_id']], 'Plan.ending', ['2026-06-30', '2026-07-08'], 'settings/company/plan');
$latest = $bell->latest($first['user_id']);
check(count($latest) === 2 && str_contains($latest[0]['text'], '30/06/2026'), 'Wrong order, total or date.');
check($bell->latest($second['user_id']) === [], 'Notice of another company was read.');
request()->setLocale('en');
check(str_contains($bell->latest($first['user_id'])[0]['text'], '06/30/2026'), 'Notice is not in the current language.');

// The bell in the page.
$render = static function (): string {
    request();
    $context = (new App\Services\VanillaNavigation())->context();

    return view('layouts/partials/topbar', $context, ['saveData' => false]);
};
$html = $render();
check(substr_count($html, 'data-notice-id=') === 2 && substr_count($html, 'data-notice-unread') === 2, 'Bell is incomplete.');
check(!str_contains($html, '<b>Rui</b>') && str_contains($html, '&lt;b&gt;Rui'), 'Notice text is not escaped.');

// Reading.
$save = static function (array $changes, bool $ajax = true): int {
    $request = request()->setBody(json_encode($changes));
    if ($ajax) {
        $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    }
    $controller = new NotificationsController();
    $controller->initController($request, service('response', null, false), service('logger'));

    return $controller->update()->getStatusCode();
};
$unread = static fn (int $userId): int => $db
    ->table('notifications')
    ->where('user_id', $userId)
    ->where('read_at', null)
    ->countAllResults();
$ids = array_map('intval', array_column($db->table('notifications')->get()->getResultArray(), 'id'));
check($save(['all' => true], false) === 403 && $unread($first['user_id']) === 2, 'Request of another site was accepted.');
check($save(['read' => [$latest[0]['id']]]) === 200 && $unread($first['user_id']) === 1, 'Notice was not read.');
$save(['unread' => [$latest[0]['id']]]);
check($unread($first['user_id']) === 2, 'Notice was not set as unread.');
$save(['read' => ['1 OR 1=1', null, []], 'unread' => 'x']);
check($unread($first['user_id']) === 2, 'Invalid list changed something.');
$save(['read' => $ids]);
check($unread($first['user_id']) === 0 && $unread($colleague) === 1, 'Notice of another user was read.');
$signIn($colleague, $first['client_id']);
$save(['all' => true]);
check($unread($colleague) === 0, 'Not every notice was read.');
check(!str_contains($render(), 'data-notice-unread'), 'Read notice looks unread.');

// The end of the plan reaches the owners, outside any session.
session()->remove('auth');
$db->table('clients')->where('id', $second['client_id'])->update(['plan_end_date' => date('Y-m-d')]);
(new PlanNotifier())->run();
(new PlanNotifier())->run();
check($unread($second['user_id']) === 1 && $unread($first['user_id']) === 0, 'Plan notice is missing or repeated.');

$db->table('notifications')
    ->where('user_id', $colleague)
    ->update(['created_at' => '2020-01-01 00:00:00']);
$left = $db->table('notifications')->countAllResults() - 1;
(new RetentionService(sys_get_temp_dir() . '/missing'))->clean();
check($db->table('notifications')->countAllResults() === $left, 'Old notices were kept.');

echo 'PASS: recipients, languages, reading and plan notices.' . PHP_EOL;
ob_end_flush();
