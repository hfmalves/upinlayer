<?php

namespace App\Services;

use App\Models\Users\UsersTokensModel;
use App\Services\Jobs\EmailQueue;

/** Emails a link where a user who never signed in chooses a password. */
class UserInvitationService
{
    /** @return string|null Key of the error in Admin/UserAdmin.ui, or null when the email was sent. */
    public function send(int $clientId, int $userId): ?string
    {
        $db = db_connect();
        $user = $db
            ->table('users')
            ->where('client_id', $clientId)
            ->where('id', $userId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        if (!$user) {
            return 'not_found';
        }
        if ($user['last_login_at']) {
            return 'already_joined';
        }
        if (!$user['status']) {
            return 'invite_inactive';
        }
        $tokens = model(UsersTokensModel::class);
        $recent = $tokens
            ->where('user_id', $userId)
            ->where('name', 'invite')
            ->where('created_at >=', date('Y-m-d H:i:s', strtotime('-1 hour')))
            ->countAllResults();
        if ($recent >= 5) {
            return 'invite_limit';
        }
        $request = service('request');
        $token = bin2hex(random_bytes(32));
        $tokenId = $tokens->insert([
            'user_id' => $userId,
            'token' => hash('sha256', $token),
            'type' => 'password_reset',
            'name' => 'invite',
            'ip_address' => $request->getIPAddress(),
            'user_agent' => $request->getUserAgent()->getAgentString(),
            'created_at' => date('Y-m-d H:i:s'),
            'expires_at' => date('Y-m-d H:i:s', strtotime('+7 days')),
        ]);
        $sent = false;
        try {
            $company = $db->table('clients')->select('name')->where('id', $clientId)->get()->getRowArray();
            $sent =
                $tokenId &&
                (new EmailQueue())->send(
                    $user['email'],
                    'auth.invite_user',
                    [
                        'user_name' => esc($user['name']),
                        'company_name' => esc($company['name'] ?? ''),
                        'invite_link' => service('domains')->url('auth/reset-password?token=' . $token, $clientId),
                    ],
                    $clientId,
                );
        } catch (\Throwable $error) {
            log_message('error', 'User invitation failed: {message}', ['message' => $error->getMessage()]);
        }
        // Only the newest link that was really sent stays valid.
        $obsolete = $tokens->builder()->where('user_id', $userId)->where('name', 'invite');
        if ($sent) {
            $obsolete->where('id !=', $tokenId);
        } else {
            $obsolete->where('id', $tokenId);
        }
        $obsolete->update(['revoked' => 1]);
        if ($sent) {
            service('audit')->record('invite_sent', 'users', $userId, [], $user['name'], $clientId);
        }

        return $sent ? null : 'invite_error';
    }
}
