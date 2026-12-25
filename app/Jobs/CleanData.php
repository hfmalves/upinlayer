<?php

namespace App\Jobs;

use App\Services\RetentionService;

class CleanData implements Job
{
    public function handle(array $payload): void
    {
        (new RetentionService())->clean();
    }
}
