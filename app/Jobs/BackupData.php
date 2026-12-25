<?php

namespace App\Jobs;

use App\Models\Platform\PlatformAdminsModel;
use App\Services\Backup\Backups;

/** Daily backup. When it fails, the administrators of the platform are told once a day and it is tried again. */
class BackupData implements Job
{
    public function handle(array $payload): void
    {
        set_time_limit(0);
        try {
            (new Backups())->create();
        } catch (\Throwable $error) {
            $this->warn($error->getMessage());
            throw $error;
        }
    }

    private function warn(string $message): void
    {
        $key = 'backup-warning-' . date('Ymd');
        if (cache($key) !== null) {
            return;
        }
        cache()->save($key, 1, DAY);
        foreach (model(PlatformAdminsModel::class)->where('status', 1)->findAll() as $admin) {
            try {
                service('emailTemplate')->send($admin['email'], 'platform.backup_failed', [
                    'user_name' => esc($admin['name']),
                    'error' => esc($message),
                    'link' => service('domains')->url('admin/backups', null),
                ]);
            } catch (\Throwable $error) {
                log_message('error', 'Backup warning failed: {message}', ['message' => $error->getMessage()]);
            }
        }
    }
}
