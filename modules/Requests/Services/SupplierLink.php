<?php

namespace Modules\Requests\Services;

use App\Services\Jobs\EmailQueue;
use Config\Encryption;
use Modules\Requests\Models\RequestModel;
use RuntimeException;

/** Private address of a request. It is calculated with the key of the application, so it is not kept anywhere. */
final class SupplierLink
{
    public static function url(array $request): string
    {
        $path = "supplier/{$request['public_id']}/" . self::signature($request['public_id']);

        return service('domains')->url($path, (int) $request['client_id']);
    }

    /** The request of an address, or null when the signature is wrong or it is not open. */
    public static function find(string $publicId, string $signature): ?array
    {
        if (!hash_equals(self::signature($publicId), $signature)) {
            return null;
        }
        $request = model(RequestModel::class, false)->acrossTenants()->where('public_id', $publicId)->first();
        if (!$request || in_array($request['status'], ['draft', 'closed'], true)) {
            return null;
        }
        $company = db_connect()->table('clients')->where(['id' => $request['client_id'], 'status' => 1, 'deleted_at' => null])->get()->getRowArray();

        return $company && service('modules')->isEnabled('requests', (int) $company['id']) ? $request + ['company' => $company['name']] : null;
    }

    public static function email(array $request, string $slug): bool
    {
        $company = db_connect()->table('clients')->select('name')->where('id', $request['client_id'])->get()->getRowArray();
        $data = [
            'company_name' => esc($company['name']),
            'title' => esc($request['title']),
            'due_date' => $request['due_date'] ? platform_date($request['due_date'], false, $request['locale']) : '—',
            'link' => self::url($request),
        ];
        if ($slug === 'supplier.request') {
            $data['message'] = nl2br(esc((string) $request['message']));
        }
        try {
            return (new EmailQueue())->send($request['email'], $slug, $data, (int) $request['client_id'], $request['locale']);
        } catch (\Throwable $error) {
            log_message('error', '[requests] ' . $error->getMessage());

            return false;
        }
    }

    private static function signature(string $publicId): string
    {
        $key = config(Encryption::class)->key;
        if ($key === '') {
            throw new RuntimeException('Set encryption.key with "php spark key:generate".');
        }

        return hash_hmac('sha256', 'supplier-request:' . $publicId, $key);
    }
}
