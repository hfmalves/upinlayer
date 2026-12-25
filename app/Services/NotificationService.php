<?php

namespace App\Services;

use App\Models\Notifications\NotificationsModel;
use App\Models\Users\UsersModel;

/** Notices shown in the bell of the top bar. They belong to one user of the current company. */
class NotificationService
{
    private const SHOWN = 20;

    /**
     * The text is translated when it is shown, so each user reads it in their own language.
     *
     * @param list<int> $userIds Users of other companies are ignored.
     * @param string $message Language key, such as "Notifications.plan_ending".
     * @param array $data Values for {0}, {1}... Dates as YYYY-MM-DD are shown in the format of the language.
     * @param string|null $url Path inside the application.
     */
    public function notify(
        array $userIds,
        string $message,
        array $data = [],
        ?string $url = null,
        string $icon = 'bi-bell',
    ): int {
        if ($userIds === []) {
            return 0;
        }
        $clientId = service('tenantContext')->clientId();
        $users = model(UsersModel::class)
            ->select('id')
            ->where('client_id', $clientId)
            ->where('deleted_at', null)
            ->whereIn('id', $userIds)
            ->findAll();
        foreach ($users as $user) {
            model(NotificationsModel::class)->insert([
                'user_id' => (int) $user['id'],
                'message' => $message,
                'data' => $data === [] ? null : json_encode(array_values($data), JSON_UNESCAPED_UNICODE),
                'url' => $url,
                'icon' => $icon,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return count($users);
    }

    /** @return list<array{id: int, text: string, url: string|null, icon: string, unread: bool, date: string}> */
    public function latest(int $userId): array
    {
        return array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'text' => lang($row['message'], $this->values($row['data'])),
            'url' => $row['url'] === null ? null : site_url($row['url']),
            'icon' => $row['icon'],
            'unread' => $row['read_at'] === null,
            'date' => platform_date($row['created_at'], true),
        ], model(NotificationsModel::class)->latest($userId, self::SHOWN));
    }

    /** @param list<int>|null $ids Null for all of them. */
    public function mark(int $userId, ?array $ids, bool $read): void
    {
        if ($ids === []) {
            return;
        }
        $notifications = model(NotificationsModel::class)->where('user_id', $userId);
        if ($ids !== null) {
            $notifications->whereIn('id', $ids);
        }
        $notifications
            ->where($read ? 'read_at IS NULL' : 'read_at IS NOT NULL')
            ->set('read_at', $read ? date('Y-m-d H:i:s') : null)
            ->update();
    }

    private function values(?string $data): array
    {
        $values = json_decode((string) $data, true) ?: [];

        return array_map(
            static fn (mixed $value): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $value)
                ? platform_date($value)
                : (string) $value,
            $values,
        );
    }
}
