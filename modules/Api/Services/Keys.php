<?php

namespace Modules\Api\Services;

use App\Models\Clients\ClientsModel;
use App\Services\Plans\PlanStatus;
use Modules\Api\Models\KeyModel;
use Modules\Api\Models\KeyUseModel;

/** Keys are random and long, so a plain hash is enough: only the hash is kept. */
final class Keys
{
    private const START = 'upk_';

    /** @return array{key: string, prefix: string, hash: string} */
    public static function make(): array
    {
        $key = self::START . bin2hex(random_bytes(24));

        return ['key' => $key, 'prefix' => substr($key, 0, 12), 'hash' => hash('sha256', $key)];
    }

    /** The key of a request, or null when it cannot be used. @return array|null With read_only of its company */
    public static function find(string $header): ?array
    {
        if (!preg_match('/\ABearer\s+(' . self::START . '[0-9a-f]{48})\z/i', trim($header), $found)) {
            return null;
        }
        $key = model(KeyModel::class, false)->acrossTenants()->where('hash', hash('sha256', $found[1]))->first();
        if (!$key || $key['status'] !== 'active' || ($key['expires_at'] !== null && $key['expires_at'] < date('Y-m-d'))) {
            return null;
        }
        $id = (int) $key['client_id'];
        $company = model(ClientsModel::class)->where(['status' => 1, 'deleted_at' => null])->find($id);
        if (!$company || !service('modules')->isEnabled('api', $id)) {
            return null;
        }
        if ($key['last_used_at'] === null || $key['last_used_at'] < date('Y-m-d H:i:s', time() - MINUTE)) {
            model(KeyUseModel::class, false)->forTenant($id)->update($key['id'], ['last_used_at' => date('Y-m-d H:i:s')]);
        }

        return $key + ['read_only' => PlanStatus::of($company)->isReadOnly()];
    }
}
