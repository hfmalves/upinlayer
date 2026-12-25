<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class JobsWork extends BaseCommand
{
    private const SECONDS = 55;

    protected $group = 'App';
    protected $name = 'jobs:work';
    protected $description = 'Runs the background and daily jobs for almost a minute. Schedule it every minute.';
    protected $usage = 'jobs:work [--once]';
    protected $options = ['--once' => 'Runs what is waiting and stops.'];

    public function run(array $params)
    {
        $once = array_key_exists('once', $params) || CLI::getOption('once');
        $queue = service('jobs');
        $end = time() + self::SECONDS;
        $total = 0;
        do {
            $queue->markWorker();
            $queue->dispatchDaily();
            $queue->dispatchFrequent();
            while ($queue->runNext()) {
                $total++;
                if (!$once && time() >= $end) {
                    break;
                }
                $queue->markWorker();
            }
            if ($once) {
                break;
            }
            sleep(2);
        } while (time() < $end);
        CLI::write('Jobs run: ' . $total);

        return EXIT_SUCCESS;
    }
}
