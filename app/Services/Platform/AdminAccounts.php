<?php

namespace App\Services\Platform;

use App\Models\Platform\PlatformAdminsModel;
use App\Services\Jobs\EmailQueue;

/** Accounts of the people who manage the platform. */
class AdminAccounts
{
    public const INVITE_DAYS = 7;
    private const ATTEMPTS = 5;
    private const ATTEMPTS_SECONDS = 900;

    /**
     * Checks the password of who is acting, with a limit of attempts.
     *
     * @return array<int|string, string> Empty when it is right. Without a field name, it is a general message.
     */
    public function passwordErrors(array $admin, mixed $password): array
    {
        if (!is_string($password) || $password === '') {
            return ['current_password' => lang('Common.check_field', [lang('Account.current_password')])];
        }
        $key = 'admin-password-' . $admin['id'];
        if (!service('throttler')->check($key, self::ATTEMPTS, self::ATTEMPTS_SECONDS)) {
            return [lang('Validation.tooManyRequests')];
        }
        if (!password_verify($password, $admin['password'])) {
            return ['current_password' => lang('Account.wrong_password')];
        }
        service('throttler')->remove($key);

        return [];
    }

    public function changePassword(array $admin, string $password): void
    {
        $id = (int) $admin['id'];
        $saved = model(PlatformAdminsModel::class)->update($id, [
            'password' => password_hash($password, PASSWORD_DEFAULT),
        ]);
        if (!$saved) {
            throw new \RuntimeException('Administrator password was not saved.');
        }
        service('audit')->record('password_changed', 'platform_admins', $id, [], $admin['name']);
        $this->email($admin, 'auth.password_changed', [
            'date' => date('d/m/Y H:i'),
            'ip' => service('request')->getIPAddress(),
        ]);
    }

    /** The account has no usable password until the invitation is accepted. */
    public function create(string $name, string $email): int
    {
        $id = (int) model(PlatformAdminsModel::class)->insert([
            'name' => $name,
            'email' => $email,
            'password' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
            'status' => 1,
        ]);
        if ($id) {
            $changes = ['name' => [null, $name], 'email' => [null, $email]];
            service('audit')->record('create', 'platform_admins', $id, $changes, $name);
        }

        return $id;
    }

    /** Emails a new link. The one sent before stops working only when this one was sent. */
    public function invite(array $admin): bool
    {
        $token = bin2hex(random_bytes(32));
        $sent = $this->email($admin, 'auth.invite_admin', [
            'invite_link' => service('domains')->url('admin/invite?token=' . $token, null),
            'days' => self::INVITE_DAYS,
        ]);
        if (!$sent) {
            return false;
        }
        $saved = model(PlatformAdminsModel::class)->update((int) $admin['id'], [
            'invite_token' => hash('sha256', $token),
            'invite_expires_at' => date('Y-m-d H:i:s', strtotime('+' . self::INVITE_DAYS . ' days')),
        ]);
        if ($saved) {
            service('audit')->record('invite_sent', 'platform_admins', (int) $admin['id'], [], $admin['name']);
        }

        return $saved;
    }

    /** Saves the first password. The link works once. */
    public function acceptInvite(string $token, string $password): bool
    {
        $admins = model(PlatformAdminsModel::class);
        $hash = hash('sha256', $token);
        $admin = $admins
            ->where('invite_token', $hash)
            ->where('invite_expires_at >=', date('Y-m-d H:i:s'))
            ->where('status', 1)
            ->first();
        if (!$admin) {
            return false;
        }
        $id = (int) $admin['id'];
        // Repeated condition: of two simultaneous requests, only one uses the link.
        $admins
            ->builder()
            ->where('id', $id)
            ->where('invite_token', $hash)
            ->update(['invite_token' => null, 'invite_expires_at' => null]);
        if ($admins->db->affectedRows() !== 1) {
            return false;
        }
        $this->changePassword($admin, $password);

        return true;
    }

    /** An inactive administrator loses the access in the next request, and the invitation. */
    public function setActive(array $admin, bool $active): bool
    {
        $id = (int) $admin['id'];
        if ((bool) $admin['status'] === $active) {
            return true;
        }
        $saved = model(PlatformAdminsModel::class)->update($id, [
            'status' => (int) $active,
            'login_attempts' => 0,
            'blocked_until' => null,
            'invite_token' => null,
            'invite_expires_at' => null,
        ]);
        if ($saved) {
            $action = $active ? 'activated' : 'deactivated';
            service('audit')->record($action, 'platform_admins', $id, [], $admin['name']);
        }

        return $saved;
    }

    private function email(array $admin, string $slug, array $data): bool
    {
        try {
            return (new EmailQueue())->send($admin['email'], $slug, ['user_name' => esc($admin['name'])] + $data);
        } catch (\Throwable $error) {
            log_message('error', 'Administrator email failed: {message}', ['message' => $error->getMessage()]);

            return false;
        }
    }
}
