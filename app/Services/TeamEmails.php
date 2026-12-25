<?php

namespace App\Services;

use App\Services\Jobs\EmailQueue;

/** Emails to users of the current company, in the language of the company. The page never fails because of them. */
final class TeamEmails
{
    /**
     * @param list<int> $userIds Whoever caused the email is left out, and so are inactive users.
     * @param array<string, string> $data Values of the template, already escaped.
     * @param string $path Page of the application that the email opens.
     *
     * @return int Number of emails sent or queued.
     */
    public static function send(array $userIds, string $slug, array $data, string $path): int
    {
        // The worker has no session.
        $current = is_cli() && ENVIRONMENT !== 'testing' ? null : session('auth.user');
        $userIds = array_diff(array_map(intval(...), $userIds), [(int) ($current['id'] ?? 0)]);
        if ($userIds === []) {
            return 0;
        }
        $clientId = service('tenantContext')->clientId();
        $db = db_connect();
        $company = $db->table('clients')->select('name, locale')->where('id', $clientId)->get()->getRowArray();
        $users = $db
            ->table('users')
            ->select('name, email')
            ->where(['client_id' => $clientId, 'status' => 1, 'deleted_at' => null])
            ->whereIn('id', $userIds)
            ->get()
            ->getResultArray();
        $total = 0;
        foreach ($users as $user) {
            $values = $data + [
                'user_name' => esc($user['name']),
                'company_name' => esc($company['name']),
                'link' => service('domains')->url($path, $clientId),
            ];
            try {
                $total += (int) (new EmailQueue())->send($user['email'], $slug, $values, $clientId, $company['locale'] ?: null);
            } catch (\Throwable $error) {
                log_message('error', 'Email {slug} failed: {message}', ['slug' => $slug, 'message' => $error->getMessage()]);
            }
        }

        return $total;
    }

    /** Language of the current company, for the texts that go inside the emails. */
    public static function locale(): string
    {
        $row = db_connect()->table('clients')->select('locale')->where('id', service('tenantContext')->clientId())->get()->getRowArray();

        return $row['locale'] ?? '' ?: config(\Config\App::class)->defaultLocale;
    }

    /** @param list<string> $lines Plain text. */
    public static function list(array $lines): string
    {
        return '<ul>' . implode('', array_map(static fn (string $line): string => '<li>' . esc($line) . '</li>', $lines)) . '</ul>';
    }
}
