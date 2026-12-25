<?php

namespace App\Models\Platform;

use CodeIgniter\Model;

class PlatformAdminsModel extends Model
{
    protected $table = 'platform_admins';
    protected $returnType = 'array';
    protected $allowedFields = [
        'name',
        'email',
        'password',
        'status',
        'login_attempts',
        'blocked_until',
        'last_login_at',
        'last_login_ip',
        'invite_token',
        'invite_expires_at',
    ];
    protected $useTimestamps = true;

    /** Creates the account, or replaces the password of an existing one. */
    public function savePassword(string $email, string $name, string $password): int
    {
        $data = [
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'status' => 1,
            'login_attempts' => 0,
            'blocked_until' => null,
            'invite_token' => null,
            'invite_expires_at' => null,
        ];
        $existing = $this->where('email', $email)->first();
        if ($existing) {
            $this->update((int) $existing['id'], $data);

            return (int) $existing['id'];
        }

        return (int) $this->insert($data + ['email' => $email, 'name' => $name], true);
    }

    /** Kept in the session. It changes with the password, which ends the sessions opened before. */
    public function sessionKey(array $admin): string
    {
        return hash('sha256', $admin['password']);
    }
}
