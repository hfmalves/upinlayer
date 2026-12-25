<?php

namespace App\Services;

use App\Models\Users\UsersModel;
use App\Models\Users\UsersTokensModel;
use App\Services\Jobs\EmailQueue;

/** Everything that happens when a user gets a new password, by a link or in the security page. */
class PasswordChange
{
    /** @param string|null $keepToken Session that stays open. All the others end. */
    public function save(array $user, string $password, ?string $keepToken = null): void
    {
        $id = (int) $user['id'];
        $clientId = (int) $user['client_id'] ?: null;
        model(UsersModel::class)->update($id, ['password' => password_hash($password, PASSWORD_DEFAULT)]);
        model(UsersTokensModel::class)->revokeAll($id, $keepToken);
        service('audit')->record('password_changed', 'users', $id, [], $user['name'], $clientId);
        try {
            (new EmailQueue())->send(
                $user['email'],
                'auth.password_changed',
                [
                    'user_name' => $user['name'] ?? $user['email'],
                    'date' => date('d/m/Y H:i'),
                    'ip' => service('request')->getIPAddress(),
                ],
                $clientId,
            );
        } catch (\Throwable $error) {
            log_message('error', 'Password notice failed: {message}', ['message' => $error->getMessage()]);
        }
    }
}
