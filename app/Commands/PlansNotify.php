<?php

namespace App\Commands;

use App\Services\Plans\PlanNotifier;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class PlansNotify extends BaseCommand
{
    protected $group = 'App';
    protected $name = 'plans:notify';
    protected $description = 'Emails the owners of companies whose plan is ending or has ended. Run once a day.';

    public function run(array $params)
    {
        CLI::write('Companies notified: ' . (new PlanNotifier())->run(), 'green');

        return EXIT_SUCCESS;
    }
}
