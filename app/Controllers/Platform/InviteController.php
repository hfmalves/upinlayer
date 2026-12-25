<?php

namespace App\Controllers\Platform;

use App\Controllers\BaseController;
use App\Services\PasswordPolicy;
use App\Services\Platform\AdminAccounts;

/** Page of the link that a new administrator receives, to choose the first password. */
class InviteController extends BaseController
{
    public function index()
    {
        $token = $this->request->getGet('token');
        if (!is_string($token) || $token === '') {
            return redirect()->to(site_url('admin/login'));
        }
        // The address has the token, so it cannot be told to other sites.
        $this->response->setHeader('Referrer-Policy', 'no-referrer');

        return view('auth/reset-password', [
            'token' => $token,
            'action' => site_url('admin/invite'),
            'loginUrl' => site_url('admin/login'),
        ]);
    }

    public function save()
    {
        $this->response->setHeader('X-CSRF-TOKEN', csrf_hash());
        $data = $this->request->is('json') ? $this->request->getJSON(true) : $this->request->getPost();
        $password = $data['password'] ?? null;
        $errors = [];
        if (!PasswordPolicy::accepts($password)) {
            $errors['password'] = lang('auth.password_rule');
        } elseif ($password !== ($data['password_confirm'] ?? null)) {
            $errors['password_confirm'] = lang('Validation.passwordsNotMatch');
        }
        if ($errors !== []) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $errors]);
        }
        $token = $data['token'] ?? null;
        if (!is_string($token) || !(new AdminAccounts())->acceptInvite($token, $password)) {
            return $this->response->setStatusCode(401)->setJSON(['error' => lang('Validation.invalidToken')]);
        }

        return $this->response->setJSON(['redirect' => site_url('admin/login')]);
    }
}
