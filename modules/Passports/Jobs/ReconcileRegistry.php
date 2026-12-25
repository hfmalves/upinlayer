<?php

namespace Modules\Passports\Jobs;

use App\Jobs\Job;
use App\Modules\ModuleCompanies;
use Modules\Passports\Services\Registry\Submissions;

/** Once a day, checks that every published or withdrawn passport reached the registry. */
class ReconcileRegistry implements Job
{
    public function handle(array $payload): void
    {
        ModuleCompanies::each('passports', static fn () => (new Submissions())->reconcile());
    }
}
