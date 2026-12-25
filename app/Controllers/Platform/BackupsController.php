<?php

namespace App\Controllers\Platform;

use App\Jobs\BackupData;
use App\Services\Backup\Backups;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Backup;

class BackupsController extends PlatformController
{
    public function index(): string
    {
        $backups = new Backups();
        $config = config(Backup::class);

        return view('platform/backups/index', [
            'title' => lang('Backups.title'),
            'backups' => $backups->all(),
            'late' => $backups->isLate(),
            'active' => service('jobs')->workerIsActive(),
            'protected' => $config->password !== '',
            'copied' => $config->copyTo !== '',
            'days' => $config->keepDays,
            'months' => $config->keepMonths,
        ]);
    }

    public function store()
    {
        if (service('jobs')->isReady()) {
            service('jobs')->dispatch(BackupData::class);

            return $this->done('admin/backups', lang('Backups.queued'));
        }
        set_time_limit(0);
        try {
            $name = (new Backups())->create();
        } catch (\Throwable $error) {
            log_message('error', 'Backup failed: {message}', ['message' => $error->getMessage()]);

            return $this->refuse('admin/backups', lang('Backups.failed'));
        }
        service('audit')->record('created', 'backups', null, [], $name);

        return $this->done('admin/backups', lang('Backups.created'));
    }

    /** It has the data of every company, so each download stays in the record of actions. */
    public function download(string $name)
    {
        $file = (new Backups())->path($name) ?? throw PageNotFoundException::forPageNotFound();
        service('audit')->record('exported', 'backups', null, [], $name);

        return $this->response->download($file, null)->setFileName($name);
    }
}
