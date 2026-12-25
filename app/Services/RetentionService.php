<?php

namespace App\Services;

use App\Models\Notifications\NotificationsModel;
use App\Models\Platform\PlatformAdminsModel;
use App\Models\Users\UsersModel;
use App\Models\Users\UsersTokensModel;
use Config\Retention;

/** Removes technical records that are older than the limits in Config\Retention. */
class RetentionService
{
    public function __construct(private readonly ?string $logFolder = null)
    {
    }

    /** @return array<string, int> What was removed. */
    public function clean(): array
    {
        $config = config(Retention::class);

        return [
            'audit records' => service('audit')->deleteBefore($this->limit($config->auditDays)),
            'IP addresses' => $this->clearAddresses($this->limit($config->ipDays)),
            'sessions and links' => $this->deleteTokens($this->limit($config->tokenDays)),
            'notifications' => $this->deleteNotifications($this->limit($config->notificationDays)),
            'log files' => $this->deleteLogFiles($this->limit($config->logFileDays)),
        ];
    }

    private function limit(int $days): ?string
    {
        return $days > 0 ? date('Y-m-d H:i:s', time() - $days * 86400) : null;
    }

    private function clearAddresses(?string $before): int
    {
        if ($before === null) {
            return 0;
        }
        $total = service('audit')->clearAddressesBefore($before);
        foreach ([UsersModel::class, PlatformAdminsModel::class] as $model) {
            $accounts = model($model)->builder();
            $accounts
                ->where('last_login_ip IS NOT NULL')
                ->where('last_login_at <', $before)
                ->update(['last_login_ip' => null]);
            $total += $accounts->db()->affectedRows();
        }

        return $total;
    }

    private function deleteTokens(?string $before): int
    {
        if ($before === null) {
            return 0;
        }
        $tokens = model(UsersTokensModel::class)->builder();
        $tokens->where('expires_at <', $before)->delete();

        return $tokens->db()->affectedRows();
    }

    private function deleteNotifications(?string $before): int
    {
        if ($before === null) {
            return 0;
        }
        $notifications = model(NotificationsModel::class)->acrossTenants()->builder();
        $notifications->where('created_at <', $before)->delete();

        return $notifications->db()->affectedRows();
    }

    private function deleteLogFiles(?string $before): int
    {
        if ($before === null) {
            return 0;
        }
        $total = 0;
        foreach (glob(($this->logFolder ?? WRITEPATH . 'logs') . '/log-*.log') ?: [] as $file) {
            if (
                preg_match('/log-(\d{4}-\d{2}-\d{2})\.log$/', $file, $match) &&
                $match[1] < substr($before, 0, 10) &&
                @unlink($file)
            ) {
                $total++;
            }
        }

        return $total;
    }
}
