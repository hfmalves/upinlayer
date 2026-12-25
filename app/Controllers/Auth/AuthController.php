<?php

namespace App\Controllers\Auth;

use App\Services\Jobs\EmailQueue;
use App\Controllers\BaseController;
use App\Services\PasswordChange;
use App\Services\PasswordPolicy;
use App\Services\Platform\SupportAccess;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use App\Models\Users\UsersModel;
use App\Models\Users\UsersTokensModel;
use App\Models\Roles\PermissionsModel;
use App\Models\Roles\RolesModel;
use App\Models\Roles\RolesPermissionsModel;
use App\Models\Roles\RolesUserPermissions;
use App\Models\Roles\RolesUsersModel;

class AuthController extends BaseController
{
    protected $users;
    protected $usersTokens;
    protected $roles;
    //roles
    protected $permissions;
    protected $rolesPermissions;
    protected $rolesUserPermissions;
    protected $rolesUsers;

    protected $emailService;
    protected $ip;
    protected $ua;

    public function __construct()
    {
        $this->users = new UsersModel();
        $this->usersTokens = new UsersTokensModel();

        $this->roles = new RolesModel();
        $this->permissions = new PermissionsModel();
        $this->rolesPermissions = new RolesPermissionsModel();
        $this->rolesUserPermissions = new RolesUserPermissions();
        $this->rolesUsers = new RolesUsersModel();

        $this->emailService = service('emailTemplate');
        $this->ip = service('request')->getIPAddress();
        $this->ua = service('request')->getUserAgent()->getAgentString();
    }

    public function initController(
        RequestInterface $request,
        ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger,
    ) {
        parent::initController($request, $response, $logger);
        // The token changes on every request, so the form can be sent again without reloading.
        $this->response->setHeader('X-CSRF-TOKEN', csrf_hash());
    }

    public function login()
    {
        return view('auth/login');
    }

    public function forgotPassword()
    {
        return view('auth/forgot-password');
    }

    public function twostepCode()
    {
        if (!session('2fa')) {
            return redirect()->to('/auth/login');
        }

        return view('auth/2-step-code');
    }

    public function authenticate()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();
        $rules = [
            'email' => 'required|valid_email',
            'password' => 'required|min_length[4]',
        ];
        if (!$this->validateData($data, $rules)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->validator->getErrors()]);
        }
        $email = $data['email'];
        $password = $data['password'];
        $user = $this->findAccount($email);
        if (!$user) {
            return $this->response->setStatusCode(401)->setJSON([
                'error' => lang('auth.invalid_credentials'),
            ]);
        }
        if ($user['blocked_until'] && strtotime($user['blocked_until']) > time()) {
            return $this->response->setStatusCode(401)->setJSON(['error' => lang('auth.invalid_credentials')]);
        }
        if (!password_verify($password, $user['password'])) {
            $this->registerFailure($user);

            return $this->response->setStatusCode(401)->setJSON(['error' => lang('auth.invalid_credentials')]);
        }
        // Checked only after the password, so it does not reveal the state of other accounts.
        if ($accessError = $this->users->accessError($user)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => lang('auth.' . $accessError)]);
        }
        if (!empty($user['two_factor_enabled'])) {
            $code = random_int(100000, 999999);

            session()->set('2fa', [
                'user_id' => $user['id'],
                'email' => $user['email'],
                'code' => $code,
                'expires' => time() + 300,
                'use_totp' => !empty($user['two_factor_secret']),
            ]);

            $sent = false;
            try {
                $sent = $this->emailService->send(
                    $user['email'],
                    'auth.2fa_code',
                    [
                        'user_name' => esc($user['name'] ?? $user['email']),
                        'code' => $code,
                        'minutes' => 5,
                    ],
                    isset($user['client_id']) ? (int) $user['client_id'] : null,
                );
            } catch (\Throwable $e) {
                log_message('error', 'Two-step code email failed: ' . $e->getMessage());
            }
            if (!$sent) {
                session()->remove('2fa');

                return $this->response->setStatusCode(503)->setJSON(['error' => lang('auth.code_not_sent')]);
            }

            return $this->response->setJSON([
                'requires_2fa' => true,
            ]);
        }

        return $this->completeLogin($user);
    }

    public function sendResetLink()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();
        $rules = [
            'email' => 'required|valid_email',
        ];
        if (!$this->validateData($data, $rules)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->validator->getErrors()]);
        }
        $user = $this->findAccount($data['email']);
        if (!$user) {
            return $this->response->setJSON([
                'message' => lang('Validation.resetLinkSent'),
            ]);
        }
        $existing = $this->usersTokens
            ->where('user_id', $user['id'])
            ->where('type', 'password_reset')
            ->where('name', 'reset')
            ->where('revoked', 0)
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->first();
        if ($existing) {
            return $this->response->setJSON([
                'message' => lang('Validation.resetLinkAlreadySent'),
            ]);
        }
        $requestsLastHour = $this->usersTokens
            ->builder()
            ->where('user_id', $user['id'])
            ->where('type', 'password_reset')
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-1 hour')))
            ->countAllResults();
        if ($requestsLastHour >= 5) {
            return $this->response->setStatusCode(429)->setJSON([
                'error' => lang('Validation.tooManyRequests'),
            ]);
        }
        $token = bin2hex(random_bytes(32));
        $this->usersTokens->insert([
            'user_id' => $user['id'],
            'token' => hash('sha256', $token),
            'type' => 'password_reset',
            'name' => 'reset',
            'ip_address' => $this->ip,
            'user_agent' => $this->ua,
            'created_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', strtotime('+1 hour')),
        ]);
        $link = service('domains')->url('auth/reset-password?token=' . $token, (int) $user['client_id'] ?: null);
        try {
            (new EmailQueue())->send(
                $user['email'],
                'auth.reset_password',
                [
                    'user_name' => $user['name'] ?? $user['email'],
                    'reset_link' => $link,
                    'minutes' => 60,
                ],
                isset($user['client_id']) ? (int) $user['client_id'] : null,
            );
        } catch (\Throwable $e) {
            log_message('error', $e->getMessage());
        }

        return $this->response->setJSON([
            'message' => lang('Validation.resetLinkSent'),
        ]);
    }

    public function verifyCode()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();
        $code =
            ($data['d1'] ?? '') .
            ($data['d2'] ?? '') .
            ($data['d3'] ?? '') .
            ($data['d4'] ?? '') .
            ($data['d5'] ?? '') .
            ($data['d6'] ?? '');
        if (strlen($code) !== 6) {
            return $this->response->setStatusCode(422)->setJSON(['error' => lang('auth.incomplete_code')]);
        }
        $session2fa = session()->get('2fa');
        if (!$session2fa) {
            return $this->response->setStatusCode(401)->setJSON(['error' => lang('auth.expired_code')]);
        }
        if ($session2fa['expires'] < time()) {
            return $this->response->setStatusCode(401)->setJSON(['error' => lang('auth.expired_code')]);
        }
        // The limit belongs to the account: asking for a new code does not give new attempts.
        $user = $this->users->where('deleted_at', null)->find($session2fa['user_id']);
        if (!$user || ($user['blocked_until'] && strtotime($user['blocked_until']) > time())) {
            session()->remove('2fa');

            return $this->response->setStatusCode(401)->setJSON(['error' => lang('auth.too_many_attempts')]);
        }
        if (!hash_equals((string) $session2fa['code'], $code)) {
            if ($this->registerFailure($user)) {
                session()->remove('2fa');

                return $this->response->setStatusCode(401)->setJSON(['error' => lang('auth.too_many_attempts')]);
            }

            return $this->response->setStatusCode(401)->setJSON(['error' => lang('auth.invalid_code')]);
        }
        if ($accessError = $this->users->accessError($user)) {
            session()->remove('2fa');

            return $this->response->setStatusCode(403)->setJSON(['error' => lang('auth.' . $accessError)]);
        }
        session()->remove('2fa');

        return $this->completeLogin($user);
    }

    public function logout()
    {
        // Support goes back to the platform, whose session stays open.
        $companyId = (new SupportAccess())->end();
        if ($companyId !== null) {
            return redirect()->to(site_url('admin/companies/' . $companyId))->with('success', lang('Support.ended'));
        }
        if ($token = session('auth.token')) {
            $this->usersTokens->closeSession($token);
        }
        session()->destroy();

        return redirect()->to('/auth/login');
    }

    public function resetPassword()
    {
        $token = $this->request->getGet('token');
        if (!$token) {
            return redirect()->to('/auth/login');
        }

        return view('auth/reset-password', [
            'token' => $token,
        ]);
    }

    public function updatePassword()
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost();
        $rules = [
            'token' => 'required',
            'password' => 'required',
            'password_confirm' => 'required',
        ];
        if (!$this->validateData($data, $rules)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->validator->getErrors()]);
        }
        if (!PasswordPolicy::accepts($data['password'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => ['password' => lang('auth.password_rule')],
            ]);
        }
        if ($data['password'] !== $data['password_confirm']) {
            return $this->response->setStatusCode(422)->setJSON([
                'error' => lang('Validation.passwordsNotMatch'),
            ]);
        }
        $tokenHash = hash('sha256', $data['token']);
        $record = $this->usersTokens
            ->where('token', $tokenHash)
            ->where('type', 'password_reset')
            ->where('revoked', 0)
            ->where('expires_at >=', date('Y-m-d H:i:s'))
            ->first();
        if (!$record) {
            return $this->response->setStatusCode(401)->setJSON(['error' => lang('Validation.invalidToken')]);
        }
        (new PasswordChange())->save($this->users->find($record['user_id']), $data['password']);

        return $this->response->setJSON([
            'redirect' => '/auth/login',
        ]);
    }

    /** In the address of a company, the accounts of the others do not exist. */
    private function findAccount(string $email): ?array
    {
        $companyId = service('domains')->currentId();
        $user = $this->users->where('email', $email)->where('deleted_at', null)->first();

        return $user && ($companyId === null || (int) $user['client_id'] === $companyId) ? $user : null;
    }

    /** Opens the session of an account that already passed every check. */
    private function completeLogin(array $user): ResponseInterface
    {
        $this->users->update($user['id'], [
            'login_attempts' => 0,
            'blocked_until' => null,
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $this->ip,
        ]);
        $token = bin2hex(random_bytes(32));
        $this->usersTokens->insert([
            'user_id' => $user['id'],
            'token' => hash('sha256', $token),
            'type' => 'auth',
            'name' => 'login',
            'ip_address' => $this->ip,
            'user_agent' => $this->ua,
            'expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')),
        ]);
        // A new session id, so one known before signing in is worth nothing afterwards.
        session()->regenerate(true);
        session()->remove('support');
        session()->set([
            'auth' => [
                'user' => [
                    'id' => $user['id'],
                    'uuid' => $user['uuid'] ?? null,
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'client_id' => $user['client_id'],
                ],
                'token' => $token,
                'ip_address' => $this->ip,
                'user_agent' => $this->ua,
                'logged_in' => true,
            ],
        ]);

        $accessError = $this->refreshAccessSession((int) $user['id']);

        if ($accessError !== null) {
            return $accessError;
        }
        service('audit')->record(
            'login',
            'users',
            (int) $user['id'],
            [],
            $user['name'],
            (int) $user['client_id'] ?: null,
        );

        return $this->response->setJSON([
            'token' => $token,
            'redirect' => '/dashboard',
        ]);
    }

    /** The owners see in the bell that somebody may be guessing a password. */
    private function warnOwners(array $user): void
    {
        $clientId = (int) $user['client_id'];
        try {
            $owners = array_column(model(\App\Models\Clients\ClientsModel::class)->owners($clientId), 'id');
            service('tenantContext')->run(
                $clientId,
                static fn () => service('notifications')->notify(
                    array_map('intval', $owners),
                    'Notifications.user_blocked',
                    [$user['name'] ?: $user['email']],
                    'settings/users/' . $user['id'] . '/edit',
                    'bi-shield-exclamation',
                ),
            );
        } catch (\Throwable $e) {
            log_message('error', $e->getMessage());
        }
    }

    /** Counts a wrong password or code. True when the account became blocked. */
    private function registerFailure(array $user): bool
    {
        // Counted by the database, so simultaneous attempts are all added.
        $this->users->builder()->where('id', $user['id'])->set('login_attempts', 'login_attempts + 1', false)->update();
        $attempts = (int) $this->users->find($user['id'])['login_attempts'];
        $update = [];
        if ($attempts >= 5) {
            $blockedUntil = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            $update['blocked_until'] = $blockedUntil;
            $update['login_attempts'] = 0;
            service('audit')->record(
                'login_blocked',
                'users',
                (int) $user['id'],
                [],
                $user['name'],
                (int) $user['client_id'] ?: null,
            );
            try {
                (new EmailQueue())->send(
                    $user['email'],
                    'auth.user_blocked',
                    [
                        'user_name' => $user['name'] ?? $user['email'],
                        'attempts' => $attempts,
                        'blocked_until' => $blockedUntil,
                    ],
                    isset($user['client_id']) ? (int) $user['client_id'] : null,
                );
            } catch (\Throwable $e) {
                log_message('error', $e->getMessage());
            }
        }
        if ($update !== []) {
            $this->users->update($user['id'], $update);
        }
        if (isset($update['blocked_until']) && (int) $user['client_id'] > 0) {
            $this->warnOwners($user);
        }

        return isset($update['blocked_until']);
    }

    private function refreshAccessSession(int $userId): ?ResponseInterface
    {
        try {
            service('roles')->refreshSession($userId);

            return null;
        } catch (\Throwable $exception) {
            log_message('error', 'Falha ao carregar roles/permissões no login: {message}', [
                'message' => $exception->getMessage(),
            ]);

            session()->remove('auth');
            session()->remove('permissions');

            return $this->response->setStatusCode(500)->setJSON(['error' => lang('auth.login_error')]);
        }
    }
}
