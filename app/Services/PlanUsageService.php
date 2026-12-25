<?php

namespace App\Services;

use App\Models\Clients\ClientsModel;
use App\Models\Files\FilesModel;
use App\Models\Plans\PlansModel;
use App\Services\Plans\PlanLimits;

final class PlanUsageService
{
    private string $uploadsRoot;

    public function __construct(?string $uploadsRoot = null)
    {
        $this->uploadsRoot = rtrim($uploadsRoot ?? FCPATH . 'uploads/company', '/\\');
    }

    /** Current consumption against the plan limits. A limit of 0 means unlimited. */
    public function forClient(int $clientId, array $plan): array
    {
        // Same rule that blocks user creation: every user that was not deleted counts.
        $users =
            $clientId > 0
                ? db_connect()
                    ->table('users')
                    ->where('client_id', $clientId)
                    ->where('deleted_at', null)
                    ->countAllResults()
                : 0;

        $limits = PlanLimits::of($plan);
        $records = [];
        foreach ($clientId > 0 ? PlanLimits::used($clientId) : [] as $kind => $used) {
            $records[$kind] = $this->metric($used, $limits[$kind]);
        }

        return [
            'users' => $this->metric($users, (int) ($plan['max_users'] ?? 0)),
            'storage' => $this->metric(
                $clientId > 0 ? $this->storageBytes($clientId) : 0,
                (int) ($plan['max_storage_mb'] ?? 0) * 1048576,
            ),
        ] + $records;
    }

    /** Bytes that the plan still allows, or null when it has no limit. */
    public function storageLeft(int $clientId): ?int
    {
        $planId = (int) (model(ClientsModel::class)->find($clientId)['plan_id'] ?? 0);
        $plan = $planId > 0 ? model(PlansModel::class)->find($planId) : null;
        $limit = (int) ($plan['max_storage_mb'] ?? 0) * 1048576;

        return $limit > 0 ? max(0, $limit - $this->storageBytes($clientId)) : null;
    }

    private function metric(int $used, int $limit): array
    {
        $percent = $limit > 0 ? round(($used / $limit) * 100, 1) : null;
        $state = $percent === null || $percent < 80 ? 'ok' : ($percent < 100 ? 'near' : 'reached');

        return ['used' => $used, 'limit' => $limit, 'percent' => $percent, 'state' => $state];
    }

    /** Documents, plus the images in the public folder. */
    private function storageBytes(int $clientId): int
    {
        return model(FilesModel::class)->forTenant($clientId)->totalSize() + $this->publicBytes($clientId);
    }

    private function publicBytes(int $clientId): int
    {
        $directory = $this->uploadsRoot . '/' . $clientId;
        if (!is_dir($directory)) {
            return 0;
        }
        $bytes = 0;
        foreach (
            new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file
        ) {
            if ($file->isFile()) {
                $bytes += $file->getSize();
            }
        }

        return $bytes;
    }
}
