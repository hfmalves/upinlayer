<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;

final class PlanUpgradeService
{
    public function canChange(?array $current, array $target): bool
    {
        return (int) ($target['is_active'] ?? 0) === 1 &&
            empty($target['deleted_at']) &&
            (!$current || (int) $target['id'] !== (int) $current['id']);
    }

    public function available(?array $current): array
    {
        $plans = db_connect()
            ->table('plans')
            ->where('is_active', 1)
            ->where('deleted_at', null)
            ->orderBy('sort_order')
            ->get()
            ->getResultArray();

        return array_values(array_filter($plans, fn (array $plan): bool => $this->canChange($current, $plan)));
    }

    public function upgrade(int $clientId, int $planId): void
    {
        if ($clientId < 1 || $planId < 1) {
            throw new InvalidArgumentException('invalid_upgrade');
        }
        $db = db_connect();
        $db->transBegin();
        try {
            $client = $db->table('clients')->where('id', $clientId)->where('deleted_at', null)->get()->getRowArray();
            $target = $db->table('plans')->where('id', $planId)->get()->getRowArray();
            if (!$client || !$target) {
                throw new InvalidArgumentException('invalid_upgrade');
            }
            $current = !empty($client['plan_id'])
                ? $db->table('plans')->where('id', $client['plan_id'])->get()->getRowArray()
                : null;
            if (!$this->canChange($current, $target)) {
                throw new InvalidArgumentException('invalid_upgrade');
            }
            $ok = $db
                ->table('clients')
                ->where('id', $clientId)
                ->where('deleted_at', null)
                ->where('plan_id', $client['plan_id'])
                ->update(['plan_id' => $planId, 'updated_at' => date('Y-m-d H:i:s')]);
            if (!$ok || $db->affectedRows() !== 1 || !$db->transStatus()) {
                throw new RuntimeException('Concurrent plan update.');
            }
            $db->transCommit();
            service('audit')->record(
                'plan_changed',
                'clients',
                $clientId,
                ['plan_id' => [$current['name'] ?? null, $target['name']]],
                $client['name'],
                $clientId,
            );
        } catch (\Throwable $error) {
            $db->transRollback();
            throw $error;
        }
    }
}
