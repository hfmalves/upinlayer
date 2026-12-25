<?php

namespace App\Services\Platform;

use App\Models\Clients\ClientsModel;
use App\Models\Platform\PlatformAdminsModel;
use App\Models\Users\UsersTokensModel;
use InvalidArgumentException;

/**
 * A platform administrator sees a company as its owner does, to help with a problem. It only allows reading,
 * ends by itself, and is written in the action log that the company can consult.
 */
class SupportAccess
{
    public const MINUTES = 60;

    /**
     * Opens the company in this browser. The platform session stays open.
     *
     * @throws InvalidArgumentException With a key of the Support language file.
     */
    public function start(int $clientId, string $reason): void
    {
        $clients = model(ClientsModel::class);
        $company = $clients->where('deleted_at', null)->find($clientId);
        if (!$company || !$company['status']) {
            throw new InvalidArgumentException('company_off');
        }
        $owner = array_values(array_filter($clients->owners($clientId), static fn (array $user) => $user['status']))[0] ??
            throw new InvalidArgumentException('no_owner');
        $this->end();
        $this->closeCurrent();

        $tokens = model(UsersTokensModel::class);
        $token = bin2hex(random_bytes(32));
        $expires = time() + self::MINUTES * 60;
        $tokens->insert([
            'user_id' => $owner['id'],
            'token' => hash('sha256', $token),
            'type' => 'auth',
            'name' => 'support',
            'ip_address' => service('request')->getIPAddress(),
            'user_agent' => 'support',
            'expires_at' => date('Y-m-d H:i:s', $expires),
        ]);
        session()->regenerate(true);
        session()->set('support', [
            'admin_id' => (int) session('platform_admin.id'),
            'admin_name' => (string) session('platform_admin.name'),
            'client_id' => $clientId,
            'company' => $company['name'],
            'expires' => $expires,
        ]);
        session()->set('auth', [
            'user' => [
                'id' => $owner['id'],
                'uuid' => null,
                'name' => $owner['name'],
                'email' => $owner['email'],
                'client_id' => $clientId,
            ],
            'token' => $token,
            'logged_in' => true,
        ]);
        try {
            service('roles')->refreshSession((int) $owner['id']);
        } catch (\Throwable $error) {
            $this->closeCurrent();
            throw $error;
        }
        $this->record('support_started', ['reason' => [null, $reason]]);
    }

    /** @return int|null Company that was open, or null when there was none. */
    public function end(): ?int
    {
        if (!$this->isOpen()) {
            return null;
        }
        $clientId = (int) session('support.client_id');
        $this->record('support_ended');
        $this->closeCurrent();

        return $clientId;
    }

    public function isOpen(): bool
    {
        return session('support') !== null;
    }

    /** The time has not run out and the same administrator is still allowed in the platform. */
    public function isAllowed(): bool
    {
        $support = session('support');
        if (
            !$support ||
            $support['expires'] <= time() ||
            $support['client_id'] !== (int) session('auth.user.client_id') ||
            $support['admin_id'] !== (int) session('platform_admin.id')
        ) {
            return false;
        }
        $admins = model(PlatformAdminsModel::class);
        $admin = $admins->where('status', 1)->find($support['admin_id']);

        return $admin && hash_equals($admins->sessionKey($admin), (string) session('platform_admin.key'));
    }

    /** Closes the company session of this browser, whoever opened it. */
    private function closeCurrent(): void
    {
        if ($token = session('auth.token')) {
            model(UsersTokensModel::class)->closeSession($token);
        }
        session()->remove(['auth', 'permissions', 'support']);
    }

    private function record(string $action, array $changes = []): void
    {
        $support = session('support');
        service('audit')->record(
            $action,
            'clients',
            $support['client_id'],
            $changes,
            $support['company'],
            $support['client_id'],
        );
    }
}
