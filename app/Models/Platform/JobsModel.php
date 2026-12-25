<?php

namespace App\Models\Platform;

use CodeIgniter\Model;

/** Jobs of every company, only for the platform area. JobQueue is what changes them. */
class JobsModel extends Model
{
    protected $table = 'jobs';
    protected $returnType = 'array';

    /** The payload stays out because it may include links. */
    public function failed(): static
    {
        return $this->select('jobs.id, jobs.job, jobs.attempts, jobs.last_error, jobs.reserved_at, clients.name AS company')
            ->join('clients', 'clients.id = jobs.client_id', 'left')
            ->where('jobs.status', 'failed')
            ->orderBy('jobs.id', 'DESC');
    }
}
