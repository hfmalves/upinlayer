<?php

/** Run: php tests/integration/security.php. Sign-in, codes, passwords and open sessions. */
require __DIR__ . '/_boot.php';

use App\Controllers\Auth\AuthController;
use App\Services\Platform\TenantProvisioner;

$mailer = new class () {
    public array $messages = [];

    public function send($to, $slug, array $data = [], ?int $clientId = null): bool
    {
        $this->messages[] = compact('to', 'slug', 'data');

        return true;
    }
};
Config\Services::injectMock('emailTemplate', $mailer);
$session = new CodeIgniter\Test\Mock\MockSession(
    new CodeIgniter\Session\Handlers\ArrayHandler(config(Config\Session::class), '127.0.0.1'),
    config(Config\Session::class),
);
$session->setLogger(service('logger'));
Config\Services::injectMock('session', $session);
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$plan = (int) $db->table('plans')->where('slug', 'starter')->get()->getRowArray()['id'];
$account = (new TenantProvisioner($db))->create(
    ['name' => 'First', 'plan_id' => $plan],
    ['name' => 'Ana', 'email' => 'ana@example.test'],
);
$userId = $account['user_id'];
$user = static fn (): array => $db->table('users')->where('id', $userId)->get()->getRowArray();
$change = static fn (array $data) => $db->table('users')->where('id', $userId)->update($data);
$change(['password' => password_hash('OwnerPassword1', PASSWORD_DEFAULT)]);
$status = static function (string $method, array $input): int {
    service('response')->setStatusCode(200);

    return call(AuthController::class, $method, $input)->getStatusCode();
};
$signIn = static fn (string $password = 'OwnerPassword1'): int => $status('authenticate', [
    'email' => 'ana@example.test',
    'password' => $password,
]);

// Every sign-in form is protected and carries its token.
$routes = Config\Services::routes(false);
$routes->loadRoutes();
$routes->setHTTPVerb('POST');
foreach (['login', 'forgot-password', '2-step-code', 'reset-password'] as $page) {
    check(
        in_array('csrf', (array) $routes->getFiltersForRoute('auth/' . $page), true),
        'Form without CSRF protection: ' . $page,
    );
    request();
    check(
        str_contains(view('auth/' . $page, ['token' => 'x']), 'name="csrf_test_name"'),
        'Form without its token: ' . $page,
    );
}

// A new session id on sign-in.
$session->didRegenerate = false;
check(
    $signIn() === 200 && $session->didRegenerate && session('auth.logged_in'),
    'Session id was kept after signing in.',
);
check(service('response')->hasHeader('X-CSRF-TOKEN'), 'Next form token was not returned.');
session()->remove('auth');

// Codes: the limit follows the account, not the session.
$change(['two_factor_enabled' => 1]);
$code = static fn (string $value): array => array_combine(['d1', 'd2', 'd3', 'd4', 'd5', 'd6'], str_split($value));
$sent = static fn (): string => (string) end($mailer->messages)['data']['code'];
$wrong = static fn (): string => $sent() === '111111' ? '222222' : '111111';
$session->didRegenerate = false;
check(
    $signIn() === 200 &&
        !session('auth.logged_in') &&
        $status('verifyCode', $code($sent())) === 200 &&
        session('auth.logged_in') &&
        $session->didRegenerate,
    'Correct code did not sign in with a new session.',
);
session()->remove('auth');
for ($attempt = 1; $attempt <= 5; $attempt++) {
    if ($attempt % 2 === 1) {
        $signIn();
    }
    $last = $sent();
    check($status('verifyCode', $code($wrong())) === 401, 'Wrong code accepted.');
}
check($user()['blocked_until'] !== null && !session('2fa'), 'Codes can be guessed without a limit.');
check(
    $status('verifyCode', $code($last)) === 401 && $signIn() === 401 && !session('auth.logged_in'),
    'Blocked account signed in.',
);
$change(['blocked_until' => date('Y-m-d H:i:s', time() - 60)]);
for ($attempt = 1; $attempt <= 5; $attempt++) {
    $signIn('WrongPassword1');
}
check(strtotime($user()['blocked_until']) > time(), 'Account is not blocked a second time.');
$change(['two_factor_enabled' => 0, 'blocked_until' => null, 'login_attempts' => 0]);

// Passwords: symbols are accepted, short ones are not, and the change ends every open session.
$filter = new App\Filters\Auth\AuthFilter();
$tokens = model(App\Models\Users\UsersTokensModel::class);
$resetLink = static function () use ($tokens, $userId): string {
    $token = bin2hex(random_bytes(16));
    $tokens->insert([
        'user_id' => $userId,
        'token' => hash('sha256', $token),
        'type' => 'password_reset',
        'name' => 'reset',
        'expires_at' => date('Y-m-d H:i:s', time() + 3600),
    ]);

    return $token;
};
$reset = static fn (string $token, string $password): int => $status('updatePassword', [
    'token' => $token,
    'password' => $password,
    'password_confirm' => $password,
]);
check($signIn() === 200 && $filter->before(request()) === null, 'Open session was refused.');
$otherDevice = session('auth');
check($signIn() === 200 && $filter->before(request()) === null, 'Second session was refused.');
$link = $resetLink();
$unusedLink = $resetLink();
check($reset($link, 'Short1!') === 422, 'Short password accepted.');
check($reset($link, str_repeat('a', 73)) === 422, 'Password longer than bcrypt reads was accepted.');
check($filter->before(request()) === null, 'Rejected password ended the session.');
check($reset($link, 'Nova-Senha! #2026') === 200, 'Password with symbols was refused.');
check($reset($link, 'Another-Pass 2026') === 401, 'Reset link worked twice.');
check($reset($unusedLink, 'Another-Pass 2026') === 401, 'Older reset link still works.');
check($filter->before(request()) !== null && !session('auth.logged_in'), 'Session survived the password change.');
session()->set('auth', $otherDevice);
check($filter->before(request()) !== null, 'Session on another device survived the password change.');
check($signIn() === 401 && $signIn('Nova-Senha! #2026') === 200, 'New password is not the one in use.');
$copy = session('auth');
$tokens->closeSession($copy['token']);
check($filter->before(request()) !== null, 'Signed-out session can still be used.');

// Platform administrators: the same applies when their password changes.
$admins = model(App\Models\Platform\PlatformAdminsModel::class);
$adminId = $admins->savePassword('boss@example.test', 'Boss', 'PlatformPassword1');
session()->set('platform_admin', ['id' => $adminId, 'key' => $admins->sessionKey($admins->find($adminId))]);
$platformFilter = new App\Filters\Platform\PlatformAuthFilter();
check($platformFilter->before(request()) === null, 'Administrator session was refused.');
$admins->savePassword('boss@example.test', 'Boss', 'PlatformPassword2');
check(
    $platformFilter->before(request()) !== null && !session('platform_admin'),
    'Administrator session survived the password change.',
);

echo 'PASS: form tokens, new session on sign-in, limits of passwords and codes, password rule and closed sessions.' .
    PHP_EOL;
ob_end_flush();
