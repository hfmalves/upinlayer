<?php

namespace App\Commands;

use App\Services\Backup\Backups;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class BackupRun extends BaseCommand
{
    protected $group = 'App';
    protected $name = 'backup:run';
    protected $description = 'Makes a backup now. The worker already makes one every day.';

    public function run(array $params)
    {
        try {
            CLI::write('Backup: ' . (new Backups())->create(), 'green');
        } catch (\Throwable $error) {
            CLI::error($error->getMessage());

            return EXIT_ERROR;
        }

        return EXIT_SUCCESS;
    }
}
