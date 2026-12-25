<?php

namespace App\Commands;

use App\Services\Backup\Backups;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class BackupRestore extends BaseCommand
{
    protected $group = 'App';
    protected $name = 'backup:restore';
    protected $description = 'Replaces the database and the documents by those of a backup.';
    protected $usage = 'backup:restore <file> --confirm <database> | backup:restore <file> --try <empty database>';
    protected $arguments = ['file' => 'Name of the backup, or the full path of the file.'];
    protected $options = [
        '--confirm' => 'Name of the current database. What it has now is replaced, after another backup.',
        '--try' => 'Another database that already exists, to check the backup without changing anything else.',
    ];

    public function run(array $params)
    {
        $backups = new Backups();
        $file = (string) ($params[0] ?? '');
        $file = $backups->path($file) ?? (is_file($file) ? $file : null);
        $try = $params['try'] ?? CLI::getOption('try');
        $current = db_connect()->getDatabase();
        if ($file === null) {
            CLI::error('Backup not found.');

            return EXIT_USER_INPUT;
        }
        if (!is_string($try) && ($params['confirm'] ?? CLI::getOption('confirm')) !== $current) {
            CLI::error("This replaces everything. To go on, add: --confirm {$current}");

            return EXIT_USER_INPUT;
        }
        if ($try === $current) {
            CLI::error('Use another database to try the backup.');

            return EXIT_USER_INPUT;
        }
        try {
            if (is_string($try)) {
                $backups->restore($file, $try);
            } else {
                CLI::write('Current data kept in ' . $backups->create());
                $backups->restore($file);
            }
        } catch (\Throwable $error) {
            CLI::error($error->getMessage());

            return EXIT_ERROR;
        }
        CLI::write('Restored.', 'green');

        return EXIT_SUCCESS;
    }
}
