<?php

namespace App\Controllers\Settings\Users;

use App\Models\Users\UsersModel;
use App\Services\Jobs\EmailQueue;
use App\Controllers\BaseController;
use App\Models\Settings\Users\UserManagementModel;
use App\Services\Access\AccessGuard;
use App\Services\PasswordPolicy;
use CodeIgniter\Exceptions\PageNotFoundException;

class UsersController extends BaseController
{
    private function repository(): UserManagementModel
    {
        return model(UserManagementModel::class);
    }

    private function reply(array $data, int $status = 200)
    {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'private, no-store')
            ->setJSON($data + ['csrfToken' => csrf_hash()]);
    }

    /** @param array<string, string> $errors Message by field. */
    private function invalid(array $errors)
    {
        return $this->reply(['success' => false, 'message' => implode(' ', $errors), 'errors' => $errors], 422);
    }

    private function guard(): AccessGuard
    {
        return new AccessGuard((int) current_tenant_id(), (int) auth_user()['id']);
    }

    private function config(string $mode, int $id = 0): array
    {
        return [
            'mode' => $mode,
            'id' => $id,
            'baseUrl' => site_url('settings/users'),
            'labels' => lang('Admin/UserAdmin.ui'),
            'locale' => $this->request->getLocale() === 'ch' ? 'zh-CN' : $this->request->getLocale(),
            'csrfHeader' => csrf_header(),
            'csrfToken' => csrf_hash(),
            'canEdit' => auth_can('settings.users.update'),
            'canCreate' => auth_can('settings.users.create'),
        ];
    }

    public function index()
    {
        $oldId = (int) $this->request->getGet('user_id');
        if ($oldId > 0) {
            return redirect()->to(site_url('settings/users/' . $oldId . '/edit'));
        }
        $config = $this->config('index');

        return view('settings/users/index', [
            'config' => json_encode(
                $config,
                JSON_UNESCAPED_UNICODE |
                    JSON_HEX_TAG |
                    JSON_HEX_AMP |
                    JSON_HEX_APOS |
                    JSON_HEX_QUOT |
                    JSON_THROW_ON_ERROR,
            ),
            'labels' => $config['labels'],
            'inlineSettingsBack' => true,
            'title' => $config['labels']['users_title'],
        ]);
    }

    // Creating starts in a dialog on the list page and continues in the edit page.
    public function create()
    {
        return redirect()->to(site_url('settings/users') . '#new');
    }

    public function edit(int $id)
    {
        $detail = $this->detailData($id);
        if (!$detail) {
            throw PageNotFoundException::forPageNotFound();
        }
        $config = $this->config('edit', $id) + [
            'matrix' => $detail['matrix'],
            'user' => $detail['user'],
            'stats' => $detail['stats'],
        ];

        return view(
            'settings/users/edit',
            $detail + [
                'config' => json_encode(
                    $config,
                    JSON_UNESCAPED_UNICODE |
                        JSON_HEX_TAG |
                        JSON_HEX_AMP |
                        JSON_HEX_APOS |
                        JSON_HEX_QUOT |
                        JSON_THROW_ON_ERROR,
                ),
                'labels' => $config['labels'],
                'inlineSettingsBack' => true,
                'title' => $detail['user']['name'],
            ],
        );
    }

    public function data()
    {
        return $this->reply($this->repository()->listingForClient((int) current_tenant_id()));
    }

    public function detail(int $id)
    {
        $detail = $this->detailData($id);

        return $detail
            ? $this->reply(['success' => true] + $detail)
            : $this->reply(['success' => false, 'message' => lang('Admin/UserAdmin.ui.not_found')], 404);
    }

    private function detailData(int $id): ?array
    {
        $detail = $this->repository()->detailForClient((int) current_tenant_id(), $id);
        if (!$detail) {
            return null;
        }
        $effective = service('roles')->permissions($id, true);
        $role = service('roles')->role($id);
        $matrix = [];
        $allowed = 0;
        foreach (\App\Services\Access\PermissionCatalog::ordered($detail['permissions']) as $permission) {
            $key = $permission['module'] . '.' . $permission['area'];
            if (!isset($matrix[$key])) {
                $names = \App\Services\Access\PermissionCatalog::labels($permission);
                $matrix[$key] = [
                    'key' => $key,
                    'module' => $names['module'],
                    'name' => $names['area'],
                    'actions' => [],
                ];
            }
            $permissionId = (int) $permission['id'];
            $value = array_key_exists($permissionId, $detail['overrides'])
                ? (string) $detail['overrides'][$permissionId]
                : 'inherit';
            $permission['override'] = $value;
            $permission['effective'] = (bool) ($effective[$permission['permission_key']] ?? false);
            $matrix[$key]['actions'][$permission['action']] = $permission;
            $allowed += (int) $permission['effective'];
        }
        unset($detail['permissions']);
        $guard = $this->guard();
        $detail['access'] = [
            'profile' => $guard->allows('manageUser', $id),
            'group' => $guard->allows('changeAccessOf', $id),
            'permissions' => $guard->allows('changeAccessOf', $id) && !$guard->isOwner($id),
            'note' => match (true) {
                $id === (int) auth_user()['id'] => 'self_access',
                !$guard->allows('manageUser', $id) => $guard->isOwner($id) ? 'owner_only' : 'insufficient_access',
                $guard->isOwner($id) => 'owner_locked',
                default => null,
            },
        ];
        foreach ($detail['groups'] as &$group) {
            $group['assignable'] = $guard->allows('assignGroup', $id, (int) $group['id']);
        }
        unset($group);
        $detail['matrix'] = array_values($matrix);
        $detail['role'] = $role ? ['name' => $role['name'], 'slug' => $role['slug']] : null;
        $detail['stats'] = [
            'allowed' => $allowed,
            'overrides' => count($detail['overrides']),
            'login_attempts' => (int) $detail['user']['login_attempts'],
            'last_login_at' => $detail['user']['last_login_at'],
        ];

        return $detail;
    }

    public function store()
    {
        return $this->saveProfile(0);
    }

    public function update(int $id)
    {
        return $this->saveProfile($id);
    }

    private function saveProfile(int $id)
    {
        $input = $this->request->getJSON(true) ?? [];
        // A new user only needs a name and an email; the rest is filled in on the edit page.
        if (!$id) {
            $input = ['name' => $input['name'] ?? null, 'email' => $input['email'] ?? null, 'status' => 1];
        }
        $rules = [
            'name' => 'required|max_length[150]',
            'email' => 'required|valid_email|max_length[150]',
            'phone' => 'permit_empty|max_length[50]',
            'status' => 'required|in_list[0,1]',
            'group_id' => 'permit_empty|is_natural_no_zero',
        ];
        if (!$this->validateData($input, $rules)) {
            return $this->invalid($this->fieldErrors([
                'name' => 'Admin/UserAdmin.ui.name',
                'email' => 'Admin/UserAdmin.ui.email',
                'phone' => 'Admin/UserAdmin.ui.phone',
                'status' => 'Admin/UserAdmin.ui.status',
                'group_id' => 'Admin/UserAdmin.ui.group',
            ]));
        }
        if (!$this->repository()->emailAvailable(trim($input['email']), $id)) {
            return $this->invalid(['email' => lang('Admin/UserAdmin.ui.email_used')]);
        }

        $old = $id ? model(UsersModel::class)->where('client_id', current_tenant_id())->find($id) : null;

        return $this->persist(function () use ($id, $input, $old) {
            if ($id) {
                $this->guard()->manageUser($id);
                if (!empty($input['group_id'])) {
                    $this->guard()->assignGroup($id, (int) $input['group_id']);
                }
            }
            $savedId = $this->repository()->saveProfile(
                (int) current_tenant_id(),
                $id,
                $input,
                (int) auth_user()['id'],
            );
            $this->tellOldEmail($old, trim($input['email']));

            return ['id' => $savedId, 'redirect' => !$id ? site_url('settings/users/' . $savedId . '/edit') : null];
        });
    }

    /** The old address is told, in case the change was not made by its owner. */
    private function tellOldEmail(?array $old, string $email): void
    {
        if (!$old || mb_strtolower($old['email']) === mb_strtolower($email)) {
            return;
        }
        try {
            (new EmailQueue())->send(
                $old['email'],
                'auth.email_changed',
                ['user_name' => esc($old['name']), 'new_email' => esc($email)],
                (int) $old['client_id'],
            );
        } catch (\Throwable $error) {
            log_message('error', 'Email change notice failed: {message}', ['message' => $error->getMessage()]);
        }
    }

    public function invite(int $id)
    {
        $error = (new \App\Services\UserInvitationService())->send((int) current_tenant_id(), $id);

        return $this->reply(
            ['success' => $error === null, 'message' => lang('Admin/UserAdmin.ui.' . ($error ?? 'invite_sent'))],
            ['invite_limit' => 429, 'invite_error' => 500][$error] ?? ($error ? 422 : 200),
        );
    }

    public function setPassword(int $id)
    {
        $password = ($this->request->getJSON(true) ?? [])['password'] ?? null;
        if (!PasswordPolicy::accepts($password)) {
            return $this->invalid(['password' => lang('Admin/UserAdmin.ui.password_help')]);
        }

        return $this->persist(function () use ($id, $password) {
            $this->guard()->manageUser($id);
            $this->repository()->setInitialPassword((int) current_tenant_id(), $id, $password);

            return [];
        });
    }

    public function updateGroup(int $id = 0)
    {
        $input = $this->request->getJSON(true) ?? $this->request->getPost();
        $id = $id ?: (int) ($input['user_id'] ?? 0);

        return $this->persist(function () use ($id, $input) {
            $this->guard()->assignGroup($id, (int) ($input['group_id'] ?? 0));
            $this->repository()->assignGroup((int) current_tenant_id(), $id, (int) ($input['group_id'] ?? 0));

            return [];
        });
    }

    public function saveOverrides(int $id = 0)
    {
        $input = $this->request->getJSON(true) ?? $this->request->getPost();
        $id = $id ?: (int) ($input['user_id'] ?? 0);
        if (!is_array($input['overrides'] ?? null)) {
            return $this->reply(['success' => false, 'message' => lang('Admin/UserAdmin.ui.save_error')], 422);
        }

        return $this->persist(function () use ($id, $input) {
            $this->guard()->saveOverrides($id, $input['overrides']);
            $this->repository()->saveOverrides((int) current_tenant_id(), $id, $input['overrides']);

            return [];
        });
    }

    private function persist(callable $callback)
    {
        try {
            $result = $callback();
            service('roles')->refreshSession((int) auth_user()['id']);

            return $this->reply(['success' => true, 'message' => lang('Admin/UserAdmin.ui.saved')] + $result);
        } catch (\InvalidArgumentException $error) {
            return $this->reply(
                ['success' => false, 'message' => lang('Admin/UserAdmin.ui.' . $error->getMessage())],
                422,
            );
        } catch (\Throwable $error) {
            log_message('error', 'User management save failed: {message}', ['message' => $error->getMessage()]);

            return $this->reply(['success' => false, 'message' => lang('Admin/UserAdmin.ui.save_error')], 500);
        }
    }
}
