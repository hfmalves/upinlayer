<?php

/** Run: php tests/integration/admins.php. Administrators of the platform change their account and add others. */
require __DIR__ . '/_boot.php';

use App\Controllers\Platform\AccountController;
use App\Controllers\Platform\AdminsController;
use App\Controllers\Platform\InviteController;
use App\Filters\Platform\PlatformAuthFilter;
use App\Models\Platform\PlatformAdminsModel;

$mailer = new class () {
    public array $sent = [];
    public bool $works = true;

    public function send(string $to, string $slug, array $data = [], ?int $clientId = null): bool
    {
        $this->sent[] = [$to, $slug, $data];

        return $this->works;
    }
};
Config\Services::injectMock('emailTemplate', $mailer);
$freshAttempts = static function (): void {
    Config\Services::injectMock(
        'throttler',
        new CodeIgniter\Throttle\Throttler(new CodeIgniter\Test\Mock\MockCache()),
    );
};
$freshAttempts();
$sessionConfig = config(Config\Session::class);
$session = new CodeIgniter\Test\Mock\MockSession(
    new CodeIgniter\Session\Handlers\ArrayHandler($sessionConfig, '127.0.0.1'),
    $sessionConfig,
);
$session->setLogger(service('logger'));
Config\Services::injectMock('session', $session);
$admins = model(PlatformAdminsModel::class);
$old = 'Old-password-123';
$new = 'New-password-456';
$boss = $admins->savePassword('boss@example.test', 'Boss', $old);
$other = $admins->savePassword('other@example.test', 'Other', $old);
$signIn = static fn (int $id) => session()->set('platform_admin', [
    'id' => $id,
    'name' => 'x',
    'email' => 'x',
    'key' => $admins->sessionKey($admins->find($id)),
]);
$allowed = static fn (): bool => (new PlatformAuthFilter())->before(request()) === null;
$send = static function (string $class, string $method, array $input = [], array $arguments = []): array {
    service('validation')->reset();
    $request = request($input);
    $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    $controller = new $class();
    $controller->initController($request, service('response'), service('logger'));

    return json_decode($controller->{$method}(...$arguments)->getJSON(), true);
};
$lastAction = static fn (): array => $db->table('audit_logs')->orderBy('id', 'DESC')->get()->getRowArray();
$signIn($boss);
check($allowed(), 'Administrator was refused.');

// Own name.
$before = $admins->find($boss);
check(isset($send(AccountController::class, 'save', ['name' => ' '])['errors']['name']), 'Empty name accepted.');
$data = ['name' => 'Big Boss', 'email' => 'new@example.test', 'status' => '0', 'id' => $other];
check($send(AccountController::class, 'save', $data)['success'], 'Name was not saved.');
$after = $admins->find($boss);
check($after['name'] === 'Big Boss' && $after['email'] === $before['email'] && $after['status'] == 1, 'Wrong change.');
check($admins->find($other)['name'] === 'Other', 'Another administrator was changed.');

// Own password: this session stays and the others end.
$password = static fn (string $current, string $next, ?string $repeat = null): array => $send(
    AccountController::class,
    'savePassword',
    ['current_password' => $current, 'password' => $next, 'password_confirm' => $repeat ?? $next],
);
foreach (
    [
        'current_password' => $password('Wrong-password-1', $new),
        'password' => $password($old, 'short'),
        'password_confirm' => $password($old, $new, 'Different-pass-1'),
    ] as $field => $answer
) {
    check(array_keys($answer['errors']) === [$field], 'Wrong error: ' . $field);
}
check(array_keys($password($old, $old)['errors']) === ['password'], 'Same password accepted.');
$elsewhere = session('platform_admin');
check($password($old, $new)['success'] && $allowed(), 'Password not changed, or this session ended.');
check(password_verify($new, $admins->find($boss)['password']), 'The new password does not work.');
check($mailer->sent[0][0] === 'boss@example.test' && $mailer->sent[0][1] === 'auth.password_changed', 'Not told.');
check($lastAction()['action'] === 'password_changed', 'Not recorded.');
$here = session('platform_admin');
session()->set('platform_admin', $elsewhere);
check(!$allowed(), 'Another session stayed open.');
session()->set('platform_admin', $here);
for ($attempt = 0; $attempt < 6; $attempt++) {
    $answer = $password('Wrong-password-1', 'Third-password-789');
}
check($answer['message'] === lang('Validation.tooManyRequests') && $answer['errors'] === [], 'No limit of attempts.');
$freshAttempts();

// Adding another one asks for the password and sends an invitation.
$mailer->sent = [];
$person = ['name' => 'Rita', 'email' => 'Rita@Example.test', 'current_password' => $new];
$create = static fn (array $changes = []): array => $send(AdminsController::class, 'store', $changes + $person);
$count = static fn (): int => $db->table('platform_admins')->countAllResults();
$total = $count();
check(array_keys($create(['name' => '', 'email' => 'x'])['errors']) === ['name', 'email'], 'Invalid data accepted.');
check(array_keys($create(['email' => 'other@example.test'])['errors']) === ['email'], 'Repeated email accepted.');
check(array_keys($create(['current_password' => ''])['errors']) === ['current_password'], 'Password not asked.');
check(array_keys($create(['current_password' => $old])['errors']) === ['current_password'], 'Wrong password accepted.');
check($count() === $total && $mailer->sent === [], 'A refused administrator was created.');
check($create()['success'], 'Administrator was not created.');
$rita = $admins->where('email', 'rita@example.test')->first();
$ritaId = (int) $rita['id'];
[$to, $slug, $mail] = end($mailer->sent);
check($to === 'rita@example.test' && $slug === 'auth.invite_admin', 'Invitation was not sent.');
$tokenOf = static fn (array $mail): string => explode('token=', $mail['invite_link'])[1];
$first = $tokenOf($mail);
check($rita['invite_token'] === hash('sha256', $first), 'The token is not kept as a hash.');

// A new invitation replaces the first one, but not when it was not sent.
$mailer->works = false;
check(!$send(AdminsController::class, 'invite', [], [$ritaId])['success'], 'Failed invitation was not noticed.');
check($admins->find($ritaId)['invite_token'] === hash('sha256', $first), 'The working link was lost.');
$mailer->works = true;
check($send(AdminsController::class, 'invite', [], [$ritaId])['success'], 'Invitation was not sent again.');
$second = $tokenOf(end($mailer->sent)[2]);
$accept = static function (string $token, string $password, ?string $repeat = null) use ($send): array {
    $answer = $send(InviteController::class, 'save', [
        'token' => $token,
        'password' => $password,
        'password_confirm' => $repeat ?? $password,
    ]);
    service('response')->setStatusCode(200);

    return $answer;
};
$chosen = 'Rita-password-123';
check(isset($accept($first, $chosen)['error']), 'The old link still works.');
check(isset($accept($second, 'short')['errors']['password']), 'Short password accepted.');
check(isset($accept($second, $chosen, 'x')['errors']['password_confirm']), 'Different passwords accepted.');
$admins->update($ritaId, ['invite_expires_at' => date('Y-m-d H:i:s', time() - 60)]);
check(isset($accept($second, $chosen)['error']), 'Expired link accepted.');
$admins->update($ritaId, ['invite_expires_at' => date('Y-m-d H:i:s', time() + 60)]);
check(isset($accept($second, $chosen)['redirect']), 'Invitation was not accepted.');
check(password_verify($chosen, $admins->find($ritaId)['password']), 'The chosen password does not work.');
check(isset($accept($second, 'Another-password-1')['error']), 'The link worked twice.');
$request = request();
$request->setGlobal('get', ['token' => 'abc']);
$controller = new InviteController();
$controller->initController($request, service('response'), service('logger'));
$html = $controller->index();
// Whole addresses: in development the page also has the path of the view file, which is similar on Linux.
check(
    str_contains($html, site_url('admin/invite')) && !str_contains($html, site_url('auth/reset-password')),
    'Wrong address in the form.',
);

// Deactivating ends the access and the invitation. Nobody deactivates the own account.
$status = static fn (int $id, string $value, string $current): array => $send(
    AdminsController::class,
    'status',
    ['status' => $value, 'current_password' => $current],
    [$id],
);
check(!$status($boss, '0', $new)['success'] && $admins->find($boss)['status'] == 1, 'Own account was deactivated.');
check(isset($status($ritaId, '0', $old)['errors']['current_password']), 'Wrong password accepted.');
$db->table('platform_admins')->where('id', $ritaId)->update(['invite_token' => 'x']);
check($status($ritaId, '0', $new)['success'], 'Administrator was not deactivated.');
$after = $admins->find($ritaId);
check($after['status'] == 0 && $after['invite_token'] === null, 'Still active, or the invitation still works.');
check($lastAction()['action'] === 'deactivated' && (int) $lastAction()['entity_id'] === $ritaId, 'Not recorded.');
$here = session('platform_admin');
$signIn($ritaId);
check(!$allowed(), 'Deactivated administrator kept access.');
session()->set('platform_admin', $here);
check(!$send(AdminsController::class, 'invite', [], [$ritaId])['success'], 'Invitation sent to an inactive account.');
check($status($ritaId, '1', $new)['success'] && $admins->find($ritaId)['status'] == 1, 'Not activated.');

// Pages in every language.
$pages = [
    [AccountController::class, 'id="password-modal"'],
    [AdminsController::class, 'id="admin-create-modal"'],
];
foreach (config(Config\App::class)->supportedLocales as $locale) {
    session()->set('locale', $locale);
    foreach ($pages as [$class, $expected]) {
        $html = call($class, 'index');
        check(!preg_match('~\b(Account|Admins|Platform|Shell)\.[a-z_]+~', $html), 'Missing text: ' . $locale);
        check(str_contains($html, $expected) && str_contains($html, 'admin/account#password'), 'Incomplete page.');
    }
}
session()->remove('locale');

echo "PASS: platform administrators\n";
