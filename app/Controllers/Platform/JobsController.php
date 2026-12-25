<?php

namespace App\Controllers\Platform;

use App\Models\Platform\JobsModel;
use App\Services\Jobs\JobQueue;

/** State of the background jobs and those that failed. */
class JobsController extends PlatformController
{
    public function index()
    {
        $jobs = model(JobsModel::class);

        return view('platform/jobs/index', [
            'title' => lang('Jobs.title'),
            'active' => service('jobs')->workerIsActive(),
            'seenAt' => service('jobs')->workerSeenAt(),
            'hasKey' => service('jobs')->hasKey(),
            'daily' => service('jobs')->dailyRuns(),
            'waiting' => $jobs->where('status !=', JobQueue::FAILED)->countAllResults(),
            'failed' => $jobs->failed()->paginate(20),
            'pager' => $jobs->pager,
        ]);
    }

    public function retry(int $id)
    {
        return $this->back(service('jobs')->retry($id), 'retried');
    }

    public function discard(int $id)
    {
        return $this->back(service('jobs')->discard($id), 'discarded');
    }

    private function back(bool $done, string $message)
    {
        return $done
            ? $this->done('admin/jobs', lang('Jobs.' . $message))
            : $this->refuse('admin/jobs', lang('Jobs.not_found'));
    }
}
