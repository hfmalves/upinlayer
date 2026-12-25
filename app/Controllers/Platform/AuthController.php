<?php

namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Models\Platform\PlatformAdminsModel;
use App\Services\Platform\SupportAccess;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/** Sign-in of the platform administrators: password first, then always a code sent by email. */
class AuthController extends BaseController
{
    private const MAX_ATTEMPTS = 5;
    private const CODE_MINUTES = 5;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        // The token changes on every request, so the form can be sent again without reloading.
        $this->response->setHeader('X-CSRF-TOKEN', csrf_hash());
    }

    public function login()
    {
        if (session('platform_admin.id')) {
            return redirect()->to(site_url('admin'));
        }

        return view('platform/login', ['title' => lang('Platform.login_title')]);
    }

    public function authenticate()
    {
        $email = strtolower($this->sent('email'));
        $password = $this->sent('password', false);
        $rules = ['email' => 'required|valid_email', 'password' => 'required'];
        if (!$this->validateData(['email' => $email, 'password' => $password], $rules)) {
            $errors = $this->fieldErrors(['email' => 'auth.email', 'password' => 'auth.password']);

            return $this->fail('admin/login', implode(' ', $errors), $errors, $email);
        }
        $admin = model(PlatformAdminsModel::class)->where('email', $email)->first();
        $canSignIn = $admin && $this->canSignIn($admin);
        if (!$canSignIn || !password_verify($password, $admin['password'])) {
            if ($canSignIn) {
                $this->registerFailure($admin);
            }

            // Same answer in every case, so it does not reveal which accounts exist.
            return $this->backToLogin(lang('Platform.invalid_login'), $email);
        }
        if (!$this->sendCode($admin)) {
            return $this->backToLogin(lang('auth.code_not_sent'), $email);
        }

        return $this->go('admin/code');
    }

    public function code()
    {
        $pending = session('platform_2fa');
        if (!$pending) {
            return redirect()->to(site_url('admin/login'));
        }

        return view('platform/code', ['title' => lang('Platform.login_title'), 'email' => $pending['email']]);
    }

    public function verifyCode()
    {
        $pending = session('platform_2fa');
        if (!$pending || $pending['expires'] < time()) {
            return $this->backToLogin(lang('auth.expired_code'));
        }
        $admins = model(PlatformAdminsModel::class);
        $admin = $admins->find($pending['id']);
        if (!$admin || !$this->canSignIn($admin) || !hash_equals($admins->sessionKey($admin), $pending['key'])) {
            return $this->backToLogin(lang('Platform.invalid_login'));
        }
        $code = $this->sent('code');
        if ($code === '') {
            $message = lang('auth.incomplete_code');

            return $this->fail('admin/code', $message, ['code' => $message]);
        }
        if (!hash_equals($pending['code'], $code)) {
            if ($this->registerFailure($admin)) {
                return $this->backToLogin(lang('auth.too_many_attempts'));
            }

            return $this->fail('admin/code', lang('auth.invalid_code'));
        }

        return $this->completeLogin($admin);
    }

    public function logout()
    {
        (new SupportAccess())->end();
        session()->remove('platform_admin');

        return redirect()->to(site_url('admin/login'));
    }

    private function canSignIn(array $admin): bool
    {
        return $admin['status'] && (!$admin['blocked_until'] || strtotime($admin['blocked_until']) <= time());
    }

    /** Value sent by the form, in JSON when the page has JavaScript. */
    private function sent(string $field, bool $trim = true): string
    {
        $value = $this->request->is('json') ? $this->request->getJsonVar($field) : $this->request->getPost($field);
        $value = is_string($value) ? $value : '';

        return $trim ? trim($value) : $value;
    }

    private function go(string $path): ResponseInterface
    {
        $url = site_url($path);

        return $this->request->isAJAX() ? $this->response->setJSON(['redirect' => $url]) : redirect()->to($url);
    }

    /** @param array<string, string> $errors Message by field, shown under each one. */
    private function fail(string $path, string $error, array $errors = [], string $email = ''): ResponseInterface
    {
        if ($this->request->isAJAX()) {
            $answer = $errors === [] ? ['error' => $error] : ['errors' => $errors];

            return $this->response->setStatusCode(422)->setJSON($answer);
        }

        return redirect()
            ->to(site_url($path))
            ->with('error', $error)
            ->with('email', $email);
    }

    private function backToLogin(string $error, string $email = ''): ResponseInterface
    {
        session()->remove('platform_2fa');

        return $this->fail('admin/login', $error, [], $email);
    }

    private function sendCode(array $admin): bool
    {
        $code = (string) random_int(100000, 999999);
        try {
            $sent = service('emailTemplate')->send($admin['email'], 'auth.2fa_code', [
                'user_name' => esc($admin['name']),
                'code' => $code,
                'minutes' => self::CODE_MINUTES,
            ]);
        } catch (\Throwable $error) {
            log_message('error', 'Platform code email failed: {message}', ['message' => $error->getMessage()]);
            $sent = false;
        }
        if (!$sent) {
            return false;
        }
        session()->set('platform_2fa', [
            'id' => (int) $admin['id'],
            'email' => $admin['email'],
            'code' => $code,
            'key' => model(PlatformAdminsModel::class)->sessionKey($admin),
            'expires' => time() + self::CODE_MINUTES * 60,
        ]);

        return true;
    }

    private function completeLogin(array $admin): ResponseInterface
    {
        $admins = model(PlatformAdminsModel::class);
        $admins->update((int) $admin['id'], [
            'login_attempts' => 0,
            'blocked_until' => null,
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $this->request->getIPAddress(),
        ]);
        session()->remove('platform_2fa');
        session()->regenerate(true);
        session()->set('platform_admin', [
            'id' => (int) $admin['id'],
            'name' => $admin['name'],
            'email' => $admin['email'],
            'key' => $admins->sessionKey($admin),
        ]);
        service('audit')->actAs('platform', (int) $admin['id'], $admin['name']);
        service('audit')->record('login', 'platform_admins', (int) $admin['id'], [], $admin['name']);

        return $this->go('admin');
    }

    /** Counts a wrong password or code. True when the account became blocked. */
    private function registerFailure(array $admin): bool
    {
        $id = (int) $admin['id'];
        $admins = model(PlatformAdminsModel::class);
        // Counted by the database, so simultaneous attempts are all added.
        $admins->builder()->where('id', $id)->set('login_attempts', 'login_attempts + 1', false)->update();
        if ((int) $admins->find($id)['login_attempts'] < self::MAX_ATTEMPTS) {
            return false;
        }
        $admins->update($id, [
            'login_attempts' => 0,
            'blocked_until' => date('Y-m-d H:i:s', strtotime('+15 minutes')),
        ]);
        service('audit')->record('login_blocked', 'platform_admins', $id, [], $admin['name']);

        return true;
    }
}
