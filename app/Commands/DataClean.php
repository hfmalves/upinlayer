<?php

namespace App\Commands;

use App\Services\RetentionService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class DataClean extends BaseCommand
{
    protected $group = 'App';
    protected $name = 'data:clean';
    protected $description = 'Removes old IP addresses, sessions, action records and log files. Run once a day.';

    public function run(array $params)
    {
        foreach ((new RetentionService())->clean() as $name => $total) {
            CLI::write(ucfirst($name) . ': ' . $total);
        }

        return EXIT_SUCCESS;
    }
}
