<?php

namespace Modules\Passports\Services\Registry;

use Modules\Passports\Config\Registry;
use Modules\Passports\Jobs\SubmitToRegistry;
use Modules\Passports\Models\PassportModel;
use Modules\Passports\Models\SubmissionModel;
use Modules\Passports\Models\VersionModel;

/** Sends to the registry what is published or withdrawn, once for each version. */
final class Submissions
{
    private readonly RegistryAdapter $registry;

    public function __construct()
    {
        $this->registry = new (config(Registry::class)->adapter)();
    }

    public function isSimulated(): bool
    {
        return $this->registry->isSimulated();
    }

    /** Submission of the current state of a passport; creates it when it does not exist yet. */
    public function prepare(array $passport): array
    {
        $version = model(VersionModel::class, false)
            ->where(['passport_id' => $passport['id'], 'version' => $passport['current_version']])
            ->first();
        $action = $passport['status'] === 'withdrawn' ? 'withdraw' : 'publish';
        $key = hash('sha256', implode('|', [$action, $passport['uid'], $version['version'], $version['checksum']]));
        $name = $this->registry->name();
        $found = model(SubmissionModel::class, false)->where(['registry' => $name, 'idempotency_key' => $key])->first();
        if ($found) {
            return $found;
        }
        $known = model(SubmissionModel::class, false)
            ->where(['registry' => $name, 'passport_id' => $passport['id'], 'status' => 'accepted'])
            ->countAllResults() > 0;
        $bytes = bin2hex(random_bytes(16));
        $id = model(SubmissionModel::class, false)->insert([
            'passport_id' => $passport['id'],
            'version' => $version['version'],
            'operation' => $action === 'withdraw' ? 'withdraw' : ($known ? 'update' : 'register'),
            'status' => 'pending',
            'registry' => $name,
            'idempotency_key' => $key,
            'checksum' => $version['checksum'],
            'correlation_id' => vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split($bytes, 4)),
        ]);

        return model(SubmissionModel::class, false)->find($id);
    }

    /** Leaves it for the worker or, without one, sends it now. A problem here never undoes the publication. */
    public function queue(array $passport): void
    {
        try {
            $submission = $this->prepare($passport);
            if ($submission['status'] === 'accepted') {
                return;
            }
            if (service('jobs')->isReady()) {
                service('jobs')->dispatch(SubmitToRegistry::class, ['id' => (int) $submission['id']], (int) $passport['client_id']);
            } else {
                $this->send($submission);
            }
        } catch (\Throwable $error) {
            log_message('error', '[registry] ' . $error->getMessage());
        }
    }

    public function send(array $submission): string
    {
        if ($submission['status'] === 'accepted') {
            return 'accepted';
        }
        $passport = model(PassportModel::class, false)->find($submission['passport_id']);
        $attempts = (int) $submission['attempts'] + 1;
        try {
            $answer = $this->registry->submit([
                'operation' => $submission['operation'],
                'uid' => $passport['uid'],
                'upi' => $passport['upi'],
                'version' => (int) $submission['version'],
                'checksum' => $submission['checksum'],
                'granularity' => $passport['granularity'],
            ], $submission['idempotency_key'], $submission['correlation_id']);
        } catch (RegistryException $error) {
            $status = $attempts >= config(Registry::class)->maxAttempts ? 'failed' : 'pending';
            model(SubmissionModel::class, false)->update($submission['id'], [
                'status' => $status,
                'attempts' => $attempts,
                'error' => mb_substr($error->getMessage(), 0, 500),
            ]);

            return $status;
        }
        $status = $answer['accepted'] ? 'accepted' : 'rejected';
        model(SubmissionModel::class, false)->update($submission['id'], [
            'status' => $status,
            'attempts' => $attempts,
            'reference' => $answer['reference'],
            'receipt' => json_encode($answer['receipt'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'error' => $answer['error'] === null ? null : mb_substr($answer['error'], 0, 500),
            'answered_at' => date('Y-m-d H:i:s'),
        ]);

        return $status;
    }

    /** Sends what should be in the registry and is not. */
    public function reconcile(): void
    {
        $last = 0;
        do {
            $rows = model(PassportModel::class, false)
                ->where(['id >' => $last, 'current_version IS NOT NULL' => null])
                ->orderBy('id')
                ->findAll(200);
            foreach ($rows as $passport) {
                $last = (int) $passport['id'];
                $submission = $this->prepare($passport);
                // What was refused or tried too many times waits for a person.
                if ($submission['status'] === 'pending') {
                    $this->send($submission);
                }
            }
        } while (count($rows) === 200);
    }
}
