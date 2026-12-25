<?php

namespace Modules\Passports\Jobs;

use App\Jobs\Job;
use Modules\Passports\Models\SubmissionModel;
use Modules\Passports\Services\Registry\RegistryException;
use Modules\Passports\Services\Registry\Submissions;

/** Sends one submission, in the company that made it. Repeating it is harmless: the key of the request is the same. */
class SubmitToRegistry implements Job
{
    public function handle(array $payload): void
    {
        $submission = model(SubmissionModel::class, false)->find((int) $payload['id']);
        if ($submission && $submission['status'] === 'pending' && (new Submissions())->send($submission) === 'pending') {
            // The queue tries again later.
            throw new RegistryException('The registry did not answer.');
        }
    }
}
