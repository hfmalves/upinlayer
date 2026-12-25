<?php

namespace Modules\Passports\Services\Registry;

/** Connection to a registry of passports. Each registry has its own class, chosen in Config\Registry. */
interface RegistryAdapter
{
    /** Short name, kept with each submission. */
    public function name(): string;

    /** Whether the answers have no legal value. */
    public function isSimulated(): bool;

    /**
     * Sends a passport. The same idempotency key must always give the same answer.
     *
     * @param array{operation: string, uid: string, upi: string, version: int, checksum: string, granularity: string} $data
     *
     * @return array{accepted: bool, reference: string|null, receipt: array, error: string|null}
     *
     * @throws RegistryException When there is no answer and it can be tried again.
     */
    public function submit(array $data, string $idempotencyKey, string $correlationId): array;
}
