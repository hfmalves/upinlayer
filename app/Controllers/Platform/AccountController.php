<?php

namespace App\Controllers\Platform;

use App\Models\Platform\PlatformAdminsModel;
use App\Services\PasswordPolicy;
use App\Services\Platform\AdminAccounts;

/** The signed-in administrator changes their own name and password. */
class AccountController extends PlatformController
{
    public function index()
    {
        return view('platform/account', ['title' => lang('Account.profile'), 'admin' => $this->admin()]);
    }

    public function save()
    {
        $admin = $this->admin();
        $name = $this->request->getPost('name');
        $input = ['name' => is_string($name) ? trim($name) : ''];
        if (!$this->validateData($input, ['name' => 'required|max_length[150]'])) {
            $errors = $this->fieldErrors(['name' => 'Account.name']);

            return $this->refuse('admin/account', implode(' ', $errors), $input, $errors);
        }
        if (!model(PlatformAdminsModel::class)->update((int) $admin['id'], $input)) {
            return $this->refuse('admin/account', lang('Account.save_error'), $input);
        }
        $changes = service('audit')->diff($admin, $input);
        if ($changes) {
            service('audit')->record('update', 'platform_admins', (int) $admin['id'], $changes, $input['name']);
        }

        return $this->done('admin/account', lang('Account.profile_saved'));
    }

    public function savePassword()
    {
        $admin = $this->admin();
        $accounts = new AdminAccounts();
        $current = $this->request->getPost('current_password');
        $password = $this->request->getPost('password');
        $errors = [];
        if (!is_string($current) || $current === '') {
            $errors['current_password'] = lang('Common.check_field', [lang('Account.current_password')]);
        }
        if (!PasswordPolicy::accepts($password)) {
            $errors['password'] = lang('auth.password_rule');
        } elseif ($password === $current) {
            $errors['password'] = lang('Account.same_password');
        } elseif ($password !== $this->request->getPost('password_confirm')) {
            $errors['password_confirm'] = lang('Validation.passwordsNotMatch');
        }
        // Only a complete form counts as an attempt.
        if ($errors === []) {
            $errors = $accounts->passwordErrors($admin, $current);
        }
        if ($errors !== []) {
            return $this->refuse(
                'admin/account',
                implode(' ', $errors),
                [],
                array_filter($errors, 'is_string', ARRAY_FILTER_USE_KEY),
            );
        }
        $accounts->changePassword($admin, $password);
        // The other sessions end because their key is the old one.
        $admins = model(PlatformAdminsModel::class);
        session()->regenerate(true);
        session()->set(
            'platform_admin',
            ['key' => $admins->sessionKey($admins->find($admin['id']))] + session('platform_admin'),
        );

        return $this->done('admin/account', lang('Account.password_saved'));
    }

    private function admin(): array
    {
        return model(PlatformAdminsModel::class)->find((int) session('platform_admin.id'));
    }
}
