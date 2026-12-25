<?php

namespace App\Controllers\Platform;

use App\Models\Platform\PlatformAdminsModel;
use App\Services\Platform\AdminAccounts;
use CodeIgniter\Exceptions\PageNotFoundException;

/** The people who manage the platform. Each change asks for the password of who makes it. */
class AdminsController extends PlatformController
{
    public function index()
    {
        return view('platform/admins', [
            'title' => lang('Admins.title'),
            'admins' => model(PlatformAdminsModel::class)->orderBy('name')->orderBy('id')->findAll(),
            'ownId' => (int) session('platform_admin.id'),
        ]);
    }

    public function store()
    {
        $input = [];
        foreach (['name', 'email'] as $field) {
            $value = $this->request->getPost($field);
            $input[$field] = is_string($value) ? trim($value) : '';
        }
        $input['email'] = strtolower($input['email']);
        $rules = ['name' => 'required|max_length[150]', 'email' => 'required|valid_email|max_length[150]'];
        $errors = $this->validateData($input, $rules)
            ? []
            : $this->fieldErrors(['name' => 'Platform.name', 'email' => 'Platform.email']);
        $admins = model(PlatformAdminsModel::class);
        if (!isset($errors['email']) && $admins->where('email', $input['email'])->countAllResults() > 0) {
            $errors['email'] = lang('Platform.email_used');
        }
        if ($errors === []) {
            $errors = $this->passwordErrors();
        }
        if ($errors !== []) {
            return $this->refuseFields($errors, $input);
        }
        $accounts = new AdminAccounts();
        $id = $accounts->create($input['name'], $input['email']);
        if (!$id) {
            return $this->refuse('admin/admins', lang('Platform.save_error'), $input);
        }
        $sent = $accounts->invite($admins->find($id));

        return $this->done('admin/admins', lang($sent ? 'Admins.created' : 'Admins.created_no_invite'), !$sent);
    }

    public function status(int $id)
    {
        $admin = $this->find($id);
        // There is always one active administrator: whoever is making the change.
        if ($id === (int) session('platform_admin.id')) {
            return $this->refuse('admin/admins', lang('Admins.own_account'));
        }
        $errors = $this->passwordErrors();
        if ($errors !== []) {
            return $this->refuseFields($errors);
        }
        $active = $this->request->getPost('status') === '1';
        if (!(new AdminAccounts())->setActive($admin, $active)) {
            return $this->refuse('admin/admins', lang('Platform.save_error'));
        }

        return $this->done('admin/admins', lang($active ? 'Admins.activated' : 'Admins.deactivated'));
    }

    public function invite(int $id)
    {
        $admin = $this->find($id);
        if (!$admin['status'] || $admin['last_login_at']) {
            return $this->refuse('admin/admins', lang('Admins.no_invite'));
        }
        if (!service('throttler')->check('admin-invite-' . $id, 5, HOUR)) {
            return $this->refuse('admin/admins', lang('Validation.tooManyRequests'));
        }

        return (new AdminAccounts())->invite($admin)
            ? $this->done('admin/admins', lang('Admins.invited'))
            : $this->refuse('admin/admins', lang('Admins.invite_error'));
    }

    private function find(int $id): array
    {
        return model(PlatformAdminsModel::class)->find($id) ?? throw PageNotFoundException::forPageNotFound();
    }

    private function passwordErrors(): array
    {
        $own = model(PlatformAdminsModel::class)->find((int) session('platform_admin.id'));

        return (new AdminAccounts())->passwordErrors($own, $this->request->getPost('current_password'));
    }

    private function refuseFields(array $errors, array $input = [])
    {
        $fields = array_filter($errors, 'is_string', ARRAY_FILTER_USE_KEY);

        return $this->refuse('admin/admins', implode(' ', $errors), $input, $fields);
    }
}
