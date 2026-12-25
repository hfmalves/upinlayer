<?php

namespace App\Services\Jobs;

use App\Jobs\Job;
use Config\Encryption;
use Config\Jobs;
use InvalidArgumentException;
use RuntimeException;

/** Jobs waiting in the database. Finished ones are removed and failed ones stay for the platform to see. */
class JobQueue
{
    public const PENDING = 'pending';
    public const RUNNING = 'running';
    public const FAILED = 'failed';
    private const WORKER = 'worker';

    /**
     * @param class-string<Job> $job
     * @param array $payload Data of the job. It is stored encrypted because it may include links and codes.
     */
    public function dispatch(string $job, array $payload = [], ?int $clientId = null): int
    {
        $this->assertJob($job);
        $db = db_connect();
        $db->table('jobs')->insert([
            'client_id' => $clientId ?? service('tenantContext')->currentId(),
            'job' => $job,
            'payload' => $payload === [] ? null : $this->encrypt($payload),
            'status' => self::PENDING,
            'attempts' => 0,
            'available_at' => $this->now(),
            'created_at' => $this->now(),
        ]);

        return (int) $db->insertID();
    }

    /** Runs the next job. False when there is none to run now. */
    public function runNext(): bool
    {
        $row = $this->reserve();
        if ($row === null) {
            return false;
        }
        $jobs = db_connect()->table('jobs');
        try {
            $this->assertJob($row['job']);
            $job = new $row['job']();
            $payload = $row['payload'] === null ? [] : $this->decrypt($row['payload']);
            if ($row['client_id'] === null) {
                $job->handle($payload);
            } else {
                service('tenantContext')->run((int) $row['client_id'], static fn () => $job->handle($payload));
            }
            $jobs->where('id', $row['id'])->delete();
        } catch (\Throwable $error) {
            $this->failed($row, $error->getMessage());
        }

        return true;
    }

    /** Puts a failed job back in the queue, with all its attempts. */
    public function retry(int $id): bool
    {
        db_connect()
            ->table('jobs')
            ->where('id', $id)
            ->where('status', self::FAILED)
            ->update(['status' => self::PENDING, 'attempts' => 0, 'available_at' => $this->now()]);

        return db_connect()->affectedRows() === 1;
    }

    public function discard(int $id): bool
    {
        db_connect()->table('jobs')->where('id', $id)->where('status', self::FAILED)->delete();

        return db_connect()->affectedRows() === 1;
    }

    /** Whether something can be left for later: the worker is alive and the data can be encrypted. */
    public function isReady(): bool
    {
        try {
            return $this->hasKey() && $this->workerIsActive();
        } catch (\Throwable $error) {
            log_message('error', 'Job queue is unavailable: {message}', ['message' => $error->getMessage()]);

            return false;
        }
    }

    public function hasKey(): bool
    {
        return config(Encryption::class)->key !== '';
    }

    public function workerIsActive(): bool
    {
        $last = $this->lastRun(self::WORKER);

        return $last !== null && strtotime($last) >= time() - config(Jobs::class)->workerTimeout;
    }

    public function workerSeenAt(): ?string
    {
        return $this->lastRun(self::WORKER);
    }

    public function markWorker(): void
    {
        $this->register(self::WORKER);
        db_connect()
            ->table('task_runs')
            ->where('name', self::WORKER)
            ->update(['last_run_at' => $this->now()]);
    }

    /** Queues the daily jobs that are due. Several workers may call it: each job is queued once a day. */
    public function dispatchDaily(): int
    {
        $due = date('Y-m-d ') . config(Jobs::class)->dailyAt . ':00';
        if ($this->now() < $due) {
            return 0;
        }

        return $this->dispatchSince($this->dailyJobs(), $due);
    }

    /** Queues the jobs that look every few minutes if something is due. */
    public function dispatchFrequent(): int
    {
        $jobs = array_merge(...array_values(array_map(static fn ($module): array => $module->frequentJobs(), service('modules')->all())));

        return $this->dispatchSince($jobs, date('Y-m-d H:i:s', time() - config(Jobs::class)->frequentEvery));
    }

    /** @param list<class-string<Job>> $jobs Those that did not run since a date are queued. */
    private function dispatchSince(array $jobs, string $due): int
    {
        $total = 0;
        foreach ($jobs as $job) {
            $this->register($job);
            db_connect()
                ->table('task_runs')
                ->where('name', $job)
                ->groupStart()
                ->where('last_run_at', null)
                ->orWhere('last_run_at <', $due)
                ->groupEnd()
                ->update(['last_run_at' => $this->now()]);
            if (db_connect()->affectedRows() === 1) {
                $this->dispatch($job);
                $total++;
            }
        }

        return $total;
    }

    /** @return array<class-string<Job>, string|null> Daily job => last time it was queued. */
    public function dailyRuns(): array
    {
        $result = [];
        foreach ($this->dailyJobs() as $job) {
            $result[$job] = $this->lastRun($job);
        }

        return $result;
    }

    /** @return list<class-string<Job>> */
    private function dailyJobs(): array
    {
        $jobs = config(Jobs::class)->daily;
        foreach (service('modules')->all() as $module) {
            $jobs = [...$jobs, ...$module->dailyJobs()];
        }

        return array_values(array_unique($jobs));
    }

    private function reserve(): ?array
    {
        $db = db_connect();
        $this->recoverInterrupted();
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $row = $db
                ->table('jobs')
                ->where('status', self::PENDING)
                ->where('available_at <=', $this->now())
                ->orderBy('available_at')
                ->orderBy('id')
                ->get(1)
                ->getRowArray();
            if ($row === null) {
                return null;
            }
            $db->table('jobs')
                ->where('id', $row['id'])
                ->where('status', self::PENDING)
                ->set('attempts', 'attempts + 1', false)
                ->update(['status' => self::RUNNING, 'reserved_at' => $this->now()]);
            // Zero when another worker was faster.
            if ($db->affectedRows() === 1) {
                $row['attempts']++;

                return $row;
            }
        }

        return null;
    }

    private function recoverInterrupted(): void
    {
        $limit = date('Y-m-d H:i:s', time() - config(Jobs::class)->timeout);
        $rows = db_connect()
            ->table('jobs')
            ->where('status', self::RUNNING)
            ->where('reserved_at <', $limit)
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $this->failed($row, 'Interrupted before the end.');
        }
    }

    private function failed(array $row, string $message): void
    {
        $delay = config(Jobs::class)->retryAfter[$row['attempts'] - 1] ?? null;
        log_message('error', 'Job {job} failed: {message}', ['job' => $row['job'], 'message' => $message]);
        db_connect()
            ->table('jobs')
            ->where('id', $row['id'])
            ->where('status', self::RUNNING)
            ->update([
                'status' => $delay === null ? self::FAILED : self::PENDING,
                'available_at' => date('Y-m-d H:i:s', time() + (int) $delay),
                'last_error' => mb_substr($message, 0, 500),
            ]);
    }

    private function lastRun(string $name): ?string
    {
        return db_connect()->table('task_runs')->where('name', $name)->get()->getRowArray()['last_run_at'] ?? null;
    }

    private function register(string $name): void
    {
        $runs = db_connect()->table('task_runs');
        if ($runs->where('name', $name)->countAllResults() === 0) {
            $runs->ignore(true)->insert(['name' => $name]);
        }
    }

    private function assertJob(string $job): void
    {
        if (!is_subclass_of($job, Job::class)) {
            throw new InvalidArgumentException('Unknown job: ' . $job);
        }
    }

    private function encrypt(array $payload): string
    {
        if (!$this->hasKey()) {
            throw new RuntimeException('Set encryption.key with "php spark key:generate".');
        }

        return base64_encode(service('encrypter')->encrypt(json_encode($payload, JSON_THROW_ON_ERROR)));
    }

    private function decrypt(string $payload): array
    {
        $json = service('encrypter')->decrypt(base64_decode($payload, true));

        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }

    private function now(): string
    {
        return date('Y-m-d H:i:s');
    }
}
