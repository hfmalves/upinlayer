<?php

namespace App\Jobs;

use App\Services\Plans\PlanNotifier;

class NotifyPlans implements Job
{
    public function handle(array $payload): void
    {
        (new PlanNotifier())->run();
    }
}
