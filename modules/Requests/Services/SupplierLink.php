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
        return hash_equals(self::signature($publicId), $signature) ? self::open($publicId, ['draft', 'closed']) : null;
    }

    /** Private address with all the requests of a supplier. It stops working when the email of this request changes. */
    public static function dashboardUrl(array $request): string
    {
        $path = "supplier/dashboard/{$request['public_id']}/" . self::signature($request['public_id'], 'supplier-dashboard');

        return service('domains')->url($path, (int) $request['client_id']);
    }

    /** The link of one request does not open the dashboard: they have different signatures. */
    public static function findDashboard(string $publicId, string $signature): ?array
    {
        return hash_equals(self::signature($publicId, 'supplier-dashboard'), $signature) ? self::open($publicId, ['draft']) : null;
    }

    /** @param list<string> $closed Situations in which it does not open. */
    private static function open(string $publicId, array $closed): ?array
    {
        $request = model(RequestModel::class, false)->acrossTenants()->where('public_id', $publicId)->first();
        if (!$request || in_array($request['status'], $closed, true)) {
            return null;
        }
        $company = db_connect()->table('clients')->where(['id' => $request['client_id'], 'status' => 1, 'deleted_at' => null])->get()->getRowArray();

        return $company && service('modules')->isEnabled('requests', (int) $company['id']) ? $request + ['company' => $company['name']] : null;
    }

    /** @param array<string, string> $more Other values of the template, already escaped. */
    public static function email(array $request, string $slug, array $more = []): bool
    {
        $company = db_connect()->table('clients')->select('name')->where('id', $request['client_id'])->get()->getRowArray();
        $data = $more + [
            'company_name' => esc($company['name']),
            'title' => esc($request['title']),
            'due_date' => $request['due_date'] ? platform_date($request['due_date'], false, $request['locale']) : '—',
            'link' => in_array($slug, ['supplier.dashboard', 'supplier.accepted'], true) ? self::dashboardUrl($request) : self::url($request),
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

    private static function signature(string $publicId, string $use = 'supplier-request'): string
    {
        $key = config(Encryption::class)->key;
        if ($key === '') {
            throw new RuntimeException('Set encryption.key with "php spark key:generate".');
        }

        return hash_hmac('sha256', $use . ':' . $publicId, $key);
    }
}
