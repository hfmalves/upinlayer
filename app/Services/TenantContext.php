<?php

namespace App\Services;

use App\Exceptions\TenantException;

/** The company whose data is being used: the one signed in, or the one set by run(). */
class TenantContext
{
    private ?int $forced = null;

    public function currentId(): ?int
    {
        return $this->forced ?? (((int) session('auth.user.client_id')) ?: null);
    }

    public function clientId(): int
    {
        return $this->currentId() ??
            throw new TenantException('No company selected. Use TenantModel::forTenant() or TenantContext::run().');
    }

    /** Runs a task for a company outside its own session, such as a command or a scheduled job. */
    public function run(int $clientId, callable $task): mixed
    {
        if ($clientId < 1) {
            throw new TenantException('Invalid company.');
        }
        $previous = $this->forced;
        $this->forced = $clientId;
        try {
            return $task();
        } finally {
            $this->forced = $previous;
        }
    }
}
