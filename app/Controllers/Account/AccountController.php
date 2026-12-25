<?php

namespace App\Controllers\Account;

use App\Controllers\BaseController;
use App\Controllers\Concerns\AnswersForms;
use App\Models\Users\UsersModel;
use App\Services\PasswordChange;
use App\Services\PasswordPolicy;

/** The signed-in user changes their own details. No permission is needed and no other account is reachable. */
class AccountController extends BaseController
{
    use AnswersForms;

    /** Wrong attempts at the current password, so that an open session is not enough to discover it. */
    private const ATTEMPTS = 5;
    private const ATTEMPTS_SECONDS = 900;
    private const CODE_ATTEMPTS = 5;
    private const CODE_MINUTES = 5;

    public function profile()
    {
        return view('account/profile', ['title' => lang('Account.profile'), 'user' => $this->user()]);
    }

    public function saveProfile()
    {
        $user = $this->user();
        $input = ['name' => $this->text('name'), 'phone' => $this->text('phone')];
        $rules = [
            'name' => ['label' => lang('Account.name'), 'rules' => 'required|max_length[150]'],
            'phone' => ['label' => lang('Account.phone'), 'rules' => 'permit_empty|max_length[50]'],
        ];
        if (!$this->validateData($input, $rules)) {
            $errors = $this->validator->getErrors();

            return $this->refuse('account', implode(' ', $errors), $input, $errors);
        }
        $input['phone'] = $input['phone'] ?: null;
        if (!model(UsersModel::class)->update($user['id'], $input)) {
            return $this->refuse('account', lang('Account.save_error'), $input);
        }
        $changes = service('audit')->diff($user, $input);
        if ($changes) {
            service('audit')->record(
                'update',
                'users',
                (int) $user['id'],
                $changes,
                $input['name'],
                (int) $user['client_id'],
            );
        }

        return $this->done('account', lang('Account.profile_saved'));
    }

    public function savePassword()
    {
        $user = $this->user();
        $current = $this->request->getPost('current_password');
        $password = $this->request->getPost('password');
        $errors = $this->passwordErrors($current, $password, $this->request->getPost('password_confirm'));
        // Only a complete form counts as an attempt.
        $refused = $errors === []
            ? $this->refusePassword($user, $current)
            : $this->refuse('account', implode(' ', $errors), [], $errors);
        if ($refused !== null) {
            return $refused;
        }
        (new PasswordChange())->save($user, $password, session('auth.token'));
        session()->regenerate(true);

        return $this->done('account', lang('Account.password_saved'));
    }

    /** First step: a code by email, because without it the user could not sign in again. */
    public function sendTwoFactorCode()
    {
        $user = $this->user();
        if ($user['two_factor_enabled']) {
            return $this->done('account', lang('Account.two_factor_enabled'));
        }
        $refused = $this->refusePassword($user, $this->request->getPost('current_password'));
        if ($refused !== null) {
            return $refused;
        }
        $code = (string) random_int(100000, 999999);
        try {
            // Sent at once: the user is waiting for it.
            $sent = service('emailTemplate')->send(
                $user['email'],
                'auth.2fa_code',
                ['user_name' => esc($user['name']), 'code' => $code, 'minutes' => self::CODE_MINUTES],
                (int) $user['client_id'],
            );
        } catch (\Throwable $error) {
            log_message('error', 'Two-step code email failed: {message}', ['message' => $error->getMessage()]);
            $sent = false;
        }
        if (!$sent) {
            return $this->refuse('account', lang('auth.code_not_sent'));
        }
        session()->set('two_factor_setup', [
            'user_id' => (int) $user['id'],
            'email' => $user['email'],
            'code' => $code,
            'expires' => time() + self::CODE_MINUTES * 60,
            'attempts' => 0,
        ]);

        return $this->done('account#code', lang('Account.code_sent', [$user['email']]));
    }

    public function enableTwoFactor()
    {
        $user = $this->user();
        $setup = session('two_factor_setup');
        $valid =
            $setup &&
            $setup['user_id'] === (int) $user['id'] &&
            $setup['email'] === $user['email'] &&
            $setup['expires'] >= time() &&
            $setup['attempts'] < self::CODE_ATTEMPTS;
        if (!$valid) {
            session()->remove('two_factor_setup');

            return $this->refuse('account', lang('Account.code_expired'));
        }
        $code = $this->text('code');
        if (!preg_match('/\A\d{6}\z/', $code)) {
            $message = lang('auth.incomplete_code');

            return $this->refuse('account', $message, [], ['code' => $message]);
        }
        if (!hash_equals($setup['code'], $code)) {
            session()->set('two_factor_setup', ['attempts' => $setup['attempts'] + 1] + $setup);
            $message = lang('auth.invalid_code');

            return $this->refuse('account', $message, [], ['code' => $message]);
        }
        session()->remove('two_factor_setup');

        return $this->saveTwoFactor($user, true);
    }

    public function disableTwoFactor()
    {
        $user = $this->user();

        return $this->refusePassword($user, $this->request->getPost('current_password')) ??
            $this->saveTwoFactor($user, false);
    }

    private function saveTwoFactor(array $user, bool $enabled)
    {
        if (!model(UsersModel::class)->update($user['id'], ['two_factor_enabled' => (int) $enabled])) {
            return $this->refuse('account', lang('Account.save_error'));
        }
        service('audit')->record(
            $enabled ? 'two_factor_on' : 'two_factor_off',
            'users',
            (int) $user['id'],
            [],
            $user['name'],
            (int) $user['client_id'],
        );

        return $this->done('account', lang($enabled ? 'Account.two_factor_enabled' : 'Account.two_factor_disabled'));
    }

    /** Answer to a wrong current password, or null when it is right. */
    private function refusePassword(array $user, mixed $current)
    {
        if (!is_string($current) || $current === '') {
            $message = lang('Validation.required', ['field' => lang('Account.current_password')]);

            return $this->refuse('account', $message, [], ['current_password' => $message]);
        }
        if (!service('throttler')->check('own-password-' . $user['id'], self::ATTEMPTS, self::ATTEMPTS_SECONDS)) {
            return $this->refuse('account', lang('Validation.tooManyRequests'));
        }
        if (!password_verify($current, $user['password'])) {
            $message = lang('Account.wrong_password');

            return $this->refuse('account', $message, [], ['current_password' => $message]);
        }

        return null;
    }

    /** @return array<string, string> Message by field. */
    private function passwordErrors(mixed $current, mixed $password, mixed $repeated): array
    {
        $errors = [];
        if (!is_string($current) || $current === '') {
            $errors['current_password'] = lang('Validation.required', ['field' => lang('Account.current_password')]);
        }
        if (!PasswordPolicy::accepts($password)) {
            $errors['password'] = lang('auth.password_rule');
        } elseif ($password === $current) {
            $errors['password'] = lang('Account.same_password');
        } elseif ($password !== $repeated) {
            $errors['password_confirm'] = lang('Validation.passwordsNotMatch');
        }

        return $errors;
    }

    private function user(): array
    {
        return model(UsersModel::class)
            ->where('client_id', (int) session('auth.user.client_id'))
            ->where('deleted_at', null)
            ->find((int) session('auth.user.id'));
    }

    private function text(string $field): string
    {
        $value = $this->request->getPost($field);

        return is_string($value) ? trim($value) : '';
    }
}
