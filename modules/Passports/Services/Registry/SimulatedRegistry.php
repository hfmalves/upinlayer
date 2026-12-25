<?php

namespace Modules\Passports\Services\Registry;

/** Accepts everything without sending anything, to prepare the process. Its receipts are not registrations. */
final class SimulatedRegistry implements RegistryAdapter
{
    public function name(): string
    {
        return 'simulated';
    }

    public function isSimulated(): bool
    {
        return true;
    }

    public function submit(array $data, string $idempotencyKey, string $correlationId): array
    {
        return [
            'accepted' => true,
            'reference' => 'SIMULATED-' . strtoupper(substr(hash('sha256', $data['uid']), 0, 16)),
            'receipt' => ['simulated' => true, 'correlation_id' => $correlationId] + $data,
            'error' => null,
        ];
    }
}
