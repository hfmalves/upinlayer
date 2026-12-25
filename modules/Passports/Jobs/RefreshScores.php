<?php

namespace Modules\Passports\Jobs;

use App\Jobs\Job;
use App\Modules\ModuleCompanies;
use Modules\Passports\Services\Readiness;

/** Proofs expire without anyone changing the product, so every product is checked again once a day. */
class RefreshScores implements Job
{
    public function handle(array $payload): void
    {
        ModuleCompanies::each('passports', static fn () => (new Readiness())->refresh());
    }
}
