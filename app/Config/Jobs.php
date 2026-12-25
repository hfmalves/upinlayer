<?php

namespace Config;

use App\Jobs\BackupData;
use App\Jobs\CleanData;
use App\Jobs\NotifyInvoices;
use App\Jobs\NotifyPlans;
use CodeIgniter\Config\BaseConfig;

/** Background jobs. The server runs "php spark jobs:work" every minute. */
class Jobs extends BaseConfig
{
    /** Seconds to wait before each new attempt. After the last one the job stays as failed. */
    public array $retryAfter = [60, 300, 1800, 7200];

    /** A job running for longer than this many seconds is considered interrupted. */
    public int $timeout = 900;

    /** Without a sign of the worker for this many seconds, emails are sent at once. */
    public int $workerTimeout = 180;

    /** Time of the daily jobs, in the timezone of the application. */
    public string $dailyAt = '07:00';

    /** Seconds between two runs of the frequent jobs of the modules. */
    public int $frequentEvery = 300;

    /** Jobs of the base that run once a day. Those of a module are declared in its Module class. */
    public array $daily = [NotifyPlans::class, NotifyInvoices::class, CleanData::class, BackupData::class];
}
