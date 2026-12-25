<?php

namespace App\Controllers\Platform;

use App\Models\Clients\ClientsModel;
use App\Models\Settings\Users\UserManagementModel;
use App\Services\Platform\CompanyOwners;
use App\Services\UserInvitationService;
use CodeIgniter\Exceptions\PageNotFoundException;
use InvalidArgumentException;

/** Owners of a company, managed by the platform. The other users are managed by the company itself. */
class OwnersController extends PlatformController
{
    /** Field that each refusal is about. The others are shown in a toast. */
    private const FIELD_OF = [
        'email_used' => 'email',
        'already_owner' => 'email',
        'plan_limit' => 'email',
        'invalid_group' => 'group_id',
    ];

    public function store(int $clientId)
    {
        $input = $this->input(['name', 'email']);

        return $this->save($clientId, $input, function (CompanyOwners $owners) use ($clientId, $input) {
            $id = $owners->add($clientId, $input['name'], $input['email']);

            return $this->invited($clientId, $id, 'owner_added');
        });
    }

    public function update(int $clientId, int $id)
    {
        $input = $this->input(['name', 'email', 'phone']);

        return $this->save($clientId, $input, function (CompanyOwners $owners) use ($clientId, $id, $input) {
            $active = $this->request->getPost('status') === '1';
            $emailChanged = $owners->update($clientId, $id, $input + ['status' => (int) $active]);

            return $emailChanged && $active
                ? $this->invited($clientId, $id, 'owner_saved')
                : $this->done($this->page($clientId), lang('Platform.owner_saved'));
        });
    }

    public function promote(int $clientId, int $id)
    {
        return $this->save($clientId, [], function (CompanyOwners $owners) use ($clientId, $id) {
            $owners->promote($clientId, $id);

            return $this->done($this->page($clientId), lang('Platform.owner_added'));
        });
    }

    public function remove(int $clientId, int $id)
    {
        return $this->save($clientId, [], function (CompanyOwners $owners) use ($clientId, $id) {
            $owners->remove($clientId, $id, (int) $this->request->getPost('group_id'));

            return $this->done($this->page($clientId), lang('Platform.owner_removed'));
        });
    }

    private function save(int $clientId, array $input, callable $task)
    {
        $company = model(ClientsModel::class)->where('deleted_at', null)->find($clientId);
        if (!$company) {
            throw PageNotFoundException::forPageNotFound();
        }
        $rules = [
            'name' => 'required|max_length[150]',
            'email' => 'required|valid_email|max_length[150]',
            'phone' => 'permit_empty|max_length[50]',
        ];
        $rules = array_intersect_key($rules, $input);
        if ($rules !== [] && !$this->validateData($input, $rules)) {
            $errors = $this->fieldErrors([
                'name' => 'Platform.name',
                'email' => 'Platform.email',
                'phone' => 'Platform.phone',
            ]);

            return $this->refuse($this->page($clientId), implode(' ', $errors), [], $errors);
        }
        try {
            return $task(new CompanyOwners(db_connect()));
        } catch (InvalidArgumentException $error) {
            $key = $error->getMessage();
            $message = lang('Admin/UserAdmin.ui.' . $key);
            $field = self::FIELD_OF[$key] ?? null;

            return $this->refuse($this->page($clientId), $message, [], $field === null ? [] : [$field => $message]);
        } catch (\Throwable $error) {
            log_message('error', 'Owner save failed: {message}', ['message' => $error->getMessage()]);

            return $this->refuse($this->page($clientId), lang('Platform.save_error'));
        }
    }

    /** Whoever never signed in needs a link to choose a password. */
    private function invited(int $clientId, int $id, string $message)
    {
        $user = model(UserManagementModel::class)->userForClient($clientId, $id);
        $error = $user['last_login_at'] ? null : (new UserInvitationService())->send($clientId, $id);
        $text = lang('Platform.' . $message);
        if ($error !== null) {
            $text .= ' ' . lang('Admin/UserAdmin.ui.' . $error);
        } elseif (!$user['last_login_at']) {
            $text .= ' ' . lang('Admin/UserAdmin.ui.invite_sent');
        }

        return $this->done($this->page($clientId), $text, $error !== null);
    }

    private function page(int $clientId): string
    {
        return 'admin/companies/' . $clientId;
    }

    /** @return array<string, string> */
    private function input(array $fields): array
    {
        $input = [];
        foreach ($fields as $field) {
            $value = $this->request->getPost($field);
            $input[$field] = is_string($value) ? trim($value) : '';
        }

        return $input;
    }
}
