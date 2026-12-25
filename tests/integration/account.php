<?php

/** Run: php tests/integration/account.php. Each user changes their own name, phone and password. */
require __DIR__ . '/_boot.php';

use App\Controllers\Account\AccountController;
use App\Models\Users\UsersTokensModel;
use App\Services\Platform\TenantProvisioner;

$mailer = new class () {
    public array $sent = [];
    public string $code = '';
    public bool $works = true;

    public function send(string $to, string $slug, array $data = [], ?int $clientId = null): bool
    {
        $this->sent[] = [$to, $slug];
        $this->code = $data['code'] ?? '';

        return $this->works;
    }
};
Config\Services::injectMock('emailTemplate', $mailer);
Config\Services::injectMock('cache', new CodeIgniter\Test\Mock\MockCache());
$sessionConfig = config(Config\Session::class);
$session = new CodeIgniter\Test\Mock\MockSession(
    new CodeIgniter\Session\Handlers\ArrayHandler($sessionConfig, '127.0.0.1'),
    $sessionConfig,
);
$session->setLogger(service('logger'));
Config\Services::injectMock('session', $session);
Config\Database::seeder()->call(App\Database\Seeds\BaseSeeder::class);
$planId = (int) $db->table('plans')->where('slug', 'starter')->get()->getRowArray()['id'];
$create = static fn (string $name): array => (new TenantProvisioner($db))->create(
    ['name' => $name, 'plan_id' => $planId],
    ['name' => $name, 'email' => strtolower($name) . '@example.test'],
);
$ana = $create('Ana');
$rui = $create('Rui');
$old = 'Old-password-123';
$new = 'New-password-456';
$db->table('users')->where('id >', 0)->update(['password' => password_hash($old, PASSWORD_DEFAULT)]);
$user = static fn (array $account): array => $db
    ->table('users')
    ->where('id', $account['user_id'])
    ->get()
    ->getRowArray();
$tokens = model(UsersTokensModel::class);
foreach (['ana-here' => $ana, 'ana-phone' => $ana, 'rui-here' => $rui] as $token => $account) {
    $tokens->insert([
        'user_id' => $account['user_id'],
        'token' => hash('sha256', $token),
        'type' => 'auth',
        'expires_at' => date('Y-m-d H:i:s', time() + 3600),
    ]);
}
session()->set('auth', [
    'logged_in' => true,
    'token' => 'ana-here',
    'user' => ['id' => $ana['user_id'], 'client_id' => $ana['client_id'], 'name' => 'Ana', 'email' => 'ana@example.test'],
]);
service('roles')->refreshSession($ana['user_id']);

// Message of the answer, with the controller called as the page does.
$send = static function (string $method, array $input): array {
    service('validation')->reset();
    $request = request($input);
    $request->setHeader('X-Requested-With', 'XMLHttpRequest');
    $controller = new AccountController();
    $controller->initController($request, service('response'), service('logger'));

    return json_decode($controller->{$method}()->getJSON(), true);
};

// Profile. Other columns and other accounts are out of reach.
$before = $user($ana);
$otherBefore = $user($rui);
$answer = $send('saveProfile', [
    'name' => ' Ana Silva ',
    'phone' => '912345678',
    'email' => 'other@example.test',
    'client_id' => $rui['client_id'],
    'id' => $rui['user_id'],
    'status' => '0',
]);
$after = $user($ana);
check($answer['success'] && $after['name'] === 'Ana Silva' && $after['phone'] === '912345678', 'Profile was not saved.');
foreach (['email', 'client_id', 'status', 'password'] as $field) {
    check($after[$field] === $before[$field], 'The profile changed a protected field: ' . $field);
}
check($user($rui) === $otherBefore, 'Another account was changed.');
$log = $db->table('audit_logs')->orderBy('id', 'DESC')->get()->getRowArray();
check($log['entity'] === 'users' && array_keys(json_decode($log['changes'], true)) === ['name', 'phone'], 'Not recorded.');
check(isset($send('saveProfile', ['name' => ''])['errors']['name']), 'Empty name was accepted.');
check(!$send('saveProfile', ['name' => str_repeat('x', 151)])['success'], 'Long name was accepted.');

// Password.
$password = static fn (string $current, string $next, ?string $repeat = null): array => $send('savePassword', [
    'current_password' => $current,
    'password' => $next,
    'password_confirm' => $repeat ?? $next,
]);
$refused = [
    'empty' => [$password('', $new), 'current_password', lang('Validation.required', ['field' => lang('Account.current_password')])],
    'wrong' => [$password('Wrong-password-1', $new), 'current_password', lang('Account.wrong_password')],
    'short' => [$password($old, 'short'), 'password', lang('auth.password_rule')],
    'same' => [$password($old, $old), 'password', lang('Account.same_password')],
    'different' => [$password($old, $new, 'Another-one-789'), 'password_confirm', lang('Validation.passwordsNotMatch')],
];
foreach ($refused as $case => [$answer, $field, $message]) {
    check(!$answer['success'] && $answer['errors'] === [$field => $message], 'Wrong answer: ' . $case);
}
check(password_verify($old, $user($ana)['password']) && $mailer->sent === [], 'A refused password was saved.');
check($password($old, $new)['success'], 'Password was not changed.');
check(password_verify($new, $user($ana)['password']), 'The new password does not work.');
check(password_verify($old, $user($rui)['password']), 'The password of another account changed.');
check($tokens->sessionIsOpen($ana['user_id'], 'ana-here'), 'The current session was closed.');
check(!$tokens->sessionIsOpen($ana['user_id'], 'ana-phone'), 'Another device stays signed in.');
check($tokens->sessionIsOpen($rui['user_id'], 'rui-here'), 'Session of another user was closed.');
check($mailer->sent === [['ana@example.test', 'auth.password_changed']], 'The user was not told.');
for ($attempt = 0; $attempt < 4; $attempt++) {
    $answer = $password('Wrong-password-1', 'Third-password-789');
}
check(!$answer['success'] && $answer['message'] === lang('Validation.tooManyRequests'), 'Attempts have no limit.');

// Two-step verification: the password, then a code that proves that the email arrives.
Config\Services::injectMock('cache', new CodeIgniter\Test\Mock\MockCache());
$cleanAttempts = static fn () => Config\Services::injectMock('throttler', new CodeIgniter\Throttle\Throttler(service('cache')));
$cleanAttempts();
$enabled = static fn (array $account): bool => (bool) $user($account)['two_factor_enabled'];
$answer = $send('sendTwoFactorCode', ['current_password' => 'Wrong-password-1']);
check($answer['errors'] === ['current_password' => lang('Account.wrong_password')], 'Wrong password was accepted.');
check($send('enableTwoFactor', ['code' => '000000'])['message'] === lang('Account.code_expired'), 'Step one skipped.');
$mailer->works = false;
check(!$send('sendTwoFactorCode', ['current_password' => $new])['success'], 'Went on without the email.');
check(!session('two_factor_setup'), 'A code that was not sent can be used.');
$mailer->works = true;
$answer = $send('sendTwoFactorCode', ['current_password' => $new]);
check($answer['success'] && str_ends_with($answer['url'], 'account#code') && !$enabled($ana), 'Code was not asked for.');
check(!str_contains(json_encode($answer), $mailer->code), 'The answer reveals the code.');
$wrong = $mailer->code === '111111' ? '222222' : '111111';
check(isset($send('enableTwoFactor', ['code' => 'abc'])['errors']['code']), 'Incomplete code without its error.');
check(isset($send('enableTwoFactor', ['code' => $wrong])['errors']['code']) && !$enabled($ana), 'Wrong code accepted.');
$right = $mailer->code;
check($send('enableTwoFactor', ['code' => $right])['success'] && $enabled($ana), 'It was not turned on.');
check(!$enabled($rui) && !session('two_factor_setup'), 'Another account was changed, or the code works twice.');
check(!$send('disableTwoFactor', ['current_password' => 'Wrong-password-1'])['success'] && $enabled($ana), 'Turned off.');
check($send('disableTwoFactor', ['current_password' => $new])['success'] && !$enabled($ana), 'It was not turned off.');
$actions = array_column($db->table('audit_logs')->orderBy('id')->get()->getResultArray(), 'action');
check(array_slice($actions, -2) === ['two_factor_on', 'two_factor_off'], 'Two-step changes were not recorded.');
Config\Services::injectMock('cache', new CodeIgniter\Test\Mock\MockCache());
$cleanAttempts();
$send('sendTwoFactorCode', ['current_password' => $new]);
$right = $mailer->code;
$wrong = $right === '111111' ? '222222' : '111111';
for ($attempt = 0; $attempt < 5; $attempt++) {
    $send('enableTwoFactor', ['code' => $wrong]);
}
check(!$send('enableTwoFactor', ['code' => $right])['success'] && !$enabled($ana), 'Codes can be guessed freely.');
$send('sendTwoFactorCode', ['current_password' => $new]);
session()->set('two_factor_setup', ['expires' => time() - 1] + session('two_factor_setup'));
check(!$send('enableTwoFactor', ['code' => $mailer->code])['success'] && !$enabled($ana), 'Old code was accepted.');

// Pages and menu, in every language.
service('response')->setStatusCode(200);
foreach (config(Config\App::class)->supportedLocales as $locale) {
    session()->set('locale', $locale);
    $html = call(AccountController::class, 'profile');
    check(!preg_match('~\b(Account|Shell)\.[a-z_]+~', $html), 'Missing text: ' . $locale);
    check(
        str_contains($html, 'id="password-modal"') &&
            str_contains($html, 'account#password"') &&
            str_contains($html, 'id="two-factor-code-modal"') &&
            !str_contains($html, 'dropdown-item disabled'),
        'Page or menu is incomplete.',
    );
    $form = strstr(strstr($html, 'id="page-content"'), '</main>', true);
    check(!preg_match('~\srequired\b~', $form), 'The browser validates the form.');
}

echo 'PASS: own profile, own password, two-step verification, other sessions and attempts.' . PHP_EOL;
ob_end_flush();
